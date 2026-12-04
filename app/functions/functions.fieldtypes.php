<?php

/**
 * Field types: how a value is stored in the database (see TODO §18)
 *
 * Rule: plain text is stored raw (trim, no control characters, length) and
 * escaped on output - never htmlspecialchars/htmlentities before saving.
 * Intended HTML is purified on write. Structured values are cast or checked
 * against a pattern.
 *
 * A table declares its columns with types in install/contents/se_*.php:
 *   $columns = ['col' => ['sql' => 'VARCHAR(255) ...', 'type' => 'text'], ...];
 *   $columns_since = 'YYYY_MM_DD_nnnnnn_name';  migration that converted the stored data
 *   $cols = array_map(...);                     legacy column => SQL, derived from $columns
 * Plugins register their tables with se_register_field_types().
 *
 * The types of a table only take effect once its migration is recorded in
 * se_migrations - before that, old and new data would get mixed. Writes to
 * tables without active types pass through unchanged (SeMedoo, app/classes).
 *
 * Types: text, text_multiline, html_full, int, float, bool, slug, hash, uuid,
 * url, email, lang, enum:a,b,c, json, json_text, timestamp, media_list, raw
 */

/**
 * Escape a raw value for HTML output (text and attributes)
 *
 * @param mixed $value
 * @return string
 */
