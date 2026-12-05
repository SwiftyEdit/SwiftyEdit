<?php
	
/**
 * get entries from se_posts
 * @param integer $start
 * @param mixed $limit all or number
 * @param array $filter
 * @return array
 */

function se_get_post_entries($start,$limit,$filter): array {
	
	global $db_posts;
	global $db_type;
	global $time_string_start;
	global $time_string_end;
	global $time_string_now;
	global $se_settings;
	global $se_labels;
	
	if(SE_SECTION == 'frontend') {
		global $se_settings;
	}
	
	if(empty($start)) {
		$start = 0;
	}
	if(empty($limit)) {
		$limit = 10;
	}	
	
		
	$limit_str = 'LIMIT '. (int) $start;
	
	if($limit == 'all') {
		$limit_str = '';
	} else {
		$limit_str .= ', '. (int) $limit;
	}
	
	
	/**
	 * order and direction
	 * we ignore $order and $direction
	 */

	$order = "ORDER BY post_fixed ASC, sortdate DESC, post_priority DESC, post_id DESC";


	/* set filters */
	$sql_filter_start = 'WHERE post_id IS NOT NULL ';

	// Bound parameters for the WHERE clause instead of building the SQL
	// string via raw interpolation - these values used to be embedded
	// directly with no escaping at all.
	$map = [];
	$ph_index = 0;
	$bind = function ($value) use (&$map, &$ph_index) {
		$key = ':filter_ph' . $ph_index++;
		$map[$key] = (string)$value;
		return $key;
	};

    /* text search */
    if($filter['text'] != '') {
        $sql_text_filter = '';
        $all_filter = explode(" ",$filter['text']);
        // loop through keywords
        foreach($all_filter as $f) {
            if($f == "") { continue; }
            $ph_tags = $bind('%' . $f . '%');
            $ph_title = $bind('%' . $f . '%');
            $ph_teaser = $bind('%' . $f . '%');
            $ph_text = $bind('%' . $f . '%');
            $sql_text_filter .= "(post_tags like $ph_tags OR post_title like $ph_title OR post_teaser like $ph_teaser OR post_text like $ph_text) AND";
        }
        $sql_text_filter = substr("$sql_text_filter", 0, -4); // cut the last ' AND'

    } else {
        $sql_text_filter = '';
    }

	/* language filter */
    if($filter['languages'] != '') {
        $sql_lang_filter = "post_lang IS NULL OR ";
        $lang = explode('-', $filter['languages']);
        foreach ($lang as $l) {
            if ($l != '') {
                $ph = $bind('%' . $l . '%');
                $sql_lang_filter .= "(post_lang LIKE $ph) OR ";
            }
        }
        $sql_lang_filter = substr("$sql_lang_filter", 0, -3); // cut the last ' OR'
    } else {
        $sql_lang_filter = '';
    }

	/* type filter */
	$sql_types_filter = "post_type IS NULL OR ";
	$types = explode('-', $filter['types']);
	foreach($types as $t) {
		if($t != '') {
			$ph = $bind('%' . $t . '%');
			$sql_types_filter .= "(post_type LIKE $ph) OR ";
		}
	}
	$sql_types_filter = substr("$sql_types_filter", 0, -3); // cut the last ' OR'


	/* status filter */
    if($filter['status'] != '') {
        $sql_status_filter = "post_status IS NULL OR ";
        $status = explode('-', $filter['status']);
        foreach ($status as $s) {
            if ($s != '') {
                $ph = $bind('%' . $s . '%');
                $sql_status_filter .= "(post_status LIKE $ph) OR ";
            }
        }
        $sql_status_filter = substr("$sql_status_filter", 0, -3); // cut the last ' OR'
    } else {
        $sql_status_filter = '';
    }

	/* category filter */
	if($filter['categories'] == 'all' OR $filter['categories'] == '') {
		$sql_cat_filter = '';
	} else {

		$sql_cat_filter = '';
		$cats = explode(',', $filter['categories']);
		foreach($cats as $c) {
			if($c != '') {
				$ph = $bind('%' . $c . '%');
				$sql_cat_filter .= "(post_categories LIKE $ph) OR ";
			}
		}
		$sql_cat_filter = substr("$sql_cat_filter", 0, -3); // cut the last ' OR'
	}

	/* tag filter */
	if(empty($filter['tag'])) {
		$sql_tag_filter = '';
	} else {
		// se_tags_relations lives in the content DB, not the posts DB
		// this query runs on - resolve matching ids in PHP first
		$tag_content_ids = se_get_content_ids_by_tag('post', $filter['tag']);
		if(empty($tag_content_ids)) {
			$sql_tag_filter = '1=0';
		} else {
			$ph_ids = array_map(fn($id) => $bind($id), $tag_content_ids);
			$sql_tag_filter = 'post_id IN (' . implode(',', $ph_ids) . ')';
		}
	}

	/* label filter */
	if(!isset($filter['labels']) OR $filter['labels'] == 'all' OR $filter['labels'] == '') {
		$sql_label_filter = '';
	} else {

		$sql_label_filter = '';
		$checked_labels_array = explode('-', $filter['labels']);

		for($i=0;$i<count($se_labels);$i++) {
			$label = $se_labels[$i]['label_id'];
			if(in_array($label, $checked_labels_array)) {
				$ph1 = $bind('%,' . $label . ',%');
				$ph2 = $bind('%,' . $label);
				$ph3 = $bind($label . ',%');
				$ph4 = $bind($label);
				$sql_label_filter .= "post_labels LIKE $ph1 OR post_labels LIKE $ph2 OR post_labels LIKE $ph3 OR post_labels = $ph4 OR ";
			}
		}
		$sql_label_filter = substr("$sql_label_filter", 0, -3); // cut the last ' OR'
	}

	$sql_filter = $sql_filter_start;
	
	if($sql_lang_filter != "") {
		$sql_filter .= " AND ($sql_lang_filter) ";
	}
	if($sql_types_filter != "") {
		$sql_filter .= " AND ($sql_types_filter) ";
	}
	if($sql_status_filter != "") {
		$sql_filter .= " AND ($sql_status_filter) ";
	}
	if($sql_cat_filter != "") {
		$sql_filter .= " AND ($sql_cat_filter) ";
	}
	if($sql_tag_filter != "") {
		$sql_filter .= " AND ($sql_tag_filter) ";
	}
	if($sql_label_filter != "") {
		$sql_filter .= " AND ($sql_label_filter) ";
	}
    if($sql_text_filter != "") {
        $sql_filter .= " AND ($sql_text_filter) ";
    }

	if(SE_SECTION == 'frontend') {
		$ph_now = $bind($time_string_now);
		$sql_filter .= "AND post_releasedate <= $ph_now ";
	}

	if($time_string_start != '') {
		$ph_start = $bind($time_string_start);
		$ph_end = $bind($time_string_end);
		$ph_now2 = $bind($time_string_now);
		$sql_filter .= "AND post_releasedate >= $ph_start AND post_releasedate <= $ph_end AND post_releasedate < $ph_now2 ";
	}

	if($db_type == 'sqlite') {
		$sql = "SELECT *, strftime('%Y-%m-%d',datetime(post_releasedate, 'unixepoch')) as 'sortdate' FROM se_posts $sql_filter $order $limit_str";
	} else {
		$sql = "SELECT *, FROM_UNIXTIME(post_releasedate,'%Y-%m-%d') as 'sortdate' FROM se_posts $sql_filter $order $limit_str";
	}

	$entries = $db_posts->query($sql, $map)->fetchAll(PDO::FETCH_ASSOC);
	// html-encoded like before raw data storage, see se_post_legacy_row()
	$entries = array_map('se_post_legacy_row', $entries);

	$sql_cnt = "SELECT count(*) AS 'A', (SELECT count(*) FROM se_posts $sql_filter) AS 'filter_posts',  (SELECT count(*) FROM se_posts WHERE post_type IN ('m','i','g','f','v','l') ) AS 'all_posts'";
	$stat = $db_posts->query($sql_cnt, $map)->fetch(PDO::FETCH_ASSOC);

	/* number of posts that match the filter */
	$entries[0]['cnt_posts'] = $stat['filter_posts'];
    $entries[0]['cnt_all_posts'] = $stat['all_posts'];
	return $entries;
	
}


