<?php
/**
 * SwiftyEdit frontend - events
 * list events (events-list.php) or show one event (events-display.php)
 *
 * @var array $se_settings
 * @var array $page_contents
 * @var string $mod_slug routing.php
 * @var string $swifty_slug routing.php
 * @var string $query routing.php
 * @var object $db_content
 */

$time_string_now = time();
$display_mode = 'list_events';
$status_404 = true;
$get_event_id = 0;
$categories = array();

/* defaults */
$events_start = 0;
// own setting of the events, without it the number of the posts
$events_limit = (int) ($se_settings['events_entries_per_page'] ?? 0);
if($events_limit < 1) {
    $events_limit = (int) ($se_settings['posts_entries_per_page'] ?? 0);
}
if($events_limit < 1) {
    $events_limit = 10;
}

$events_filter = array();

$str_status = '1';
if(isset($_SESSION['user_class']) AND $_SESSION['user_class'] == 'administrator') {
    $str_status = '1-2';
}

$events_filter['types'] = 'e';
$events_filter['languages'] = $page_contents['page_language'];
$events_filter['status'] = $str_status;
$events_filter['categories'] = $page_contents['page_posts_categories'];
$events_filter['tag'] = clean_filename($_GET['tag'] ?? '');


if(substr("$mod_slug", -5) == '.html') {
    $file_parts = explode("-", $mod_slug);
    $get_event_id = (int) basename(end($file_parts));
    $display_mode = 'show_event';
}

// html-encoded like before raw data storage, the theme prints them as they are
$all_categories = array_map('se_category_for_theme', se_get_categories());
$array_mod_slug = explode("/", $mod_slug);
$array_mod_slug[1] = $array_mod_slug[1] ?? '';
$array_mod_slug[2] = $array_mod_slug[2] ?? '';

foreach($all_categories as $cats) {

    //$this_nav_cat_item = $tpl_nav_cats_item;
    // the title of the category (tab "info"), the name if it has none -
    // cat_description is the meta description, it is passed on as such
    $show_category_title = ($cats['cat_title'] != '') ? $cats['cat_title'] : $cats['cat_name'];
    $show_category_name = $cats['cat_name'];
    $cat_href = '/'.$swifty_slug.$cats['cat_name_clean'].'/';

    /* show only categories that match the language */
    if($page_contents['page_language'] !== $cats['cat_lang']) {
        continue;
    }
    $cat_class = '';
    if($cats['cat_name_clean'] == $array_mod_slug[0]) {
        $cat_class = 'active';
    }

    $categories[] = array(
        "cat_href" => $cat_href,
        "cat_title" => $show_category_title,
        "cat_description" => $cats['cat_description'],
        "cat_name" => $show_category_name,
        "cat_class" => $cat_class,
        "cat_hash" => $cats['cat_hash']
    );


    if($cats['cat_name_clean'] == $array_mod_slug[0]) {
        // show only posts from this category
        $events_filter['categories'] = $cats['cat_hash'];
        $display_mode = 'list_posts_category';

        // only /<category>/ and /<category>/p/<n>/ are valid category urls
        if($array_mod_slug[1] == '' || $array_mod_slug[1] == 'p') {
            $status_404 = false;
        }

        if($array_mod_slug[1] == 'p') {
            if(is_numeric($array_mod_slug[2])) {
                $events_start = (int) $array_mod_slug[2];
            } else {
                header("HTTP/1.1 301 Moved Permanently");
                header("Location: /$swifty_slug");
                header("Connection: close");
                exit;
            }
        }
    }
}

/* pagination f.e. /p/2/ or /p/3/ .... */
if($array_mod_slug[0] == 'p') {

    $status_404 = false;

    if(is_numeric($array_mod_slug[1])) {
        $events_start = (int) $array_mod_slug[1];
    } else {
        header("HTTP/1.1 301 Moved Permanently");
        header("Location: /$swifty_slug");
        header("Connection: close");
        exit;
    }
}

/* we are on the event display page, but we have no post id
 * get an event page and redirect */

if($page_contents['page_type_of_use'] == 'display_event' AND $get_event_id < 1) {

    $target_page = $db_content->get("se_pages", "page_permalink", [
        "AND" => [
            "page_posts_types" => "e",
            "page_language" => $page_contents['page_language']
        ]
    ]);

    header("HTTP/1.1 301 Moved Permanently");
    header("Location: /$target_page");
    header("Connection: close");
    exit;
}


// the events page itself - also covers real sub pages (e.g. events/archive/),
// routing.php keeps $mod_slug for them although $swifty_slug is the full query
if($mod_slug == '' || $swifty_slug == $query || $display_mode == 'show_event') {
    $status_404 = false;
}

// anything else below the events page (unknown category, typo, old url)
// must not render the event list with status 200 (soft 404)
if($status_404 === true) {
    $error_code = 404;
    include __DIR__.'/../error.php';
    exit;
}

// unknown events, drafts and events with a future release date get a 404 -
// administrators can still preview drafts (same as products, see products.php)
if($display_mode == 'show_event') {
    $requested_event = se_get_event_data($get_event_id);
    if(!is_array($requested_event) || (!se_frontend_visitor_can_see_drafts() && !se_event_is_publicly_visible($requested_event))) {
        $error_code = 404;
        include __DIR__.'/../error.php';
        exit;
    }
}

switch ($display_mode) {
    case "list_events_category":
    case "list_events":
        include __DIR__.'/events-list.php';
        break;
    case "show_event":
        include __DIR__.'/events-display.php';
        break;
    default:
        include __DIR__.'/events-list.php';
}
