<?php

/**
 * personal settings of the logged-in user in /admin/users/settings/,
 * markup in acp/templates/users/settings.twig, saved by settings-writer.php
 *
 * @var \Medoo\Medoo $db_user
 * @var array $lang
 * @var array $icon
 * @var object $twig
 */

$my_user_presets = se_get_my_presets() ?? [];

$inputs = [];

/* presets for new products */

$inputs['status'] = se_print_form_input([
    "input_name" => "preset_status",
    "input_value" => $my_user_presets['status'] ?? '',
    "label" => $lang['label_status'],
    "options" => [
        $lang['status_public'] => 'p',
        $lang['status_draft'] => 'd',
        $lang['status_ghost'] => 'g'
    ],
    "type" => "select"
]);

$inputs['product_type'] = se_print_form_input([
    "input_name" => "preset_product_type",
    "input_value" => $my_user_presets['product_type'] ?? '',
    "label" => $lang['label_shipping_mode'],
    "options" => [
        $lang['label_shipping_mode_digital'] => 'digital',
        $lang['label_shipping_mode_deliver'] => 'deliver'
    ],
    "type" => "select"
]);

/* two-factor authentication of the own account */

require_once __DIR__.'/twofactor-card.php';
$my_user = $db_user->get("se_user", "*", ["user_id" => (int) $_SESSION['user_id']]);

echo $twig->render('users/settings.twig', [
    'title' => $lang['nav_btn_user'].' / '.$lang['nav_btn_settings'].' / '.$_SESSION['user_nick'],
    'title_icon' => $icon['users'],
    'writer_uri' => '/admin-xhr/users/settings/write/',
    // titles and help texts of the sections come from the docs
    'help' => se_docs_sections('07-00-user.md', ['personal-presets', '2fa-personal-settings']),
    'inputs' => $inputs,
    'twofa_card' => se_acp_twofa_card($my_user),
    'twofa_script' => se_acp_asset_url('twofa.js')
]);
