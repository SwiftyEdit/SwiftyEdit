<?php

//error_reporting(E_ALL ^E_NOTICE);


/**
 * Get products with filtering support
 *
 * @param int $start Starting offset for pagination
 * @param int|string $limit Number of products or 'all'
 * @param array $filter Filter configuration:
 *   - languages: string (language filter)
 *   - status: string (status filter)
 *   - categories: string (category filter)
 *   - labels: string (label filter)
 *   - text_search: string (search query)
 *   - sort_by: string (name|pasc|pdesc|ts)
 *   - custom_filter: array (filter item IDs for AND logic)
 *   - custom_range_filter: array (filter item IDs for OR logic)
 *
 * @return array Products with match statistics
 */
function se_get_products($start, $limit, $filter)
{
    global $db_posts;

    if (SE_SECTION == 'frontend') {
        global $se_settings;
    }

    if (empty($start)) {
        $start = 0;
    }
    if (empty($limit)) {
        $limit = 10;
    }

    // Build limit clause
    $limit_str = 'LIMIT ' . (int)$start;
    if ($limit == 'all') {
        $limit_str = '';
    } else {
        $limit_str .= ', ' . (int)$limit;
    }

    // Default order and direction
    $order = "ORDER BY fixed ASC, priority DESC, id DESC";

    // Custom order rules
    if (!empty($filter['sort_by'])) {
        switch ($filter['sort_by']) {
            case 'name':
                $order = "ORDER BY fixed ASC, title ASC, priority DESC";
                break;
            case 'pasc':
                $order = "ORDER BY fixed ASC, product_price_net*1 ASC, priority DESC";
                break;
            case 'pdesc':
                $order = "ORDER BY fixed ASC, product_price_net*1 DESC, priority DESC";
                break;
            case 'ts':
                $order = "ORDER BY fixed ASC, product_cnt_sales DESC, priority DESC";
                break;
        }
    }

    $where = se_build_products_where($filter);
    $sql_filter = $where['sql'];
    $map = $where['map'];

    // Subquery: Find parent product IDs
    // For variants: take parent_id, for products: take id
    $subquery = "
        SELECT DISTINCT
            CASE
                WHEN type LIKE '%v%' THEN parent_id
                ELSE id
            END as product_id
        FROM se_products
        $sql_filter
    ";

    // Main query: Only return parent products
    $sql = "SELECT * FROM se_products
            WHERE id IN ($subquery)
            AND type LIKE '%p%'
            $order $limit_str";

    // themes and handlers get the stored format from before raw data storage
    $entries = array_map('se_product_legacy_row', $db_posts->query($sql, $map)->fetchAll(PDO::FETCH_ASSOC));

    // Count query for statistics
    $sql_cnt = "SELECT
        count(*) AS 'P',
        (SELECT count(*) FROM se_products WHERE type LIKE '%p%') AS 'A',
        (SELECT count(DISTINCT CASE WHEN type LIKE '%v%' THEN parent_id ELSE id END)
         FROM se_products $sql_filter) AS 'F' ";

    $stat = $db_posts->query($sql_cnt, $map)->fetch(PDO::FETCH_ASSOC);

    // Add statistics to results
    if (count($entries) > 0) {
        $entries[0]['cnt_products_match'] = $stat['F'];
        $entries[0]['cnt_products_all'] = $stat['A'];
    }

    return $entries;
}

/**
 * Build the WHERE clause for product queries
 *
 * Shared by se_get_products() and se_get_product_filter_counts(), so the
 * product list and the sidebar filter counters always use the same rules.
 * The clause matches single rows (products and variants), callers map
 * variants to their parent product themselves.
 *
 * @param array $filter Filter configuration, see se_get_products()
 * @return array ['sql' => string (starts with WHERE), 'map' => array (bound parameters)]
 */
function se_build_products_where($filter)
{
    global $time_string_start, $time_string_end, $time_string_now, $se_labels;

    // Initialize filter defaults
    if (!isset($filter['labels'])) {
        $filter['labels'] = '';
    }
    if (!isset($filter['text_search'])) {
        $filter['text_search'] = '';
    }

    // Bound parameters for the WHERE clause. Values used to be interpolated
    // into the SQL string after addslashes() - that's not a real defense on
    // SQLite, which has no backslash-escaping in string literals (only a
    // doubled '' escapes a quote), so a quote in a filter value could break
    // out of the literal. Every LIKE/comparison value below is passed as a
    // bound parameter instead.
    $map = [];
    $ph_index = 0;
    $bind = function ($value) use (&$map, &$ph_index) {
        $key = ':filter_ph' . $ph_index++;
        $map[$key] = (string)$value;
        return $key;
    };

    // Base filter: products and variants
    $sql_filter_start = "WHERE (type LIKE '%p%' OR type LIKE '%v%') ";

    // Language filter
    $sql_lang_filter = '';
    if (!empty($filter['languages'])) {
        $sql_lang_filter = "product_lang IS NULL OR ";
        $lang = explode('-', $filter['languages']);
        foreach ($lang as $l) {
            if ($l != '') {
                $ph = $bind('%' . trim($l) . '%');
                $sql_lang_filter .= "(product_lang LIKE $ph) OR ";
            }
        }
        $sql_lang_filter = rtrim($sql_lang_filter, ' OR ');
    }

    // Custom product filter with proper OR/AND logic
    $sql_product_filter = '';
    if (!empty($filter['custom_filter_groups']) && is_array($filter['custom_filter_groups'])) {

        $group_conditions = [];

        // Iterate through filter groups
        foreach ($filter['custom_filter_groups'] as $group_id => $item_ids) {
            $item_conditions = [];

            // Within a group: OR logic (Rot OR Gelb)
            foreach ($item_ids as $item_id) {
                $item_id = (int)$item_id;
                $item_conditions[] = "filter LIKE '%:\"$item_id\"%'";
            }

            if (!empty($item_conditions)) {
                // Combine items within group with OR
                $group_conditions[] = '(' . implode(' OR ', $item_conditions) . ')';
            }
        }

        if (!empty($group_conditions)) {
            $sql_product_filter = implode(' AND ', $group_conditions);
        }
    }


    // Custom range filter (OR logic for range)
    $sql_product_range_filter = '';
    if (!empty($filter['custom_range_filter']) && is_array($filter['custom_range_filter'])) {
        foreach ($filter['custom_range_filter'] as $custom_range_filter) {
            if ($custom_range_filter != '') {
                $custom_range_filter = (int)$custom_range_filter;
                $sql_product_range_filter .= "(filter LIKE '%:\"$custom_range_filter\"%') OR ";
            }
        }
        $sql_product_range_filter = rtrim($sql_product_range_filter, ' OR ');
    }

    // Text search
    $sql_text_filter = '';
    if (!empty($filter['text_search'])) {
        $all_filter = explode(" ", $filter['text_search']);
        foreach ($all_filter as $f) {
            if ($f == "") {
                continue;
            }
            $ph_tags = $bind('%' . $f . '%');
            $ph_title = $bind('%' . $f . '%');
            $ph_teaser = $bind('%' . $f . '%');
            $ph_text = $bind('%' . $f . '%');
            $sql_text_filter .= "(tags LIKE $ph_tags OR title LIKE $ph_title OR teaser LIKE $ph_teaser OR text LIKE $ph_text) AND ";
        }
        $sql_text_filter = rtrim($sql_text_filter, ' AND ');
    }

    // Status filter
    $sql_status_filter = '';
    if (!empty($filter['status'])) {
        $sql_status_filter = "status IS NULL OR ";
        // Replace 4 (global invisible) with 3 (product invisible)
        $filter['status'] = str_replace("4", "3", $filter['status']);
        $status = explode('-', $filter['status']);
        foreach ($status as $s) {
            if ($s != '') {
                $ph = $bind('%' . $s . '%');
                $sql_status_filter .= "(status LIKE $ph) OR ";
            }
        }
        $sql_status_filter = rtrim($sql_status_filter, ' OR ');
    }

    // Category filter
    $sql_cat_filter = '';
    if (!empty($filter['categories']) && $filter['categories'] != 'all') {
        $cats = explode(',', $filter['categories']);
        foreach ($cats as $c) {
            if ($c != '') {
                $ph = $bind('%' . $c . '%');
                $sql_cat_filter .= "(categories LIKE $ph) OR ";
            }
        }
        $sql_cat_filter = rtrim($sql_cat_filter, ' OR ');
    }

    // Label filter
    $sql_label_filter = '';
    if (!empty($filter['labels']) && $filter['labels'] != 'all') {
        $checked_labels_array = explode('-', $filter['labels']);
        foreach ($se_labels as $label_data) {
            $label = $label_data['label_id'];
            if (in_array($label, $checked_labels_array)) {
                $ph1 = $bind('%,' . $label . ',%');
                $ph2 = $bind('%,' . $label);
                $ph3 = $bind($label . ',%');
                $ph4 = $bind($label);
                $sql_label_filter .= "labels LIKE $ph1 OR labels LIKE $ph2 OR labels LIKE $ph3 OR labels = $ph4 OR ";
            }
        }
        $sql_label_filter = rtrim($sql_label_filter, ' OR ');
    }

    // Tag filter
    // se_tags_relations lives in the content DB, not the posts DB this query
    // runs on - resolve matching ids in PHP first
    $sql_tag_filter = '';
    if (!empty($filter['tag'])) {
        $tag_content_ids = se_get_content_ids_by_tag('product', $filter['tag']);
        if (empty($tag_content_ids)) {
            $sql_tag_filter = '1=0';
        } else {
            $ph_ids = array_map(fn($id) => $bind($id), $tag_content_ids);
            $sql_tag_filter = 'id IN (' . implode(',', $ph_ids) . ')';
        }
    }

    // Build complete filter for subquery
    $sql_filter = $sql_filter_start;

    if ($sql_lang_filter != "") {
        $sql_filter .= " AND ($sql_lang_filter) ";
    }
    if ($sql_product_filter != "") {
        $sql_filter .= " AND ($sql_product_filter) ";
    }
    if ($sql_product_range_filter != '') {
        $sql_filter .= " AND ($sql_product_range_filter) ";
    }
    if ($sql_status_filter != "") {
        $sql_filter .= " AND ($sql_status_filter) ";
    }
    if ($sql_cat_filter != "") {
        $sql_filter .= " AND ($sql_cat_filter) ";
    }
    if ($sql_tag_filter != "") {
        $sql_filter .= " AND ($sql_tag_filter) ";
    }
    if ($sql_label_filter != "") {
        $sql_filter .= " AND ($sql_label_filter) ";
    }
    if ($sql_text_filter != "") {
        $sql_filter .= " AND ($sql_text_filter) ";
    }

    // Frontend: only show released products
    // $time_string_now is only set by the products handler - callers like
    // the tag pages or the counter endpoint would otherwise compare against
    // '' (always true on SQLite, always false on MySQL)
    if (SE_SECTION == 'frontend') {
        $ph_now = $bind(!empty($time_string_now) ? $time_string_now : time());
        $sql_filter .= "AND releasedate <= $ph_now ";
    }

    // Time range filter
    if (!empty($time_string_start)) {
        $ph_start = $bind($time_string_start);
        $ph_end = $bind($time_string_end);
        $ph_now2 = $bind($time_string_now);
        $sql_filter .= "AND releasedate >= $ph_start AND releasedate <= $ph_end AND releasedate < $ph_now2 ";
    }

    return ['sql' => $sql_filter, 'map' => $map];
}

