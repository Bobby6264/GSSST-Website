<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
    <meta charset="<?php bloginfo('charset'); ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&amp;family=Libre+Franklin:wght@400;500;600&amp;family=Lora:ital,wght@0,400;0,600;0,700;1,400&amp;family=Newsreader:ital,wght@0,400;0,600;0,700;0,800;1,400&amp;family=Plus+Jakarta+Sans:wght@500;600;700;800&amp;family=Source+Sans+3:wght@400;500;600;700&amp;family=Source+Serif+4:wght@400;600;700&amp;display=swap">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <?php wp_head(); ?>
</head>
<body <?php body_class('dark-mode'); ?>>
    <script>try { if (localStorage.getItem("gssst-theme") === "light") document.body.classList.remove("dark-mode"); } catch {}</script>
    <div class="site-desktop-wrapper">
        <?php
        $header_settings = cic_get_header_settings();
        $students_page = get_page_by_path('students');
        foreach ($header_settings['nav_headings'] as &$gallery_heading) {
            if (
                $students_page &&
                $students_page->post_status === 'publish' &&
                strcasecmp(trim($gallery_heading['title']), 'People') === 0
            ) {
                $students_link = [
                    'title' => 'Students',
                    'url' => get_permalink($students_page),
                    'sub_subheadings' => [],
                ];
                foreach ($gallery_heading['subheadings'] ?? [] as $sub) {
                    if (
                        strcasecmp(trim($sub['title']), 'Students') === 0 ||
                        untrailingslashit($sub['url'] ?? '') ===
                            untrailingslashit($students_link['url'])
                    ) {
                        $students_link = null;
                        break;
                    }
                }
                if ($students_link) {
                    $gallery_heading['subheadings'][] = $students_link;
                }
            }
            if (strcasecmp(trim($gallery_heading['title']), 'Academics') === 0) {
                $gallery_heading['url'] = home_url('/academics/');
                $gallery_heading['subheadings'] = [];
                continue;
            }
            if (strcasecmp(trim($gallery_heading['title']), 'Jobs') === 0) {
                $gallery_heading['url'] = home_url('/jobs/');
                $gallery_heading['subheadings'] = [];
                continue;
            }
            if (strcasecmp(trim($gallery_heading['title']), 'About Us') !== 0) {
                continue;
            }
            $found = false;
            foreach ($gallery_heading['subheadings'] ?? [] as $sub) {
                if (strcasecmp(trim($sub['title']), 'Photo Gallery') === 0) {
                    $found = true;
                }
            }
            if (!$found) {
                $gallery_heading['subheadings'][] = [
                    'title' => 'Photo Gallery',
                    'url' => cic_gallery_url(),
                    'sub_subheadings' => [],
                ];
            }
        }
        unset($gallery_heading);
        ?>
        <!-- Top Bar: Sticky Navbar -->
        <header class="site-header top-bar">
        <div class="container">
            <div class="logo">
                <div class="logo-link">
                    <a href="https://www.iitkgp.ac.in/department/GS/" class="logo-crest brand-logo-link" aria-label="GSSST at IIT Kharagpur">
                        <?php
                        $logo_url = !empty($header_settings['logo_url'])
                            ? $header_settings['logo_url']
                            : get_template_directory_uri() . '/assets/images/iitkgp-logo.png';
                        $logo_frame = cic_image_frame_style(
                            $header_settings['logo_frame'] ?? [],
                            'contain',
                        );
                        ?>
                        <img src="<?php echo esc_url(
                            $logo_url,
                        ); ?>" alt="IIT KGP Logo" width="48" height="48"<?php if (
    $logo_frame
): ?> data-framed-logo style="<?php echo esc_attr($logo_frame); ?>"<?php endif; ?>>
                    </a>
                    <?php if (!empty($header_settings['dept_logo_url'])):
                        $department_frame = cic_image_frame_style(
                            $header_settings['dept_logo_frame'] ?? [],
                            'contain',
                        ); ?>
                        <span class="logo-divider" aria-hidden="true">|</span>
                        <a href="<?php echo esc_url(
                            home_url('/'),
                        ); ?>" class="logo-crest brand-logo-link" aria-label="GSSST home">
                            <img src="<?php echo esc_url(
                                $header_settings['dept_logo_url'],
                            ); ?>" alt="GSSST Logo" class="dept-logo-img"<?php if (
    $department_frame
): ?> data-framed-logo style="<?php echo esc_attr($department_frame); ?>"<?php endif; ?>>
                        </a>
                    <?php
                    endif; ?>
                    <a href="<?php echo esc_url(home_url('/')); ?>" class="logo-text">
                        <span class="logo-title"><?php echo esc_html(
                            $header_settings['dept_name'],
                        ); ?></span>
                        <span class="logo-subtitle"><?php echo esc_html(
                            $header_settings['dept_subtitle'],
                        ); ?></span>
                    </a>
                </div>
            </div>
            <div class="top-menu" id="site-navigation">
                <ul class="top-nav-links">
                    <?php if (
                        !empty($header_settings['nav_headings']) &&
                        is_array($header_settings['nav_headings'])
                    ):
                        $is_login_page =
                            is_page('login') ||
                            is_page_template('login/login-page.php') ||
                            is_page_template('page-login.php');
                        $is_faculty_page =
                            is_page('faculty') ||
                            is_page_template('faculty/faculty-page.php') ||
                            is_page_template('page-faculty.php');
                        foreach ($header_settings['nav_headings'] as $heading):

                            $has_subs =
                                !empty($heading['subheadings']) &&
                                is_array($heading['subheadings']);
                            $is_heading_active = false;

                            if (
                                $is_login_page &&
                                (strcasecmp($heading['title'], 'Internal') === 0 ||
                                    (!empty($heading['url']) &&
                                        strpos($heading['url'], '/login') !== false))
                            ) {
                                $is_heading_active = true;
                            } elseif (
                                is_front_page() &&
                                (strcasecmp($heading['title'], 'Home') === 0 ||
                                    (!empty($heading['url']) &&
                                        rtrim($heading['url'], '/') === rtrim(home_url('/'), '/')))
                            ) {
                                $is_heading_active = true;
                            } elseif (
                                $is_faculty_page &&
                                (strcasecmp($heading['title'], 'Faculty') === 0 ||
                                    (!empty($heading['url']) &&
                                        strpos($heading['url'], '/faculty') !== false))
                            ) {
                                $is_heading_active = true;
                            } elseif (
                                is_page('academics') &&
                                stripos($heading['title'], 'academic') !== false
                            ) {
                                $is_heading_active = true;
                            }

                            $classes = [];
                            if (cic_nav_item_is_current($heading)) {
                                $is_heading_active = true;
                            }
                            if ($has_subs) {
                                $classes[] = 'has-dropdown';
                            }
                            if ($is_heading_active) {
                                $classes[] = 'active';
                            }
                            $li_class = implode(' ', $classes);
                            ?>
                        <li class="<?php echo esc_attr($li_class); ?>">
                            <a href="<?php echo esc_url(
                                cic_resolve_laboratories_link(
                                    !empty($heading['url']) ? $heading['url'] : '#',
                                ),
                            ); ?>"<?php if ($has_subs) {
    echo ' aria-haspopup="true" aria-expanded="false"';
} ?>>
                                <span><?php echo esc_html($heading['title']); ?></span>
                                <?php if ($has_subs): ?>
                                    <i class="fas fa-chevron-down nav-arrow"></i>
                                <?php endif; ?>
                            </a>
                            <?php if ($has_subs): ?>
                                <ul class="dropdown-menu">
                                    <?php foreach ($heading['subheadings'] as $sub):

                                        $has_sub_subs =
                                            !empty($sub['sub_subheadings']) &&
                                            is_array($sub['sub_subheadings']);
                                        $is_sub_active =
                                            ($is_login_page &&
                                                (strcasecmp($sub['title'], 'Login') === 0 ||
                                                    (!empty($sub['url']) &&
                                                        strpos($sub['url'], '/login') !==
                                                            false))) ||
                                            ($is_faculty_page &&
                                                (stripos($sub['title'], 'faculty') !== false ||
                                                    (!empty($sub['url']) &&
                                                        strpos($sub['url'], '/faculty') !==
                                                            false)));
                                        $sub_classes = [];
                                        if (cic_nav_item_is_current($sub)) {
                                            $is_sub_active = true;
                                        }
                                        if ($has_sub_subs) {
                                            $sub_classes[] = 'has-submenu';
                                        }
                                        if ($is_sub_active) {
                                            $sub_classes[] = 'active';
                                        }
                                        $sub_li_class = implode(' ', $sub_classes);
                                        ?>
                                        <li class="<?php echo esc_attr($sub_li_class); ?>">
                                            <a href="<?php echo esc_url(
                                                cic_resolve_laboratories_link(
                                                    !empty($sub['url']) ? $sub['url'] : '#',
                                                ),
                                            ); ?>"<?php if ($has_sub_subs) {
    echo ' aria-haspopup="true" aria-expanded="false"';
} ?>>
                                                <span><?php echo esc_html($sub['title']); ?></span>
                                                <?php if ($has_sub_subs): ?>
                                                    <i class="fas fa-chevron-right nav-arrow"></i>
                                                <?php endif; ?>
                                            </a>
                                            <?php if ($has_sub_subs): ?>
                                                <ul class="dropdown-submenu">
                                                    <?php foreach (
                                                        $sub['sub_subheadings']
                                                        as $sub3
                                                    ): ?>
                                                        <li class="<?php echo cic_nav_item_is_current(
                                                            $sub3,
                                                        )
                                                            ? 'active'
                                                            : ''; ?>">
                                                            <a href="<?php echo esc_url(
                                                                cic_resolve_laboratories_link(
                                                                    !empty($sub3['url'])
                                                                        ? $sub3['url']
                                                                        : '#',
                                                                ),
                                                            ); ?>">
                                                                <span><?php echo esc_html(
                                                                    $sub3['title'],
                                                                ); ?></span>
                                                            </a>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php endif; ?>
                                        </li>
                                    <?php
                                    endforeach; ?>
                                </ul>
                            <?php endif; ?>
                        </li>
                    <?php
                        endforeach;
                    endif; ?>
                </ul>
                <span class="top-divider"></span>
                <button class="dark-mode-toggle" aria-label="Toggle dark mode">
                    <i class="fas fa-moon"></i>
                </button>
            </div>
            <div class="mobile-actions">
                <button class="dark-mode-toggle mobile-dark-toggle" aria-label="Toggle dark mode">
                    <i class="fas fa-moon"></i>
                </button>
                <button class="mobile-menu-toggle" aria-label="Toggle menu" aria-controls="site-navigation" aria-expanded="false">
                    <span></span><span></span><span></span>
                </button>
            </div>
        </div>
    </header>