function se_get_event_entries($start,$limit,$filter) {

    global $db_posts;
    global $db_type;
    global $time_string_start;
    global $time_string_end;
    global $time_string_now;
    global $se_settings;
    global $se_labels;

    if(empty($start)) {
        $start = 0;
    }
    if(empty($limit)) {
        $limit = 10;
    }


    $limit_str = 'LIMIT '. (int) $start;

    if($limit == 'all') {
        $limit_str = '';
    } else {
        $limit_str .= ', '. (int) $limit;
    }

    if(!isset($filter['labels'])) {
        $filter['labels'] = '';
    }


    /**
     * order and direction
     * we ignore $order and $direction
     */

    $order = 'ORDER BY fixed ASC, sortdate_events ASC, priority DESC';

    /* set filters */
    $sql_filter_start = "WHERE id IS NOT NULL ";

    // Bound parameters for the WHERE clause instead of building the SQL
    // string via raw interpolation - these values used to be embedded
    // directly with no escaping at all.
    $map = [];
    $ph_index = 0;
    $bind = function ($value) use (&$map, &$ph_index) {
        $key = ':filter_ph' . $ph_index++;
        $map[$key] = (string)$value;
        return $key;
    };

    /* language filter */
    if($filter['languages'] != '') {
        $sql_lang_filter = "event_lang IS NULL OR ";
        $lang = explode('-', $filter['languages']);
        foreach ($lang as $l) {
            if ($l != '') {
                $ph = $bind('%' . $l . '%');
                $sql_lang_filter .= "(event_lang LIKE $ph) OR ";
            }
        }
        $sql_lang_filter = substr("$sql_lang_filter", 0, -3); // cut the last ' OR'
    } else {
        $sql_lang_filter = '';
    }

    /* text search */
    if($filter['text_search'] != '') {
        $sql_text_filter = '';
        $all_filter = explode(" ",$filter['text_search']);
        // loop through keywords
        foreach($all_filter as $f) {
            if($f == "") { continue; }
            $ph_tags = $bind('%' . $f . '%');
            $ph_title = $bind('%' . $f . '%');
            $ph_teaser = $bind('%' . $f . '%');
            $ph_text = $bind('%' . $f . '%');
            $sql_text_filter .= "(tags like $ph_tags OR title like $ph_title OR teaser like $ph_teaser OR text like $ph_text) AND";
        }
        $sql_text_filter = substr("$sql_text_filter", 0, -4); // cut the last ' AND'

    } else {
        $sql_text_filter = '';
    }

    /* status filter */
    if($filter['status'] != '') {
        $sql_status_filter = "status IS NULL OR ";
        $status = explode('-', $filter['status']);
        foreach ($status as $s) {
            if ($s != '') {
                $ph = $bind('%' . $s . '%');
                $sql_status_filter .= "(status LIKE $ph) OR ";
            }
        }
        $sql_status_filter = substr("$sql_status_filter", 0, -3); // cut the last ' OR'
    } else {
        $sql_status_filter = '';
    }


    /* category filter */
    if($filter['categories'] == 'all' OR $filter['categories'] == '') {
        $sql_cat_filter = '';
    } else {

        $sql_cat_filter = '';
        $cats = explode(',', $filter['categories']);
        foreach($cats as $c) {
            if($c != '') {
                $ph = $bind('%' . $c . '%');
                $sql_cat_filter .= "(categories LIKE $ph) OR ";
            }
        }
        $sql_cat_filter = substr("$sql_cat_filter", 0, -3); // cut the last ' OR'
    }

    /* label filter */
    if($filter['labels'] == 'all' OR $filter['labels'] == '') {
        $sql_label_filter = '';
    } else {

        $sql_label_filter = '';
        $checked_labels_array = explode('-', $filter['labels']);

        for($i=0;$i<count($se_labels);$i++) {
            $label = $se_labels[$i]['label_id'];
            if(in_array($label, $checked_labels_array)) {
                $ph1 = $bind('%,' . $label . ',%');
                $ph2 = $bind('%,' . $label);
                $ph3 = $bind($label . ',%');
                $ph4 = $bind($label);
                $sql_label_filter .= "labels LIKE $ph1 OR labels LIKE $ph2 OR labels LIKE $ph3 OR labels = $ph4 OR ";
            }
        }
        $sql_label_filter = substr("$sql_label_filter", 0, -3); // cut the last ' OR'
    }

    /* tag filter */
    if(empty($filter['tag'])) {
        $sql_tag_filter = '';
    } else {
        // se_tags_relations lives in the content DB, not the posts DB
        // this query runs on - resolve matching ids in PHP first
        $tag_content_ids = se_get_content_ids_by_tag('event', $filter['tag']);
        if(empty($tag_content_ids)) {
            $sql_tag_filter = '1=0';
        } else {
            $ph_ids = array_map(fn($id) => $bind($id), $tag_content_ids);
            $sql_tag_filter = 'id IN (' . implode(',', $ph_ids) . ')';
        }
    }

    $sql_filter = $sql_filter_start;

    if($sql_lang_filter != "") {
        $sql_filter .= " AND ($sql_lang_filter) ";
    }

    if($sql_status_filter != "") {
        $sql_filter .= " AND ($sql_status_filter) ";
    }
    if($sql_cat_filter != "") {
        $sql_filter .= " AND ($sql_cat_filter) ";
    }
    if($sql_tag_filter != "") {
        $sql_filter .= " AND ($sql_tag_filter) ";
    }
    if($sql_label_filter != "") {
        $sql_filter .= " AND ($sql_label_filter) ";
    }

    if($sql_text_filter != "") {
        $sql_filter .= " AND ($sql_text_filter) ";
    }

    /* we hide past events in frontend */
    if(SE_SECTION == 'frontend') {
        $ph_now = $bind($time_string_now);
        $sql_filter .= "AND releasedate <= $ph_now ";
        $time_hide_events = $time_string_now-$se_settings['posts_event_time_offset'];
        $ph_hide = $bind($time_hide_events);
        $sql_filter .= "AND event_enddate >= $ph_hide ";
    }

    /* hide past events in backend */
    if(SE_SECTION !== 'frontend' AND $_SESSION['show_past_events'] == 2) {
        $time_string_now = time();
        $time_hide_events = $time_string_now-$se_settings['posts_event_time_offset'];
        $ph_hide2 = $bind($time_hide_events);
        $sql_filter .= "AND event_enddate >= $ph_hide2 ";
    }

    if($time_string_start != '') {
        $ph_start = $bind($time_string_start);
        $ph_end = $bind($time_string_end);
        $ph_now2 = $bind($time_string_now);
        $sql_filter .= "AND releasedate >= $ph_start AND releasedate <= $ph_end AND releasedate < $ph_now2 ";
    }

    if($db_type == 'sqlite') {
        $sql = "SELECT * , strftime('%Y-%m-%d',datetime(releasedate, 'unixepoch')) as 'sortdate', strftime('%Y-%m-%d',datetime(event_startdate, 'unixepoch')) as 'sortdate_events' FROM se_events $sql_filter $order $limit_str";
    } else {
        $sql = "SELECT * , FROM_UNIXTIME(releasedate,'%Y-%m-%d') as 'sortdate', FROM_UNIXTIME(event_startdate,'%Y-%m-%d') as 'sortdate_events' FROM se_events $sql_filter $order $limit_str";
    }

    $entries = $db_posts->query($sql, $map)->fetchAll(PDO::FETCH_ASSOC);
    // html-encoded like before raw data storage, see se_event_legacy_row()
    $entries = array_map('se_event_legacy_row', $entries);

    $sql_cnt = "SELECT count(*) AS 'A', (SELECT count(*) FROM se_events $sql_filter) AS 'filter_events', (SELECT count(*) FROM se_events) AS 'all_events'";
    $stat = $db_posts->query($sql_cnt, $map)->fetch(PDO::FETCH_ASSOC);

    /* number of posts that match the filter */
    $entries[0]['cnt_events'] = $stat['filter_events'];
    $entries[0]['cnt_all_events'] = $stat['all_events'];
    return $entries;

}