/**
 * Count matching products for every item of the sidebar filter groups
 *
 * Facet logic: the count for an item of group G is the number of products
 * that match all active filters of the other groups plus this item. The
 * selection of G itself is ignored - items within a group are combined
 * with OR, so the other items of G must not drop to 0 once one is selected.
 * Variants count towards their parent product, each product only once.
 *
 * Range groups (input_type 3) show no counters but still restrict the
 * counts of the other groups.
 *
 * @param array $product_filter Filter groups, see se_get_product_filter()
 * @param array $products_filter Filter configuration as passed to se_get_products()
 * @return array $product_filter with a 'count' value on every item of groups with input_type 1 and 2
 */
function se_get_product_filter_counts($product_filter, $products_filter)
{
    global $db_posts;

    $active_groups = $products_filter['custom_filter_groups'] ?? [];

    // Groups without an active selection of their own all share the same
    // WHERE clause, so each distinct clause is only queried once
    $rows_cache = [];

    foreach ($product_filter as $group_key => $filter_group) {
        if ($filter_group['input_type'] != 1 && $filter_group['input_type'] != 2) {
            continue;
        }

        $group_filter = $products_filter;
        $group_filter['custom_filter_groups'] = $active_groups;
        unset($group_filter['custom_filter_groups'][$filter_group['id']]);

        $cache_key = md5(serialize($group_filter['custom_filter_groups']));
        if (!isset($rows_cache[$cache_key])) {
            $where = se_build_products_where($group_filter);
            $sql = "SELECT
                        CASE WHEN type LIKE '%v%' THEN parent_id ELSE id END AS product_id,
                        filter
                    FROM se_products {$where['sql']}";
            $rows_cache[$cache_key] = $db_posts->query($sql, $where['map'])->fetchAll(PDO::FETCH_ASSOC);
        }

        // Collect product ids per filter item - filters are stored
        // in JSON, e.g. {"0":"5","1":"12"}, so we search for :"id"
        $product_ids_by_item = [];
        foreach ($rows_cache[$cache_key] as $row) {
            foreach ($filter_group['items'] as $item) {
                if (str_contains((string)$row['filter'], ':"' . (int)$item['id'] . '"')) {
                    $product_ids_by_item[$item['id']][$row['product_id']] = true;
                }
            }
        }

        foreach ($filter_group['items'] as $item_key => $item) {
            $product_filter[$group_key]['items'][$item_key]['count'] = count($product_ids_by_item[$item['id']] ?? []);
        }
    }

    return $product_filter;
}



/**
 * SwiftyEdit Shop Filter Helper Functions
 * Handles URL-based product filtering without sessions
 */

/**
 * Parse URL parameters and convert slugs to filter IDs
 *
 * @param array $product_filter Array from se_get_product_filter()
 * @param array $get_params $_GET parameters (default: $_GET)
 * @return array ['custom_filter' => [ids], 'custom_range_filter' => [ids], 'active_filters' => [...]]
 */
function se_parse_shop_url_filters($product_filter, $get_params = null)
{
    if ($get_params === null) {
        $get_params = $_GET;
    }

    $custom_filter_groups = [];
    $custom_range_filter = [];
    $active_filters = [];

    // Loop through all available filter groups
    foreach ($product_filter as $filter_group) {
        $filter_slug = $filter_group['slug'];
        $filter_type = $filter_group['input_type'];
        $filter_group_id = $filter_group['id'];

        // Check if this filter is present in URL
        if (!isset($get_params[$filter_slug]) || $get_params[$filter_slug] === '') {
            continue;
        }

        $url_value = $get_params[$filter_slug];

        // Handle different filter types
        if ($filter_type == 3) {
            // Range filter: preis=100-750
            $range_parts = explode('-', $url_value);
            if (count($range_parts) === 2) {
                $min_value = trim($range_parts[0]);
                $max_value = trim($range_parts[1]);

                // Collect all item IDs between min and max
                $range_ids = se_get_range_filter_ids($filter_group['items'], $min_value, $max_value);
                $custom_range_filter = array_merge($custom_range_filter, $range_ids);

                // Store for active filter display
                $active_filters[$filter_slug] = [
                    'type' => 'range',
                    'title' => $filter_group['title'],
                    'display' => $min_value . ' - ' . $max_value,
                    'min' => $min_value,
                    'max' => $max_value
                ];
            }
        } else if ($filter_type == 2) {
            // Checkbox: color=red,blue,green
            $values = explode(',', $url_value);
            $selected_items = [];
            $group_item_ids = [];

            foreach ($values as $slug_value) {
                $slug_value = trim($slug_value);
                if ($slug_value === '') continue;

                // Find item by slug
                foreach ($filter_group['items'] as $item) {
                    if ($item['slug'] === $slug_value) {
                        $group_item_ids[] = (int)$item['id'];
                        $selected_items[] = [
                            'id' => $item['id'],
                            'slug' => $item['slug'],
                            'title' => $item['title']
                        ];
                        break;
                    }
                }
            }

            if (!empty($selected_items)) {
                $custom_filter_groups[$filter_group_id] = $group_item_ids;
                $active_filters[$filter_slug] = [
                    'type' => 'checkbox',
                    'title' => $filter_group['title'],
                    'items' => $selected_items
                ];
            }
        } else if ($filter_type == 1) {
            // Radio: color=red
            $slug_value = trim($url_value);

            // Find item by slug
            foreach ($filter_group['items'] as $item) {
                if ($item['slug'] === $slug_value) {
                    $custom_filter_groups[$filter_group_id] = [(int)$item['id']];

                    $active_filters[$filter_slug] = [
                        'type' => 'radio',
                        'title' => $filter_group['title'],
                        'item' => [
                            'id' => $item['id'],
                            'slug' => $item['slug'],
                            'title' => $item['title']
                        ]
                    ];
                    break;
                }
            }
        }
    }

    return [
        'custom_filter_groups' => $custom_filter_groups,
        'custom_range_filter' => array_unique($custom_range_filter),
        'active_filters' => $active_filters
    ];
}

/**
 * Get all range filter IDs between min and max values
 *
 * @param array $items Range filter items
 * @param string|int $min_value Minimum value
 * @param string|int $max_value Maximum value
 * @return array Item IDs
 */
function se_get_range_filter_ids($items, $min_value, $max_value)
{
    $min = (float)$min_value;
    $max = (float)$max_value;
    $range_ids = [];

    foreach ($items as $item) {
        $item_value = (float)$item['title'];

        // Include all values between min and max (inclusive)
        if ($item_value >= $min && $item_value <= $max) {
            $range_ids[] = (int)$item['id'];
        }
    }

    return $range_ids;
}

/**
 * Set checked status in product_filter array based on active filters
 *
 * @param array $product_filter Array from se_get_product_filter()
 * @param array $active_filters Active filters from se_parse_shop_url_filters()
 * @return array Modified product_filter with checked status
 */
function se_set_filter_checked_status($product_filter, $active_filters)
{
    foreach ($product_filter as $group_key => $filter_group) {
        $filter_slug = $filter_group['slug'];

        // Check if this filter group is active
        if (!isset($active_filters[$filter_slug])) {
            continue;
        }

        $active_data = $active_filters[$filter_slug];

        // Set checked status for items
        foreach ($product_filter[$group_key]['items'] as $item_key => $item) {
            $is_checked = false;

            if ($active_data['type'] === 'checkbox') {
                // Check if item slug is in active items
                foreach ($active_data['items'] as $active_item) {
                    if ($active_item['slug'] === $item['slug']) {
                        $is_checked = true;
                        break;
                    }
                }
            } else if ($active_data['type'] === 'radio') {
                // Check if this is the active radio item
                if ($active_data['item']['slug'] === $item['slug']) {
                    $is_checked = true;
                }
            } else if ($active_data['type'] === 'range') {
                // For range, check if item value is within range
                $item_value = (float)$item['title'];
                if ($item_value >= (float)$active_data['min'] &&
                    $item_value <= (float)$active_data['max']) {
                    $is_checked = true;
                }
            }

            $product_filter[$group_key]['items'][$item_key]['checked'] = $is_checked ? 'checked' : '';
        }
    }

    return $product_filter;
}

/**
 * Build filter URL with toggle logic
 */
function se_build_filter_url($filter_slug, $item_slug, $filter_type, $current_get = null) {
    if ($current_get === null) {
        $current_get = $_GET;
    }

    // Remove 'query' parameter (from .htaccess rewrite)
    $params = $current_get;
    unset($params['query']);
    unset($params['page']);

    if ($filter_type == 1) {
        // Radio: Replace value
        $params[$filter_slug] = $item_slug;

    } else if ($filter_type == 2) {
        // Checkbox: Toggle value
        $current_values = [];

        if (isset($params[$filter_slug]) && $params[$filter_slug] !== '') {
            $current_values = explode(',', $params[$filter_slug]);
        }

        $key = array_search($item_slug, $current_values);

        if ($key !== false) {
            unset($current_values[$key]);
        } else {
            $current_values[] = $item_slug;
        }

        $current_values = array_filter($current_values);

        if (empty($current_values)) {
            unset($params[$filter_slug]);
        } else {
            $params[$filter_slug] = implode(',', $current_values);
        }
    }

    $query_string = http_build_query($params);
    return $query_string ? '?' . $query_string : '';
}


/**
 * Remove a specific filter from URL
 */
function se_remove_filter_from_url($filter_slug, $item_slug = null, $current_get = null) {
    if ($current_get === null) {
        $current_get = $_GET;
    }

    // Remove 'query' parameter
    $params = $current_get;
    unset($params['query']);
    unset($params['page']);

    if ($item_slug === null) {
        unset($params[$filter_slug]);
    } else {
        if (isset($params[$filter_slug])) {
            $current_values = explode(',', $params[$filter_slug]);
            $key = array_search($item_slug, $current_values);

            if ($key !== false) {
                unset($current_values[$key]);
            }

            $current_values = array_filter($current_values);

            if (empty($current_values)) {
                unset($params[$filter_slug]);
            } else {
                $params[$filter_slug] = implode(',', $current_values);
            }
        }
    }

    $query_string = http_build_query($params);
    return $query_string ? '?' . $query_string : '';
}


/**
 * Build shop pagination URL with all current filters
 */
function se_set_shop_pagination_query($page_number, $current_get = null) {
    if ($current_get === null) {
        $current_get = $_GET;
    }

    // Remove 'query' parameter
    $params = $current_get;
    unset($params['query']);

    if ($page_number > 1) {
        $params['page'] = $page_number;
    } else {
        unset($params['page']);
    }

    $query_string = http_build_query($params);
    return $query_string ? '?' . $query_string : '';
}

/**
 * Build category URL with current filters preserved
 */
function se_build_category_url($category_slug, $base_slug, $current_get = null) {
    if ($current_get === null) {
        $current_get = $_GET;
    }

    // Remove 'query' parameter
    $params = $current_get;
    unset($params['query']);
    unset($params['page']);

    $url = '/' . $base_slug . '/' . $category_slug . '/';
    $url = str_replace('//', '/', $url);
    $query_string = http_build_query($params);

    if ($query_string) {
        $url .= '?' . $query_string;
    }

    return $url;
}

