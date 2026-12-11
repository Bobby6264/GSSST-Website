<?php
/** Administrator-only, write-only recovery email credentials. No REST exposure. */
if (!defined('ABSPATH')) {
    exit();
}

add_action('admin_menu', function () {
    if (!cic_recovery_mail_can_manage()) {
        return;
    }
    add_options_page(
        'Password Reset Email',
        'Password Reset Email',
        'manage_options',
        'cic-mail-settings',
        'cic_recovery_mail_admin_page',
    );
});

function cic_recovery_mail_can_manage()
{
    return current_user_can('manage_options') &&
        in_array('administrator', (array) wp_get_current_user()->roles, true);
}

function cic_recovery_mail_revision($settings)
{
    return hash_hmac('sha256', serialize($settings), wp_salt('nonce'));
}

function cic_recovery_mail_save($input, $revision = null)
{
    if (!cic_recovery_mail_can_manage()) {
        return new WP_Error('forbidden', 'Only administrators can change mail settings.');
    }
    return cic_recovery_with_lock('mail-settings-' . get_current_blog_id(), function () use (
        $input,
        $revision,
    ) {
        $old = cic_recovery_mail_settings();
        if ($revision !== null && !hash_equals(cic_recovery_mail_revision($old), $revision)) {
            return new WP_Error(
                'stale_mail_settings',
                'These settings changed after you opened this page. Review the current settings and submit your changes again.',
            );
        }
        $next = [
            'enabled' => !empty($input['enabled']),
            'provider' => ($input['provider'] ?? '') === 'gmail' ? 'gmail' : 'institutional',
        ];
        foreach (['institutional', 'gmail'] as $provider) {
            $p = isset($input[$provider]) && is_array($input[$provider]) ? $input[$provider] : [];
            $profile = [];
            foreach (['from_email', 'from_name', 'username', 'host', 'encryption'] as $field) {
                $value = isset($p[$field]) && is_string($p[$field]) ? trim($p[$field]) : '';
                $profile[$field] =
                    $field === 'from_email' ? sanitize_email($value) : sanitize_text_field($value);
            }
            $profile['port'] = max(1, min(65535, (int) ($p['port'] ?? 587)));
            $profile['encryption'] = ($p['encryption'] ?? '') === 'ssl' ? 'ssl' : 'tls';
            $profile['auth'] = $provider === 'gmail' || !empty($p['auth']);
            $profile['secret'] = $old[$provider]['secret'] ?? '';
            $entered = is_string($p['password'] ?? null) ? $p['password'] : '';
            $secret = $provider === 'gmail' ? preg_replace('/\s+/', '', $entered) : $entered;
            if (!empty($p['remove_secret'])) {
                $profile['secret'] = '';
            } elseif ($secret !== '') {
                $profile['secret'] = cic_recovery_secret($secret);
                if ($profile['secret'] === false) {
                    return new WP_Error(
                        'encryption',
                        'The mail key could not be stored securely. Settings were not changed.',
                    );
                }
            }
            if (
                $profile['host'] !== '' &&
                !filter_var($profile['host'], FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)
            ) {
                return new WP_Error(
                    'host',
                    'Enter a valid SMTP hostname, without https:// or a port.',
                );
            }
            $next[$provider] = $profile;
        }
        $p = $next[$next['provider']];
        if (
            $next['enabled'] &&
            (!is_email($p['from_email']) ||
                ($next['provider'] === 'institutional' && $p['host'] === '') ||
                ($p['auth'] &&
                    ($p['secret'] === '' ||
                        ($next['provider'] === 'institutional' && $p['username'] === ''))))
        ) {
            return new WP_Error(
                'incomplete',
                'Complete the selected sender’s email, SMTP details and authentication before enabling reset emails.',
            );
        }
        if ($next['enabled'] && $p['auth'] && !cic_recovery_secret($p['secret'], false)) {
            return new WP_Error(
                'mail_key_unreadable',
                'This installation cannot decrypt the selected sender’s saved key. Replace the key before enabling reset emails.',
            );
        }
        if (
            !update_option('cic_recovery_mail', $next, false) &&
            get_option('cic_recovery_mail') !== $next
        ) {
            return new WP_Error(
                'mail_save_failed',
                'The mail settings could not be saved to this WordPress database.',
            );
        }
        return true;
    });
}

function cic_recovery_mail_key_status($profile)
{
    $secret = $profile['secret'] ?? '';
    if (!is_string($secret) || $secret === '') {
        return 'No key is stored in this WordPress database.';
    }
    if (!cic_recovery_secret($secret, false)) {
        return 'A key is stored, but this installation cannot decrypt it. Enter a replacement key or restore the configuration used by the original installation.';
    }
    return 'A key is saved. Leave the field blank to keep it.';
}

