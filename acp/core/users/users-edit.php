<?php

/**
 * @var \Medoo\Medoo $db_user
 * @var array $lang
 * @var array $icon
 * @var \Twig\Environment $twig
 */

$writer_uri = '/admin-xhr/users/write/';

// defaults for new users - for existing users, the fields are set
// from the database row below (empty values are skipped there)
$get_user_id = null;
$user_nick = $user_firstname = $user_lastname = $user_mail = '';
$user_company = $user_street = $user_street_nbr = $user_zip = $user_city = '';
$user_class = $user_drm = $user_verified = $user_verified_by_admin = '';
$ba_company = $ba_firstname = $ba_lastname = $ba_mail = $ba_street = $ba_street_nbr = '';
$ba_zip = $ba_city = $ba_country = $ba_tax_number = $ba_tax_id_number = '';
$sa_company = $sa_firstname = $sa_lastname = $sa_mail = $sa_street = $sa_street_nbr = '';
$sa_zip = $sa_city = $sa_country = $sa_tax_number = $sa_tax_id_number = '';

if(isset($_POST['user_id']) && is_numeric($_POST['user_id'])) {
    $get_user_id = (int) $_POST['user_id'];
    $form_mode = $get_user_id;
    $btn_submit_text = $lang['update'];
}

if(is_int($get_user_id)) {

    $get_user = $db_user->get("se_user","*",[
        "user_id" => "$get_user_id"
    ]);

    // deleted accounts are tombstones - saving the form would revive them
    if(($get_user['user_class'] ?? '') === 'deleted') {
        echo '<div class="alert alert-info">'.$lang['users_delete_is_deleted'].'</div>';
        return;
    }

    // raw text once se_user is converted - older rows hold html-encoded text,
    // se_db_text() decodes it, so the form shows the text as typed
    $is_raw = se_db_is_raw('se_user');
    foreach($get_user as $k => $v) {
        if($v == '') {
            continue;
        }
        $text = $is_raw ? (string) $v : stripslashes((string) $v);
        $$k = htmlentities(se_db_text('se_user', $text), ENT_QUOTES, "UTF-8");
    }

} else {
    $btn_submit_text = $lang['save'];
    $form_mode = 'new';
}

/*
 * header card above the form (components/edit-header.twig): user name, status
 * (colors like the user list), administrator, full name and e-mail - the
 * $user_* values are html-encoded above, Twig escapes on output
 */
$decode = static fn($value): string => html_entity_decode((string) $value, ENT_QUOTES, 'UTF-8');
$header_twig = ['title' => $lang['btn_new']];
if($form_mode !== 'new') {
    $user_status_map = [
        'verified' => ['text-success', $lang['status_user_verified']],
        'waiting' => ['text-info', $lang['status_user_waiting']],
        'paused' => ['text-warning', $lang['status_user_paused']]
    ];
    $user_status = $user_status_map[$user_verified] ?? null;
    $header_badges = [];
    if($user_class == 'administrator') {
        $header_badges[] = 'Administrator';
    }
    if(trim($user_firstname.' '.$user_lastname) != '') {
        $header_badges[] = $decode(trim($user_firstname.' '.$user_lastname));
    }
    $header_twig = [
        'title' => $decode($user_nick),
        // the partial prints the status as class "text-<status>"
        'status' => $user_status ? substr($user_status[0], 5) : null,
        'status_label' => $user_status[1] ?? null,
        'badges' => $header_badges,
        'code' => $decode($user_mail)
    ];
}
$header_twig['back_url'] = '/admin/users/';
echo $twig->render('components/edit-header.twig', $header_twig);

echo '<div id="formResponse"></div>';

$input_username = [
    "input_name" => "user_nick",
    "input_value" => $user_nick,
    "label" => $lang['label_username'],
    "type" => "text"
];

$input_firstname = [
    "input_name" => "user_firstname",
    "input_value" => $user_firstname,
    "label" => $lang['label_firstname'],
    "type" => "text"
];

$input_ba_firstname = [
    "input_name" => "ba_firstname",
    "input_value" => $ba_firstname,
    "label" => $lang['label_firstname'],
    "type" => "text"
];

