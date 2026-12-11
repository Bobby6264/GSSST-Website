<?php
/** Integration checks: temporary account, captured outbound mail, restored settings. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require_once '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/admin.php';
function cic_recovery_check($condition, $description)
{
    if (!$condition) {
        throw new RuntimeException('FAIL: ' . $description);
    }
    echo "PASS: $description\n";
}
$original = get_option('cic_recovery_mail', null);
$uid = 0;
$captured = [];
$block_mail = function ($result, $mail) use (&$captured) {
    $captured[] = $mail;
    return true;
};
add_filter('pre_wp_mail', $block_mail, 999, 2);
$_SERVER['REMOTE_ADDR'] = '203.0.113.' . random_int(1, 254);
try {
    wp_set_current_user(1);
    $secret = 'test-only-' . wp_generate_password(24, false);
    $input = [
        'enabled' => 1,
        'provider' => 'gmail',
        'gmail' => [
            'from_email' => 'test-sender@example.invalid',
            'from_name' => 'Test sender',
            'password' => $secret,
        ],
    ];
    cic_recovery_check(
        cic_recovery_mail_save($input) === true,
        'Administrator can configure Gmail',
    );
    $saved = get_option('cic_recovery_mail');
    global $wpdb;
    $autoload = $wpdb->get_var(
        $wpdb->prepare(
            "SELECT autoload FROM {$wpdb->options} WHERE option_name = %s",
            'cic_recovery_mail',
        ),
    );
    cic_recovery_check(
        in_array($autoload, ['off', 'no', 'auto-off'], true),
        'Credential option is not autoloaded',
    );
    cic_recovery_check(
        cic_recovery_secret('corrupted-ciphertext', false) === false,
        'Malformed encrypted key fails safely',
    );
    cic_recovery_check(
        strpos(serialize($saved), $secret) === false &&
            cic_recovery_secret($saved['gmail']['secret'], false) === $secret,
        'Key is encrypted at rest',
    );
    ob_start();
    cic_recovery_mail_admin_page();
    $form = ob_get_clean();
    cic_recovery_check(
        strpos($form, $secret) === false &&
            strpos($form, $saved['gmail']['secret']) === false &&
            strpos($form, 'type="password"') !== false,
        'Neither plaintext nor encrypted key is rendered',
    );
    $input['gmail']['password'] = " \t ";
    cic_recovery_mail_save($input);
    cic_recovery_check(
        get_option('cic_recovery_mail')['gmail']['secret'] === $saved['gmail']['secret'],
        'Whitespace-only Gmail input preserves the existing key',
    );
    $revision = cic_recovery_mail_revision(cic_recovery_mail_settings());
    $input['gmail']['password'] = '';
    $input['gmail']['from_name'] = 'Updated sender';
    cic_recovery_check(
        cic_recovery_mail_save($input, $revision) === true,
        'Current settings form can be saved',
    );
    $stale = $input;
    $stale['gmail']['remove_secret'] = 1;
    $stale['enabled'] = 0;
    $result = cic_recovery_mail_save($stale, $revision);
    cic_recovery_check(
        is_wp_error($result) &&
            $result->get_error_code() === 'stale_mail_settings' &&
            get_option('cic_recovery_mail')['gmail']['secret'] === $saved['gmail']['secret'],
        'Older forms cannot remove a saved key or overwrite another save',
    );
    $input['provider'] = 'institutional';
    $input['institutional'] = [
        'from_email' => 'school@example.invalid',
        'from_name' => 'GSSST',
        'host' => 'smtp.example.invalid',
        'port' => 465,
        'encryption' => 'ssl',
        'auth' => 1,
        'username' => 'school@example.invalid',
        'password' => 'test-only-institutional-secret',
    ];
    cic_recovery_check(
        cic_recovery_mail_save($input) === true,
        'Administrator can configure institutional SMTP',
    );
    $institutional = cic_recovery_sender();
    cic_recovery_check(
        !is_wp_error($institutional) &&
            $institutional['host'] === 'smtp.example.invalid' &&
            $institutional['port'] === 465 &&
            $institutional['encryption'] === 'ssl',
        'Institutional sender uses administrator-supplied transport',
    );
    $input['provider'] = 'gmail';
    $input['institutional']['password'] = '';
    cic_recovery_mail_save($input);
    $gmail = cic_recovery_sender();
    cic_recovery_check(
        !is_wp_error($gmail) &&
            $gmail['host'] === 'smtp.gmail.com' &&
            $gmail['port'] === 587 &&
            $gmail['encryption'] === 'tls',
        'Switching to Gmail applies its standard transport',
    );
    // Exercise WordPress initialization instead of bypassing it with pre_wp_mail.
    // Abort before SMTP sends, after confirming sender validation succeeded.
    remove_filter('pre_wp_mail', $block_mail, 999);
    $initialized = false;
    $probe = function ($mailer) use (&$initialized) {
        $initialized =
            $mailer->From === 'test-sender@example.invalid' && $mailer->Host === 'smtp.gmail.com';
        throw new RuntimeException('Unsent initialization probe');
    };
    $mail_from_before = apply_filters('wp_mail_from', 'original@example.invalid');
    add_action('phpmailer_init', $probe, 9999);
    cic_recovery_send_mail('recipient@example.invalid', 'Unsent sender probe', 'Not delivered.');
    remove_action('phpmailer_init', $probe, 9999);
    add_filter('pre_wp_mail', $block_mail, 999, 2);
    cic_recovery_check(
        $initialized,
        'Configured sender passes WordPress validation before SMTP initialization',
    );
    cic_recovery_check(
        apply_filters('wp_mail_from', 'original@example.invalid') === $mail_from_before,
        'Recovery sender override does not affect unrelated mail',
    );
    $name = 'cic-recovery-test-' . wp_generate_password(10, false);
    remove_action('user_register', 'cic_register_pending_account');
    $uid = wp_create_user($name, wp_generate_password(24), $name . '@example.invalid');
    add_action('user_register', 'cic_register_pending_account');
    cic_recovery_check(!is_wp_error($uid), 'Temporary account created');
    wp_set_current_user($uid);
    cic_recovery_check(
        is_wp_error(cic_recovery_mail_save($input)),
        'Non-administrator cannot change mail settings',
    );
    ob_start();
    cic_recovery_mail_admin_page();
    $unauthorized = ob_get_clean();
    cic_recovery_check($unauthorized === '', 'Non-administrator cannot view mail settings');
    $limited_user = get_userdata($uid);
    $limited_user->add_cap('manage_options');
    wp_set_current_user($uid);
    cic_recovery_check(
        is_wp_error(cic_recovery_mail_save($input)),
        'Granting a non-admin manage_options alone cannot expose sender settings',
    );
    $limited_user->remove_cap('manage_options');
    wp_set_current_user(0);
    cic_recovery_check(
        is_wp_error(cic_request_password_reset('invalid-email')) &&
            is_wp_error(cic_request_password_reset(['invalid'])),
        'Malformed email input rejected without mail',
    );
    $unknown = cic_request_password_reset('not-present-' . $name . '@example.invalid');
    cic_recovery_check(
        is_wp_error($unknown) &&
            $unknown->get_error_code() === 'unknown_email' &&
            count($captured) === 0,
        'Unknown email produces an error and no mail',
    );
    $email = get_userdata($uid)->user_email;
    cic_recovery_check(
        cic_request_password_reset($email) === true && count($captured) === 1,
        'Registered email receives one captured reset message',
    );
    cic_recovery_check(
        $captured[0]['to'] === $email,
        'Message goes only to the stored account email',
    );
    preg_match('~https?://[^\s]+/reset-password/\?[^\s]+~', $captured[0]['message'], $match);
    parse_str(wp_parse_url($match[0] ?? '', PHP_URL_QUERY) ?? '', $params);
    $key = $params['key'] ?? '';
    $login = $params['login'] ?? '';
    cic_recovery_check(
        is_wp_error(cic_recovery_validate_key($key . '@', $login)),
        'Malformed reset key rejected rather than normalized',
    );
    $old_cookie = $_COOKIE['cic_password_reset'] ?? null;
    $_COOKIE['cic_password_reset'] = str_repeat('x', 3000);
    cic_recovery_check(cic_recovery_credentials()['key'] === '', 'Oversized reset cookie rejected');
    $_COOKIE['cic_password_reset'] = base64_encode('{"key":[],"login":"test"}');
    cic_recovery_check(cic_recovery_credentials()['key'] === '', 'Malformed reset cookie rejected');
    if ($old_cookie === null) {
        unset($_COOKIE['cic_password_reset']);
    } else {
        $_COOKIE['cic_password_reset'] = $old_cookie;
    }

    cic_recovery_check(
        $key !== '' && !is_wp_error(check_password_reset_key($key, $login)),
        'Link targets the defined page with a valid WordPress key',
    );
    cic_recovery_check(
        strpos(get_userdata($uid)->user_activation_key, $key) === false,
        'Reset key is hashed in WordPress storage',
    );
    $cooldown = cic_request_password_reset($email);
    cic_recovery_check(
        is_wp_error($cooldown) &&
            $cooldown->get_error_code() === 'cooldown' &&
            count($captured) === 1,
        'Repeated requests cannot send another email during cooldown',
    );
    cic_recovery_check(
        is_wp_error(
            cic_complete_password_reset(
                'invalid',
                $login,
                'Example-new-password-2026',
                'Example-new-password-2026',
            ),
        ),
        'Invalid reset key rejected',
    );
    cic_recovery_check(
        is_wp_error(
            cic_complete_password_reset($key, $login, 'Example-new-password-2026', 'different'),
        ),
        'Mismatching passwords rejected',
    );
    cic_recovery_check(
        is_wp_error(cic_complete_password_reset($key, $login, 'short', 'short')),
        'Short passwords rejected',
    );
    foreach (
        [
            str_repeat('a', 257),
            ' leading-password-2026',
            'trailing-password-2026 ',
            str_repeat(' ', 15),
        ]
        as $bad_password
    ) {
        cic_recovery_check(
            is_wp_error(cic_complete_password_reset($key, $login, $bad_password, $bad_password)),
            'Invalid password length or surrounding spaces rejected',
        );
    }
    $sessions = WP_Session_Tokens::get_instance($uid);
    $sessions->create(time() + HOUR_IN_SECONDS);
    cic_recovery_check(
        cic_complete_password_reset(
            $key,
            $login,
            'Example-new-password-2026',
            'Example-new-password-2026',
        ) === true,
        'Valid link updates the password',
    );
    cic_recovery_check(
        wp_check_password('Example-new-password-2026', get_userdata($uid)->user_pass, $uid),
        'New password works',
    );
    cic_recovery_check(count($sessions->get_all()) === 0, 'Existing sessions invalidated');
    cic_recovery_check(
        is_wp_error(
            cic_complete_password_reset(
                $key,
                $login,
                'Another-password-2026',
                'Another-password-2026',
            ),
        ),
        'Consumed reset key cannot be reused',
    );
    $older = get_password_reset_key(get_userdata($uid));
    $newer = get_password_reset_key(get_userdata($uid));
    cic_recovery_check(
        is_wp_error(check_password_reset_key($older, $login)) &&
            !is_wp_error(check_password_reset_key($newer, $login)),
        'Newest issued link invalidates older links',
    );
    $expired = get_password_reset_key(get_userdata($uid));
    $stored = get_userdata($uid)->user_activation_key;
    $hash = explode(':', $stored, 2)[1];
    wp_update_user(['ID' => $uid, 'user_activation_key' => time() - 1801 . ':' . $hash]);
    cic_recovery_check(
        is_wp_error(check_password_reset_key($expired, $login)),
        'Reset link expires after 30 minutes',
    );
    // A rejected transport must not invalidate an older delivered link.
    $old_key = get_password_reset_key(get_userdata($uid));
    cic_recovery_db_transient('delete_transient', 'cic_recovery_cooldown_' . $uid);
    remove_filter('pre_wp_mail', $block_mail, 999);
    $fail_mail = function () {
        return false;
    };
    add_filter('pre_wp_mail', $fail_mail, 999);
    $failed = cic_request_password_reset($email);
    remove_filter('pre_wp_mail', $fail_mail, 999);
    add_filter('pre_wp_mail', $block_mail, 999, 2);
    cic_recovery_check(
        is_wp_error($failed) && $failed->get_error_code() === 'mail_failed',
        'Transport failure returns a safe error',
    );
    cic_recovery_check(
        !is_wp_error(check_password_reset_key($old_key, $login)),
        'Transport failure preserves the previous reset link',
    );
    // Exercise simultaneous submissions on independent DB connections.
    if (function_exists('proc_open')) {
        $parallel_key = get_password_reset_key(get_userdata($uid));
        $worker = <<<'WORKER'
        require '/var/www/html/wp-load.php';
        $d = json_decode(stream_get_contents(STDIN), true);
        $_SERVER['REMOTE_ADDR'] = $d['ip'];
        add_filter('pre_wp_mail', function () { return true; }, 999);
        $delay = $d['start'] - microtime(true);
        if ($delay > 0) { usleep((int) ($delay * 1000000)); }
        $r = cic_complete_password_reset($d['key'], $d['login'], 'Parallel-test-password-2026', 'Parallel-test-password-2026');
        echo is_wp_error($r) ? 'rejected' : 'success';
        WORKER;
        $workers = [];
        $start = microtime(true) + 0.7;
        for ($i = 0; $i < 2; $i++) {
            $pipes = [];
            $process = proc_open(
                [PHP_BINARY, '-r', $worker],
                [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']],
                $pipes,
            );
            if (!is_resource($process)) {
                throw new RuntimeException('Cannot start concurrency check.');
            }
            fwrite(
                $pipes[0],
                wp_json_encode([
                    'key' => $parallel_key,
                    'login' => $login,
                    'start' => $start,
                    'ip' => '203.0.113.' . random_int(1, 254),
                ]),
            );
            fclose($pipes[0]);
            $workers[] = [$process, $pipes];
        }
        $results = [];
        foreach ($workers as $worker_state) {
            [$process, $pipes] = $worker_state;
            $results[] = trim(stream_get_contents($pipes[1]));
            stream_get_contents($pipes[2]);
            fclose($pipes[1]);
            fclose($pipes[2]);
            proc_close($process);
        }
        clean_user_cache($uid);
        sort($results);
        cic_recovery_check(
            $results === ['rejected', 'success'],
            'Simultaneous reset submissions allow exactly one password change',
        );
    }
    $email_key = get_password_reset_key(get_userdata($uid));
    wp_update_user(['ID' => $uid, 'user_email' => $name . '-changed@example.invalid']);
    cic_recovery_check(
        is_wp_error(check_password_reset_key($email_key, $login)),
        'Changing account email invalidates old reset links',
    );
    $deleted_key = get_password_reset_key(get_userdata($uid));
    wp_set_current_user(1);
    wp_delete_user($uid);
    cic_recovery_check(
        is_wp_error(check_password_reset_key($deleted_key, $login)),
        'Deleted accounts cannot be recovered',
    );
    $bucket = 'audit-' . wp_generate_password(10, false);
    cic_recovery_check(
        cic_recovery_attempt($bucket, 'test', 1, 60) === true &&
            is_wp_error(cic_recovery_attempt($bucket, 'test', 1, 60)),
        'Rate-limit threshold enforced',
    );
    wp_set_current_user(1);
    $name = 'cic invite test ' . wp_generate_password(10, false);
    $mailbox = str_replace(' ', '-', $name);
    $email = $mailbox . '@example.invalid';
    $password = wp_generate_password(24);
    $uid = wp_create_user($name, $password, $email);
    cic_recovery_check(is_int($uid) && cic_account_pending($uid), 'New account starts pending');
    $invite = end($captured);
    cic_recovery_check(
        in_array($email, (array) $invite['to'], true) &&
            str_contains($invite['subject'], 'Verify your email'),
        'Invitation goes to new user',
    );
    preg_match('/https?:\/\/\S+/', $invite['message'], $matches);
    parse_str(wp_parse_url($matches[0], PHP_URL_QUERY), $params);
    cic_recovery_check(
        ($params['login'] ?? '') === $name && str_contains($matches[0], '%20'),
        'The emailed URL preserves spaces in a WordPress username',
    );
    $pending_cell = apply_filters('manage_users_custom_column', '', 'cic_email_status', $uid);
    ob_start();
    do_action('admin_footer');
    $invitation_form = ob_get_clean();
    cic_recovery_check(
        str_contains($pending_cell, 'Resend verification link') &&
            str_contains($invitation_form, 'id="cic-resend-invitation-' . $uid . '"') &&
            str_contains($invitation_form, 'name="cic_invitation_nonce"'),
        'Pending row offers an administrator-only, nonce-protected resend form',
    );
    wp_set_current_user($uid);
    cic_recovery_check(
        apply_filters('manage_users_custom_column', '', 'cic_email_status', $uid) ===
            'Pending verification',
        'Non-administrator sees pending status without the resend button',
    );
    wp_set_current_user(1);
    cic_recovery_check(
        cic_send_account_invitation($uid) === true &&
            is_wp_error(cic_recovery_validate_key($params['key'], $name)),
        'Resending sends a fresh invitation and invalidates the old link',
    );
    $invite = end($captured);
    preg_match('/https?:\/\/\S+/', $invite['message'], $matches);
    parse_str(wp_parse_url($matches[0], PHP_URL_QUERY), $params);
    // Exercise the HTTP redirect and cookie as a recipient opening the message would.
    $request_url = wp_parse_url($matches[0]);
    $http_host =
        $request_url['host'] . (isset($request_url['port']) ? ':' . $request_url['port'] : '');
    $internal_url = 'http://127.0.0.1' . $request_url['path'];
    $response = wp_remote_get($internal_url . '?' . $request_url['query'], [
        'headers' => ['Host' => $http_host],
        'redirection' => 0,
    ]);
    $reset_cookie = wp_remote_retrieve_cookie($response, 'cic_password_reset');
    cic_recovery_check(
        wp_remote_retrieve_response_code($response) === 302 &&
            wp_remote_retrieve_header($response, 'location') === cic_recovery_url(true) &&
            $reset_cookie,
        'Opening the emailed URL issues a reset cookie and redirects without the key',
    );
    $response = wp_remote_get($internal_url, [
        'headers' => ['Host' => $http_host],
        'cookies' => [$reset_cookie],
    ]);
    cic_recovery_check(
        wp_remote_retrieve_response_code($response) === 200 &&
            (str_contains(wp_remote_retrieve_body($response), '>Verify your email</h1>') &&
                !str_contains(
                    wp_remote_retrieve_body($response),
                    'Enter and confirm your new password.',
                )),
        'Redirected verification page accepts the cookie and shows the password form',
    );
    remove_filter('pre_wp_mail', $block_mail, 999);
    $fail_invitation = static function () {
        return false;
    };
    add_filter('pre_wp_mail', $fail_invitation, 999);
    cic_recovery_check(
        is_wp_error(cic_send_account_invitation($uid)),
        'Failed resend reports a delivery error',
    );
    remove_filter('pre_wp_mail', $fail_invitation, 999);
    add_filter('pre_wp_mail', $block_mail, 999, 2);
    cic_recovery_check(
        !is_wp_error(cic_recovery_validate_key($params['key'], $name)),
        'Failed resend leaves the previously delivered invitation usable',
    );
    set_current_screen('users');
    set_transient('cic_invitation_notice_' . get_current_user_id(), 'sent', MINUTE_IN_SECONDS);
    ob_start();
    do_action('admin_notices');
    $first_notice = ob_get_clean();
    ob_start();
    do_action('admin_notices');
    $refreshed_notice = ob_get_clean();
    cic_recovery_check(
        str_contains($first_notice, 'Verification link sent.') &&
            !str_contains($refreshed_notice, 'Verification link sent.'),
        'Refreshing the Users page does not repeat the invitation notice',
    );
    cic_recovery_check(
        is_wp_error(wp_authenticate($email, $password)),
        'Pending account cannot sign in even with the correct password',
    );
    cic_recovery_check(
        cic_request_password_reset($email)->get_error_code() === 'cic_email_pending',
        'Forgot password does not bypass onboarding',
    );
    cic_recovery_check(
        !is_wp_error(cic_recovery_validate_key($params['key'], $name)) && cic_account_pending($uid),
        'Opening the link does not verify the email',
    );
    cic_recovery_check(
        cic_complete_password_reset($params['key'], $name, $password, $password) === true &&
            !cic_account_pending($uid),
        'Invitation password setup verifies the account',
    );
    cic_recovery_check(
        wp_authenticate($email, $password) instanceof WP_User,
        'Verified account can sign in',
    );
    cic_recovery_check(
        apply_filters('manage_users_custom_column', '', 'cic_email_status', $uid) === 'Verified',
        'Verified accounts have no resend button',
    );
    $new_email = $mailbox . '-new@example.invalid';
    wp_update_user(['ID' => $uid, 'user_email' => $new_email]);
    cic_recovery_check(
        get_userdata($uid)->user_email === $email,
        'Existing recovery address remains active during verification',
    );
    $confirmation = array_values(
        array_filter($captured, function ($mail) use ($new_email) {
            return in_array($new_email, (array) $mail['to'], true) &&
                str_contains($mail['subject'], 'Confirm your new email');
        }),
    );
    cic_recovery_check(
        count($confirmation) === 1,
        'Address change sends a confirmation to the new inbox',
    );
    preg_match('/https?:\/\/\S+/', $confirmation[0]['message'], $matches);
    parse_str(wp_parse_url($matches[0], PHP_URL_QUERY), $params);
    cic_recovery_check(
        cic_complete_email_change($uid, $params['code']) === true &&
            get_userdata($uid)->user_email === $new_email,
        'Confirmed address replaces the recovery email',
    );
    cic_recovery_check(
        cic_complete_email_change($uid, $params['code']) === false,
        'Address confirmation link is single-use',
    );
    $input['enabled'] = 0;
    $input['gmail']['remove_secret'] = 1;
    cic_recovery_mail_save($input);
    cic_recovery_check(
        empty(get_option('cic_recovery_mail')['gmail']['secret']),
        'Administrator can remove a saved key',
    );
    echo "All recovery checks passed. No real emails were sent.\n";
} finally {
    remove_filter('pre_wp_mail', $block_mail, 999);
    wp_set_current_user(1);
    if (is_int($uid) && $uid > 0) {
        cic_recovery_db_transient('delete_transient', 'cic_recovery_cooldown_' . $uid);
        wp_delete_user($uid);
    }
    if ($original === null) {
        delete_option('cic_recovery_mail');
    } else {
        update_option('cic_recovery_mail', $original, false);
    }
}