/**
 * Generate active filter tags for display
 *
 * @param array $active_filters Active filters from se_parse_shop_url_filters()
 * @param string $base_url Base URL (e.g., '/shop/' or '/shop/category/')
 * @return array Filter tags with remove URLs
 */
function se_get_active_filter_tags($active_filters, $base_url = '')
{
    $tags = [];

    foreach ($active_filters as $filter_slug => $filter_data) {
        if ($filter_data['type'] === 'checkbox') {
            // Create one tag per checkbox item
            foreach ($filter_data['items'] as $item) {
                $remove_url = se_remove_filter_from_url($filter_slug, $item['slug']);
                $tags[] = [
                    'filter_slug' => $filter_slug,
                    'filter_title' => $filter_data['title'],
                    'display' => $item['title'],
                    'remove_url' => $base_url . $remove_url
                ];
            }
        } else if ($filter_data['type'] === 'radio') {
            // Create one tag for radio
            $remove_url = se_remove_filter_from_url($filter_slug);
            $tags[] = [
                'filter_slug' => $filter_slug,
                'filter_title' => $filter_data['title'],
                'display' => $filter_data['item']['title'],
                'remove_url' => $base_url . $remove_url
            ];
        } else if ($filter_data['type'] === 'range') {
            // Create one tag for range
            $remove_url = se_remove_filter_from_url($filter_slug);
            $tags[] = [
                'filter_slug' => $filter_slug,
                'filter_title' => $filter_data['title'],
                'display' => $filter_data['display'],
                'remove_url' => $base_url . $remove_url
            ];
        }
    }

    return $tags;
}


/**
 * Build sort URL with current filters preserved
 *
 * @param string $sort_value Sort value (name|ts|pasc|pdesc)
 * @param array $current_get Current $_GET parameters
 * @return string URL with query parameters
 */
function se_build_sort_url($sort_value, $current_get = null) {
    if ($current_get === null) {
        $current_get = $_GET;
    }

    $params = $current_get;
    unset($params['query']);
    unset($params['page']); // Reset page on sort change

    if (!empty($sort_value)) {
        $params['sort'] = $sort_value;
    } else {
        unset($params['sort']);
    }

    $query_string = http_build_query($params);
    return $query_string ? '?' . $query_string : '';
}



/**
 * a row of se_products in the stored format from before raw data storage:
 * themes, handlers and plugins got the text fields html-encoded
 * (htmlspecialchars, the editor HTML too), meta title, meta description and
 * the variant color with htmlentities. Rows of an unconverted table are
 * returned unchanged. Transitional, remove in V3.
 *
 * @param array $product
 * @return array
 */
function se_product_legacy_row(array $product): array {
    $encoding = array_fill_keys([
        'lastedit_from', 'linked_ids', 'link_name', 'link_classes', 'title', 'teaser', 'text',
        'text_label', 'text_additional1', 'text_additional1_label', 'text_additional2',
        'text_additional2_label', 'text_additional3', 'text_additional3_label',
        'text_additional4', 'text_additional4_label', 'text_additional5',
        'text_additional5_label', 'text_scope_of_delivery', 'tags', 'author', 'rss_url',
        'product_canonical_url', 'labels', 'attachments', 'template_values', 'notes',
        'product_number', 'product_manufacturer', 'product_supplier', 'product_ean',
        'product_mpn', 'product_guarantee_label', 'product_url', 'product_price_group',
        'product_features_label', 'product_options_comment_label', 'product_variant_title',
        'product_variant_description', 'product_price_label', 'product_textlib_price',
        'product_textlib_content', 'product_currency', 'product_unit', 'product_unit_content',
        'product_amount', 'product_related_label', 'product_accessories_label',
        'product_addons_label', 'product_requires_label', 'file_attachment',
        'file_attachment_external', 'file_attachment_as'
    ], 'chars');
    $encoding['meta_title'] = 'entities';
    $encoding['meta_description'] = 'entities';
    $encoding['product_variant_color'] = 'entities';
    return se_db_legacy_row('se_products', $product, $encoding);
}

function se_getProductCachePath($id, $lang) {
    $baseDir = SE_CONTENT . '/cache/products';
    $range   = floor($id / 1000) * 1000; // 1542 → 1000

    $dir = $baseDir . '/' . str_pad((string) $range, 3, '0', STR_PAD_LEFT);

    if (!is_dir($dir)) {
        mkdir($dir, SE_DIR_PERMISSIONS, true);
    }

    return $dir . '/' . $id . '-' . $lang . '.json';
}

/**
 * @param $id
 * @return mixed
 */

function se_get_product_data($id, $lang = null) {

    global $db_posts,$se_settings,$languagePack;

    $lang = $lang ?: $languagePack;
    $canSeeAllStatuses = se_frontend_visitor_can_see_drafts();

    // try cache first
    if($se_settings['products_cache'] == 1) {

        $cacheFile = se_getProductCachePath($id, $lang);
        if (file_exists($cacheFile)) {
            $data = json_decode(file_get_contents($cacheFile), true);
            if ($data) {
                if (!$canSeeAllStatuses && !se_product_is_publicly_visible($data)) {
                    return null;
                }
                $data['data_source'] = 'cache';
                return se_product_legacy_row($data);
            }
        }

    }

    // get data from database
    $data = $db_posts->get("se_products","*", [
        "id" => $id
    ]);

    if ($data) {
        if (!$canSeeAllStatuses && !se_product_is_publicly_visible($data)) {
            return null;
        }
        $data['data_source'] = 'database';
        return se_product_legacy_row($data);
    }

    return null; // Product doesn't exists
}

/**
 * Whether the current request context is allowed to see draft products
 * (ACP / backend code, and admins previewing the frontend).
 *
 * @return bool
 */
function se_frontend_visitor_can_see_drafts(): bool
{
    return SE_SECTION != 'frontend'
        || (isset($_SESSION['user_class']) && $_SESSION['user_class'] == 'administrator');
}

/**
 * Whether a product row is visible to a non-admin frontend visitor:
 * draft products ("status" == 2) are never visible, and unreleased
 * products (future "releasedate") are hidden until release. Ghost
 * products ("status" == 3) stay visible via direct link on purpose -
 * they're only omitted from listings/search.
 *
 * @param array $data
 * @return bool
 */
function se_product_is_publicly_visible(array $data): bool
{
    if (($data['status'] ?? null) == '2') {
        return false;
    }

    $releasedate = $data['releasedate'] ?? null;
    if ($releasedate !== null && $releasedate !== '' && (int)$releasedate > time()) {
        return false;
    }

    return true;
}

/**
 * @param $slug
 * @param $lang
 * @param $variantId
 * @return mixed|null
 */
function se_get_product_data_by_slug($slug, $lang = null, $variantId = null): mixed
{
    global $languagePack, $db_posts, $se_settings;

    $lang = $lang ?: $languagePack;
    $canSeeAllStatuses = se_frontend_visitor_can_see_drafts();

    // normalize slug, add slash if needed
    $slug = rtrim($slug, "/") . "/";

    if($se_settings['products_cache'] == 1) {

        $mapFile = SE_CONTENT . '/cache/products/slug-map-' . $lang . '.json';
        if (file_exists($mapFile)) {
            $map = json_decode(file_get_contents($mapFile), true);
            if ($map && isset($map[$slug])) {
                $productIds = (array)$map[$slug];

                // if $variantId exists in map
                if ($variantId !== null && in_array($variantId, $productIds)) {
                    $productId = $variantId;
                } else {
                    // Fallback: first ID
                    $productId = $productIds[0];
                }

                // 2. check product cache
                $cacheFile = se_getProductCachePath($productId, $lang);
                if (file_exists($cacheFile)) {
                    $data = json_decode(file_get_contents($cacheFile), true);
                    if ($data) {
                        if (!$canSeeAllStatuses && !se_product_is_publicly_visible($data)) {
                            return null;
                        }
                        $data['data_source'] = 'cache';
                        return se_product_legacy_row($data);
                    }
                }
            }
        }

    }

    // get product from database
    $where = [
        "AND" => [
            "slug" => $slug,
            "product_lang" => $lang
        ]
    ];
    if ($variantId !== null) {
        $where["AND"]["id"] = $variantId;
    }

    $data = $db_posts->get("se_products", "*", $where);

    if ($data) {
        if (!$canSeeAllStatuses && !se_product_is_publicly_visible($data)) {
            return null;
        }
        $data['data_source'] = 'database';
        return se_product_legacy_row($data);
    }

    return null; // Product doesn't exists
}

/**
 * Whether a product row exists for this slug, regardless of its status/
 * releasedate visibility. Returns only a boolean, never product data - used
 * by products.php to tell "this slug was never a product" (fall through to
 * the category listing) apart from "a product exists here but is hidden
 * from this visitor" (show a 404 instead of a misleading empty listing).
 *
 * @param string $slug
 * @param string|null $lang
 * @return bool
 */
function se_product_slug_exists($slug, $lang = null): bool
{
    global $languagePack, $db_posts;

    $lang = $lang ?: $languagePack;
    $slug = rtrim($slug, "/") . "/";

    $id = $db_posts->get("se_products", "id", [
        "AND" => [
            "slug" => $slug,
            "product_lang" => $lang
        ]
    ]);

    return is_numeric($id);
}


/**
 * @param $id integer id of the main product
 * @return array
 */

function se_get_product_variants($id) {
    global $db_posts;

    $get_columns = ["id","type","title","teaser","images","slug","main_catalog_slug","product_variant_title","product_variant_description","status","releasedate"];

    $main_product = $db_posts->select("se_products", $get_columns, [
        "id" => $id
    ]);

    $variants = $db_posts->select("se_products", $get_columns, [
        "parent_id" => $id,
        "ORDER" => ["priority" => "DESC","id" => "DESC"]
    ]);

    $products = array_merge($main_product, $variants);

    if (!se_frontend_visitor_can_see_drafts()) {
        $products = array_values(array_filter($products, 'se_product_is_publicly_visible'));
    }

    // internal columns, not meant for template output
    foreach ($products as &$product) {
        unset($product['status'], $product['releasedate']);
        $product = se_product_legacy_row($product);
    }
    unset($product);

    return $products;
}

/**
 * get the price range of a product family: the main product and all its
 * visible variants, each with its base price and its volume discounts.
 * A product with a price group takes base price and volume discounts from
 * the group only (its own price fields are ignored then, they may be stale).
 *
 * The range is the single source for the "from" label: whenever min is
 * lower than max, the customer can end up paying different prices, so the
 * shop shows "from <min>".
 *
 * amount/unit belong to the product (variant) that holds the lowest price,
 * so the theme can show a matching base price ("from 5,00 € / 250 g").
 *
 * @param int $id id of the main product (a variant id only covers that variant)
 * @return array{min: float, max: float, amount: string, unit: string}|null net prices, null without prices
 */
