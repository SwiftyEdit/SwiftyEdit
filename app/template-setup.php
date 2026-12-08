<?php
/**
 * Template Setup and Smarty Configuration
 * SwiftyEdit CMS
 *
 * global variables
 * @var array $page_contents app.php
 * @var string|int $p app.php
 * @var array $lang global project variable
 * @var string $languagePack global project variable
 * @var array $se_settings bootstrap.php
 * @var object $db_content database.php
 * @var object $smarty smarty.php
 * @var string $se_template_layout smarty.php
 * @var array $se_defs theme php/definitions.php
 * @var array $se_page_types config.php
 * @var string $se_branding_path config.php
 * @var string $se_base_url bootstrap.php
 * @var string $swifty_slug routing.php
 * @var string $mod_slug routing.php
 * @var string $hidden_csrf_token bootstrap.php
 * @var float $se_start_time bootstrap.php
 * @var string $prepend_head_code bootstrap.php, filled by plugins
 * @var string $append_head_code bootstrap.php, filled by plugins
 * @var string $prepend_body_code bootstrap.php, filled by plugins
 * @var string $append_body_code bootstrap.php, filled by plugins
 */

$structuredDataContext = [
    'type' => 'WebPage',
    'data' => $page_contents
];

/**
 * decode this page's saved "Theme Values" (see the active theme's
 * php/page-values.php for what gets written into page_template_values)
 */
$theme_values = json_decode($page_contents['page_template_values'] ?? '', true);
if (!is_array($theme_values)) {
    $theme_values = [];
}

/**
 * assign all translations to smarty
 */
foreach($lang as $key => $val) {
    $smarty->assign("lang_$key", $val);
}
$smarty->assign('psw_requirements', se_password_requirements_text($lang));

foreach($se_settings as $key => $val) {
    $smarty->assign("prefs_$key", $val);
}

/**
 * check if we have 'page_posts_type' then display posts
 * check if we have 'page_type_of_use'
 */
if($page_contents['page_posts_types'] != '' OR $page_contents['page_type_of_use'] != 'normal') {
    $show_posts = true;

    foreach($se_page_types as $type) {
        if($page_contents['page_type_of_use'] == $type) {
            $show_posts = false;
        }
    }

    $restricted_pages = ['password', 'profile', 'orders', 'order_withdrawal', 'account', 'register', 'unlock', 'tagged', 'checkout', 'wishlist'];
    if (in_array($p, $restricted_pages)) {
        $show_posts = false;
    }

    if($page_contents['page_posts_types'] != '') {
        $show_posts = true;
    }

    if($page_contents['page_posts_types'] == 'p' OR $page_contents['page_type_of_use'] == 'display_product') {
        $p = 'products';
        $show_posts = false;
    }
    if($page_contents['page_posts_types'] == 'e' OR $page_contents['page_type_of_use'] == 'display_event') {
        $p = 'events';
        $show_posts = false;
    }

    if($page_contents['page_type_of_use'] == 'display_post') {
        $p = 'posts';
    }

    if($page_contents['page_type_of_use'] == 'checkout') {
        $p = 'checkout';
    }

    if($page_contents['page_type_of_use'] == 'wishlist') {
        $p = 'wishlist';
        $show_posts = false;
    }

    if($show_posts === true) {
        $p = 'posts';
    }
}

$tyo_search = se_get_type_of_use_pages('search');
$smarty->assign("search_uri", '/'.($tyo_search['page_permalink'] ?? ''));

/* legal pages */
$legal_pages = se_get_legal_pages();
$cnt_legal_pages = count($legal_pages);
if($cnt_legal_pages > 0) {
    $smarty->assign('legal_pages', $legal_pages);
}

$smarty->assign('languagePack', $languagePack);
$smarty->assign("page_id", $page_contents['page_id']);

if(isset($user_logout) && ($user_logout != '')) {
    $smarty->assign("msg_status","alert alert-success",true);
    $smarty->assign('msg_text', $lang['msg_logout'],true);
    $output = $smarty->fetch("status_message.tpl");
    $smarty->assign('msg_content', $output);
}

