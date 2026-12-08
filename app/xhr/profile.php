<?php

/**
 * @var object $smarty
 * @var array $lang
 * @var object $db_user
 * @var object $db_content
 * @var string $se_base_url
 * @var array $se_settings
 */

$get_my_userdata = get_my_userdata();

// backend accounts can't change their e-mail address here - the frontend login
// has no second factor, and the address receives the 2FA codes
$mail_change_blocked = is_array($get_my_userdata) && ($get_my_userdata['user_class'] ?? '') === 'administrator';

// protected accounts ($se_protected_accounts) keep password and e-mail address
$account_protected = is_array($get_my_userdata) && se_is_protected_account((string) ($get_my_userdata['user_nick'] ?? ''));

// Assign all language variables to template
foreach($lang as $key => $val) {
    $smarty->assign("lang_$key", $val);
}
$smarty->assign('psw_requirements', se_password_requirements_text($lang));

// Assign all user data to template
if (is_array($get_my_userdata)) {
    foreach ($get_my_userdata as $key => $value) {
        $smarty->assign($key, $value ?? '', true);
    }
}

// delivery-areas
$country_options = se_get_delivery_country_options();

$smarty->assign('selected_billing_country', is_array($get_my_userdata) ? ($get_my_userdata['ba_country'] ?? '') : '');
$smarty->assign('selected_delivery_country', is_array($get_my_userdata) ? ($get_my_userdata['sa_country'] ?? '') : '');
$smarty->assign('delivery_countries_options', $country_options['delivery_countries_options']);
$smarty->assign('other_countries_options', $country_options['other_countries_options']);

// display avatar form
if(isset($_GET['avatar'])) {
    $smarty->display('profile/avatar-form.tpl');
}

// display password change form
if(isset($_GET['password'])) {
    $smarty->display('profile/change-password.tpl');
}

// display mail change form
if(isset($_GET['mail'])) {
    $smarty->assign("get_user_mail", $get_my_userdata['user_mail']);
    $smarty->assign("mail_change_blocked", $mail_change_blocked);
    $smarty->display('profile/change-mail.tpl');
}

// display address form
if(isset($_GET['address'])) {
    $smarty->display('profile/address.tpl');
}

// display guest e-mail confirmation form
if(isset($_GET['address-mail'])) {
    $smarty->assign('ba_mail', $_SESSION['guest_order_data']['ba_mail'] ?? '');
    $smarty->display('profile/address-mail.tpl');
}

// display billing address form
if(isset($_GET['address-ba'])) {
    $smarty->display('profile/address-ba.tpl');
}

// display shipping address form
if(isset($_GET['address-sa'])) {
    $smarty->display('profile/address-sa.tpl');
}

if($account_protected && (isset($_POST['change_password']) || isset($_POST['change_mail']))) {
    $smarty->assign("alert_text",$lang['msg_account_protected']);
    $smarty->display('alert/alert-danger.tpl');
    exit;
}

// change password
if(isset($_POST['change_password'])) {

    $user_psw_hash = (string) ($get_my_userdata['user_psw_hash'] ?? '');
    $new_user_psw_hash = '';
    $psw_error = $lang['msg_update_profile_error'];

    // the current password is required - a hijacked session alone must not
    // be enough to take over the account. Throttled like the login.
    $current_psw = is_string($_POST['s_psw_current'] ?? null) ? $_POST['s_psw_current'] : '';
    if(!is_numeric($_SESSION['user_id'] ?? null) || se_rate_limit_exceeded('psw-change', 10, 900) || !password_verify($current_psw, $user_psw_hash)) {
        se_rate_limit_add('psw-change', 900);
        $smarty->assign("alert_text",$lang['msg_psw_current_wrong']);
        $smarty->display('alert/alert-danger.tpl');
        exit;
    }

    $password = is_string($_POST['s_psw'] ?? null) ? $_POST['s_psw'] : '';
    $passwordRepeat = is_string($_POST['s_psw_repeat'] ?? null) ? $_POST['s_psw_repeat'] : '';
    $psw_errors = se_password_check($password, [$get_my_userdata['user_nick'] ?? '', $get_my_userdata['user_mail'] ?? '']);

    if ($password !== $passwordRepeat) {
        $psw_error = $lang['msg_register_pswrepeat_error'];
    } elseif ($psw_errors !== []) {
        $psw_error = se_password_error_text($psw_errors, $lang);
    } else {
        $new_user_psw_hash = password_hash($password, PASSWORD_DEFAULT);
    }

    if($new_user_psw_hash !== '') {
        $update_psw = $db_user->update("se_user", [
            "user_psw_hash" => $new_user_psw_hash
        ], [
            "user_id" => (int) $_SESSION['user_id']
        ]);

        if($update_psw->rowCount() == 1){
            // a new password ends the trust of all devices (2FA "trust this device")
            se_2fa_revoke_devices((int) $_SESSION['user_id']);
            // ... and all other sessions of the account - this one goes on
            se_refresh_session_fingerprint();
            $smarty->assign("alert_text",$lang['msg_update_profile']);
            $smarty->display('alert/alert-success.tpl');
            header("HX-Trigger: changed_password");
        }

    } else {
        $smarty->assign("alert_text",$psw_error);
        $smarty->display('alert/alert-danger.tpl');
    }
}

