<?php
	
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\SMTP;
use PHPMailer\PHPMailer\Exception;

/**
 * global functions
 * are used in frontend and backend
 * 
 */

include_once 'functions.helpers.php';
include_once 'functions.sanitizer.php';
include_once 'functions.posts.php';
include_once 'functions.shop.php';
include_once 'functions.wishlist.php';
include_once 'functions.password.php';
include_once 'functions.user.php';
include_once 'functions.user_delete.php';
include_once 'functions.twofactor.php';
include_once 'functions.pages.php';
include_once 'functions.snippets.php';
include_once 'functions.editors.php';
include_once 'functions.tags.php';
include_once 'functions.img.php';
include_once 'functions.api.php';
include_once 'functions.structured-data.php';

/**
 * Retrieves all active system preferences
 *
 * This function is a core component for loading system configuration.
 * It fetches all active settings for the "se" module from the database.
 * Typically used during system initialization or whenever configuration
 * data is needed.
 *
 * @return array An array containing all active settings from the database.
 *               The structure matches the database schema of the se_options table.
 *               Returns an empty array if no settings are found.
 *
 * @global object $db_content Database connection object
 */

function se_get_preferences(): array
{
    $prefs = se_get_preferences_from_cache();

    if ($prefs !== null) {
        return $prefs;
    }

    return se_build_preferences_cache();
}

/**
 * path to the preferences cache file - cache directory is created on first use
 */
function se_getPreferencesCachePath() {

    $dir = SE_CONTENT . '/cache/preferences';
    if (!is_dir($dir)) {
        mkdir($dir, SE_DIR_PERMISSIONS, true);
    }

    return $dir . '/options.json';
}

/**
 * read the cached "se" module preferences
 * @return array|null null if no valid cache file exists
 */
function se_get_preferences_from_cache() {

    $cache_file = se_getPreferencesCachePath();

    if (!file_exists($cache_file) || !is_readable($cache_file)) {
        return null;
    }

    $content = file_get_contents($cache_file);
    if ($content === false) {
        return null;
    }

    $data = json_decode($content, true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        return null;
    }

    return $data;
}

/**
 * rebuild the preferences cache file from the database and return the fresh data.
 * called after every write to the "se" module options (se_write_option() in
 * acp/core/functions.php, se_write_branding_option() in acp/core/widgets/upload.php)
 * so the cache is never stale for longer than the request that changed it -
 * every frontend request otherwise did a full "SELECT *" on every single
 * page view.
 *
 * @return array the freshly read preferences (same shape se_get_preferences() returns)
 */
