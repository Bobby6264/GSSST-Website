<?php $footer_settings = cic_get_footer_settings(); ?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-card-box">
            <?php
            $header_settings = cic_get_header_settings();
            $department_links = get_option('cic_department_social_links', []);
            $department_logo = !empty($header_settings['dept_logo_url'])
                ? $header_settings['dept_logo_url']
                : get_template_directory_uri() . '/assets/images/Department-logo.png';
            $iit_logo = !empty($header_settings['logo_url'])
                ? $header_settings['logo_url']
                : get_template_directory_uri() . '/assets/images/iitkgp-logo.png';
            $footer_crest = $footer_settings['brand_logo_url'] ?? '';
            $default_crest = get_template_directory_uri() . '/assets/images/iitkgp-logo.png';
            $use_footer_crest =
                $footer_crest &&
                ($footer_crest !== $default_crest ||
                    !empty($footer_settings['brand_logo_frame']));
            $iit_frame = cic_image_frame_style(
                $use_footer_crest
                    ? $footer_settings['brand_logo_frame'] ?? []
                    : $header_settings['logo_frame'] ?? [],
                'contain',
            );
            if ($use_footer_crest) {
                $iit_logo = $footer_crest;
            }
            $department_frame = cic_image_frame_style(
                $header_settings['dept_logo_frame'] ?? [],
                'contain',
            );
            $quick_links = [];
            $academics_links = [
                ['title' => 'Postgraduate Programmes', 'url' => home_url('/academics/')],
                [
                    'title' => 'MS by Research & PhD',
                    'url' => home_url('/academics/#ms-research'),
                ],
                ['title' => 'Academic Curriculum', 'url' => home_url('/curriculum/')],
                ['title' => 'Research Facilities', 'url' => cic_laboratories_section_url()],
                ['title' => 'Publications & Patents', 'url' => home_url('/research/')],
                ['title' => 'Faculty Directory', 'url' => home_url('/faculty/')],
            ];
            $add_footer_link = function (&$links, $title, $url) {
                $title = trim((string) $title);
                $url = trim((string) $url);
                if ($title === '' || $url === '' || $url === '#') {
                    return;
                }
                $links[rtrim($url, '/') . '|' . strtolower($title)] = [
                    'title' => $title,
                    'url' => $url,
                ];
            };
            $add_menu_tree = function ($items, &$links) use (
                &$add_menu_tree,
                &$add_footer_link,
            ) {
                if (empty($items) || !is_array($items)) {
                    return;
                }
                foreach ($items as $item) {
                    $add_footer_link($links, $item['title'] ?? '', $item['url'] ?? '');
                    if (!empty($item['subheadings'])) {
                        $add_menu_tree($item['subheadings'], $links);
                    }
                    if (!empty($item['sub_subheadings'])) {
                        $add_menu_tree($item['sub_subheadings'], $links);
                    }
                }
            };
            if (
                !empty($header_settings['nav_headings']) &&
                is_array($header_settings['nav_headings'])
            ) {
                foreach ($header_settings['nav_headings'] as $heading) {
                    $title = $heading['title'] ?? '';
                    $is_academics = stripos($title, 'academic') !== false;
                    $target = $is_academics ? $academics_links : $quick_links;
                    if (empty($heading['subheadings'])) {
                        $add_footer_link($target, $title, $heading['url'] ?? '');
                    }
                    $add_menu_tree($heading['subheadings'] ?? [], $target);
                }
            }
            $quick_links = array_merge(
                [
                    'login' => ['title' => 'Login', 'url' => home_url('/login/')],
                    'webmail' => [
                        'title' => 'Webmail',
                        'url' => 'https://webmail.iitkgp.ac.in/',
                    ],
                    'erp' => ['title' => 'ERP Portal', 'url' => 'https://erp.iitkgp.ac.in/'],
                    'institute' => [
                        'title' => 'Institute Home',
                        'url' => 'https://www.iitkgp.ac.in/',
                    ],
                    'internal' => ['title' => 'Internal Portal', 'url' => home_url('/login/')],
                    'resources' => ['title' => 'Resources', 'url' => home_url('/curriculum/')],
                ],
                $quick_links,
            );
            ?>

            <div class="footer-columns-grid">
                <div class="footer-brand-column">
                    <div class="footer-brand-logos">
                        <a href="<?php echo esc_url(
                                        home_url('/'),
                                    ); ?>" class="footer-brand-logo" aria-label="G.S. Sanyal School of Telecommunication home">
                            <img src="<?php echo esc_url(
                                            $department_logo,
                                        ); ?>" alt="G.S. Sanyal School of Telecommunication logo" width="92" height="92" <?php if (
                                                                                                                        $department_frame
                                                                                                                    ): ?> data-framed-logo style="<?php echo esc_attr($department_frame); ?>" <?php endif; ?>>
                        </a>
                        <span class="footer-logo-divider" aria-hidden="true"></span>
                        <a href="https://www.iitkgp.ac.in/department/GS/" class="footer-brand-logo" aria-label="IIT Kharagpur">
                            <img src="<?php echo esc_url(
                                            $iit_logo,
                                        ); ?>" alt="IIT Kharagpur crest" width="68" height="68" <?php if (
                                                                                            $iit_frame
                                                                                        ): ?> data-framed-logo style="<?php echo esc_attr($iit_frame); ?>" <?php endif; ?>>
                        </a>
                    </div>
                    <h3 class="footer-brand-title"><?php echo esc_html(
                                                        $header_settings['dept_name'] ?? $footer_settings['brand_title'],
                                                    ); ?></h3>
                    <?php if (
                        !empty($header_settings['dept_subtitle'])
                    ): ?><p class="footer-brand-subtitle"><?php echo esc_html(
                                                                    $header_settings['dept_subtitle'],
                                                                ); ?></p><?php endif; ?>
                    <?php if (
                        !empty($footer_settings['brand_address'])
                    ): ?><p class="footer-brand-address"><?php echo nl2br(
                                                                    esc_html($footer_settings['brand_address']),
                                                                ); ?></p><?php endif; ?>
                    <?php if (!empty($department_links)): ?>
                        <nav class="department-social-links" aria-label="Department social links">
                            <?php foreach ($department_links as $link):
                                if (empty($link['url'])) {
                                    continue;
                                } ?>
                                <a href="<?php echo esc_url(
                                                $link['url'],
                                            ); ?>" target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr(
                                                                                                        $link['label'] ?? 'Department website',
                                                                                                    ); ?>"><?php echo cic_social_symbol($link); ?></a>
                            <?php
                            endforeach; ?>
                        </nav>
                    <?php endif; ?>
                </div>

                <div class="footer-links-column">
                    <h4 class="footer-col-header">QUICK LINKS</h4>
                    <ul class="footer-menu-list">
                        <?php foreach (
                            $quick_links
                            as $link
                        ): ?><li><a href="<?php echo esc_url(
                                                    cic_resolve_laboratories_link($link['url']),
                                                ); ?>"><?php echo esc_html($link['title']); ?></a></li><?php endforeach; ?>
                    </ul>
                </div>

                <div class="footer-links-column">
                    <h4 class="footer-col-header">ACADEMICS &amp; RESEARCH</h4>
                    <ul class="footer-menu-list">
                        <?php foreach (
                            $academics_links
                            as $link
                        ): ?><li><a href="<?php echo esc_url(
                                                    cic_resolve_laboratories_link($link['url']),
                                                ); ?>"><?php echo esc_html($link['title']); ?></a></li><?php endforeach; ?>
                    </ul>
                </div>

                <div class="footer-contact-column">
                    <h4 class="footer-col-header">CONTACT</h4>
                    <div class="footer-contact-details">
                        <?php if (!empty($footer_settings['contact_email'])): ?>
                            <p><span class="footer-contact-label">Head of Department:</span><span>Prof. Gautam Das</span><a href="mailto:<?php echo esc_attr(
                                                                                                                                                $footer_settings['contact_email'],
                                                                                                                                            ); ?>"><?php echo esc_html(
                                            $footer_settings['contact_email'],
                                        ); ?></a></p>
                        <?php endif; ?>
                        <?php if (!empty($footer_settings['contact_phone'])): ?>
                            <p><span class="footer-contact-label">Department Office:</span><a href="tel:<?php echo esc_attr(
                                                                                                            preg_replace(
                                                                                                                '/[^0-9+]/',
                                                                                                                '',
                                                                                                                $footer_settings['contact_phone'],
                                                                                                            ),
                                                                                                        ); ?>"><?php echo esc_html(
                                            $footer_settings['contact_phone'],
                                        ); ?></a><a href="mailto:office@gssst.iitkgp.ac.in">office@gssst.iitkgp.ac.in</a></p>
                        <?php endif; ?>
                        <?php if (!empty($footer_settings['brand_address'])): ?>
                            <p><span class="footer-contact-label">Location:</span><a class="plain-location-link" href="https://www.google.com/maps/search/?api=1&amp;query=CIC+IIT+Kharagpur" target="_blank" rel="noopener noreferrer" aria-label="CIC, IIT Kharagpur on Google Maps (opens in a new tab)"><?php echo nl2br(
                                                                                                                                                                                                                                                                                                                esc_html($footer_settings['brand_address']),
                                                                                                                                                                                                                                                                                                            ); ?></a></p>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($footer_settings['show_map'])): ?>
                    <div class="footer-map-column">
                        <div class="footer-map-wrapper">
                            <iframe src="<?php echo esc_url(
                                                !empty($footer_settings['map_embed_url'])
                                                    ? $footer_settings['map_embed_url']
                                                    : 'https://maps.google.com/maps?q=Takshashila+Building,+IIT+Kharagpur&t=&z=16&ie=UTF8&iwloc=&output=embed',
                                            ); ?>" width="100%" height="220" allowfullscreen="" loading="lazy" referrerpolicy="no-referrer-when-downgrade" title="<?php echo esc_attr(
                                                                                                                                                            !empty($footer_settings['map_location_name'])
                                                                                                                                                                ? $footer_settings['map_location_name']
                                                                                                                                                                : 'Department Location',
                                                                                                                                                        ); ?>"></iframe>
                            <?php if (
                                !empty($footer_settings['map_location_name'])
                            ): ?><p class="footer-map-location"><i class="fas fa-location-dot"></i> <?php echo esc_html(
                                                                                                            $footer_settings['map_location_name'],
                                                                                                        ); ?></p><?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Footer Bottom -->
            <div class="footer-bottom-row">
                <?php
                $copy = !empty($footer_settings['copyright_text'])
                    ? $footer_settings['copyright_text']
                    : '&copy; ' . date('Y') . ' IIT Kharagpur. All Rights Reserved.';
                $copy = str_replace(['{year}', '%YEAR%'], date('Y'), $copy);
                ?>
                <p class="copyright-text"><?php echo wp_kses_post($copy); ?></p>
                <div class="footer-legal-links">
                    <?php if (!empty($footer_settings['legal_links'])):
                        foreach ($footer_settings['legal_links'] as $l_link): ?>
                            <a href="<?php echo esc_url($l_link['url']); ?>"><?php echo esc_html(
                                                                                    $l_link['title'],
                                                                                ); ?></a>
                    <?php endforeach;
                    endif; ?>
                </div>
            </div>
        </div>
    </div>
</footer>
</div><!-- /.site-desktop-wrapper -->
<?php wp_footer(); ?>
</body>

</html>