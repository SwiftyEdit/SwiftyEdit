<?php

/**
 * Personal settings of the logged-in user (/admin-xhr/users/settings/write/).
 * Open to every backend user (see se_acp_xhr_permission()) - only actions
 * on the own account belong here, managing other users stays in
 * data-writer.php behind drm_acp_user.
 *
 * @var object $db_user
 * @var array $lang
 */

require_once __DIR__.'/twofactor-card.php';

$my_user_id = (int) $_SESSION['user_id'];

// presets (moved here from data-writer.php) - merged into the stored ones,
// which also hold flags like hide_2fa_notice (see below)
// the section form (components/settings/section.twig) answers with a toast
if(($_POST['save_settings'] ?? '') === 'presets') {

    $save_presets = se_get_my_presets() ?? [];
    // only known values, anything else means "no preset"
    $status = (string) ($_POST['preset_status'] ?? '');
    $product_type = (string) ($_POST['preset_product_type'] ?? '');
    $save_presets['status'] = in_array($status, ['p', 'd', 'g'], true) ? $status : '';
    $save_presets['product_type'] = in_array($product_type, ['digital', 'deliver'], true) ? $product_type : '';

    $db_user->update("se_user",[
        "user_acp_settings" => json_encode($save_presets)
    ],[
        "user_id" => $my_user_id
    ]);
    show_toast($lang['msg_success_db_changed'], 'success');
    exit;
}

// hide the dashboard notice "two-factor authentication is not enabled"
if(isset($_POST['hide_2fa_notice'])) {

    $save_presets = se_get_my_presets() ?? [];
    $save_presets['hide_2fa_notice'] = true;

    $db_user->update("se_user",[
        "user_acp_settings" => json_encode($save_presets)
    ],[
        "user_id" => $my_user_id
    ]);
    exit;
}

// mark or unmark a plugin as favorite (star in /admin/addons/) - personal,
// so it needs no addon rights; only installed plugins are accepted
if(isset($_POST['toggle_fav_plugin'])) {

    $plugin = (string) $_POST['toggle_fav_plugin'];
    if(!array_key_exists($plugin, se_get_all_addons())) {
        exit;
    }

    $favorites = se_get_my_favorite_plugins();
    if(in_array($plugin, $favorites, true)) {
        $favorites = array_values(array_diff($favorites, [$plugin]));
    } else {
        $favorites[] = $plugin;
    }

    $save_presets = se_get_my_presets() ?? [];
    $save_presets['fav_plugins'] = $favorites;

    $db_user->update("se_user",[
        "user_acp_settings" => json_encode($save_presets)
    ],[
        "user_id" => $my_user_id
    ]);

    // reloads the plugin list, favorites move to the top
    header("HX-Trigger: update_plugins_list");
    exit;
}

/**
 * two-factor authentication - every action answers with the whole card
 */
$twofa_actions = ['twofa_choose', 'twofa_back', 'twofa_setup_send', 'twofa_setup_verify', 'twofa_send', 'twofa_new_recovery', 'twofa_reconfigure', 'twofa_disable', 'twofa_revoke', 'twofa_revoke_all'];
if(array_intersect($twofa_actions, array_keys($_POST)) === []) {
    exit;
}

$my_user = $db_user->get("se_user", "*", ["user_id" => $my_user_id]);

// protected accounts ($se_protected_accounts) can't change their 2FA - the
// card only shows the notice (see se_acp_twofa_card())
if(se_is_protected_account((string) $my_user['user_nick'])) {
    unset($_SESSION['2fa_setup']);
    echo se_acp_twofa_card($my_user);
    exit;
}

$alerts = [];
$recovery_codes = [];
$code_input = is_string($_POST['twofa_code'] ?? null) ? $_POST['twofa_code'] : '';

// setup: choose the method / go back to the choice
if(isset($_POST['twofa_choose']) && $my_user['user_2fa_method'] === '' && in_array($_POST['twofa_choose'], ['mail', 'totp'], true)) {
    $_SESSION['2fa_setup'] = ['method' => $_POST['twofa_choose']];
    if($_POST['twofa_choose'] === 'totp') {
        // the key only goes to the database once the first code from the app matches
        $_SESSION['2fa_setup']['secret'] = se_2fa_new_totp_secret();
    }
}
if(isset($_POST['twofa_back'])) {
    unset($_SESSION['2fa_setup']);
}