/**
 * a post, its texts html-encoded like before raw data storage
 * (see se_post_legacy_row()) - the ACP forms read the raw row instead
 *
 * @param mixed $id
 * @return array|null
 */
function se_get_post_data($id) {
	
	global $db_posts;
	
	$post_data = $db_posts->get("se_posts","*", [
		"post_id" => $id
	]);
	
	return is_array($post_data) ? se_post_legacy_row($post_data) : $post_data;
}


/**
 * an event, its texts html-encoded like before raw data storage
 * (see se_event_legacy_row()) - the ACP forms read the raw row instead
 *
 * @param mixed $id
 * @return array|null
 */
function se_get_event_data($id) {

    global $db_posts;

    $data = $db_posts->get("se_events","*", [
        "id" => $id
    ]);

    return is_array($data) ? se_event_legacy_row($data) : $data;
}

/**
 * a row of se_posts in the stored format from before raw data storage: the
 * handlers, themes and plugin hooks decode these values (htmlspecialchars_decode,
 * text_parser ...). Rows of an unconverted table are returned unchanged.
 * Transitional, remove in V3 together with the decoding.
 *
 * @param array $post
 * @return array
 */
function se_post_legacy_row(array $post): array {
	return se_db_legacy_row('se_posts', $post, [
		'post_title' => 'chars', 'post_teaser' => 'chars', 'post_text' => 'chars',
		'post_tags' => 'chars', 'post_link' => 'chars', 'post_link_text' => 'chars',
		'post_video_url' => 'chars', 'post_author' => 'chars', 'post_source' => 'chars',
		'post_rss_url' => 'chars', 'post_canonical_url' => 'chars',
		'post_attachments' => 'chars', 'post_template_values' => 'chars',
		'post_file_attachment' => 'chars', 'post_file_attachment_external' => 'chars',
		'post_file_license' => 'chars', 'post_file_version' => 'chars',
		'post_meta_title' => 'entities', 'post_meta_description' => 'entities'
	]);
}

