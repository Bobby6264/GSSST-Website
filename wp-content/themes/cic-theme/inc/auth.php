<?php
/**
 * Authentication and Login Handler
 *
 * Handles AJAX login, role-based redirection scaffolding, and credentials verification.
 *
 * @package cic-theme
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Determine redirect URL based on user role.
 *
 * Currently redirects all users to the admin page as requested.
 * Extensible for future role-based portal routing (e.g., faculty, student, staff).
 *
 * @param WP_User $user The authenticated WP_User object.
 * @return string The destination URL.
 */
function cic_get_user_role_redirect_url($user) {
    if (!$user || is_wp_error($user)) {
        return admin_url();
    }

    $roles = (array) $user->roles;

    // Default target: Admin dashboard
    $redirect_url = admin_url();

    // Scaffolding for future role-based portals:
    // When specific role routes are established, they can be activated here:
    if (in_array('administrator', $roles, true)) {
        $redirect_url = admin_url();
    } elseif (in_array('editor', $roles, true)) {
        $redirect_url = admin_url();
    } elseif (in_array('author', $roles, true)) {
        $redirect_url = admin_url();
    } elseif (in_array('contributor', $roles, true)) {
        $redirect_url = admin_url();
    } elseif (in_array('subscriber', $roles, true)) {
        $redirect_url = admin_url();
    } elseif (in_array('faculty', $roles, true)) {
        // Future faculty portal
        $redirect_url = admin_url();
    } elseif (in_array('student', $roles, true)) {
        // Future student portal
        $redirect_url = admin_url();
    } elseif (in_array('staff', $roles, true)) {
        // Future staff portal
        $redirect_url = admin_url();
    }

    /**
     * Filter the redirect URL after successful login.
     *
     * @param string   $redirect_url The target redirect URL.
     * @param WP_User  $user         The authenticated user object.
     * @param string[] $roles        Array of user role strings.
     */
    return apply_filters('cic_login_role_redirect_url', $redirect_url, $user, $roles);
}

/** Authenticate the email-only form through WordPress and its authentication filters. */
function cic_sign_in_with_email($submitted_email, $submitted_password, $remember) {
    $email = is_string($submitted_email) ? trim(wp_unslash($submitted_email)) : '';
    $password = is_string($submitted_password) ? wp_unslash($submitted_password) : '';
    if (!is_email($email)) {
        return new WP_Error('email', __('Please enter a valid email address. Usernames are not accepted.', 'cic-theme'));
    }
    if ($password === '') {
        return new WP_Error('password', __('Please enter your password.', 'cic-theme'));
    }

    $attempt = cic_recovery_attempt('login-ip', cic_recovery_ip(), 30, 10 * MINUTE_IN_SECONDS);
    if (is_wp_error($attempt)) {
        return $attempt;
    }

    $credentials_error = new WP_Error('credentials', __('Invalid email or password. Please verify your credentials.', 'cic-theme'));
    $require_email = static function ($user) use ($email, $credentials_error) {
        if ($user instanceof WP_User && strcasecmp($user->user_email, $email) !== 0) {
            return $credentials_error;
        }
        return $user;
    };
    add_filter('authenticate', $require_email, PHP_INT_MAX);
    try {
        $user = wp_signon(array('user_login' => $email, 'user_password' => $password, 'remember' => $remember));
    } finally {
        remove_filter('authenticate', $require_email, PHP_INT_MAX);
    }
    return is_wp_error($user) && $user->get_error_code() !== 'cic_email_pending' ? $credentials_error : $user;
}

function cic_ajax_login_handler() {
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST'
        || !isset($_POST['security']) || !is_string($_POST['security'])
        || !check_ajax_referer('cic_login_nonce', 'security', false)) {
        wp_send_json_error(array(
            'message' => __('Security verification failed. Please refresh the page and try again.', 'cic-theme'),
        ));
    }

    $remember = in_array($_POST['remember'] ?? '', array('true', '1'), true);
    $user = cic_sign_in_with_email($_POST['email'] ?? '', $_POST['password'] ?? '', $remember);
    if (is_wp_error($user)) {
        wp_send_json_error(array('message' => $user->get_error_message()));
    }

    wp_send_json_success(array(
        'message' => __('Authentication successful. Redirecting...', 'cic-theme'),
        'redirect_url' => wp_validate_redirect(cic_get_user_role_redirect_url($user), admin_url()),
        'user_name' => $user->display_name ?: $user->user_login,
    ));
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
function cic_logout_redirect($redirect_to, $requested_redirect_to, $user) {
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
function cic_custom_login_url($login_url, $redirect, $force_reauth) {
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
function cic_redirect_old_wp_login() {
    global $pagenow;
    if ($pagenow === 'wp-login.php') {
        // If logged out, redirect immediately to landing page
        if (isset($_GET['loggedout']) && $_GET['loggedout'] === 'true') {
            wp_safe_redirect(home_url('/'));
            exit;
        }

        // If someone visits wp-login.php to view the form (GET/HEAD), redirect to custom login page
        $action = isset($_GET['action']) ? $_GET['action'] : '';
        if (empty($action) || $action === 'login') {
            if (isset($_SERVER['REQUEST_METHOD']) && ($_SERVER['REQUEST_METHOD'] === 'GET' || $_SERVER['REQUEST_METHOD'] === 'HEAD')) {
                wp_safe_redirect(home_url('/login/'));
                exit;
            }
        }
    }
}
add_action('init', 'cic_redirect_old_wp_login');
add_action('login_init', 'cic_redirect_old_wp_login');

