<?php
/** Email-only recovery, using WordPress reset keys and password hashing. */
if (!defined('ABSPATH')) {
    exit();
}
require_once __DIR__ . '/recovery-mail.php';
require_once __DIR__ . '/admin-mail-settings.php';

function cic_recovery_url($reset = false)
{
    $slug = $reset ? 'reset-password' : 'forgot-password';
    $page = get_page_by_path($slug, OBJECT, ['page']);
    return $page ? get_permalink($page) : home_url('/' . $slug . '/');
}

function cic_recovery_link($key, $login)
{
    return add_query_arg(
        ['key' => rawurlencode($key), 'login' => rawurlencode($login)],
        cic_recovery_url(true),
    );
}

/** A database advisory lock serializes limits and single-use key consumption. */
function cic_recovery_with_lock($name, $callback)
{
    global $wpdb;
    $lock = 'cic-recovery-' . substr(hash('sha256', $name), 0, 45);
    if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $lock)) !== '1') {
        return new WP_Error('busy', 'Request in progress. Try again shortly.');
    }
    try {
        return $callback();
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
}

/** Keep security counters in MySQL so Redis eviction does not reset the limits. */
function cic_recovery_db_transient($operation, ...$args)
{
    $external_cache = wp_using_ext_object_cache();
    wp_using_ext_object_cache(false);
    try {
        return $operation(...$args);
    } finally {
        wp_using_ext_object_cache($external_cache);
    }
}

function cic_recovery_attempt($purpose, $identity, $limit, $seconds)
{
    return cic_recovery_with_lock('rate-limits', function () use (
        $purpose,
        $identity,
        $limit,
        $seconds,
    ) {
        $key = 'cic_recovery_' . hash_hmac('sha256', $purpose . '|' . $identity, wp_salt('nonce'));
        $state = cic_recovery_db_transient('get_transient', $key);
        $now = time();
        if (!is_array($state) || ($state['expires'] ?? 0) <= $now) {
            $state = ['count' => 0, 'expires' => $now + $seconds];
        }
        if ($state['count'] >= $limit) {
            return new WP_Error('rate_limit', 'Too many attempts. Try again later.');
        }
        $state['count']++;
        if (
            !cic_recovery_db_transient(
                'set_transient',
                $key,
                $state,
                max(1, $state['expires'] - $now),
            )
        ) {
            return new WP_Error('rate_storage', 'Temporarily unavailable. Try again later.');
        }
        return true;
    });
}

function cic_recovery_ip()
{
    // Never trust arbitrary forwarded headers supplied by a public caller.
    return isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : 'unknown';
}

function cic_request_password_reset($raw_email)
{
    $email = is_string($raw_email) ? trim($raw_email) : '';
    if (!is_email($email)) {
        return new WP_Error('email', 'Enter a valid email.');
    }
    $attempt = cic_recovery_attempt('request-ip', cic_recovery_ip(), 10, 15 * MINUTE_IN_SECONDS);
    if (is_wp_error($attempt)) {
        return $attempt;
    }
    $user = get_user_by('email', $email);
    // Explicit missing-account feedback requested by the site owner.
    if (!cic_user_has_login_role($user)) {
        return new WP_Error('unknown_email', 'Email not registered.');
    }
    return cic_send_password_reset_link($user);
}