function se_get_product_price_range(int $id): ?array {
    global $db_posts;

    $variants = se_get_product_variants($id);
    if (count($variants) < 1) {
        return null; // no product found
    }

    $range = null;

    foreach ($variants as $variant) {
        $product = $db_posts->get("se_products", ["product_price_net", "product_price_volume_discount", "product_price_group", "product_amount", "product_unit"], [
            "AND" => [
                "id" => $variant['id'],
                "status" => 1
            ]
        ]);

        if (!is_array($product)) {
            continue; // Product data invalid, skip to next
        }
        // amount and unit go to the themes in the stored format from before raw data storage
        $product = se_product_legacy_row($product);

        if (!empty($product['product_price_group']) && $product['product_price_group'] !== 'null') {
            // prices come from the price group only
            $price_group_data = se_get_price_group_data($product['product_price_group']);
            if (!is_array($price_group_data)) {
                continue;
            }
            $base_price = $price_group_data['price_net'] ?? '';
            $discounts_json = $price_group_data['price_volume_discount'] ?? '';
        } else {
            $base_price = $product['product_price_net'] ?? '';
            $discounts_json = $product['product_price_volume_discount'] ?? '';
        }

        $prices = [];
        $prices[] = floatval(str_replace(',', '.', (string) $base_price));

        if (!empty($discounts_json)) {
            $discounts = json_decode((string) $discounts_json, true);
            if (is_array($discounts)) {
                foreach ($discounts as $entry) {
                    if (is_array($entry) && isset($entry['price'])) {
                        $prices[] = floatval(str_replace(',', '.', (string) $entry['price']));
                    }
                }
            }
        }

        foreach ($prices as $price) {
            if ($price <= 0) {
                continue;
            }
            if ($range === null) {
                $range = ['min' => $price, 'max' => $price, 'amount' => (string) $product['product_amount'], 'unit' => (string) $product['product_unit']];
                continue;
            }
            if ($price < $range['min']) {
                $range['min'] = $price;
                $range['amount'] = (string) $product['product_amount'];
                $range['unit'] = (string) $product['product_unit'];
            }
            if ($price > $range['max']) {
                $range['max'] = $price;
            }
        }
    }

    return $range;
}

/**
 * get the lowest price for a product
 * check variants, volume discounts, and price groups
 *
 * @param integer $id
 * @return string|null lowest net price with decimal comma, null without prices
 */
function se_get_product_lowest_price(int $id) {
    $range = se_get_product_price_range($id);
    if ($range === null) {
        return null; // No prices found
    }
    return str_replace('.', ',', (string) $range['min']);
}

/**
 * compute the display price tag for a product row - the "cheapest price
 * wins" logic used by the shop listing (app/handlers/products-list.php),
 * the search and the wishlist: resolve tax/net price from a price group if the product
 * has one, then take the lowest price of the product family (variants and
 * volume discounts) via se_get_product_price_range() and add a "from" label
 * whenever the family has more than one price. Formats gross/net/both per
 * posts_price_mode, same as the shop listing.
 *
 * product_amount/product_unit are those of the product that holds the
 * lowest price, so the base price shown next to the tag matches it. Callers
 * that array_merge() the result into a product row overwrite the row's own
 * amount/unit on purpose.
 *
 * Not for the product detail page's quantity-based recalculation (see
 * app/xhr/products.php calc=price) - that already has one specific
 * variant selected, so a "lowest price across variants" override would be
 * wrong there.
 *
 * @param array $product a product row (from se_search_products(),
 *                        se_get_product_data(), or similar - needs at least
 *                        id, product_tax, product_price_net,
 *                        product_price_group)
 * @return array{price_tag: string, price_tag_label_from: string, price_tag_net: string, price_tag_gross: string, price_tag_tax: mixed, product_amount: string, product_unit: string}
 *         price_tag_net/_gross/_tax are the formatted prices and the tax rate
 *         behind price_tag (the shop listing passes them on to the theme)
 */
function se_get_product_price_tag(array $product): array {

    global $se_settings, $lang;

    if (!empty($product['product_price_group']) && $product['product_price_group'] !== 'null') {
        $price_data = se_get_price_group_data($product['product_price_group']);
        $product_tax = $price_data['tax'];
        $product_price_net = $price_data['price_net'];
    } else {
        $product_tax = $product['product_tax'] ?? '';
        $product_price_net = $product['product_price_net'] ?? 0;
    }

    if ($product_tax == '1') {
        $tax = $se_settings['posts_products_default_tax'];
    } else if ($product_tax == '2') {
        $tax = $se_settings['posts_products_tax_alt1'];
    } else {
        $tax = $se_settings['posts_products_tax_alt2'];
    }

    $price_tag_label_from = '';
    $product_amount = (string) ($product['product_amount'] ?? '');
    $product_unit = (string) ($product['product_unit'] ?? '');

    // show the lowest price of the family; "from" as soon as prices differ
    // (variants or volume discounts) - see se_get_product_price_range()
    $range = se_get_product_price_range((int) ($product['id'] ?? 0));
    if ($range !== null) {
        if ($range['min'] < $range['max']) {
            $price_tag_label_from = $lang['price_tag_label_from'];
        }
        $product_price_net = str_replace('.', ',', (string) $range['min']);
        $product_amount = $range['amount'];
        $product_unit = $range['unit'];
    }

    $post_prices = se_posts_calc_price($product_price_net, $tax);

    if ($se_settings['posts_price_mode'] == 1) {
        $price_tag = $post_prices['gross'];
    } else if ($se_settings['posts_price_mode'] == 2) {
        $price_tag = $post_prices['net'] . '/' . $post_prices['gross'];
    } else {
        $price_tag = $post_prices['net'];
    }

    return [
        'price_tag' => $price_tag,
        'price_tag_label_from' => $price_tag_label_from,
        'price_tag_net' => $post_prices['net'],
        'price_tag_gross' => $post_prices['gross'],
        'price_tag_tax' => $tax,
        'product_amount' => $product_amount,
        'product_unit' => $product_unit
    ];
}

/**
 * the "family" of a product: a variant belongs to its main product, the main
 * product to itself. Used to treat every variant of a required product as a
 * match (see se_get_product_requirements()).
 *
 * @param array $product a product row (needs id, type, parent_id)
 * @return int
 */
function se_get_product_family_id(array $product): int {
    if (($product['type'] ?? '') === 'v' && (int) ($product['parent_id'] ?? 0) > 0) {
        return (int) $product['parent_id'];
    }
    return (int) ($product['id'] ?? 0);
}

/**
 * ids of the required products (product_requires) that are booked as an
 * add-on of the given product instead of as an own cart line: add-on-only
 * products (they can't be ordered on their own) and products that are also
 * assigned as add-ons of this product. On the product page they are shown in
 * the add-on list, in the cart they are attached to the line that needs them.
 *
 * @param array $product a product row (needs product_requires, product_addons)
 * @return int[]
 */
function se_get_required_addon_ids(array $product): array {

    $required_ids = json_decode((string) ($product['product_requires'] ?? ''), true);
    if (!is_array($required_ids)) {
        return [];
    }

    $addon_ids = json_decode((string) ($product['product_addons'] ?? ''), true);
    $addon_ids = is_array($addon_ids) ? array_map('intval', array_values($addon_ids)) : [];

    $ids = [];
    foreach ($required_ids as $id) {
        $id = (int) $id;
        if ($id < 1 || in_array($id, $ids, true)) {
            continue;
        }
        if (in_array($id, $addon_ids, true)) {
            $ids[] = $id;
            continue;
        }
        $required = se_get_product_data($id);
        if (!empty($required) && ($required['product_addon_only'] ?? '2') == 1) {
            $ids[] = $id;
        }
    }

    return $ids;
}

/**
 * products the given product needs to be operated or used (product_requires,
 * "Required products" in the cross-selling tab of the product editor),
 * prepared for the product page and the cart hint.
 *
 * Only products the visitor may see are returned (se_get_product_data()).
 * Requirements are matched by family: a required main product is also
 * covered by any of its variants and vice versa, so a customer who picked
 * the 4 Ah battery isn't asked for the 2 Ah one.
 *
 * can_add tells the theme whether the product can be put into the cart with
 * a single button (no options, no variant choice, in stock, cart enabled for
 * this visitor) - otherwise it should only link to the product.
 * as_addon marks products that are booked as an add-on of the given product
 * (see se_get_required_addon_ids()) - the product page lists them in the
 * add-on list, the cart attaches them to the line that needs them.
 *
 * @param array $product a product row (needs product_requires, product_addons, id, type, parent_id)
 * @param int[] $skip_families family ids to leave out - the cart passes the
 *                             families that are already in the cart
 * @return list<array{id: int, title: string, teaser: string, image: string, product_href: string, product_number: string, product_currency: string, product_unit: string, product_amount: string, price_tag: string, price_tag_label_from: string, can_add: bool, as_addon: bool}>
 */
function se_get_product_requirements(array $product, array $skip_families = []): array {

    global $se_settings, $swifty_slug;

    $ids = json_decode((string) ($product['product_requires'] ?? ''), true);
    if (!is_array($ids)) {
        return [];
    }

    // cart buttons are only shown if the shop has a cart for this visitor
    $cart_enabled = ($se_settings['posts_products_cart'] == 2 || $se_settings['posts_products_cart'] == 3);
    if ($se_settings['posts_products_cart'] == 2 && ($_SESSION['user_nick'] ?? '') == '') {
        $cart_enabled = false;
    }

    $own_family = se_get_product_family_id($product);
    $required_addon_ids = se_get_required_addon_ids($product);
    $items = [];
    $seen = [];

    foreach ($ids as $id) {
        $id = (int) $id;
        if ($id < 1 || isset($seen[$id])) {
            continue;
        }
        $seen[$id] = true;

        $required = se_get_product_data($id);
        if (empty($required)) {
            continue;
        }

        $family = se_get_product_family_id($required);
        if ($family === $own_family || in_array($family, $skip_families, true)) {
            continue;
        }

        $images = explode("<->", (string) $required['images']);
        $image = '';
        if (($images[1] ?? '') != '') {
            $image = str_replace('../images/', '/images/', $images[1]);
        }

        if (!empty($required['main_catalog_slug']) && $required['main_catalog_slug'] !== 'default') {
            $href = SE_INCLUDE_PATH . "/" . $required['main_catalog_slug'] . $required['slug'];
        } else {
            $href = SE_INCLUDE_PATH . "/" . $swifty_slug . $required['slug'];
        }

        // one-click add only works without any choice left to the customer
        $can_add = $cart_enabled;
        if (($required['product_cart_mode'] ?? '') == 2) {
            $can_add = false;
        }
        $as_addon = in_array($id, $required_addon_ids, true);
        if (!$as_addon && ($required['product_addon_only'] ?? '2') == 1) {
            $can_add = false;
        }
        // add-ons are booked without a stock check on the product page as well
        if (!$as_addon && ($required['product_stock_mode'] ?? '') == 2 && (int) ($required['product_nbr_stock'] ?? 0) < 1) {
            $can_add = false;
        }
        $options = json_decode((string) ($required['product_options'] ?? ''), true);
        if (is_array($options) && !empty($options)) {
            $can_add = false;
        }
        if ($can_add && ($required['type'] ?? '') !== 'v' && count(se_get_product_variants($id)) > 1) {
            // a main product with variants - the customer has to pick one
            $can_add = false;
        }

        $price = se_get_product_price_tag($required);

        $items[] = [
            'id' => $id,
            'title' => $required['title'],
            'teaser' => se_return_words_str(html_entity_decode((string) $required['teaser']), 10),
            'image' => $image,
            'product_href' => $href,
            'product_number' => (string) $required['product_number'],
            'product_currency' => (string) $required['product_currency'],
            'product_unit' => $price['product_unit'],
            'product_amount' => $price['product_amount'],
            'price_tag' => $price['price_tag'],
            'price_tag_label_from' => $price['price_tag_label_from'],
            'can_add' => $can_add,
            'as_addon' => $as_addon
        ];
    }

    return $items;
}