function se_esc(mixed $value): string {
    if($value === null || is_array($value) || is_object($value)) {
        return '';
    }
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * Clean plain text for storage - no escaping, no strip_tags
 *
 * @param mixed $value
 * @param bool $multiline keep line breaks (normalized to \n)
 * @return string
 */
function se_clean_text(mixed $value, bool $multiline = false): string {

    if(!is_scalar($value)) {
        return '';
    }
    $value = (string) $value;

    // invalid UTF-8 would break json_encode and htmlspecialchars later
    if(!mb_check_encoding($value, 'UTF-8')) {
        $value = mb_convert_encoding($value, 'UTF-8', 'UTF-8');
    }

    if($multiline) {
        $value = str_replace(["\r\n", "\r"], "\n", $value);
        $value = preg_replace('/[\x00-\x08\x0B-\x1F\x7F]/u', '', $value) ?? '';
    } else {
        $value = preg_replace('/[\t\n\r]+/u', ' ', $value) ?? '';
        $value = preg_replace('/[\x00-\x1F\x7F]/u', '', $value) ?? '';
    }

    return trim($value);
}

/**
 * Does this table already store raw text? True once its field types are
 * active, i.e. its migration ran. Before that, text columns hold the old
 * html-encoded values.
 *
 * Only needed while installations can run new code on unconverted data
 * (an update until its migrations ran) - remove with the V3 cleanup.
 *
 * @param string $table
 * @return bool
 */
function se_db_is_raw(string $table): bool {
    global $db_content;
    return ($db_content instanceof SeMedoo) && $db_content->se_types_active($table);
}

/**
 * A stored text value as raw text, whether the table is converted already
 * (raw) or not (html-encoded) - see se_db_is_raw()
 *
 * @param string $table
 * @param mixed $value
 * @return string
 */
function se_db_text(string $table, mixed $value): string {
    if(!is_scalar($value)) {
        return '';
    }
    if(se_db_is_raw($table)) {
        return (string) $value;
    }
    return html_entity_decode((string) $value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
}

/**
 * Register the field types of a plugin table
 *
 * @param string $table table name, e.g. "se_myplugin_items"
 * @param array<string, string> $types column => type
 * @param string $since name of the migration that converted the stored data,
 *                      empty = active right away (new table, raw data from the start)
 * @param array<string, int> $lengths column => max. characters (optional)
 * @return void
 */
function se_register_field_types(string $table, array $types, string $since = '', array $lengths = []): void {
    $GLOBALS['se_field_types_registry'][$table] = [
        'types' => $types,
        'since' => $since,
        'lengths' => $lengths
    ];
}

/**
 * Field types of a table - from the plugin registry or install/contents/
 *
 * @param string $table
 * @return array{types: array<string, string>, since: string, lengths: array<string, int>}|null
 *         null if the table has no types
 */
function se_get_field_types(string $table): ?array {

    static $core = [];

    if(isset($GLOBALS['se_field_types_registry'][$table])) {
        return $GLOBALS['se_field_types_registry'][$table];
    }

    if(array_key_exists($table, $core)) {
        return $core[$table];
    }

    $core[$table] = null;
    $file = SE_ROOT.'/install/contents/'.$table.'.php';
    if(!preg_match('/^[a-z0-9_]+$/', $table) || !is_file($file)) {
        return null;
    }

    // own scope, the table file sets $columns and $columns_since
    // (tables that still only have $cols have no types)
    $load = static function(string $file): array {
        include $file;
        return get_defined_vars();
    };
    $definition = $load($file);

    if(!is_array($definition['columns'] ?? null)) {
        return null;
    }

    $types = [];
    $lengths = [];
    foreach($definition['columns'] as $col => $column) {
        $types[$col] = (string) $column['type'];
        // max. length from VARCHAR(n) - SQLite doesn't enforce it, MySQL would fail
        if(preg_match('/^VARCHAR\((\d+)\)/i', (string) $column['sql'], $m)) {
            $lengths[$col] = (int) $m[1];
        }
    }

    $core[$table] = [
        'types' => $types,
        'since' => (string) ($definition['columns_since'] ?? ''),
        'lengths' => $lengths
    ];

    return $core[$table];
}

/**
 * Bring a value into the stored format of its field type
 *
 * Checks the format only - the writer is responsible for the meaning
 * (unique slug, permissions, ranges). Values that don't fit are cleaned,
 * $issue tells what was changed, so the caller can report it.
 *
 * @param string $type
 * @param mixed $value
 * @param int|null $max_length max. characters for text types
 * @param string|null $issue set to a short description if the value had to be changed
 * @return mixed
 */
function se_field_clean(string $type, mixed $value, ?int $max_length = null, ?string &$issue = null): mixed {

    $issue = null;

    if($value === null) {
        return null;
    }

    $name = $type;
    $options = '';
    if(str_contains($type, ':')) {
        [$name, $options] = explode(':', $type, 2);
    }

    $original = $value;

    switch($name) {

        case 'raw':
            return $value;

        case 'text':
        case 'text_multiline':
            $value = se_clean_text($value, $name === 'text_multiline');
            if($max_length !== null && mb_strlen($value) > $max_length) {
                $value = mb_substr($value, 0, $max_length);
                $issue = "cut to $max_length characters";
            }
            return $value;

        case 'html_full':
            if(!is_string($value)) {
                $issue = 'not a string';
                return '';
            }
            return se_purify_html($value);

        case 'int':
        case 'timestamp':
            if(is_bool($value) || $value === '') {
                return (int) $value;
            }
            if(!is_numeric($value)) {
                $issue = 'not a number';
            }
            $value = (int) $value;
            if($name === 'timestamp' && $value < 0) {
                $issue = 'negative timestamp';
                $value = 0;
            }
            return $value;

        case 'float':
            if($value === '' || is_bool($value)) {
                return (float) $value;
            }
            if(!is_numeric($value)) {
                $issue = 'not a number';
            }
            return (float) $value;

        case 'bool':
            return (int) (bool) $value;

        case 'enum':
            $allowed = explode(',', $options);
            if(!in_array((string) $value, $allowed, true)) {
                $issue = 'not one of '.$options;
                return $allowed[0];
            }
            return (string) $value;

        case 'slug':
            // page and category slugs, theme names - path characters only
            $value = is_scalar($value) ? (string) $value : '';
            $value = preg_replace('#[^A-Za-z0-9_./-]#', '', $value) ?? '';
            break;

        case 'hash':
            $value = is_scalar($value) ? (string) $value : '';
            $value = preg_replace('/[^a-f0-9]/i', '', $value) ?? '';
            break;

        case 'uuid':
            $value = is_scalar($value) ? strtolower((string) $value) : '';
            if($value !== '' && !preg_match('/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/', $value)) {
                $issue = 'invalid uuid value';
                $value = '';
            }
            // upper case is no issue, it is only normalized
            return $value;

        case 'lang':
            $value = is_scalar($value) ? (string) $value : '';
            if($value !== '' && !preg_match('/^[a-z]{2,3}([_-][A-Za-z]{2,4})?$/', $value)) {
                $value = '';
            }
            break;

        case 'email':
            $value = is_scalar($value) ? trim((string) $value) : '';
            if($value !== '' && filter_var($value, FILTER_VALIDATE_EMAIL) === false) {
                $value = '';
            }
            break;

        case 'url':
            // absolute http(s)/mailto/tel urls, or relative to the site
            $value = is_scalar($value) ? se_clean_text($value) : '';
            if($value !== '' && !preg_match('#^[/\#?]#', $value)) {
                $scheme = strtolower((string) parse_url($value, PHP_URL_SCHEME));
                if(!in_array($scheme, ['http', 'https', 'mailto', 'tel'], true)) {
                    $value = '';
                }
            }
            break;

        case 'media_list':
            // image paths, several are joined with <->
            $value = is_scalar($value) ? (string) $value : '';
            $paths = array_filter(array_map('se_filter_filepath', explode('<->', $value)));
            $value = implode('<->', $paths);
            break;

        case 'json':
        case 'json_text':
            if(is_array($value)) {
                $value = json_encode($value, JSON_UNESCAPED_UNICODE);
                return $value === false ? '' : $value;
            }
            $value = is_scalar($value) ? (string) $value : '';
            if($value === '') {
                return '';
            }
            $decoded = json_decode($value, true);
            if(json_last_error() !== JSON_ERROR_NONE) {
                $issue = 'invalid JSON';
                return '';
            }
            if($name === 'json_text' && is_array($decoded)) {
                // values of theme fields etc. - raw strings, no control characters
                array_walk_recursive($decoded, static function(&$v) {
                    if(is_string($v)) {
                        $v = se_clean_text($v, true);
                    }
                });
                $value = (string) json_encode($decoded, JSON_UNESCAPED_UNICODE);
            }
            return $value;

        default:
            throw new LogicException("Unknown field type '$type'");
    }

    if($value !== (is_scalar($original) ? (string) $original : $original)) {
        $issue = "invalid $name value";
    }

    return $value;
}