// logout link opened per GET (see routing.php) - confirm with a POST button
if(!empty($user_logout_confirm)) {
    $logout_form = htmlspecialchars($lang['msg_logout_confirm'], ENT_QUOTES);
    $logout_form .= '<form method="post" action="'.SE_INCLUDE_PATH.'/logout" class="mt-2">';
    $logout_form .= $hidden_csrf_token;
    $logout_form .= '<button type="submit" class="btn btn-primary btn-sm">'.htmlspecialchars($lang['button_logout'], ENT_QUOTES).'</button>';
    $logout_form .= '</form>';
    $smarty->assign("msg_status","alert alert-info",true);
    $smarty->assign('msg_text', $logout_form, true);
    $output = $smarty->fetch("status_message.tpl");
    $smarty->assign('msg_content', $output);
}

// Shopping Cart Setup
if($se_settings['posts_products_cart'] == 2 OR $se_settings['posts_products_cart'] == 3) {
    $smarty->assign('show_shopping_cart',true);

    // add product to the shopping cart
    if(isset($_POST['add_to_cart'])) {
        $se_cart = se_add_to_cart();
    }

    // get permalink for shopping cart
    $checkout_page = se_get_type_of_use_pages('checkout');
    if(($checkout_page['page_permalink'] ?? '') == '') {
        $sc_uri = '/checkout/';
    } else {
        $sc_uri = '/'.$checkout_page['page_permalink'];
    }

    $smarty->assign('shopping_cart_uri', $sc_uri);
}

// Process page contents
if (is_array($page_contents)) {
    foreach ($page_contents as $k => $v) {
        if($v != '') {
            $$k = stripslashes($v);
        }
    }
} else {
    $show_404 = "true";
}
// the $$k loop only sets page_* columns - restate the types for static analysis
/** @var \Smarty\Smarty $smarty */
/** @var object $db_content */

// $page_xxx vars above only get set by the $$k loop when the column is
// non-empty (see "Process page contents" above) - default the rest so
// this file (and code included after it) can read them without warnings
if(!isset($page_sort)) {
    $page_sort = '';
}

$current_page_sort = $page_sort;
$current_page_id = $page_contents['page_id'] ?? null;

// Set default values
if(!isset($page_title) OR $page_title == "") {
    $page_title = $se_settings['pagetitle'];
}

if(!isset($page_meta_keywords)) {
    $page_meta_keywords = '';
}

if(!isset($page_meta_description)) {
    $page_meta_description = '';
}

if(!isset($page_meta_author)) {
    $page_meta_author = '';
}

if(!isset($page_lastedit)) {
    $page_lastedit = null;
}

if(!isset($page_meta_robots)) {
    $page_meta_robots = '';
}

if(!isset($page_status)) {
    $page_status = '';
}

if(!isset($page_canonical_url)) {
    $page_canonical_url = '';
}

if(!isset($snippet_footer)) {
    $snippet_footer = '';
}

/**
 * placeholders for snippets, e.g. {page_title} - see se_set_snippet_var()
 * handlers (e.g. products-display.php) may overwrite or add values
 */
se_set_snippet_var('site_name', $se_settings['pagename'] ?? '');
se_set_snippet_var('page_title', $page_title);
se_set_snippet_var('page_url', rtrim($se_base_url, '/').'/'.ltrim($swifty_slug, '/'));
se_set_snippet_var('date', date($se_settings['dateformat']));
se_set_snippet_var('time', date($se_settings['timeformat']));
se_set_snippet_var('date_iso', date('Y-m-d'));
se_set_snippet_var('year', date('Y'));
se_set_snippet_var('sku', '');

/**
 * generate mainmenu, submenu, breadcrumps and sitemap
 */
$mainmenu = array();
$submenu = array();

$get_main_menu = show_mainmenu();
$mainmenu = $get_main_menu['menu'];
$submenu = show_menu($current_page_id);
$bcmenu = breadcrumbs_menu();

