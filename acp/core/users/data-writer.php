<?php
//error_reporting(E_ALL);

/**
 * @var \Medoo\Medoo $db_user
 * @var array $lang
 */

/**
 * pagination
 */

if(isset($_POST['pagination'])) {
    $_SESSION['pagination_users_page'] = (int) $_POST['pagination'];
    header( "HX-Trigger: update_users_list");
}

// save or update user
if(isset($_POST['save_user'])) {

    $set_psw = 'false';

    // only these form fields are stored - read one by one instead of turning
    // every POST field into a variable, which could overwrite any variable
    // in this scope (e.g. $edit_user_id, $db_user)
    $user_fields = [
        'user_nick', 'user_mail', 'user_verified', 'user_class',
        'user_firstname', 'user_lastname', 'user_company',
        'user_street', 'user_street_nbr', 'user_zip', 'user_city',
        'ba_firstname', 'ba_lastname', 'ba_company',
        'ba_street', 'ba_street_nbr', 'ba_zip', 'ba_city', 'ba_country',
        'ba_tax_id_number', 'ba_tax_number',
        'sa_firstname', 'sa_lastname', 'sa_company',
        'sa_street', 'sa_street_nbr', 'sa_zip', 'sa_city', 'sa_country'
    ];
    $columns = [];
    foreach($user_fields as $field) {
        $columns[$field] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }
    $columns['user_verified_by_admin'] = '';
    $user_nick = $columns['user_nick'];

    // rights - each checkbox sends its own name as value, unchecked ones stay empty
    $drm_fields = [
        'drm_acp_pages', 'drm_acp_files', 'drm_acp_user', 'drm_acp_system',
        'drm_acp_editpages', 'drm_acp_editownpages', 'drm_moderator',
        'drm_can_publish', 'drm_acp_sensitive_files'
    ];
    $drm_values = [];
    foreach($drm_fields as $field) {
        $drm_values[] = is_string($_POST[$field] ?? null) ? trim($_POST[$field]) : '';
    }
    $columns['user_drm'] = implode('|', $drm_values);

    if(is_numeric($_POST['save_user'])) {
        $edit_user_id = (int) $_POST['save_user'];
    }


    $user_psw_new = is_string($_POST['user_psw_new'] ?? null) ? $_POST['user_psw_new'] : '';
    $user_psw_reconfirmation = is_string($_POST['user_psw_reconfirmation'] ?? null) ? $_POST['user_psw_reconfirmation'] : '';

    // protected accounts ($se_protected_accounts) keep username, e-mail address
    // and password - the protection is bound to the username
    $stored_user = is_numeric($_POST['save_user']) ? se_get_userdata_by_id((int) $_POST['save_user']) : null;
    if(is_array($stored_user) && se_is_protected_account((string) $stored_user['user_nick'])) {
        if($user_psw_new !== '' || $columns['user_nick'] !== $stored_user['user_nick'] || $columns['user_mail'] !== $stored_user['user_mail']) {
            echo '<div class="alert alert-warning">'.$lang['msg_account_protected'].'</div>';
        }
        $columns['user_nick'] = $stored_user['user_nick'];
        $columns['user_mail'] = $stored_user['user_mail'];
        $user_nick = $columns['user_nick'];
        $user_psw_new = '';
    }

    if($user_psw_new != "") {
        $psw_errors = se_password_check($user_psw_new, [$columns['user_nick'], $columns['user_mail']]);
        if($user_psw_new !== $user_psw_reconfirmation) {
            echo '<div class="alert alert-warning">'.$lang['msg_error_psw_not_saved'].' '.$lang['msg_error_psw_not_match'].'</div>';
        } elseif($psw_errors !== []) {
            echo '<div class="alert alert-warning">'.$lang['msg_error_psw_not_saved'].'<br>'.se_password_error_text($psw_errors, $lang).'</div>';
        } else {
            $user_psw = password_hash($user_psw_new, PASSWORD_DEFAULT);
            $columns["user_psw_hash"] = $user_psw;
            $set_psw = 'true';
        }
    }

    if((isset($_FILES['avatar'])) && ($_FILES['avatar']['full_path'] != '')) {
        $upload_avatar = se_upload_avatar($_FILES,$user_nick);
        if($upload_avatar !== true) {
            echo '<div class="alert alert-warning">'.$upload_avatar.'</div>';
        }
    }

    if(isset($_POST['user_unlocked_by_admin'])) {
        $columns["user_verified_by_admin"] = 'yes';
    }

    // unchecked groups are not sent - an empty list removes all memberships
    $user_group_ids = is_array($_POST['user_groups'] ?? null) ? $_POST['user_groups'] : [];

    if(is_numeric($_POST['save_user'])) {

        $edit_user_id = (int) $_POST['save_user'];
        $cnt_changes = $db_user->update("se_user",$columns,[
            "user_id" => $edit_user_id
        ]);

        se_set_user_groups($edit_user_id, $user_group_ids);

        // a new password ends the trust of all devices (2FA "trust this device")
        if($set_psw === 'true') {
            se_2fa_revoke_devices($edit_user_id);
        }

        // changes to the account end its sessions (se_validate_user_session()) -
        // except the current one, if an administrator edits their own account
        if($edit_user_id === (int) $_SESSION['user_id']) {
            se_refresh_session_fingerprint();
        }

        if($cnt_changes->rowCount() > 0) {
            echo '<div class="alert alert-success">'.$lang['msg_success_db_changed'].'</div>';
            se_log_content('update', 'user', $edit_user_id, '');

            se_do_backend_hook('user.updated', [
                'user_id' => $edit_user_id,
                'data'    => $columns,
                'changes' => $_POST,
                'updated_by' => $_SESSION['user_id'],
            ]);
        }

        if($_POST['deleteAvatar'] == 'on') {
            $user_avatar_path = SE_PUBLIC."/assets/avatars/" . md5($user_nick) . '.png';
            if(is_file($user_avatar_path)) {
                unlink($user_avatar_path);
            }
        }


    } else {

        $columns["user_registerdate"] = time();
        // the uuid is only set for new users, updates keep it
        $columns["user_uuid"] = se_generate_uuid();
        $cnt_changes = $db_user->insert("se_user",$columns);
        $edituser = $db_user->id();
        if($edituser > 0) {
            se_set_user_groups((int) $edituser, $user_group_ids);

            echo '<div class="alert alert-success">'.$lang['msg_success_new_record'].'</div>';
            record_log($_SESSION['user_nick'],"new user id: $edituser",5);

            se_do_backend_hook('user.created', [
                'user_id' => $edituser,
                'data'    => $columns,
                'created_by' => $_SESSION['user_id'],
            ]);
        }
    }

}