/**
 * increase the downloads counter
 */

function se_increase_downloads_hits($product_id) {

    global $db_posts;

    // User-Agent
    if (se_is_bot()) {
        return;
    }

    // atomic increment, NULL-safe (see se_increase_product_hits below)
    $db_posts->update("se_products", [
        "file_attachment_hits" => \Medoo\Medoo::raw("COALESCE(<file_attachment_hits>, 0) + 1")
    ],[
        "id" => $product_id
    ]);

}

/**
 * increase the hits counter
 */

function se_increase_product_hits($product_id) {

    global $db_posts,$se_bot_list;

    if(!is_numeric($product_id)) {
        return;
    }

    // User-Agent
    if (se_is_bot()) {
        return;
    }

    // atomic increment - a separate get()+update() would race under concurrent
    // requests and silently lose hits. COALESCE guards against a NULL start
    // value (no NOT NULL default on this column).
    $db_posts->update("se_products", [
        "hits" => \Medoo\Medoo::raw("COALESCE(<hits>, 0) + 1")
    ],[
        "id" => $product_id
    ]);

}


/**
 * build the stored option string (<span>..</span> per option) from posted option values.
 * only values that belong to an option assigned to the product are kept - themes post
 * "{title}: {value}" (or just "{value}") - and every kept value is escaped for HTML output.
 *
 * @param string|null $product_options_json product_options of the product (JSON list of snippet ids)
 * @param mixed $posted_options posted option values
 * @return string
 */

function se_build_cart_option_string($product_options_json, $posted_options): string {

    if(!is_array($posted_options)) {
        return '';
    }

    $assigned_options = json_decode($product_options_json ?? '', true);
    if(!is_array($assigned_options) || count($assigned_options) < 1) {
        return '';
    }

    /* collect the values the product actually offers */
    $allowed_values = [];
    foreach(se_get_posts_options(array_values($assigned_options)) as $option) {
        $values = json_decode($option['snippet_content'] ?? '', true);
        if(!is_array($values)) {
            continue;
        }
        foreach($values as $value) {
            $value = (string) $value;
            $title = (string) $option['snippet_title'];
            // compare decoded, because the browser posts the decoded attribute text
            $allowed_values[] = html_entity_decode($title.': '.$value, ENT_QUOTES, 'UTF-8');
            $allowed_values[] = html_entity_decode($value, ENT_QUOTES, 'UTF-8');
        }
    }

    $option_string = '';
    foreach($posted_options as $option) {
        if(!is_string($option) || !in_array($option, $allowed_values, true)) {
            continue;
        }
        $option_string .= '<span>'.htmlspecialchars($option, ENT_QUOTES, 'UTF-8').'</span>';
    }

    return $option_string;
}


/**
 * add a product to cart
 *
 */

function se_add_to_cart() {
	
	global $db_content;
	global $se_settings;

	$cart_product_id = (int) $_POST['add_to_cart'];
    $cart_product_amount = max(1, (int) ($_POST['amount'] ?? 0));
    $cart_time = time();
	
	/* check if user or visitor */
	if(is_numeric($_SESSION['user_id'])) {
		$cart_user_id = $_SESSION['user_id'];
		$cart_user_hash = '';
	} else {
		$cart_user_id = '';
		$cart_user_hash = $_SESSION['token'];
	}

    $cart_product_options_comment = clean_visitors_input($_POST['customer_options_comment']);

	
	$cart_status = 'progress';
	
	/* we store tax and price_net from item */
	$this_item = se_get_product_data($cart_product_id);

	if(empty($this_item)) {
		return 0;
	}

	/* addon-only products can only be booked as an addon, not added on their own */
	if(($this_item['product_addon_only'] ?? '2') == 1) {
		return 0;
	}

    /* validated and escaped options */
    $option_string = se_build_cart_option_string($this_item['product_options'] ?? '', $_POST['product_options'] ?? null);

	$cart_product_price_net = $this_item['product_price_net'];
	$cart_product_title = $this_item['title'];
	$cart_product_number = $this_item['product_number'];
    $cart_product_uuid = $this_item['uuid'];

    $cart_product_slug = '#';
    if(isset($_POST['product_href'])) {
        $cart_product_slug = htmlspecialchars($_POST['product_href'], ENT_QUOTES, 'UTF-8');
    }

	
	if($this_item['product_tax'] == '1') {
		$cart_product_tax = $se_settings['posts_products_default_tax'];
	} else if($this_item['product_tax'] == '2') {
		$cart_product_tax = $se_settings['posts_products_tax_alt1'];
	} else {
		$cart_product_tax = $se_settings['posts_products_tax_alt2'];
	}
	
	$db_content->insert("se_carts", se_cart_values_raw([
		"cart_time" =>  $cart_time,
		"cart_user_hash" =>  $cart_user_hash,
		"cart_user_id" =>  $cart_user_id,
        "cart_parent_id" =>  0,
		"cart_product_id" =>  $cart_product_id,
        "cart_product_uuid" =>  $cart_product_uuid,
        "cart_product_slug" =>  $cart_product_slug,
		"cart_product_amount" =>  $cart_product_amount,
		"cart_product_price_net" =>  $cart_product_price_net,
		"cart_product_tax" =>  $cart_product_tax,
		"cart_product_title" =>  $cart_product_title,
        "cart_product_options" =>  $option_string,
        "cart_product_options_comment" =>  $cart_product_options_comment,
		"cart_product_number" =>  $cart_product_number,
		"cart_status" =>  $cart_status
	]));

	$insert_id = $db_content->id();

    /* booked addons: each becomes its own cart line linked to the parent.
       only addon ids that are actually assigned to the parent product are allowed,
       plus required products that are booked as an add-on (se_get_required_addon_ids()) */
    if(isset($_POST['product_addons']) && is_array($_POST['product_addons'])) {

        $allowed_addons = array_values((array) json_decode($this_item['product_addons'] ?? '', true));
        $allowed_addons = array_merge($allowed_addons, se_get_required_addon_ids($this_item));
        $booked_addons = array_unique(array_intersect($_POST['product_addons'], $allowed_addons));

        foreach($booked_addons as $addon_id) {

            $addon_item = se_get_product_data((int) $addon_id);
            if(empty($addon_item)) { continue; }

            // options chosen for this addon (e.g. size/color), same format as the main product's
            $addon_option_string = se_build_cart_option_string($addon_item['product_options'] ?? '', $_POST['addon_options'][$addon_id] ?? null);

            // free-text comment for this addon's own product_options_comment_label field
            $addon_option_comment = clean_visitors_input($_POST['addon_options_comment'][$addon_id] ?? '');

            se_insert_cart_addon_line((int) $insert_id, $addon_item, $cart_product_amount, $cart_product_slug, $addon_option_string, $addon_option_comment);
        }
    }

	return $insert_id;
}

/**
 * insert an add-on as its own cart line, linked to its parent line
 * (cart_parent_id) - its amount follows the parent and it is removed together
 * with it (see se_update_cart_item_amount(), se_remove_from_cart())
 *
 * @param int $parent_cart_id cart_id of the parent line
 * @param array $addon_item product row of the add-on
 * @param int $amount amount of the parent line
 * @param string $slug product url of the parent line
 * @param string $option_string validated options (se_build_cart_option_string())
 * @param string $option_comment cleaned free-text comment
 * @return void
 */
function se_insert_cart_addon_line(int $parent_cart_id, array $addon_item, int $amount, string $slug, string $option_string = '', string $option_comment = ''): void {

    global $db_content, $se_settings;

    if(is_numeric($_SESSION['user_id'])) {
        $cart_user_id = $_SESSION['user_id'];
        $cart_user_hash = '';
    } else {
        $cart_user_id = '';
        $cart_user_hash = $_SESSION['token'];
    }

    if($addon_item['product_tax'] == '1') {
        $addon_tax = $se_settings['posts_products_default_tax'];
    } else if($addon_item['product_tax'] == '2') {
        $addon_tax = $se_settings['posts_products_tax_alt1'];
    } else {
        $addon_tax = $se_settings['posts_products_tax_alt2'];
    }

    $db_content->insert("se_carts", se_cart_values_raw([
        "cart_time" =>  time(),
        "cart_user_hash" =>  $cart_user_hash,
        "cart_user_id" =>  $cart_user_id,
        "cart_parent_id" =>  $parent_cart_id,
        "cart_product_id" =>  (int) $addon_item['id'],
        "cart_product_uuid" =>  $addon_item['uuid'],
        "cart_product_slug" =>  $slug,
        "cart_product_amount" =>  $amount,
        "cart_product_price_net" =>  $addon_item['product_price_net'],
        "cart_product_tax" =>  $addon_tax,
        "cart_product_title" =>  $addon_item['title'],
        "cart_product_options" =>  $option_string,
        "cart_product_options_comment" =>  $option_comment,
        "cart_product_number" =>  $addon_item['product_number'],
        "cart_status" =>  'progress'
    ]));
}

/**
 * attach a required add-on (see se_get_required_addon_ids()) to a line that
 * is already in the visitor's cart - the one-click button of the cart hint
 *
 * Only for add-ons without options: those need a choice and are booked on
 * the product page instead.
 *
 * @param int $parent_cart_id cart_id of the line that needs the add-on
 * @param int $addon_id product id of the add-on
 * @return bool false if the line isn't in this visitor's cart or the add-on isn't a required add-on of it
 */
function se_add_required_addon_to_cart(int $parent_cart_id, int $addon_id): bool {

    // ownership: the parent line must be a top-level line of this visitor's cart
    $parent_line = null;
    foreach(se_return_my_cart() as $line) {
        if((int) $line['cart_id'] === $parent_cart_id && (int) $line['cart_parent_id'] === 0) {
            $parent_line = $line;
            break;
        }
    }
    if($parent_line === null) {
        return false;
    }

    $parent_item = se_get_product_data((int) $parent_line['cart_product_id']);
    if(empty($parent_item) || !in_array($addon_id, se_get_required_addon_ids($parent_item), true)) {
        return false;
    }

    $addon_item = se_get_product_data($addon_id);
    if(empty($addon_item)) {
        return false;
    }

    $options = json_decode((string) ($addon_item['product_options'] ?? ''), true);
    if(is_array($options) && !empty($options)) {
        return false;
    }

    se_insert_cart_addon_line($parent_cart_id, $addon_item, (int) $parent_line['cart_product_amount'], (string) $parent_line['cart_product_slug']);
    return true;
}


/**
 * @param $item
 * @param $amount
 * @return void
 */

function se_update_cart_item_amount($item,$amount){
    global $db_content;

    $item = (int) $item;
    $amount = (int) $amount;

    /* check if user or visitor */
    if(is_numeric($_SESSION['user_id'])) {
        $cart_user_id = $_SESSION['user_id'];

        $db_content->update("se_carts", [
            "cart_product_amount" => $amount
        ], [
            "AND" => [
                "OR" => [
                    "cart_id" => $item,
                    "cart_parent_id" => $item
                ],
                "cart_user_id" => $cart_user_id,
                "cart_status" => "progress"
            ]
        ]);

    } else {

        $cart_user_hash = $_SESSION['token'];
        $db_content->update("se_carts", [
            "cart_product_amount" => $amount
        ], [
            "AND" => [
                "OR" => [
                    "cart_id" => $item,
                    "cart_parent_id" => $item
                ],
                "cart_user_hash" => $cart_user_hash,
                "cart_status" => "progress"
            ]
        ]);

    }
}


