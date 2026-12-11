<?php
if (!defined('ABSPATH')) {
    exit();
}
$reset = is_page('reset-password');
$message = '';
$change_id = $reset ? $_POST['cic_email_change'] ?? ($_GET['cic_email_change'] ?? '') : '';
$change_id = is_string($change_id) && ctype_digit($change_id) ? absint($change_id) : 0;
$change_key = $_POST['code'] ?? ($_GET['code'] ?? '');
$change_key = is_string($change_key) ? wp_unslash($change_key) : '';
$email_changed = false;
$sent =
    !$reset &&
    ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET' &&
    isset($_GET['sent']) &&
    $_GET['sent'] === '1';
$credentials = $reset ? cic_recovery_credentials() : ['key' => '', 'login' => ''];
$reset_user = $reset ? cic_recovery_validate_key($credentials['key'], $credentials['login']) : null;
$valid = !$reset || $reset_user instanceof WP_User;
$invitation = $reset_user instanceof WP_User && cic_account_pending($reset_user->ID);
if ($reset && !$valid && !$change_id) {
    $message = 'Link invalid or expired. Request a new one.';
}
if ($change_id && ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $nonce = $_POST['cic_recovery_nonce'] ?? '';
    $email_changed =
        is_string($nonce) &&
        wp_verify_nonce(wp_unslash($nonce), 'cic_confirm_email_' . $change_id) &&
        cic_complete_email_change($change_id, $change_key) === true;
    if (!$email_changed) {
        $message = 'This email confirmation link is invalid or expired.';
    }
} elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $nonce =
        isset($_POST['cic_recovery_nonce']) && is_string($_POST['cic_recovery_nonce'])
            ? sanitize_text_field(wp_unslash($_POST['cic_recovery_nonce']))
            : '';
    if (!wp_verify_nonce($nonce, $reset ? 'cic_complete_reset' : 'cic_request_reset')) {
        $message = 'Session expired. Refresh and try again.';
    } elseif ($reset) {
        $password =
            isset($_POST['new_password']) && is_string($_POST['new_password'])
                ? wp_unslash($_POST['new_password'])
                : '';
        $confirm =
            isset($_POST['confirm_password']) && is_string($_POST['confirm_password'])
                ? wp_unslash($_POST['confirm_password'])
                : '';
        $result = cic_complete_password_reset(
            $credentials['key'],
            $credentials['login'],
            $password,
            $confirm,
        );
        if (!is_wp_error($result)) {
            cic_recovery_cookie();
            wp_clear_auth_cookie();
            wp_safe_redirect(add_query_arg('password_reset', '1', home_url('/login/')));
            exit();
        }
        $message = $result->get_error_message();
    } else {
        $email =
            isset($_POST['email']) && is_string($_POST['email']) ? wp_unslash($_POST['email']) : '';
        $result = cic_request_password_reset($email);
        if (!is_wp_error($result)) {
            wp_safe_redirect(add_query_arg('sent', '1', cic_recovery_url()));
            exit();
        }
        $message = $result->get_error_message();
    }
}
if ($sent) {
    $message = 'Link sent — check your email.';
}
if ($invitation) {
    add_filter('document_title_parts', static function ($parts) {
        $parts['title'] = 'Verify your email';
        return $parts;
    });
}
get_header();
$branding = cic_get_header_settings();
$logo_url = !empty($branding['logo_url'])
    ? $branding['logo_url']
    : get_template_directory_uri() . '/assets/images/iitkgp-logo.png';
