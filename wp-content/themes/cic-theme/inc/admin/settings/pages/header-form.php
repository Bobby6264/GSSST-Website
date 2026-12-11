<?php

if (!defined('ABSPATH')) {
    exit();
} ?>
<!-- HEADER SETTINGS -->
        <form method="post" action="options.php" class="cic-admin-form" style="margin-bottom: 40px;">
            <?php settings_fields('cic_header_settings_group'); ?>
            
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-heading"></span> <?php esc_html_e(
                        'Header: Branding & Logo',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Change the department name, institute subtitle, and logo shown in the top header.',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-fields-grid-2">
                        <div class="cic-field-group">
                            <label for="dept_name"><?php esc_html_e(
                                'Department Name (Title)',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="dept_name" name="cic_header_settings[dept_name]" value="<?php echo esc_attr(
                                $header['dept_name'],
                            ); ?>" class="large-text" placeholder="G.S. Sanyal School of Telecommunication" required>
                        </div>

                        <div class="cic-field-group">
                            <label for="dept_subtitle"><?php esc_html_e(
                                'Institution Subtitle',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="dept_subtitle" name="cic_header_settings[dept_subtitle]" value="<?php echo esc_attr(
                                $header['dept_subtitle'],
                            ); ?>" class="large-text" placeholder="INDIAN INSTITUTE OF TECHNOLOGY KHARAGPUR" required>
                        </div>
                    </div>

                    <!-- Logo Upload -->
                    <div class="cic-field-group" style="margin-top: 15px;">
                        <label><?php esc_html_e('Header Logo Image', 'cic-theme'); ?></label>
                        <label><?php esc_html_e(
                            'Header Logo Image (IIT KGP)',
                            'cic-theme',
                        ); ?></label>
                        <div class="cic-media-picker-group">
                            <div class="cic-media-preview-box cic-logo-preview">
                                <img src="<?php echo esc_url(
                                    $header['logo_url'],
                                ); ?>" alt="Logo Preview" class="cic-img-preview" style="<?php echo empty(
    $header['logo_url']
)
    ? 'display:none;'
    : ''; ?>">
                                <div class="cic-placeholder" style="<?php echo !empty(
                                    $header['logo_url']
                                )
                                    ? 'display:none;'
                                    : ''; ?>"><span class="dashicons dashicons-format-image"></span></div>
                            </div>
                            <div>
                                <input type="text" name="cic_header_settings[logo_url]" value="<?php echo esc_attr(
                                    $header['logo_url'],
                                ); ?>" class="regular-text cic-media-url-input" placeholder="Logo image URL">
                                <button type="button" class="button cic-media-upload-btn"><span class="dashicons dashicons-upload"></span> <?php esc_html_e(
                                    'Upload / Select Logo',
                                    'cic-theme',
                                ); ?></button>
                                <button type="button" class="button-link cic-media-remove-btn text-danger" style="<?php echo empty(
                                    $header['logo_url']
                                )
                                    ? 'display:none;'
                                    : ''; ?>"><?php esc_html_e(
    'Reset / Remove',
    'cic-theme',
); ?></button>
                                <?php cic_image_frame_controls(
                                    'cic_header_settings[logo_frame]',
                                    $header['logo_url'],
                                    $header['logo_frame'] ?? [],
                                    'logo',
                                    50,
                                ); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Department Logo Upload -->
                    <div class="cic-field-group" style="margin-top: 15px;">
                        <label><?php esc_html_e('Department Logo Image', 'cic-theme'); ?></label>
                        <div class="cic-media-picker-group">
                            <div class="cic-media-preview-box cic-logo-preview">
                                <img src="<?php echo esc_url(
                                    $header['dept_logo_url'],
                                ); ?>" alt="Dept Logo Preview" class="cic-img-preview" style="<?php echo empty(
    $header['dept_logo_url']
)
    ? 'display:none;'
    : ''; ?>">
                                <div class="cic-placeholder" style="<?php echo !empty(
                                    $header['dept_logo_url']
                                )
                                    ? 'display:none;'
                                    : ''; ?>"><span class="dashicons dashicons-format-image"></span></div>
                            </div>
                            <div>
                                <input type="text" name="cic_header_settings[dept_logo_url]" value="<?php echo esc_attr(
                                    $header['dept_logo_url'],
                                ); ?>" class="regular-text cic-media-url-input" placeholder="Department logo image URL">
                                <button type="button" class="button cic-media-upload-btn"><span class="dashicons dashicons-upload"></span> <?php esc_html_e(
                                    'Upload / Select Dept Logo',
                                    'cic-theme',
                                ); ?></button>
                                <button type="button" class="button-link cic-media-remove-btn text-danger" style="<?php echo empty(
                                    $header['dept_logo_url']
                                )
                                    ? 'display:none;'
                                    : ''; ?>"><?php esc_html_e(
    'Reset / Remove',
    'cic-theme',
); ?></button>
                                <?php cic_image_frame_controls(
                                    'cic_header_settings[dept_logo_frame]',
                                    $header['dept_logo_url'],
                                    $header['dept_logo_frame'] ?? [],
                                    'logo',
                                    50,
                                ); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hierarchical Navigation Menu Builder (Headings, Subheadings & Sub-subheadings) -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-menu-alt"></span> <?php esc_html_e(
                        'Header: Navigation Menu (Headings & Dropdowns)',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Manage the top navigation bar. Top buttons are Headings. If a Heading has Subheadings, they appear in a dropdown on hover. Subheadings can also have Sub-subheadings (up to 3 levels). You can add, edit, or delete items at each level.',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div id="cic-nav-builder" class="cic-nav-builder">
                        <div class="cic-nav-headings-list">
                            <?php if (
                                !empty($header['nav_headings']) &&
                                is_array($header['nav_headings'])
                            ):
                                foreach ($header['nav_headings'] as $h_idx => $heading):

                                    $h_title = isset($heading['title']) ? $heading['title'] : '';
                                    $h_url = isset($heading['url']) ? $heading['url'] : '';
                                    ?>
                                <div class="cic-heading-item cic-tree-card" data-heading-idx="<?php echo $h_idx; ?>">
                                    <div class="cic-tree-card-header cic-heading-header" style="cursor: grab;">
                                        <span class="cic-tree-badge badge-heading">HEADING <?php echo $h_idx +
                                            1; ?></span>
                                        <strong class="cic-heading-label-preview"><?php echo esc_html(
                                            !empty($h_title) ? $h_title : 'New Heading',
                                        ); ?></strong>
                                        <div class="cic-tree-actions">
                                            <button type="button" class="button button-small cic-move-heading-up-btn" title="<?php esc_attr_e(
                                                'Move Up',
                                                'cic-theme',
                                            ); ?>"><span class="dashicons dashicons-arrow-up-alt2"></span> <?php esc_html_e(
    'Up',
    'cic-theme',
); ?></button>
                                            <button type="button" class="button button-small cic-move-heading-down-btn" title="<?php esc_attr_e(
                                                'Move Down',
                                                'cic-theme',
                                            ); ?>"><span class="dashicons dashicons-arrow-down-alt2"></span> <?php esc_html_e(
    'Down',
    'cic-theme',
); ?></button>
                                            <button type="button" class="button-link cic-delete-heading-btn text-danger" title="Delete Heading"><span class="dashicons dashicons-trash"></span> <?php esc_html_e(
                                                'Delete',
                                                'cic-theme',
                                            ); ?></button>
                                        </div>
                                    </div>
                                    <div class="cic-tree-card-body">
                                        <div class="cic-fields-grid-2">
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e(
                                                    'Heading Label (Top-level Button)',
                                                    'cic-theme',
                                                ); ?></label>
                                                <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][title]" value="<?php echo esc_attr(
    $h_title,
); ?>" class="regular-text cic-heading-title-input" placeholder="e.g. HOME, PEOPLE, ACADEMICS" required>
                                            </div>
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e(
                                                    'Destination URL',
                                                    'cic-theme',
                                                ); ?></label>
                                                <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][url]" value="<?php echo esc_attr(
    $h_url,
); ?>" class="regular-text" placeholder="https://... or #">
                                            </div>
                                        </div>

                                        <!-- Subheadings Container -->
                                        <div class="cic-subheadings-wrapper">
                                            <div class="cic-level-header">
                                                <label><strong><span class="dashicons dashicons-arrow-down-alt2"></span> <?php esc_html_e(
                                                    'Dropdown Subheadings (Visible on hover)',
                                                    'cic-theme',
                                                ); ?></strong></label>
                                                <span class="description"><?php esc_html_e(
                                                    '(Optional) If empty, this heading acts as a direct link without a dropdown',
                                                    'cic-theme',
                                                ); ?></span>
                                            </div>
                                            <div class="cic-subheadings-list">
                                                <?php if (
                                                    !empty($heading['subheadings']) &&
                                                    is_array($heading['subheadings'])
                                                ):
                                                    foreach (
                                                        $heading['subheadings']
                                                        as $s_idx => $sub
                                                    ):

                                                        $s_title = isset($sub['title'])
                                                            ? $sub['title']
                                                            : '';
                                                        $s_url = isset($sub['url'])
                                                            ? $sub['url']
                                                            : '';
                                                        ?>
                                                    <div class="cic-subheading-item cic-tree-card-sub" data-sub-idx="<?php echo $s_idx; ?>">
                                                        <div class="cic-tree-card-header cic-subheading-header" style="cursor: grab;">
                                                            <span class="cic-tree-badge badge-subheading">SUBHEADING</span>
                                                            <strong class="cic-subheading-label-preview"><?php echo esc_html(
                                                                !empty($s_title)
                                                                    ? $s_title
                                                                    : 'New Subheading',
                                                            ); ?></strong>
                                                            <div class="cic-tree-actions">
                                                                <button type="button" class="button button-small cic-move-sub-up-btn" title="<?php esc_attr_e(
                                                                    'Move Up',
                                                                    'cic-theme',
                                                                ); ?>"><span class="dashicons dashicons-arrow-up-alt2"></span></button>
                                                                <button type="button" class="button button-small cic-move-sub-down-btn" title="<?php esc_attr_e(
                                                                    'Move Down',
                                                                    'cic-theme',
                                                                ); ?>"><span class="dashicons dashicons-arrow-down-alt2"></span></button>
                                                                <button type="button" class="button-link cic-delete-subheading-btn text-danger" title="Delete Subheading"><span class="dashicons dashicons-trash"></span> <?php esc_html_e(
                                                                    'Delete',
                                                                    'cic-theme',
                                                                ); ?></button>
                                                            </div>
                                                        </div>
                                                        <div class="cic-tree-card-body">
                                                            <div class="cic-fields-grid-2">
                                                                <div class="cic-field-group">
                                                                    <label><?php esc_html_e(
                                                                        'Subheading Label',
                                                                        'cic-theme',
                                                                    ); ?></label>
                                                                    <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][subheadings][<?php echo $s_idx; ?>][title]" value="<?php echo esc_attr(
    $s_title,
); ?>" class="regular-text cic-subheading-title-input" placeholder="e.g. Faculty Members" required>
                                                                </div>
                                                                <div class="cic-field-group">
                                                                    <label><?php esc_html_e(
                                                                        'Destination URL',
                                                                        'cic-theme',
                                                                    ); ?></label>
                                                                    <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][subheadings][<?php echo $s_idx; ?>][url]" value="<?php echo esc_attr(
    $s_url,
); ?>" class="regular-text" placeholder="https://... or #">
                                                                </div>
                                                            </div>

                                                            <!-- Sub-subheadings Container -->
                                                            <div class="cic-subsubheadings-wrapper">
                                                                <div class="cic-level-header">
                                                                    <label><strong><span class="dashicons dashicons-arrow-right-alt2"></span> <?php esc_html_e(
                                                                        'Sub-subheadings (Nested 3rd Level)',
                                                                        'cic-theme',
                                                                    ); ?></strong></label>
                                                                    <span class="description"><?php esc_html_e(
                                                                        '(Optional) Displays nested side-dropdown when hovering this subheading',
                                                                        'cic-theme',
                                                                    ); ?></span>
                                                                </div>
                                                                <div class="cic-subsubheadings-list">
                                                                    <?php if (
                                                                        !empty(
                                                                            $sub['sub_subheadings']
                                                                        ) &&
                                                                        is_array(
                                                                            $sub['sub_subheadings'],
                                                                        )
                                                                    ):
                                                                        foreach (
                                                                            $sub['sub_subheadings']
                                                                            as $ss_idx => $sub3
                                                                        ):

                                                                            $ss_title = isset(
                                                                                $sub3['title'],
                                                                            )
                                                                                ? $sub3['title']
                                                                                : '';
                                                                            $ss_url = isset(
                                                                                $sub3['url'],
                                                                            )
                                                                                ? $sub3['url']
                                                                                : '';
                                                                            ?>
                                                                        <div class="cic-subsubheading-row">
                                                                            <span class="cic-tree-badge badge-subsub">LEVEL 3</span>
                                                                            <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][subheadings][<?php echo $s_idx; ?>][sub_subheadings][<?php echo $ss_idx; ?>][title]" value="<?php echo esc_attr(
    $ss_title,
); ?>" class="regular-text" placeholder="e.g. Professors" required>
                                                                            <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][subheadings][<?php echo $s_idx; ?>][sub_subheadings][<?php echo $ss_idx; ?>][url]" value="<?php echo esc_attr(
    $ss_url,
); ?>" class="regular-text" placeholder="https://... or #">
                                                                            <button type="button" class="button-link cic-delete-subsubheading-btn text-danger" title="Delete Sub-subheading"><span class="dashicons dashicons-trash"></span></button>
                                                                        </div>
                                                                    <?php
                                                                        endforeach;
                                                                    endif; ?>
                                                                </div>
                                                                <div style="margin-top: 8px;">
                                                                    <button type="button" class="button button-small cic-add-subsubheading-btn"><span class="dashicons dashicons-plus"></span> <?php esc_html_e(
                                                                        'Add Sub-subheading',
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
                                            <div style="margin-top: 10px;">
                                                <button type="button" class="button button-secondary cic-add-subheading-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e(
                                                    'Add Subheading',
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
                        <?php
                        $total_headings =
                            !empty($header['nav_headings']) && is_array($header['nav_headings'])
                                ? count($header['nav_headings'])
                                : 0;
                        $is_heading_max = $total_headings >= 8;
                        ?>
                        <div style="margin-top: 16px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                            <button type="button" class="button button-primary cic-add-heading-btn" <?php if (
                                $is_heading_max
                            ) {
                                echo 'disabled';
                            } ?>>
                                <span class="dashicons dashicons-plus-alt2"></span> <?php echo $is_heading_max
                                    ? esc_html__('Maximum 8 Headings Reached', 'cic-theme')
                                    : esc_html__('Add Heading (Top-Level Menu)', 'cic-theme'); ?>
                            </button>
                            <span class="cic-heading-counter" style="color: #646970; font-size: 13px;">
                                (<strong id="cic-heading-count-num"><?php echo intval(
                                    $total_headings,
                                ); ?></strong>/8 allowed)
                            </span>
                            <?php if ($is_heading_max): ?>
                                <span id="cic-heading-limit-notice" style="color: #d63638; font-weight: 600; font-size: 13px;">(Maximum 8 navbar headings allowed)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Header Settings', 'cic-theme'), 'primary'); ?>
        </form>
