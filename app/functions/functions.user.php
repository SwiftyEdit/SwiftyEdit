<?php
use Medoo\Medoo;
/**
 * @param string $type all public groups
 * @return mixed
 */
function se_get_usergroups($type='all') {

    global $db_user;
    $type = sanitizeUserInputs($type);

    if($type == 'all') {
        $user_groups = $db_user->select("se_groups", "*");
    } else {
        $user_groups = $db_user->select("se_groups","*",[
            "group_type" => 'p'
        ]);
    }

    // themes get the stored format from before raw data storage
    return is_array($user_groups) ? array_map('se_usergroup_legacy_row', $user_groups) : $user_groups;
}

/**
 * @param integer $id
 * @return array data from user group
 */
function se_get_usergroup_by_id($id) {

    global $db_user;
    $id = (int) $id;

    $data = $db_user->get("se_groups","*",[
        "group_id" => $id
    ]);

    return is_array($data) ? se_usergroup_legacy_row($data) : $data;
}

/**
 * A user group row in the format it was stored in before raw data storage
 * (name html-encoded, description with htmlentities), for themes and add-ons.
 * Unchanged while the table is not converted yet.
 *
 * @param array $group
 * @return array
 */
function se_usergroup_legacy_row(array $group): array {
    return se_db_legacy_row('se_groups', $group, [
        'group_name' => 'chars',
        'group_description' => 'entities'
    ]);
}

/**
 * A user row with names and addresses html-encoded like the profile forms
 * stored them before raw data storage - for themes and the checkout, which
 * copies the address into the order (se_orders still holds encoded text).
 * E-mail addresses stay raw, they are used for sending.
 * Unchanged while the table is not converted yet.
 *
 * @param array $user
 * @return array
 */
function se_user_legacy_row(array $user): array {
    $columns = [
        'user_url', 'user_tel', 'user_fax', 'user_firstname', 'user_lastname',
        'user_company', 'user_street', 'user_street_nbr', 'user_zip', 'user_city',
        'user_public_profile',
        'ba_firstname', 'ba_lastname', 'ba_company', 'ba_tax_id_number',
        'ba_tax_number', 'ba_country', 'ba_state', 'ba_street', 'ba_street_nbr',
        'ba_zip', 'ba_city',
        'sa_firstname', 'sa_lastname', 'sa_company', 'sa_country', 'sa_state',
        'sa_street', 'sa_street_nbr', 'sa_zip', 'sa_city'
    ];
    return se_db_legacy_row('se_user', $user, array_fill_keys($columns, 'chars'));
}

/**
 * @param integer $id
 * @return array|null user data, null if there is no such user
 */
function se_get_userdata_by_id($id) {

    global $db_user;
    $id = (int) $id;

    $user_data = $db_user->get("se_user", "*", [
        "user_id" => $id
    ]);

    return $user_data;
}


/**
 * make the user a member of exactly the given groups - adds the missing
 * memberships and removes the ones that are not listed
 *
 * @param integer $user
 * @param array $group_ids
 * @return void
 */
function se_set_user_groups(int $user, array $group_ids): void {

    global $db_user;

    $group_ids = array_map('intval', $group_ids);
    $groups = $db_user->select("se_groups", ["group_id", "group_user"]);

    foreach($groups as $group) {
        $users = array_filter(explode(" ", (string) $group['group_user']), fn($v) => $v !== '');
        $is_member = in_array((string) $user, $users, true);
        $should_be_member = in_array((int) $group['group_id'], $group_ids, true);

        if($is_member === $should_be_member) {
            continue;
        }

        if($should_be_member) {
            $users[] = (string) $user;
        } else {
            $users = array_diff($users, [(string) $user]);
        }
        sort($users);

        $db_user->update("se_groups", [
            "group_user" => implode(" ", $users)
        ], [
            "group_id" => $group['group_id']
        ]);
    }
}

/**
 * Hash for the timing-neutral password check of unknown accounts - with the
 * same cost as password_hash(..., PASSWORD_DEFAULT) on this PHP version
 * (bcrypt cost 10 before PHP 8.4, 12 since), so an unknown account takes
 * as long to check as an existing one
 */
