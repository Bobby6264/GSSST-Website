<?php

if (!defined('ABSPATH')) {
    exit();
}

function cic_render_hero_page()
{
    $settings = cic_get_hero_settings();
    $labels = [
        'light' => __('Light mode background', 'cic-theme'),
        'dark' => __('Dark mode background', 'cic-theme'),
    ];
    ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('hero'); ?>
        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php settings_fields('cic_hero_settings_group'); ?>
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><?php esc_html_e('Landing Page Backgrounds', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Choose a wide image for each theme. The banner crops images from the center on narrower screens.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <?php foreach ($labels as $mode => $label): ?>
                        <?php
                        $key = $mode . '_image_id';
                        $id = $settings[$key];
                        $url = wp_get_attachment_image_url($id, 'full');
                        $effects = cic_get_hero_effects($settings, $mode);
                        ?>
                        <fieldset class="cic-field-group cic-media-picker-group" data-hero-editor>
                            <legend><?php echo esc_html($label); ?></legend>
                            <input type="hidden" class="cic-media-id-input" name="cic_hero_settings[<?php echo esc_attr($key); ?>]" value="<?php echo esc_attr($id); ?>">
                            <div class="cic-hero-point-preview">
                                <img class="cic-img-preview" width="640" src="<?php echo esc_url($url); ?>" alt=""<?php echo $url ? '' : ' style="display: none"'; ?>>
                                <span class="cic-hero-point-markers" aria-hidden="true"></span>
                            </div>
                            <button type="button" class="button cic-media-upload-btn"><?php esc_html_e('Choose or upload image', 'cic-theme'); ?></button>
                            <button type="button" class="button cic-media-remove-btn"<?php echo $url ? '' : ' style="display: none"'; ?>><?php esc_html_e('Remove image', 'cic-theme'); ?></button>
                            <p>
                                <input type="hidden" name="cic_hero_settings[<?php echo esc_attr($mode); ?>_stars]" value="0">
                                <label><input type="checkbox" name="cic_hero_settings[<?php echo esc_attr($mode); ?>_stars]" value="1" <?php checked($effects['stars']); ?>> <?php esc_html_e('Show stars', 'cic-theme'); ?></label>
                            </p>
                            <input type="hidden" data-hero-points name="cic_hero_settings[<?php echo esc_attr($mode); ?>_points]" value="<?php echo esc_attr(wp_json_encode($effects['points'])); ?>">
                            <div data-hero-point-controls hidden>
                                <p class="description"><?php esc_html_e('Click the image to add a wave point, or add one with the button. To move an existing point, choose Place on image or edit its coordinates. Up to 12 points per image.', 'cic-theme'); ?></p>
                                <ol data-hero-point-rows></ol>
                                <button type="button" class="button" data-hero-add-point><?php esc_html_e('Add wave point', 'cic-theme'); ?></button>
                                <template>
                                    <li>
                                        <label><?php esc_html_e('Left (%)', 'cic-theme'); ?> <input type="number" min="0" max="100" step="0.01" data-axis="0"></label>
                                        <label><?php esc_html_e('Top (%)', 'cic-theme'); ?> <input type="number" min="0" max="100" step="0.01" data-axis="1"></label>
                                        <button type="button" class="button" data-hero-place-point aria-pressed="false"><?php esc_html_e('Place on image', 'cic-theme'); ?></button>
                                        <button type="button" class="button" data-hero-remove-point><?php esc_html_e('Remove point', 'cic-theme'); ?></button>
                                    </li>
                                </template>
                            </div>
                        </fieldset>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php submit_button(__('Save Hero Changes', 'cic-theme')); ?>
        </form>
    </div>
    <?php
}
