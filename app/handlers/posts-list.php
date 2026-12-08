<?php

/**
 * SwiftyEdit frontend - list of posts, included by posts.php (all posts, a category, a page of the list)
 *
 * variables of posts.php
 * @var string $display_mode list_posts or list_posts_category
 * @var bool $status_404
 *
 * global variables
 * @var object $db_content see database.php
 * @var string $query the requested path, see routing.php
 * @var array $page_contents
 * @var array $se_settings
 * @var array $lang
 * @var string $mod_slug
 *
 * @var string $swifty_slug
 * @var string $img_path
 * @var string $cache_id
 * @var object $smarty
 */


/* defaults */
$posts_start = 0;
$posts_limit = (int) $se_settings['posts_entries_per_page'];
if($posts_limit < 1) {
    $posts_limit = 10;
}
$posts_order = 'id';
$posts_direction = 'DESC';
$posts_filter = array();

$str_status = '1';
if(isset($_SESSION['user_class']) AND $_SESSION['user_class'] == 'administrator') {
    $str_status = '1-2';
}

$posts_filter['languages'] = $page_contents['page_language'];
$posts_filter['types'] = str_replace(",","-",$page_contents['page_posts_types']);
$posts_filter['status'] = $str_status;
$posts_filter['categories'] = $page_contents['page_posts_categories'];
$posts_filter['tag'] = clean_filename($_GET['tag'] ?? '');

// html-encoded like before raw data storage, the theme prints them as they are
$all_categories = array_map('se_category_for_theme', se_get_categories());
$array_mod_slug = explode("/", $mod_slug);

$this_page_categories = explode(',',$page_contents['page_posts_categories']);

// only set below when the active category has matching theme values
$category_template_data = null;
$categories = [];

foreach($all_categories as $cats) {

    if($page_contents['page_posts_categories'] != 'all') {
        if (!in_array($cats['cat_hash'], $this_page_categories)) {
            // skip this category
            continue;
        }
    }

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

    // get the theme name for the category it's theme values
    $this_page_theme = $page_contents['page_template'];
    if($page_contents['page_template'] == 'use_standard') {
        $this_page_theme = $se_settings['template'];
    }

    if(($cats['cat_template'] == $this_page_theme) && ($cat_class == 'active')) {
        $category_template_data = json_decode($cats['cat_template_values'],true);
    }


    $categories[] = array(
        "cat_href" => $cat_href,
        "cat_title" => $show_category_title,
        "cat_description" => $cats['cat_description'],
        "cat_name" => $show_category_name,
        "cat_class" => $cat_class
    );


    if($cats['cat_name_clean'] == $array_mod_slug[0]) {
        // show only posts from this category
        $posts_filter['categories'] = $cats['cat_hash'];
        $display_mode = 'list_posts_category';

        // only /<category>/ and /<category>/p/<n>/ are valid category urls
        if(($array_mod_slug[1] ?? '') == '' || $array_mod_slug[1] == 'p') {
            $status_404 = false;
        }

        if($array_mod_slug[1] == 'p') {
            if(is_numeric($array_mod_slug[2] ?? '')) {
                $posts_start = $array_mod_slug[2];
            } else {
                header("HTTP/1.1 301 Moved Permanently");
                header("Location: /$swifty_slug");
                header("Connection: close");
                exit;
            }
        }
    }
}


// Pagination
if($array_mod_slug[0] == 'p' OR ($array_mod_slug[1] ?? '') == 'p' OR isset($_GET['page'])) {

    $status_404 = false;

    if(isset($_GET['page'])) {
        $posts_start = (int) $_GET['page'];
    } else if(is_numeric($array_mod_slug[1] ?? '')) {
        $posts_start = $array_mod_slug[1];
    } else if(is_numeric($array_mod_slug[2] ?? '')) {
        $posts_start = $array_mod_slug[2];
    } else {
        header("HTTP/1.1 301 Moved Permanently");
        header("Location: /$swifty_slug");
        header("Connection: close");
        exit;
    }
}

// the blog page itself - also covers real sub pages (e.g. blog/archive/),
// routing.php keeps $mod_slug for them although $swifty_slug is the full query
if($mod_slug == '' || $swifty_slug == $query) {
    $status_404 = false;
}

// anything else below the blog page (unknown category, typo, old url)
// must not render the post list with status 200 (soft 404)
if($status_404 === true) {
    $error_code = 404;
    include __DIR__.'/../error.php';
    exit;
}


// get the posting-page by 'type_of_use' and $languagePack
$target_page = $db_content->select("se_pages", "page_permalink", [
	"AND" => [
		"page_type_of_use" => "display_post",
		"page_language" => $page_contents['page_language']
	]
]);

if(!isset($target_page[0]) OR $target_page[0] == '') {
	$target_page[0] = $swifty_slug;
}


$sql_start = ($posts_start*$posts_limit)-$posts_limit;
if($sql_start < 0) {
	$sql_start = 0;
}