/**
 * a row of se_events in the stored format from before raw data storage,
 * see se_post_legacy_row()
 *
 * @param array $event
 * @return array
 */
function se_event_legacy_row(array $event): array {
	return se_db_legacy_row('se_events', $event, [
		'title' => 'chars', 'teaser' => 'chars', 'text' => 'chars', 'tags' => 'chars',
		'author' => 'chars', 'rss_url' => 'chars', 'canonical_url' => 'chars',
		'template_values' => 'chars', 'event_zip' => 'chars', 'event_city' => 'chars',
		'event_street' => 'chars', 'event_street_nbr' => 'chars',
		'event_price_note' => 'chars', 'event_guestlist_limit' => 'chars',
		'meta_title' => 'entities', 'meta_description' => 'entities'
	]);
}

/**
 * Whether a blog post is visible to a non-admin frontend visitor:
 * drafts ("post_status" == 2) and posts with a release date in the future
 * are not - same rules as se_product_is_publicly_visible() for products.
 * The blog listing already filters these out (se_get_post_entries()), this
 * is for the detail page, which is reachable by URL.
 *
 * @param array $data row from se_posts
 * @return bool
 */
function se_post_is_publicly_visible(array $data): bool {

    if (($data['post_status'] ?? null) == '2') {
        return false;
    }

    $releasedate = $data['post_releasedate'] ?? null;
    if ($releasedate !== null && $releasedate !== '' && (int) $releasedate > time()) {
        return false;
    }

    return true;
}

