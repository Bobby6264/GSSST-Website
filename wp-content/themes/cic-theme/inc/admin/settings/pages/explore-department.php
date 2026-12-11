<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * 4. Explore Our Department Settings Page
 */
function cic_render_dept_page()
{
    $settings = cic_get_dept_settings(); ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('dept'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php settings_fields('cic_dept_settings_group'); ?>
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-grid-view"></span> <?php esc_html_e(
                        'Explore Department Section',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Keep 3 to 5 cards under Explore Our Department.',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-field-group">
                        <label for="section_title"><?php esc_html_e(
                            'Section Heading',
                            'cic-theme',
                        ); ?></label>
                        <input type="text" id="section_title" name="cic_dept_settings[section_title]" value="<?php echo esc_attr(
                            $settings['section_title'],
                        ); ?>" class="large-text" placeholder="Explore Our Department">
                    </div>
                    <div class="cic-field-group">
                        <label for="dept_section_description"><?php esc_html_e(
                            'Section Introduction',
                            'cic-theme',
                        ); ?></label>
                        <textarea id="dept_section_description" name="cic_dept_settings[section_description]" rows="2" class="large-text"><?php echo esc_textarea(
                            $settings['section_description'],
                        ); ?></textarea>
                    </div>

                    <!-- Department Cards Repeater -->
                    <div class="cic-repeater" id="dept-cards-repeater" style="margin-top: 20px;">
                        <label><strong><?php esc_html_e(
                            'Department Cards (Add, Edit, Delete, Reorder)',
                            'cic-theme',
                        ); ?></strong></label>
                        
                        <div class="cic-repeater-cards cic-repeater-items" data-name="cic_dept_settings[cards]">
                            <?php if (!empty($settings['cards'])):
                                foreach ($settings['cards'] as $index => $card):

                                    $title = isset($card['title']) ? $card['title'] : '';
                                    $desc = isset($card['description']) ? $card['description'] : '';
                                    $b_text = isset($card['btn_text']) ? $card['btn_text'] : '';
                                    $b_url = isset($card['btn_url']) ? $card['btn_url'] : '';
                                    $icon = isset($card['icon_type']) ? $card['icon_type'] : 'chip';
                                    ?>
                                <div class="cic-repeater-row cic-card-item">
                                    <div class="cic-card-item-header">
                                        <span class="cic-row-handle"><span class="dashicons dashicons-menu"></span></span>
                                        <h4 class="cic-card-item-title"><?php echo !empty($title)
                                            ? esc_html($title)
                                            : 'Card #' . ($index + 1); ?></h4>
                                        <button type="button" class="button-link cic-row-delete-btn text-danger" title="Delete Card"><span class="dashicons dashicons-trash"></span></button>
                                    </div>
                                    <div class="cic-card-item-body">
                                        <div class="cic-fields-grid-2">
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e(
                                                    'Card Title',
                                                    'cic-theme',
                                                ); ?></label>
                                                <input type="text" name="cic_dept_settings[cards][<?php echo $index; ?>][title]" value="<?php echo esc_attr(
    $title,
); ?>" class="regular-text card-title-input" placeholder="e.g. Research & Innovation" required>
                                            </div>
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e(
                                                    'Card Icon',
                                                    'cic-theme',
                                                ); ?></label>
                                                <select name="cic_dept_settings[cards][<?php echo $index; ?>][icon_type]">
                                                    <option value="chip" <?php selected(
                                                        $icon,
                                                        'chip',
                                                    ); ?>>Microchip / Processor (Research)</option>
                                                    <option value="users" <?php selected(
                                                        $icon,
                                                        'users',
                                                    ); ?>>Users / Team (Faculty & Staff)</option>
                                                    <option value="award" <?php selected(
                                                        $icon,
                                                        'award',
                                                    ); ?>>Award / Trophy (Awards)</option>
                                                    <option value="book" <?php selected(
                                                        $icon,
                                                        'book',
                                                    ); ?>>Book / Graduation (Academics)</option>
                                                    <option value="flask" <?php selected(
                                                        $icon,
                                                        'flask',
                                                    ); ?>>Flask / Science (Labs)</option>
                                                    <option value="laptop" <?php selected(
                                                        $icon,
                                                        'laptop',
                                                    ); ?>>Laptop / Code (Technology)</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="cic-field-group">
                                            <label><?php esc_html_e(
                                                'Card Description',
                                                'cic-theme',
                                            ); ?></label>
                                            <textarea name="cic_dept_settings[cards][<?php echo $index; ?>][description]" rows="2" class="large-text" placeholder="Short description..."><?php echo esc_textarea(
    $desc,
); ?></textarea>
                                        </div>

                                        <div class="cic-fields-grid-2">
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e(
                                                    'Button Text',
                                                    'cic-theme',
                                                ); ?></label>
                                                <input type="text" name="cic_dept_settings[cards][<?php echo $index; ?>][btn_text]" value="<?php echo esc_attr(
    $b_text,
); ?>" class="regular-text" placeholder="Explore">
                                            </div>
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e(
                                                    'Button Destination URL',
                                                    'cic-theme',
                                                ); ?></label>
                                                <input type="text" name="cic_dept_settings[cards][<?php echo $index; ?>][btn_url]" value="<?php echo esc_attr(
    $b_url,
); ?>" class="regular-text" placeholder="https://... or #">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php
                                endforeach;
                            endif; ?>
                        </div>
                        <div style="margin-top: 15px;">
                            <button type="button" class="button button-secondary cic-repeater-add-dept-card-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e(
                                'Add Department Card',
                                'cic-theme',
                            ); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Department Changes', 'cic-theme'), 'primary'); ?>
        </form>
    </div>
    <?php
}
