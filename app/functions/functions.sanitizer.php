<?php

function clean_filename($str) {
	$str = trim($str);
	// mb_strtolower: strtolower() leaves Ä, Ö, Ü as they are, they would not be
	// replaced below and then removed as "not a-z" (Über -> ber)
	$str = mb_strtolower($str, 'UTF-8');
	$a = array('ä','ö','ü','ß',' - ',' + ',' / ','/');
	$b = array('ae','oe','ue','ss','-','-','-','-');
	$str = str_replace($a, $b, $str);
	// other accents to plain letters (café -> cafe), like se_generate_slug() -
	// iconv may add marks like ' or ? on some systems, the filter below removes them.
	// Characters without an ASCII form (e.g. emoji, non-latin scripts) would make
	// iconv fail for the whole string, they are removed first (the filter below
	// would remove them anyway)
	$str = preg_replace('/[^\p{Latin}\p{N}\s_\-]/u', '', $str) ?? $str; // null: invalid UTF-8
	$transliterated = iconv('UTF-8', 'ASCII//TRANSLIT', $str);
	if($transliterated !== false) {
		$str = $transliterated;
	}
	$str = preg_replace('/\s/s', '_', $str);  // replace blanks -> '_'
	$str = preg_replace('/[^a-z0-9_-]/isU', '', $str); // only a-z 0-9
	$str = trim($str); 
	return $str; 
}

/**
 * Filter a file path on the character level (whitelist based).
 *
 * Keeps slashes and the relative ".." that the upload/media paths rely on,
 * but strips null bytes, control characters, stream-wrapper colons and any
 * character outside the safe set. This is a character filter only - use
 * se_resolve_within() for actual directory confinement.
 *
 * @param mixed $str
 * @return string
 */
function se_filter_filepath($str) {
	if (!is_string($str)) {
		return '';
	}

	$str = strip_tags($str);

	// remove null bytes and control characters
	$str = preg_replace('/[\x00-\x1F\x7F]/u', '', $str);

	// replace whitespace with underscores
	$str = preg_replace('/\s/s', '_', $str);

	// normalise backslashes to forward slashes
	$str = str_replace('\\', '/', $str);

	// whitelist: only a-z A-Z 0-9 _ . - /
	$str = preg_replace('#[^A-Za-z0-9_./-]#', '', $str);

	// collapse runs of dots and slashes (e.g. "....//" -> "..//" -> "../")
	$str = preg_replace('/\.{2,}/', '..', $str);
	$str = preg_replace('#/{2,}#', '/', $str);

	return $str;
}

/**
 * Resolve $path relative to $base and guarantee the result stays inside $base.
 *
 * Resolves "." and ".." segments manually so it also works for paths that do
 * not exist on disk yet (unlike realpath()). Returns the confined absolute
 * path on success or false if the path would escape $base (traversal attempt).
 *
 * @param string $base absolute base directory (no trailing slash required)
 * @param string $path untrusted relative path
 * @return string|false
 */
function se_resolve_within(string $base, string $path) {
	$base = rtrim($base, '/');
	$candidate = $base . '/' . ltrim(se_filter_filepath($path), '/');

	// resolve "." and ".." segments without touching the filesystem
	$parts = array();
	foreach (explode('/', $candidate) as $seg) {
		if ($seg === '' || $seg === '.') {
			continue;
		}
		if ($seg === '..') {
			array_pop($parts);
			continue;
		}
		$parts[] = $seg;
	}
	$resolved = '/' . implode('/', $parts);

	// reject anything that resolved outside of $base
	if (!str_starts_with($resolved . '/', $base . '/')) {
		return false;
	}

	return $resolved;
}

function se_return_clean_value($string) {

    if(!is_string($string)) {
        return;
    }

	$string = stripslashes($string);
	$remove_chars = array('$','`','{','}');
	$string = htmlentities($string, ENT_QUOTES, "UTF-8");
	$string = str_replace($remove_chars, "", $string);
	return $string;
}

/**
 * Characters removed from both stored permalinks and incoming query paths.
 *
 * Dots are only removed when saving permalinks; query parsing keeps them for
 * routes such as "...-123.html".
 *
 * @param bool $include_dot Whether to include '.' in the removal list
 * @return array<int, string>
 */
function se_permalink_removed_chars(bool $include_dot = false): array {
	$chars = array('<', '>', '\\', ';', '@', '(', ')', '`', ',', '%', '$', '&', '\'');
	if ($include_dot) {
		$chars[] = '.';
	}
	return $chars;
}