/**
 * YouTube video id from the url of a video post (post_video_url).
 * Supports youtube.com/watch?v=, youtu.be/, /embed/, /shorts/ and /live/ urls.
 *
 * @param string $url stored html-encoded (blog data-writer)
 * @return string the video id, empty if there is none
 */
function se_get_youtube_video_id(string $url): string {

    $parts = parse_url(trim(html_entity_decode($url, ENT_QUOTES, 'UTF-8')));
    if (!is_array($parts)) {
        return '';
    }

    $host = preg_replace('/^(www|m)\./', '', strtolower($parts['host'] ?? ''));
    $path = $parts['path'] ?? '';
    parse_str($parts['query'] ?? '', $query);

    if (!in_array($host, ['youtube.com', 'youtube-nocookie.com', 'youtu.be'])) {
        return '';
    }

    $video_id = '';
    if (isset($query['v']) && is_string($query['v'])) {
        $video_id = $query['v'];
    } else if ($host == 'youtu.be') {
        $video_id = explode('/', trim($path, '/'))[0];
    } else if (preg_match('~^/(embed|shorts|live)/([^/]+)~', $path, $matches)) {
        $video_id = $matches[2];
    }

    // youtube ids are 11 characters, the id ends up in the embed url
    if (!preg_match('/^[A-Za-z0-9_-]{11}$/', $video_id)) {
        return '';
    }
    return $video_id;
}

