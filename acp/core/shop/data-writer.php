<?php

/**
 * SwiftyEdit /admin-xhr/shop/write/
 * list actions of products and orders, saving products, price groups,
 * features, options and filters, order status
 *
 * global variables
 * @var object $db_posts
 * @var object $db_content
 * @var array $lang
 * @var array $icon
 */

// pagination
if(isset($_POST['pagination'])) {
    $_SESSION['pagination_products_page'] = (int) $_POST['pagination'];
    header( "HX-Trigger: update_products_list");
    exit;
}

// pagination orders
if(isset($_POST['pagination_orders'])) {
    $_SESSION['pagination_orders'] = (int) $_POST['pagination_orders'];
    header( "HX-Trigger: update_orders_list");
    exit;
}

// text search in products
if(isset($_POST['products_text_filter'])) {
    $add_text_filter = sanitizeUserInputs($_POST['products_text_filter']);
    $text_filter = $_SESSION['products_text_filter'] ?? '';
    if($add_text_filter != '' && !in_array($add_text_filter, explode(' ', $text_filter))) {
        $_SESSION['products_text_filter'] = trim($text_filter.' '.$add_text_filter);
    }
    $_SESSION['pagination_products_page'] = 0;
    header("HX-Trigger: update_products_list");
    exit;
}

// text search in orders
if(isset($_POST['orders_text_filter'])) {
    $add_text_filter = sanitizeUserInputs($_POST['orders_text_filter']);
    $text_filter = $_SESSION['orders_text_filter'] ?? '';
    if($add_text_filter != '' && !in_array($add_text_filter, explode(' ', $text_filter))) {
        $_SESSION['orders_text_filter'] = trim($text_filter.' '.$add_text_filter);
    }
    $_SESSION['pagination_orders'] = 0;
    header("HX-Trigger: update_orders_list");
    exit;
}

// remove keyword from products filter list
if(isset($_POST['rmkey'])) {
    // the keywords are stored sanitized (see above), the button sends the plain keyword
    $remove_keyword = sanitizeUserInputs($_POST['rmkey']);
    $keywords = explode(' ', $_SESSION['products_text_filter'] ?? '');
    $keywords = array_filter($keywords, static fn($keyword) => $keyword != '' && $keyword != $remove_keyword);
    $_SESSION['products_text_filter'] = implode(' ', $keywords);
    $_SESSION['pagination_products_page'] = 0;
    header("HX-Trigger: update_products_list");
    exit;
}

// remove keyword from orders filter list
if(isset($_POST['rmkey_orders'])) {
    // the keywords are stored sanitized (see above), the button sends the plain keyword
    $remove_keyword = sanitizeUserInputs($_POST['rmkey_orders']);
    $keywords = explode(' ', $_SESSION['orders_text_filter'] ?? '');
    $keywords = array_filter($keywords, static fn($keyword) => $keyword != '' && $keyword != $remove_keyword);
    $_SESSION['orders_text_filter'] = implode(' ', $keywords);
    $_SESSION['pagination_orders'] = 0;
    header("HX-Trigger: update_orders_list");
    exit;
}

// keywords of the sidebar, add or remove one
if(isset($_POST['add_keyword']) || isset($_POST['remove_keyword'])) {
    // the buttons send the plain keyword, the tags are stored sanitized
    $keyword = trim(sanitizeUserInputs($_POST['add_keyword'] ?? $_POST['remove_keyword']));
    $keywords = array_filter(explode(",", $_SESSION['products_keyword_filter'] ?? ''), static fn($k) => $k != '' && $k != $keyword);
    if(isset($_POST['add_keyword']) && $keyword != '') {
        $keywords[] = $keyword;
    }
    $_SESSION['products_keyword_filter'] = implode(",", $keywords);
    $_SESSION['pagination_products_page'] = 0;
    header("HX-Trigger: update_products_list");
    exit;
}

// sorting, the column is checked again by the data-reader
if(isset($_POST['sorting_products'])) {
    $_SESSION['sorting_products'] = sanitizeUserInputs($_POST['sorting_products']);
    header( "HX-Trigger: update_products_list");
    exit;
}

