<?php

/**
 * SwiftyEdit frontend
 * display product from se_products
 *
 * @var integer $get_product_id is set in core/products.php
 * @var string $mod_slug is set in core/products.php
 * @var array $product_data product it's data
 *
 * global variables
 * @var object $db_content medoo database object
 * @var object $smarty smarty templates
 * @var string $languagePack de | en ...
 * @var array $lang translations
 * @var string $swifty_slug query
 * @var array $se_settings global preferences
 * @var string $se_base_url the base url
 * @var array $page_contents
 * @var array $cached_url_data
 * @var string $cache_id smarty cache id (app/smarty.php)
 *
 * products.php only includes this file with a product - otherwise it sends a 404
 */
$productActions = [];

$product_data = se_apply_frontend_filters('product.display.before', $product_data, [
    'product'    => $product_data,
    'product_id' => $product_data['id'] ?? null,
    'user'       => $currentUser ?? null,
]);

$productActions = se_apply_frontend_filters('product.display.actions', $productActions, [
    'product_id' => $product_data['id'] ?? null,
    'product'    => $product_data,
    'user'       => $currentUser ?? null,
]);

$smarty->assign('product_plugin_actions', $productActions);

/* extra content block below the product description - e.g. a reviews
   plugin's rating summary/list/form. Each callback appends its own HTML,
   unlike product.display.actions there's no typed entry format to render. */
$productPluginContent = se_apply_frontend_filters('product.display.content', '', [
    'product_id' => $product_data['id'] ?? null,
    'product'    => $product_data,
    'user'       => $currentUser ?? null,
]);
$smarty->assign('product_plugin_content', $productPluginContent);

/* "add to wishlist" button - a core feature, not a plugin action, so it's
   computed directly here (same pattern as products-list.php) instead of
   going through the product.display.actions plugin filter above */
$wishlist_product_id = (int) ($product_data['id'] ?? 0);
$show_wishlist_button = ($se_settings['wishlist_enabled'] ?? 0) == 1 && $wishlist_product_id > 0;
$smarty->assign('show_wishlist_button', $show_wishlist_button);

if ($show_wishlist_button) {
    $wishlist_logged_in = ($_SESSION['user_nick'] ?? '') !== '';
    $smarty->assign('wishlist_logged_in', $wishlist_logged_in);

    if ($wishlist_logged_in) {
        $smarty->assign('wishlist_already_saved', se_product_in_any_wishlist((int) $_SESSION['user_id'], $wishlist_product_id));
    } else {
        $wishlist_login_page = se_get_type_of_use_pages('profile');
        $smarty->assign('wishlist_login_uri', '/' . ($wishlist_login_page['page_permalink'] ?? ''));
    }
}

$hits = (int) $product_data['hits'];
se_increase_product_hits($get_product_id);

/* tags */
$tags = se_get_content_tags('product', (int) $get_product_id);
$content_tags = array();
foreach ($tags as $tag) {
    $tag_href = se_get_tagged_page_url($tag['tag_name_clean'], $page_contents['page_language'])
        ?? ('/' . $swifty_slug . $mod_slug . '?tag=' . urlencode($tag['tag_name_clean']));
    $content_tags[] = array(
        "tag_href" => $tag_href,
        "tag_title" => se_tag_name_for_theme($tag)
    );
}
$smarty->assign('content_tags', $content_tags);

// canonical link: stored on the product itself (auto-built from
// main_catalog_slug + slug at save time unless the admin set an explicit
// override) - see se_prepareProductData() in acp/core/functions_shop.php.
$smarty->assign('page_canonical_url', $product_data['product_canonical_url'] ?? '');

// get price from price groups or from products data
if($product_data['product_price_group'] != '' AND $product_data['product_price_group'] != 'null') {
    $price_data = se_get_price_group_data($product_data['product_price_group']);
    $product_tax = $price_data['tax'];
    $product_price_net = $price_data['price_net'];
    $product_volume_discounts_json = $price_data['price_volume_discount'];
} else {
    $product_tax = $product_data['product_tax'];
    $product_price_net = $product_data['product_price_net'];
    $product_volume_discounts_json = $product_data['product_price_volume_discount'];
}

if($product_tax == '1') {
    $tax = $se_settings['posts_products_default_tax'];
} else if($product_tax == '2') {
    $tax = $se_settings['posts_products_tax_alt1'];
} else {
    $tax = $se_settings['posts_products_tax_alt2'];
}