function se_clean_permalink($str) {
	$str = trim($str);
	$str = stripslashes($str);
	$str = strip_tags($str);
	$str = strtolower($str);
	$str = str_replace(se_permalink_removed_chars(true), '', $str);
	$a = array('ä','ö','ü','ß',' + ','//');
	$b = array('ae','oe','ue','ss','-','/');
	$str = str_replace($a, $b, $str);
	$str = preg_replace('/\s/s', '_', $str);  // replace blanks -> '_'
	$str = htmlentities($str, ENT_QUOTES, "UTF-8");
	$str = trim($str);
	
	return $str; 
}

function se_clean_query($str) {
	$str = stripslashes($str);
	$str = strip_tags($str);
	$str = strtolower($str);
	
	/* remove unsecure chars */
	$str = str_replace(se_permalink_removed_chars(false), '', $str);
	
	$a = array('ä','ö','ü','ß','+','//'); 
	$b = array('ae','oe','ue','ss','-','/');
	$str = str_replace($a, $b, $str);
	
	$str = preg_replace('/\s/s', '_', $str);  // replace blanks -> '_'
	$str = htmlentities($str, ENT_QUOTES, "UTF-8");
	$str = trim($str);
	
	return $str; 	
}

/**
 * @param $input
 * @return array|string|string[]|null
 */
function se_sanitize_price($input): array|string|null {
    // Remove all non-numeric characters except commas and dots
    $input = preg_replace('/[^0-9,.]/', '', $input);

    // If multiple commas exist, keep only the first one
    $parts = explode(',', $input);
    if (count($parts) > 2) {
        $input = $parts[0] . ',' . implode('', array_slice($parts, 1));
    }

    // Check if there is only one dot and no comma, then replace the dot with a comma
    if (substr_count($input, '.') === 1 && strpos($input, ',') === false) {
        $input = str_replace('.', ',', $input);
    }

    // If both a dot and a comma exist, remove the dot
    if (strpos($input, '.') !== false && strpos($input, ',') !== false) {
        $input = str_replace('.', '', $input);
    }

    return $input;
}


/**
 * @param $str
 * @param $type
 * @param $flags
 * @return mixed|string
 */

function sanitizeUserInputs($str,$type='str',$flags=NULL): mixed {

    if($str == '') {
        return '';
    }

	if($type == 'str') {
		$str = trim($str);	
		$str = strip_tags($str);
		$str = htmlspecialchars($str, ENT_QUOTES, 'UTF-8');
	}
	
	return $str;
}

/**
 * Read a fixed list of fields from user input (default $_POST), each run
 * through sanitizeUserInputs(). Replaces the old "foreach($_POST as $key => $val)
 * { $$key = ... }" pattern, which let a request set any variable in the
 * calling scope (e.g. $db_user, $_SESSION). Missing fields and non-string
 * values (arrays like "field[]=x") become an empty string.
 *
 * Usage: extract(se_sanitize_fields(['user_firstname', 'user_lastname']));
 * or use the returned array directly.
 *
 * @param array $fields allowed field names
 * @param array|null $source input array, defaults to $_POST
 * @return array field => sanitized string
 */
function se_sanitize_fields(array $fields, ?array $source = null): array {

	$source = $source ?? $_POST;
	$data = [];

	foreach ($fields as $field) {
		$value = $source[$field] ?? '';
		$data[$field] = is_string($value) ? sanitizeUserInputs($value) : '';
	}

	return $data;
}

/**
 * Read a fixed list of fields from user input (default $_POST) as typed, for
 * tables that store raw text (see se_db_is_raw()) - the field types clean the
 * values on write, escaping happens on output. Missing fields and non-string
 * values become an empty string.
 *
 * @param array $fields field names
 * @param array|null $source defaults to $_POST
 * @return array<string, string>
 */
function se_raw_fields(array $fields, ?array $source = null): array {

	$source = $source ?? $_POST;
	$data = [];

	foreach ($fields as $field) {
		$value = $source[$field] ?? '';
		$data[$field] = is_string($value) ? trim($value) : '';
	}

	return $data;
}

/**
 * Clean HTML from a WYSIWYG field with HTMLPurifier - removes scripts,
 * event handlers, javascript: links and other active content, keeps the
 * usual formatting (links, images, tables, inline styles, ids, classes).
 * Iframes are kept if their source is a https url on one of the hosts in
 * $se_embed_hosts (config.php). Non-string values become an empty string.
 *
 * @param mixed $html untrusted HTML
 * @return string
 */