if(isset($_POST['sorting_products_dir'])) {
    $_SESSION['sorting_products_direction'] = ($_POST['sorting_products_dir'] == 'ASC') ? 'ASC' : 'DESC';
    header( "HX-Trigger: update_products_list");
    exit;
}

// a variant is logged with its own title, see the product list in data-reader.php
$log_product = static function(string $action, int $id, array $product): void {
    $title = (string) ($product['product_variant_title'] ?? '');
    if($title === '') {
        $title = (string) ($product['title'] ?? '');
    }
    // se_log_content() decodes the label - hand it over encoded, raw or not
    se_log_content($action, 'product', $id, se_esc(se_db_text('se_products', $title)));
};

// delete product
// if there are variants, delete them, too
if(isset($_POST['delete_product']) && is_numeric($_POST['delete_product'])) {
    $delete_id = (int) $_POST['delete_product'];

    // remember the product and its variants for the cache cleanup and the log
    $deleted_products = $db_posts->select("se_products", ["id", "product_lang", "title", "product_variant_title"], [
        "OR" => [
            "id" => $delete_id,
            "parent_id" => $delete_id
        ]
    ]);

    $cnt_changes = $db_posts->delete("se_products", [
        "OR" => [
            "id" => $delete_id,
            "parent_id" => $delete_id
        ]
    ]);

    if(($cnt_changes->rowCount()) > 0) {
        se_delete_wishlist_items_by_product($delete_id);
        $db_content->delete("se_tags_relations", [
            "content_type" => "product",
            "content_id" => $delete_id
        ]);

        se_deleteProductCache($deleted_products);
        se_generate_xml_sitemap('products');

        se_do_backend_hook('product.deleted', [
            'product_id' => $delete_id,
            'user_id'    => $_SESSION['user_id'],
        ]);

        show_toast($lang['msg_info_data_deleted'],'success');
        foreach($deleted_products as $deleted_product) {
            $log_product('delete', (int) $deleted_product['id'], $deleted_product);
        }
        header( "HX-Redirect: /admin/shop/");
        $modus = 'new';
    }
}

// save or update products
if(isset($_POST['save_product']) OR isset($_POST['save_variant'])) {

    // "context" = "cache" makes se_prepareProductData() take the values
    // unescaped (meant for rows from the database) - never from a form
    unset($_POST['context']);

    if(is_numeric($_POST['save_product']))	{
        $id = (int) $_POST['save_product'];
        $prepared_data = se_prepareProductData($_POST,$id);
        $db_posts->update("se_products", $prepared_data, [
            "id" => $id
        ]);
        $form_header_message = $lang['msg_success_db_changed'];
        show_toast($lang['msg_success_db_changed'],'success');
        $log_product('update', $id, $prepared_data);
    } else if(is_numeric($_POST['save_variant'])) {
        $prepared_data = se_prepareProductData($_POST);
        $db_posts->insert("se_products", $prepared_data);
        $id = $db_posts->id();
        $modus = 'update';
        $submit_btn = '<button type="submit" class="btn btn-success w-100" name="save_product" value="'.$id.'">'.$lang['update'].'</button>';
        show_toast($lang['msg_success_db_changed'],'success');
        $log_product('create', (int) $id, $prepared_data);

    } else {
        $prepared_data = se_prepareProductData($_POST);
        $db_posts->insert("se_products", $prepared_data);
        $id = $db_posts->id();
        $modus = 'update';
        $submit_btn = '<button type="submit" class="btn btn-success w-100" name="save_product" value="'.$id.'">'.$lang['update'].'</button>';
        show_toast($lang['msg_success_db_changed'],'success');
        $log_product('create', (int) $id, $prepared_data);
        // redirect to edit form
        header( "HX-Redirect: /admin/shop/edit/$id/");
    }

    // create cache files
    // cache file for the product, rebuild slug map

    // from the stored row - the field types may have changed values on write
    $stored_product = $db_posts->get("se_products", "*", ["id" => (int) $id]);
    se_updateProductCache($id, is_array($stored_product) ? $stored_product : $prepared_data);
    se_generate_xml_sitemap('products');

    se_set_content_tags('product', $id, explode(',', $_POST['content_tags'] ?? ''));

    // build hook context
    $context = [
        'product_id' => $id,
        'data'    => $_POST,
        'user_id' => $_SESSION['user_id'],
    ];

    // selected hooks from POST (or empty array)
    $selectedHooks = $_POST['hooks']['product.updated'] ?? [];

    // run only selected callbacks for this hook
    if (!empty($selectedHooks)) {
        se_do_backend_hook_selected('product.updated', $selectedHooks, $context);
    }

}

