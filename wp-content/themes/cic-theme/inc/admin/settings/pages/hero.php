<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * 1. Hero Section Settings Page
 */
function cic_render_hero_page()
{
    $settings = cic_get_hero_settings(); ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('hero'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php settings_fields('cic_hero_settings_group'); ?>
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-format-aside"></span> <?php esc_html_e(
                        'Hero Copy & Headlines',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Customize the prominent text overlay displayed on the landing page hero slider.',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-field-group">
                        <label for="hero_title"><?php esc_html_e(
                            'Hero Main Title',
                            'cic-theme',
                        ); ?></label>
                        <input type="text" id="hero_title" name="cic_hero_settings[title]" value="<?php echo esc_attr(
                            $settings['title'],
                        ); ?>" class="large-text" placeholder="Advancing the Frontiers of Technology" required>
                    </div>

                    <div class="cic-field-group">
                        <label for="hero_headings">Additional rotating headings</label>
                        <textarea id="hero_headings" name="cic_hero_settings[headings]" rows="3" class="large-text"><?php echo esc_textarea(
                            $settings['headings'],
                        ); ?></textarea>
                        <p class="description">One heading per line, after the main title. Changes every 3 seconds. Leave blank for a fixed title.</p>
                    </div>

                    <div class="cic-field-group">
                        <label for="hero_subtitle"><?php esc_html_e(
                            'Hero Subtitle / Description',
                            'cic-theme',
                        ); ?></label>
                        <textarea id="hero_subtitle" name="cic_hero_settings[subtitle]" rows="3" class="large-text"><?php echo esc_textarea(
                            $settings['subtitle'],
                        ); ?></textarea>
                    </div>
                </div>
            </div>


            <!-- Action Buttons -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-button"></span> <?php esc_html_e(
                        'Hero Call-to-Action Buttons',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Manage buttons displayed on the hero banner. You can edit names, URLs, add more buttons, or remove them.',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-repeater" id="hero-buttons-repeater">
                        <table class="widefat cic-repeater-table">
                            <thead>
                                <tr>
                                    <th style="width: 30px;"></th>
                                    <th><?php esc_html_e('Button Text', 'cic-theme'); ?></th>
                                    <th><?php esc_html_e('Destination URL', 'cic-theme'); ?></th>
                                    <th style="width: 130px;"><?php esc_html_e(
                                        'Style',
                                        'cic-theme',
                                    ); ?></th>
                                    <th style="width: 100px;"><?php esc_html_e(
                                        'New Tab?',
                                        'cic-theme',
                                    ); ?></th>
                                    <th style="width: 60px;"></th>
                                </tr>
                            </thead>
                            <tbody class="cic-repeater-items" data-name="cic_hero_settings[buttons]">
                                <?php if (!empty($settings['buttons'])):
                                    foreach ($settings['buttons'] as $index => $btn):

                                        $btn_text = isset($btn['text']) ? $btn['text'] : '';
                                        $btn_url = isset($btn['url']) ? $btn['url'] : '';
                                        $btn_style = isset($btn['style'])
                                            ? $btn['style']
                                            : 'primary';
                                        $new_tab = !empty($btn['new_tab']) ? 1 : 0;
                                        ?>
                                    <tr class="cic-repeater-row">
                                        <td class="cic-row-handle"><span class="dashicons dashicons-menu"></span></td>
                                        <td>
                                            <input type="text" name="cic_hero_settings[buttons][<?php echo $index; ?>][text]" value="<?php echo esc_attr(
    $btn_text,
); ?>" class="regular-text" placeholder="e.g. Explore Programmes" required>
                                        </td>
                                        <td>
                                            <input type="text" name="cic_hero_settings[buttons][<?php echo $index; ?>][url]" value="<?php echo esc_attr(
    $btn_url,
); ?>" class="regular-text" placeholder="https://... or #" required>
                                        </td>
                                        <td>
                                            <select name="cic_hero_settings[buttons][<?php echo $index; ?>][style]">
                                                <option value="primary" <?php selected(
                                                    $btn_style,
                                                    'primary',
                                                ); ?>>Primary (Blue)</option>
                                                <option value="secondary" <?php selected(
                                                    $btn_style,
                                                    'secondary',
                                                ); ?>>Secondary (Glass)</option>
                                                <option value="outline" <?php selected(
                                                    $btn_style,
                                                    'outline',
                                                ); ?>>Outline</option>
                                            </select>
                                        </td>
                                        <td style="text-align:center;">
                                            <input type="checkbox" name="cic_hero_settings[buttons][<?php echo $index; ?>][new_tab]" value="1" <?php checked(
    $new_tab,
    1,
); ?>>
                                        </td>
                                        <td>
                                            <button type="button" class="button-link cic-row-delete-btn text-danger" title="Delete Button"><span class="dashicons dashicons-trash"></span></button>
                                        </td>
                                    </tr>
                                <?php
                                    endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                        <div style="margin-top: 12px;">
                            <button type="button" class="button button-secondary cic-repeater-add-btn-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e(
                                'Add Action Button',
                                'cic-theme',
                            ); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(
                __('Save Hero Changes', 'cic-theme'),
                'primary button-hero-save',
            ); ?>
        </form>
    </div>
    <?php
}