// change mail
if(isset($_POST['change_mail']) && $mail_change_blocked) {
    $smarty->assign("alert_text",$lang['msg_update_profile_mail_admin']);
    $smarty->display('alert/alert-danger.tpl');
} elseif(isset($_POST['change_mail'])) {
    $new_user_mail = '';

    // check if new mail is set and matching repeat mail
    if(isset($_POST['set_mail']) AND trim($_POST['set_mail']) !== '') {
        if($_POST['set_mail'] === $_POST['set_mail_repeat']) {
            // se_user stores raw text once it is converted
            $new_user_mail = se_db_is_raw('se_user') ? trim($_POST['set_mail']) : sanitizeUserInputs($_POST['set_mail']);
        }
    }

    // check if mail exists
    $all_registered_mails = get_all_usermail();
    foreach ($all_registered_mails as $user_mails) {
        if($new_user_mail == $user_mails['user_mail']) {
            // The address is already registered - do nothing
            $new_user_mail = '';
        }
    }

    // write in user_mail_temp and user_activationkey
    if($new_user_mail != '') {
        $user_activationkey = bin2hex(random_bytes(16));
        $update_mail = $db_user->update("se_user", [
            "user_mail_temp" => "$new_user_mail",
            "user_activationkey" => "$user_activationkey"
        ], [
            "user_id" => (int) $_SESSION['user_id']
        ]);

        if($update_mail->rowCount() == 1) {

            // send mail to the user
            $unlock_link = $se_base_url."account/?change_mail=$user_activationkey";
            $email_msg = str_replace("{USERNAME}",$get_my_userdata['user_nick'],$lang['msg_update_profile_mail_tpl']);
            $email_msg = str_replace("{EMAIL}", se_db_is_raw('se_user') ? se_esc($new_user_mail) : $new_user_mail, $email_msg);
            $email_msg = str_replace("{RESET_LINK}","$unlock_link",$email_msg);

            $mail_data = [
                'tpl' => 'mail.tpl',
                'subject' => 'E-Mail Reset / '.$se_base_url,
                'preheader' => 'E-Mail Reset / '.$se_base_url,
                'title' => 'E-Mail Reset / '.$se_base_url,
                'salutation' => "E-Mail Reset | ".$get_my_userdata['user_nick'],
                'body' => "$email_msg"
            ];

            $build_html_mail = se_build_html_file($mail_data);

            $recipient = array('name' => $get_my_userdata['user_nick'], 'mail' => $new_user_mail);
            $send_reset_mail = se_send_mail($recipient,$mail_data['subject'],$build_html_mail);


            $smarty->assign("alert_text",$lang['msg_update_profile_mail']);
            $smarty->display('alert/alert-success.tpl');
            header("HX-Trigger: changed_mail_temp");
        }

    } else {
        $smarty->assign("alert_text",$lang['msg_update_profile_mail_error']);
        $smarty->display('alert/alert-danger.tpl');
    }
}

// update address
if(isset($_POST['update_address'])) {

    // se_user stores raw text once it is converted (escaped on output)
    $address_fields = [
        'user_firstname', 'user_lastname', 'user_street', 'user_street_nbr',
        'user_zip', 'user_city', 'user_public_profile'
    ];
    $address_data = se_db_is_raw('se_user') ? se_raw_fields($address_fields) : se_sanitize_fields($address_fields);

    // registered users only - guests keep their address in the session (see below)
    $success = false;
    if(is_numeric($_SESSION['user_id'] ?? null)) {
        $update_address_data = $db_user->update("se_user", $address_data, [
            "user_id" => (int) $_SESSION['user_id']
        ]);
        $success = $update_address_data->rowCount() == 1;
    }

    if($success){
        $smarty->assign("alert_text",$lang['msg_update_profile']);
        $smarty->display('alert/alert-success.tpl');
    } else {
        $smarty->assign("alert_text",$lang['msg_update_profile_error']);
        $smarty->display('alert/alert-danger.tpl');
    }
}

// confirm guest e-mail address (guest checkout only, first step before the address forms)
if(isset($_POST['update_address_mail'])) {
    ['ba_mail' => $ba_mail, 'ba_mail_repeat' => $ba_mail_repeat] = se_sanitize_fields(['ba_mail', 'ba_mail_repeat']);

    if (is_numeric($_SESSION['user_id']) || $se_settings['posts_guest_order_enable'] != 1) {
        $success = false;
        $error_msg = $lang['msg_update_profile_error'];
    } elseif (!filter_var($ba_mail, FILTER_VALIDATE_EMAIL)) {
        $success = false;
        $error_msg = $lang['msg_invalid_mail_format'];
    } elseif ($ba_mail !== $ba_mail_repeat) {
        $success = false;
        $error_msg = $lang['msg_register_mailrepeat_error'];
    } else {
        $_SESSION['guest_order_data'] = array_merge($_SESSION['guest_order_data'] ?? [], [
            "ba_mail" => "$ba_mail"
        ]);
        $success = true;
    }

    if($success){
        // reload the cart page so it re-evaluates which step (mail vs. address form) to show next
        header("HX-Refresh: true");
    } else {
        $smarty->assign("alert_text",$error_msg);
        $smarty->display('alert/alert-danger.tpl');
    }
}