// save or update price groups
if(isset($_POST['save_price'])) {
    // raw data storage: the texts are stored as typed, the field types clean them
    $raw = se_db_is_raw('se_prices');
    $clean = static fn(string $value): string => $raw ? $value : sanitizeUserInputs($value);
    $group_title = $clean((string) ($_POST['title'] ?? ''));
    $unit = $clean((string) ($_POST['unit'] ?? ''));
    $unit_content = $clean((string) ($_POST['unit_content'] ?? ''));
    // prices are stored with a decimal comma and without thousands separator,
    // like the products (1.234,56 and 1234.56 -> 1234,56)
    $price_net = (string) se_sanitize_price($_POST['price_net'] ?? '');

    $amount = (int) ($_POST['amount'] ?? 0);
    $tax = (int) ($_POST['tax'] ?? 1);

    // volume discounts, rows without an amount are skipped
    $vd_price = [];
    foreach($_POST['product_vd_amount'] ?? [] as $i => $vd_amount) {
        if($vd_amount == '') {
            continue;
        }
        $vd_price[] = [
            'amount' => (int) $vd_amount,
            'price' => (string) se_sanitize_price($_POST['product_vd_price'][$i] ?? '')
        ];
    }
    $product_price_volume_discount = $vd_price ? json_encode($vd_price, JSON_FORCE_OBJECT) : '';

    $group_data = [
        "title" => $group_title,
        "amount" => $amount,
        "unit" => $unit,
        "unit_content" => $unit_content,
        "tax" => $tax,
        "price_net" => $price_net,
        "price_volume_discount" => $product_price_volume_discount
    ];

    // new price group - products reference it by the hash
    if(($_POST['id'] ?? '') == 'new') {
        $group_data['hash'] = md5(uniqid('', true));
        $db_posts->insert("se_prices", $group_data);
        record_log($_SESSION['user_nick'], "create new price group id: ".$db_posts->id(), 1);
        show_toast($lang['msg_success_new_record'],'success');
        // reload the form empty, a second click must not create the group again
        header( "HX-Trigger: update_price_groups, show_price_groups_form");
        exit;
    }

    // update price group
    if(is_numeric($_POST['id'] ?? '')) {
        $id = (int) $_POST['id'];
        $db_posts->update("se_prices", $group_data, [
            "id" => $id
        ]);
        record_log($_SESSION['user_nick'], "updated price group id: $id", 3);
        show_toast($lang['msg_success_db_changed'],'success');
        header( "HX-Trigger: update_price_groups");
        exit;
    }
}

// delete price group
// refuse if the group is still assigned to products (they reference it by hash)
if(isset($_POST['delete_price_group']) && is_numeric($_POST['delete_price_group'])) {
    $delete_id = (int) $_POST['delete_price_group'];
    $price_group = $db_posts->get("se_prices", ["hash"], [
        "id" => $delete_id
    ]);

    if(empty($price_group)) {
        show_toast($lang['msg_error_db_changed'],'danger');
        exit;
    }

    $cnt_products = $db_posts->count("se_products", [
        "product_price_group" => $price_group['hash']
    ]);

    if($cnt_products > 0) {
        show_toast($lang['msg_error_price_group_in_use'].' ('.$cnt_products.')','danger');
        exit;
    }

    $db_posts->delete("se_prices", [
        "id" => $delete_id
    ]);
    show_toast($lang['msg_info_data_deleted'],'success');
    record_log($_SESSION['user_nick'],"deleted price group id: $delete_id",10);
    header( "HX-Trigger: update_price_groups, show_price_groups_form");
    exit;
}