function se_purify_html($html): string {

	global $se_embed_hosts;
	static $purifier = null;

	if(!is_string($html) || trim($html) === '') {
		return '';
	}

	if($purifier === null) {
		$config = HTMLPurifier_Config::createDefault();
		$config->set('Attr.EnableID', true);
		$config->set('Attr.AllowedFrameTargets', ['_blank']);
		$config->set('Attr.AllowedRel', ['nofollow', 'noopener', 'noreferrer']);

		// embeds - "host" or "host/path". The host must match exactly, so
		// "www.youtube.com.example.org" fails; a path is a prefix. Addresses
		// with ".." are rejected, the browser would leave the path with them.
		$embed_sources = [];
		foreach((array) ($se_embed_hosts ?? []) as $entry) {
			if(!is_string($entry) || trim($entry) === '') {
				continue;
			}
			$entry = preg_replace('#^https?://#i', '', trim($entry));
			$parts = explode('/', $entry, 2);
			if(isset($parts[1]) && $parts[1] !== '') {
				$embed_sources[] = preg_quote($parts[0].'/'.$parts[1], '%');
			} else {
				$embed_sources[] = preg_quote($parts[0], '%').'(/|\?|$)';
			}
		}
		if(count($embed_sources) > 0) {
			$config->set('HTML.SafeIframe', true);
			$config->set('URI.SafeIframeRegexp', '%^(?!.*(\.\.|\%2e))https://('.implode('|', $embed_sources).')%i');
		}

		// the default cache folder inside vendor/ is often not writable
		$cache_dir = SE_CONTENT.'/cache/htmlpurifier';
		if(!is_dir($cache_dir)) {
			mkdir($cache_dir, 0755, true);
		}
		if(is_writable($cache_dir)) {
			$config->set('Cache.SerializerPath', $cache_dir);
		} else {
			$config->set('Cache.DefinitionImpl', null);
		}

		// attributes of current embed codes HTMLPurifier doesn't know yet -
		// raise the revision when changing them, the definition is cached.
		// Must come last, getting the definition finalizes the config.
		$config->set('HTML.DefinitionID', 'se-embeds');
		$config->set('HTML.DefinitionRev', 1);
		if($def = $config->maybeGetRawHTMLDefinition()) {
			$def->addAttribute('iframe', 'allowfullscreen', 'Bool');
			$def->addAttribute('iframe', 'allow', 'Text');
			$def->addAttribute('iframe', 'referrerpolicy', 'Enum#no-referrer,no-referrer-when-downgrade,origin,origin-when-cross-origin,same-origin,strict-origin,strict-origin-when-cross-origin,unsafe-url');
		}

		$purifier = new HTMLPurifier($config);
	}

	return $purifier->purify($html);
}

/**
 * remove tags [include] [script] [plugin] and [snippet]
 */

function clean_visitors_input($text) {

	$text = preg_replace("/\[snippet](.*?)\[\/snippet]/si","",$text);
	$text = preg_replace("/\[script](.*?)\[\/script]/si","",$text);
	$text = preg_replace("/\[include](.*?)\[\/include]/si","",$text);
	$text = preg_replace("/\[plugin=(.*?)](.*?)\[\/plugin]/si","",$text);
    $text = preg_replace("/\[image=(.*?)](.*?)\[\/image]/si","",$text);
    $text = preg_replace("/\[file=(.*?)](.*?)\[\/file]/si","",$text);

    $text = sanitizeUserInputs($text,"str","");
	
	return $text;

}

/**
 * sanitize inputs for pages
 * we use this for new pages or update pages
 *
 * @param array $data $_POST Data
 * @return array
 */
/**
 * robots rules a page can set besides noindex/nofollow,
 * shared by the page form (chips) and se_sanitize_page_inputs() (whitelist)
 *
 * @return string[]
 */
function se_page_robots_rules(): array {
    return ['noarchive', 'nosnippet', 'notranslate', 'noimageindex', 'noodp'];
}