$post_prices = se_posts_calc_price($product_price_net,$tax);
$post_price_net = $post_prices['net'];
$post_price_gross = $post_prices['gross'];

if ($se_settings['posts_price_mode'] == 1) {
    // gross prices
    $product_price_tag = $post_price_gross;
    $product_tax_label = $lang['price_tag_label_gross'];
} else if($se_settings['posts_price_mode'] == 2) {
    // gross and net prices
    $product_price_tag = $post_price_net. '/'. $post_price_gross;
    $product_tax_label = $lang['label_net']. ' / '. $lang['label_gross'];
} else {
    // net only (b2b mode)
    $product_price_tag = $post_price_net;
    $product_tax_label = $lang['price_tag_label_net'];
}


/* volume discounts */
if($product_volume_discounts_json != '') {
    $product_volume_discounts = json_decode($product_volume_discounts_json,true);
    $smarty->assign('label_prices_discount', $lang['label_prices_discount']);

    // calculate gross prices
    $show_volume_discounts = array();
    foreach((array) $product_volume_discounts as $k => $v) {
        $vd_price = se_posts_calc_price($v['price'],$tax);
        $show_volume_discounts[$k]['amount'] = $v['amount'];
        $show_volume_discounts[$k]['price_net'] = $vd_price['net'];
        $show_volume_discounts[$k]['price_gross'] = $vd_price['gross'];
    }
    $smarty->assign('show_volume_discounts', $show_volume_discounts);
}


/* placeholders for snippets used on this product page, e.g. {sku} */
se_set_snippet_var('sku', $product_data['product_number'] ?? '');
se_set_snippet_var('page_title', ($product_data['meta_title'] ?? '') != '' ? $product_data['meta_title'] : ($product_data['title'] ?? ''));

$teaser = text_parser(htmlspecialchars_decode($product_data['teaser']));
$text = text_parser(htmlspecialchars_decode($product_data['text']));
$text_scope_of_delivery = text_parser(htmlspecialchars_decode($product_data['text_scope_of_delivery']));

if($product_data['text_label'] != '') {
    $text_label = text_parser(htmlspecialchars_decode($product_data['text_label']));
} else {
    $text_label = $lang['label_product_description'];
}

if($product_data['product_features_label'] != '') {
    $label_product_features = text_parser(htmlspecialchars_decode($product_data['product_features_label']));
} else {
    $label_product_features = $lang['label_product_features'];
}

/* additional text sections 1-5 */

for($i=1;$i<6;$i++) {
    $key_text = 'text_additional'.$i;
    $key_label = 'text_additional'.$i.'_label';

    $smarty->assign($key_label, text_parser(htmlspecialchars_decode($product_data[$key_label] ?? '')));
    $smarty->assign($key_text, text_parser(htmlspecialchars_decode($product_data[$key_text] ?? '')));
}

$product_images = explode("<->", $product_data['images']);
$product_images = array_filter($product_images); /* remove empty elements */

$product_datetimeformat = $se_settings['dateformat'].' '.$se_settings['timeformat'];

$post_releasedate = date("$product_datetimeformat",$product_data['releasedate']);
$post_releasedate_year = date('Y',$product_data['releasedate']);
$post_releasedate_month = date('m',$product_data['releasedate']);
$post_releasedate_day = date('d',$product_data['releasedate']);
$post_releasedate_time = date('H:i:s',$product_data['releasedate']);

$post_lastedit = date('Y-m-d H:i',$product_data['lastedit']);
$post_lastedit_from = $product_data['lastedit_from'];



/* entry date */
$entrydate_year = date('Y',$product_data['date']);


/* images */

$show_images = array();
if(count($product_images) > 0) {
    foreach($product_images as $image) {
        $show_images[] = se_get_images_data($image,'data=array');
    }

    if($show_images[0]['media_file'] == "") {
        /* fallback if there are no informations in database - maybe if we have more than one language */
        $show_images[0]['media_file'] = reset($product_images);
    }

    /* replace img src with absolute path */
    $cnt_images = count($show_images);
    for($i=0;$i<$cnt_images;$i++) {
        $show_images[$i]['media_file'] =  str_replace('../images/','/images/',$show_images[$i]['media_file']);
        $show_images[$i]['media_thumb'] = str_replace('../images_tmb/','/images_tmb/',$show_images[$i]['media_thumb']);
    }
}