/**
 * Whether an event is visible to a non-admin frontend visitor - same rules
 * as se_post_is_publicly_visible(). Past events stay visible by URL, only
 * the listing hides them.
 *
 * @param array $data row from se_events
 * @return bool
 */
function se_event_is_publicly_visible(array $data): bool {

    if (($data['status'] ?? null) == '2') {
        return false;
    }

    $releasedate = $data['releasedate'] ?? null;
    if ($releasedate !== null && $releasedate !== '' && (int) $releasedate > time()) {
        return false;
    }

    return true;
}


/**
 * print currency
 * aka 9,99
 *
 */
 
function se_post_print_currency($number) {

	$number = number_format($number, 2, ',', '.');
	
	$comma_pos = stripos($number, ",");
	$article_price_big = substr("$number", 0, $comma_pos);
	$article_price_small = substr("$number", -2);
	$article_price_string = "<span class='price-predecimal'>$article_price_big</span><span class='price-decimal'>,$article_price_small</span>";
		
	return $article_price_string;
}


/**
 * calculate product's price
 * return net and gross price, formatted and raw
 * @param float|string $price price net (stored in the database, decimal comma)
 * @param integer $tax
 * @param integer $amount
 * @return array gross, gross_single, gross_raw, net, net_single, net_raw
 */