?>
<main id="main-content" class="cic-login-viewport cic-recovery-page">
    <div class="cic-login-bg-decor" aria-hidden="true"><div class="cic-bg-glow cic-bg-glow-1"></div><div class="cic-bg-glow cic-bg-glow-2"></div><div class="cic-bg-grid"></div></div>
    <div class="cic-login-shell"><div class="cic-login-card"><div class="cic-card-accent-bar" aria-hidden="true"></div><div class="cic-card-inner">
        <div class="cic-portal-badge-wrap"><span class="cic-portal-badge"><i class="fa-solid fa-shield-halved" aria-hidden="true"></i><span>INTERNAL ACCESS</span></span></div>
        <div class="cic-brand-header">
            <div class="cic-logo-crest-wrap"><img src="<?php echo esc_url(
                $logo_url,
            ); ?>" alt="<?php echo esc_attr(
    $branding['dept_name'],
); ?> Logo" class="cic-login-crest" width="56" height="56"></div>
            <h1 class="cic-portal-title"><?php echo $change_id
                ? 'Confirm your new email'
                : ($invitation
                    ? 'Verify your email'
                    : ($reset
                        ? 'Reset Password'
                        : ($sent
                            ? 'Check your email'
                            : 'Forgot password?'))); ?></h1>
            <p class="cic-portal-subtitle"><?php echo esc_html($branding['dept_name']); ?></p>
            <span class="cic-institute-name"><?php echo esc_html(
                $branding['dept_subtitle'],
            ); ?></span>
        </div>
        <?php if ($email_changed): ?>
            <p class="cic-recovery-intro cic-recovery-result">Email confirmed. You can now sign in with your new address.</p>
        <?php elseif ($change_id): ?>
            <form method="post" action="<?php echo esc_url(
                cic_recovery_url(true),
            ); ?>" class="cic-recovery-form">
                <?php wp_nonce_field(
                    'cic_confirm_email_' . $change_id,
                    'cic_recovery_nonce',
                    false,
                ); ?>
                <input type="hidden" name="cic_email_change" value="<?php echo esc_attr(
                    $change_id,
                ); ?>">
                <input type="hidden" name="code" value="<?php echo esc_attr($change_key); ?>">
                <button class="cic-submit-button" type="submit">Confirm email</button>
            </form>
        <?php elseif ($sent): ?>
            <p class="cic-recovery-intro cic-recovery-result">Use the link we sent to choose a new password.</p>
        <?php elseif ($reset && !$valid && !$change_id): ?>
            <p class="cic-recovery-intro">Request a new reset link.</p>
            <a class="cic-submit-button cic-recovery-primary-link" href="<?php echo esc_url(
                cic_recovery_url(),
            ); ?>">Request a new reset link</a>
        <?php else: ?>
            <form method="post" action="<?php echo esc_url(
                cic_recovery_url($reset),
            ); ?>" class="cic-recovery-form">
                <?php wp_nonce_field(
                    $reset ? 'cic_complete_reset' : 'cic_request_reset',
                    'cic_recovery_nonce',
                ); ?>
                <?php if (!$reset): ?>
                    <div class="cic-form-group"><label class="cic-field-label" for="recovery-email">Registered email address</label><div class="cic-input-wrapper"><span class="cic-input-affix" aria-hidden="true"><i class="fa-regular fa-envelope"></i></span><input class="cic-text-input" id="recovery-email" name="email" type="email" autocomplete="email" inputmode="email" placeholder="name@iitkgp.ac.in" required maxlength="254" value="<?php echo esc_attr(
                        isset($_POST['email']) && is_string($_POST['email'])
                            ? wp_unslash($_POST['email'])
                            : '',
                    ); ?>"></div></div>
                <?php else: ?>
                    <div class="cic-form-group"><label class="cic-field-label" for="new-password">New password</label><input class="cic-text-input cic-recovery-input" id="new-password" name="new_password" type="password" autocomplete="new-password" minlength="12" maxlength="256" aria-describedby="password-help" required><p id="password-help" class="cic-recovery-help">12–256 characters; no leading/trailing spaces.</p></div>
                    <div class="cic-form-group"><label class="cic-field-label" for="confirm-password">Confirm new password</label><input class="cic-text-input cic-recovery-input" id="confirm-password" name="confirm_password" type="password" autocomplete="new-password" minlength="12" maxlength="256" required></div>
                <?php endif; ?>
                <button class="cic-submit-button" type="submit"><?php echo $invitation
                    ? 'Verify and set password'
                    : ($reset
                        ? 'Update password'
                        : 'Send reset link'); ?></button>
            </form>
        <?php endif; ?>
        <a class="cic-recovery-back" href="<?php echo esc_url(
            home_url('/login/'),
        ); ?>">← Back to sign in</a>
        <?php if ($message): ?><noscript><p role="alert"><?php echo esc_html(
    $message,
); ?></p></noscript><script>document.addEventListener('DOMContentLoaded',function(){window.alert(<?php echo wp_json_encode(
    $message,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT,
); ?>);});</script><?php endif; ?>
    </div></div></div>
</main>
<?php get_footer(); ?>