function cic_send_password_reset_link(WP_User $user)
{
    $email = $user->user_email;
    return cic_recovery_with_lock('account-' . $user->ID, function () use ($user, $email) {
        $user = get_userdata($user->ID);
        if (!cic_user_has_login_role($user) || strcasecmp($user->user_email, $email) !== 0) {
            return new WP_Error('unknown_email', 'Email not registered.');
        }
        if (cic_account_pending($user->ID)) {
            return new WP_Error(
                'cic_email_pending',
                'Use your account invitation to set your first password. Contact the administrator for a new invitation.',
            );
        }
        $sender = cic_recovery_sender();
        if (is_wp_error($sender)) {
            return $sender;
        }
        $cooldown = 'cic_recovery_cooldown_' . $user->ID;
        if (cic_recovery_db_transient('get_transient', $cooldown)) {
            return new WP_Error('cooldown', 'Please wait 2 minutes before retrying.');
        }
        $attempt = cic_recovery_attempt('request-account', (string) $user->ID, 3, HOUR_IN_SECONDS);
        if (is_wp_error($attempt)) {
            return $attempt;
        }
        if (!cic_recovery_db_transient('set_transient', $cooldown, 1, 2 * MINUTE_IN_SECONDS)) {
            return new WP_Error('rate_storage', 'Temporarily unavailable. Try again later.');
        }
        $previous = get_userdata($user->ID)->user_activation_key;
        $key = get_password_reset_key($user);
        if (is_wp_error($key)) {
            return new WP_Error('reset_denied', 'Contact the admin to reset your password.');
        }
        $stored = get_userdata($user->ID)->user_activation_key;
        $url = cic_recovery_link($key, $user->user_login);
        $name = wp_specialchars_decode(get_bloginfo('name'), ENT_QUOTES);
        $body = "A password reset was requested for your account at $name.\n\nOpen this link to choose a new password:\n$url\n\nThis link expires in 30 minutes and can be used once.\nIf you did not request this, you can ignore this email. Your password has not changed.\n";
        $result = cic_recovery_send_mail(
            $user->user_email,
            $name . ' — Reset your password',
            $body,
        );
        if (is_wp_error($result)) {
            global $wpdb;
            // A failed delivery must not invalidate an older, previously delivered key.
            $wpdb->update(
                $wpdb->users,
                ['user_activation_key' => $previous],
                ['ID' => $user->ID, 'user_activation_key' => $stored],
            );
            clean_user_cache($user->ID);
        }
        return $result;
    });
}

add_filter('password_reset_expiration', function () {
    return 30 * MINUTE_IN_SECONDS;
});

function cic_recovery_validate_key($key, $login)
{
    if (
        !is_string($key) ||
        strlen($key) !== 20 ||
        !ctype_alnum($key) ||
        !is_string($login) ||
        $login === '' ||
        strlen($login) > 240 ||
        preg_match('/[\x00-\x1F\x7F]/', $login)
    ) {
        return new WP_Error('invalid_link', 'Link invalid or expired. Request a new one.');
    }
    $user = check_password_reset_key($key, $login);
    if (is_wp_error($user)) {
        return $user;
    }
    if (!cic_user_has_login_role($user)) {
        return new WP_Error('invalid_link', 'Link invalid or expired. Request a new one.');
    }
    if (
        cic_account_pending($user->ID) &&
        !hash_equals(
            (string) get_user_meta($user->ID, '_cic_invite_key', true),
            hash('sha256', strtolower($user->user_email) . '|' . $key),
        )
    ) {
        return new WP_Error(
            'invalid_link',
            'Link invalid or expired. Ask the administrator for a new invitation.',
        );
    }
    return $user;
}

// A link issued to a former email address must not recover the updated account.
add_action(
    'profile_update',
    function ($id, $old_user) {
        $user = get_userdata($id);
        if ($user && strcasecmp($user->user_email, $old_user->user_email) !== 0) {
            global $wpdb;
            $wpdb->update($wpdb->users, ['user_activation_key' => ''], ['ID' => $id]);
            clean_user_cache($id);
        }
    },
    10,
    2,
);