function se_posts_calc_price($price,$tax,$amount=1) {
	
	if(empty($price)) {
		$price = 0;
	}
	
	$price = str_replace('.', '', $price);
	$price = str_replace(',', '.', $price);
    $price = number_format((float) $price, 8, '.', '');

    $price_single_net = round((float) $price,8);
    $price_sum_net = $price_single_net*$amount;

    if($tax != '0') {
        $price_single_gross = $price_single_net * ($tax + 100) / 100;
        $price_single_gross = round($price_single_gross, 2);
        $price_sum_gross = $price_single_gross * $amount;
    } else {
        $price_single_gross = $price_single_net;
        $price_sum_gross = $price_sum_net;
    }

	$prices['gross'] = se_post_print_currency($price_sum_gross);
	$prices['net'] = se_post_print_currency($price_sum_net);
    $prices['net_single'] = se_post_print_currency($price_single_net);
    $prices['gross_single'] = se_post_print_currency($price_single_gross);
	$prices['gross_raw'] = $price_sum_gross;
	$prices['net_raw'] = $price_sum_net;
	
	return $prices;
}





function se_set_pagination_query($display_mode,$start) {
	
	global $swifty_slug;
	global $pb_posts_filter;
	global $pub_preferences;
	global $array_mod_slug;
	
	if($display_mode == 'list_posts_category' OR $display_mode == 'list_products_category') {
		$pagination_link = "/$swifty_slug".$array_mod_slug[0].'/p/'."$start/";
	} else if($display_mode == 'list_archive_year') {
		$pagination_link = "/$swifty_slug".$array_mod_slug[0].'/p/'."$start/";
	} else if($display_mode == 'list_archive_month') {
		$pagination_link = "/$swifty_slug".$array_mod_slug[0].'/'.$array_mod_slug[1].'/p/'."$start/";
	} else if($display_mode == 'list_archive_day') {
		$pagination_link = "/$swifty_slug".$array_mod_slug[0].'/'.$array_mod_slug[1].'/'.$array_mod_slug[2].'/p/'."$start/";
	} else {
		$pagination_link = "/$swifty_slug".'p/'."$start/";
	}

	
	return $pagination_link;
}




/**
 * increase the hits counter
 */

function se_increase_posts_hits($post_id) {

	global $db_posts;

	// User-Agent
	if (se_is_bot()) {
		return;
	}

	// atomic increment, NULL-safe (post_hits has no NOT NULL default) - see
	// se_increase_pageimpression() in func_basics.php for why this matters
	$db_posts->update("se_posts", [
		"post_hits" => \Medoo\Medoo::raw("COALESCE(<post_hits>, 0) + 1")
	],[
		"post_id" => $post_id
	]);

}

/**
 * increase the hits counter for events
 */

function se_increase_events_hits($event_id) {

	global $db_posts;

	// User-Agent
	if (se_is_bot()) {
		return;
	}

	$db_posts->update("se_events", [
		"hits" => \Medoo\Medoo::raw("COALESCE(<hits>, 0) + 1")
	],[
		"id" => $event_id
	]);

}

/**
 * get voting data for posts or comments
 * return array $count['upv'] = x / $count['dnv'] = x, $count['all']
 */

function se_get_voting_data($type,$id) {
	
	global $db_content;
	$id = (int) $id;
	
	if($type == 'post') {
		
		$sql_cnt = "SELECT count(*) AS 'all_comments',
									(SELECT count(*) FROM se_comments WHERE (comment_type = 'upv' OR comment_type = 'dnv') AND comment_relation_id = $id) AS 'all',
									(SELECT count(*) FROM se_comments WHERE comment_type = 'upv' AND comment_relation_id = $id) AS 'upv',
									(SELECT count(*) FROM se_comments WHERE comment_type = 'dnv' AND comment_relation_id = $id) AS 'dnv'
									FROM se_comments";
		
		$count = $db_content->query("$sql_cnt")->fetch(PDO::FETCH_ASSOC);

		return $count;
	}
}

function se_get_votes($type,$id,$section) {
    global $db_content;
    $id = (int) $id;
    $count = 0;
    if($type == 'upv') {
        $comment_type = 'upv';
    } else if($type == 'dnv') {
        $comment_type = 'dnv';
    } else {
        return 0;
    }

    $count = $db_content->count("se_comments",[
        "comment_type" => $comment_type,
        "comment_relation_id" => $id,
        "comment_relation_type" => $section
    ]);

    return $count;
}