// change priority, the input in the list
// (the product form posts "priority" too, but without prio_id)
if(isset($_POST['priority'], $_POST['prio_id'])) {
    $change_id = (int) $_POST['prio_id'];
    $db_posts->update("se_products", [
        "priority" => (int) $_POST['priority']
    ],[
        "id" => $change_id
    ]);
    header( "HX-Trigger: update_products_list");
    exit;
}

// pin (sfixed) or unpin (rfixed) a product, the star in the list
if(isset($_POST['sfixed']) || isset($_POST['rfixed'])) {
    $db_posts->update("se_products", [
        "fixed" => isset($_POST['sfixed']) ? "1" : "2"
    ],[
        "id" => (int) ($_POST['sfixed'] ?? $_POST['rfixed'])
    ]);
    header( "HX-Trigger: update_products_list");
    exit;
}

// filter by category, a click adds or removes the category (products and filters)
if(isset($_POST['set_filter_cat'])) {
    $set_filter_cat = sanitizeUserInputs($_POST['set_filter_cat']);
    $filter_prod_categories = array_filter(explode(" ", $_SESSION['filter_prod_categories'] ?? ''));
    if(in_array($set_filter_cat, $filter_prod_categories)) {
        $filter_prod_categories = array_diff($filter_prod_categories, [$set_filter_cat]);
    } else {
        $filter_prod_categories[] = $set_filter_cat;
    }
    $_SESSION['filter_prod_categories'] = implode(" ", array_unique($filter_prod_categories));
    $_SESSION['pagination_products_page'] = 0;
    header( "HX-Trigger: update_products_list, update_filter_list");
    exit;
}

// text search in features
if(isset($_POST['features_text_filter'])) {
    $add_text_filter = sanitizeUserInputs($_POST['features_text_filter']);
    $text_filter = $_SESSION['features_text_filter'] ?? '';
    if($add_text_filter != '' && !in_array($add_text_filter, explode(' ', $text_filter))) {
        $_SESSION['features_text_filter'] = trim($text_filter.' '.$add_text_filter);
    }
    header("HX-Trigger: update_feature_list");
    exit;
}

// remove keyword from features search
if(isset($_POST['rmkey_features'])) {
    // the keywords are stored sanitized (see above), the button sends the plain keyword
    $remove_keyword = sanitizeUserInputs($_POST['rmkey_features']);
    $keywords = explode(' ', $_SESSION['features_text_filter'] ?? '');
    $keywords = array_filter($keywords, static fn($keyword) => $keyword != '' && $keyword != $remove_keyword);
    $_SESSION['features_text_filter'] = implode(' ', $keywords);
    header("HX-Trigger: update_feature_list");
    exit;
}

// title of a feature or an option: a converted se_snippets stores the text as
// typed (escaped on output), before that it was stored html-encoded
$snippet_title_from_post = static function(string $field): string {
    if(se_db_is_raw('se_snippets')) {
        return se_clean_text($_POST[$field] ?? '');
    }
    return (string) se_return_clean_value($_POST[$field] ?? '');
};

// save features
if(isset($_POST['save_feature'])) {

    $feature_data = [
        "snippet_title" => $snippet_title_from_post('feature_title'),
        // html of the editor, shown in the product page
        "snippet_content" => se_purify_html($_POST['feature_text'] ?? ''),
        "snippet_priority" => (int) ($_POST['feature_priority'] ?? 0),
        "snippet_lastedit" => time(),
        "snippet_lang" => se_sanitize_lang_input($_POST['feature_lang'] ?? ''),
        "snippet_type" => 'post_feature'
    ];

    if(is_numeric($_POST['save_feature'])) {
        $id = (int) $_POST['save_feature'];
        $db_content->update("se_snippets", $feature_data, [
            "snippet_id" => $id
        ]);
        record_log($_SESSION['user_nick'], "updated feature id: $id", 3);
        show_toast($lang['msg_success_db_changed'],'success');
        header( "HX-Trigger: update_feature_list");
    } else {
        $db_content->insert("se_snippets", $feature_data);
        $new_id = $db_content->id();
        record_log($_SESSION['user_nick'], "new feature id: $new_id", 1);
        show_toast($lang['msg_success_new_record'],'success');
        // switch the form into edit mode for the new feature, so an
        // unintended second click on "save" updates it instead of
        // creating another one
        header( "HX-Redirect: /admin/shop/features/edit/$new_id/");
    }
    exit;
}