$input_sa_firstname = [
    "input_name" => "sa_firstname",
    "input_value" => $sa_firstname,
    "label" => $lang['label_firstname'],
    "type" => "text"
];

$input_lastname = [
    "input_name" => "user_lastname",
    "input_value" => $user_lastname,
    "label" => $lang['label_lastname'],
    "type" => "text"
];

$input_ba_lastname = [
    "input_name" => "ba_lastname",
    "input_value" => $ba_lastname,
    "label" => $lang['label_lastname'],
    "type" => "text"
];

$input_sa_lastname = [
    "input_name" => "sa_lastname",
    "input_value" => $sa_lastname,
    "label" => $lang['label_lastname'],
    "type" => "text"
];

$input_mail = [
    "input_name" => "user_mail",
    "input_value" => $user_mail,
    "label" => $lang['label_mail'],
    "type" => "text"
];

$input_ba_mail = [
    "input_name" => "ba_mail",
    "input_value" => $ba_mail,
    "label" => $lang['label_mail'],
    "type" => "text"
];

$input_sa_mail = [
    "input_name" => "sa_mail",
    "input_value" => $sa_mail,
    "label" => $lang['label_mail'],
    "type" => "text"
];

$input_company = [
    "input_name" => "user_company",
    "input_value" => $user_company,
    "label" => $lang['label_company'],
    "type" => "text"
];

$input_ba_company = [
    "input_name" => "ba_company",
    "input_value" => $ba_company,
    "label" => $lang['label_company'],
    "type" => "text"
];

$input_sa_company = [
    "input_name" => "sa_company",
    "input_value" => $sa_company,
    "label" => $lang['label_company'],
    "type" => "text"
];

$input_street = [
    "input_name" => "user_street",
    "input_value" => $user_street,
    "label" => $lang['label_street'],
    "type" => "text"
];

$input_ba_street = [
    "input_name" => "ba_street",
    "input_value" => $ba_street,
    "label" => $lang['label_street'],
    "type" => "text"
];

$input_sa_street = [
    "input_name" => "sa_street",
    "input_value" => $sa_street,
    "label" => $lang['label_street'],
    "type" => "text"
];

$input_street_nbr = [
    "input_name" => "user_street_nbr",
    "input_value" => $user_street_nbr,
    "label" => $lang['label_nr'],
    "type" => "text"
];

$input_ba_street_nbr = [
    "input_name" => "ba_street_nbr",
    "input_value" => $ba_street_nbr,
    "label" => $lang['label_nr'],
    "type" => "text"
];

$input_sa_street_nbr = [
    "input_name" => "sa_street_nbr",
    "input_value" => $sa_street_nbr,
    "label" => $lang['label_nr'],
    "type" => "text"
];

$input_zip = [
    "input_name" => "user_zip",
    "input_value" => $user_zip,
    "label" => $lang['label_zip'],
    "type" => "text"
];

$input_ba_zip = [
    "input_name" => "ba_zip",
    "input_value" => $ba_zip,
    "label" => $lang['label_zip'],
    "type" => "text"
];

$input_sa_zip = [
    "input_name" => "sa_zip",
    "input_value" => $sa_zip,
    "label" => $lang['label_zip'],
    "type" => "text"
];

$input_city = [
    "input_name" => "user_city",
    "input_value" => $user_city,
    "label" => $lang['label_town'],
    "type" => "text"
];

$input_ba_city = [
    "input_name" => "ba_city",
    "input_value" => $ba_city,
    "label" => $lang['label_town'],
    "type" => "text"
];

$input_sa_city = [
    "input_name" => "sa_city",
    "input_value" => $sa_city,
    "label" => $lang['label_town'],
    "type" => "text"
];

$input_ba_country = [
    "input_name" => "ba_country",
    "input_value" => $ba_country,
    "label" => $lang['label_country'],
    "type" => "text"
];

$input_sa_country = [
    "input_name" => "sa_country",
    "input_value" => $sa_country,
    "label" => $lang['label_country'],
    "type" => "text"
];