/**
 * Voting mode of a blog post (b), event (e) or product (s):
 * 1 = no votings, 2 = registered users only, 3 = everybody.
 * Pages and unknown sections have no votings (1).
 */
function se_get_voting_mode(string $section, int $id): int {

    global $db_posts;

    $mode = match ($section) {
        'b' => $db_posts->get("se_posts", "post_votings", ["post_id" => $id]),
        'e' => $db_posts->get("se_events", "votings", ["id" => $id]),
        's' => $db_posts->get("se_products", "votings", ["id" => $id]),
        default => 1
    };

    return (int) ($mode ?? 1);
}

/**
 * Anonymous votes and guestlist confirmations are stored with a keyed hash
 * of the IP address (se_generate_anonymous_voter()) - only to stop the same
 * visitor from voting twice. After SE_ANONYMOUS_PARTICIPATION_DAYS the hash
 * is emptied; the vote or confirmation itself stays and keeps counting, the
 * visitor could take part again afterwards. Runs whenever somebody votes or
 * confirms (there is no cron), the UPDATE only touches rows past the limit.
 */
const SE_ANONYMOUS_PARTICIPATION_DAYS = 90;

function se_cleanup_anonymous_participation(): void {

    global $db_content;

    $db_content->update("se_comments", [
        "comment_author" => ""
    ], [
        "comment_type" => ["upv", "dnv", "evc"],
        // comment_time is a VARCHAR - 10-digit timestamps compare correctly as text
        "comment_time[<]" => (string) (time() - SE_ANONYMOUS_PARTICIPATION_DAYS * 86400),
        "comment_author[!]" => "",
        // anonymous entries: no user id - NULL, '' or 0 depending on the database
        "OR" => [
            "comment_author_id" => null,
            "comment_author_id #empty" => "",
            "comment_author_id #zero" => 0
        ]
    ]);
}

/**
 * Whether the current visitor may vote with this voting mode (see
 * se_get_voting_mode()) - the event guestlist uses the same values
 */
function se_voting_allowed(int $mode): bool {
    if ($mode === 3) {
        return true;
    }
    return $mode === 2 && is_numeric($_SESSION['user_id'] ?? null);
}


/**
 * check if user can vote on posts
 * $id = comment id
 * $name = user name or ip
 * $type = array("upv","dnv") or ("evc")
 * return true or false
 */
 
function se_check_user_legitimacy($id,$user,$type,$section=null) {
	
	global $db_content;
	
	$get_data = $db_content->select("se_comments", "*",[
			"AND" => [
				"OR" => [
					"comment_type" => $type
				],
				"comment_relation_id" => $id,
                "comment_relation_type" => $section,
				"comment_author" => $user
			]
		]);

		
		if(count($get_data) > 0) {
			return false;
		} else {
			return true;
		}
}




/**
 * get data for events guestlist
 * return number of commitments
 */
 
function se_get_event_confirmation_data($id) {
	
	global $db_content;
	$count_evc = $db_content->count("se_comments", [
		"AND" => [
			"comment_type" => "evc",
			"comment_relation_id" => $id
		]
	]);
	
	$event_data = array('evc' => $count_evc);
	
	return $event_data;
}


/**
 * generate anonymous voter name
 * we use this only if votings are allowed for all
 */
 
function se_generate_anonymous_voter() {

	// REMOTE_ADDR only - Client-IP / X-Forwarded-For are set by the client
	// itself, a new value per request meant a new vote per request
	$ip = $_SERVER['REMOTE_ADDR'] ?? '';

	// keyed hash instead of md5($ip): an md5 of an IPv4 address can be reversed
	// in seconds by trying all addresses, this one only with the site secret.
	// Shortened to 32 characters, the length of the former md5 values.
	return substr(hash_hmac('sha256', $ip, se_get_site_secret()), 0, 32);
}