function se_build_preferences_cache(): array {

    global $db_content;

    $prefs = $db_content->select("se_options", "*", [
        "option_module" => "se"
    ]);

    $cache_file = se_getPreferencesCachePath();
    file_put_contents($cache_file, json_encode($prefs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    return $prefs;
}


/**
 * Retrieves all legal pages from the database
 *
 * Returns all pages that are marked as legal documents, such as
 * imprint, privacy policy, and other legal content.
 * Results are filtered by the current language setting.
 *
 * @return array Array of legal pages containing page_linkname, page_title,
 *               page_permalink and page_type_of_use for each page
 *
 * @global object $db_content Database connection object
 * @global string $languagePack Current active language code
 */
function se_get_legal_pages(): array
{
	global $db_content;
	global $languagePack;
	
	$pages = $db_content->select("se_pages", ["page_linkname","page_title","page_permalink","page_type_of_use"], [
		"AND" => [
			"page_language" => $languagePack,
			"page_type_of_use" => ["imprint", "privacy_policy", "legal"]
		]
	]);

	// in the stored format from before raw data storage, see se_page_legacy_row()
	return array_map('se_page_legacy_row', $pages ?: []);
}

/**
 * a row of se_media in the stored format from before raw data storage:
 * themes got the fields of the media form (title, alt text, caption, ...)
 * with htmlentities. Rows of an unconverted table are returned unchanged.
 * Transitional, remove in V3.
 *
 * @param array $media
 * @return array
 */
function se_media_legacy_row(array $media): array {
    return se_db_legacy_row('se_media', $media, array_fill_keys([
        'media_title', 'media_keywords', 'media_url', 'media_alt', 'media_text',
        'media_credit', 'media_license', 'media_version', 'media_notes'
    ], 'entities'));
}

/**
 * get data from se_media
 * by filename
 *
 */

function se_get_media_data($filename,$lang=NULL) {

    global $db_content;
    $media_data = $db_content->get("se_media","*",[

        "AND" => [
            "media_file[~]" => "$filename",
            "media_lang[~]" => "$lang"
        ]
    ]);

    // themes get the stored format from before raw data storage
    return is_array($media_data) ? se_media_legacy_row($media_data) : $media_data;
}


/**
 * Retrieves media entry from database by its ID
 *
 * @param int $id Media entry ID
 * @return array|false Media data array or false if not found
 */
function se_get_media_data_by_id($id): bool|array
{

    global $db_content;
    $media_data = $db_content->get("se_media","*",[
        "media_id" => $id
    ]);

    return is_array($media_data) ? se_media_legacy_row($media_data) : $media_data;
}


/**
 * path to the categories cache file
 * cache directory is created on first use
 */
function se_getCategoriesCachePath() {

	$dir = SE_CONTENT . '/cache/categories';
	if (!is_dir($dir)) {
		mkdir($dir, SE_DIR_PERMISSIONS, true);
	}

	return $dir . '/categories.json';
}

/**
 * get all categories
 * order by cat_sort
 * reads from cache when available, falls back to the database
 */

function se_get_categories() {
	global $db_content;

	$cache_file = se_getCategoriesCachePath();
	if (file_exists($cache_file) && is_readable($cache_file)) {
		$content = file_get_contents($cache_file);
		if ($content !== false) {
			$categories = json_decode($content, true);
			if (json_last_error() === JSON_ERROR_NONE) {
				return $categories;
			}
		}
	}

	$categories = $db_content->select("se_categories", "*",
	[
		"ORDER" => ["cat_sort" => "DESC"]
	]);
	return $categories;
}

/**
 * rebuild the categories cache file from the database
 * called after category create/update/delete in the ACP
 */
function se_updateCategoriesCache() {
	global $db_content;

	$categories = $db_content->select("se_categories", "*",
	[
		"ORDER" => ["cat_sort" => "DESC"]
	]);

	$cache_file = se_getCategoriesCachePath();
	file_put_contents($cache_file, json_encode($categories, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

/**
 * A category row in the form themes got before raw data storage
 *
 * se_categories stores plain text raw (raw data storage). Smarty themes print the
 * values unescaped and expect them html-encoded, so they are escaped here,
 * where the categories are handed to the frontend. The values of the theme
 * fields (cat_template_values) were stored with htmlentities() and are
 * encoded the same way. Teaser and text are HTML and stay as they are.
 *
 * @param array $category row from se_categories / se_get_categories()
 * @return array
 */
function se_category_for_theme(array $category): array {

	foreach(['cat_name', 'cat_title', 'cat_description', 'cat_keywords'] as $key) {
		if(isset($category[$key])) {
			$category[$key] = se_esc(se_db_text('se_categories', $category[$key]));
		}
	}

	$values = json_decode((string) ($category['cat_template_values'] ?? ''), true);
	if(is_array($values)) {
		foreach($values as $key => $value) {
			if(is_string($value)) {
				$values[$key] = htmlentities(se_db_text('se_categories', $value), ENT_QUOTES, 'UTF-8');
			}
		}
		$category['cat_template_values'] = json_encode($values, JSON_UNESCAPED_UNICODE);
	}

	return $category;
}


/**
 * a row of se_comments in the stored format from before raw data storage:
 * themes got name, mail and text of comments html-encoded, the line breaks
 * of the text with <br /> (nl2br). Votes and guest list confirmations, rows
 * of an unconverted table are returned unchanged. Transitional, remove in V3.
 *
 * @param array $comment
 * @return array
 */
function se_comment_legacy_row(array $comment): array {
	if(!in_array($comment['comment_type'] ?? '', ['p', 'b', 'c'], true) || !se_db_is_raw('se_comments')) {
		return $comment;
	}
	$comment = se_db_legacy_row('se_comments', $comment, [
		'comment_author' => 'chars', 'comment_author_mail' => 'chars'
	]);
	if(isset($comment['comment_text']) && is_string($comment['comment_text'])) {
		$comment['comment_text'] = nl2br(htmlspecialchars($comment['comment_text'], ENT_QUOTES, 'UTF-8'));
	}
	return $comment;
}

/**
 * get all comments
 * $filter = array()
 * $filter['type'] -> p|b|c
 * $filter['status'] -> all|1|2
 */

function se_get_comments($start,$limit,$filter) {
	
	global $db_content;
	
	if(empty($start)) {
		$start = 0;
	}
	if(empty($limit)) {
		$limit = 100;
	}

    if(!isset($filter['status'])) {
        $filter['status'] = 2;
    }
	
	$filter_type = $filter['type'];
	if($filter_type == 'all') {
		$filter_type = ["p","b","c"];
	}



	if($filter['status'] == 'all') {
		$comment_status = ["1","2"];
	} else if($filter['status'] == '1') {
		$comment_status = "1";
	} else {
		$comment_status = 2;
	}
	
	
	$filter_relation_id = $filter['relation_id'];
	
	if($filter_relation_id == 'all') {

		$comments = $db_content->select("se_comments", "*",[
				"AND" => [
				"comment_type" => $filter_type,
				"comment_status" => $comment_status
			],
				"LIMIT" => [$start,$limit],
				"ORDER" => ["comment_time" => "DESC"]
		]);

	} else {

		$comments = $db_content->select("se_comments", "*",[
				"AND" => [
				"comment_type" => $filter_type,
				"comment_relation_id" => $filter_relation_id,
				"comment_status" => $comment_status
			],
				"LIMIT" => [$start,$limit],
				"ORDER" => ["comment_time" => "ASC"]
		]);		
		
	}
	
	// themes get the stored format from before raw data storage
	return array_map('se_comment_legacy_row', $comments);
}

/**
 * return a single comment, e.g. to show what a reply is answering to
 * @param int $comment_id
 * @return array|null
 */
function se_get_comment($comment_id) {

	global $db_content;

	$comment_id = (int) $comment_id;
	if($comment_id <= 0) {
		return null;
	}

	$comment = $db_content->get("se_comments", "*", ["comment_id" => $comment_id]);
	return is_array($comment) ? se_comment_legacy_row($comment) : null;
}

/**
 * @param $array
 * @param $data
 * @return void
 */

function se_build_thread_array(&$array, $data) {

    $comment_time = date('d.m.Y H:i',$data['comment_time']);
    /* default avatar image */
    $comment_avatar = '/themes/default/images/avatar.jpg';
    /* if it's a registrated user and if there is an avatar, use it */
    if($data['comment_author_id'] != '') {
        $check_avatar = SE_CONTENT.'avatars/'.md5($data['comment_author']).'.png';
        if(is_file($check_avatar)) {
            $comment_avatar = SE_CONTENT.'/avatars/'.md5($data['comment_author']).'.png';
        }
    }

    $avatar_img_src = $comment_avatar;
    /* keep the relation typed (page, post or product), so a reply doesn't
       end up stored under the wrong relation */
    if($data['comment_type'] == 'p') {
        $relation_param = 'page_id';
    } else if($data['comment_type'] == 'c') {
        $relation_param = 'product_id';
    } else {
        $relation_param = 'post_id';
    }
    $a_url = '/xhr/se/comments/?form=comments&parent_id='.$data['comment_id'].'&'.$relation_param.'='.$data["comment_relation_id"].'#comment-form';

    if ($data["comment_parent_id"] == 0 OR $data["comment_parent_id"] == NULL) {
        $array[] = [
            "id" => $data["comment_id"],
            "author" => $data["comment_author"],
            "text" => $data["comment_text"],
            "avatar_img_src" => $avatar_img_src,
            "url_answer_comment" => $a_url,
            "time" => $comment_time,
            "childs" => []
        ];

        return;
    }
    foreach($array as &$e) {
        if ($e["id"] == $data["comment_parent_id"]) {
            $e["childs"][] = [
                "id" => $data["comment_id"],
                "author" => $data["comment_author"],
                "text" => $data["comment_text"],
                "avatar_img_src" => $avatar_img_src,
                "url_answer_comment" => $a_url,
                "time" => $comment_time,
                "childs"=> []
            ];

            break;
        }
        se_build_thread_array($e["childs"], $data);
    }
}


/**
 * What a comment request is about - from 'product_id', 'post_id' or
 * 'page_id' (checked in this order, like the comment block in app/app.php).
 *
 * @param array $data request data ($_GET or $_POST)
 * @return array|null ['type' => 'c'|'b'|'p', 'relation_id' => int] or null
 */
function se_comment_target(array $data): ?array {

	$types = ['product_id' => 'c', 'post_id' => 'b', 'page_id' => 'p'];
	foreach($types as $key => $type) {
		if(isset($data[$key]) && is_numeric($data[$key]) && (int) $data[$key] > 0) {
			return ['type' => $type, 'relation_id' => (int) $data[$key]];
		}
	}

	return null;
}

/**
 * Whether the comments of a page, post or product may be read and written:
 * comments are switched on globally and for the entry, the entry is visible
 * to the visitor (no draft) and - for pages - not locked by a page password
 * the visitor hasn't entered (see template-setup.php).
 *
 * With $for_writing, new comments must also still be open: they are closed
 * comments_autoclose seconds after the reference date (posts and products:
 * release date, pages: last edit). Existing comments stay readable.
 *
 * @param string $type 'p' page, 'b' post, 'c' product
 * @param int $relation_id id of the page, post or product
 * @param bool $for_writing also check that the entry is not auto-closed
 * @return bool
 */
function se_comments_allowed(string $type, int $relation_id, bool $for_writing = false): bool {

	global $db_content, $db_posts, $se_settings;

	if((int) ($se_settings['comments_mode'] ?? 1) === 3 || $relation_id <= 0) {
		return false;
	}

	$can_see_drafts = se_frontend_visitor_can_see_drafts();

	if($type === 'p') {
		$page = $db_content->get("se_pages", ["page_comments", "page_status", "page_psw", "page_lastedit"], [
			"page_id" => $relation_id
		]);
		if(!is_array($page) || (int) $page['page_comments'] !== 1) {
			return false;
		}
		if($page['page_status'] === 'draft' && !$can_see_drafts) {
			return false;
		}
		$page_psw = (string) ($page['page_psw'] ?? '');
		if($page_psw !== '' && ($_SESSION['page_psw'] ?? '') !== $page_psw) {
			return false;
		}
		return !$for_writing || !se_comments_autoclosed((int) $page['page_lastedit']);
	}

	if($type === 'b') {
		$post = se_get_post_data($relation_id);
		if(!is_array($post) || (int) $post['post_comments'] !== 1
			|| !($can_see_drafts || se_post_is_publicly_visible($post))) {
			return false;
		}
		return !$for_writing || !se_comments_autoclosed((int) $post['post_releasedate']);
	}

	if($type === 'c') {
		$product = $db_posts->get("se_products", "*", [
			"id" => $relation_id
		]);
		if(!is_array($product) || (int) $product['comments'] !== 1
			|| !($can_see_drafts || se_product_is_publicly_visible($product))) {
			return false;
		}
		return !$for_writing || !se_comments_autoclosed((int) $product['releasedate']);
	}

	return false;
}

/**
 * Whether the comment function of an entry is closed by the setting
 * comments_autoclose (seconds after $reference_time). 0 or empty = never.
 *
 * @param int $reference_time unix timestamp the period starts from
 * @return bool
 */
function se_comments_autoclosed(int $reference_time): bool {

	global $se_settings;

	$autoclose = (int) ($se_settings['comments_autoclose'] ?? 0);
	if($autoclose <= 0 || $reference_time <= 0) {
		return false;
	}

	return time() > $reference_time + $autoclose;
}

/**
 * store a comment
 * @param array $data 'input_name' 'input_mail' 'input_comment'
 * @return mixed id of the inserted comment
 */

function se_write_comment($data) {
	
	global $db_content, $se_settings;

	// comments_mode: 1 = must be approved by an admin, 2 = appear immediately,
	// 3 = comment function deactivated. Read from $se_settings - the former
	// $prefs_comments_mode global was never set, so mode 1 never took effect.
	$comments_mode = (int) ($se_settings['comments_mode'] ?? 1);

	// the form is hidden when comments are deactivated, but the endpoint
	// must refuse direct POSTs as well
	if($comments_mode === 3) {
		return 0;
	}

	if(!is_string($data['input_mail'] ?? null) || !filter_var(trim($data['input_mail']), FILTER_VALIDATE_EMAIL)) {
		return 0;
	}

	if($data['input_name'] != '' && $data['input_mail'] != '' && $data['input_comment'] != '') {
	
		// raw text once se_comments is converted (the field types clean the
		// values on write, see install/contents/se_comments.php), html-encoded before
		$raw = se_db_is_raw('se_comments');

		// only the text fields - the ids below are read from $data and cast to int
		if($raw) {
			$input_name = se_clean_text($data['input_name']);
			$input_mail = trim((string) $data['input_mail']);
			$input_comment = se_clean_text($data['input_comment'], true);
		} else {
			[
				'input_name' => $input_name,
				'input_mail' => $input_mail,
				'input_comment' => $input_comment
			] = se_sanitize_fields(['input_name', 'input_mail', 'input_comment'], $data);
		}

		$relation_id = null;
		$parent_id = null;
		$type = 'p';
		$comment_status = 2;
		
		if($comments_mode === 1) {
			$comment_status = 1;
		}
		
		$comment_time = time();

		// only for an existing entry with comments switched on (and an unlocked page),
		// which is not closed by comments_autoclose
		$target = se_comment_target($data);
		if($target === null || !se_comments_allowed($target['type'], $target['relation_id'], true)) {
			return 0;
		}
		$type = $target['type'];
		$relation_id = $target['relation_id'];

		if($raw) {
			// characters, not bytes - a cut can't split an umlaut anymore
			$input_name = mb_substr($input_name, 0, 30);
			$input_mail = mb_substr($input_mail, 0, 50);
			$input_comment = mb_substr($input_comment, 0, 500);
		} else {
			if(strlen($input_name) > 30) {
				$input_name = substr($input_name, 0,30);
			}

			if(strlen($input_mail) > 50) {
				$input_mail = substr($input_mail, 0,50);
			}

			if(strlen($input_comment) > 500) {
				$input_comment = substr($input_comment, 0,500);
			}
		}
		
		// an answer must belong to the same page, post or product as its comment
		if(is_numeric($data['parent_id'] ?? null) && (int) $data['parent_id'] > 0) {
			$parent = se_get_comment((int) $data['parent_id']);
			if(!is_array($parent) || $parent['comment_type'] !== $type || (int) $parent['comment_relation_id'] !== $relation_id) {
				return 0;
			}
			$parent_id = (int) $data['parent_id'];
		}

		if(is_numeric($_SESSION['user_id'])) {
			$comment_author_id = $_SESSION['user_id'];
		} else {
			$comment_author_id = '';
		}
		
		
		// the line breaks stay \n in raw text, se_comment_legacy_row() adds the <br />
		if(!$raw) {
			$input_comment = nl2br($input_comment);
		}
		
		
		$db_content->insert("se_comments", [
			"comment_type" =>  $type,
			"comment_relation_id" =>  $relation_id,
			"comment_parent_id" =>  $parent_id,
			"comment_status" =>  $comment_status,
			"comment_time" =>  $comment_time,
			"comment_author" =>  $input_name,
			"comment_author_id" =>  $comment_author_id,
			"comment_author_mail" =>  $input_mail,
			"comment_text" =>  $input_comment
		]);
		
		$insert_id = $db_content->id();
		
		return $insert_id;
		
	}
}


/**
 * return the first $nbr words of a string
 * @param string $string
 * @param int $nbr
 * @return string
 */
function se_return_words_str(string $string, int $nbr=5): string {
    $short_string = implode(' ', array_slice(explode(' ', $string), 0, $nbr));

    if(strlen($short_string) < strlen($string)) {
        $short_string .= ' (...)';
    }
    return $short_string;
}


/**
 * sending e-mails
 * store your smtp settings in /content/config_smtp.php
 *
 * Before sending, the mail runs through the global filter hook 'mail.send'
 * (see app/hooks/hooks-map.php). With $se_send_mails = false (data/config.php)
 * nothing is sent - the mail is logged and reported as sent, so registration,
 * checkout etc. go on as usual.
 *
 * @param array $recipient 'mail' and 'name'
 * @param string $subject subject of the email
 * @param string $message string/html content of the email
 * @param bool $bcc_admin send a copy to the notify address (or the mailer address)
 * @param array<int, string> $attachments absolute paths of files to attach
 * @return int|string 1 if success or ErrorInfo if failed
 * @throws Exception
 */


function se_send_mail($recipient,$subject,$message,$bcc_admin=false,array $attachments=[]) {

    global $se_settings, $se_send_mails;
    global $smtp_host, $smtp_port, $smtp_encryption, $smtp_username, $smtp_psw;
    $prefs_mailer_adr = $se_settings['mailer_adr'];
    $prefs_mailer_name = $se_settings['mailer_name'];
    $prefs_mailer_type = $se_settings['mailer_type'];

	$subject = preg_replace( "/(content-type:|bcc:|cc:|to:|from:)/im", "", $subject );
	$message = preg_replace( "/(content-type:|bcc:|cc:|to:|from:)/im", "", $message );

    // plugins can change the mail or stop it (return false). The global hooks
    // are not loaded on every request (e.g. the backend login), hence the check.
    if(function_exists('se_apply_global_filters')) {
        $filtered = se_apply_global_filters('mail.send', [
            'recipient' => $recipient,
            'subject' => $subject,
            'message' => $message,
            'bcc_admin' => $bcc_admin
        ]);
        if(!is_array($filtered)) {
            se_log_event('mail_stopped', 'Mail not sent, stopped by a plugin: '.$subject, 3, 'system');
            return 'Mail not sent (stopped by a plugin)';
        }
        $recipient = $filtered['recipient'] ?? $recipient;
        $subject = (string) ($filtered['subject'] ?? $subject);
        $message = (string) ($filtered['message'] ?? $message);
        $bcc_admin = (bool) ($filtered['bcc_admin'] ?? $bcc_admin);
    }

    // sending switched off - log it (without the address) and report success
    if(($se_send_mails ?? true) === false) {
        se_log_event('mail_suppressed', 'Mail not sent ($se_send_mails = false): '.$subject, 3, 'system');
        return 1;
    }


	
	$mail = new PHPMailer(true);
	
	if($prefs_mailer_type == 'smtp') {
		/* sending via smtp */

	  $mail->isSMTP();
	  $mail->Host = "$smtp_host";
	  $mail->SMTPAuth = true;
	  $mail->Username   = "$smtp_username";
	  $mail->Password   = "$smtp_psw";
	  if($smtp_encryption != '') {
	  	$mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
	  }
	  $mail->Port = $smtp_port;
	
	  $mail->setFrom("$prefs_mailer_adr", "$prefs_mailer_name");
	  $mail->addAddress($recipient['mail'], $recipient['name']);
    }

	$mail->setFrom("$prefs_mailer_adr", "$prefs_mailer_name");
	$mail->addAddress($recipient['mail'], $recipient['name']);

    if($bcc_admin) {
        if($se_settings['notify_mail'] != '') {
            $mail->addBCC($se_settings['notify_mail']);
        } else {
            $mail->addBCC($se_settings['mailer_adr']);
        }
    }
	   
	$mail->isHTML(true);
	$mail->CharSet = 'utf-8';
	$mail->Subject = "$subject";
	$mail->Body = "$message";

	foreach($attachments as $attachment) {
		if(is_file($attachment)) {
			$mail->addAttachment($attachment, basename($attachment));
		}
	}

	  
	if(!$mail->send()) {
        $fail = 'Mailer Error: ' . $mail->ErrorInfo;
        $return = $fail;
	} else {
        $return = 1;
	}
	return $return;
}

/**
 * @param array $recipient 'type', 'name' and 'mail'
 * @param integer $order the order id
 * @param string $reason this will change the subject
 * @return int|string
 * @throws Exception
 */

function se_send_order_status($recipient,$order,$reason): int|string {

    global $se_settings, $lang, $languagePack;

    $order_id = (int) $order;
    $this_order = se_get_order_details($order_id);
    $tax_grouped = [];

    if($recipient['type'] == 'client') {
        // get client data; guest orders have no se_user row (user_id is null),
        // so fall back to the mail/name already stored on the order itself
        $user_data = se_get_userdata_by_id($this_order['user_id']);
        if (!empty($user_data)) {
            $recipient['name'] = $user_data['user_firstname'].' '.$user_data['user_lastname'];
            $recipient['mail'] = $user_data['user_mail'];
        } else {
            $recipient['mail'] = $this_order['order_invoice_mail'];
        }
        if($recipient['mail'] == '') {
            return 'error';
        }
    } else {
        // send it to admin
        $recipient['name'] = $se_settings['mailer_name'];
        $recipient['mail'] = $se_settings['mailer_adr'];
    }

    if($reason == 'notification') {
        $subject = $lang['mail_subject_order_notify']. ' (#'.$this_order['order_nbr'].')';
        $salutation = se_get_snippet("mail_salutation_order_notify",$languagePack,"content");
    } else if($reason == 'change_payment_status') {
        $subject = $lang['mail_subject_order_change_status_pm']. ' (#'.$this_order['order_nbr'].')';
        $salutation = se_get_snippet("mail_salutation_order_change_status_pm",$languagePack,"content");
    } else if($reason == 'change_shipping_status') {
        $subject = $lang['mail_subject_order_change_status_shipping']. ' (#'.$this_order['order_nbr'].')';
        $salutation = se_get_snippet("mail_salutation_change_status_shipping",$languagePack,"content");
    } else if($reason == 'order_confirmation') {
        $subject = $lang['mail_subject_order_sent']. ' (#'.$this_order['order_nbr'].')';
        $salutation = se_get_snippet("mail_salutation_order_confirmation",$languagePack,"content");
    } else {
        $subject = $lang['mail_subject_order_changed']. ' (#'.$this_order['order_nbr'].')';
        $salutation = se_get_snippet("mail_salutation_order_changed",$languagePack,"content");
    }

    // html already - escaped address lines joined with <br> (se_order_legacy_row()),
    // decoding them would turn escaped markup into active html in the mail
    $order_invoice_address = $this_order['order_invoice_address'];
    $order_shipping_address = $this_order['order_shipping_address'];

    $mail_data['body_tpl'] = 'send-order-status.tpl';
    $mail_data['subject'] = $subject;
    $mail_data['salutation'] = $subject;
    if($salutation != "") {
        $mail_data['salutation'] = $salutation;
    }

    $order_time = date("H:i",$this_order['order_time']);
    $order_date = date("d.m.Y",$this_order['order_time']);

    $mail_data['salutation'] = str_replace("{order_nbr}",$this_order['order_nbr'],$mail_data['salutation']);
    $mail_data['salutation'] = str_replace("{order_time}",$order_time,$mail_data['salutation']);
    $mail_data['salutation'] = str_replace("{order_date}",$order_date,$mail_data['salutation']);

    $build_html_mail = se_build_html_file($mail_data);

    if($this_order['order_status_payment'] == 2) {
        $build_html_mail = str_replace("{payment_status}",$lang['status_payment_paid'],$build_html_mail);
    } else {
        $build_html_mail = str_replace("{payment_status}",$lang['status_payment_open'],$build_html_mail);
    }
    if($this_order['order_status_shipping'] == 2) {
        $build_html_mail = str_replace("{shipping_status}",$lang['status_shipping_done'],$build_html_mail);
    } else {
        $build_html_mail = str_replace("{shipping_status}",$lang['status_shipping_open'],$build_html_mail);
    }
    $payment_plugin = basename($this_order['order_payment_type']);
    $payment_plugin_name = $payment_plugin;
    $payment_plugin_info = SE_ROOT.'/plugins/'.$payment_plugin.'/info.json';
    if(is_file($payment_plugin_info)) {
        $payment_plugin_data = json_decode(file_get_contents($payment_plugin_info), true);
        if(!empty($payment_plugin_data['addon']['name'])) {
            $payment_plugin_name = $payment_plugin_data['addon']['name'];
        }
    }

    $build_html_mail = str_replace("{order_nbr}",$this_order['order_nbr'],$build_html_mail);
    $build_html_mail = str_replace("{payment_type}",htmlspecialchars($payment_plugin_name),$build_html_mail);
    $build_html_mail = str_replace("{invoice_address}",$order_invoice_address,$build_html_mail);
    $build_html_mail = str_replace("{shipping_address}",$order_shipping_address,$build_html_mail);
    $price_total = se_post_print_currency($this_order['order_price_total']);
    $build_html_mail = str_replace("{price_total}",$price_total,$build_html_mail);

    $order_products = json_decode($this_order['order_products'],true);
    if(!is_array($order_products)) {
        $order_products = [];
    }

    $all_items_subtotal_net = 0;
    foreach($order_products as $order_product) {
        $all_items_subtotal_net = $all_items_subtotal_net+$order_product['price_net_raw'];
    }

    $products_str = se_build_mail_products($order_products, 'order-products', $this_order['order_currency']);

    // payment costs are part of the total but carry no tax (see app/handlers/checkout.php)
    $payment_costs = (float) se_reformat_payment_costs((string) ($this_order['order_payment_costs'] ?? ''));
    $included_taxes = $this_order['order_price_total']-($all_items_subtotal_net+$this_order['order_shipping_costs']+$payment_costs);

    $build_html_mail = str_replace("{price_subtotal}",se_post_print_currency($all_items_subtotal_net),$build_html_mail);
    $build_html_mail = str_replace("{price_shipping}",se_post_print_currency($this_order['order_shipping_costs']),$build_html_mail);
    $build_html_mail = str_replace("{price_payment}",se_post_print_currency($payment_costs),$build_html_mail);
    $build_html_mail = str_replace("{included_tax}",se_post_print_currency($included_taxes),$build_html_mail);
    $build_html_mail = str_replace("{currency}",$this_order['order_currency'],$build_html_mail);
    $build_html_mail = str_replace("{order_user_comment}",$this_order['order_user_comment'],$build_html_mail);


    $build_html_mail = str_replace("{order_products}",$products_str,$build_html_mail);

    foreach($lang as $key => $val) {
        $search = '{lang_'.$key.'}';
        $build_html_mail = str_replace("$search","$val",$build_html_mail);
    }

    // the EU notice on the legal guarantee has to reach the customer on a durable
    // medium - attached to the order confirmation (see the shop settings)
    $attachments = [];
    if($reason == 'order_confirmation') {
        $warranty_notice = se_shop_label_image($se_settings['shop_warranty_notice'] ?? '');
        if($warranty_notice !== null) {
            $attachments[] = $warranty_notice['file'];
        }
    }

    $send_mail = se_send_mail($recipient, $subject, $build_html_mail, true, $attachments);
    return $send_mail;
}


/**
 * create html file resp. string
 * send via se_send_mail() or force download as file
 * get the content from mail template f.e. /styles/default/templates-mail/mail.tpl
 * get the styles /styles/default/templates-mail/styles.css
 * get the mail body template from $data['tpl']
 * bring everything together and return as string
 * @param array $data 'subject','preheader','title','salutation','body','footer','tpl', 'body_tpl'
 * @return string html formatted string
 */

function se_build_html_file($data) {
	
	global $se_settings;
	
	$tpl_dir = SE_ROOT.'/public/assets/themes/'.$se_settings['template'];
	$tpl_style = file_get_contents($tpl_dir.'/templates-mail/styles.css');

    if($data['tpl'] == '') {
        $tpl_file = file_get_contents($tpl_dir.'/templates-mail/mail.tpl');
    } else {
        $tpl_file = file_get_contents($tpl_dir.'/templates-mail/'.basename($data['tpl']));
    }

    if($data['body_tpl'] != '') {
        $tpl_body_file = file_get_contents($tpl_dir . '/templates-mail/' . basename($data['body_tpl']));
        $tpl_file = str_replace('{mail_body}', $tpl_body_file, $tpl_file);
    }

	$footer = $data['footer'];
	if($data['footer'] == '') {
		$footer = se_get_snippet('footer_text_mail','','content');
	}

	$tpl_file = str_replace('{styles}', $tpl_style, $tpl_file);
    $tpl_file = str_replace('{mail_subject}', $data['subject'], $tpl_file);
    $tpl_file = str_replace('{mail_salutation}', $data['salutation'], $tpl_file);
	$tpl_file = str_replace('{mail_body}', $data['body'], $tpl_file);
	$tpl_file = str_replace('{mail_title}', $data['title'], $tpl_file);
    $tpl_file = str_replace('{mail_preheader}', $data['preheader'], $tpl_file);
	$tpl_file = str_replace('{mail_footer}', $footer, $tpl_file);

	return $tpl_file;
}


/**
 * build the product table for order mails from two placeholder templates
 * f.e. 'order-products' uses templates-mail/order-products.tpl (table wrapper with {order_products_rows})
 * and templates-mail/order-products-row.tpl (one product, used for each item)
 * if the active theme does not ship these files, the files from the default theme are used
 * {lang_*} placeholders are not replaced here, the calling code does that for the whole mail
 *
 * @param array $items order products resp. cart items
 * @param string $tpl base name of the templates without .tpl
 * @param string $currency
 * @return string html formatted string
 */

function se_build_mail_products($items, $tpl, $currency = '') {

    $tpl = basename($tpl);
    $tpl_wrapper = se_get_mail_template_file($tpl.'.tpl');
    $tpl_row = se_get_mail_template_file($tpl.'-row.tpl');

    $rows = '';
    foreach((array) $items as $item) {

        $amount = (int) ($item['amount'] ?? 0);

        // single prices are stored as formatted strings, older orders may not have them
        $price_net_single = $item['price_net_single_format'] ?? '';
        $price_gross_single = $item['price_gross_single_format'] ?? '';
        if($price_net_single == '' && $amount > 0) {
            $price_net_single = se_post_print_currency($item['price_net_raw'] / $amount);
        }
        if($price_gross_single == '' && $amount > 0) {
            $price_gross_single = se_post_print_currency($item['price_gross_raw'] / $amount);
        }

        $options_comment = '';
        if(($item['options_comment'] ?? '') != '') {
            $options_comment = '<p>'.$item['options_comment_label'].': '.$item['options_comment'].'</p>';
        }

        // strtr replaces in one pass, so values containing {placeholders} are not replaced again
        $rows .= strtr($tpl_row, [
            '{product_number}' => $item['product_number'] ?? '',
            '{title}' => $item['title'] ?? '',
            '{options}' => $item['options'] ?? '',
            '{options_comment}' => $options_comment,
            '{slug}' => $item['slug'] ?? '',
            '{amount}' => $amount,
            '{tax}' => $item['tax'] ?? '',
            '{price_net_single}' => $price_net_single,
            '{price_gross_single}' => $price_gross_single,
            '{price_net}' => se_post_print_currency($item['price_net_raw'] ?? 0),
            '{price_gross}' => se_post_print_currency($item['price_gross_raw'] ?? 0),
            '{currency}' => $currency
        ]);
    }

    return str_replace('{order_products_rows}', $rows, $tpl_wrapper);
}

/**
 * get the content of a mail template from the active theme
 * fall back to the default theme if the file does not exist
 *
 * @param string $file file name in templates-mail/
 * @return string
 */

function se_get_mail_template_file($file) {

    global $se_settings;

    $file = basename($file);
    $tpl_path = SE_ROOT.'/public/assets/themes/'.basename($se_settings['template']).'/templates-mail/'.$file;
    if(!is_file($tpl_path)) {
        $tpl_path = SE_ROOT.'/public/assets/themes/default/templates-mail/'.$file;
    }
    if(!is_file($tpl_path)) {
        return '';
    }
    return file_get_contents($tpl_path);
}


/**
 * get textlib content
 * @param string $name name of the entry
 * @param string $lang language of the entry
 * @param string $type 'all' returns all contents as array
 * @param string $type 'content' returns only the text as string
 * @param string $type 'tpl' use snippet it's template. Return as string.
 *
 * @global $db_content database settings
 * @global $languagePack the language required
 */



/**
 * Retrieves a snippet by name, language, and type.
 *
 * @param string $name The name/identifier of the snippet
 * @param string $lang The language of the snippet (empty string uses default)
 * @param string $type The return type: 'all', 'content', 'tpl', or empty for raw data
 *
 * @return mixed The snippet data, rendered template, or empty string if not found
 *
 * @since 2.0.0
 */
function se_get_snippet($name, $lang, $type) {
    global $db_content, $languagePack;

    // Input validation
    if (empty($name)) {
        return '';
    }

    // Set default language
    if (empty($lang)) {
        $lang = $languagePack ?? 'en';
    }

    // Sanitize inputs
    $lang = htmlspecialchars($lang, ENT_QUOTES, 'UTF-8');
    $name = htmlspecialchars($name, ENT_QUOTES, 'UTF-8');

    // Get snippet data from cache or database
    $snippetData = se_get_snippet_data($name, $lang);

    // No snippet found - try without language
    if (!is_array($snippetData)) {
        $snippetData = se_get_snippet_data($name);
    }

    // Still no data found
    if (!is_array($snippetData)) {
        return '';
    }

    // Return based on type
    // placeholders like {sku} are replaced, see se_set_snippet_var()
    switch ($type) {
        case 'content':
            return se_replace_snippet_vars($snippetData['snippet_content'] ?? '');

        case 'tpl':
            // replace after rendering, the template escapes its values itself
            return se_replace_snippet_vars(se_render_snippet_template($snippetData));

        case 'all':
        default:
            $snippetData['snippet_content'] = se_replace_snippet_vars($snippetData['snippet_content'] ?? '');
            $snippetData['snippet_title'] = se_replace_snippet_vars($snippetData['snippet_title'] ?? '');
            return $snippetData;
    }
}

/**
 * Retrieves snippet data from cache or database.
 *
 * The text fields come in the stored format from before raw data storage
 * (see se_snippet_legacy_row()), from the cache as well as from the database.
 *
 * @param string $name The snippet name
 * @param string|null $lang The language (optional)
 * @return array|false The snippet data or false if not found
 */
function se_get_snippet_data($name, $lang = null) {
    global $db_content;

    // Build cache filename
    $cache_suffix = $lang ? '_' . $lang : '';
    $cache_file = SE_ROOT . 'data/cache/snippets/' . $name . $cache_suffix . '.json';

    // Try cache first
    if (file_exists($cache_file) && is_readable($cache_file)) {
        $content = file_get_contents($cache_file);
        if ($content !== false) {
            $data = json_decode($content, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return is_array($data) ? se_snippet_legacy_row($data) : $data;
            }
        }
    }

    // Fallback to database
    $conditions = ["snippet_name" => $name];
    if ($lang !== null) {
        $conditions["snippet_lang"] = $lang;
    }

    try {
        $data = $db_content->get("se_snippets", "*", $conditions);
        return is_array($data) ? se_snippet_legacy_row($data) : $data;
    } catch (Exception $e) {
        error_log("Error fetching snippet: " . $e->getMessage());
        return false;
    }
}

/**
 * Renders a snippet using its template.
 *
 * @param array $snippetData The snippet data
 * @return string The rendered template or empty string
 */
function se_render_snippet_template($snippetData) {
    global $se_template, $smarty;

    if (!is_array($snippetData)) {
        return '';
    }

    $snippet_theme = (string) ($snippetData['snippet_theme'] ?? '');
    $snippet_template = basename((string) ($snippetData['snippet_template'] ?? ''));
    if ($snippet_template === '') {
        $snippet_template = 'snippet.tpl';
    }

    $target_theme = ($snippet_theme !== '' && $snippet_theme !== 'use_standard')
        ? basename($snippet_theme)
        : basename((string) ($se_template ?? 'default'));

    $candidates = [
        SE_THEMES . '/' . $target_theme . '/templates/' . $snippet_template,
        SE_THEMES . '/default/templates/' . $snippet_template,
        SE_THEMES . '/default/templates/snippet.tpl',
    ];

    $template_path = '';
    foreach ($candidates as $candidate) {
        if (is_file($candidate) && is_readable($candidate)) {
            $template_path = $candidate;
            break;
        }
    }

    if ($template_path === '') {
        return '';
    }

    if ($smarty instanceof \Smarty\Smarty) {
        $smarty->assign(se_get_snippet_template_vars($snippetData));
        return $smarty->fetch($template_path);
    }

    $template_content = file_get_contents($template_path);
    if ($template_content === false) {
        return '';
    }

    return se_process_template_replacements($template_content, $snippetData);
}

/**
 * Builds template variables for a snippet row.
 *
 * Values from se_get_snippet_data() are already escaped by se_snippet_legacy_row(),
 * except snippet_content which is editor HTML.
 *
 * @param array $data The snippet data
 * @return array<string, string>
 */
function se_get_snippet_template_vars(array $data): array {
    $img_src = '';
    if (!empty($data['snippet_images'])) {
        $images = explode('<->', (string) $data['snippet_images']);
        foreach ($images as $img) {
            if ($img !== '') {
                $img_src = str_replace(['../content/', '../images/'], ['/content/', '/images/'], $img);
                break;
            }
        }
    }

    return [
        'snippet_img_src' => $img_src,
        'snippet_title' => (string) ($data['snippet_title'] ?? ''),
        'snippet_text' => (string) ($data['snippet_content'] ?? ''),
        'snippet_teaser' => (string) ($data['snippet_teaser'] ?? ''),
        'snippet_classes' => (string) ($data['snippet_classes'] ?? ''),
        'snippet_url' => (string) ($data['snippet_permalink'] ?? ''),
        'snippet_url_name' => (string) ($data['snippet_permalink_name'] ?? ''),
        'snippet_url_title' => (string) ($data['snippet_permalink_title'] ?? ''),
        'snippet_url_classes' => (string) ($data['snippet_permalink_classes'] ?? ''),
    ];
}

/**
 * Processes template variable replacements.
 *
 * @param string $template The template content
 * @param array $data The snippet data
 * @return string The processed template
 */
function se_process_template_replacements($template, $data) {
    foreach (se_get_snippet_template_vars($data) as $key => $value) {
        $template = str_replace('{$' . $key . '}', $value, $template);
    }

    return $template;
}

/**
 * Legacy function - deprecated.
 *
 * @deprecated 2.0.0 Use se_get_snippet() instead
 * @see se_get_snippet()
 */
function se_get_textlib($name, $lang, $type) {
    error_log('DEPRECATED: se_get_textlib() is deprecated since SwiftyEdit 2.0.0. Use se_get_snippet() instead.');
    return se_get_snippet($name, $lang, $type);
}

/**
 * @return array all snippets from se_snippets
 */

function se_get_all_snippets() {
    global $db_content;
    $snippets = $db_content->select("se_snippets", ["snippet_name", "snippet_content","snippet_lang"]);
    return $snippets;
}



/**
 * get all shortcodes or filter by label
 * example for filters
 * $filter['labels'] = '1-2-3-4';
 */
function se_get_shortcodes($filter=NULL) {
	
	global $db_content;
	global $se_labels;
		
	/* label filter */
	if($filter == NULL OR $filter['labels'] == 'all' OR $filter['labels'] == '') {
		
		$set_label_filter = '';
		
	} else {
			
		$filter_labels = explode('-', $filter['labels']);
		$set_label_filter = '';
		
		for($i=0;$i<count($se_labels);$i++) {
			$label = $se_labels[$i]['label_id'];
			if(in_array($label, $filter_labels)) {
				$set_label_filter .= "snippet_labels LIKE '%,$label,%' OR snippet_labels LIKE '%,$label' OR snippet_labels LIKE '$label,%' OR snippet_labels = '$label' OR ";
			}
		}
		
		$set_label_filter = substr("$set_label_filter", 0, -3); // cut the last ' OR'
		
	}
	
	$sql_filter = "WHERE snippet_type LIKE 'shortcode' ";
	
	if($set_label_filter != "") {
		$sql_filter .= " AND ($set_label_filter) ";
	}
	
	$sql = "SELECT * FROM se_snippets $sql_filter";
	$shortcodes = $db_content->query($sql)->fetchAll(PDO::FETCH_ASSOC);

	return array_map('se_snippet_legacy_row', $shortcodes);
}



/**
 * get posts features from se_snippets
 * snippet_type = post_feature
 */

function se_get_posts_features($mode=null) {
	
	global $db_content;
	$features = [];

    if($mode === null) {
        $features = $db_content->select("se_snippets", "*", [
            "snippet_type" => 'post_feature',
            "ORDER" => [
                "snippet_priority" => "DESC"
            ]
        ]);
    }

    if(is_array($mode)) {
        $features = $db_content->select("se_snippets", "*", [
            "snippet_type" => 'post_feature',
            "snippet_id" => $mode,
            "ORDER" => [
                "snippet_priority" => "DESC"
            ]
        ]);
    }

	// titles in the stored format from before raw data storage
	return array_map('se_snippet_legacy_row', $features ?: []);
}

/**
 * get posts options from se_snippets
 * snippet_type = post_option
 */

function se_get_posts_options($mode=null) {

    global $db_content;
    $features = [];

    if($mode === null) {
        $features = $db_content->select("se_snippets", "*",[
            "snippet_type" => 'post_option',
            "ORDER" => [
                "snippet_priority" => "DESC"
            ]
        ]);
    }

    if(is_array($mode)) {
        $features = $db_content->select("se_snippets", "*",[
            "snippet_type" => 'post_option',
            "snippet_id" => $mode,
            "ORDER" => [
                "snippet_priority" => "DESC"
            ]
        ]);
    }

    // titles in the stored format from before raw data storage
    return array_map('se_snippet_legacy_row', $features ?: []);
}




/**
 * get saved data from table se_themes
 * $theme (string) name of the theme
 */
function se_get_theme_options($theme) {

	global $db_content;
	
	$theme_data = $db_content->select("se_themes", "*",[
		"theme_name" => $theme
	]);
	
	return $theme_data;		
}



/**
 * upload avatar
 * convert to png and square format
 * rename file to md5(username)
 *
 * $file (array) data from upload form
 * $username (string) 
 */

function se_upload_avatar($file,$username) {

    if(!is_array($file)) {
        return false;
    }

    $uploads_dir = SE_PUBLIC."/assets/avatars";
	$max_width = 512;
		
	$tmp_name = $file['avatar']['tmp_name'];
	$new_name = md5($username);
	$new_avatar_src = $uploads_dir.'/'.$new_name.'.png';
		
	list($width_upl, $height_upl, $type_upl) = getimagesize($tmp_name);
    
		if ($width_upl > $height_upl) {
		  $y = 0;
		  $x = ($width_upl - $height_upl) / 2;
		  $smallestSide = $height_upl;
		} else {
		  $x = 0;
		  $y = ($height_upl - $width_upl) / 2;
		  $smallestSide = $width_upl;
		}
    
		$imgt = '';
		if($type_upl==1) { $imgt = imagecreatefromgif($tmp_name);  }
		if($type_upl==2) { $imgt = imagecreatefromjpeg($tmp_name);  }
		if($type_upl==3) { $imgt = imagecreatefrompng($tmp_name);  }
		
		
		if($imgt != '') {

			$new_image = imagecreatetruecolor($max_width, $max_width);
			imagecopyresampled($new_image, $imgt, 0, 0, $x, $y, $max_width, $max_width, $smallestSide, $smallestSide);
			
					
			if(imagepng($new_image, $new_avatar_src,9) === true) {
				imagedestroy($new_image);
				return true;			
			} else {
                return "Cannot create PNG on $uploads_dir";
            }
			
		
		} else {
			return "Cannot create image";
		}
}

/**
 * create logs
 * @param string $log_trigger system or username
 * @param string $log_entry what's happened
 * @param integer $log_priority 0-10
 * @example record_log("$_SESSION[user_nick]","the message",5);
 */

function record_log($log_trigger, $log_entry, $log_priority = 0) {

    global $db_content;

    if(empty($log_trigger)) {
        $log_trigger = 'undefined';
    }

    $log_time = time();

    $db_content->insert("se_logs", [
        "time" => "$log_time",
        "source" => "$log_trigger",
        "entry" => "$log_entry",
        "priority" => $log_priority
    ]);

}

/**
 * Create a structured log entry. A failing log entry must never stop the
 * action it describes: after a manual update the new columns are missing until
 * /install/ has run, and MySQL in strict mode refuses values that are too long.
 *
 * @param string $action create, update, delete, csrf, login_failed, login_locked ...
 * @param string $entry readable text, plain text - it is escaped on output
 * @param int $priority 0-10
 * @param string $source user name, empty = the logged-in user or "system"
 * @param array{type?: string, id?: int|null, key?: string, label?: string} $object the affected object
 */
function se_log_event(string $action, string $entry, int $priority = 5, string $source = '', array $object = []): void {

    global $db_content;

    if($source === '') {
        $source = (string) ($_SESSION['user_nick'] ?? 'system');
    }

    $entry = mb_substr($entry, 0, 255);

    try {
        $db_content->insert("se_logs", [
            "time" => (string) time(),
            "source" => $source,
            "entry" => $entry,
            "priority" => $priority,
            "action" => $action,
            "object_type" => $object['type'] ?? null,
            "object_id" => $object['id'] ?? null,
            "object_key" => $object['key'] ?? null,
            "object_label" => $object['label'] ?? null
        ]);
    } catch (\Throwable $e) {
        try {
            record_log($source, $entry, $priority);
        } catch (\Throwable $e) {
            error_log('SwiftyEdit log entry failed: '.$e->getMessage());
        }
    }
}

/**
 * Log the change of a content item (page, snippet, post, product, event, media).
 * The dashboard counts these per day and item, so every save writes one entry.
 *
 * @param string $action create, update or delete
 * @param string $type page, snippet, post, product, event or media
 * @param int|null $id null for media, those are identified by $key
 * @param string $label title at this moment, html entities are decoded (many
 * title columns are stored encoded) - se_logs and the content tables are in
 * separate databases, so the title can't be joined later
 * @param string $key snippet name or media file
 */
function se_log_content(string $action, string $type, ?int $id, string $label, string $key = ''): void {

    $label = mb_substr(html_entity_decode($label, ENT_QUOTES, 'UTF-8'), 0, 255);

    $entry = $action.' '.$type;
    if($id !== null) {
        $entry .= ' #'.$id;
    }
    if($label !== '') {
        $entry .= ': '.$label;
    } elseif($key !== '') {
        $entry .= ': '.$key;
    }

    se_log_event($action, $entry, $action === 'delete' ? 8 : 3, '', [
        'type' => $type,
        'id' => $id,
        'key' => $key !== '' ? $key : null,
        'label' => $label
    ]);
}

/**
 * sort arrays like SQL Results
 * example:
 * $s = se_array_multisort($pages, 'lang', SORT_ASC, 'page_sort', SORT_ASC, SORT_NATURAL);
 *
 */

function se_array_multisort() {
    $args = func_get_args();
    $data = array_shift($args);
    foreach ($args as $n => $field) {
        if (is_string($field)) {
            $tmp = array();
            foreach ($data as $key => $row) {
                $tmp[$key] = $row[$field];
                $args[$n] = $tmp;
            }
        }
    }
    $args[] = &$data;
    call_user_func_array('array_multisort', $args);
    return array_pop($args);
}