function se_dummy_password_hash(): string {

    $dummy_hashes = [
        '$2y$12$QN9z7nH16Yv0.AfPZp6tkuWk8E.36zJgobg2DKSBeiX9mEReJ2kJK',
        '$2y$10$LQMk5u8DpGXuxsXWGPUJs.KEgSEgRmoN6Bdsv02I97o1O3JDUqLXG'
    ];
    foreach ($dummy_hashes as $dummy_hash) {
        if (!password_needs_rehash($dummy_hash, PASSWORD_DEFAULT)) {
            return $dummy_hash;
        }
    }
    return $dummy_hashes[0];
}

/**
 * @param string $user username or e-mail
 * @param string $psw
 * @param $acp
 * @return string|void
 */
function se_user_login(string $user, string $psw, $acp=NULL) {

    if($user == '') {
        return 'failed';
    }

    global $db_user, $se_settings, $se_failed_logins_limit;

    if (filter_var($user, FILTER_VALIDATE_EMAIL)) {
        $user_data = $db_user->get("se_user", ["user_nick","user_psw_hash","user_locked_until"], [
            "AND" => [
                "user_mail" => "$user",
                "user_verified" => "verified"
            ]
        ]);
        $user_nick = $user_data['user_nick'] ?? '';
    } else {
        $user_data = $db_user->get("se_user", ["user_psw_hash","user_locked_until"], [
            "AND" => [
                "user_nick" => "$user",
                "user_verified" => "verified"
            ]
        ]);
        $user_nick = $user;
    }
    $hash = (string) ($user_data['user_psw_hash'] ?? '');

    // temporarily locked after too many failed attempts (see se_handle_failed_logins()) -
    // the lock expires by itself, so nobody can lock an account permanently
    $is_locked = (int) ($user_data['user_locked_until'] ?? 0) > time();

    // too many failed logins from this client (all accounts together, see
    // se_rate_limit_exceeded()) - refuse without accepting the password
    $is_throttled = se_rate_limit_exceeded('login', 10, 900);

    // always run password_verify() - against a dummy hash for unknown accounts -
    // so the response time doesn't reveal whether an account exists
    $psw_valid = password_verify($psw, $hash !== '' ? $hash : se_dummy_password_hash()) && $hash !== '';

    $result = null;
    if(!$is_locked && !$is_throttled && $psw_valid) {
        /* valid psw */

        $result = $db_user->get("se_user", "*", [
            "AND" => [
                "user_nick" => "$user_nick",
                "user_verified" => "verified"
            ]
        ]);

    }

    if(is_array($result)) {

        // older hashes (e.g. a lower cost from an older PHP version) are renewed,
        // so all accounts take the same time to check as the dummy hash above
        if(password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            $result['user_psw_hash'] = password_hash($psw, PASSWORD_DEFAULT);
            $db_user->update("se_user", [
                "user_psw_hash" => $result['user_psw_hash']
            ], [
                "user_id" => (int) $result['user_id']
            ]);
        }

        // backend login with two-factor authentication: only a pending login for
        // now, the session is started after the second factor (see acp/login.php)
        if($acp == TRUE && se_2fa_required_for($result) && !se_2fa_is_trusted_device($result)) {
            se_2fa_start_pending($result);
            return '2fa';
        }

        se_finish_login($result, $acp);

    } else {

        // attempts during a lock are not counted - the password isn't checked
        // then, and counting them would only extend the lock further
        // like the account lock, attempts while throttled are not counted again
        if(!$is_throttled) {
            se_rate_limit_add('login', 900);
            se_log_failed_login(is_array($user_data) ? $user_nick : '', $is_locked, $acp == TRUE);
        }

        if(is_numeric($se_failed_logins_limit) && !$is_locked && !$is_throttled && $user_nick !== '') {
            se_handle_failed_logins($user_nick);
        }
        session_destroy();

        // start a fresh, empty session with a new CSRF token right away - the
        // login form shown after a failed attempt (e.g. acp/login.php, same
        // request) must carry a token that exists on the server, otherwise
        // the next attempt ends with "form has expired"
        $_SESSION = [];
        se_session_start();
        se_generate_token();

        return "failed";
    }
}



/**
 * Start the session after a successful login (password, and for the backend
 * the second factor if required - see se_2fa_complete_login())
 *
 * @param array $result row of se_user
 * @param mixed $acp true for the backend login
 */