// delete feature
if(isset($_POST['delete_feature']) && is_numeric($_POST['delete_feature'])) {
    $delete_id = (int) $_POST['delete_feature'];
    $cnt_changes = $db_content->delete("se_snippets", [
        "AND" => [
            "snippet_type" => "post_feature",
            "snippet_id" => $delete_id
        ]
    ]);

    if($cnt_changes !== null && $cnt_changes->rowCount() > 0) {
        show_toast($lang['msg_info_data_deleted'],'success');
        record_log($_SESSION['user_nick'],"deleted feature id: $delete_id",10);
        header( "HX-Redirect: /admin/shop/features/");
    } else {
        show_toast($lang['msg_error_db_changed'],'error');
    }
    exit;
}

// text search in options
if(isset($_POST['options_text_filter'])) {
    $add_text_filter = sanitizeUserInputs($_POST['options_text_filter']);
    $text_filter = $_SESSION['options_text_filter'] ?? '';
    if($add_text_filter != '' && !in_array($add_text_filter, explode(' ', $text_filter))) {
        $_SESSION['options_text_filter'] = trim($text_filter.' '.$add_text_filter);
    }
    header("HX-Trigger: update_options_list");
    exit;
}

// remove keyword from options search
if(isset($_POST['rmkey_options'])) {
    // the keywords are stored sanitized (see above), the button sends the plain keyword
    $remove_keyword = sanitizeUserInputs($_POST['rmkey_options']);
    $keywords = explode(' ', $_SESSION['options_text_filter'] ?? '');
    $keywords = array_filter($keywords, static fn($keyword) => $keyword != '' && $keyword != $remove_keyword);
    $_SESSION['options_text_filter'] = implode(' ', $keywords);
    header("HX-Trigger: update_options_list");
    exit;
}

// save options
if(isset($_POST['save_option'])) {

    // the values in the order of the form, empty fields are skipped
    $option_values = array_values(array_filter(
        array_map(static fn($value) => trim((string) $value), (array) ($_POST['option_text'] ?? [])),
        static fn($value) => $value !== ''
    ));

    $insert_data = [
        "snippet_lastedit" =>  time(),
        "snippet_priority" => (int) ($_POST['option_priority'] ?? 0),
        "snippet_title" =>  $snippet_title_from_post('option_title'),
        "snippet_content" =>  json_encode($option_values, JSON_FORCE_OBJECT),
        "snippet_lang" =>  se_sanitize_lang_input($_POST['option_lang'] ?? ''),
        "snippet_type" => 'post_option'
    ];

    if(is_numeric($_POST['save_option'])) {
        $id = (int) $_POST['save_option'];
        $db_content->update("se_snippets", $insert_data, [
            "snippet_id" => $id
        ]);
        record_log($_SESSION['user_nick'], "updated option id: $id", 3);
        show_toast($lang['msg_success_db_changed'],'success');
    } else {
        $db_content->insert("se_snippets", $insert_data);
        $id = $db_content->id();
        record_log($_SESSION['user_nick'], "new option id: $id", 1);
        show_toast($lang['msg_success_new_record'],'success');
    }
    // reload the edit form: the value list and the empty "add value" field show
    // what was just saved, and a new option is in edit mode (a second click on
    // "save" updates it instead of creating another one)
    header( "HX-Redirect: /admin/shop/options/edit/$id/");
    exit;
}

// delete option
if(isset($_POST['delete_option']) && is_numeric($_POST['delete_option'])) {
    $delete_id = (int) $_POST['delete_option'];
    $cnt_changes = $db_content->delete("se_snippets", [
        "AND" => [
            "snippet_type" => "post_option",
            "snippet_id" => $delete_id
        ]
    ]);

    if($cnt_changes !== null && $cnt_changes->rowCount() > 0) {
        show_toast($lang['msg_info_data_deleted'],'success');
        record_log($_SESSION['user_nick'],"deleted option id: $delete_id",10);
        header( "HX-Redirect: /admin/shop/options/");
    } else {
        show_toast($lang['msg_error_db_changed'],'error');
    }
    exit;
}