$get_posts = se_get_post_entries($sql_start,$posts_limit,$posts_filter);
$cnt_filter_posts = $get_posts[0]['cnt_posts'];
$cnt_get_posts = count($get_posts);

$show_posts_list = true;
if($get_posts[0]['cnt_posts'] < 1) {
    // we have no products to show
    $show_posts_list = false;
}

// se_get_post_entries() always puts the counters into $get_posts[0], even
// when this page has no entries (e.g. /p/99/) - drop that counter-only row,
// otherwise it is rendered as an empty post with a broken link (same as in
// se_get_content_by_tag())
if(empty($get_posts[0]['post_id'])) {
    $get_posts = [];
}


$nextPage = $posts_start+$posts_limit;
$prevPage = $posts_start-$posts_limit;
$cnt_pages = ceil($cnt_filter_posts / $posts_limit);
$pagination = array();

if($cnt_pages > 1) {
    $show_pagination = true;
    // a page beyond the last one has no active link
    $current_page = 1;
	
	for($i=0;$i<$cnt_pages;$i++) {
		
		$active_class = '';
		$set_start = $i+1;
		
		if($i == 0 && $posts_start < 1) {
			$set_start = 1;
			$active_class = 'active';
            $current_page = 1;
		}

		if($set_start == $posts_start) {
			$active_class = 'active';
			$current_page = $set_start;
		}
		
		$pagination_link = se_set_pagination_query($display_mode,$set_start);
        $pagination[] = array(
            "href" => $pagination_link,
            "nbr" => $set_start,
            "active_class" => $active_class
        );
		
	}
	
	$pag_start = $current_page-4;

    if ($pag_start < 0) {
        $pag_start = 0;
    }
    $pagination = array_slice($pagination, $pag_start, 5);
	
	$nextstart = $posts_start+1;
	$prevstart = $posts_start-1;
	
	$older_link_query = se_set_pagination_query($display_mode,$nextstart);
	$newer_link_query = se_set_pagination_query($display_mode,$prevstart);
	
	if($prevstart < 1) {
		$prevstart = 1;
		$newer_link_query = '#';
	}
	
	if($nextstart > $cnt_pages) {
		$older_link_query = '#';
	}

    $smarty->assign('pag_prev_href', $newer_link_query);
    $smarty->assign('pag_next_href', $older_link_query);
} else {
    $show_pagination = false;
}


$show_start = $sql_start+1;
$show_end = $show_start+($posts_limit-1);

if($show_end > $cnt_filter_posts) {
	$show_end = $cnt_filter_posts;
}

//eol pagination