$input_ba_tax_id = [
    "input_name" => "ba_tax_id_number",
    "input_value" => $ba_tax_id_number,
    "label" => $lang['label_tax_id_number'],
    "type" => "text"
];

$input_sa_tax_id = [
    "input_name" => "sa_tax_id_number",
    "input_value" => $sa_tax_id_number,
    "label" => $lang['label_tax_id_number'],
    "type" => "text"
];

$input_ba_tax_number = [
    "input_name" => "ba_tax_number",
    "input_value" => $ba_tax_number,
    "label" => $lang['label_tax_number'],
    "type" => "text"
];

$input_sa_tax_number = [
    "input_name" => "sa_tax_number",
    "input_value" => $sa_tax_number,
    "label" => $lang['label_tax_number'],
    "type" => "text"
];


$status_options = [
    $lang['status_user_verified'] => 'verified',
    $lang['status_user_waiting'] => 'waiting',
    $lang['status_user_paused'] => 'paused'
];

$input_select_user_status = [
    "input_name" => "user_verified",
    "input_value" => $user_verified,
    "label" => $lang['label_status'],
    "radios" => $status_options,
    "type" => "radios"
];

$input_check_unlocked_by_admin = [
    "input_name" => "user_unlocked_by_admin",
    "input_value" => 'yes',
    "label" => 'User unlocked by admin',
    "status" => str_contains($user_verified_by_admin,"yes") ? 'checked' : '',
    "type" => "checkbox"
];

$input_password_new = [
    "input_name" => "user_psw_new",
    "input_value" => '',
    "label" => $lang['label_psw'],
    "form_text" => se_password_requirements_text($lang),
    "type" => "password"
];

$input_password_repeat = [
    "input_name" => "user_psw_reconfirmation",
    "input_value" => '',
    "label" => $lang['label_psw_repeat'],
    "type" => "password"
];

// rights management
$input_rm_user_is_admin = [
    "input_name" => "user_class",
    "input_value" => 'administrator',
    "label" => $lang['rm_is_admin'].'<br>'.$lang['rm_is_admin_txt'],
    "status" => ($user_class === 'administrator') ? 'checked' : '',
    "type" => "checkbox"
];

$input_rm_user_can_edit_user = [
    "input_name" => "drm_acp_user",
    "input_value" => 'drm_acp_user',
    "label" => $lang['rm_can_edit_user'].'<br>'.$lang['rm_can_edit_user_txt'],
    "status" => str_contains($user_drm,"drm_acp_user") ? 'checked' : '',
    "type" => "checkbox"
];

$input_rm_user_can_upload_sensitive_files = [
    "input_name" => "drm_acp_sensitive_files",
    "input_value" => 'drm_acp_sensitive_files',
    "label" => $lang['rm_upload_sensitive_files'].'<br>'.$lang['rm_upload_sensitive_files_txt'],
    "status" => str_contains($user_drm,"drm_acp_sensitive_files") ? 'checked' : '',
    "type" => "checkbox"
];

$input_rm_user_can_create_pages = [
    "input_name" => "drm_acp_pages",
    "input_value" => 'drm_acp_pages',
    "label" => $lang['rm_create_new_pages'],
    "status" => str_contains($user_drm,"drm_acp_pages") ? 'checked' : '',
    "type" => "checkbox"
];

$input_rm_user_can_edit_pages = [
    "input_name" => "drm_acp_editpages",
    "input_value" => 'drm_acp_editpages',
    "label" => $lang['rm_edit_all_pages'],
    "status" => str_contains($user_drm,"drm_acp_editpages") ? 'checked' : '',
    "type" => "checkbox"
];

$input_rm_user_can_edit_own_pages = [
    "input_name" => "drm_acp_editownpages",
    "input_value" => 'drm_acp_editownpages',
    "label" => $lang['rm_edit_own_pages'],
    "status" => str_contains($user_drm,"drm_acp_editownpages") ? 'checked' : '',
    "type" => "checkbox"
];

$input_rm_user_can_publish = [
    "input_name" => "drm_can_publish",
    "input_value" => 'drm_can_publish',
    "label" => $lang['rm_can_publish'],
    "status" => str_contains($user_drm,"drm_can_publish") ? 'checked' : '',
    "type" => "checkbox"
];