function se_return_cart_amount() {
	
	global $db_content;

	/* check if user or visitor */
	if(isset($_SESSION['user_id']) AND is_numeric($_SESSION['user_id'])) {
		$cart_user_id = $_SESSION['user_id'];
		
		$items = $db_content->select("se_carts", ["cart_id"], [
            "AND" => [
                "OR" => [
                    "cart_user_id" => $cart_user_id,
                    "cart_user_hash" => $_SESSION['token'],
                ],
                "cart_status" => "progress"
            ]
		]);
		
	} else {
		$cart_user_hash = $_SESSION['token'];
		$items = $db_content->select("se_carts", ["cart_id"], [
			"AND" => [
				"cart_user_hash" => $_SESSION['token'],
				"cart_status" => "progress"
			]
		]);
	}
	
	$cnt_items = count($items);
	
	return $cnt_items;
	
}


function se_return_my_cart() {
	
	global $db_content;
	
	/* check if user or visitor */
	if(is_numeric($_SESSION['user_id'])) {
		$cart_user_id = $_SESSION['user_id'];

        // check if we have products with hash
        $items_from_hash = $db_content->select("se_carts", "*", [
            "AND" => [
                "cart_user_hash" => $_SESSION['token'],
                "cart_status" => "progress"
            ]
        ]);

        foreach($items_from_hash as $item) {
            $db_content->update("se_carts", [
                "cart_user_id" => $cart_user_id
            ],[
                "AND" => [
                    "cart_user_hash" => $_SESSION['token'],
                    "cart_status" => "progress"
                ]
            ]);
        }
		
		$items = $db_content->select("se_carts", "*", [
			"AND" => [
                "OR" => [
                    "cart_user_id" => $cart_user_id,
                    "cart_user_hash" => $_SESSION['token'],
                ],
				"cart_status" => "progress"
			]
		]);
		
	} else {

		$items = $db_content->select("se_carts", "*", [
			"AND" => [
				"cart_user_hash" => $_SESSION['token'],
				"cart_status" => "progress"
			]
		]);
	}

	// checkout and mini cart expect the encoded texts (se_cart_legacy_row())
	return array_map('se_cart_legacy_row', is_array($items) ? $items : []);
}

/**
 * remove items by id (int)
 */

function se_remove_from_cart($id) {
	
	global $db_content;
	
	$id = (int) $id;
	
	/* check if user or visitor.
	   removing a product also removes its booked addons (cart_parent_id = $id) */
	if(is_numeric($_SESSION['user_id'])) {
		$cart_user_id = $_SESSION['user_id'];
		$data = $db_content->delete("se_carts", [
			"AND" => [
				"cart_user_id" => $cart_user_id,
				"cart_status" => "progress",
				"OR" => [
					"cart_id" => $id,
					"cart_parent_id" => $id
				]
			]
		]);

	} else {
		$cart_user_hash = $_SESSION['token'];
		$data = $db_content->delete("se_carts", [
			"AND" => [
				"cart_user_hash" => $cart_user_hash,
				"cart_status" => "progress",
				"OR" => [
					"cart_id" => $id,
					"cart_parent_id" => $id
				]
			]
		]);

	}
}


/**
 * @param $user user id for clients or hash for guest
 * @return void
 */
function se_clear_cart($user) {

    global $db_content;

    if(is_numeric($user)) {
        $data = $db_content->delete("se_carts", [
            "AND" => [
                "cart_user_id" => $user,
                "cart_status" => "progress"
            ]
        ]);
    } else {
        $data = $db_content->delete("se_carts", [
            "AND" => [
                "cart_user_hash" => $user,
                "cart_status" => "progress"
            ]
        ]);
    }
}

/**
 * get payment methods
 */
 
function se_get_payment_methods(): array {
	
	global $se_settings,$languagePack;
	global $lang;
	$payment_methods = array();

    // get payment addons
    $active_payment_addons = json_decode($se_settings['payment_addons'],true);
    if(!is_array($active_payment_addons)) {
        $active_payment_addons = array();
    }

    if(count($active_payment_addons) > 0) {
        foreach ($active_payment_addons as $payment_addon) {

            if(se_is_retired_addon($payment_addon)) {
                continue;
            }

            $key = clean_filename($payment_addon);
            $addon_data = se_get_payment_method_data($payment_addon);

            if (!is_array($addon_data)) {
                error_log("se_get_payment_method_data returned non-array for: " . $payment_addon);
                continue;
            }

            $costs = se_reformat_payment_costs($addon_data['addon_additional_costs']);
            $snippet_data = se_get_snippet($addon_data['addon_snippet_cart'],$languagePack,'all');

            $payment_methods[$key] = [
                "addon" => $payment_addon,
                "key" => $key,
                "cost" => $costs,
                "title" => $snippet_data['snippet_title'] ?? '',
                "snippet" => $snippet_data['snippet_content'] ?? '',
                "checked" => ""
            ];

        }
    }
	return $payment_methods;
}

/**
 * find payment addons from /plugins/
 * payment addons has the suffix -pay
 * @return array basename of addons
 */
function se_get_payment_addons() {
    $addons = array();
    $get_addons = glob(SE_ROOT.'/plugins/*-pay');

    if(is_array($get_addons)) {
        foreach($get_addons as $addon) {
            $addons[] = basename($addon);
        }
    }

    return $addons;
}

/**
 * find delivery addons from /plugins/
 * delivery addons has the suffix -delivery
 * @return array basename of addons
 */
function se_get_delivery_addons() {
    $addons = array();
    $get_addons = glob(SE_ROOT.'/plugins/*-delivery');

    if(is_array($get_addons)) {
        foreach($get_addons as $addon) {
            $addons[] = basename($addon);
        }
    }

    return $addons;
}

function se_get_payment_method_data($addon) {

    $addon_payment_prefs = array();

    $addon_config = SE_ROOT.'/plugins/'.$addon.'/pm_config.php';
    if(is_file($addon_config)) {
        require $addon_config;
    }

    return $addon_payment_prefs;
}


/**
 * Returns the country list for delivery-area selects, split into
 * "available" (from se_delivery_areas) and "on request" (all others).
 *
 * @return array{delivery_countries_options: array, other_countries_options: array}
 */
function se_get_delivery_country_options() {
    global $db_content;

    $all_countries = se_get_countries_options();

    // get predefined delivery countries
    $get_delivery_countries = $db_content->select("se_delivery_areas", ["code", "name"], [
        "status" => 1
    ]);

    // create an array of predefined delivery countries, e.g. ['DE','AT']
    $predefined_delivery_countries = !empty($get_delivery_countries)
        ? array_column($get_delivery_countries, 'code')
        : [];

    $delivery_countries_options = array_intersect_key(
        $all_countries,
        array_flip($predefined_delivery_countries)
    );

    $other_countries_options = array_diff_key(
        $all_countries,
        $delivery_countries_options
    );

    return [
        'delivery_countries_options' => $delivery_countries_options,
        'other_countries_options' => $other_countries_options,
    ];
}


function se_reformat_payment_costs($amount) {

    $format = str_replace(',', '.', $amount);
    if($format == '') {
        $format = '0.00';
    }
    return $format;
}


/**
 * Apply a function to the text fields of the ordered products (the JSON in
 * se_orders.order_products): title, product number, options comment and its
 * label. The options stay as they are - html built by
 * se_build_cart_option_string() from the allowed values.
 *
 * Returns the JSON unchanged if nothing changed (or it isn't valid JSON).
 *
 * @param string $json
 * @param callable $convert string => string
 * @return string
 */
function se_order_products_map(string $json, callable $convert): string {

    $items = json_decode($json, true);
    if(!is_array($items)) {
        return $json;
    }

    $changed = $items;
    foreach($changed as $key => $item) {
        if(!is_array($item)) {
            continue;
        }
        foreach(['title', 'product_number', 'options_comment', 'options_comment_label'] as $field) {
            if(isset($item[$field]) && is_string($item[$field])) {
                $changed[$key][$field] = $convert($item[$field]);
            }
        }
    }

    if($changed === $items) {
        return $json;
    }

    // same flags as app/handlers/checkout-send-order.php
    $encoded = json_encode($changed, JSON_FORCE_OBJECT);
    return $encoded === false ? $json : $encoded;
}

/**
 * An order row in the format it was stored in before raw data storage, for
 * themes, mails and payment plugins: addresses as html (escaped lines joined
 * with <br>), product texts and comments html-encoded.
 * Unchanged while the table is not converted yet.
 *
 * @param array $order
 * @return array
 */
function se_order_legacy_row(array $order): array {

    if(!se_db_is_raw('se_orders')) {
        return $order;
    }

    foreach(['order_invoice_address', 'order_shipping_address'] as $column) {
        if(isset($order[$column]) && is_string($order[$column])) {
            $lines = array_map(static fn($line) => htmlspecialchars($line, ENT_QUOTES, 'UTF-8'), explode("\n", $order[$column]));
            $order[$column] = implode('<br>', $lines);
        }
    }

    if(isset($order['order_products']) && is_string($order['order_products'])) {
        $order['order_products'] = se_order_products_map($order['order_products'], static fn($value) => htmlspecialchars($value, ENT_QUOTES, 'UTF-8'));
    }

    return se_db_legacy_row('se_orders', $order, [
        'order_user_comment' => 'chars',
        'order_admin_comment' => 'chars'
    ]);
}

/**
 * A cart row in the format it was stored in before raw data storage (title,
 * product number and options comment html-encoded), for the checkout, the
 * mini cart and themes. Unchanged while the table is not converted yet.
 *
 * @param array $item
 * @return array
 */
function se_cart_legacy_row(array $item): array {
    return se_db_legacy_row('se_carts', $item, [
        'cart_product_title' => 'chars',
        'cart_product_number' => 'chars',
        'cart_product_options_comment' => 'chars'
    ]);
}

/**
 * The text values of a new cart line as raw text, once se_carts is converted.
 * They come html-encoded: title and product number from the legacy product
 * view (se_get_product_data()), the comment from clean_visitors_input().
 *
 * @param array $values insert values for se_carts
 * @return array
 */
function se_cart_values_raw(array $values): array {
    if(!se_db_is_raw('se_carts')) {
        return $values;
    }
    foreach(['cart_product_title', 'cart_product_number', 'cart_product_options_comment'] as $column) {
        if(isset($values[$column]) && is_string($values[$column])) {
            $values[$column] = htmlspecialchars_decode($values[$column], ENT_QUOTES);
        }
    }
    return $values;
}

/**
 * client send an order
 * $data (array)
 * return row_id
 */