/**
 * title of a filter group or value from the form - raw text once se_filter
 * is converted, html-encoded before (TODO §18, raw data storage)
 *
 * @return string
 */
$filter_title_from_post = static function(): string {
    if(se_db_is_raw('se_filter')) {
        return se_clean_text($_POST['filter_title'] ?? '');
    }
    return (string) se_return_clean_value($_POST['filter_title'] ?? '');
};

/**
 * slug of a filter group or value - the frontend builds the filter urls from it.
 * An existing entry keeps its slug while the title stays the same, so the urls
 * don't change (entries from before raw data storage have a slug made from the
 * encoded title).
 *
 * @param int|null $id null for new entries
 * @param string $filter_title as it is stored
 * @return string
 */
$filter_slug_for = static function(?int $id, string $filter_title) use ($db_content): string {
    $plain_title = se_db_text('se_filter', $filter_title);
    if($id !== null) {
        $current = $db_content->get("se_filter", ["filter_title", "filter_slug"], ["filter_id" => $id]);
        if(is_array($current) && (string) $current['filter_slug'] !== ''
            && trim(se_db_text('se_filter', $current['filter_title'])) === trim($plain_title)) {
            return (string) $current['filter_slug'];
        }
    }
    return se_generate_slug($plain_title);
};

// save filter group
// groups: filter_type 1 and no filter_parent_id (the frontend loads the groups by that)
if(isset($_POST['save_filter_group'])) {

    $filter_title = $filter_title_from_post();
    $id = is_numeric($_POST['save_filter_group']) ? (int) $_POST['save_filter_group'] : null;

    // "all" and/or category hashes
    $filter_cats = array_map(static fn($cat) => preg_replace('/[^a-z0-9]/i', '', (string) $cat), (array) ($_POST['filter_cats'] ?? []));

    $insert_data = [
        "filter_type" => 1,
        "filter_input_type" => (int) ($_POST['filter_input_type'] ?? 1),
        "filter_priority" => (int) ($_POST['filter_priority'] ?? 0),
        "filter_title" => $filter_title,
        "filter_slug" => $filter_slug_for($id, $filter_title),
        "filter_description" => se_purify_html($_POST['filter_description'] ?? ''),
        "filter_lang" => se_sanitize_lang_input($_POST['filter_lang'] ?? ''),
        "filter_categories" => implode(",", array_filter($filter_cats))
    ];

    if($id !== null) {
        $data = $db_content->update("se_filter", $insert_data, [
            "filter_id" => $id
        ]);
        if($data !== null && $data->rowCount() > 0) {
            record_log($_SESSION['user_nick'], "updated filter group id: $id", 3);
            show_toast($lang['msg_success_db_changed'],'success');
        } else {
            show_toast($lang['msg_error_db_changed'],'error');
        }
    } else {
        $db_content->insert("se_filter", $insert_data);
        $new_id = $db_content->id();
        record_log($_SESSION['user_nick'], "new filter group id: $new_id", 1);
        show_toast($lang['msg_success_new_record'],'success');
        // open the new group, a second click on "save" must not create it again
        header("HX-Redirect: /admin/shop/filters/edit/group/$new_id/");
    }
    exit;
}

// save filter value
// values: filter_type 2, filter_parent_id = the group, products reference them by filter_id
if(isset($_POST['save_filter_value'])) {

    // the hash is created by the form, values of older versions get one on their next save
    $filter_hash = preg_replace('/[^a-z0-9]/i', '', (string) ($_POST['filter_hash'] ?? ''));
    if($filter_hash == '') {
        $filter_hash = uniqid();
    }

    $filter_title = $filter_title_from_post();
    $id = is_numeric($_POST['save_filter_value']) ? (int) $_POST['save_filter_value'] : null;

    $insert_data = [
        "filter_type" => 2,
        "filter_priority" => (int) ($_POST['filter_priority'] ?? 0),
        "filter_title" => $filter_title,
        "filter_slug" => $filter_slug_for($id, $filter_title),
        "filter_description" => se_purify_html($_POST['filter_description'] ?? ''),
        "filter_parent_id" => (int) ($_POST['filter_parent_id'] ?? 0),
        "filter_hash" => $filter_hash
    ];

    if($id !== null) {
        $data = $db_content->update("se_filter", $insert_data, [
            "filter_id" => $id
        ]);
        if($data !== null && $data->rowCount() > 0) {
            record_log($_SESSION['user_nick'], "updated filter value id: $id", 3);
            show_toast($lang['msg_success_db_changed'],'success');
        } else {
            show_toast($lang['msg_error_db_changed'],'error');
        }
    } else {
        $db_content->insert("se_filter", $insert_data);
        $new_id = $db_content->id();
        record_log($_SESSION['user_nick'], "new filter value id: $new_id", 1);
        show_toast($lang['msg_success_new_record'],'success');
        // open the new value, a second click on "save" must not create it again
        header("HX-Redirect: /admin/shop/filters/edit/value/$new_id/");
    }
    exit;
}