$input_rm_user_can_upload = [
    "input_name" => "drm_acp_files",
    "input_value" => 'drm_acp_files',
    "label" => $lang['rm_upload_files'],
    "status" => str_contains($user_drm,"drm_acp_files") ? 'checked' : '',
    "type" => "checkbox"
];

$input_rm_user_can_edit_settings = [
    "input_name" => "drm_acp_system",
    "input_value" => 'drm_acp_system',
    "label" => $lang['rm_can_edit_settings'],
    "status" => str_contains($user_drm,"drm_acp_system") ? 'checked' : '',
    "type" => "checkbox"
];

$input_rm_user_can_moderate = [
    "input_name" => "drm_moderator",
    "input_value" => 'drm_moderator',
    "label" => $lang['rm_is_moderator'],
    "status" => str_contains($user_drm,"drm_moderator") ? 'checked' : '',
    "type" => "checkbox"
];

// account tab - actions that take effect immediately (2FA reset, delete).
// they sit inside the user form, so each button only sends its own fields
// (hx-params) - the other tabs are neither saved nor sent with them
$account_tpl = '';
if(is_array($get_user ?? null)) {

    $account_tpl .= '<p class="text-muted">'.$lang['users_account_no_save'].'</p>';

    // two-factor authentication - only shown for backend users or accounts
    // that have it set up; resetting the own account is done in the
    // personal settings instead (see settings-writer.php)
    if($get_user['user_class'] === 'administrator' || $get_user['user_2fa_method'] !== '') {

        $account_tpl .= '<div class="card mb-3">';
        $account_tpl .= '<div class="card-header">'.$icon['shield_lock'].' '.$lang['account_2fa_title'].'</div>';
        $account_tpl .= '<div class="card-body">';
        $account_tpl .= '<div id="twofaResetResponse"></div>';

        if(se_2fa_account_locked($get_user)) {
            $account_tpl .= '<div class="alert alert-warning">'.str_replace('{DATE}', se_format_datetime($get_user['user_2fa_locked_until']), $lang['users_2fa_locked']).'</div>';
        }

        if($get_user['user_2fa_method'] === '') {
            $account_tpl .= '<p class="mb-0">'.$lang['account_2fa_not_set_up'].'</p>';
        } else {
            $account_tpl .= '<p>'.$icon['check_circle'].' '.$lang['users_2fa_set_up'].' ('.se_format_datetime($get_user['user_2fa_since']).')</p>';

            if((int) $get_user['user_id'] !== (int) $_SESSION['user_id']) {
                $account_tpl .= '<p class="text-muted">'.$lang['users_2fa_reset_intro'].'</p>';
                $account_tpl .= '<button type="button" class="btn btn-default text-danger" name="reset_2fa" value="'.(int) $get_user['user_id'].'" hx-post="'.$writer_uri.'" hx-params="reset_2fa,csrf_token" hx-target="#twofaResetResponse" hx-confirm="'.htmlspecialchars($lang['users_2fa_confirm_reset'], ENT_QUOTES).'">'.$lang['users_2fa_reset'].'</button>';
            } else {
                $account_tpl .= '<p class="text-muted mb-0">'.$lang['users_2fa_not_own'].'</p>';
            }
        }

        $account_tpl .= '</div>';
        $account_tpl .= '</div>';
    }

    // delete the account - see app/functions/functions.user_delete.php
    $delete_blocker = se_user_delete_blocker((int) $get_user['user_id'], 'acp');
    $delete_summary = se_user_delete_summary((int) $get_user['user_id']);

    $account_tpl .= '<div class="card">';
    $account_tpl .= '<div class="card-header">'.$icon['trash'].' '.$lang['users_delete_title'].'</div>';
    $account_tpl .= '<div class="card-body">';
    $account_tpl .= '<div id="deleteUserResponse"></div>';
    $account_tpl .= '<p class="text-muted">'.$lang['users_delete_intro'].'</p>';

    $account_tpl .= '<ul class="list-unstyled">';
    $account_tpl .= '<li>'.$lang['users_delete_orders'].': <strong>'.$delete_summary['orders'].'</strong>';
    if($delete_summary['orders_open'] > 0) {
        $account_tpl .= ' ('.$delete_summary['orders_open'].' '.$lang['users_delete_orders_open'].')';
    }
    $account_tpl .= '</li>';
    $account_tpl .= '<li>'.$lang['users_delete_comments'].': <strong>'.$delete_summary['comments'].'</strong></li>';
    $account_tpl .= '<li>'.$lang['users_delete_event_confirmations'].': <strong>'.$delete_summary['event_confirmations'].'</strong></li>';
    $account_tpl .= '<li>'.$lang['users_delete_wishlists'].': <strong>'.$delete_summary['wishlists'].'</strong></li>';
    $account_tpl .= '<li>'.$lang['users_delete_api_keys'].': <strong>'.$delete_summary['api_keys'].'</strong></li>';
    $account_tpl .= '</ul>';

    if($delete_blocker !== '') {
        $account_tpl .= '<div class="alert alert-secondary mb-0">'.$lang[$delete_blocker].'</div>';
    } else {
        if($delete_summary['orders_open'] > 0) {
            $account_tpl .= '<div class="alert alert-warning">'.$lang['users_delete_open_orders_warning'].'</div>';
        }
        if($delete_summary['comments'] > 0) {
            $account_tpl .= '<div class="form-check mb-2">';
            $account_tpl .= '<input type="checkbox" name="delete_user_comments" value="1" class="form-check-input" id="deleteUserComments">';
            $account_tpl .= '<label class="form-check-label" for="deleteUserComments">'.$lang['users_delete_delete_comments'].'</label>';
            $account_tpl .= '</div>';
        }
        $account_tpl .= '<button type="button" class="btn btn-default text-danger" name="delete_user" value="'.(int) $get_user['user_id'].'" hx-post="'.$writer_uri.'" hx-params="delete_user,delete_user_comments,csrf_token" hx-target="#deleteUserResponse" hx-confirm="'.htmlspecialchars($lang['users_delete_confirm'], ENT_QUOTES).'">'.$lang['users_delete_btn'].'</button>';
    }

    $account_tpl .= '</div>';
    $account_tpl .= '</div>';
}