function se_finish_login(array $result, $acp): void {

    global $db_user;

    se_start_user_session($result);

    // Administrator rights only via the backend login (/admin/). A login
    // through the frontend gives administrators a plain user session, so
    // protections of the backend login (login_slug, 2FA, IP
    // restrictions) can't be bypassed, and a script running in a frontend
    // page can't use the session for the backend. Moderation rights don't
    // grant backend access and are kept.
    if($acp != TRUE && $_SESSION['user_class'] == 'administrator') {
        $_SESSION['user_class'] = ''; // same as regular users in se_user
        $_SESSION['permissions'] = array_values(array_intersect($_SESSION['permissions'], ['drm_moderator']));
    }

    // reset failed logins and a lock that has already expired
    $db_user->update("se_user",[
        "user_failed_logins" => 0,
        "user_unlock_code" => '',
        "user_unlock_expires" => 0,
        "user_locked_until" => 0
    ],[
        "user_nick" => $result['user_nick']
    ]);

    if($_SESSION['user_class'] == 'administrator') {
        record_log($result['user_nick'],"admin logged in",1);
    }


    if(($acp == TRUE) AND ($_SESSION['user_class'] == "administrator")) {
        // fresh CSRF token for the backend - a token known before the login
        // must not stay valid. Only here: the ACP login redirects anyway,
        // while the frontend login updates the page without a reload and
        // other forms on it still carry the current token.
        se_generate_token();
        header("location:/admin/");
    }
}

/**
 * Log a failed login. Limited per hour like the CSRF entries, known accounts
 * have their own limit so a bot guessing names can't use up their entries.
 * A name that matches no account is not stored - it could be a password typed
 * into the wrong field.
 *
 * @param string $nick the account, empty if there is none
 * @param bool $is_locked the account was locked, the password wasn't checked
 * @param bool $is_backend ACP login, otherwise frontend
 */
function se_log_failed_login(string $nick, bool $is_locked, bool $is_backend): void {

    $log_bucket = $nick !== '' ? 'login_log_known' : 'login_log_unknown';
    if(se_rate_limit_exceeded($log_bucket, 20, 3600, false)) {
        return;
    }
    se_rate_limit_add($log_bucket, 3600, false);

    $entry = 'failed login ('.($is_backend ? 'backend' : 'frontend').')';
    if($nick === '') {
        $entry .= ', unknown account';
    } elseif($is_locked) {
        $entry .= ', account is locked';
    }

    se_log_event('login_failed', $entry, 5, $nick !== '' ? $nick : 'system');
}

function se_handle_failed_logins($user) {

    global $db_user,$se_failed_logins_limit,$lang,$se_base_url,$se_settings;

    $failed_user_data = $db_user->get("se_user", "*", ["user_nick" => $user]);
    if(!is_array($failed_user_data)) {
        return;
    }
    // the counter decays: one failed attempt is forgiven per 10 minutes since
    // the last one - otherwise a single attempt per hour (right after each
    // lock ended) would keep an account locked for good
    $elapsed = max(0, time() - (int) ($failed_user_data['user_failed_login_time'] ?? 0));
    $failed_logins = max(0, (int) $failed_user_data['user_failed_logins'] - intdiv($elapsed, 600)) + 1;
    $limit = (int) $se_failed_logins_limit;

    $update_data = [
        "user_failed_logins" => $failed_logins,
        "user_failed_login_time" => time()
    ];

    // time-based lock instead of a permanent one, so knowing a username isn't
    // enough to lock its owner out for good: 1 minute when the limit is
    // reached, doubled with every further failed attempt, at most 60 minutes
    if($failed_logins >= $limit) {
        $lock_minutes = min(60, 2 ** min(6, $failed_logins - $limit));
        $update_data["user_locked_until"] = time() + $lock_minutes * 60;
    }

    // update failed_logins on every attempt, not just below the limit
    $db_user->update("se_user", $update_data, [
        "user_nick" => $user
    ]);

    if($failed_logins >= $limit) {
        // generate and save unlock code - the mailed link lifts the lock (after
        // a confirmation per POST, see app/handlers/unlock.php). The database
        // only gets a hash of it, valid for one hour. Only rows without a
        // valid unlock code are eligible, so the owner gets at most one mail
        // per hour, not one per failed attempt. NULL and '' both count as
        // "not set"; codes from before the expiry existed have expires = 0.
        $unlock_code = bin2hex(random_bytes(16));
        $update = $db_user->update("se_user",[
            "user_unlock_code" => hash('sha256', $unlock_code),
            "user_unlock_expires" => time() + 3600
        ],[
            "user_nick" => $user,
            "OR" => [
                "user_unlock_code" => null,
                "AND #Empty" => [
                    "user_unlock_code" => ""
                ],
                "user_unlock_expires[<]" => time()
            ]
        ]);

        // only mail the account owner when this attempt actually triggered the lock
        if($update->rowCount() > 0) {
            se_log_event('login_locked', 'account locked after '.$failed_logins.' failed logins', 5, (string) $user);

            // the ACP login (acp/login.php) neither sets $se_base_url nor loads
            // the frontend language file - build both the same way as the frontend
            if(empty($se_base_url)) {
                $se_base_url = ($se_settings['cms_ssl_domain'] ?? '') != '' ? $se_settings['cms_ssl_domain'] : ($se_settings['cms_domain'] ?? '');
                $se_base_url .= $se_settings['cms_base'] ?? '';
            }
            $locked_text = $lang['account_temporarily_locked'] ?? '<p>Hello {USERNAME},<br>we have detected suspicious activity and have temporarily deactivated the account. By clicking on the following link, you can easily reactivate the account.<br />{RESET_LINK}</p>';

            $unlock_link = $se_base_url."unlock/?code=$unlock_code";
            $email_msg = str_replace("{USERNAME}","$user",$locked_text);
            $email_msg = str_replace("{RESET_LINK}","$unlock_link",$email_msg);

            $mail_data['tpl'] = 'mail.tpl';
            $mail_data['subject'] = 'Account / '.$se_base_url;
            $mail_data['preheader'] = 'Unlock your Account at '.$se_base_url;
            $mail_data['title'] = 'Unlock your Account at  '.$se_base_url;
            $mail_data['salutation'] = "Unlock your Account | $user";
            $mail_data['body'] = "$email_msg";

            $build_html_mail = se_build_html_file($mail_data);

            $recipient = array('name' => $user, 'mail' => $failed_user_data['user_mail']);
            $send_reset_mail = se_send_mail($recipient,$mail_data['subject'],$build_html_mail);
        }
    }





}