// save or update a group
if(isset($_POST['save_user_group'])) {

    // raw data storage: the texts are stored as typed, the field types clean them
    $raw = se_db_is_raw('se_groups');
    $group_description = is_string($_POST['group_description'] ?? null) ? $_POST['group_description'] : '';
    $group_name = is_string($_POST['group_name'] ?? null) ? $_POST['group_name'] : '';
    if(!$raw) {
        $group_description = htmlentities($group_description);
        $group_name = sanitizeUserInputs($group_name);
    }

    $group_user_str = '';
    $group_type = sanitizeUserInputs($_POST['group_type']);

    $group_user = $_POST['incUser'];
    if(is_array($group_user)) {
        sort($group_user);
        $group_user_str = implode(" ", $group_user);
    }

    $columns = [
        "group_type" => $group_type,
        "group_name" => $group_name,
        "group_description" => $group_description,
        "group_user" => $group_user_str
    ];

    if(is_numeric($_POST['save_user_group'])) {

        $group_id = $_POST['save_user_group'];
        $data = $db_user->update("se_groups",$columns,["group_id" => $group_id]);
        if($data->rowCount()) {
            echo '<div class="alert alert-success">'.$lang['msg_success_db_changed'].'</div>';
            record_log($_SESSION['user_nick'],"new user group ".se_esc(se_db_text('se_groups', $group_name)),5);
            header( "HX-Trigger: update_groups_list");
        }

    } else {
        $cnt_changes = $db_user->insert("se_groups",$columns);
        $editgroup = $db_user->id();
        if($editgroup > 0) {
            echo '<div class="alert alert-success">'.$lang['msg_success_new_record'].'</div>';
            record_log($_SESSION['user_nick'],"new user group ".se_esc(se_db_text('se_groups', $group_name)),5);
            header( "HX-Trigger: update_groups_list");
        }
    }
}

