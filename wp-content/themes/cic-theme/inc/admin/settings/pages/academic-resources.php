<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * 5. Academics & Resources Settings Page
 */
function cic_render_academics_page()
{
    $settings = cic_get_academics_settings(); ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('academics'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php settings_fields('cic_academics_settings_group'); ?>
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-welcome-learn-more"></span> <?php esc_html_e(
                        'Academics & Resources Section',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Keep 3 to 5 groups under Academics & Resources. Each group can have its own resource links.',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-field-group">
                        <label for="acad_section_title"><?php esc_html_e(
                            'Section Heading',
                            'cic-theme',
                        ); ?></label>
                        <input type="text" id="acad_section_title" name="cic_academics_settings[section_title]" value="<?php echo esc_attr(
                            $settings['section_title'],
                        ); ?>" class="large-text" placeholder="Academics & Resources">
                    </div>

                    <!-- Columns Repeater -->
                    <div class="cic-repeater" id="academics-cols-repeater" style="margin-top: 20px;">
                        <label><strong><?php esc_html_e(
                            'Columns & Academic Items',
                            'cic-theme',
                        ); ?></strong></label>
                        
                        <div class="cic-repeater-cards cic-repeater-items" data-name="cic_academics_settings[columns]">
                            <?php if (!empty($settings['columns'])):
                                foreach ($settings['columns'] as $c_idx => $col):

                                    $c_title = isset($col['col_title']) ? $col['col_title'] : '';
                                    $items = isset($col['items']) ? $col['items'] : [];
                                    ?>
                                <div class="cic-repeater-row cic-card-item cic-acad-col-item">
                                    <div class="cic-card-item-header">
                                        <span class="cic-row-handle"><span class="dashicons dashicons-menu"></span></span>
                                        <h4 class="cic-card-item-title"><?php echo !empty($c_title)
                                            ? esc_html($c_title)
                                            : 'Column #' . ($c_idx + 1); ?></h4>
                                        <button type="button" class="button-link cic-row-delete-btn text-danger" title="Delete Column"><span class="dashicons dashicons-trash"></span></button>
                                    </div>
                                    <div class="cic-card-item-body">
                                        <div class="cic-field-group">
                                            <label><?php esc_html_e(
                                                'Column Title',
                                                'cic-theme',
                                            ); ?></label>
                                            <input type="text" name="cic_academics_settings[columns][<?php echo $c_idx; ?>][col_title]" value="<?php echo esc_attr(
    $c_title,
); ?>" class="regular-text acad-col-title-input" placeholder="e.g. Postgraduate Taught" required>
                                        </div>

                                        <!-- Sub items for this column -->
                                        <div class="cic-sub-repeater" style="margin-top: 10px;">
                                            <label><?php esc_html_e(
                                                'Items / Programs in this column:',
                                                'cic-theme',
                                            ); ?></label>
                                            <table class="widefat cic-repeater-table" style="margin-top: 5px;">
                                                <thead>
                                                    <tr>
                                                        <th><?php esc_html_e(
                                                            'Link Title',
                                                            'cic-theme',
                                                        ); ?></th>
                                                        <th><?php esc_html_e(
                                                            'Link Destination URL',
                                                            'cic-theme',
                                                        ); ?></th>
                                                        <th style="width: 40px;"></th>
                                                    </tr>
                                                </thead>
                                                <tbody class="cic-sub-repeater-items" data-parent-idx="<?php echo $c_idx; ?>">
                                                    <?php if (!empty($items)):
                                                        foreach ($items as $i_idx => $item):

                                                            $i_title = isset($item['title'])
                                                                ? $item['title']
                                                                : '';
                                                            $i_url = isset($item['url'])
                                                                ? $item['url']
                                                                : '';
                                                            ?>
                                                        <tr class="cic-sub-row">
                                                            <td>
                                                                <input type="text" name="cic_academics_settings[columns][<?php echo $c_idx; ?>][items][<?php echo $i_idx; ?>][title]" value="<?php echo esc_attr(
    $i_title,
); ?>" class="regular-text" placeholder="Title">
                                                            </td>
                                                            <td>
                                                                <input type="text" name="cic_academics_settings[columns][<?php echo $c_idx; ?>][items][<?php echo $i_idx; ?>][url]" value="<?php echo esc_attr(
    $i_url,
); ?>" class="regular-text" placeholder="URL">
                                                            </td>
                                                            <td>
                                                                <button type="button" class="button-link cic-sub-row-delete-btn text-danger" title="Delete Item"><span class="dashicons dashicons-trash"></span></button>
                                                            </td>
                                                        </tr>
                                                    <?php
                                                        endforeach;
                                                    endif; ?>
                                                </tbody>
                                            </table>
                                            <div style="margin-top: 5px;">
                                                <button type="button" class="button button-small cic-sub-add-item-btn" data-parent-idx="<?php echo $c_idx; ?>"><span class="dashicons dashicons-plus"></span> <?php esc_html_e(
    'Add Item',
    'cic-theme',
); ?></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php
                                endforeach;
                            endif; ?>
                        </div>
                        <div style="margin-top: 15px;">
                            <button type="button" class="button button-secondary cic-repeater-add-acad-col-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e(
                                'Add Column',
                                'cic-theme',
                            ); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Academics Changes', 'cic-theme'), 'primary'); ?>
        </form>
    </div>
    <?php
}