/**
 * @param array $ud
 * @return void
 */
function se_start_user_session($ud) {

    /* reset session id */
    session_regenerate_id(true);

    $_SESSION['user_id'] = $ud['user_id'];
    $_SESSION['user_nick'] = $ud['user_nick'];
    $_SESSION['user_mail'] = $ud['user_mail'];
    $_SESSION['user_class'] = $ud['user_class'];
    $_SESSION['user_firstname'] = $ud['user_firstname'];
    $_SESSION['user_lastname'] = $ud['user_lastname'];
    $_SESSION['user_hash'] = md5($ud['user_nick']);

    /* CSRF Protection */
    if(empty($_SESSION['token'])) {
        se_generate_token();
    }

    // start of the ACP idle timer (see se_acp_session_expired())
    $_SESSION['acp_last_activity'] = time();

    // absolute lifetime and account state of this session (see se_validate_user_session())
    $_SESSION['login_time'] = time();
    $_SESSION['session_fingerprint'] = se_session_fingerprint($ud);

    $arr_drm = explode("|", $ud['user_drm']);
    $_SESSION['permissions'] = explode('|', $ud['user_drm']);

}

/**
 * @return string
 */
function se_end_user_session() {

    if(is_numeric($_SESSION['user_id'] ?? null)) {
        // "identifier"/"securitytoken" are left over from the removed
        // "stay logged in" option - cleared here so old cookies disappear
        unset($_COOKIE['identifier']);
        unset($_COOKIE['securitytoken']);
        unset($_COOKIE['permit_cookies']);
        setcookie('identifier', '', 1);
        setcookie('securitytoken', '', 1);
        setcookie('permit_cookies', '', 1);
        $cookiesSet = array_keys($_COOKIE);
        for ($x=0;$x<count($cookiesSet);$x++) setcookie($cookiesSet[$x],"",1);
    }
    session_destroy();
    unset($_SESSION['user_nick']);
    setcookie("PHPSESSID", "", 1);

    return 'logout';

}


function se_hasPermission(string $permission): bool {
    if (empty($_SESSION['permissions'])) {
        return false;
    }
    return in_array($permission, $_SESSION['permissions']);
}



/**
 * @param $token
 * @return mixed
 */
