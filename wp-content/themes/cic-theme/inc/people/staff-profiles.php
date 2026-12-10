<?php
/** Staff directory settings and separate WordPress staff accounts. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_add_user_url($role)
{
    return add_query_arg('cic_user_role', $role, admin_url('user-new.php'));
}

add_action('admin_menu', function () {
    add_menu_page(
        'Staff & Administration',
        'Staff & Administration',
        'manage_options',
        'cic-staff-users',
        'cic_staff_users_page',
        'dashicons-groups',
        27.2,
    );
});

function cic_staff_users_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    $page = get_page_by_path('staff');
    $banner_subtitle = $page ? trim(wp_strip_all_tags($page->post_content)) : '';
    if (
        $page &&
        current_user_can('edit_post', $page->ID) &&
        isset($_POST['cic_staff_settings_submit'])
    ) {
        check_admin_referer('cic_save_staff_settings');
        $title = is_string($_POST['cic_staff_banner_title'] ?? null)
            ? sanitize_text_field(wp_unslash($_POST['cic_staff_banner_title']))
            : '';
        $subtitle = is_string($_POST['cic_staff_banner_subtitle'] ?? null)
            ? sanitize_textarea_field(wp_unslash($_POST['cic_staff_banner_subtitle']))
            : '';
        if ($title === '' || $subtitle === '') {
            add_settings_error(
                'cic_staff_page',
                'missing',
                'Enter a staff banner title and subtitle.',
            );
        } else {
            $update = ['ID' => $page->ID, 'post_title' => $title];
            if ($subtitle !== sanitize_textarea_field($banner_subtitle)) {
                $update['post_content'] = $subtitle;
            }
            $result = wp_update_post(wp_slash($update), true);
            if (is_wp_error($result)) {
                add_settings_error('cic_staff_page', 'failed', $result->get_error_message());
            } else {
                $page = get_post($page->ID);
                $banner_subtitle = $subtitle;
                add_settings_error(
                    'cic_staff_page',
                    'saved',
                    'Staff Page Settings Saved.',
                    'success',
                );
            }
        }
        cic_admin_settings_notifications();
    }
    ?>
    <div class="wrap cic-admin-wrap">
        <div class="cic-admin-content">
            <h1 class="wp-heading-inline">Staff &amp; Administration</h1>
            <p>
                <a class="button button-primary" href="<?php echo esc_url(
                    admin_url('post-new.php?post_type=cic_staff'),
                ); ?>">Add Staff</a>
                <a class="button" href="<?php echo esc_url(
                    admin_url('edit.php?post_type=cic_staff'),
                ); ?>">List Staff</a>
                <?php if ($page && $page->post_status === 'publish'): ?>
                    <a class="button" href="<?php echo esc_url(
                        get_permalink($page),
                    ); ?>">View Staff Directory</a>
                <?php endif; ?>
            </p>
            <?php if ($page && current_user_can('edit_post', $page->ID)): ?>
                <p class="description">Manage the title and subtitle for the public Staff Directory page.</p>
                <form method="post">
                    <?php wp_nonce_field('cic_save_staff_settings'); ?>
                    <div class="cic-admin-card">
                        <h3><span class="dashicons dashicons-edit"></span> Header Text Content</h3>
                        <table class="form-table">
                            <tr>
                                <th scope="row"><label for="cic_staff_banner_title">Banner Title</label></th>
                                <td><input class="large-text" id="cic_staff_banner_title" name="cic_staff_banner_title" value="<?php echo esc_attr(
                                    $page->post_title,
                                ); ?>" required></td>
                            </tr>
                            <tr>
                                <th scope="row"><label for="cic_staff_banner_subtitle">Banner Subtitle</label></th>
                                <td><textarea class="large-text" id="cic_staff_banner_subtitle" name="cic_staff_banner_subtitle" rows="3" required><?php echo esc_textarea(
                                    $banner_subtitle,
                                ); ?></textarea></td>
                            </tr>
                        </table>
                    </div>
                    <p class="submit">
                        <button type="submit" name="cic_staff_settings_submit" class="button button-primary button-hero">Save Staff Settings</button>
                    </p>
                </form>
            <?php else: ?>
                <p>The Staff Directory page is unavailable. Check the Staff page under Pages.</p>
            <?php endif; ?>
        </div>
    </div>
    <?php
}

add_filter('parent_file', function ($parent) {
    $screen = get_current_screen();
    return $screen && $screen->post_type === 'cic_staff' ? 'cic-staff-users' : $parent;
});

add_action('user_new_form', function ($type) {
    if ($type !== 'add-new-user' || !current_user_can('create_users')) {
        return;
    }
    $requested = $_GET['cic_user_role'] ?? (isset($_GET['cic_add_faculty']) ? 'faculty' : '');
    $role = in_array($requested, ['faculty'], true) ? $requested : '';
    $submitted_role =
        isset($_POST['createuser']) && is_string($_POST['role'] ?? null)
            ? sanitize_key(wp_unslash($_POST['role']))
            : '';
    ?>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const role = document.getElementById('role');
            const requested = <?php echo wp_json_encode($submitted_role ? '' : $role); ?>;
            if (!role) return;
            if (requested && Array.from(role.options).some(option => option.value === requested)) role.value = requested;
        });
    </script>
    <?php
});

add_action('edit_user_profile', function ($user) {
    if (
        metadata_exists('user', $user->ID, 'cic_staff_profile') &&
        current_user_can('manage_options') &&
        current_user_can('edit_user', $user->ID)
    ) {
        cic_staff_user_fields($user);
    }
});

function cic_staff_user_fields($user)
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $data = (array) get_user_meta($user->ID, 'cic_staff_profile', true);
    $categories = cic_directory_types()['cic_staff']['fields']['category'][2];
    ?>
    <div id="cic-staff-user-fields">
        <h2>Staff Directory Profile</h2>
        <?php wp_nonce_field('cic_staff_profile_' . $user->ID, '_cic_staff_profile_nonce'); ?>
        <p><label><input type="checkbox" name="cic_staff_profile[visible]" value="1" <?php checked(
            !empty($data['visible']),
        ); ?>> Show in the public Staff Directory</label></p>
        <table class="form-table" role="presentation">
            <tr><th scope="row"><label for="cic-staff-category">Category</label></th><td>
                <select id="cic-staff-category" name="cic_staff_profile[category]">
                    <?php foreach ($categories as $value => $label): ?>
                        <option value="<?php echo esc_attr($value); ?>" <?php selected(
    $data['category'] ?? 'other',
    $value,
); ?>><?php echo esc_html($label); ?></option>
                    <?php endforeach; ?>
                </select>
            </td></tr>
            <?php foreach (
                [
                    'role' => 'Role / designation',
                    'office' => 'Office / location',
                    'email' => 'Public email',
                    'phone' => 'Public phone',
                ]
                as $key => $label
            ): ?>
                <tr><th scope="row"><label for="cic-staff-<?php echo esc_attr(
                    $key,
                ); ?>"><?php echo esc_html($label); ?></label></th><td>
                    <input class="regular-text" id="cic-staff-<?php echo esc_attr(
                        $key,
                    ); ?>" name="cic_staff_profile[<?php echo esc_attr(
    $key,
); ?>]" value="<?php echo esc_attr($data[$key] ?? ''); ?>">
                </td></tr>
            <?php endforeach; ?>
            <tr><th scope="row">Photo</th><td>
                <input type="hidden" id="cic-staff-photo" name="cic_staff_profile[photo_id]" value="<?php echo (int) ($data[
                    'photo_id'
                ] ?? 0); ?>">
                <div id="cic-staff-photo-preview"><?php cic_image_frame_controls(
                    'cic_staff_profile[photo_frame]',
                    wp_get_attachment_image_url((int) ($data['photo_id'] ?? 0), 'large'),
                    $data['photo_frame'] ?? [],
                ); ?></div>
                <?php if (current_user_can('upload_files')): ?>
                    <button type="button" class="button" id="cic-staff-choose-photo">Choose photo</button>
                    <button type="button" class="button" id="cic-staff-remove-photo">Remove photo</button>
                <?php endif; ?>
            </td></tr>
        </table>
    </div>
    <?php
}

function cic_staff_user_profile_values($input)
{
    $data = [];
    foreach (['category', 'role', 'office', 'email', 'phone'] as $key) {
        $data[$key] = sanitize_text_field(is_string($input[$key] ?? null) ? $input[$key] : '');
    }
    $categories = cic_directory_types()['cic_staff']['fields']['category'][2];
    if (!isset($categories[$data['category']])) {
        $data['category'] = 'other';
    }
    $data['email'] = sanitize_email($data['email']);
    $data['visible'] = ($input['visible'] ?? '') === '1';
    $photo_id = is_scalar($input['photo_id'] ?? null) ? absint($input['photo_id']) : 0;
    $data['photo_id'] = wp_attachment_is_image($photo_id) ? $photo_id : 0;
    $data['photo_frame'] = $data['photo_id']
        ? cic_submitted_image_frame($input['photo_frame'] ?? null)
        : [];
    return $data;
}

function cic_save_staff_user_fields($user_id)
{
    if (!current_user_can('manage_options') || !current_user_can('edit_user', $user_id)) {
        return;
    }
    $user = get_userdata($user_id);
    $nonce = $_POST['_cic_staff_profile_nonce'] ?? '';
    if (
        !$user ||
        !metadata_exists('user', $user_id, 'cic_staff_profile') ||
        !is_string($nonce) ||
        !wp_verify_nonce(wp_unslash($nonce), 'cic_staff_profile_' . $user_id) ||
        !is_array($_POST['cic_staff_profile'] ?? null)
    ) {
        return;
    }
    $data = cic_staff_user_profile_values(wp_unslash($_POST['cic_staff_profile']));
    update_user_meta($user_id, 'cic_staff_profile', wp_slash($data));
}

add_action('profile_update', 'cic_save_staff_user_fields');

add_action('admin_enqueue_scripts', function ($hook) {
    if (
        !in_array($hook, ['user-new.php', 'user-edit.php'], true) ||
        !current_user_can('manage_options') ||
        !current_user_can('upload_files')
    ) {
        return;
    }
    wp_enqueue_media();
    $script = '/assets/admin/people/staff-user-photo.js';
    cic_enqueue_script('cic-staff-user-photo', $script, ['media-views']);
});

function cic_staff_directory_users()
{
    $records = [];
    foreach (get_users(['meta_key' => 'cic_staff_profile']) as $user) {
        $data = (array) get_user_meta($user->ID, 'cic_staff_profile', true);
        if (empty($data['visible'])) {
            continue;
        }
        $records[] = [
            'name' => $user->display_name,
            'data' => $data,
            'photo_id' => $data['photo_id'] ?? 0,
            'photo_frame' => $data['photo_frame'] ?? [],
            'content' => '',
        ];
    }
    return $records;
}