// delete filter value
if(isset($_POST['delete_filter_value'])) {
    $id = (int) $_POST['delete_filter_value'];
    $data = $db_content->delete("se_filter", [
        "AND" => [
            "filter_id" => $id,
            "filter_type" => 2
        ]
    ]);
    if($data !== null && $data->rowCount() > 0) {
        record_log($_SESSION['user_nick'], "deleted filter value id: $id", 10);
        show_toast($lang['msg_success_db_changed'],'success');
        header("HX-Redirect: /admin/shop/filters/");
    } else {
        show_toast($lang['msg_error_db_changed'],'error');
    }
    exit;
}

// delete filter group and all its values
if(isset($_POST['delete_filter_group'])) {
    $id = (int) $_POST['delete_filter_group'];
    $data = $db_content->delete("se_filter", [
        "OR" => [
            "AND #group" => [
                "filter_id" => $id,
                "filter_type" => 1
            ],
            "filter_parent_id" => $id
        ]
    ]);
    if($data !== null && $data->rowCount() > 0) {
        record_log($_SESSION['user_nick'], "deleted filter group id: $id", 10);
        show_toast($lang['msg_success_db_changed'],'success');
        header("HX-Redirect: /admin/shop/filters/");
    } else {
        show_toast($lang['msg_error_db_changed'],'error');
    }
    exit;
}

// change payment status: 1 open, 2 paid
if(isset($_POST['set_payment'])) {
    $set_payment = (int) $_POST['set_payment'];
    if(in_array($set_payment, [1, 2])) {
        $order_id = (int) ($_POST['order_id'] ?? 0);
        se_update_order_payment_status($order_id, $set_payment, 'admin');
        record_log($_SESSION['user_nick'], "order id: $order_id payment status: $set_payment", 3);
    }
    header( "HX-Trigger: update_orders_list");
    exit;
}

// change order status: 1 received, 2 completed, 3 canceled
if(isset($_POST['set_order_status'])) {
    $set_status = (int) $_POST['set_order_status'];
    if(in_array($set_status, [1, 2, 3])) {
        $order_id = (int) ($_POST['order_id'] ?? 0);
        $db_content->update("se_orders", [
            "order_status" => $set_status
        ],[
            "id" => $order_id
        ]);
        record_log($_SESSION['user_nick'], "order id: $order_id status: $set_status", 3);
    }
    header( "HX-Trigger: update_orders_list");
    exit;
}

// acknowledge / clear a customer's withdrawal request
if(isset($_POST['clear_order_withdrawal_requested'])) {
    $order_id = (int) ($_POST['order_id'] ?? 0);
    $db_content->update("se_orders", [
        "order_withdrawal_requested" => null
    ],[
        "id" => $order_id
    ]);
    header( "HX-Trigger: update_orders_list");
    exit;
}

if(isset($_POST['products_cache'])) {

   if($_POST['products_cache'] == 'update') {

       se_rebuild_all_product_cache();
       echo '<span class="badge rounded-pill text-bg-success alert-auto-close">'.$icon['check'].'</span>';
       exit;
   }

    if($_POST['products_cache'] == 'clear') {
        $nbr_deleted_files = se_clearProductCache();
        echo '<span class="badge rounded-pill text-bg-success alert-auto-close">'.$icon['check'].' ('.$nbr_deleted_files.')</span>';
        exit;
    }
}