function cic_complete_password_reset($key, $login, $password, $confirm)
{
    $attempt = cic_recovery_attempt('reset-ip', cic_recovery_ip(), 20, 15 * MINUTE_IN_SECONDS);
    if (is_wp_error($attempt)) {
        return $attempt;
    }
    if (!is_string($key) || !is_string($login) || !is_string($password) || !is_string($confirm)) {
        return new WP_Error('invalid_request', 'Invalid reset request.');
    }
    $user = cic_recovery_validate_key($key, $login);
    if (is_wp_error($user)) {
        return new WP_Error('invalid_link', 'Link invalid or expired. Request a new one.');
    }
    return cic_recovery_with_lock('account-' . $user->ID, function () use (
        $key,
        $login,
        $password,
        $confirm,
    ) {
        $user = cic_recovery_validate_key($key, $login);
        if (is_wp_error($user)) {
            return new WP_Error('invalid_link', 'Link invalid or expired. Request a new one.');
        }
        if ($password !== $confirm) {
            return new WP_Error('mismatch', 'Passwords do not match.');
        }
        $length = function_exists('mb_strlen') ? mb_strlen($password) : strlen($password);
        if (
            $length < 12 ||
            $length > 256 ||
            !preg_match('/\S/u', $password) ||
            trim($password) !== $password
        ) {
            return new WP_Error('password', 'Use 12–256 characters; no leading/trailing spaces.');
        }
        $errors = new WP_Error();
        do_action('validate_password_reset', $errors, $user);
        if ($errors->has_errors()) {
            return new WP_Error('password', 'Password not accepted. Choose another.');
        }
        reset_password($user, $password);
        if (cic_account_pending($user->ID)) {
            update_user_meta($user->ID, '_cic_email_status', 'verified');
            delete_user_meta($user->ID, '_cic_invite_key');
        }
        WP_Session_Tokens::get_instance($user->ID)->destroy_all();
        return true;
    });
}

