<?php
/**
 * Authentication and Login Handler
 *
 * Handles AJAX login, role-based redirection scaffolding, and credentials verification.
 *
 * @package cic-theme
 */

if (!defined('ABSPATH')) {
    exit();
}

function cic_login_roles()
{
    return ['administrator', 'faculty'];
}

function cic_user_has_login_role($user)
{
    return $user instanceof WP_User && (bool) array_intersect(cic_login_roles(), $user->roles);
}

add_action(
    'init',
    function () {
        if (!get_role('faculty')) {
            add_role('faculty', 'Faculty', ['read' => true, 'upload_files' => true]);
        }
        foreach (array_diff(array_keys(wp_roles()->get_names()), cic_login_roles()) as $role) {
            remove_role($role);
        }
        if (get_option('default_role') !== 'faculty') {
            update_option('default_role', 'faculty');
        }
    },
    5,
);

// A public registration must never receive the default Faculty privileges.
add_filter('pre_option_users_can_register', static function () {
    return 0;
});
add_filter('pre_update_option_default_role', static function () {
    return 'faculty';
});

add_filter(
    'authenticate',
    function ($user) {
        if ($user instanceof WP_User && !cic_user_has_login_role($user)) {
            return new WP_Error(
                'cic_login_role_disabled',
                'This account cannot sign in. Contact the administrator.',
            );
        }
        return $user;
    },
    100,
);

add_filter(
    'determine_current_user',
    function ($id) {
        return $id && !cic_user_has_login_role(get_userdata($id)) ? 0 : $id;
    },
    100,
);

add_filter(
    'allow_password_reset',
    function ($allowed, $id) {
        if (!is_wp_error($allowed) && !cic_user_has_login_role(get_userdata($id))) {
            return false;
        }
        return $allowed;
    },
    10,
    2,
);

/** Let the faculty dashboard choose the sign-in destination. */
function cic_get_user_role_redirect_url($user)
{
    if (!($user instanceof WP_User)) {
        return admin_url();
    }
    return apply_filters('cic_login_role_redirect_url', admin_url(), $user, $user->roles);
}

/** Authenticate the email-only form through WordPress and its authentication filters. */
function cic_sign_in_with_email($submitted_email, $submitted_password, $remember)
{
    $email = is_string($submitted_email) ? trim(wp_unslash($submitted_email)) : '';
    $password = is_string($submitted_password) ? wp_unslash($submitted_password) : '';
    if (!is_email($email)) {
        return new WP_Error(
            'email',
            __('Please enter a valid email address. Usernames are not accepted.', 'cic-theme'),
        );
    }
    if ($password === '') {
        return new WP_Error('password', __('Please enter your password.', 'cic-theme'));
    }

    $attempt = cic_recovery_attempt('login-ip', cic_recovery_ip(), 30, 10 * MINUTE_IN_SECONDS);
    if (is_wp_error($attempt)) {
        return $attempt;
    }

    $credentials_error = new WP_Error(
        'credentials',
        __('Invalid email or password. Please verify your credentials.', 'cic-theme'),
    );
    $require_email = static function ($user) use ($email, $credentials_error) {
        if ($user instanceof WP_User && strcasecmp($user->user_email, $email) !== 0) {
            return $credentials_error;
        }
        return $user;
    };
    add_filter('authenticate', $require_email, PHP_INT_MAX);
    try {
        $user = wp_signon([
            'user_login' => $email,
            'user_password' => $password,
            'remember' => $remember,
        ]);
    } finally {
        remove_filter('authenticate', $require_email, PHP_INT_MAX);
    }
    return is_wp_error($user) && $user->get_error_code() !== 'cic_email_pending'
        ? $credentials_error
        : $user;
}

function cic_ajax_login_handler()
{
    if (
        ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' ||
        !isset($_POST['security']) ||
        !is_string($_POST['security']) ||
        !check_ajax_referer('cic_login_nonce', 'security', false)
    ) {
        wp_send_json_error([
            'message' => __(
                'Security verification failed. Please refresh the page and try again.',
                'cic-theme',
            ),
        ]);
    }

    $remember = in_array($_POST['remember'] ?? '', ['true', '1'], true);
    $user = cic_sign_in_with_email($_POST['email'] ?? '', $_POST['password'] ?? '', $remember);
    if (is_wp_error($user)) {
        wp_send_json_error(['message' => $user->get_error_message()]);
    }

    wp_send_json_success([
        'message' => __('Authentication successful. Redirecting...', 'cic-theme'),
        'redirect_url' => wp_validate_redirect(cic_get_user_role_redirect_url($user), admin_url()),
        'user_name' => $user->display_name ?: $user->user_login,
    ]);
}
add_action('wp_ajax_nopriv_cic_ajax_login', 'cic_ajax_login_handler');
add_action('wp_ajax_cic_ajax_login', 'cic_ajax_login_handler');

/**
 * Always redirect to the landing page upon signing out.
 *
 * @param string  $redirect_to           The default redirect destination.
 * @param string  $requested_redirect_to The redirect destination requested by user.
 * @param WP_User $user                  The user being logged out.
 * @return string The landing page URL.
 */
function cic_logout_redirect($redirect_to, $requested_redirect_to, $user)
{
    return home_url('/');
}
add_filter('logout_redirect', 'cic_logout_redirect', 99, 3);

/**
 * Filter the default WordPress login URL to use the custom internal login page.
 *
 * @param string $login_url    The default login URL.
 * @param string $redirect     The target URL to redirect to after login.
 * @param bool   $force_reauth Whether to force re-authentication.
 * @return string Custom login URL.
 */
function cic_custom_login_url($login_url, $redirect, $force_reauth)
{
    $custom_url = home_url('/login/');
    if (!empty($redirect)) {
        $custom_url = add_query_arg('redirect_to', urlencode($redirect), $custom_url);
    }
    return $custom_url;
}
add_filter('login_url', 'cic_custom_login_url', 10, 3);

/**
 * Intercept wp-login.php requests:
 * 1. If user just logged out (?loggedout=true), redirect directly to landing page.
 * 2. If accessing old default login screen without an action, redirect to custom login page.
 */
function cic_redirect_old_wp_login()
{
    global $pagenow;
    if ($pagenow === 'wp-login.php') {
        // If logged out, redirect immediately to landing page
        if (isset($_GET['loggedout']) && $_GET['loggedout'] === 'true') {
            wp_safe_redirect(home_url('/'));
            exit();
        }

        // If someone visits wp-login.php to view the form (GET/HEAD), redirect to custom login page
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        if (empty($action) || $action === 'login') {
            if (
                isset($_SERVER['REQUEST_METHOD']) &&
                ($_SERVER['REQUEST_METHOD'] === 'GET' || $_SERVER['REQUEST_METHOD'] === 'HEAD')
            ) {
                wp_safe_redirect(home_url('/login/'));
                exit();
            }
        }
    }
}
add_action('init', 'cic_redirect_old_wp_login');
add_action('login_init', 'cic_redirect_old_wp_login');
