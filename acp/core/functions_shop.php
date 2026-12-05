<?php
/**
 * prohibit unauthorized access
 */
if(basename(__FILE__) == basename($_SERVER['PHP_SELF'])){ 
	die ('<h2>Direct File Access Prohibited</h2>');
}



/**
 * get all products
 * @return mixed
 */
function se_get_all_products() {

    global $db_posts;

    $products = $db_posts->select("se_products",["id","title","product_lang"]);
    return $products;
}

function se_prepareProductData($data, $id = null) {

    global $languagePack,$se_base_url,$db_content,$db_posts;

    if(!isset($data['product_lang'])) {
        $data['product_lang'] = $languagePack;
    }

    $type = 'p';
    $releasedate = time();
    $lastedit = time();

    // all columns of se_products ($cols) - only these keys of $data become
    // variables (read again by name below), so a key can't overwrite any
    // other variable in this function (e.g. the globals $db_posts, $se_base_url)
    /** @var array<string, string> $cols replaced by install/contents/se_products.php */
    $cols = [];
    require SE_ROOT.'install/contents/se_products.php';

    // raw text once se_products is converted (the field types clean the values
    // on write, see install/contents/se_products.php), html-encoded before
    $raw = se_db_is_raw('se_products');

    if (!empty($data['context']) && $data['context'] === 'cache') {
        // generate cache files, copy data from database (a row of se_products,
        // see se_rebuild_all_product_cache() - its "id" sets $id here)
        foreach ($data as $key => $val) {
            if (array_key_exists($key, $cols)) {
                $$key = $val;
            }
        }
    } else {
        // data from backend
        if (isset($data['title']) && is_string($data['title'])) {
            $data['title'] = trim($data['title']);
        }

        // "id" never comes from the form - it is the parameter $id
        foreach ($data as $key => $val) {
            if (is_string($val) && $key !== 'id' && array_key_exists($key, $cols)) {
                $$key = $raw ? $val : @htmlspecialchars($val, ENT_QUOTES);
            }
        }

        // uuid is not part of the form - every column below is written from
        // a same-named variable, so without this every save would store an
        // empty uuid. Keep the existing one on update (or generate one if it
        // was lost earlier), generate a new one for new products/variants.
        // Set after the loop above, so a posted "uuid" can't override it.
        $uuid = '';
        if ($id !== null) {
            $uuid = (string) $db_posts->get("se_products", "uuid", ["id" => (int) $id]);
        }
        if ($uuid === '') {
            $uuid = se_generate_uuid();
        }

        $addon_string = se_encode_addon_values($data['addon_values'] ?? null);

        // images
        $images = '';
        if(isset($data['picker_0'])) {
            $product_images_string = implode("<->", $data['picker_0']);
            $product_images_string = "<->$product_images_string<->";
            $images = $product_images_string;
        }

        $product_accessories = '';
        if(isset($data['picker_1'])) {
            $product_accessories = json_encode($data['picker_1'],JSON_FORCE_OBJECT);
        }
        $product_related = '';
        if(isset($data['picker_2'])) {
            $product_related = json_encode($data['picker_2'], JSON_FORCE_OBJECT);
        }
        $product_addons = '';
        if(isset($data['picker_3'])) {
            $product_addons = json_encode($data['picker_3'], JSON_FORCE_OBJECT);
        }
        $product_requires = '';
        if(isset($data['picker_4'])) {
            $product_requires = json_encode($data['picker_4'], JSON_FORCE_OBJECT);
        }

        $product_options = json_encode($data['option_keys'],JSON_FORCE_OBJECT);
        $filter = json_encode($data['product_filter'],JSON_FORCE_OBJECT);

        // assigned features (checkboxes) and their per-product text values -
        // both are arrays, so the generic htmlspecialchars loop above skips
        // them and they need to be encoded explicitly, same as the options/
        // filter fields
        $product_features = json_encode($data['product_features'] ?? [], JSON_FORCE_OBJECT);
        $product_features_values = json_encode($data['product_features_values'] ?? [], JSON_FORCE_OBJECT);

        if(isset($data['type'])) {
            $type = clean_filename($data['type']);
        }

        $priority = (int) $data['priority'];
        $product_variant_type = (int) $data['product_variant_type'];

        // translation url
        $translation_urls = '';
        if(is_array($data['translation_url'] ?? null)) {
            $t_urls = [];
            foreach($data['translation_url'] as $k => $v) {
                $t_urls[$k] = se_clean_permalink($v);
            }
            $translation_urls = json_encode($t_urls,JSON_UNESCAPED_UNICODE);
        }

        $clean_title = clean_filename($data['title']);

        if($data['slug'] == "") {
            $slug = $clean_title.'/';
        } else {
            $slug = se_clean_permalink($data['slug']);
        }

        $categories = '';
        if(isset($data['categories'])) {
            $categories = implode("<->", (array) $data['categories']);
        }

        // prices
        $product_price_net = se_sanitize_price($data['product_price_net']);
        $product_price_manufacturer = se_sanitize_price($data['product_price_manufacturer']);

        // labels - empty if none is checked (unchecked checkboxes aren't sent)
        $labels = '';
        if(isset($data['labels'])) {
            $labels = implode(",", (array) $data['labels']);
        }

        // fixed?
        $fixed = 2;
        if(isset($data['fixed']) AND $data['fixed'] == 'fixed') {
            $fixed = 1;
        }

        $priority = (int) $data['priority'];

        // stock mode
        $product_stock_mode = 2;
        if(isset($data['product_ignore_stock']) AND $data['product_ignore_stock'] == 1) {
            // ignore stock
            $product_stock_mode = 1;
        }

        // addon-only: product can only be booked as an addon, not on its own
        $product_addon_only = 2;
        if(isset($data['product_addon_only']) AND $data['product_addon_only'] == 1) {
            $product_addon_only = 1;
        }

        $product_order_quantity_min = (int) $data['product_order_quantity_min'];
        $product_order_quantity_max = (int) $data['product_order_quantity_max'];

        // metas
        $meta_title = $data['meta_title'] ?: $data['title'];
        $meta_description = $data['meta_description'] ?: strip_tags($data['teaser']);
        if ($raw && $data['meta_description'] == '') {
            // the teaser is HTML: its plain text, entities included (&amp; -> &)
            $meta_description = html_entity_decode($meta_description, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        }

        // snippet id, "no_specification" from the form is 0 (readers cast to int)
        $product_delivery_time = (int) ($data['product_delivery_time'] ?? 0);
        $lastedit_from = $_SESSION['user_nick'];
    }



    if(isset($data['save_variant'])) {
        $type = 'v';
        $modus = 'save_variant';
        $parent_id = (int) $data['save_variant'];
    }

    if (isset($data['file_attachment_user']) && $data['file_attachment_user'] == '2'){
        $file_attachment_user = 2;
    } else {
        $file_attachment_user = 1;
    }


    if($data['date'] != "") {
        if (ctype_digit($data['date'])) {
            $date = (int) $data['date'];
        } else {
            $date = strtotime($data['date']);
        }
    }

    if(($date ?? '') == '') {
        $date = time();
    }

    if($data['releasedate'] != "") {
        if (ctype_digit($data['releasedate'])) {
            $releasedate = (int) $data['releasedate'];
        } else {
            $releasedate = strtotime($data['releasedate']);
        }
    }

    // no scheduled releases for products - a future date would hide the
    // product in the frontend, which is too easy to get wrong in a shop
    if($releasedate == '' || $releasedate > time()) {
        $releasedate = time();
    }



    if($data['main_catalog_slug'] == "default") {
        //get a target page by page_type_of_use and language
        $main_catalog_slug = $db_content->get("se_pages", "page_permalink", [
            "AND" => [
                "page_type_of_use" => "display_product",
                "page_language" => $data['product_lang']
            ]
        ]);
        // if we have no page for display_products, find another catalog page
        if(empty($main_catalog_slug)) {
            $main_catalog_slug = $db_content->get("se_pages", "page_permalink", [
                "AND" => [
                    "page_posts_types[~]" => "p",
                    "page_language" => $data['product_lang']
                ]
            ]);
        }
    } else {
        $main_catalog_slug = se_clean_permalink($data['main_catalog_slug']);
    }

    if(is_numeric($id)) {
        // @phpstan-ignore variable.undefined (set from $data by the $$key loop above)
        $filename = str_replace("/", "", $slug) . '-' . $id . '.html';
        // rss url
        if ($data['rss_url'] == "") {
            $rss_url = $se_base_url . $main_catalog_slug . $filename;
        }
    }

    // canonical url: keep an explicit value if one was set (backend form,
    // or an already-populated row when rebuilding the cache); otherwise
    // build it once here from main_catalog_slug + slug. This used to be
    // recomputed on every frontend request (see app/handlers/products-display.php),
    // but main_catalog_slug above is already resolved to a concrete catalog
    // page, so there's no reason to redo that work on every page view.
    // Variants ignore their own value and always inherit their parent's
    // canonical url on the frontend, same as before.
    $product_canonical_url = trim($product_canonical_url ?? '');
    if ($product_canonical_url === '') {
        // @phpstan-ignore variable.undefined (set from $data by the $$key loop above)
        $product_canonical_url = $se_base_url . $main_catalog_slug . $slug;
    }

    // encode form input only - rows from the database (cache context) are
    // already encoded, encoding them again stored "&amp;uuml;" in the cache
    if (($data['context'] ?? '') !== 'cache') {
        if ($raw) {
            // @phpstan-ignore variable.undefined (set from $data by the $$key loop above)
            $meta_title = se_clean_text($meta_title);
            // @phpstan-ignore variable.undefined (set from $data by the $$key loop above)
            $meta_description = se_clean_text($meta_description);
            $product_variant_color = se_clean_text($data['product_variant_color']);
        } else {
            // @phpstan-ignore variable.undefined (set from $data by the $$key loop above)
            $meta_title = se_return_clean_value($meta_title);
            // @phpstan-ignore variable.undefined (set from $data by the $$key loop above)
            $meta_description = se_return_clean_value($meta_description);
            $product_variant_color = se_return_clean_value($data['product_variant_color']);
        }
    }

    // variants title and description
    if($data['product_variant_title'] == '') {
        $product_variant_title = $data['title'];
    }
    if($data['product_variant_description'] == '') {
        // @phpstan-ignore variable.undefined (set from $data by the $$key loop above)
        $product_variant_description = $meta_description;
    }

    // volume discounts
    if(isset($data['product_vd_amount'])) {
        $cnt_vd_prices = count($data['product_vd_amount']);
        $vd_price = [];
        for($i=0;$i<$cnt_vd_prices;$i++) {

            if($data['product_vd_amount'][$i] == '') {
                continue;
            }

            $vd_price[] = [
                'amount' => (int) $data['product_vd_amount'][$i],
                'price' => se_sanitize_price($data['product_vd_price'][$i])
            ];

        }
        $product_price_volume_discount = json_encode($vd_price,JSON_FORCE_OBJECT);
    }

    // columns that were never set above - not part of the form, e.g. the
    // counters hits/file_attachment_hits or notes - keep their stored value
    // on an update instead of being emptied with every save
    $assigned_vars = get_defined_vars();
    $stored_product = [];
    if ($id !== null && is_numeric($id)) {
        $stored_product = $db_posts->get("se_products", "*", ["id" => (int) $id]) ?: [];
    }

    // build SQL string from all $cols (loaded above) -> f.e. "releasedate" => $releasedate,
    $inputs = [];
    foreach($cols as $k => $v) {
        if($k == 'id') {continue;}
        if (!array_key_exists($k, $assigned_vars) && array_key_exists($k, $stored_product)) {
            $value = $stored_product[$k];
        } else {
            $value = $$k;
        }
        $inputs[$k] = "$value";
    }

    return $inputs;

}

/**
 * @param $id
 * @param $data
 * @param $updateSlugMap
 * @return void
 */
function se_updateProductCache($id, $data, $updateSlugMap = true) {
    if($id == '' OR $data['product_lang'] == '') {
        return; // we need the id and lang
    }
    if($data['status'] == '2' OR $data['product_lang'] == '') {
        return; // no cache for drafts
    }
    $file = se_getProductCachePath($id, $data['product_lang']);
    $data['id'] = $id;
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    if ($updateSlugMap) {
        se_updateSlugMap($data['product_lang']);
    }
}

/**
 * remove the cache files of deleted products and rebuild the affected slug maps
 *
 * @param array $products list of ['id' => ..., 'product_lang' => ...]
 */
function se_deleteProductCache(array $products): void {
    $langs = [];
    foreach ($products as $product) {
        if ($product['product_lang'] == '') {
            continue;
        }
        $file = se_getProductCachePath($product['id'], $product['product_lang']);
        if (is_file($file)) {
            unlink($file);
        }
        $langs[$product['product_lang']] = true;
    }

    foreach (array_keys($langs) as $lang) {
        se_updateSlugMap($lang);
    }
}

function se_updateSlugMap($lang) {
    global $db_posts;

    if (!is_dir(SE_CONTENT . '/cache/products')) {
        mkdir(SE_CONTENT . '/cache/products', SE_DIR_PERMISSIONS, true);
    }

    $products = $db_posts->select("se_products", ["id","slug"], ["product_lang" => $lang]);

    $data = [];

    foreach($products as $product) {
        $url = $product['slug'];
        if (!isset($data[$url])) {
            $data[$url] = [];
        }
        $data[$url][] = $product['id']; // IDs sammeln
    }

    $file = SE_CONTENT . '/cache/products/slug-map-'.$lang.'.json';
    file_put_contents($file, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

/**
 * rebuild the cache files (+ slug maps) for all published/hidden products
 * called from the products overview ("update" action) and from the
 * dashboard's central cache management tab
 */
function se_rebuild_all_product_cache() {
    global $db_posts;

    $products = $db_posts->select("se_products", "*", [
        "status" => ['1', '3']
    ]);
    foreach ($products as $product) {
        $product['context'] = 'cache';
        $prepared = se_prepareProductData($product);
        se_updateProductCache($product['id'], $prepared);
    }
}

/**
 * @return int number of deleted files
 */
function se_clearProductCache() {

    $cacheDir = SE_CONTENT . '/cache/products/';
    if (!is_dir($cacheDir)) {
        return 0;
    }

    $count = 0;

    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($cacheDir, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::CHILD_FIRST
    );

    foreach ($iterator as $file) {
        if ($file->isFile() && $file->getExtension() === 'json') {
            unlink($file->getPathname());
            $count++;
        }
    }

    return $count;
}