function se_sanitize_page_inputs($data) {

    global $se_settings, $db_content;

    // a converted se_pages stores the texts as typed (escaped on output),
    // before that they were stored with htmlentities (se_return_clean_value)
    $raw = se_db_is_raw('se_pages');

    foreach($data as $key => $val) {

        // main content
        if($key == 'page_content') {
            $sanitized[$key] = $val;
        }

        // strings
        if($key == 'page_title' || $key == 'page_linkname' || $key == 'page_custom_id'
            || $key == 'page_classes' || $key == 'page_custom_classes'
            || $key == 'page_meta_keywords' || $key == 'page_meta_author'
            || $key == 'page_meta_description' || $key == 'page_modul'
            || $key == 'page_language' || $key == 'page_status' || $key == 'page_type_of_use'
            || $key == 'page_target' || $key == 'page_template_stylesheet'
            || $key == 'page_canonical_url') {
            $sanitized[$key] = $raw ? se_clean_text($val) : se_return_clean_value($val);
        }

        // funnel URIs: compared with the requested URL, not converted yet
        // (like the permalinks below)
        if($key == 'page_funnel_uri') {
            $sanitized[$key] = se_return_clean_value($val);
        }

        // filenames
        if($key == 'page_hash') {
            $sanitized[$key] = clean_filename($val);
        }

        // urls
        if($key == 'page_permalink' || $key == 'page_permalink_short' || $key == 'page_redirect') {
            $sanitized[$key] = se_clean_permalink($val);
        }

        // translation urls
        if($key == 'translation_url') {
            if(is_array($val)) {
                $urls = [];
                foreach($val as $k => $v) {
                    $urls[$k] = se_clean_permalink($v);
                }
                $sanitized['page_translation_urls'] = json_encode($urls,JSON_UNESCAPED_UNICODE);
            }
        }

        // integers
        if($key == 'page_priority' || $key == 'page_categories_mode' || $key == 'page_comments' || $key == 'editpage'
            || $key == 'page_redirect_code') {
            $sanitized[$key] = (int) $val;
        }

        // thumbnails
        if($key == 'picker_0') {
            if(count($data['picker_0']) > 1) {
                $page_thumbnail = implode("<->", $_POST['picker_0']);
            } else {
                $pt = $_POST['picker_0'];
                $page_thumbnail = $pt[0];
            }
            $sanitized['page_thumbnail'] = $raw ? se_clean_text($page_thumbnail) : se_return_clean_value($page_thumbnail);
        }

        // password
        if($key == 'page_psw') {
            if($val != '') {
                $sanitized['page_psw'] = password_hash($val, PASSWORD_DEFAULT);
            }
        }
        if($key == 'page_psw_reset') {
            if($val == 'reset') {
                $sanitized['page_psw'] = '';
            }
        }

        // labels
        if($key == 'set_page_labels') {
            if(is_array($val)) {
                sort($val);
                $sanitized['page_labels'] = implode(",", $val);
            }
        }

        // categories
        if($key == 'set_page_categories') {
            if(is_array($val)) {
                sort($val);
                $sanitized['page_categories'] = implode(",", $val);
            }
        }

        // usergroups
        if($key == 'set_usergroup') {
            if(is_array($val)) {
                sort($val);
                $sanitized['page_usergroup'] = implode(",", $val);
            }
        }

        // set_authorized_admins
        if($key == 'set_authorized_admins') {
            if(is_array($val)) {
                sort($val);
                $sanitized['page_authorized_users'] = implode(",", $val);
            }
        }

        // schema.org type of the page, '' = WebPage
        if($key == 'page_schema_type') {
            $sanitized[$key] = in_array($val, se_structured_data_page_types(), true) ? $val : '';
        }

        // page meta robots
        if($key == 'page_meta_robots') {
            if(is_array($val)) {
                sort($val);
                $sanitized['page_meta_robots'] = implode(",", $val);
            }
        }

        // select template
        if($key == 'select_template') {
            $tpl_parts = explode("<|-|>",$val);
            $sanitized['page_template'] = $tpl_parts[0];
            $sanitized['page_template_layout'] = $tpl_parts[1];
        }

        // post categories
        if($key == 'page_post_categories') {
            $sanitized['page_posts_categories'] = implode(",", $val);
        }

        // post types
        if($key == 'page_post_types') {
            if(is_array($val)) {
                $sanitized['page_posts_types'] = implode(",", $val);
            }
        }

        // custom columns
        if(str_starts_with($key,"custom_one_")) {
            $sanitized[$key] = se_return_clean_value($val);
        }
        if(str_starts_with($key,"custom_text_")) {
            $sanitized[$key] = se_return_clean_value($val);
        }
        if(str_starts_with($key,"custom_wysiwyg_")) {
            $sanitized[$key] = $val;
        }

        // addon_values
        if($key == 'addon_values') {
            $sanitized['addon_string'] = se_encode_addon_values(is_array($val) ? $val : null);
        }

        // theme values
        if($key == 'theme_values') {
            if(is_array($val)) {
                $theme_values = [];
                foreach($val as $k => $v) {
                    // raw: as entered (e.g. the HTML of a teaser editor)
                    $theme_values[$k] = $raw ? (string) $v : htmlentities(stripslashes($v), ENT_QUOTES);
                }
                $sanitized['page_template_values'] = json_encode($theme_values,JSON_UNESCAPED_UNICODE);
            }
        }


    }

    $sanitized['page_version'] = (int) $data['page_version']+1;
    $sanitized['page_version_date'] = time();
    $sanitized['page_lastedit'] = time();
    $sanitized['page_meta_date'] = time();
    $sanitized['page_lastedit_from'] = $_SESSION['user_nick'];

    // page_role: single (not in the tree) / portal (this language's root) /
    // tree (placed under a parent - see the Position tab in pages-edit.php).
    // page_sort is only still written for 'portal' (its literal marker - see
    // se_get_portal_page_id() - and there's no equivalent for it in the new
    // fields) and 'single' (kept empty, matching the column default). It's
    // *not* kept in sync for 'tree' pages any more - see
    // install/contents/se_pages.php's "position" column doc for why.
    //
    // position for 'tree' pages is deliberately not set here: it needs this
    // page's own page_id to exclude it from its own sibling query (see
    // se_compute_child_position() in app/functions/functions.pages.php),
    // which only exists once se_save_page()/se_update_page() have actually
    // written the row - they compute and set it as a follow-up step.
    $page_language = $data['page_language'] ?? '';
    $page_role = $data['page_role'] ?? 'single';

    if ($page_role === 'portal') {
        $sanitized['page_sort'] = 'portal';
        $sanitized['page_parent_id'] = null;
        $sanitized['position'] = 0;
    } else if ($page_role === 'single') {
        $sanitized['page_sort'] = '';
        $sanitized['page_parent_id'] = null;
        $sanitized['position'] = 0;
    } else {
        $new_parent_id = $data['new_parent_id'] ?? '';
        $sanitized['page_parent_id'] = $new_parent_id !== ''
            ? (int) $new_parent_id
            : se_get_portal_page_id($db_content, $page_language);
    }

    // resets
    if(!is_array($data['set_authorized_admins'])) {
        $sanitized['page_authorized_users'] = "";
    }
    if(!is_array($data['set_usergroup'])) {
        $sanitized['page_usergroup'] = "";
    }
    if(!is_array($data['set_page_categories'])) {
        $sanitized['page_categories'] = "";
    }
    if(!is_array($data['set_page_labels'])) {
        $sanitized['page_labels'] = "";
    }
    if(!is_array($data['page_post_types'])) {
        $sanitized['page_posts_types'] = "";
    }
    if(!is_array($data['page_post_categories'])) {
        $sanitized['page_posts_categories'] = "";
    }
    if(!is_array($data['theme_values'])) {
        $sanitized['page_template_values'] = "";
    }

    /*
     * the page form sends index/follow as switches (on = allowed) - an unchecked
     * switch is not submitted at all, so the hidden marker page_robots_switches
     * tells us the switches were part of the form. The stored value only lists
     * restrictions, an empty value means "all".
     */
    if(isset($data['page_robots_switches'])) {
        $robots = is_array($data['page_meta_robots'] ?? null) ? $data['page_meta_robots'] : [];
        $robots = array_values(array_intersect(se_page_robots_rules(), $robots));
        if(!isset($data['page_robots_index'])) {
            $robots[] = 'noindex';
        }
        if(!isset($data['page_robots_follow'])) {
            $robots[] = 'nofollow';
        }
        sort($robots);
        $sanitized['page_meta_robots'] = implode(",", $robots);
    }


    return $sanitized;
}