$form_tpl = '<form hx-encoding="multipart/form-data">';

$form_tpl .= '<div class="row">';
$form_tpl .= '<div class="col-md-9">';

$form_tpl .= '<div class="card">';
$form_tpl .= '<div class="card-header">';
$form_tpl .= '<ul class="nav nav-tabs card-header-tabs">';
$form_tpl .= '<li class="nav-item"><a href="#" class="nav-link active" id="info" data-bs-toggle="tab" data-bs-target="#info-tab">'.$lang['nav_btn_info'].'</a></li>';
$form_tpl .= '<li class="nav-item"><a href="#" class="nav-link" id="contact" data-bs-toggle="tab" data-bs-target="#contact-tab">'.$lang['nav_btn_contact'].'</a></li>';
$form_tpl .= '<li class="nav-item"><a href="#" class="nav-link" id="psw" data-bs-toggle="tab" data-bs-target="#psw-tab">'.$lang['nav_btn_psw'].'</a></li>';
if($account_tpl !== '') {
    $form_tpl .= '<li class="nav-item"><a href="#" class="nav-link" id="account" data-bs-toggle="tab" data-bs-target="#account-tab">'.$lang['nav_btn_user_account'].'</a></li>';
}
$form_tpl .= '</ul>';
$form_tpl .= '</div>';
$form_tpl .= '<div class="card-body">';
$form_tpl .= '<div class="tab-content" id="myTabContent">';

$form_tpl .= '<div class="tab-pane fade show active" id="info-tab">';
$form_tpl .= se_print_form_input($input_username);

$form_tpl .= '<div class="row">';
$form_tpl .= '<div class="col">';

$form_tpl .= '<div class="card">';
$form_tpl .= '<div class="card-header">'.$lang['label_status'].'</div>';
$form_tpl .= '<div class="card-body">';