function se_send_order($data) {
	
	global $db_content;
	global $se_settings;
	
	$user_id = $data['user_id'];
	$order_nbr = $data['order_nbr'];
	$order_time = time();
	$order_status = 1;
	$order_status_shipping = 1;
	$order_status_payment = 1;
	$order_shipping_address = $data['order_shipping_address'];
    $order_invoice_address = $data['order_invoice_address'];
    $order_invoice_mail = $data['user_mail'];
	$order_products = $data['order_products'];
	$order_price_total = $data['order_price_total'];
	$order_shipping_type = $data['order_shipping_type'];
	$order_shipping_costs = $data['order_shipping_costs'];
	$order_payment_type = $data['order_payment_type'];
	$order_payment_costs = $data['order_payment_costs'];
    $order_comment = clean_visitors_input($data['order_comment']);

    // callers hand over the html format of the checkout (addresses joined
    // with <br>, encoded texts) - a converted table stores raw text, one
    // address line per row (se_order_legacy_row() builds the html again)
    if(se_db_is_raw('se_orders')) {
        $address_text = static function(string $address): string {
            $lines = preg_split('/<br\s*\/?>/i', $address) ?: [];
            return implode("\n", array_map(static fn($line) => htmlspecialchars_decode(trim($line), ENT_QUOTES), $lines));
        };
        $order_shipping_address = $address_text((string) $order_shipping_address);
        $order_invoice_address = $address_text((string) $order_invoice_address);
        $order_products = se_order_products_map((string) $order_products, static fn($value) => htmlspecialchars_decode($value, ENT_QUOTES));
        $order_comment = htmlspecialchars_decode((string) $order_comment, ENT_QUOTES);
    }

	$db_content->insert("se_orders", [
		"uuid" => se_generate_uuid(),
		"user_id" => $user_id !== null ? (int) $user_id : null,
		"order_nbr" => "$order_nbr",
		"order_time" => "$order_time",
		"order_status" => "$order_status",
		"order_status_shipping" => "$order_status_shipping",
		"order_status_payment" => "$order_status_payment",
        "order_shipping_address" => "$order_shipping_address",
		"order_invoice_address" => "$order_invoice_address",
        "order_invoice_mail" => "$order_invoice_mail",
		"order_products" => "$order_products",
		"order_price_total" => $order_price_total,
		"order_shipping_type" => "$order_shipping_type",
		"order_shipping_costs" => "$order_shipping_costs",
		"order_payment_type" => "$order_payment_type",
		"order_payment_costs" => "$order_payment_costs",
		"order_currency" => $se_settings['posts_products_default_currency'],
        "order_user_comment" => "$order_comment"
		
	]);

	$order_id = $db_content->id();

	return $order_id;
}

/**
 * update an order's payment status and, on the open -> paid transition,
 * fire the 'order.paid' backend hook
 *
 * used both by the manual ACP "mark as paid" action and by payment
 * plugins (e.g. paypal-pay) confirming a payment automatically
 *
 * @param int    $order_id     se_orders.id
 * @param int    $status       1 = open, 2 = paid
 * @param string $triggered_by 'admin' or the triggering plugin's slug
 * @return bool false if the order does not exist
 */
function se_update_order_payment_status(int $order_id, int $status, string $triggered_by = 'admin'): bool {

	global $db_content;

	$order = $db_content->get("se_orders", "*", ["id" => $order_id]);

	if (!is_array($order)) {
		return false;
	}

	$was_paid = (int) $order['order_status_payment'] === 2;

	$db_content->update("se_orders", [
		"order_status_payment" => $status
	], [
		"id" => $order_id
	]);

	$order['order_status_payment'] = $status;

	if ($status === 2 && !$was_paid) {
		se_do_global_hook('order.paid', [
			'order_id'     => $order_id,
			'order'        => se_order_legacy_row($order),
			'triggered_by' => $triggered_by,
		]);
	}

	return true;
}

/**
 * @param array $items amount and item
 * @return void
 *
 * if an order was sent, increse sales and if necessary, reduce stock
 */

function se_recalculate_stock_sales($items) {
    global $db_posts;
    $cnt_items = 0;
    if(is_array($items)) {
        $cnt_items = count($items);
    }


    for($i=0;$i<$cnt_items;$i++) {

        $post_id = (int) $items[$i]['post_id'];
        $amount = (int) $items[$i]['amount'];

        $stock_mode = $db_posts->get("se_products", "product_stock_mode", [
            "id" => $post_id
        ]);

        if($stock_mode == 1) {
            /* ignore stock counter */
            $db_posts->update("se_products", [
                "product_cnt_sales[+]" => $amount
            ], [
                "id" => $post_id
            ]);
        } else {
            $db_posts->update("se_products", [
                "product_cnt_sales[+]" => $amount,
                "product_nbr_stock[-]" => $amount
            ], [
                "id" => $post_id
            ]);
        }
    }
}


/**
 * @param mixed $user if is numeric get orders by user id
 * @param array $filter status_payment, status_shipping, status_order
 * @param array $sort key and direction
 * @param integer $start start for pagination
 * @param integer $limit number of entries
 * @return array
 */

function se_get_orders($user, $filter, $sort, $start=0, $limit=10) {
	
	global $db_content;

    if(isset($filter['status_shipping'])) {
        $set_filter_status_shipping = $filter['status_shipping'];
    }
    if(isset($filter['status_payment'])) {
        $set_filter_status_payment = $filter['status_payment'];
    }
    if(isset($filter['status_order'])) {
        $set_filter_status_order = $filter['status_order'];
    }

    if(empty($set_filter_status_payment)) {
        $set_filter_status_payment = [1,2,3];
    }
    if(empty($set_filter_status_shipping)) {
        $set_filter_status_shipping = [1,2,3];
    }
    if(empty($set_filter_status_order)) {
        $set_filter_status_order = [1,2,3];
    }

    if(empty($sort['key'])) {
        $sort['key'] = 'order_time';
    }
    if(empty($sort['direction'])) {
        $sort['direction'] = 'DESC';
    }

	/* check if user or visitor */
	if(is_numeric($user)) {
		$user_id = (int) $user;
		
		$orders = $db_content->select("se_orders", "*", [
			"AND" => [
				"user_id" => $user_id,
				"order_status" => $set_filter_status_order,
                "order_status_shipping" => $set_filter_status_shipping,
                "order_status_payment" => $set_filter_status_payment
			],
			"ORDER" => [
                $sort['key'] => $sort['direction']
			],
            "LIMIT" => [$start,$limit]
		]);
		
	} else if($user == 'all') {

		$orders = $db_content->select("se_orders", "*", [
			"AND" => [
                "order_status" => $set_filter_status_order,
                "order_status_shipping" => $set_filter_status_shipping,
                "order_status_payment" => $set_filter_status_payment
			],
			"ORDER" => [
                $sort['key'] => $sort['direction']
			],
            "LIMIT" => [$start,$limit]
		]);

        $orders_cnt = $db_content->count("se_orders",[
            "AND" => [
                "order_status" => $set_filter_status_order,
                "order_status_shipping" => $set_filter_status_shipping,
                "order_status_payment" => $set_filter_status_payment
            ]
        ]);

        // number of orders matching the filter
        $orders[0]['cnt_matching_orders'] = $orders_cnt;

	} else {
		return [];
	}

	foreach($orders as $key => $order) {
		$orders[$key] = se_order_legacy_row($order);
	}

	return $orders;
}

/**
 * get order details
 * $id (int)
 *	return array
 */
 
function se_get_order_details($id) {

	global $db_content;

	$order = $db_content->get("se_orders","*", [
		"id" => $id
	]);

	return is_array($order) ? se_order_legacy_row($order) : $order;
}

/**
 * fetch an order by its number, but only if it belongs to $user_id.
 * used to authorize order-related actions (downloads, uploads) and
 * prevent IDOR via a guessed/forged order number.
 *
 * @param mixed $order_nbr the submitted order number
 * @param int $user_id the logged-in customer
 * @return array|null the order row, or null if not owned / not found
 */
function se_get_owned_order($order_nbr, $user_id) {

	global $db_content;

	$user_id = (int) $user_id;
	if($user_id < 1 || !is_string($order_nbr) || $order_nbr === '') {
		return null;
	}

	$order = $db_content->get("se_orders", "*", [
		"order_nbr" => $order_nbr,
		"user_id"   => $user_id
	]);

	return is_array($order) ? se_order_legacy_row($order) : null;
}

/**
 * check whether the "withdraw order" button/form should still be offered
 * for this order, based on the admin-configured withdrawal period
 * (se_settings 'posts_order_withdrawal_days', defaults to the EU-mandated
 * 14 days; 0 or a negative value means no time limit).
 *
 * @param array $order an order row (must contain order_time)
 * @return bool
 */
function se_order_withdrawal_eligible($order) {

	global $se_settings;

	$days = $se_settings['posts_order_withdrawal_days'];
	$days = $days !== '' && $days !== null ? (int) $days : 14;

	if($days <= 0) {
		return true;
	}

	$order_time = (int) ($order['order_time'] ?? 0);

	return $order_time > 0 && (time() - $order_time) <= ($days * 86400);
}

/**
 * fetch an order by its number, but only if the given e-mail matches the
 * address stored on the order (order_invoice_mail). guest orders have no
 * user_id to authorize against, so order_nbr + e-mail is the shared secret
 * used instead - e.g. for the order withdrawal form.
 *
 * @param string $order_nbr the submitted order number
 * @param string $mail the submitted e-mail address
 * @return array|null the order row, or null if not found / mail mismatch
 */
function se_get_order_by_nbr_and_mail($order_nbr, $mail) {

	global $db_content;

	if(!is_string($order_nbr) || $order_nbr === '' || !is_string($mail) || $mail === '') {
		return null;
	}

	$order = $db_content->get("se_orders", "*", [
		"order_nbr" => $order_nbr
	]);

	if(!is_array($order) || strcasecmp(trim($order['order_invoice_mail']), trim($mail)) !== 0) {
		return null;
	}

	return se_order_legacy_row($order);
}

/**
 * check whether a product (post_id) is part of the given order row.
 *
 * @param array $order an order row (must contain order_products JSON)
 * @param int $product_id the product post_id
 * @return bool
 */
function se_order_contains_product($order, $product_id) {

	$product_id = (int) $product_id;
	$items = json_decode($order['order_products'] ?? '', true);
	if(!is_array($items)) {
		return false;
	}

	foreach($items as $item) {
		if((int) ($item['post_id'] ?? 0) === $product_id) {
			return true;
		}
	}

	return false;
}

/**
 * validate a submitted item position (1-based) against the given order row.
 * Only digits are accepted, so the result is safe to use in a file name.
 *
 * @param array $order an order row (must contain order_products JSON)
 * @param mixed $pos the submitted position
 * @return int|null the position, or null if this order has no such item
 */
function se_get_order_item_position($order, $pos) {

	if(!is_string($pos) || !ctype_digit($pos)) {
		return null;
	}

	$items = json_decode($order['order_products'] ?? '', true);
	$pos = (int) $pos;
	if(!is_array($items) || $pos < 1 || $pos > count($items)) {
		return null;
	}

	return $pos;
}

/**
 * check a customer's upload for an order item: the upload itself and the file
 * extension. JPEG and PNG must also be real images. Other types only pass if
 * they were added on purpose in $se_upload_frontend_types (data/config.php),
 * their content can't be checked here. Uploads are stored outside the web root
 * and only delivered as a download.
 *
 * @param mixed $file the entry from $_FILES
 * @param array $allowed_extensions $se_upload_frontend_types from config.php
 * @return string|null the lowercase file extension, or null if the upload is rejected
 */