function cic_recovery_cookie($value = '')
{
    $path = wp_parse_url(cic_recovery_url(true), PHP_URL_PATH);
    setcookie('cic_password_reset', $value, [
        'expires' => $value === '' ? time() - HOUR_IN_SECONDS : time() + 30 * MINUTE_IN_SECONDS,
        'path' => $path,
        'secure' => is_ssl(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function cic_recovery_credentials()
{
    $value =
        isset($_COOKIE['cic_password_reset']) && is_string($_COOKIE['cic_password_reset'])
            ? wp_unslash($_COOKIE['cic_password_reset'])
            : '';
    if (strlen($value) > 2048) {
        return ['key' => '', 'login' => ''];
    }
    $decoded = json_decode((string) base64_decode($value, true), true);
    return is_array($decoded) &&
        is_string($decoded['key'] ?? null) &&
        is_string($decoded['login'] ?? null)
        ? $decoded
        : ['key' => '', 'login' => ''];
}

add_action(
    'template_redirect',
    function () {
        if (!is_page(['forgot-password', 'reset-password'])) {
            return;
        }
        nocache_headers();
        header('Referrer-Policy: no-referrer');
        header('X-Robots-Tag: noindex, nofollow');
        if (!is_page('reset-password')) {
            return;
        }
        if (isset($_GET['key']) || isset($_GET['login'])) {
            $key = isset($_GET['key']) && is_string($_GET['key']) ? wp_unslash($_GET['key']) : '';
            $login =
                isset($_GET['login']) && is_string($_GET['login'])
                    ? wp_unslash($_GET['login'])
                    : '';
            $user = cic_recovery_validate_key($key, $login);
            if (is_wp_error($user)) {
                cic_recovery_cookie();
                wp_safe_redirect(add_query_arg('invalid', '1', cic_recovery_url(true)));
            } else {
                cic_recovery_cookie(
                    base64_encode(wp_json_encode(['key' => $key, 'login' => $login])),
                );
                wp_safe_redirect(cic_recovery_url(true));
            }
            exit();
        }
    },
    1,
);

// Existing WordPress entry points must not bypass the email-only request limits.
add_filter('lostpassword_url', function () {
    return cic_recovery_url();
});
add_action(
    'login_init',
    function () {
        $action =
            isset($_REQUEST['action']) && is_string($_REQUEST['action'])
                ? sanitize_key($_REQUEST['action'])
                : '';
        if (in_array($action, ['lostpassword', 'retrievepassword'], true)) {
            wp_safe_redirect(cic_recovery_url());
            exit();
        }
        if (in_array($action, ['rp', 'resetpass'], true)) {
            $url = cic_recovery_url(true);
            if (
                isset($_GET['key'], $_GET['login']) &&
                is_string($_GET['key']) &&
                is_string($_GET['login'])
            ) {
                $url = cic_recovery_link(wp_unslash($_GET['key']), wp_unslash($_GET['login']));
            }
            wp_safe_redirect($url);
            exit();
        }
    },
    1,
);

add_action('wp_enqueue_scripts', function () {
    if (is_page(['forgot-password', 'reset-password'])) {
        cic_enqueue_style('cic-recovery-login', '/assets/auth/login-page.css', ['cic-main-style']);
        cic_enqueue_style('cic-recovery', '/assets/auth/password-recovery.css', [
            'cic-recovery-login',
        ]);
    }
});

/** Keep the native Users actions, but send through the site's recovery transport. */
add_action('load-users.php', function () {
    $action = $_REQUEST['action'] ?? '';
    if ($action === '' || $action === '-1') {
        $action = $_REQUEST['action2'] ?? '';
    }
    if ($action !== 'resetpassword') {
        return;
    }
    check_admin_referer('bulk-users');
    if (!cic_recovery_mail_can_manage() || !current_user_can('edit_users')) {
        wp_die('You cannot send password reset links.', '', ['response' => 403]);
    }

    $selected = (array) ($_REQUEST['users'] ?? []);
    $ids = array_unique(
        array_map(
            'absint',
            array_filter($selected, static function ($id) {
                return is_scalar($id) && ctype_digit((string) $id);
            }),
        ),
    );
    $sent = 0;
    $reasons = [];
    foreach ($ids as $id) {
        $user = get_userdata($id);
        if (!cic_user_has_login_role($user) || !current_user_can('edit_user', $id)) {
            $reasons[] = 'An account was unavailable.';
            continue;
        }
        if ($id === get_current_user_id()) {
            $reasons[] = 'Use your Profile or Forgot Password for your own account.';
            continue;
        }
        $result = cic_send_password_reset_link($user);
        if ($result === true) {
            $sent++;
        } elseif ($result->get_error_code() === 'cic_email_pending') {
            $reasons[] = 'Use Resend verification link for pending accounts.';
        } elseif ($result->get_error_code() === 'mail_unavailable') {
            $reasons[] = 'Configure a sender under Settings → Password Reset Email.';
        } else {
            $reasons[] = $result->get_error_message();
        }
    }
    if (!$ids) {
        $reasons[] = 'Select a user first.';
    }
    set_transient(
        'cic_admin_reset_notice_' . get_current_user_id(),
        ['sent' => $sent, 'reasons' => array_unique($reasons)],
        MINUTE_IN_SECONDS,
    );
    $redirect = admin_url('users.php');
    $referer = wp_get_referer();
    if (
        $referer &&
        wp_parse_url($referer, PHP_URL_PATH) === wp_parse_url($redirect, PHP_URL_PATH)
    ) {
        $redirect = wp_validate_redirect($referer, $redirect);
    }
    wp_safe_redirect(
        remove_query_arg(
            ['action', 'action2', 'users', '_wpnonce', 'reset_count', 'update'],
            $redirect,
        ),
        303,
    );
    exit();
});

add_action('admin_notices', function () {
    $screen = get_current_screen();
    if (!$screen || $screen->id !== 'users' || !cic_recovery_mail_can_manage()) {
        return;
    }
    $key = 'cic_admin_reset_notice_' . get_current_user_id();
    $result = cic_recovery_db_transient('get_transient', $key);
    if (!is_array($result) || !delete_transient($key)) {
        return;
    }
    $sent = $result['sent'];
    $message =
        $sent > 0
            ? sprintf(
                _n(
                    'Password reset link sent to %s user.',
                    'Password reset links sent to %s users.',
                    $sent,
                    'cic-theme',
                ),
                number_format_i18n($sent),
            )
            : 'No password reset links were sent.';
    printf(
        '<div class="notice notice-%s is-dismissible"><p>%s</p></div>',
        $result['reasons'] ? 'warning' : 'success',
        esc_html($message . ' ' . implode(' ', $result['reasons'])),
    );
});