$form_tpl .= se_print_form_input($input_select_user_status);
$form_tpl .= '<hr>';
$form_tpl .= se_print_form_input($input_check_unlocked_by_admin);
$form_tpl .= '</div>';
$form_tpl .= '</div>';
$form_tpl .= '</div>';
$form_tpl .= '<div class="col">';

$form_tpl .= '<div class="card">';
$form_tpl .= '<div class="card-header">'.$lang['label_groups'].'</div>';
$form_tpl .= '<div class="card-body">';

$all_groups = get_all_groups();
if(is_array($all_groups)) {
    $nbr_of_groups = count($all_groups);

    foreach($all_groups as $group) {

        $get_group_id = $group['group_id'];
        $get_group_name = $group['group_name'];
        $get_group_user = $group['group_user'];

        $array_group_user = explode(" ", $get_group_user);

        $checked = "";
        if(in_array("$get_user_id", $array_group_user)) {
            $checked = "checked";
        }

        $input_check_this_group = [
            "input_name" => "user_groups[]",
            "input_value" => $get_group_id,
            "label" => $get_group_name,
            "status" => $checked,
            "type" => "checkbox"
        ];

        $form_tpl .= se_print_form_input($input_check_this_group);

    }

}

$form_tpl .= '</div>';
$form_tpl .= '</div>';

$form_tpl .= '</div>';
$form_tpl .= '</div>';



$form_tpl .= '</div>'; // tab-pane

$form_tpl .= '<div class="tab-pane fade" id="contact-tab">';

$form_tpl .= '<div class="row">';
$form_tpl .= '<div class="col-md-4">';

$form_tpl .= '<div class="card">';
$form_tpl .= '<div class="card-header">'.$lang['legend_adress_fields'].'</div>';
$form_tpl .= '<div class="card-body">';
$form_tpl .= se_print_form_input($input_firstname);
$form_tpl .= se_print_form_input($input_lastname);
$form_tpl .= se_print_form_input($input_mail);
$form_tpl .= se_print_form_input($input_company);
$form_tpl .= se_print_form_input($input_street);
$form_tpl .= se_print_form_input($input_street_nbr);
$form_tpl .= se_print_form_input($input_zip);
$form_tpl .= se_print_form_input($input_city);
$form_tpl .= '</div>';
$form_tpl .= '</div>';

$form_tpl .= '</div>';
$form_tpl .= '<div class="col-md-4">';

$form_tpl .= '<div class="card">';
$form_tpl .= '<div class="card-header">'.$lang['label_billing_address'].'</div>';
$form_tpl .= '<div class="card-body">';
$form_tpl .= se_print_form_input($input_ba_firstname);
$form_tpl .= se_print_form_input($input_ba_lastname);
$form_tpl .= se_print_form_input($input_ba_company);
$form_tpl .= se_print_form_input($input_ba_street);
$form_tpl .= se_print_form_input($input_ba_street_nbr);
$form_tpl .= se_print_form_input($input_ba_zip);
$form_tpl .= se_print_form_input($input_ba_city);
$form_tpl .= se_print_form_input($input_ba_country);
$form_tpl .= '<hr>';
$form_tpl .= se_print_form_input($input_ba_tax_id);
$form_tpl .= se_print_form_input($input_ba_tax_number);
$form_tpl .= '</div>';
$form_tpl .= '</div>';

$form_tpl .= '</div>';
$form_tpl .= '<div class="col-md-4">';

$form_tpl .= '<div class="card">';
$form_tpl .= '<div class="card-header">'.$lang['label_delivery_address'].'</div>';
$form_tpl .= '<div class="card-body">';
$form_tpl .= se_print_form_input($input_sa_firstname);
$form_tpl .= se_print_form_input($input_sa_lastname);
$form_tpl .= se_print_form_input($input_sa_company);
$form_tpl .= se_print_form_input($input_sa_street);
$form_tpl .= se_print_form_input($input_sa_street_nbr);
$form_tpl .= se_print_form_input($input_sa_zip);
$form_tpl .= se_print_form_input($input_sa_city);
$form_tpl .= se_print_form_input($input_sa_country);
$form_tpl .= '</div>';
$form_tpl .= '</div>';

$form_tpl .= '</div>';
$form_tpl .= '</div>';