function se_get_order_upload_extension($file, array $allowed_extensions) {

	$image_types = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];

	// a nested name like upload_file[] delivers an array here and fails this check
	if(!is_array($file) || ($file['error'] ?? null) !== UPLOAD_ERR_OK) {
		return null;
	}

	$extension = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
	if($extension === '' || !in_array($extension, $allowed_extensions, true)) {
		return null;
	}

	if(!isset($image_types[$extension])) {
		return $extension;
	}

	$finfo = new finfo(FILEINFO_MIME_TYPE);
	if($finfo->file($file['tmp_name']) !== $image_types[$extension]) {
		return null;
	}

	if(getimagesize($file['tmp_name']) === false) {
		return null;
	}

	return $extension;
}

/**
 * @param array $data
 * @param string $prefix
 * @return bool
 */
function se_checkout_address_complete(array $data, string $prefix): bool {
    $required = ['firstname', 'lastname', 'street', 'street_nbr', 'zip', 'city', 'country'];
    foreach ($required as $field) {
        if (($data[$prefix . $field] ?? '') === '') return false;
    }
    return true;
}


/**
 * @param string $lang en, de ...
 * @return array
 */
function se_get_product_filter_groups(string $lang): array {

    global $db_content, $lang_codes;
    if($lang == 'all' OR $lang == '') {
        $lang_filter = $lang_codes;
    } else {
        $lang_filter = [$lang];
    }

    $filters = $db_content->select("se_filter", "*",[
        "AND" => [
            "filter_lang" => $lang_filter,
            "filter_type" => 1
        ],
        "ORDER" => [
                "filter_priority" => "DESC"
        ]
    ]);
    return $filters;
}

/**
 * get all filter values from se_filter
 * @param integer $pid id of the filter entry
 * @return mixed
 */
function se_get_product_filter_values($pid): mixed {

    global $db_content;
    $pid = (int) $pid;

    $items = $db_content->select("se_filter", "*",[
        "AND" => [
            "filter_parent_id" => $pid,
            "filter_type" => 2
        ],
        "ORDER" => [
            "filter_priority" => "DESC"
        ]
    ]);

    return $items;
}

/**
 * title of a filter group or value for the themes: html-encoded like it was
 * stored before raw data storage (se_return_clean_value), so themes get the
 * same string as before. Transitional, remove in V3 (TODO §18).
 *
 * @param mixed $title as stored in se_filter
 * @return string
 */
function se_filter_title_for_theme(mixed $title): string {
    return htmlentities(se_db_text('se_filter', $title), ENT_QUOTES, 'UTF-8');
}

/**
 * get products filter
 * the titles are html-encoded for the themes, the descriptions are html
 * @param string $lang
 * @return array
 */
function se_get_product_filter($lang = 'de') {
    global $db_content;

    // Load filter groups
    $filters = $db_content->select('se_filter', '*', [
        'filter_lang' => $lang,
        'filter_parent_id' => NULL,
        'ORDER' => ['filter_priority' => 'DESC']
    ]);

    $result = [];

    foreach ($filters as $filter_group) {
        // Load filter items for this group
        $items = $db_content->select('se_filter', '*', [
            'filter_parent_id' => $filter_group['filter_id'],
            'ORDER' => ['filter_priority' => 'DESC']
        ]);

        $filter_items = [];
        foreach ($items as $item) {
            $filter_items[] = [
                'id' => $item['filter_id'],
                'hash' => $item['filter_hash'],
                'title' => se_filter_title_for_theme($item['filter_title']),
                'slug' => $item['filter_slug'],
                'description' => $item['filter_description'],
                'class' => '', // Will be set later if needed
                'checked' => '' // Will be set by se_set_filter_checked_status()
            ];
        }

        $result[] = [
            'title' => se_filter_title_for_theme($filter_group['filter_title']),
            'slug' => $filter_group['filter_slug'],
            'id' => $filter_group['filter_id'],
            'input_type' => $filter_group['filter_input_type'],
            'categories' => $filter_group['filter_categories'],
            'description' => $filter_group['filter_description'],
            'items' => $filter_items
        ];
    }

    return $result;
}



/**
 * get all price groups
 * @return mixed
 */
function se_get_price_groups() {

    global $db_posts;

    $groups = $db_posts->select("se_prices", "*");

    // themes get the stored format from before raw data storage
    return is_array($groups) ? array_map('se_price_group_legacy_row', $groups) : $groups;
}

/**
 * @param string $hash
 * @return mixed
 */
function se_get_price_group_data($hash) {
    global $db_posts;
    $data = $db_posts->get("se_prices", "*",[
        "hash" => $hash
    ]);
    return is_array($data) ? se_price_group_legacy_row($data) : $data;
}

/**
 * A price group row in the format it was stored in before raw data storage
 * (title, unit and unit content html-encoded), for themes and add-ons.
 * Unchanged while the table is not converted yet.
 *
 * @param array $group
 * @return array
 */
function se_price_group_legacy_row(array $group): array {
    return se_db_legacy_row('se_prices', $group, array_fill_keys(['title', 'unit', 'unit_content'], 'chars'));
}

/**
 * Resolve the effective unit price of a cart line from the current product data.
 * Used by the shopping cart and the mini cart preview, so both always show the same numbers.
 *
 * - clamps the amount to the product's minimum/maximum order quantity
 * - takes price, tax class and volume discounts from the price group, if one is set
 * - applies the volume discount matching the amount
 *
 * Tax exemptions by delivery area are not handled here, the checkout applies them on top.
 *
 * @param array $product product data from se_get_product_data()
 * @param int $amount requested amount
 * @return array{amount: int, price_net: string, tax: mixed}
 */
function se_get_cart_item_price(array $product, int $amount): array {

    global $se_settings;

    $min = (int) ($product['product_order_quantity_min'] ?? 0);
    $max = (int) ($product['product_order_quantity_max'] ?? 0);
    if ($min > 0 && $amount < $min) {
        $amount = $min;
    }
    if ($max > 0 && $amount > $max) {
        $amount = $max;
    }

    // get price from price groups or from products data
    $price_group = $product['product_price_group'] ?? '';
    if ($price_group != '' && $price_group != 'null') {
        $price_data = se_get_price_group_data($price_group);
        $product_tax = $price_data['tax'];
        $price_net = $price_data['price_net'];
        $volume_discounts_json = $price_data['price_volume_discount'];
    } else {
        $product_tax = $product['product_tax'];
        $price_net = $product['product_price_net'];
        $volume_discounts_json = $product['product_price_volume_discount'];
    }

    if ($product_tax == '1') {
        $tax = $se_settings['posts_products_default_tax'];
    } else if ($product_tax == '2') {
        $tax = $se_settings['posts_products_tax_alt1'];
    } else {
        $tax = $se_settings['posts_products_tax_alt2'];
    }

    // volume discounts - the highest threshold reached by the amount wins
    if (!empty($volume_discounts_json)) {
        $volume_discounts = json_decode($volume_discounts_json, true);
        if (is_array($volume_discounts)) {
            usort($volume_discounts, fn($a, $b) => (int) $a['amount'] <=> (int) $b['amount']);
            foreach ($volume_discounts as $v) {
                if ($amount >= $v['amount']) {
                    $price_net = $v['price'];
                }
            }
        }
    }

    return [
        'amount' => $amount,
        'price_net' => $price_net,
        'tax' => $tax,
    ];
}

/**
 * Calculate the prices of one cart line, rounded to cents, so that the line values
 * always add up: net + tax = gross, and the cart subtotals are the sums of the lines.
 *
 * Which side is leading depends on the price mode, i.e. which price the customer sees:
 * - gross prices (mode 1 and 2): line gross = rounded unit gross * amount,
 *   tax is extracted from the line gross, net = gross - tax
 * - net prices (mode 3, b2b): line net = unit net * amount (rounded),
 *   tax is added on top of the line net, gross = net + tax
 *
 * @param float|string $price_net unit price net (stored in the database, decimal comma)
 * @param mixed $tax tax rate in percent
 * @param int $amount
 * @param mixed $price_mode $se_settings['posts_price_mode']
 * @return array same keys as se_posts_calc_price() plus tax_raw
 */
function se_calc_cart_line_price($price_net, $tax, int $amount, $price_mode): array {

    $prices = se_posts_calc_price($price_net, $tax, $amount);
    $tax = (float) $tax;

    if ($price_mode == 3) {
        $line_net = round($prices['net_raw'], 2);
        $line_tax = round($line_net * $tax / 100, 2);
        $line_gross = round($line_net + $line_tax, 2);
    } else {
        $line_gross = round($prices['gross_raw'], 2);
        $line_tax = round($line_gross * $tax / (100 + $tax), 2);
        $line_net = round($line_gross - $line_tax, 2);
    }

    $prices['net_raw'] = $line_net;
    $prices['gross_raw'] = $line_gross;
    $prices['tax_raw'] = $line_tax;
    $prices['net'] = se_post_print_currency($line_net);
    $prices['gross'] = se_post_print_currency($line_gross);

    return $prices;
}

/**
 * @return array
 * get all keywords
 * key is the keyword, value the counter
 */
function se_get_products_keywords() {

    global $db_posts;

    $get_keywords = $db_posts->select("se_products", "tags",[
        "tags[!]" => ""
    ]);

    $get_keywords = array_filter( $get_keywords );
    $keys_string = '';
    foreach($get_keywords as $keys) {
        $keys_string .= trim($keys).',';
    }
    $keys_string = str_replace(', ', ',', $keys_string);
    $keys_string = str_replace(' ,', ',', $keys_string);
    $keys_array = explode(",",$keys_string);
    $keys_array = array_filter( $keys_array );
    $count_keywords = array_count_values($keys_array);

    return $count_keywords;
}
/**
 * An image of the media library used as an EU consumer label: the harmonised
 * notice on the legal guarantee (shop setting "shop_warranty_notice") or the
 * harmonised label of a commercial durability guarantee (product field
 * "product_guarantee_label"), see Regulation (EU) 2025/1960.
 *
 * The core ships no label graphics on purpose - shop owners upload the
 * official files themselves, so an outdated graphic is never shipped.
 *
 * @param string|null $path as stored by the ACP, "/images/..." (older "../images/..." is accepted)
 * @return array{src: string, file: string, alt: string}|null null if empty or not an existing image of the media library
 */
function se_shop_label_image(?string $path): ?array {

    global $db_content, $languagePack;

    $path = trim(html_entity_decode((string) $path, ENT_QUOTES, 'UTF-8'));
    if (str_starts_with($path, '../images/')) {
        $path = substr($path, 2);
    }
    if (!str_starts_with($path, '/images/') || str_contains($path, '..')) {
        return null;
    }

    $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
    if (!in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg'], true)) {
        return null;
    }

    $file = SE_PUBLIC.'/assets'.$path;
    if (!is_file($file)) {
        return null;
    }

    // alt text of the media library (current language first)
    $media_file = '..'.$path;
    $alt = (string) $db_content->get("se_media", "media_alt", [
        "media_file" => $media_file,
        "media_lang" => (string) $languagePack
    ]);
    if ($alt === '') {
        $alt = (string) $db_content->get("se_media", "media_alt", [
            "media_file" => $media_file,
            "media_alt[!]" => ''
        ]);
    }

    return [
        'src' => $path,
        'file' => $file,
        // themes get the stored format from before raw data storage
        'alt' => se_media_legacy_row(['media_alt' => $alt])['media_alt']
    ];
}