// delete a group by id
if(isset($_POST['delete_user_group'])) {
    $delete_id = (int) $_POST['delete_user_group'];
    $delete_group = $db_user->delete("se_groups",[
        "group_id" => $delete_id
    ]);
    if(($delete_group->rowCount()) > 0) {
        record_log($_SESSION['user_nick'],"deleted usergroup id: $delete_id",10);
        header( "HX-Trigger: update_groups_list");
    }
}

// search user data
if(isset($_POST['users_text_filter'])) {
    $add_text_filter = sanitizeUserInputs($_POST['users_text_filter']);
    if($_SESSION['users_text_filter'] == '') {
        $_SESSION['users_text_filter'] = $add_text_filter;
    } else {
        if(!str_contains($_SESSION['users_text_filter'], $add_text_filter)) {
            $_SESSION['users_text_filter'] .= ' '. $add_text_filter;
        }
    }
    $_SESSION['pagination_users_page'] = 0;
    header( "HX-Trigger: update_users_list");
}

/* remove search string from filter list */
if(isset($_POST['rmkey'])) {
    $all_filter = explode(" ", $_SESSION['users_text_filter']);
    $_SESSION['users_text_filter'] = '';
    foreach($all_filter as $f) {
        if($_POST['rmkey'] == "$f") { continue; }
        if($f == "") { continue; }
        $_SESSION['users_text_filter'] .= "$f ";
    }
    $_SESSION['pagination_users_page'] = 0;
    header( "HX-Trigger: update_users_list");
}

if(isset($_POST['set_status_filter'])) {

    $_SESSION['set_status_filter'] = (int) $_POST['set_status_filter'];
    $_SESSION['pagination_users_page'] = 0;

    header( "HX-Trigger: update_users_list");
}

if(isset($_POST['set_user_type'])) {

    $_SESSION['set_user_type'] = (int) $_POST['set_user_type'];
    $_SESSION['pagination_users_page'] = 0;

    header( "HX-Trigger: update_users_list");
}


// reset the two-factor authentication of another user (e.g. lost access to
// e-mails and recovery codes) - the own account is managed in the personal
// settings (settings-writer.php)
if(isset($_POST['reset_2fa']) && is_numeric($_POST['reset_2fa'])) {

    $reset_user_id = (int) $_POST['reset_2fa'];

    $reset_user = se_get_userdata_by_id($reset_user_id);

    if($reset_user_id === (int) $_SESSION['user_id']) {
        echo '<div class="alert alert-warning">'.$lang['users_2fa_not_own'].'</div>';
    } elseif(is_array($reset_user) && se_is_protected_account((string) $reset_user['user_nick'])) {
        echo '<div class="alert alert-warning">'.$lang['msg_account_protected'].'</div>';
    } else {
        se_2fa_reset($reset_user_id, $_SESSION['user_nick']);
        echo '<div class="alert alert-success">'.$lang['users_2fa_msg_reset'].'</div>';
    }
}

// delete a user - see app/functions/functions.user_delete.php
if(isset($_POST['delete_user']) && is_numeric($_POST['delete_user'])) {

    $delete_user_id = (int) $_POST['delete_user'];
    $delete_blocker = se_user_delete_blocker($delete_user_id, 'acp');

    if($delete_blocker !== '') {
        echo '<div class="alert alert-warning">'.$lang[$delete_blocker].'</div>';
    } else if(se_delete_user($delete_user_id, isset($_POST['delete_user_comments']), $_SESSION['user_nick'])) {
        header("HX-Redirect: /admin/users/");
    } else {
        echo '<div class="alert alert-danger">'.$lang['msg_delete_account_error'].'</div>';
    }
}

// the personal presets are saved by settings-writer.php (personal settings, open to every backend user)