/**
 * @param string $lang
 * @return mixed|string
 */
function se_sanitize_lang_input(string $lang): mixed {
    // Nur Bindestriche erlauben, Unterstriche sofort raus
    if (strpos($lang, '_') !== false) {
        return '';
    }

    // Language[-REGION][-variant]
    if (preg_match('/^[a-z]{2}(?:-[A-Z]{2}(?:-[a-z0-9]+)?)?$/', $lang)) {
        return $lang;
    }

    return '';
}

function se_generate_token() {
    $_SESSION['token'] = bin2hex(random_bytes(35));
    $_SESSION['token_time'] = time();
}

/**
 * @param string $token $_POST['csrf_token']
 * @return void
 */
function se_validate_token($token): void {

    // non-strings (missing field, arrays like "csrf_token[]=x") never match
    $token = is_string($token) ? $token : '';
    $session_token = (string) ($_SESSION['token'] ?? '');

    if($token !== '' && $session_token !== '' && hash_equals($session_token, $token)) {
        return;
    }

    se_csrf_failed();
}

/**
 * Stop a request with a missing or invalid CSRF token: HTTP 403, a short
 * message and a log entry. The most common cause is harmless - the session
 * expired while the form was open - so the message asks to reload the page.
 * Runs before the language files are loaded in the frontend, so the text is
 * English. Log entries are limited to 20 per hour (bots posting forms). Cases
 * with a logged-in user have their own limit: only those can be a real attack
 * on an account, bots must not be able to use up their log entries.
 */
