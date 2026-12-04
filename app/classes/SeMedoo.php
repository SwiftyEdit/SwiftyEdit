<?php

use Medoo\Medoo;
use Medoo\Raw;

/**
 * Medoo with field types (see app/functions/functions.fieldtypes.php)
 *
 * insert() and update() bring every value into the stored format of its
 * column before it is written. This covers core and plugins alike, they all
 * write through $db_content, $db_user and $db_posts.
 *
 * Only tables with active types are touched: types declared and the
 * migration named in $columns_since recorded in se_migrations. All other
 * tables pass through unchanged.
 *
 * - unknown columns: exception in development ($se_environment 'd'),
 *   dropped and logged in production
 * - values that had to be changed (invalid format, too long): logged
 * - Medoo::raw() values and col[+], col[-], col[*], col[/] pass through
 *
 * query(), exec() and raw SQL bypass this.
 */
class SeMedoo extends Medoo {

    /** @var array<string, bool> table => types active */
    private array $se_active_tables = [];

    /** @var bool prevents logging from re-entering the checks */
    private bool $se_logging = false;

    public function insert(string $table, array $values, ?string $primaryKey = null): ?PDOStatement {

        if($this->se_types_active($table)) {
            if(isset($values[0]) && is_array($values[0])) {
                foreach($values as $i => $row) {
                    $values[$i] = $this->se_apply_types($table, $row);
                }
            } else {
                $values = $this->se_apply_types($table, $values);
            }
        }

        return parent::insert($table, $values, $primaryKey);
    }

    public function update(string $table, $data, $where = null): ?PDOStatement {

        if($this->se_types_active($table)) {
            $data = $this->se_apply_types($table, $data);
        }

        return parent::update($table, $data, $where);
    }

    /**
     * Are the field types of this table in effect? Then its text columns
     * hold raw text (see se_db_is_raw()).
     */
    public function se_types_active(string $table): bool {

        if(array_key_exists($table, $this->se_active_tables)) {
            return $this->se_active_tables[$table];
        }

        $definition = se_get_field_types($table);
        $active = false;

        if($definition !== null) {
            if($definition['since'] === '') {
                $active = true;
            } else {
                try {
                    $active = parent::has('se_migrations', ['migration' => $definition['since']]);
                } catch (Throwable) {
                    // no se_migrations table yet (installer) - nothing converted
                }
            }
        }

        $this->se_active_tables[$table] = $active;
        return $active;
    }

    /**
     * Clean one row of values by the field types of the table
     *
     * @param string $table
     * @param array<string, mixed> $row
     * @return array<string, mixed>
     */
    private function se_apply_types(string $table, array $row): array {

        global $se_environment;

        $definition = se_get_field_types($table);
        if($definition === null) {
            return $row;
        }

        $clean = [];
        foreach($row as $key => $value) {

            // "col[+]", "col[JSON]" -> "col"
            $column = (string) preg_replace('/\s*\[(JSON|\+|-|\*|\/)]$/', '', (string) $key);
            $operator = ($column !== (string) $key) ? trim(substr((string) $key, strlen($column))) : '';

            if(!array_key_exists($column, $definition['types'])) {
                if(($se_environment ?? 'p') === 'd') {
                    throw new InvalidArgumentException("Unknown column '$column' in $table");
                }
                $this->se_report($table, $column, 'unknown column, value dropped');
                continue;
            }

            if($value instanceof Raw || in_array($operator, ['[+]', '[-]', '[*]', '[/]'], true)) {
                $clean[$key] = $value;
                continue;
            }

            $issue = null;
            $clean[$key] = se_field_clean(
                $definition['types'][$column],
                $value,
                $definition['lengths'][$column] ?? null,
                $issue
            );

            if($issue !== null) {
                $this->se_report($table, $column, $issue);
            }
        }

        return $clean;
    }

    /**
     * Log a value that didn't fit its field type
     */
    private function se_report(string $table, string $column, string $issue): void {

        if($this->se_logging || !function_exists('se_log_event')) {
            return;
        }

        $this->se_logging = true;
        try {
            se_log_event('field_type', "$table.$column: $issue", 3, 'system');
        } finally {
            $this->se_logging = false;
        }
    }
}