$form_tpl .= '</div>'; // tab-pane

$form_tpl .= '<div class="tab-pane fade" id="psw-tab">';

$form_tpl .= '<p>'.$lang['msg_edit_psw'].'</p>';
$input_group = [
    se_print_form_input($input_password_new),
    se_print_form_input($input_password_repeat)
];

$form_tpl .= se_print_row($input_group);
$form_tpl .= '<hr>';

$form_tpl .= '<div class="alert alert-danger mb-2">';
$form_tpl .= '<h4 class="text-danger">'.$lang['label_rm'].'</h4>';
$form_tpl .= '<p>'.$lang['rm_description'].'</p>';
$form_tpl .= se_print_form_input($input_rm_user_is_admin);
$form_tpl .= '<hr>';
$form_tpl .= '<div class="alert alert-danger mb-2">';
$form_tpl .= se_print_form_input($input_rm_user_can_edit_user);
$form_tpl .= '<hr>';
$form_tpl .= se_print_form_input($input_rm_user_can_upload_sensitive_files);
$form_tpl .= '</div>';
$form_tpl .= '<div class="alert alert-warning mb-2">';
$form_tpl .= se_print_form_input($input_rm_user_can_edit_settings);
$form_tpl .= se_print_form_input($input_rm_user_can_upload);
$form_tpl .= '</div>';
$form_tpl .= '<div class="alert alert-warning mb-2">';
$form_tpl .= se_print_form_input($input_rm_user_can_create_pages);
$form_tpl .= se_print_form_input($input_rm_user_can_edit_pages);
$form_tpl .= se_print_form_input($input_rm_user_can_edit_own_pages);
$form_tpl .= se_print_form_input($input_rm_user_can_publish);
$form_tpl .= '</div>';
$form_tpl .= '</div>';

$form_tpl .= '<div class="alert alert-secondary mb-2">';
$form_tpl .= se_print_form_input($input_rm_user_can_moderate);
$form_tpl .= '</div>';

$form_tpl .= '</div>'; // tab-pane

if($account_tpl !== '') {
    $form_tpl .= '<div class="tab-pane fade" id="account-tab">';
    $form_tpl .= $account_tpl;
    $form_tpl .= '</div>'; // tab-pane
}

$form_tpl .= '</div>';
$form_tpl .= '</div>';
$form_tpl .= '</div>';

$form_tpl .= '</div>';
$form_tpl .= '<div class="col-md-3">';



// one sidebar card that sticks as a whole: the action bar like in the other edit forms, then the avatar
$form_tpl .= '<div class="card p-3 sticky-lg-top">';
$form_tpl .= '<div class="sidebar-actions">';
$form_tpl .= '<button class="btn btn-success w-100" hx-post="'.$writer_uri.'" hx-trigger="click" hx-swap="innerHTML" hx-target="#formResponse" name="save_user" value="'.$form_mode.'">'.$btn_submit_text.'</button>';
$form_tpl .= '</div>';
$form_tpl .= '<label class="form-label">Avatar</label>';

$user_avatar_path = '/assets/avatars/' . md5($user_nick) . '.png';

if(is_file("../public$user_avatar_path")) {
    $form_tpl .= '<p class="text-center"><img src="'.$user_avatar_path.'" class="rounded-circle avatar img-fluid"></p>';
    $form_tpl .= '<div class="form-check">';
    $form_tpl .= '<input type="checkbox" name="deleteAvatar" class="form-check-input" id="avatar"><label class="form-check-label" for="avatar">' . $lang['delete'] . '</label>';
    $form_tpl .= '</div>';
} else {
    $form_tpl .= '<p class="text-center"><img src="/themes/administration/images/avatar.png" class="rounded-circle avatar"></p>';
}

$form_tpl .= '<label>Upload</label>';
$form_tpl .= '<input name="avatar" class="form-control" type="file" size="50">';

$form_tpl .= '</div>';

$form_tpl .= '</div>';
$form_tpl .= '</div>';

$form_tpl .= '<input type="hidden" name="csrf_token" value="'.$_SESSION['token'].'">';

$form_tpl .= '</form>';

echo $form_tpl;