/* shortcodes will be replaced in text_parser */
$shortcodes = se_get_shortcodes();

foreach($mainmenu as $k => $v) {
    if(isset($mainmenu[$k]['page_linkname'])) {
        $mainmenu[$k]['page_linkname'] = text_parser($mainmenu[$k]['page_linkname']);
    }
    if(!empty($mainmenu[$k]['children'])) {
        foreach($mainmenu[$k]['children'] as $ck => $cv) {
            $mainmenu[$k]['children'][$ck]['page_linkname'] = text_parser($cv['page_linkname']);
        }
    }
}

if(is_array($submenu)) {
    foreach($submenu as $k => $v) {
        $submenu[$k]['page_linkname'] = text_parser($submenu[$k]['page_linkname']);
    }
}

if(is_array($bcmenu)) {
    foreach($bcmenu as $k => $v) {
        $bcmenu[$k]['page_linkname'] = text_parser($bcmenu[$k]['page_linkname']);
    }
}

// no breadcrumbs on 404 pages (footer.tpl checks is_array)
if($page_contents['page_type_of_use'] == '404') {
    $bcmenu = null;
}

$arr_mainmenu = [];
$arr_subnmenu = [];
if(is_array($mainmenu)) {
    $arr_mainmenu = array_filter(array_values($mainmenu));
}
if(is_array($submenu)) {
    $arr_subnmenu = array_filter(array_values($submenu));
}

/* get the last key - it's the Home Link  */
$last_key = array_key_last($arr_mainmenu);

$smarty->assign('homepage_linkname', text_parser($arr_mainmenu[$last_key]['homepage_linkname']));
$smarty->assign('homepage_title', $arr_mainmenu[$last_key]['homepage_title']);
$smarty->assign('homepage_permalink', $arr_mainmenu[$last_key]['homepage_permalink']);

unset($arr_mainmenu[$last_key]['homepage_linkname'],$arr_mainmenu[$last_key]['homepage_title'],$arr_mainmenu[$last_key]['homepage_permalink'],$arr_mainmenu[$last_key]['page_linkname']);
$arr_mainmenu = array_filter(array_values($arr_mainmenu));

$smarty->assign('link_home', SE_INCLUDE_PATH . "/");
$smarty->assign('arr_menue', $arr_mainmenu);
$smarty->assign('arr_bcmenue', $bcmenu);

/* submenu only if $submenu != empty */
if(is_array($submenu) && count($submenu) >= 1) {
    $smarty->assign('arr_submenue', $arr_subnmenu);
    $smarty->assign('legend_toc', text_parser($get_main_menu['se_toc_header']));
}

if($page_contents['page_sort'] == 'portal' OR $p == '') {
    $smarty->assign('homelink_status', $se_defs['main_nav_class_active']);
} else {
    $smarty->assign('homelink_status', $se_defs['main_nav_class']);
}

$smarty->assign('body_template', $se_template_layout);

// Process snippets
$all_snippets = se_get_all_snippets();
$cnt_snippets = count($all_snippets);
$matched_snippets = array();

for($i=0;$i<$cnt_snippets;$i++) {
    $snippet_lang = $all_snippets[$i]['snippet_lang'];
    if($all_snippets[$i]['snippet_name'] == '') {
        continue;
    }
    $snippet_key = "se_snippet_" . str_replace("-","_",$all_snippets[$i]['snippet_name']);
    /* assign the correct snippet by $languagePack */
    if($snippet_lang == $languagePack) {
        $smarty->assign("$snippet_key", text_parser(se_replace_snippet_vars(stripslashes($all_snippets[$i]['snippet_content']))));
        $matched_snippets[] = $all_snippets[$i]['snippet_name'];
    }
    /* if we have no match by $languagePack - assign the last snippet with the same snippet_name */
    if(!in_array($all_snippets[$i]['snippet_name'], $matched_snippets)) {
        $smarty->assign("$snippet_key", text_parser(se_replace_snippet_vars(stripslashes($all_snippets[$i]['snippet_content']))));
    }
}

