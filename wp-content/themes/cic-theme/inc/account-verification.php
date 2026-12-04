<?php
/** Mailbox verification for accounts created after onboarding was enabled. */
if (!defined('ABSPATH')) { exit; }

function cic_account_pending($user_id) {
    return get_user_meta($user_id, '_cic_email_status', true) === 'pending';
}

add_filter('authenticate', function ($user) {
    return $user instanceof WP_User && cic_account_pending($user->ID)
        ? new WP_Error('cic_email_pending', 'Finish setting up your account using the link in your invitation.')
        : $user;
}, PHP_INT_MAX);

add_filter('determine_current_user', function ($user_id) {
    return $user_id && cic_account_pending($user_id) ? 0 : $user_id;
}, PHP_INT_MAX);

add_filter('wp_send_new_user_notification_to_user', function ($send, $user) {
    return $send && !cic_account_pending($user->ID);
}, 10, 2);

function cic_send_account_invitation($user_id) {
    return cic_recovery_with_lock('account-' . $user_id, function () use ($user_id) {
        $user = get_userdata($user_id);
        if (!$user || !cic_account_pending($user_id)) {
            return new WP_Error('cic_invite_unavailable', 'This account is not awaiting verification.');
        }
        $sender = cic_recovery_sender();
        if (is_wp_error($sender)) { return $sender; }

        $attempt = cic_recovery_attempt('invite-account', (string) $user_id, 5, HOUR_IN_SECONDS);
        if (is_wp_error($attempt)) { return $attempt; }
        $key = get_password_reset_key($user);
        if (is_wp_error($key)) { return $key; }
        // Bind verification to the invitation we issued, even if core later generates another key.
        update_user_meta($user_id, '_cic_invite_key', hash('sha256', strtolower($user->user_email) . '|' . $key));
        $url = add_query_arg(array('key' => $key, 'login' => $user->user_login), cic_recovery_url(true));
        return cic_recovery_send_mail($user->user_email, 'GSSST — Verify your email and set your password',
            "Open this link to verify your email and choose a password:\n\n$url\n\nThe link expires in 30 minutes. Ask the department administrator for a new link if it expires.");
    });
}

function cic_register_pending_account($user_id) {
    update_user_meta($user_id, '_cic_email_status', 'pending');
    cic_send_account_invitation($user_id);
}
add_action('user_register', 'cic_register_pending_account');

function cic_render_invitation_controls($user) {
    if (!cic_account_pending($user->ID) || !current_user_can('create_users') || !current_user_can('edit_user', $user->ID)) { return; }
    $result = $_GET['cic_invitation'] ?? '';
    ?>
    <h2>Email verification</h2>
    <p>Pending verification. This user can sign in after setting a password through their invitation.</p>
    <?php if ($result === 'sent') : ?><p>Invitation sent.</p><?php endif; ?>
    <?php if ($result === 'failed') : ?><p>Invitation could not be sent. Check the mail settings and try again.</p><?php endif; ?>
    <button type="submit" class="button" form="cic-resend-invitation">Resend invitation</button>
    <p class="description">Save any email address correction before resending.</p>
    <?php
    add_action('admin_footer', function () use ($user) {
        ?>
        <form id="cic-resend-invitation" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="cic_resend_invitation">
            <input type="hidden" name="account" value="<?php echo esc_attr($user->ID); ?>">
            <?php wp_nonce_field('cic_resend_invitation_' . $user->ID, 'cic_invitation_nonce', false); ?>
        </form>
        <?php
    });
}
add_action('edit_user_profile', 'cic_render_invitation_controls');

add_action('admin_post_cic_resend_invitation', function () {
    $id = is_string($_POST['account'] ?? null) && ctype_digit($_POST['account']) ? absint($_POST['account']) : 0;
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !$id
        || !current_user_can('create_users') || !current_user_can('edit_user', $id)) {
        wp_die('You cannot send this invitation.', '', array('response' => 403));
    }
    check_admin_referer('cic_resend_invitation_' . $id, 'cic_invitation_nonce');
    $result = cic_send_account_invitation($id);
    wp_safe_redirect(add_query_arg('cic_invitation', is_wp_error($result) ? 'failed' : 'sent', get_edit_user_link($id)));
    exit;
});