$first_product_img_src = '';
$first_product_img_alt = '';
$first_product_img_title = '';
$first_product_img_caption = '';
if(($show_images[0]['media_file'] ?? '') != "") {
    $first_product_img_src = $show_images[0]['media_file'];
    $first_product_img_alt = $show_images[0]['media_alt'];
    $first_product_img_title = $show_images[0]['media_title'];
    $first_product_img_caption = $show_images[0]['media_text'];
}
$first_product_image = $first_product_img_src;


/* vote up or down this post */
if($product_data['votings'] == 2 || $product_data['votings'] == 3) {
    $show_voting = true;
    $voter_data = false;
    $voting_type = array("upv", "dnv");
    $user_nick = (string) ($_SESSION['user_nick'] ?? '');
    if ($product_data['votings'] == 2) {
        if ($user_nick == '') {
            $voter_data = false;
        } else {
            $voter_data = se_check_user_legitimacy($product_data['id'], $user_nick, $voting_type);
        }
    }

    if ($product_data['votings'] == 3) {
        if ($user_nick == '') {
            $voter_name = se_generate_anonymous_voter();
            $voter_data = se_check_user_legitimacy($product_data['id'], $voter_name, $voting_type);
        } else {
            $voter_data = se_check_user_legitimacy($product_data['id'], $user_nick, $voting_type);
        }
    }

    if ($voter_data == true) {
        // user can vote
        $product_data['votes_status_up'] = '';
        $product_data['votes_status_dn'] = '';
    } else {
        $product_data['votes_status_up'] = 'disabled';
        $product_data['votes_status_dn'] = 'disabled';
    }


    $votes = se_get_voting_data('post', $product_data['id']);

    $product_data['votes_up'] = (int) $votes['upv'];
    $product_data['votes_dn'] = (int) $votes['dnv'];

} else {
    // display no votings
    $show_voting = false;
}


$form_action = '/'.$swifty_slug.$mod_slug;

if($se_settings['posts_products_cart'] == 1) {
    // all shopping carts are disabled - overwrite products settings
    $product_data['product_cart_mode'] = 2;
}

if($product_data['product_order_quantity_min'] == '') {
    $input_min_quantity = '';
} else {
    $input_min_quantity = 'min="' . $product_data['product_order_quantity_min'] . '"';
    $product_data['product_amount'] = $product_data['product_order_quantity_min'];
}

if($product_data['product_order_quantity_max'] == '' OR $product_data['product_order_quantity_max'] < 1) {
    $input_max_quantity = '';
} else {
    $input_max_quantity = 'max="' . $product_data['product_order_quantity_max'] . '"';
}

$smarty->assign('product_price_tag', $product_price_tag);
$smarty->assign('product_tax_label', $product_tax_label);
$smarty->assign('product_price_gross', $post_price_gross);
$smarty->assign('product_price_net', $post_price_net);
$smarty->assign('product_price_tax', $tax);
$smarty->assign('product_currency', $product_data['product_currency']);

/* addon-only products cannot be added to the cart on their own */
$is_addon_only = (($product_data['product_addon_only'] ?? '2') == 1);
$smarty->assign('is_addon_only', $is_addon_only);
$smarty->assign('product_addon_only_note', $lang['msg_product_addon_only'] ?? 'Dieses Produkt ist nur als Zusatzoption zu einem anderen Produkt buchbar.');
$smarty->assign('product_unit', $product_data['product_unit']);
$smarty->assign('product_amount', $product_data['product_amount']);
$smarty->assign('product_order_quantity_max', $input_max_quantity);
$smarty->assign('product_order_quantity_min', $input_min_quantity);
$smarty->assign('product_price_label', $product_data['product_price_label']);
$smarty->assign('product_price_tag_label_gross', $lang['price_tag_label_gross']);
$smarty->assign('product_price_tag_label_net', $lang['price_tag_label_net']);

if($product_data['product_textlib_content'] != 'no_snippet' AND $product_data['product_textlib_content'] != '') {
    $product_snippet_content = se_get_snippet($product_data['product_textlib_content'],$languagePack,'all');
    $smarty->assign('product_snippet_text', $product_snippet_content['snippet_content']);
    $smarty->assign('product_snippet_title', $product_snippet_content['snippet_title']);
}