/* include modul */
if(isset($page_modul) AND $page_modul != "") {
    // $modul_head_enhanced and $mod are optional, set by the plugin's frontend/index.php
    $smarty->assign('modul_head_enhanced', $modul_head_enhanced ?? '', true);
    $mod = $mod ?? [];

    /* overwrite page's values by module */
    if(($mod['page_title'] ?? '') != "") {
        $page_title = $mod['page_title'];
    }
    if(($mod['page_thumbnail'] ?? '') != "") {
        $page_thumbnail = $mod['page_thumbnail'];
    }
    if(($mod['page_description'] ?? '') != "") {
        $page_meta_description = $mod['page_description'];
    }
    if(($mod['page_keywords'] ?? '') != "") {
        $page_meta_keywords = $mod['page_keywords'];
    }
    if(($mod['page_robots'] ?? '') != "") {
        $page_meta_robots = $mod['page_robots'];
    }
}

/* parse [include] [script] [plugin] etc. */
if(!isset($modul_content)) {
    $modul_content = '';
}

if(!isset($page_content)) {
    $page_content = '';
}

/*
 * Decode from the raw DB value (page_contents['page_content']), not from
 * $page_content above - that has already been through stripslashes() (see
 * the $$k assignment loop earlier in this file), which corrupts JSON escape
 * sequences like \n and \" before they can be json_decode()'d.
 */
$page_content_editor = se_decode_editor_content(is_array($page_contents) ? ($page_contents['page_content'] ?? '') : '');

if ($page_content_editor !== null) {
    /* delegate to the registered editor plugin - it returns finished HTML,
       Core does not parse shortcodes/[include]/[plugin] etc. into it */
    $parsed_content = se_render_editor_content_frontend($page_content_editor['editor'], $page_content_editor['content']);
    $parsed_content .= text_parser($modul_content);
    $smarty->assign('page_content', $parsed_content, true);
} else {
    $parsed_content = text_parser($page_content.$modul_content);

    if($parsed_content != $page_content) {
        $smarty->assign('page_content', $parsed_content,true);
    } else {
        $smarty->assign('page_content', $page_content);
    }
}

/**
 * check if page is protected
 * if post psw, store md5 hash in session
 * unset session via ?reset_page_psw
 */
// $page_psw comes from the $$k loop above - only set on protected pages
if(isset($_POST['page_psw'], $page_psw) && $_POST['page_psw'] != '') {
    // legacy page passwords were stored as a plain md5 hash (32 hex chars); pages
    // saved since the password_hash() migration carry its longer, salted format.
    // Existing installs keep working on the md5 path until the password is re-saved.
    if(strlen($page_psw) === 32 && ctype_xdigit($page_psw)) {
        $page_psw_valid = hash_equals($page_psw, md5($_POST['page_psw']));

        // replace the md5 hash with password_hash() now that we know the password -
        // only if the stored value is still this md5 hash (a parallel save wins)
        if($page_psw_valid && is_numeric($page_contents['page_id'] ?? null)) {
            $new_page_psw = password_hash($_POST['page_psw'], PASSWORD_DEFAULT);
            $rehash = $db_content->update("se_pages", ["page_psw" => $new_page_psw], [
                "page_id" => (int) $page_contents['page_id'],
                "page_psw" => $page_psw
            ]);
            if($rehash->rowCount() === 1) {
                $page_psw = $new_page_psw;
            }
        }
    } else {
        $page_psw_valid = password_verify($_POST['page_psw'], $page_psw);
    }

    if($page_psw_valid) {
        // cache the DB hash itself, not a fresh hash of the input: password_hash()
        // salts each call, so recomputing it would never match $page_psw again.
        $_SESSION['page_psw'] = $page_psw;
    }
}

if(isset($_GET['reset_page_psw'])) {
    unset($_SESSION['page_psw']);
}