add_filter('manage_users_columns', function ($columns) {
    $columns['cic_email_status'] = 'Email verification';
    return $columns;
});
add_filter('manage_users_custom_column', function ($output, $column, $id) {
    if ($column !== 'cic_email_status') { return $output; }
    if (cic_account_pending($id)) { return 'Pending verification'; }
    return get_user_meta($id, '_cic_email_status', true) === 'verified' ? 'Verified' : 'Existing account';
}, 10, 3);

add_action('profile_update', function ($id, $old_user) {
    $user = get_userdata($id);
    if (cic_account_pending($id) && $user && strcasecmp($old_user->user_email, $user->user_email) !== 0) {
        delete_user_meta($id, '_cic_invite_key');
    }
}, 20, 2);

/** Keep the current recovery email until the owner confirms its replacement. */
function cic_stage_verified_email_change($data, $update, $id) {
    if (!$update || get_user_meta($id, '_cic_email_status', true) !== 'verified') { return $data; }
    $user = get_userdata($id);
    if (!$user || strcasecmp($user->user_email, $data['user_email']) === 0) { return $data; }

    $requested = $data['user_email'];
    $data['user_email'] = $user->user_email;
    // Send only after WordPress has successfully completed the profile update.
    $notify = function ($updated_id) use ($id, $requested, &$notify) {
        if ((int) $updated_id !== (int) $id) { return; }
        remove_action('profile_update', $notify, 30);
        cic_send_email_change_confirmation($id, $requested);
    };
    add_action('profile_update', $notify, 30);
    return $data;
}
add_filter('wp_pre_insert_user_data', 'cic_stage_verified_email_change', 10, 3);

function cic_send_email_change_confirmation($id, $email) {
    if (!is_email($email)) { return; }
    cic_recovery_with_lock('account-' . $id, function () use ($id, $email) {
        $attempt = cic_recovery_attempt('change-email', (string) $id, 5, HOUR_IN_SECONDS);
        if (is_wp_error($attempt)) { return $attempt; }
        $key = wp_generate_password(32, false);
        $record = array('email' => $email, 'hash' => hash('sha256', $key), 'expires' => time() + 30 * MINUTE_IN_SECONDS);
        $previous = get_user_meta($id, '_cic_email_change', true);
        update_user_meta($id, '_cic_email_change', $record);
        $url = add_query_arg(array('cic_email_change' => $id, 'code' => $key), cic_recovery_url(true));
        $result = cic_recovery_send_mail($email, 'GSSST — Confirm your new email',
            "Confirm this address to use it for sign-in and password recovery:\n\n$url\n\nThis link expires in 30 minutes.");
        if (is_wp_error($result)) {
            if (is_array($previous)) {
                update_user_meta($id, '_cic_email_change', $previous);
            } else {
                delete_user_meta($id, '_cic_email_change');
            }
        }
    });
}

function cic_complete_email_change($id, $key) {
    if (!is_string($key) || strlen($key) !== 32 || !ctype_alnum($key)) { return false; }
    return cic_recovery_with_lock('account-' . $id, function () use ($id, $key) {
        $pending = get_user_meta($id, '_cic_email_change', true);
        if (!is_array($pending) || $pending['expires'] < time() || !hash_equals($pending['hash'], hash('sha256', $key))) { return false; }
        // Allow this single confirmed update through the staging filter.
        remove_filter('wp_pre_insert_user_data', 'cic_stage_verified_email_change', 10);
        try {
            $result = wp_update_user(array('ID' => $id, 'user_email' => $pending['email']));
        } finally {
            add_filter('wp_pre_insert_user_data', 'cic_stage_verified_email_change', 10, 3);
        }
        if (is_wp_error($result)) { return false; }
        delete_user_meta($id, '_cic_email_change');
        return true;
    });
}

add_action('admin_init', function () {
    if (get_user_meta(get_current_user_id(), '_cic_email_status', true) === 'verified') {
        remove_action('personal_options_update', 'send_confirmation_on_profile_email');
    }
});

function cic_show_pending_email_change($user) {
    $pending = get_user_meta($user->ID, '_cic_email_change', true);
    if (is_array($pending) && $pending['expires'] >= time()) {
        printf('<p>%s</p>', esc_html(sprintf('Confirm the link sent to %s before using that address to sign in or recover your account.', $pending['email'])));
    }
}
add_action('show_user_profile', 'cic_show_pending_email_change');
add_action('edit_user_profile', 'cic_show_pending_email_change');