function get_userdata_by_token($token) {

    global $db_user;

    if (!is_string($token) || $token === '') {
        return null;
    }

    // only a hash of the reset token is stored (see app/xhr/password-reset.php),
    // and it is only valid until user_reset_psw_expires
    $user_data = $db_user->get("se_user", "*", [
        "AND" => [
            "user_reset_psw" => hash('sha256', $token),
            "user_reset_psw_expires[>]" => time()
        ]
    ]);

    return $user_data;
}

/**
 * @param string $mail
 * @return mixed
 */
function get_userdata_by_mail(string $mail): mixed {

    global $db_user;

    $user_data = $db_user->get("se_user", "*", [
        "AND" => [
            "user_mail" => "$mail",
            "user_verified" => "verified"
        ]
    ]);

    return $user_data;
}

/**
 * @return mixed
 */
function get_my_userdata() {

    global $db_user, $se_settings;

    if (isset($_SESSION['user_id'])) {
        $user_data = $db_user->get("se_user", "*", [
            "AND" => [
                "user_id" => $_SESSION['user_id'],
                "user_verified" => "verified"
            ]
        ]);

        if ($user_data) {
            return se_user_legacy_row($user_data);
        }
    }

    // guest checkout: return the session-held address data in se_user format
    if ($se_settings['posts_guest_order_enable'] == 1 && !empty($_SESSION['guest_order_data'])) {
        return se_get_guest_userdata();
    }

    return false;
}

/**
 * Builds a se_user-shaped array from the guest checkout form's session data,
 * so the rest of the checkout code doesn't have to distinguish between a
 * registered user and a guest.
 *
 * @return array
 */
function se_get_guest_userdata(): array {
    $guest = $_SESSION['guest_order_data'];

    return array_merge($guest, [
        'user_id' => null,
        'user_verified' => 'verified',
        'user_verified_by_admin' => 'yes',
        'user_mail' => $guest['ba_mail'] ?? '',
        'user_firstname' => $guest['ba_firstname'] ?? '',
        'user_lastname' => $guest['ba_lastname'] ?? '',
    ]);
}

function se_email_exists($email): bool {
    global $db_user;
    // check database for existing username
    $sql = 'SELECT COUNT(*) FROM se_user WHERE LOWER(user_mail) = LOWER(?)';
    $stmt = $db_user->pdo->prepare($sql);
    $stmt->execute([strtolower($email)]);
    $count = $stmt->fetchColumn();
    $exists = ($count > 0);

    if($exists) {
        return true;
    }

    return false;
}


/**
 * @param $username
 * @return bool
 */
function se_is_valid_username($username): bool
{
    if(!preg_match("/^[a-zA-Z0-9-_]{2,20}$/",$username)) {
        return false;
    }
    return true;
}

/**
 * @param $username
 * @return bool
 */
function se_username_exists($username): bool
{
    global $db_user, $se_settings;

    $check_usernames = [];

    // add blacklist usernames if configured
    if (!empty($se_settings['blacklist_usernames'])) {
        $check_usernames = array_map('trim', explode(',', $se_settings['blacklist_usernames'])); // comments in English
    }

    $needle = strtolower(trim($username));
    foreach ($check_usernames as $user) {
        if (strtolower(trim($user)) === $needle) {
            return true;
        }
    }

    // placeholder nicks of deleted accounts (deleted-<id>)
    if(str_starts_with($needle, 'deleted-')) {
        return true;
    }

    // check database for existing username
    $sql = 'SELECT COUNT(*) FROM se_user WHERE LOWER(user_nick) = LOWER(?)';
    $stmt = $db_user->pdo->prepare($sql);
    $stmt->execute([strtolower($username)]);
    $count = $stmt->fetchColumn();
    $exists = ($count > 0);

    if($exists) {
        return true;
    }

    // nicks of recently deleted accounts stay reserved
    return se_deleted_nick_reserved($username);
}


/**
 * @param string $email
 * @param int $size
 * @return string
 */
