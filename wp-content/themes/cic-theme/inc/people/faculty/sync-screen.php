<?php
/** Standalone institute sync for the signed-in faculty member. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_faculty_sync_profile_fields()
{
    return [
        'description' => 'Biography',
        'education' => 'Education',
        'office' => 'Office',
        'phone' => 'Phone',
        'website_url' => 'Personal website',
    ];
}

function cic_load_faculty_institute_sync()
{
    $user = wp_get_current_user();
    if (!cic_is_faculty_manager($user) || !current_user_can('edit_user', $user->ID)) {
        wp_die('This sync belongs to faculty accounts.', '', ['response' => 403]);
    }
    cic_load_faculty_sync_form($user, cic_faculty_institute_sync_url());
}

function cic_load_faculty_sync_form($user, $form_url)
{
    wp_enqueue_script('jquery');
    cic_enqueue_style('cic-faculty-sync', '/assets/admin/settings/admin-style.css');
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    check_admin_referer('cic_save_faculty_sync_' . $user->ID);
    $errors = new WP_Error();
    $fields = $_POST + ['cic_erp_revision' => ''];
    cic_validate_faculty_import_fields($errors, $user->ID, $fields);
    $source = is_string($fields['iitkgp_profile_url'] ?? null)
        ? trim(wp_unslash($fields['iitkgp_profile_url']))
        : '';
    if ($source !== '') {
        $fields['iitkgp_profile_url'] = cic_faculty_institute_source_url($source);
        if (!$fields['iitkgp_profile_url']) {
            $errors->add('cic_sync_url', 'Enter an HTTPS IIT Kharagpur faculty profile URL.');
        }
    }

    $details = [];
    foreach (cic_faculty_sync_profile_fields() as $key => $label) {
        if (!is_string($_POST['cic_sync_profile'][$key] ?? null)) {
            continue;
        }
        $value = trim(wp_unslash($_POST['cic_sync_profile'][$key]));
        if ($value === '') {
            continue;
        }
        if ($key === 'website_url') {
            $value = esc_url_raw($value, ['http', 'https']);
            if (!wp_parse_url($value, PHP_URL_HOST)) {
                $errors->add('cic_sync_website', 'Enter a full HTTP or HTTPS personal website URL.');
                continue;
            }
        } else {
            $value = $key === 'description'
                ? sanitize_textarea_field($value)
                : sanitize_text_field($value);
        }
        $details[$key] = $value;
    }
    if (!$errors->has_errors() && isset($details['description'])) {
        $result = wp_update_user([
            'ID' => $user->ID,
            'description' => wp_slash($details['description']),
        ]);
        if (is_wp_error($result)) {
            $errors->merge_from($result);
        }
        unset($details['description']);
    }
    if ($errors->has_errors()) {
        add_action('admin_notices', static function () use ($errors) {
            foreach ($errors->get_error_messages() as $message) {
                wp_admin_notice($message, ['type' => 'error']);
            }
        });
        return;
    }
    foreach ($details as $key => $value) {
        update_user_meta($user->ID, $key, wp_slash($value));
    }
    cic_save_faculty_import_fields($user->ID, $fields);
    wp_safe_redirect(add_query_arg('updated', '1', $form_url));
    exit();
}

function cic_render_faculty_institute_sync()
{
    ?>
    <div class="wrap">
        <h1>Institute Content Sync</h1>
        <p>Fetch content from your IIT Kharagpur faculty page and manage your imported records.</p>
        <?php cic_render_faculty_sync_form(wp_get_current_user(), cic_faculty_institute_sync_url()); ?>
    </div>
    <?php
}

function cic_render_faculty_sync_form($user, $form_url)
{
    if (isset($_GET['updated'])) {
        wp_admin_notice('Institute content saved.', ['type' => 'success']);
    }
    ?>
    <form id="cic-faculty-sync-form" method="post" action="<?php echo esc_url($form_url); ?>">
        <?php wp_nonce_field('cic_save_faculty_sync_' . $user->ID); ?>
        <?php cic_render_faculty_import_fields($user, wp_unslash($_POST), true); ?>
        <?php submit_button('Save Institute Content'); ?>
    </form>
    <?php
}