// remove trusted devices of the own account - only ever asks for a code again
if(isset($_POST['twofa_revoke']) && is_numeric($_POST['twofa_revoke'])) {
    se_2fa_revoke_devices($my_user_id, (int) $_POST['twofa_revoke']);
    $alerts[] = ['success', $lang['account_2fa_msg_revoked']];
}
if(isset($_POST['twofa_revoke_all'])) {
    se_2fa_revoke_devices($my_user_id);
    $alerts[] = ['success', $lang['account_2fa_msg_revoked']];
}

// send a code - for the setup, or to confirm a change
if(isset($_POST['twofa_setup_send']) || isset($_POST['twofa_send'])) {
    $send_result = se_2fa_send_mail_code($my_user);
    if($send_result === 'sent') {
        $alerts[] = ['success', $lang['login_2fa_msg_sent']];
    } elseif($send_result === 'wait') {
        $alerts[] = ['info', $lang['login_2fa_msg_wait']];
    } else {
        $alerts[] = ['danger', $lang['login_2fa_msg_send_failed']];
    }
}

// finish the setup with the code from the mail or the app
if(isset($_POST['twofa_setup_verify']) && $my_user['user_2fa_method'] === '') {

    $setup_method = $_SESSION['2fa_setup']['method'] ?? (se_2fa_app_available() ? '' : 'mail');
    $totp_step = false;

    if(se_2fa_throttled()) {
        $alerts[] = ['danger', $lang['login_2fa_msg_too_many']];
    } elseif($setup_method === 'mail' && se_2fa_check_mail_code($my_user, $code_input)) {
        $recovery_codes = se_2fa_save_setup($my_user, 'mail');
    } elseif($setup_method === 'totp' && ($totp_step = se_2fa_totp_match($_SESSION['2fa_setup']['secret'] ?? '', $code_input)) !== false) {
        $recovery_codes = se_2fa_save_setup($my_user, 'totp', $_SESSION['2fa_setup']['secret'], $totp_step);
    } else {
        se_rate_limit_add('2fa', 900);
        $alerts[] = ['danger', $lang['login_2fa_msg_wrong_code']];
    }

    if($recovery_codes !== []) {
        unset($_SESSION['2fa_setup']);
        $alerts[] = ['success', $lang['account_2fa_msg_set_up']];
    }
}

// changes of an existing setup - password and a code (or recovery code) required
if((isset($_POST['twofa_new_recovery']) || isset($_POST['twofa_reconfigure']) || isset($_POST['twofa_disable'])) && $my_user['user_2fa_method'] !== '') {

    $password = is_string($_POST['twofa_psw'] ?? null) ? $_POST['twofa_psw'] : '';

    if(se_2fa_throttled()) {
        $alerts[] = ['danger', $lang['login_2fa_msg_too_many']];
    } elseif(!password_verify($password, (string) $my_user['user_psw_hash'])) {
        se_rate_limit_add('2fa', 900);
        $alerts[] = ['danger', $lang['account_2fa_msg_wrong_password']];
    // while the emergency switch is active for this user (no access to any
    // code), the password alone is enough to set 2FA up again
    } elseif(!se_2fa_bypass_active((string) $my_user['user_nick']) && !se_2fa_check_input($my_user, $code_input)) {
        se_rate_limit_add('2fa', 900);
        $alerts[] = ['danger', $lang['login_2fa_msg_wrong_code']];

    } elseif(isset($_POST['twofa_new_recovery'])) {
        $recovery_codes = se_2fa_renew_recovery_codes($my_user);
        $alerts[] = ['success', $lang['account_2fa_msg_new_recovery']];

    } elseif(isset($_POST['twofa_reconfigure'])) {
        // also while 2FA is required: the current session stays valid, and if
        // the new setup isn't finished, the next login starts it again
        se_2fa_reset($my_user_id, $my_user['user_nick']);
        unset($_SESSION['2fa_setup']);
        $alerts[] = ['info', $lang['account_2fa_msg_reconfigure']];

    } elseif(($se_2fa_required ?? false) !== true) {
        // disabling is only possible while 2FA is not required for the site
        se_2fa_reset($my_user_id, $my_user['user_nick']);
        $alerts[] = ['success', $lang['account_2fa_msg_disabled']];
    }
}

$my_user = $db_user->get("se_user", "*", ["user_id" => $my_user_id]);
echo se_acp_twofa_card($my_user, $alerts, $recovery_codes);