function se_show_identicon(string $email, int $size = 80): string {
    $hash = md5(strtolower(trim($email)));

    // Farbe aus den ersten Hash-Bytes ableiten
    $hue = hexdec(substr($hash, 0, 2)) * 1.41; // 0–360°
    $color = "hsl($hue, 55%, 45%)";
    $bg    = "hsl($hue, 55%, 92%)";

    // 5×5 Grid berechnen (nur linke 3 Spalten, dann spiegeln)
    $cells = [];
    for ($row = 0; $row < 5; $row++) {
        for ($col = 0; $col < 3; $col++) {
            $byte = hexdec($hash[($row * 3 + $col) + 4]);
            $cells[$row][$col] = $byte % 2;
        }
        // Spiegeln: Spalte 3 = Spalte 1, Spalte 4 = Spalte 0
        $cells[$row][3] = $cells[$row][1];
        $cells[$row][4] = $cells[$row][0];
    }

    // SVG zusammenbauen
    $cell = $size / 5;
    $svg  = "<svg xmlns='http://www.w3.org/2000/svg' width='$size' height='$size'>";
    $svg .= "<rect width='$size' height='$size' fill='$bg'/>";

    for ($row = 0; $row < 5; $row++) {
        for ($col = 0; $col < 5; $col++) {
            if ($cells[$row][$col]) {
                $x = $col * $cell;
                $y = $row * $cell;
                $svg .= "<rect x='$x' y='$y' width='$cell' height='$cell' fill='$color'/>";
            }
        }
    }

    $svg .= "</svg>";
    return $svg;
}

function se_identicon_data_url(string $email, int $size = 80): string {
    $svg = se_show_identicon($email, $size);
    return 'data:image/svg+xml;base64,' . base64_encode($svg);
}

/**
 * @return mixed
 */
function get_all_usermail() {
    global $db_user;
    $user_mails = $db_user->select("se_user", ["user_mail"]);
    return $user_mails;
}


/**
 * Simple per-client rate limit (login, password reset), stored as small JSON
 * files under SE_CONTENT/cache/ratelimit/ - no database table needed.
 *
 * The client is identified by REMOTE_ADDR only: Client-IP / X-Forwarded-For
 * are set by the client itself and would make the limit trivial to bypass.
 *
 * Usage: check with se_rate_limit_exceeded() first, then record the attempt
 * with se_rate_limit_add() (e.g. only failed logins, or every reset request).
 *
 * @param string $bucket name of the limit, e.g. "login" or "reset-mail:<mail>"
 * @param bool $per_ip whether the bucket is counted per client IP
 * @return string cache file of this bucket
 */
function se_rate_limit_file(string $bucket, bool $per_ip = true): string {
    $key = $bucket . ($per_ip ? '|' . ($_SERVER['REMOTE_ADDR'] ?? 'cli') : '');
    return SE_CONTENT . '/cache/ratelimit/' . hash('sha256', $key) . '.json';
}

/**
 * Timestamps of the attempts within the window
 */
function se_rate_limit_attempts(string $file, int $window): array {
    if (!is_file($file)) {
        return [];
    }
    $attempts = json_decode((string) @file_get_contents($file), true);
    if (!is_array($attempts)) {
        return [];
    }
    $since = time() - $window;
    return array_values(array_filter($attempts, static fn($t) => is_int($t) && $t > $since));
}

/**
 * @param int $max allowed attempts within $window seconds
 * @return bool true if the limit is reached - the action must not run
 */
function se_rate_limit_exceeded(string $bucket, int $max, int $window, bool $per_ip = true): bool {
    return count(se_rate_limit_attempts(se_rate_limit_file($bucket, $per_ip), $window)) >= $max;
}

/**
 * Record one attempt
 */
function se_rate_limit_add(string $bucket, int $window, bool $per_ip = true): void {
    $file = se_rate_limit_file($bucket, $per_ip);
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $attempts = se_rate_limit_attempts($file, $window);
    $attempts[] = time();
    @file_put_contents($file, json_encode($attempts), LOCK_EX);

    // buckets like "reset-mail:<mail>" create one file per input - remove
    // stale ones now and then so the directory doesn't grow without limit
    if (random_int(1, 100) === 1) {
        se_rate_limit_purge($dir);
    }
}

/**
 * Delete rate limit files that weren't touched for a day - longer than any
 * window in use (core: at most one hour), so no running limit is lost.
 */
function se_rate_limit_purge(string $dir): void {
    $stale_before = time() - 86400;
    foreach (glob($dir . '/*.json') ?: [] as $file) {
        if (@filemtime($file) < $stale_before) {
            @unlink($file);
        }
    }
}

/** bounds and default of the ACP idle timeout in seconds (setting acp_session_lifetime) */
const SE_ACP_IDLE_MIN = 300;
const SE_ACP_IDLE_MAX = 43200;
const SE_ACP_IDLE_DEFAULT = 1800;