// locked: app.php then runs no page type handler (product/post/event lists ...),
// which would replace the password form with the protected content
$page_psw_locked = false;
if(isset($page_psw) && $page_psw !== '' && ($_SESSION['page_psw'] ?? '') !== $page_psw) {
    $page_psw_locked = true;
    $formaction = SE_INCLUDE_PATH . '/'.$swifty_slug;
    $page_title = 'Password Protected Page';
    $page_meta_robots = 'noindex';

    $smarty->assign('formaction', $formaction);
    $smarty->assign('button_send', $lang['button_login']);
    $smarty->assign('label_psw_protected_page', $lang['label_psw_protected_page']);

    $output = $smarty->fetch("page_psw_input.tpl");
    $smarty->assign('page_content', $output);
}

/* page thumbnails */
if(!isset($page_thumbnail)) {
    // existing installs may still have this setting as SQL NULL rather than
    // an empty string (never saved/upgraded pre-dating this feature)
    $page_thumbnail = $se_settings['pagethumbnail'] ?? '';
    if($page_thumbnail !== '' && $page_thumbnail !== 'null') {
        $page_thumbnail = '/' . $se_branding_path . '/' . $page_thumbnail;
    }
} else {
    // first image is the main thumbnail, any further ones become additional og:image tags
    $page_thumbnail_array = explode("<->", $page_thumbnail);
    $page_thumbnail = array_shift($page_thumbnail_array);
    $thumb = array();
    foreach($page_thumbnail_array as $t) {
        if($t != '' && $t != 'null') {
            $thumb[] = se_absolute_thumbnail_url($t);
        }
    }
    if(count($thumb) > 0) {
        $smarty->assign('page_thumbnails', $thumb);
    }
}

/* page logo */
if(!isset($page_logo)) {
    // see the page-thumbnail note above - same NULL-vs-empty-string gotcha
    $page_logo = $se_settings['pagelogo'] ?? '';
    if($page_logo !== '' && $page_logo !== 'null') {
        $page_logo = '/' . $se_branding_path . '/' . $page_logo;
    }
}

if(!isset($page_hash)) {
    $page_hash = '';
}

if($page_logo != 'null' && $page_logo != '') {
    $smarty->assign('page_logo', $page_logo);
}
if($page_thumbnail != 'null' && $page_thumbnail != '') {
    $smarty->assign('page_thumbnail', se_absolute_thumbnail_url($page_thumbnail));
}

/* favicon set - generated as a fixed group of files under $se_branding_path
 * (see se_generate_favicon_set() in acp/core/widgets/upload.php); the
 * setting only stores the original source filename as a "configured?" flag.
 * Same NULL-vs-empty-string gotcha as page logo/thumbnail above. */
$page_favicon_source = $se_settings['pagefavicon'] ?? '';
if($page_favicon_source !== '' && $page_favicon_source !== 'null') {
    $smarty->assign('favicon_base', '/' . $se_branding_path);
}

$smarty->assign('page_title', html_entity_decode($page_title));
$smarty->assign('prefs_pagesglobalhead', $se_settings['pagesglobalhead'] ?? '');
$smarty->assign('page_meta_author', $page_meta_author);
$smarty->assign('page_meta_date', date('Y-m-d', $page_lastedit));
$smarty->assign('page_meta_keywords', html_entity_decode($page_meta_keywords));
$smarty->assign('page_meta_description', html_entity_decode($page_meta_description));
$smarty->assign('page_hash', $page_hash);

if($page_meta_robots == "") {
    $page_meta_robots = "all";
}

if(isset($_GET['s'])) {
    // do not index search results
    $page_meta_robots = 'noindex';
}

if($page_status == 'draft' || $page_status == 'private') {
    $page_meta_robots = 'noindex, nofollow';
}

$smarty->assign('page_meta_robots', $page_meta_robots);
$smarty->assign('page_canonical_url', $page_canonical_url);

if(isset($page_head_styles) AND $page_head_styles != "") {
    $smarty->assign('page_head_styles', "<style> $page_head_styles </style>\n");
}

if(isset($page_head_enhanced) AND $page_head_enhanced != "") {
    $smarty->assign('page_head_enhanced', $page_head_enhanced);
}