// update billing address
if(isset($_POST['update_address_ba'])) {
    $ba_fields = [
        'ba_company', 'ba_firstname', 'ba_lastname', 'ba_street', 'ba_street_nbr',
        'ba_zip', 'ba_city', 'ba_country', 'ba_tax_number', 'ba_tax_id_number'
    ];
    // guests keep html-encoded values in the session, like get_my_userdata()
    // returns them for registered users (se_user_legacy_row())
    $ba_data = se_sanitize_fields($ba_fields);

    if (is_numeric($_SESSION['user_id'])) {
        // registered user: persist to se_user, raw once the table is converted
        if (se_db_is_raw('se_user')) {
            $ba_data = se_raw_fields($ba_fields);
        }
        $update_ba_data = $db_user->update("se_user", $ba_data, [
            "user_id" => (int) $_SESSION['user_id']
        ]);
        $success = $update_ba_data->rowCount() == 1;
    } elseif ($se_settings['posts_guest_order_enable'] == 1) {
        // guest: keep the address in session for this order only
        $_SESSION['guest_order_data'] = array_merge($_SESSION['guest_order_data'] ?? [], $ba_data);
        $success = true;
    } else {
        $success = false;
    }

    if($success){
        $smarty->assign("alert_text",$lang['msg_update_profile']);
        $smarty->display('alert/alert-success.tpl');
    } else {
        $smarty->assign("alert_text",$lang['msg_update_profile_error']);
        $smarty->display('alert/alert-danger.tpl');
    }
}

// update shipping address
if(isset($_POST['update_address_sa'])) {
    $sa_fields = [
        'sa_company', 'sa_firstname', 'sa_lastname', 'sa_street', 'sa_street_nbr',
        'sa_zip', 'sa_city', 'sa_country'
    ];
    // guests keep html-encoded values in the session (see the billing address)
    $sa_data = se_sanitize_fields($sa_fields);

    if (is_numeric($_SESSION['user_id'])) {
        // registered user: persist to se_user, raw once the table is converted
        if (se_db_is_raw('se_user')) {
            $sa_data = se_raw_fields($sa_fields);
        }
        $update_sa_data = $db_user->update("se_user", $sa_data, [
            "user_id" => (int) $_SESSION['user_id']
        ]);
        $success = $update_sa_data->rowCount() == 1;
    } elseif ($se_settings['posts_guest_order_enable'] == 1) {
        // guest: keep the address in session for this order only
        $_SESSION['guest_order_data'] = array_merge($_SESSION['guest_order_data'] ?? [], $sa_data);
        $success = true;
    } else {
        $success = false;
    }

    if($success){
        $smarty->assign("alert_text",$lang['msg_update_profile']);
        $smarty->display('alert/alert-success.tpl');
    } else {
        $smarty->assign("alert_text",$lang['msg_update_profile_error']);
        $smarty->display('alert/alert-danger.tpl');
    }
    exit;
}

if(isset($_POST['delete_avatar'])) {
    $avatar_img = md5($_SESSION['user_nick']) . '.png';
    if(is_file(__DIR__.'/../../public/assets/avatars/'.$avatar_img)) {
        unlink(__DIR__.'/../../public/assets/avatars/'.$avatar_img);
    }
    header("HX-Trigger: changed_avatar");
    exit;
}

// show avatar
if(isset($_GET['show_avatar'])) {
    $avatar_img = md5($_SESSION['user_nick']) . '.png';

    if(is_file(__DIR__.'/../../public/assets/avatars/'.$avatar_img)) {
        $avatar_src = '/avatars/' . md5($_SESSION['user_nick']) . '.png';
    } else {
        $avatar_src = '/themes/default/images/avatar.jpg';
    }

    $avatar_src .= '?v=' . time();

    $smarty->assign("avatar_src",$avatar_src);
    $smarty->display('profile/avatar.tpl');
    exit;
}

// upload avatar
if(isset($_POST['upload_avatar'])) {
    $upload_avatar = se_upload_avatar($_FILES,$_SESSION['user_nick']);
    if($upload_avatar === true) {
        $smarty->assign("alert_text",$lang['msg_upload_avatar_success']);
        $smarty->display('alert/alert-success.tpl');
        header("HX-Trigger: changed_avatar");
        exit;
    } else {
        $smarty->assign("alert_text",$lang['msg_upload_avatar_filetype']);
        $smarty->display('alert/alert-danger.tpl');
    }
}