/**
 * Keep an ACP idle timeout within SE_ACP_IDLE_MIN..SE_ACP_IDLE_MAX seconds,
 * an empty or invalid value falls back to SE_ACP_IDLE_DEFAULT.
 */
function se_acp_idle_clamp(mixed $seconds): int {

    $seconds = (int) $seconds;
    if ($seconds <= 0) {
        return SE_ACP_IDLE_DEFAULT;
    }
    return min(SE_ACP_IDLE_MAX, max(SE_ACP_IDLE_MIN, $seconds));
}

/**
 * ACP idle timeout in seconds, taken from the acp_session_lifetime setting
 * only (see se_acp_idle_clamp()). Used by the server check
 * (se_acp_session_expired()) and the countdown in acp/index.php.
 */
function se_acp_idle_lifetime(): int {

    global $se_settings;

    $lifetime_setting = $se_settings['acp_session_lifetime'] ?? null;
    if ($lifetime_setting === null) {
        // bare ACP endpoints (e.g. the upload widget) don't build $se_settings
        foreach (se_get_preferences() as $pref) {
            if (($pref['option_key'] ?? '') === 'prefs_acp_session_lifetime') {
                $lifetime_setting = $pref['option_value'];
                break;
            }
        }
    }

    return se_acp_idle_clamp($lifetime_setting);
}

/**
 * Server-side idle timeout for the ACP - the countdown in acp/index.php is
 * only JavaScript, the session itself stayed valid as long as PHP's garbage
 * collector didn't happen to remove it.
 *
 * Uses the same lifetime as the countdown (se_acp_idle_lifetime()).
 * Every ACP request (page or XHR) counts as activity.
 *
 * @return bool true if the session has expired and was ended
 */
function se_acp_session_expired(): bool {

    $lifetime = se_acp_idle_lifetime();
    $last_activity = (int) ($_SESSION['acp_last_activity'] ?? time());

    if (time() - $last_activity > $lifetime) {
        $_SESSION = [];
        session_destroy();
        return true;
    }

    $_SESSION['acp_last_activity'] = time();
    return false;
}

/**
 * Session checks for every ACP request (pages, XHR, uploads): absolute
 * lifetime and account fingerprint (se_validate_user_session()) plus the ACP
 * idle timeout (se_acp_session_expired()). Ends the request with 401 and an
 * HX-Redirect to the login if the session is no longer valid.
 *
 * Plugins with their own admin endpoints should call it as well, after the
 * database connection and the se_* functions are loaded.
 */
function se_acp_guard(): void {

    if (!se_validate_user_session() || se_acp_session_expired()) {
        http_response_code(401);
        header('HX-Redirect: /admin/');
        die('Session ended');
    }
}

/**
 * Fingerprint of the account data a login depends on - password, class,
 * rights and activation. Stored in the session at login; if it differs
 * later, something changed the account (new password, rights withdrawn,
 * account deactivated) and the session ends (see se_validate_user_session()).
 */
function se_session_fingerprint(array $user): string {

    return hash_hmac('sha256', implode('|', [
        (string) ($user['user_psw_hash'] ?? ''),
        (string) ($user['user_class'] ?? ''),
        (string) ($user['user_drm'] ?? ''),
        (string) ($user['user_verified'] ?? '')
    ]), se_get_site_secret());
}

/**
 * The current session keeps working after a change the user made to their own
 * account (e.g. a new password) - other sessions of the account still end.
 */
function se_refresh_session_fingerprint(): void {

    global $db_user;

    if (!is_numeric($_SESSION['user_id'] ?? null)) {
        return;
    }
    $user = $db_user->get("se_user", ["user_psw_hash", "user_class", "user_drm", "user_verified"], [
        "user_id" => (int) $_SESSION['user_id']
    ]);
    if (is_array($user)) {
        $_SESSION['session_fingerprint'] = se_session_fingerprint($user);
    }
}

/** seconds between two account checks of a frontend session (see se_validate_user_session()) */
const SE_SESSION_CHECK_INTERVAL = 300;