$snippet_footer = text_parser($snippet_footer);
$smarty->assign("snippet_footer","$snippet_footer");

$session_user_class = $_SESSION['user_class'] ?? '';

/* private pages, for admins only */
if(($page_status == "private") AND ($session_user_class != "administrator")) {
    $text = se_get_snippet("no_access", $languagePack,'content');
    $smarty->assign('page_content', $text);
}

/**
 * pages for usergroups
 * -> access if $_SESSION[user_id] is in selected usergroups
 * -> access for administrators
 */
if(isset($page_usergroup) AND $page_usergroup != "") {
    // the page form stores the group names comma separated
    $arr_checked_groups = explode(",",$page_usergroup);
    $is_user_in_group = [];

    for($i=0;$i<count($arr_checked_groups);$i++) {
        $is_user_in_group[] = is_user_in_group($_SESSION['user_id'] ?? '',"$arr_checked_groups[$i]");
    }

    if((!in_array("true",$is_user_in_group)) AND ($session_user_class != "administrator")) {
        $text = se_get_snippet("no_access", $languagePack,'content');
        $smarty->assign('page_content', $text);
    }
}

/* draft pages for administrators only */
if(($page_status == "draft") AND ($session_user_class != "administrator")){
    $text = se_get_snippet("no_access", $languagePack,'content');
    $smarty->assign('page_content', $text);
}

/* show or hide categories */
$smarty->assign('page_categories_mode', $page_contents['page_categories_mode']);

/* tags */
$page_content_tags = se_get_content_tags('page', (int) $page_contents['page_id']);
$content_tags = array();
foreach ($page_content_tags as $tag) {
    $tag_href = se_get_tagged_page_url($tag['tag_name_clean'], $page_contents['page_language'])
        ?? ('/' . $swifty_slug . '?tag=' . urlencode($tag['tag_name_clean']));
    $content_tags[] = array(
        "tag_href" => $tag_href,
        "tag_title" => se_tag_name_for_theme($tag)
    );
}
$smarty->assign('content_tags', $content_tags);

// Final template assignments
$smarty->assign("p","$p");
$smarty->assign("se_include_path", SE_INCLUDE_PATH);

$se_page_url = $se_base_url;
$se_base_href = $se_base_url;
if($swifty_slug != '' AND $swifty_slug != '/') {
    $se_page_url .= $swifty_slug;
}
if($mod_slug != '') {
    $se_page_url .= $mod_slug;
}
$smarty->assign('se_base_href', $se_base_href,true);
$smarty->assign('se_page_url', $se_page_url,true);

$se_end_time = microtime(true);
$se_pageload_time = round($se_end_time-$se_start_time,4);
$smarty->assign('se_start_time', $se_start_time,true);
$smarty->assign('se_end_time', $se_end_time,true);
$smarty->assign('se_pageload_time', $se_pageload_time,true);

$smarty->assign('prepend_head_code', $prepend_head_code);
$smarty->assign('append_head_code', $append_head_code);
$smarty->assign('prepend_body_code', $prepend_body_code);
$smarty->assign('append_body_code', $append_body_code);

// Admin helpers
$store = '';
if(isset($_SESSION['user_class']) AND $_SESSION['user_class'] == "administrator") {
    $store = $_SESSION['se_admin_helpers'] ?? [];

    if(isset($store['snippet'])) {
        $smarty->assign('admin_helpers_snippets', $store['snippet']);
    }
    if(isset($store['plugin'])) {
        $store['plugin'] = array_unique($store['plugin']);
        $smarty->assign('admin_helpers_plugins', $store['plugin']);
    }
    if(isset($store['products'])) {
        $store['products'] = array_unique($store['products']);
        $smarty->assign('admin_helpers_products', $store['products']);
    }
    if(isset($store['images'])) {
        $store['images'] = array_unique($store['images']);
        $smarty->assign('admin_helpers_images', $store['images']);
    }
    if(isset($store['files'])) {
        $store['files'] = array_unique($store['files']);
        $smarty->assign('admin_helpers_files', $store['files']);
    }
}