function se_csrf_failed(): never {

    global $db_content;

    $nick = (string) ($_SESSION['user_nick'] ?? '');
    $log_bucket = $nick !== '' ? 'csrf_log_user' : 'csrf_log';

    if(isset($db_content) && function_exists('se_rate_limit_exceeded') && !se_rate_limit_exceeded($log_bucket, 20, 3600, false)) {
        se_rate_limit_add($log_bucket, 3600, false);
        $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH);
        se_log_event('csrf', 'CSRF token missing or invalid: '.substr($path, 0, 200), 5, $nick !== '' ? $nick : 'system');
    }

    $message = 'The form has expired or was sent from another page. Please reload the page and try again.';

    http_response_code(403);
    header('Cache-Control: no-store');

    if(isset($_SERVER['HTTP_HX_REQUEST'])) {
        header('Content-Type: text/plain; charset=utf-8');
        echo $message;
        exit;
    }

    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="robots" content="noindex"><title>403 Forbidden</title></head>';
    echo '<body style="font-family:system-ui,sans-serif;max-width:40rem;margin:4rem auto;padding:0 1rem">';
    echo '<h1>403 Forbidden</h1><p>'.$message.'</p><p><a href="/">Home</a></p>';
    echo '</body></html>';
    exit;
}

/**
 * Checks if the current user agent matches any known search engine bot from the global bot list.
 *
 * @return bool Returns true if the user agent matches a bot, false otherwise.
 */
function se_is_bot(): bool {
    global $se_bot_list;
    $ua = strtolower($_SERVER['HTTP_USER_AGENT'] ?? '');
    foreach ($se_bot_list as $bot) {
        if (str_contains($ua, strtolower($bot))) {
            return true;
        }
    }
    return false;
}

/**
 * generate a slug from string,
 * for example, from the title of a product filter
 *
 * @param string $title plain text, not html-encoded
 * @param string $fallback
 * @return string
 */
function se_generate_slug(string $title, string $fallback = 'unknown'): string
{
    // mb_strtolower: strtolower() leaves Ä, Ö, Ü as they are, they would not be
    // replaced below and then removed as "not a-z" (Öko -> ko)
    $slug = mb_strtolower(trim($title), 'UTF-8');

    // Replace German umlauts and ß
    $slug = str_replace(
        ['ä', 'ö', 'ü', 'ß'],
        ['ae', 'oe', 'ue', 'ss'],
        $slug
    );

    // Characters without an ASCII form (e.g. emoji, non-latin scripts) would make
    // iconv fail for the whole string (-> fallback), they become separators first
    $slug = preg_replace('/[^\p{Latin}\p{N}]+/u', ' ', $slug) ?? $slug; // null: invalid UTF-8

    // Transliterate other accents (café -> cafe) - iconv may add marks like ' or ?
    // on some systems (caf'e). The title's own punctuation is a blank already,
    // so these marks come from iconv and are removed, not turned into dashes
    $transliterated = iconv('UTF-8', 'ASCII//TRANSLIT', $slug);
    if ($transliterated !== false) {
        $slug = strtolower(str_replace(["'", '"', '`', '^', '~', '?'], '', $transliterated));
    }

    // Replace everything that's not a-z or 0-9 with "-"
    // (this also collapses multiple dashes)
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug) ?? '';

    // Trim dashes
    $slug = trim($slug, '-');

    // Fallback if empty
    if ($slug === '') {
        $slug = $fallback;
    }

    return $slug;
}
