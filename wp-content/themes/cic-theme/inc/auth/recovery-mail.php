<?php
/** Private sender profiles used exclusively for password-recovery messages. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_recovery_mail_settings()
{
    $saved = get_option('cic_recovery_mail', []);
    $saved = is_array($saved) ? $saved : [];
    $settings = array_merge(
        ['provider' => 'institutional', 'enabled' => false, 'institutional' => [], 'gmail' => []],
        $saved,
    );
    foreach (['institutional', 'gmail'] as $provider) {
        if (!is_array($settings[$provider])) {
            $settings[$provider] = [];
        }
    }
    return $settings;
}

function cic_recovery_secret($value, $encrypt = true)
{
    if (!extension_loaded('openssl')) {
        return false;
    }
    $key = hash('sha256', wp_salt('auth') . wp_salt('secure_auth'), true);
    if ($encrypt) {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($value, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $cipher === false ? false : base64_encode($iv . $tag . $cipher);
    }
    $raw = base64_decode($value, true);
    if ($raw === false || strlen($raw) < 29) {
        return false;
    }
    return openssl_decrypt(
        substr($raw, 28),
        'aes-256-gcm',
        $key,
        OPENSSL_RAW_DATA,
        substr($raw, 0, 12),
        substr($raw, 12, 16),
    );
}

function cic_recovery_sender()
{
    $settings = cic_recovery_mail_settings();
    $provider = $settings['provider'] === 'gmail' ? 'gmail' : 'institutional';
    $profile = $settings[$provider];
    if ($provider === 'gmail') {
        $profile['host'] = 'smtp.gmail.com';
        $profile['port'] = 587;
        $profile['encryption'] = 'tls';
        $profile['auth'] = true;
        $profile['username'] = $profile['from_email'] ?? '';
    }
    if (
        !$settings['enabled'] ||
        empty($profile['host']) ||
        !is_email($profile['from_email'] ?? '') ||
        empty($profile['port']) ||
        !in_array($profile['encryption'] ?? '', ['tls', 'ssl'], true)
    ) {
        return new WP_Error('mail_unavailable', 'Email unavailable. Contact the admin.');
    }
    $profile['password'] = empty($profile['secret'])
        ? ''
        : cic_recovery_secret($profile['secret'], false);
    if (!empty($profile['auth']) && (empty($profile['username']) || !$profile['password'])) {
        return new WP_Error('mail_unavailable', 'Email unavailable. Contact the admin.');
    }
    return $profile;
}

function cic_recovery_send_mail($recipient, $subject, $message)
{
    $profile = cic_recovery_sender();
    if (is_wp_error($profile)) {
        return $profile;
    }
    $configure = function ($mailer) use ($profile) {
        $mailer->isSMTP();
        $mailer->Host = $profile['host'];
        $mailer->Port = (int) $profile['port'];
        $mailer->SMTPSecure = $profile['encryption'];
        $mailer->SMTPAuth = !empty($profile['auth']);
        $mailer->Username = $profile['username'] ?? '';
        $mailer->Password = $profile['password'];
        $mailer->SMTPDebug = 0;
        $mailer->Timeout = 15;
        $mailer->SMTPKeepAlive = false;
        $mailer->setFrom($profile['from_email'], $profile['from_name'] ?? 'GSSST');
    };
    // Isolate this SMTP transport from unrelated WordPress mail in this request.
    $previous = $GLOBALS['phpmailer'] ?? null;
    $GLOBALS['phpmailer'] = null;
    // wp_mail validates From before phpmailer_init. On localhost its default
    // wordpress@localhost is invalid, so install the configured sender early.
    $from_email = function () use ($profile) {
        return $profile['from_email'];
    };
    $from_name = function () use ($profile) {
        return $profile['from_name'] ?? 'GSSST';
    };
    add_filter('wp_mail_from', $from_email, 100);
    add_filter('wp_mail_from_name', $from_name, 100);
    add_action('phpmailer_init', $configure, 100);
    try {
        $sent = wp_mail($recipient, $subject, $message, [
            'Content-Type: text/plain; charset=UTF-8',
        ]);
    } catch (Throwable $error) {
        // Do not expose transport errors, credentials or reset-message contents.
        $sent = false;
    } finally {
        remove_action('phpmailer_init', $configure, 100);
        remove_filter('wp_mail_from', $from_email, 100);
        remove_filter('wp_mail_from_name', $from_name, 100);
        if (
            isset($GLOBALS['phpmailer']) &&
            is_object($GLOBALS['phpmailer']) &&
            method_exists($GLOBALS['phpmailer'], 'smtpClose')
        ) {
            $GLOBALS['phpmailer']->smtpClose();
        }
        $GLOBALS['phpmailer'] = $previous;
    }
    return $sent ? true : new WP_Error('mail_failed', 'Email failed. Try again later.');
}