function cic_recovery_mail_admin_page()
{
    if (!cic_recovery_mail_can_manage()) {
        return;
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        check_admin_referer('cic_recovery_mail_save');
        $input =
            isset($_POST['cic_mail']) && is_array($_POST['cic_mail'])
                ? wp_unslash($_POST['cic_mail'])
                : [];
        $revision = is_string($_POST['cic_mail_revision'] ?? null)
            ? sanitize_text_field(wp_unslash($_POST['cic_mail_revision']))
            : '';
        $result = cic_recovery_mail_save($input, $revision);
        add_settings_error(
            'cic_recovery_mail',
            'result',
            is_wp_error($result)
                ? $result->get_error_message()
                : 'Password reset email settings saved.',
            is_wp_error($result) ? 'error' : 'success',
        );
    }
    $settings = cic_recovery_mail_settings();
    ?>
    <div class="wrap cic-admin-wrap">
        <h1>Password Reset Email</h1>
        <?php cic_admin_settings_notifications(); ?>
        <form method="post" class="cic-admin-form" autocomplete="off">
            <?php wp_nonce_field('cic_recovery_mail_save'); ?>
            <input type="hidden" name="cic_mail_revision" value="<?php echo esc_attr(
                cic_recovery_mail_revision($settings),
            ); ?>">
            <div class="cic-admin-card">
                <div class="cic-card-header"><h3><span class="dashicons dashicons-email-alt" aria-hidden="true"></span> Sending preferences</h3><p>Use IIT KGP’s institutional SMTP service when available, or choose a Gmail account.</p></div>
                <div class="cic-card-body">
                    <div class="cic-field-group"><label for="cic-mail-provider">Active sender</label><select id="cic-mail-provider" name="cic_mail[provider]"><option value="institutional" <?php selected(
                        $settings['provider'],
                        'institutional',
                    ); ?>>Institutional SMTP — preferred</option><option value="gmail" <?php selected(
    $settings['provider'],
    'gmail',
); ?>>Gmail — alternative</option></select></div>
                    <label><input type="checkbox" name="cic_mail[enabled]" value="1" <?php checked(
                        $settings['enabled'],
                    ); ?>> Enable password-reset emails</label>
                    <p class="description">These settings belong to <?php echo esc_html(
                        home_url(),
                    ); ?> and are saved in its WordPress database. Saving settings does not send an email.</p>
                </div>
            </div>
            <?php foreach (
                ['institutional' => 'Institutional SMTP — IIT KGP', 'gmail' => 'Gmail account']
                as $provider => $title
            ):
                $p = $settings[$provider]; ?>
                <div class="cic-admin-card">
                    <div class="cic-card-header"><h3><?php echo esc_html(
                        $title,
                    ); ?></h3><p><?php echo $provider === 'institutional'
    ? 'Enter the SMTP details supplied by the institute’s email administrator.'
    : 'Uses smtp.gmail.com, port 587 and STARTTLS. Enter an app password, not your normal Google password.'; ?></p></div>
                    <div class="cic-card-body">
                        <div class="cic-fields-grid-2">
                            <?php foreach (
                                [
                                    'from_email' => 'Sender email address',
                                    'from_name' => 'Sender display name',
                                ]
                                as $field => $label
                            ): ?>
                                <div class="cic-field-group"><label for="<?php echo esc_attr(
                                    $provider . '-' . $field,
                                ); ?>"><?php echo esc_html(
    $label,
); ?></label><input class="large-text" id="<?php echo esc_attr(
    $provider . '-' . $field,
); ?>" type="<?php echo $field === 'from_email'
    ? 'email'
    : 'text'; ?>" name="cic_mail[<?php echo esc_attr($provider); ?>][<?php echo esc_attr(
    $field,
); ?>]" value="<?php echo esc_attr($p[$field] ?? ''); ?>"></div>
                            <?php endforeach; ?>
                        </div>
                        <?php if ($provider === 'institutional'): ?>
                            <div class="cic-fields-grid-3">
                                <div class="cic-field-group"><label for="institute-host">SMTP hostname</label><input id="institute-host" class="large-text" type="text" name="cic_mail[institutional][host]" value="<?php echo esc_attr(
                                    $p['host'] ?? '',
                                ); ?>" placeholder="Supplied by IIT KGP"></div>
                                <div class="cic-field-group"><label for="institute-port">Port</label><input id="institute-port" type="number" min="1" max="65535" name="cic_mail[institutional][port]" value="<?php echo esc_attr(
                                    $p['port'] ?? 587,
                                ); ?>"></div>
                                <div class="cic-field-group"><label for="institute-encryption">Encryption</label><select id="institute-encryption" name="cic_mail[institutional][encryption]"><option value="tls" <?php selected(
                                    $p['encryption'] ?? 'tls',
                                    'tls',
                                ); ?>>STARTTLS</option><option value="ssl" <?php selected(
    $p['encryption'] ?? 'tls',
    'ssl',
); ?>>SSL / TLS</option></select></div>
                            </div>
                            <p><label><input type="checkbox" name="cic_mail[institutional][auth]" value="1" <?php checked(
                                $p['auth'] ?? true,
                            ); ?>> SMTP authentication required</label></p>
                            <div class="cic-field-group"><label for="institute-username">SMTP username</label><input id="institute-username" class="large-text" type="text" name="cic_mail[institutional][username]" value="<?php echo esc_attr(
                                $p['username'] ?? '',
                            ); ?>" autocomplete="off"></div>
                        <?php endif; ?>
                        <div class="cic-field-group"><label for="<?php echo esc_attr(
                            $provider,
                        ); ?>-password"><?php echo $provider === 'gmail'
    ? 'Gmail app password'
    : 'SMTP password / key'; ?></label><input id="<?php echo esc_attr(
    $provider,
); ?>-password" class="large-text" type="password" name="cic_mail[<?php echo esc_attr(
    $provider,
); ?>][password]" value="" autocomplete="new-password"><p class="description"><?php echo esc_html(
    cic_recovery_mail_key_status($p),
); ?></p></div>
                        <p><label><input type="checkbox" name="cic_mail[<?php echo esc_attr(
                            $provider,
                        ); ?>][remove_secret]" value="1"> Remove this sender’s saved key</label></p>
                        <?php if (
                            $provider === 'gmail'
                        ): ?><p class="description">Google requires 2-Step Verification for app passwords. <a href="https://support.google.com/mail/answer/185833" target="_blank" rel="noopener noreferrer">Google’s app-password instructions</a></p><?php endif; ?>
                    </div>
                </div>
            <?php
            endforeach; ?>
            <?php submit_button('Save Email Settings'); ?>
        </form>
    </div>
    <?php
}
