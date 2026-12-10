<?php

if (!defined('ABSPATH')) {
    exit();
} ?>
<!-- FOOTER SETTINGS -->
        <form method="post" action="options.php" class="cic-admin-form">
            <?php settings_fields('cic_footer_settings_group'); ?>

            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-editor-kitchensink"></span> <?php esc_html_e(
                        'Footer: Branding & Address',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Configure the department information in the footer.',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-field-group">
                        <label for="footer_brand_title"><?php esc_html_e(
                            'Footer Brand Title',
                            'cic-theme',
                        ); ?></label>
                        <input type="text" id="footer_brand_title" name="cic_footer_settings[brand_title]" value="<?php echo esc_attr(
                            $footer['brand_title'],
                        ); ?>" class="large-text" placeholder="G.S. Sanyal School of Telecommunication">
                    </div>

                    <div class="cic-field-group">
                        <label for="footer_brand_address"><?php esc_html_e(
                            'Footer Address',
                            'cic-theme',
                        ); ?></label>
                        <textarea id="footer_brand_address" name="cic_footer_settings[brand_address]" rows="2" class="large-text"><?php echo esc_textarea(
                            $footer['brand_address'],
                        ); ?></textarea>
                    </div>

                    <div class="cic-field-group">
                        <label><?php esc_html_e(
                            'Footer Crest / Logo Image',
                            'cic-theme',
                        ); ?></label>
                        <div class="cic-media-picker-group">
                            <div class="cic-media-preview-box cic-logo-preview">
                                <img src="<?php echo esc_url(
                                    $footer['brand_logo_url'],
                                ); ?>" alt="Footer Logo" class="cic-img-preview" style="<?php echo empty(
    $footer['brand_logo_url']
)
    ? 'display:none;'
    : ''; ?>">
                                <div class="cic-placeholder" style="<?php echo !empty(
                                    $footer['brand_logo_url']
                                )
                                    ? 'display:none;'
                                    : ''; ?>"><span class="dashicons dashicons-format-image"></span></div>
                            </div>
                            <div>
                                <input type="text" name="cic_footer_settings[brand_logo_url]" value="<?php echo esc_attr(
                                    $footer['brand_logo_url'],
                                ); ?>" class="regular-text cic-media-url-input" placeholder="Logo URL">
                                <button type="button" class="button cic-media-upload-btn"><span class="dashicons dashicons-upload"></span> <?php esc_html_e(
                                    'Choose Logo',
                                    'cic-theme',
                                ); ?></button>
                                <?php cic_image_frame_controls(
                                    'cic_footer_settings[brand_logo_frame]',
                                    $footer['brand_logo_url'],
                                    $footer['brand_logo_frame'] ?? [],
                                    'logo',
                                    50,
                                ); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Links Columns -->
            <div class="cic-admin-grid-2">
                <!-- Quick Links -->
                <div class="cic-admin-card">
                    <div class="cic-card-header">
                        <h3><span class="dashicons dashicons-admin-links"></span> <?php esc_html_e(
                            'Footer Quick Links',
                            'cic-theme',
                        ); ?></h3>
                    </div>
                    <div class="cic-card-body">
                        <div class="cic-repeater" id="footer-quick-links-repeater">
                            <table class="widefat cic-repeater-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e('Link Title', 'cic-theme'); ?></th>
                                        <th><?php esc_html_e(
                                            'Destination URL',
                                            'cic-theme',
                                        ); ?></th>
                                        <th style="width: 40px;"></th>
                                    </tr>
                                </thead>
                                <tbody class="cic-repeater-items" data-name="cic_footer_settings[quick_links]">
                                    <?php if (!empty($footer['quick_links'])):
                                        foreach ($footer['quick_links'] as $index => $item):

                                            $t = isset($item['title']) ? $item['title'] : '';
                                            $u = isset($item['url']) ? $item['url'] : '';
                                            ?>
                                        <tr class="cic-repeater-row">
                                            <td><input type="text" name="cic_footer_settings[quick_links][<?php echo $index; ?>][title]" value="<?php echo esc_attr(
    $t,
); ?>" class="regular-text" placeholder="Title"></td>
                                            <td><input type="text" name="cic_footer_settings[quick_links][<?php echo $index; ?>][url]" value="<?php echo esc_attr(
    $u,
); ?>" class="regular-text" placeholder="URL"></td>
                                            <td><button type="button" class="button-link cic-row-delete-btn text-danger"><span class="dashicons dashicons-trash"></span></button></td>
                                        </tr>
                                    <?php
                                        endforeach;
                                    endif; ?>
                                </tbody>
                            </table>
                            <div style="margin-top: 8px;">
                                <button type="button" class="button button-secondary cic-repeater-add-quick-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e(
                                    'Add Quick Link',
                                    'cic-theme',
                                ); ?></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Academics Links -->
                <div class="cic-admin-card">
                    <div class="cic-card-header">
                        <h3><span class="dashicons dashicons-book"></span> <?php esc_html_e(
                            'Footer Academics Links',
                            'cic-theme',
                        ); ?></h3>
                    </div>
                    <div class="cic-card-body">
                        <div class="cic-repeater" id="footer-acad-links-repeater">
                            <table class="widefat cic-repeater-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e('Link Title', 'cic-theme'); ?></th>
                                        <th><?php esc_html_e(
                                            'Destination URL',
                                            'cic-theme',
                                        ); ?></th>
                                        <th style="width: 40px;"></th>
                                    </tr>
                                </thead>
                                <tbody class="cic-repeater-items" data-name="cic_footer_settings[academics_links]">
                                    <?php if (!empty($footer['academics_links'])):
                                        foreach ($footer['academics_links'] as $index => $item):

                                            $t = isset($item['title']) ? $item['title'] : '';
                                            $u = isset($item['url']) ? $item['url'] : '';
                                            ?>
                                        <tr class="cic-repeater-row">
                                            <td><input type="text" name="cic_footer_settings[academics_links][<?php echo $index; ?>][title]" value="<?php echo esc_attr(
    $t,
); ?>" class="regular-text" placeholder="Title"></td>
                                            <td><input type="text" name="cic_footer_settings[academics_links][<?php echo $index; ?>][url]" value="<?php echo esc_attr(
    $u,
); ?>" class="regular-text" placeholder="URL"></td>
                                            <td><button type="button" class="button-link cic-row-delete-btn text-danger"><span class="dashicons dashicons-trash"></span></button></td>
                                        </tr>
                                    <?php
                                        endforeach;
                                    endif; ?>
                                </tbody>
                            </table>
                            <div style="margin-top: 8px;">
                                <button type="button" class="button button-secondary cic-repeater-add-acad-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e(
                                    'Add Academics Link',
                                    'cic-theme',
                                ); ?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Location Map -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-location"></span> <?php esc_html_e(
                        'Footer: Department Location & Interactive Map',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Configure the interactive location map shown on the right side of the footer (e.g. Takshashila Building, IIT Kharagpur).',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-field-group">
                        <label>
                            <input type="checkbox" name="cic_footer_settings[show_map]" value="1" <?php checked(
                                !empty($footer['show_map']),
                                1,
                            ); ?>>
                            <strong><?php esc_html_e(
                                'Display Location Map in Footer (Right Column)',
                                'cic-theme',
                            ); ?></strong>
                        </label>
                    </div>

                    <div class="cic-fields-grid-2" style="margin-top: 15px;">
                        <div class="cic-field-group">
                            <label for="footer_map_title"><?php esc_html_e(
                                'Map Column Title',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="footer_map_title" name="cic_footer_settings[map_title]" value="<?php echo esc_attr(
                                !empty($footer['map_title']) ? $footer['map_title'] : 'FIND US',
                            ); ?>" class="regular-text" placeholder="FIND US">
                        </div>

                        <div class="cic-field-group">
                            <label for="footer_map_location_name"><?php esc_html_e(
                                'Location Caption / Venue',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="footer_map_location_name" name="cic_footer_settings[map_location_name]" value="<?php echo esc_attr(
                                !empty($footer['map_location_name'])
                                    ? $footer['map_location_name']
                                    : 'Takshashila Building, IIT Kharagpur',
                            ); ?>" class="regular-text" placeholder="Takshashila Building, IIT Kharagpur">
                        </div>
                    </div>

                    <div class="cic-field-group" style="margin-top: 15px;">
                        <label for="footer_map_embed_url"><?php esc_html_e(
                            'Google Map Embed URL',
                            'cic-theme',
                        ); ?></label>
                        <input type="text" id="footer_map_embed_url" name="cic_footer_settings[map_embed_url]" value="<?php echo esc_attr(
                            !empty($footer['map_embed_url'])
                                ? $footer['map_embed_url']
                                : 'https://maps.google.com/maps?q=Takshashila+Building,+IIT+Kharagpur&t=&z=16&ie=UTF8&iwloc=&output=embed',
                        ); ?>" class="large-text" placeholder="https://maps.google.com/maps?...">
                        <p class="description"><?php esc_html_e(
                            'Google Maps embed URL for the iframe. Points to Takshashila Building, IIT Kharagpur by default.',
                            'cic-theme',
                        ); ?></p>
                    </div>
                </div>
            </div>

            <!-- Contact Information & Bottom Row -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-email-alt"></span> <?php esc_html_e(
                        'Footer Contact Us & Legal',
                        'cic-theme',
                    ); ?></h3>
                </div>
                <div class="cic-card-body">
                    <div class="cic-fields-grid-2">
                        <div class="cic-field-group">
                            <label for="contact_email"><?php esc_html_e(
                                'Contact Email Address',
                                'cic-theme',
                            ); ?></label>
                            <input type="email" id="contact_email" name="cic_footer_settings[contact_email]" value="<?php echo esc_attr(
                                $footer['contact_email'],
                            ); ?>" class="regular-text" placeholder="head@gssst.iitkgp.ac.in">
                        </div>

                        <div class="cic-field-group">
                            <label for="contact_phone"><?php esc_html_e(
                                'Contact Phone Number',
                                'cic-theme',
                            ); ?></label>
                            <input type="text" id="contact_phone" name="cic_footer_settings[contact_phone]" value="<?php echo esc_attr(
                                $footer['contact_phone'],
                            ); ?>" class="regular-text" placeholder="+91-3222-282227">
                        </div>
                    </div>

                    <div class="cic-field-group" style="margin-top: 15px;">
                        <label for="copyright_text"><?php esc_html_e(
                            'Copyright Notice',
                            'cic-theme',
                        ); ?></label>
                        <input type="text" id="copyright_text" name="cic_footer_settings[copyright_text]" value="<?php echo esc_attr(
                            $footer['copyright_text'],
                        ); ?>" class="large-text" placeholder="© 2026 IIT Kharagpur. All Rights Reserved.">
                    </div>

                    <!-- Legal links repeater -->
                    <div class="cic-repeater" id="footer-legal-links-repeater" style="margin-top: 15px;">
                        <label><strong><?php esc_html_e(
                            'Footer Legal Links (e.g. Privacy Policy, Terms of Use)',
                            'cic-theme',
                        ); ?></strong></label>
                        <table class="widefat cic-repeater-table" style="margin-top: 8px;">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Link Title', 'cic-theme'); ?></th>
                                    <th><?php esc_html_e('Destination URL', 'cic-theme'); ?></th>
                                    <th style="width: 40px;"></th>
                                </tr>
                            </thead>
                            <tbody class="cic-repeater-items" data-name="cic_footer_settings[legal_links]">
                                <?php if (!empty($footer['legal_links'])):
                                    foreach ($footer['legal_links'] as $index => $item):

                                        $t = isset($item['title']) ? $item['title'] : '';
                                        $u = isset($item['url']) ? $item['url'] : '';
                                        ?>
                                    <tr class="cic-repeater-row">
                                        <td><input type="text" name="cic_footer_settings[legal_links][<?php echo $index; ?>][title]" value="<?php echo esc_attr(
    $t,
); ?>" class="regular-text" placeholder="Privacy Policy"></td>
                                        <td><input type="text" name="cic_footer_settings[legal_links][<?php echo $index; ?>][url]" value="<?php echo esc_attr(
    $u,
); ?>" class="regular-text" placeholder="#"></td>
                                        <td><button type="button" class="button-link cic-row-delete-btn text-danger"><span class="dashicons dashicons-trash"></span></button></td>
                                    </tr>
                                <?php
                                    endforeach;
                                endif; ?>
                            </tbody>
                        </table>
                        <div style="margin-top: 8px;">
                            <button type="button" class="button button-secondary cic-repeater-add-legal-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e(
                                'Add Legal Link',
                                'cic-theme',
                            ); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Footer Settings', 'cic-theme'), 'primary'); ?>
        </form>