foreach($get_posts as $k => $post) {
		
	$post_releasedate = date($se_settings['dateformat'],$get_posts[$k]['post_releasedate']);
	$post_releasedate_year = date('Y',$get_posts[$k]['post_releasedate']);
	$post_releasedate_month = date('m',$get_posts[$k]['post_releasedate']);
	$post_releasedate_day = date('d',$get_posts[$k]['post_releasedate']);
	$post_releasedate_time = date($se_settings['timeformat'],$get_posts[$k]['post_releasedate']);

    $get_posts[$k]['btn_open_post'] = $lang['btn_read_more'];
    $form_action = '/'.$swifty_slug.$mod_slug;

	
	/* entry date */
	$entrydate_year = date('Y',$get_posts[$k]['post_date']);
	
	/* post images */
	$first_post_image = '';
	$post_images = explode("<->", $get_posts[$k]['post_images']);
    $get_posts[$k]['post_tmb_src'] = $post_images[1] ?? '';
	

	if($get_posts[$k]['post_type'] == 'g') {

		$gallery_dir = 'assets/galleries/'.$entrydate_year.'/gallery'.$get_posts[$k]['post_id'].'/';
		$fp = $gallery_dir.'*_tmb.jpg';
		$thumbs_array = glob("$fp");
		arsort($thumbs_array);
		$cnt_thumbs_array = count($thumbs_array);
		// reset per post, otherwise an empty gallery shows the thumbs of the previous one
		$gallery_thumbs = array();
		if($cnt_thumbs_array > 0) {

			$x = 0;
			foreach($thumbs_array as $tmb) {
				$x++;
				$tmb_src = '/'.$tmb;
				$img_src = str_replace('_tmb','_img',$tmb_src);

                $gallery_thumbs[] = array(
                    "tmb_src" => $tmb_src,
                    "img_src" => $img_src
                );
				
				if($x == 5) {
					break;
				}
				
			}
		}
        $get_posts[$k]['post_thumbnails'] = $gallery_thumbs;
        $btn_show_gallery = str_replace("{cnt_images}", $cnt_thumbs_array, $lang['btn_show_gallery']);
        $get_posts[$k]['btn_open_post'] = $btn_show_gallery;
	}

	if($get_posts[$k]['post_type'] == 'v') {
        $get_posts[$k]['video_id'] = se_get_youtube_video_id((string) $get_posts[$k]['post_video_url']);
	}


	$post_filename = basename($get_posts[$k]['post_slug']);
    $get_posts[$k]['post_href'] = SE_INCLUDE_PATH . "/".$target_page[0]."$post_filename-".$get_posts[$k]['post_id'].".html";

    if($get_posts[$k]['post_hide_detail_page'] == "1") {
        $get_posts[$k]['post_href'] = false;
    }

    $get_posts[$k]['post_teaser'] = htmlspecialchars_decode($get_posts[$k]['post_teaser']);
    $get_posts[$k]['post_text'] = htmlspecialchars_decode($get_posts[$k]['post_text']);

    /* categories */
    $post_categories = explode('<->', $get_posts[$k]['post_categories']);
    $category = array();
    foreach ($all_categories as $cats) {
        if (in_array($cats['cat_hash'], $post_categories)) {
            $cat_href = '/' . $swifty_slug . $cats['cat_name_clean'] . '/';
            $category[] = array(
                "cat_href" => $cat_href,
                "cat_title" => $cats['cat_name']
            );
        }
    }
    $get_posts[$k]['post_categories'] = $category;

    /* tags */
    $tags = se_get_content_tags('post', (int) $get_posts[$k]['post_id']);
    $content_tags = array();
    foreach ($tags as $tag) {
        $tag_href = se_get_tagged_page_url($tag['tag_name_clean'], $page_contents['page_language'])
            ?? ('/' . $swifty_slug . $mod_slug . '?tag=' . urlencode($tag['tag_name_clean']));
        $content_tags[] = array(
            "tag_href" => $tag_href,
            "tag_title" => se_tag_name_for_theme($tag)
        );
    }
    $get_posts[$k]['content_tags'] = $content_tags;


	/* vote up or down this post */
	if($get_posts[$k]['post_votings'] == 2 || $get_posts[$k]['post_votings'] == 3) {
        $get_posts[$k]['show_voting'] = true;
		$voter_data = false;
		$voting_type = array("upv","dnv");
		$user_nick = (string) ($_SESSION['user_nick'] ?? '');
		if($get_posts[$k]['post_votings'] == 2) {
			if($user_nick == '') {
				$voter_data = false;
			} else {
				$voter_data = se_check_user_legitimacy($get_posts[$k]['post_id'],$user_nick,$voting_type);
			}
		}
		
		// same as the post page: an empty nick is an anonymous voter
		if($get_posts[$k]['post_votings'] == 3) {
			if($user_nick == '') {
				$voter_name = se_generate_anonymous_voter();
				$voter_data = se_check_user_legitimacy($get_posts[$k]['post_id'],$voter_name,$voting_type);	
			} else {
				$voter_data = se_check_user_legitimacy($get_posts[$k]['post_id'],$user_nick,$voting_type);
			}
		}
				
		if($voter_data == true) {
            // user can vote
            $get_posts[$k]['votes_status_up'] = '';
            $get_posts[$k]['votes_status_dn'] = '';
        } else {
            $get_posts[$k]['votes_status_up'] = 'disabled';
            $get_posts[$k]['votes_status_dn'] = 'disabled';
        }
		
		$votes = se_get_voting_data('post',$get_posts[$k]['post_id']);
        $get_posts[$k]['votes_up'] = (int) $votes['upv'];
        $get_posts[$k]['votes_dn'] = (int) $votes['dnv'];
		
	} else {
        $get_posts[$k]['show_voting'] = false;
	}
	

    $get_posts[$k]['post_releasedate_str'] = date($se_settings['dateformat'], $get_posts[$k]['post_releasedate']);

	/* links */
	$redirect = $swifty_slug.'?goto='.$get_posts[$k]['post_id'];
    $get_posts[$k]['post_external_link'] = $get_posts[$k]['post_link'];
    $get_posts[$k]['post_external_redirect'] = $redirect;


    if ($get_posts[$k]['post_status'] == '2') {
        $get_posts[$k]['draft_message'] = '<div class="alert alert-draft"><small>' . $lang['post_is_draft'] . '</small></div>';
        $get_posts[$k]['post_css_classes'] = 'draft';
    }


	
}


$smarty->assign('lang_entries', $lang['label_entries']);
$smarty->assign('lang_entries_total', $lang['label_entries_total']);
$smarty->assign('post_cnt', $cnt_filter_posts);
$smarty->assign('post_start_nbr', $show_start);
$smarty->assign('post_end_nbr', $show_end);

$smarty->assign('posts', $get_posts);

$form_action = '/' . $swifty_slug . $mod_slug;
$smarty->assign('form_action', $form_action);
$smarty->assign('btn_download', $lang['btn_download']);

$smarty->assign('show_posts_list', $show_posts_list);
$smarty->assign('show_pagination', $show_pagination);
$smarty->assign('pagination', $pagination);



$posts_page = $smarty->fetch("posts-list.tpl", $cache_id);
$smarty->assign('page_content', $posts_page, true);

$smarty->assign('categories', $categories);
$smarty->assign('category_template_data', $category_template_data);