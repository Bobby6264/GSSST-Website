<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * 3. About Us & Head's Message Settings Page
 */
function cic_render_about_head_page()
{
    $settings = cic_get_about_head_settings(); ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('about-head'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php settings_fields('cic_about_head_settings_group'); ?>
            <!-- About Us Section -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-welcome-learn-more"></span> <?php esc_html_e(
                        'About the School Card Settings',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Configure the introductory description, visibility line limits, and key info table.',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-fields-grid-2">
                        <div class="cic-field-group">
                            <label for="about_title"><?php esc_html_e(
                                'Section Title',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="about_title" name="cic_about_head_settings[about_title]" value="<?php echo esc_attr(
                                $settings['about_title'],
                            ); ?>" class="large-text" placeholder="About the School">
                        </div>

                        <div class="cic-field-group">
                            <label for="established_text"><?php esc_html_e(
                                'Established Tag / Pill',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="established_text" name="cic_about_head_settings[established_text]" value="<?php echo esc_attr(
                                $settings['established_text'],
                            ); ?>" class="regular-text" placeholder="Established 1996">
                        </div>
                    </div>

                    <div class="cic-field-group">
                        <label for="about_body"><?php esc_html_e(
                            'About Us Paragraphs / Content',
                            'cic-theme',
                        ); ?></label>
                        <?php wp_editor($settings['about_body'], 'about_body', [
                            'textarea_name' => 'cic_about_head_settings[about_body]',
                            'textarea_rows' => 8,
                            'media_buttons' => false,
                            'quicktags' => true,
                            'tinymce' => [
                                'toolbar1' =>
                                    'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo,cic_image_framing',
                                'toolbar2' => '',
                            ],
                        ]); ?>
                        <p class="description"><?php esc_html_e(
                            'Use the visual toolbar to format paragraphs, headings, bold text and lists. The complete content is preserved when saved.',
                            'cic-theme',
                        ); ?></p>
                    </div>

                    <div class="cic-fields-grid-3">
                        <div class="cic-field-group">
                            <label for="visible_lines"><?php esc_html_e(
                                'Visible Lines Limit',
                                'cic-theme',
                            ); ?></label>
                            <input type="number" id="visible_lines" name="cic_about_head_settings[visible_lines]" value="<?php echo esc_attr(
                                $settings['visible_lines'],
                            ); ?>" min="0" step="1" class="small-text" aria-describedby="visible-lines-help">
                            <p class="description" id="visible-lines-help"><?php esc_html_e(
                                'Count lines separated by an explicit line break or a new paragraph. Screen wrapping does not count. Use 0 to show all text.',
                                'cic-theme',
                            ); ?></p>
                        </div>

                        <div class="cic-field-group">
                            <label for="read_more_text"><?php esc_html_e(
                                'Read More Button Label',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="read_more_text" name="cic_about_head_settings[read_more_text]" value="<?php echo esc_attr(
                                $settings['read_more_text'],
                            ); ?>" class="regular-text" placeholder="Read more about the School">
                        </div>

                        <div class="cic-field-group">
                            <label for="read_more_url"><?php esc_html_e(
                                'Read More Button URL',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="read_more_url" name="cic_about_head_settings[read_more_url]" value="<?php echo esc_attr(
                                $settings['read_more_url'],
                            ); ?>" class="regular-text" placeholder="https://... or #">
                        </div>
                    </div>

                    <!-- Details Table Repeater -->
                    <div class="cic-repeater" id="about-details-repeater" style="margin-top: 20px;">
                        <label><strong><?php esc_html_e(
                            'About the School Key Details Table (Edit, Delete, Update)',
                            'cic-theme',
                        ); ?></strong></label>
                        <p class="description"><?php esc_html_e(
                            'Rows shown in the key information box (e.g. Location, Affiliation, Accreditation).',
                            'cic-theme',
                        ); ?></p>
                        
                        <table class="widefat cic-repeater-table" style="margin-top: 8px;">
                            <thead>
                                <tr>
                                    <th style="width: 30px;"></th>
                                    <th><?php esc_html_e(
                                        'Label (e.g. Location)',
                                        'cic-theme',
                                    ); ?></th>
                                    <th><?php esc_html_e(
                                        'Value (e.g. IIT Campus, Kharagpur)',
                                        'cic-theme',
                                    ); ?></th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody class="cic-repeater-items" data-name="cic_about_head_settings[details_table]">
                                <?php if (!empty($settings['details_table'])):
                                    foreach ($settings['details_table'] as $index => $row):

                                        $label = isset($row['label']) ? $row['label'] : '';
                                        $value = isset($row['value']) ? $row['value'] : '';
                                        ?>
                                    <tr class="cic-repeater-row">
                                        <td class="cic-row-handle"><span class="dashicons dashicons-menu"></span></td>
                                        <td>
                                            <input type="text" name="cic_about_head_settings[details_table][<?php echo $index; ?>][label]" value="<?php echo esc_attr(
    $label,
); ?>" class="regular-text" placeholder="Label">
                                        </td>
                                        <td>
                                            <input type="text" name="cic_about_head_settings[details_table][<?php echo $index; ?>][value]" value="<?php echo esc_attr(
    $value,
); ?>" class="regular-text" placeholder="Value">
                                        </td>
                                        <td>
                                            <button type="button" class="button-link cic-row-delete-btn text-danger" title="Delete Row"><span class="dashicons dashicons-trash"></span></button>
                                        </td>
                                    </tr>
                                <?php
                                    endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                        <div style="margin-top: 8px;">
                            <button type="button" class="button button-secondary cic-repeater-add-detail-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e(
                                'Add Detail Row',
                                'cic-theme',
                            ); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Head's Message Section -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-id-alt"></span> <?php esc_html_e(
                        'Message from the Head Section',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Edit the official message from the Head of Department and profile details.',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-fields-grid-2">
                        <div class="cic-field-group">
                            <label for="head_tagline"><?php esc_html_e(
                                'Section Tagline',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="head_tagline" name="cic_about_head_settings[head_tagline]" value="<?php echo esc_attr(
                                $settings['head_tagline'],
                            ); ?>" class="large-text" placeholder="— MESSAGE FROM THE HEAD">
                        </div>

                        <div class="cic-field-group">
                            <label for="head_title"><?php esc_html_e(
                                'Heading Title (HTML allowed)',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="head_title" name="cic_about_head_settings[head_title]" value="<?php echo esc_attr(
                                $settings['head_title'],
                            ); ?>" class="large-text" placeholder="Welcome to the G.S. Sanyal School of Telecommunication">
                        </div>
                    </div>

                    <div class="cic-field-group">
                        <label for="head_message"><?php esc_html_e(
                            'Head Message Content',
                            'cic-theme',
                        ); ?></label>
                        <?php wp_editor($settings['head_message'], 'head_message', [
                            'textarea_name' => 'cic_about_head_settings[head_message]',
                            'textarea_rows' => 8,
                            'media_buttons' => false,
                            'quicktags' => true,
                            'tinymce' => [
                                'toolbar1' =>
                                    'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo,cic_image_framing',
                                'toolbar2' => '',
                            ],
                        ]); ?>
                        <p class="description"><?php esc_html_e(
                            'You can write multiple paragraphs. Separate them with empty lines.',
                            'cic-theme',
                        ); ?></p>
                    </div>

                    <div class="cic-fields-grid-2">
                        <div class="cic-field-group">
                            <label for="head_visible_lines"><?php esc_html_e(
                                'Head’s Message — Visible Lines Limit',
                                'cic-theme',
                            ); ?></label>
                            <input type="number" id="head_visible_lines" name="cic_about_head_settings[head_visible_lines]" value="<?php echo esc_attr(
                                $settings['head_visible_lines'],
                            ); ?>" min="0" step="1" class="small-text" aria-describedby="head-visible-lines-help">
                            <p class="description" id="head-visible-lines-help"><?php esc_html_e(
                                'Count lines separated by an explicit line break or a new paragraph. Screen wrapping does not count. Use 0 to show the full message.',
                                'cic-theme',
                            ); ?></p>
                        </div>
                        <div class="cic-field-group">
                            <label for="head_read_more_text"><?php esc_html_e(
                                'Head’s Message — Read More Button Label',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="head_read_more_text" name="cic_about_head_settings[head_read_more_text]" value="<?php echo esc_attr(
                                $settings['head_read_more_text'],
                            ); ?>" class="regular-text" placeholder="Read more">
                        </div>
                    </div>

                    <div class="cic-fields-grid-3" style="margin-top: 15px;">
                        <div class="cic-field-group">
                            <label for="head_name"><?php esc_html_e(
                                'Head Name',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="head_name" name="cic_about_head_settings[head_name]" value="<?php echo esc_attr(
                                $settings['head_name'],
                            ); ?>" class="regular-text" placeholder="Prof. Vikram Desai">
                        </div>

                        <div class="cic-field-group">
                            <label for="head_role"><?php esc_html_e(
                                'Designation / Role',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="head_role" name="cic_about_head_settings[head_role]" value="<?php echo esc_attr(
                                $settings['head_role'],
                            ); ?>" class="regular-text" placeholder="Professor & Head, G.S. Sanyal School of Telecommunication">
                        </div>

                        <div class="cic-field-group">
                            <label for="head_email"><?php esc_html_e(
                                'Head Email Address',
                                'cic-theme',
                            ); ?></label>
                            <input type="email" id="head_email" name="cic_about_head_settings[head_email]" value="<?php echo esc_attr(
                                $settings['head_email'],
                            ); ?>" class="regular-text" placeholder="vdesai@gssst.iitkgp.ac.in">
                        </div>
                    </div>

                    <!-- Head Photo -->
                    <div class="cic-field-group" style="margin-top: 15px;">
                        <label><?php esc_html_e('Head Portrait Photo', 'cic-theme'); ?></label>
                        <div class="cic-media-picker-group">
                            <div class="cic-media-preview-box cic-portrait-preview">
                                <img src="<?php echo esc_url(
                                    $settings['head_photo_url'],
                                ); ?>" alt="Head Photo" class="cic-img-preview" style="<?php echo empty(
    $settings['head_photo_url']
)
    ? 'display:none;'
    : ''; ?>">
                                <div class="cic-placeholder" style="<?php echo !empty(
                                    $settings['head_photo_url']
                                )
                                    ? 'display:none;'
                                    : ''; ?>"><span class="dashicons dashicons-businessman"></span></div>
                            </div>
                            <div>
                                <input type="text" name="cic_about_head_settings[head_photo_url]" value="<?php echo esc_attr(
                                    $settings['head_photo_url'],
                                ); ?>" class="regular-text cic-media-url-input" placeholder="Image URL or upload from Media Library">
                                <button type="button" class="button cic-media-upload-btn"><span class="dashicons dashicons-upload"></span> <?php esc_html_e(
                                    'Upload / Select Photo',
                                    'cic-theme',
                                ); ?></button>
                                <button type="button" class="button-link cic-media-remove-btn text-danger" style="<?php echo empty(
                                    $settings['head_photo_url']
                                )
                                    ? 'display:none;'
                                    : ''; ?>"><?php esc_html_e(
    'Remove Photo',
    'cic-theme',
); ?></button>
                                <?php cic_image_frame_controls(
                                    'cic_about_head_settings[head_photo_frame]',
                                    $settings['head_photo_url'],
                                    $settings['head_photo_frame'] ?? [],
                                    'portrait',
                                    50,
                                ); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save About & Head Changes', 'cic-theme'), 'primary'); ?>
        </form>
    </div>
    <?php
}