if($product_data['product_textlib_price'] != 'no_snippet' AND $product_data['product_textlib_price'] != '') {
    $product_snippet_price = se_get_snippet($product_data['product_textlib_price'],$languagePack,'all');
    $smarty->assign('label_prices_snippet', $lang['label_prices_snippet']);
    $smarty->assign('product_snippet_price', $product_snippet_price['snippet_content']);
}


$escape_option_values = static function (?string $json): array {
    $decoded = json_decode((string) $json, true);
    if (!is_array($decoded)) {
        return [];
    }
    return array_map(
        static fn($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'),
        $decoded
    );
};

/* product options */
$product_options = json_decode($product_data['product_options'] ?? '',true);
if(is_array($product_options)) {
    $get_options = se_get_posts_options($product_options);

    $select_options = array();
    foreach($get_options as $option) {
        $select_options[] = [
            "title" => $option['snippet_title'],
            "values" => $escape_option_values($option['snippet_content'] ?? null)
        ];

    }

    $smarty->assign('select_options', $select_options);
}

/* product addons (bookable options with their own price) */
$product_addons = json_decode($product_data['product_addons'] ?? '',true);
$product_addons = is_array($product_addons) ? array_map('intval', array_values($product_addons)) : [];

// required products that are booked as an add-on (see se_get_required_addon_ids())
// are listed here as well - marked as required, never pre-checked
$required_addon_ids = se_get_required_addon_ids($product_data);
foreach($required_addon_ids as $required_addon_id) {
    if(!in_array($required_addon_id, $product_addons, true)) {
        $product_addons[] = $required_addon_id;
    }
}

if(!empty($product_addons)) {
    $select_addons = array();
    foreach($product_addons as $addon_id) {

        $addon_data = se_get_product_data((int) $addon_id);
        if(empty($addon_data)) { continue; }

        // get price from price groups or from products data
        if($addon_data['product_price_group'] != '' AND $addon_data['product_price_group'] != 'null') {
            $addon_price_data = se_get_price_group_data($addon_data['product_price_group']);
            $addon_product_tax = $addon_price_data['tax'];
            $addon_price_net = $addon_price_data['price_net'];
        } else {
            $addon_product_tax = $addon_data['product_tax'];
            $addon_price_net = $addon_data['product_price_net'];
        }

        if($addon_product_tax == '1') {
            $addon_tax = $se_settings['posts_products_default_tax'];
        } else if($addon_product_tax == '2') {
            $addon_tax = $se_settings['posts_products_tax_alt1'];
        } else {
            $addon_tax = $se_settings['posts_products_tax_alt2'];
        }

        $addon_prices = se_posts_calc_price($addon_price_net,$addon_tax);

        $addon_amount = $addon_data['product_amount'];
        $addon_unit = $addon_data['product_unit'];

        if ($se_settings['posts_price_mode'] == 1) {
            $addon_price_tag = $addon_prices['gross'];
        } else if($se_settings['posts_price_mode'] == 2) {
            $addon_price_tag = $addon_prices['net'].' / '.$addon_prices['gross'];
        } else {
            $addon_price_tag = $addon_prices['net'];
        }

        $addon_images = explode("<->", $addon_data['images']);
        $filtered = array_filter($addon_images);
        $addon_thumb_src = reset($filtered);

        if (!empty($addon_data['main_catalog_slug']) && $addon_data['main_catalog_slug'] !== 'default') {
            $addon_href = SE_INCLUDE_PATH . "/" . $addon_data['main_catalog_slug'].$addon_data['slug'];
        } else {
            // $target_page is never set on this display path - fall back to the
            // currently requested page's own slug, same as before dfc8d0e4
            $addon_href = SE_INCLUDE_PATH . "/" . $swifty_slug.$addon_data['slug'];
        }

        /* delivery time */
        $addon_delivery_time = (int) $addon_data['product_delivery_time'];
        $get_addon_delivery_text = $db_content->get("se_snippets", ["snippet_title","snippet_content"], [
            "snippet_id" => $addon_delivery_time
        ]);
        if(is_array($get_addon_delivery_text)) {
            $get_addon_delivery_text = se_snippet_legacy_row($get_addon_delivery_text);
        }

        /* the addon product's own options (e.g. size/color), same handling as the main product's */
        $addon_options = json_decode($addon_data['product_options'] ?? '', true);
        $addon_select_options = [];
        if(is_array($addon_options)) {
            $get_addon_options = se_get_posts_options($addon_options);
            foreach($get_addon_options as $addon_option) {
                $addon_select_options[] = [
                    "title" => $addon_option['snippet_title'],
                    "values" => $escape_option_values($addon_option['snippet_content'] ?? null)
                ];
            }
        }

        $select_addons[] = [
            "id" => (int) $addon_id,
            "href" => $addon_href,
            "title" => $addon_data['title'],
            "delivery_time" => $get_addon_delivery_text['snippet_title'],
            "teaser" => text_parser(htmlspecialchars_decode($addon_data['teaser'])),
            "image_src" => $addon_thumb_src,
            "price" => $addon_price_tag,
            "sku" => $addon_data['product_number'],
            "unit" => $addon_unit,
            "amount" => $addon_amount,
            "options" => $addon_select_options,
            "options_comment_label" => $addon_data['product_options_comment_label'],
            "required" => in_array((int) $addon_id, $required_addon_ids, true)
        ];
    }
    if(!empty($select_addons)) {
        $smarty->assign('select_addons', $select_addons);
        $smarty->assign(
            'product_addons_label',
            !empty($product_data['product_addons_label'])
                ? $product_data['product_addons_label']
                : $lang['label_products_addons']
        );
    }
}


$smarty->assign(
    'label_products_accessories',
    !empty($product_data['product_accessories_label'])
        ? $product_data['product_accessories_label']
        : $lang['label_products_accessories']
);

$smarty->assign(
    'label_related_products',
    !empty($product_data['product_related_label'])
        ? $product_data['product_related_label']
        : $lang['label_related_products']
);

/**
 * user file upload
 * check if item has a file upload option
 */

if($product_data['file_attachment_user'] == 2 && ($_SESSION['user_nick'] ?? '') != "") {
    $smarty->assign('file_upload_message', $lang['msg_item_needs_upload']);
}


/* product features */
$product_features = json_decode($product_data['product_features'] ?? '',true);
// without stored values array_key_exists() below would get null (TypeError)
$product_features_values = (array) json_decode($product_data['product_features_values'] ?? '',true);

if(is_array($product_features)) {
    $get_features = se_get_posts_features($product_features);
    foreach($get_features as $k => $v) {
        $array_key = $v['snippet_id'];
        if(array_key_exists($array_key, $product_features_values)) {
            /* overwrite value */
            if($product_features_values[$array_key] == '') {
                continue;
            }
            $get_features[$k]['snippet_content'] = $product_features_values[$array_key];
        }
    }
    $smarty->assign('product_features', $get_features);
    $smarty->assign('label_product_features', $label_product_features);
}

/* check for variants  */
$variants = array();
$parent_product = array();
$product_lowest_price_gross = '';

if($product_data['type'] == 'v') {
    // this product is a variant of 'parent_id'
    $variants = se_get_product_variants($product_data['parent_id']);

    $parent_product = se_get_product_data($product_data['parent_id']);

    // variants always use the main product's canonical url, ignoring
    // their own (an override on a variant would only create duplicate
    // content pointing away from the product it's a variant of)
    $smarty->assign('page_canonical_url', $parent_product['product_canonical_url'] ?? '');
    $smarty->assign('product_type', "v");

} else {
    $variants = se_get_product_variants($product_data['id']);
    $product_price_range = se_get_product_price_range((int) $product_data['id']);
    if($product_price_range !== null) {
        $lowest_post_prices = se_posts_calc_price(str_replace('.', ',', (string) $product_price_range['min']), $tax);
        // structured data of a main product carries the lowest family price
        $product_lowest_price_gross = strip_tags($lowest_post_prices['gross']);

        // the lowest price of the whole family (main product, variants,
        // volume discounts) for the theme. The core doesn't change the main
        // price tag, the theme decides where to use it - e.g. as "from"
        // price when the main product itself can't be bought.
        // $product_price_is_from: the family has more than one price.
        // Variant pages get none of this, they show the opened variant only.
        if ($se_settings['posts_price_mode'] == 1) {
            $product_lowest_price_tag = $lowest_post_prices['gross'];
        } else if ($se_settings['posts_price_mode'] == 2) {
            $product_lowest_price_tag = $lowest_post_prices['net'] . '/' . $lowest_post_prices['gross'];
        } else {
            $product_lowest_price_tag = $lowest_post_prices['net'];
        }
        $smarty->assign('product_lowest_price_tag', $product_lowest_price_tag);
        $smarty->assign('product_lowest_price_net', strip_tags($lowest_post_prices['net']));
        $smarty->assign('product_lowest_price_gross', $product_lowest_price_gross);
        $smarty->assign('product_lowest_amount', $product_price_range['amount']);
        $smarty->assign('product_lowest_unit', $product_price_range['unit']);
        $smarty->assign('product_price_is_from', $product_price_range['min'] < $product_price_range['max']);
    }
    $smarty->assign('product_type', "p");
}

$cnt_variants = count($variants);
if($cnt_variants > 1) {
    $var = array();
    foreach($variants as $k => $v) {

        $var[$k]['title'] = $v['product_variant_title'] != '' ? $v['product_variant_title'] : $v['title'];
        $var[$k]['teaser'] = $v['product_variant_description'] != '' ? $v['product_variant_description'] : $v['teaser'];

        $var[$k]['teaser'] = se_return_words_str(html_entity_decode($var[$k]['teaser']),10);
        $product_images = explode("<->",$v['images']);
        if (($product_images[1] ?? '') != "") {
            $var[$k]['image'] = str_replace('../images/', '/images/', $product_images[1]);
        } else {
            $var[$k]['image'] = '';
        }

        $product_slug = basename($v['slug']);

        // use the variant's own main_catalog_slug when it pins an explicit
        // catalog, same as addons/related/accessories above. $target_page is
        // never set on this display path - fall back to the currently
        // requested page's own slug, same as before dfc8d0e4
        if (!empty($v['main_catalog_slug']) && $v['main_catalog_slug'] !== 'default') {
            $product_catalog_base = $v['main_catalog_slug'];
        } else {
            $product_catalog_base = $swifty_slug;
        }

        if($product_data['product_variant_type'] == 2 OR ($parent_product['product_variant_type'] ?? '') == 2) {
            // link with params
            $var[$k]['product_href'] = SE_INCLUDE_PATH . "/" . $product_catalog_base . "$product_slug".'/?v=' . $v['id'];
        } else {
            // link to a page
            $var[$k]['product_href'] = SE_INCLUDE_PATH . "/" . $product_catalog_base . "$product_slug-" . $v['id'] . ".html";
        }

        $var[$k]['type'] = 'v';
        if($v['type'] == 'p') {
            // link to the main product
            $var[$k]['product_href'] = SE_INCLUDE_PATH . "/" . $product_catalog_base.$product_slug.'/';
            $var[$k]['type'] = 'p';
        }

        $var[$k]['class'] = '';
        if($v['id'] == $product_data['id']) {
            // mark this product as active
            $var[$k]['class'] = 'active';
        }

    }
    $smarty->assign('show_variants', $var);
}

/* check for related products */
if($product_data['product_related'] != '') {

    $related_products_array = (array) json_decode($product_data['product_related'],true);
    $cnt_related_products = count($related_products_array);
    $rp = array();
    for($i=0;$i<$cnt_related_products;$i++) {

        $related_product = se_get_product_data($related_products_array[$i]);
        if(empty($related_product)) { continue; }

        $rp[$i]['title'] = $related_product['title'];
        $rp[$i]['teaser'] = se_return_words_str(html_entity_decode($related_product['teaser']),10);
        $rp[$i]['product_number'] = $related_product['product_number'];
        $rp[$i]['product_currency'] = $related_product['product_currency'];
        $rp[$i]['product_unit'] = $related_product['product_unit'];
        $rp[$i]['product_amount'] = $related_product['product_amount'];

        $product_slug = basename($related_product['slug']);
        $product_images = explode("<->",$related_product['images']);
        if (($product_images[1] ?? '') != "") {
            $rp[$i]['image'] = str_replace('../images/', '/images/', $product_images[1]);
        } else {
            $rp[$i]['image'] = '';
        }
        if (!empty($related_product['main_catalog_slug']) && $related_product['main_catalog_slug'] !== 'default') {
            $rp[$i]['product_href'] = SE_INCLUDE_PATH . "/" . $related_product['main_catalog_slug'].$related_product['slug'];
        } else {
            // $target_page is never set on this display path - fall back to the
            // currently requested page's own slug, same as before dfc8d0e4
            $rp[$i]['product_href'] = SE_INCLUDE_PATH . "/" . $swifty_slug . "$product_slug-" . $related_product['id'] . ".html";
        }
    }
    $smarty->assign('show_related', $rp);
}

/* check for accessories */
if($product_data['product_accessories'] != '') {

    $products_accessories_array = (array) json_decode($product_data['product_accessories'],true);
    $cnt_products_accessories = count($products_accessories_array);
    $ap = array();
    for($i=0;$i<$cnt_products_accessories;$i++) {
        $accessories_product = se_get_product_data($products_accessories_array[$i]);
        if(empty($accessories_product)) { continue; }

        $ap[$i]['title'] = $accessories_product['title'];
        $ap[$i]['teaser'] = se_return_words_str(html_entity_decode($accessories_product['teaser']),10);
        $ap[$i]['product_number'] = $accessories_product['product_number'];
        $ap[$i]['product_currency'] = $accessories_product['product_currency'];
        $ap[$i]['product_unit'] = $accessories_product['product_unit'];
        $ap[$i]['product_amount'] = $accessories_product['product_amount'];

        $product_slug = basename($accessories_product['slug']);
        $product_images = explode("<->",$accessories_product['images']);
        if (($product_images[1] ?? '') != "") {
            $ap[$i]['image'] = str_replace('../images/', '/images/', $product_images[1]);
        } else {
            $ap[$i]['image'] = '';
        }

        if (!empty($accessories_product['main_catalog_slug']) && $accessories_product['main_catalog_slug'] !== 'default') {
            $ap[$i]['product_href'] = SE_INCLUDE_PATH . "/" . $accessories_product['main_catalog_slug'].$accessories_product['slug'];
        } else {
            // $target_page is never set on this display path - fall back to the
            // currently requested page's own slug, same as before dfc8d0e4
            $ap[$i]['product_href'] = SE_INCLUDE_PATH . "/" . $swifty_slug . "$product_slug-" . $accessories_product['id'] . ".html";
        }
    }
    $smarty->assign('show_accessories', $ap);
}

/* products needed to operate/use this product (also checked in the cart, see checkout.php) */
// required add-ons are already part of the add-on list above
$show_requires = array_values(array_filter(
    se_get_product_requirements($product_data),
    static fn($req) => !$req['as_addon']
));
if (!empty($show_requires)) {
    $smarty->assign('show_requires', $show_requires);
    $smarty->assign(
        'label_products_requires',
        !empty($product_data['product_requires_label'])
            ? $product_data['product_requires_label']
            : $lang['label_products_requires']
    );
}



if($product_data['meta_title'] == '') {
    $product_data['meta_title'] = $product_data['title'];
}

if($product_data['meta_description'] == '') {
    $product_data['meta_description'] = mb_substr(trim(strip_tags($teaser)),0,160);
}


/* delivery time */
$product_delivery_time = (int) $product_data['product_delivery_time'];
$get_delivery_text = $db_content->get("se_snippets", ["snippet_title","snippet_content","snippet_classes"], [
    "snippet_id" => $product_delivery_time
]);
// the theme gets the text fields in the stored format from before raw data storage
if(is_array($get_delivery_text)) {
    $get_delivery_text = se_snippet_legacy_row($get_delivery_text);
}


/**
 * attachments
 */

if($product_data['file_attachment'] != '') {

    $file_name = '../files'.$product_data['file_attachment'];
    $download_target = SE_PUBLIC.'/assets/files'.$product_data['file_attachment'];
    $file_data = se_get_media_data($file_name,$languagePack);

    $smarty->assign('download_title', $file_data['media_title']);
    $smarty->assign('download_text', $file_data['media_text']);
    $smarty->assign('download_credit', $file_data['media_credit']);
    $smarty->assign('download_version', $file_data['media_version']);
    $smarty->assign('download_license', $file_data['media_license']);
    $smarty->assign('attachment_filename', $file_name);
    $smarty->assign('attachment_download_url', $download_target);
}


/* start download */
if(isset($_POST['get_attachment'])) {

    $download_url = SE_PUBLIC.'/assets/files'.$product_data['file_attachment'];

    // count only real downloads - not products without (or with a missing) attachment
    if($product_data['file_attachment'] != '' && is_file($download_url)) {
        se_increase_downloads_hits($get_product_id);
        header('Content-Description: File Transfer');
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="'.basename($download_url).'"');
        header('Expires: 0');
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        header('Content-Length: ' . filesize($download_url));
        flush(); // Flush system output buffer
        readfile($download_url);
        die();
    }
}

// we need this for $structuredDataContext only
$product_data['product_price_gross'] = strip_tags($post_price_gross);
if($product_lowest_price_gross != '') {
    $product_data['product_price_gross'] = $product_lowest_price_gross;
}
$product_data['product_price_gross'] = str_replace(".","",$product_data['product_price_gross']);
$product_data['product_price_gross'] = str_replace(",",".",$product_data['product_price_gross']);

$product_data['product_img_src'] = $first_product_img_src;

$structuredDataContext = [
    'type' => 'Product',
    'data' => $product_data
];

$smarty->assign('page_title', html_entity_decode($product_data['meta_title']));
$smarty->assign('page_meta_description', html_entity_decode($product_data['meta_description']));
$smarty->assign('page_meta_keywords', html_entity_decode($product_data['tags']));
// without an image, keep the page/global thumbnail set in template-setup.php
if($first_product_image != '') {
    $page_contents['page_thumbnail'] = rtrim($se_base_url,'/').'/'.ltrim($first_product_image,'/');
    $smarty->assign('page_thumbnail', $page_contents['page_thumbnail']);
}

$smarty->assign('product_options_comment_label', $product_data['product_options_comment_label']);

$smarty->assign('votes_status_up', $product_data['votes_status_up']);
$smarty->assign('votes_status_dn', $product_data['votes_status_dn']);
$smarty->assign('votes_up', $product_data['votes_up']);
$smarty->assign('votes_dn', $product_data['votes_dn']);

$smarty->assign('show_voting', $show_voting);

/* first image */
$smarty->assign('product_img_src', $first_product_img_src);
$smarty->assign('product_img_alt', $first_product_img_alt);
$smarty->assign('product_img_title', $first_product_img_title);
$smarty->assign('product_img_caption', $first_product_img_caption);

/* all images (array) */
$smarty->assign('product_show_images', $show_images);

/* EU label of a commercial durability guarantee (Regulation (EU) 2025/1960),
   shown as a thumbnail that opens the full label */
$guarantee_label = se_shop_label_image($product_data['product_guarantee_label'] ?? '');
if ($guarantee_label !== null && $guarantee_label['alt'] === '') {
    $guarantee_label['alt'] = $lang['label_guarantee_label'];
}
$smarty->assign('product_guarantee_label', $guarantee_label);


$smarty->assign('product_id', $product_data['id']);
$smarty->assign('product_title', $product_data['title']);
$smarty->assign('product_number', $product_data['product_number']);
$smarty->assign('product_teaser', $teaser);
$smarty->assign('product_text', $text);
$smarty->assign('text_scope_of_delivery', $text_scope_of_delivery);
$smarty->assign('product_text_label', $text_label);
// same main_catalog_slug fallback as addons/related/accessories/variants above -
// $target_page is never set on this display path, only on the redirect branch
// in products.php, so relying on it here produced hrefs missing the catalog
// prefix. Fall back to the currently requested page's own slug instead, same
// as before dfc8d0e4
if (!empty($product_data['main_catalog_slug']) && $product_data['main_catalog_slug'] !== 'default') {
    $product_href_base = $product_data['main_catalog_slug'];
} else {
    $product_href_base = $swifty_slug;
}
$smarty->assign('product_href', SE_INCLUDE_PATH . '/' . $product_href_base . $product_data['slug']);


$smarty->assign('product_pricetag_mode', $product_data['product_pricetag_mode']);
$smarty->assign('product_cart_mode', $product_data['product_cart_mode']);

$smarty->assign('form_action', $form_action);
$smarty->assign('btn_add_to_cart', $lang['btn_add_to_cart']);

$smarty->assign('label_delivery_time', $lang['label_product_delivery_time']);
$smarty->assign('product_delivery_time_title', $get_delivery_text['snippet_title']);
$smarty->assign('product_delivery_time_text', $get_delivery_text['snippet_content']);
$smarty->assign('product_delivery_time_classes', $get_delivery_text['snippet_classes']);

$smarty->assign('data_source', $product_data['data_source']); // cache or database

$products_page = $smarty->fetch("products-display.tpl", $cache_id);
$smarty->assign('page_content', $products_page, true);

se_do_frontend_hook('product.display.after', [
    'product_id' => $product_data['id'] ?? null,
    'product'    => $product_data,
    'user'       => $currentUser ?? null,
]);