/**
 * Check a logged-in session (frontend, backend, XHR):
 * - absolute lifetime: $se_session_max_lifetime seconds after the login
 *   (default 12 hours, 0 = off), independent of activity - on every request
 * - account unchanged since the login (se_session_fingerprint()) - a new
 *   password, withdrawn rights or a deactivated/deleted account end all
 *   other sessions of that account. Needs a database query, so with
 *   $force = false (general frontend requests) it only runs every
 *   SE_SESSION_CHECK_INTERVAL seconds; the backend and sensitive frontend
 *   areas (profile, cart, checkout, orders, ... - see app/app.php and
 *   app/xhr/route.php) check on every request.
 *
 * An invalid session is emptied and gets a new id, so the request goes on
 * as an anonymous visitor (the backend then shows its login). Must run
 * before session_write_close().
 *
 * @return bool false if a session has just been ended
 */
function se_validate_user_session(bool $force = true): bool {

    global $db_user, $se_session_max_lifetime;

    // checked against the database during this request already
    static $checked_this_request = false;

    if (!is_numeric($_SESSION['user_id'] ?? null)) {
        return true;
    }
    if ($checked_this_request) {
        return true;
    }

    // sessions from before this check start their lifetime now
    if (!isset($_SESSION['login_time'])) {
        $_SESSION['login_time'] = time();
    }

    $max_lifetime = (int) ($se_session_max_lifetime ?? 43200);
    $valid = $max_lifetime <= 0 || time() - (int) $_SESSION['login_time'] <= $max_lifetime;

    // account check due?
    if ($valid && !$force && time() - (int) ($_SESSION['session_checked'] ?? 0) < SE_SESSION_CHECK_INTERVAL) {
        return true;
    }

    if ($valid) {
        $checked_this_request = true;
        $_SESSION['session_checked'] = time();
        $user = $db_user->get("se_user", ["user_psw_hash", "user_class", "user_drm", "user_verified"], [
            "user_id" => (int) $_SESSION['user_id']
        ]);
        if (!is_array($user)) {
            $valid = false;
        } elseif (!isset($_SESSION['session_fingerprint'])) {
            // session from before this check - take the current state as reference
            $_SESSION['session_fingerprint'] = se_session_fingerprint($user);
        } else {
            $valid = hash_equals((string) $_SESSION['session_fingerprint'], se_session_fingerprint($user));
        }
    }

    if (!$valid) {
        // the CSRF token stays: forms of this page may already carry it
        // (the check can run after the page setup, see app/app.php)
        $csrf_token = $_SESSION['token'] ?? null;
        $_SESSION = [];
        if ($csrf_token !== null) {
            $_SESSION['token'] = $csrf_token;
        }
        session_regenerate_id(true);
        return false;
    }
    return true;
}

/**
 * Random secret of this installation, e.g. as key for hash_hmac() so stored
 * hashes of personal data (IP addresses) can't be reversed by just trying
 * all values. Created on first use in SE_CONTENT (outside of the web root).
 *
 * @return string
 */
function se_get_site_secret(): string {

    static $secret = null;
    if ($secret !== null) {
        return $secret;
    }

    $file = SE_CONTENT . '/site_secret.php';
    if (is_file($file)) {
        $secret = (string) include $file;
        // older installations wrote the file with the umask (usually 0644)
        if ((@fileperms($file) & 0077) !== 0) {
            @chmod($file, 0600);
        }
    }

    if ($secret === null || strlen($secret) < 32) {
        $secret = bin2hex(random_bytes(32));
        if (@file_put_contents($file, "<?php\n// generated - keep secret, don't share\nreturn '" . $secret . "';\n", LOCK_EX) !== false) {
            @chmod($file, 0600);
        } else {
            // every request would get a new secret - mail codes, encrypted
            // TOTP secrets and IP hashes stop working (also shown in the
            // dashboard checks, acp/core/dashboard/data-reader.php)
            error_log('SwiftyEdit: could not write ' . $file . ' - SE_CONTENT is not writable');
        }
    }

    return $secret;
}

/**
 * Is this one of the protected accounts ($se_protected_accounts in
 * data/config.php)? Their password, e-mail address, username and 2FA can't be
 * changed and they can't be deleted or reset - e.g. a shared demo login.
 * Usernames are compared case-insensitively.
 *
 * @param string $nick username
 * @return bool
 */
function se_is_protected_account(string $nick): bool {

    global $se_protected_accounts;

    if ($nick === '' || !is_array($se_protected_accounts ?? null)) {
        return false;
    }

    $nick = mb_strtolower($nick);
    foreach ($se_protected_accounts as $protected) {
        if (mb_strtolower((string) $protected) === $nick) {
            return true;
        }
    }
    return false;
}
