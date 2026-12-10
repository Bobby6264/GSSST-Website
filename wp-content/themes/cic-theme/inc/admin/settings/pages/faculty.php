<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Faculty Page Settings View
 */
function cic_render_faculty_page_settings()
{
    if (!current_user_can('manage_options')) {
        return;
    }

    if (
        isset($_POST['cic_faculty_settings_submit']) &&
        check_admin_referer('cic_save_faculty_settings')
    ) {
        foreach (['cic_faculty_banner_title', 'cic_faculty_banner_subtitle'] as $option) {
            if (is_string($_POST[$option] ?? null)) {
                update_option($option, sanitize_text_field(wp_unslash($_POST[$option])));
            }
        }
        add_settings_error('cic_faculty_page', 'saved', 'Faculty Page Settings Saved.', 'success');
        cic_admin_settings_notifications();
    }

    $title = get_option('cic_faculty_banner_title', 'Faculty Directory');
    $subtitle = get_option(
        'cic_faculty_banner_subtitle',
        'Meet our distinguished faculty driving the future of Telecommunication at IIT KGP',
    );
    ?>
    <div class="wrap cic-admin-wrap">
        <div class="cic-admin-content">
            <h1 class="wp-heading-inline"><?php esc_html_e(
                'Faculty Page Settings',
                'cic-theme',
            ); ?></h1>
            <p>
                <?php if (current_user_can('create_users')): ?>
                    <a class="button button-primary" href="<?php echo esc_url(
                        cic_add_user_url('faculty'),
                    ); ?>">Add Faculty</a>
                <?php endif; ?>
                <?php if (current_user_can('list_users')): ?>
                    <a class="button" href="<?php echo esc_url(
                        admin_url('users.php?role=faculty'),
                    ); ?>">List Faculty</a>
                <?php endif; ?>
                <a class="button" href="<?php echo esc_url(
                    home_url('/faculty/'),
                ); ?>">View Faculty Directory</a>
            </p>
            <p class="description"><?php esc_html_e(
                'Manage the title and subtitle for the Faculty Directory page.',
                'cic-theme',
            ); ?></p>
            
            <form method="post" action="">
                <?php wp_nonce_field('cic_save_faculty_settings'); ?>
                

                <div class="cic-admin-card">
                    <h3><span class="dashicons dashicons-edit"></span> Header Text Content</h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label>Banner Title</label></th>
                            <td>
                                <input type="text" name="cic_faculty_banner_title" value="<?php echo esc_attr(
                                    $title,
                                ); ?>" class="large-text">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label>Banner Subtitle</label></th>
                            <td>
                                <textarea name="cic_faculty_banner_subtitle" rows="3" class="large-text"><?php echo esc_attr(
                                    $subtitle,
                                ); ?></textarea>
                            </td>
                        </tr>
                    </table>
                </div>


                <p class="submit">
                    <button type="submit" name="cic_faculty_settings_submit" class="button button-primary button-hero">Save Faculty Settings</button>
                </p>
            </form>
        </div>
    </div>
    <?php
}
