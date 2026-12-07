<?php

function cic_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('wp-block-styles');
    add_theme_support('align-wide');
    add_theme_support('custom-logo');
    
    register_nav_menus(array(
        'top_menu' => 'Top Menu',
        'footer_links' => 'Footer Links',
        'footer_academics' => 'Footer Academics',
    ));
}
add_action('after_setup_theme', 'cic_theme_setup');

require_once __DIR__ . '/inc/assets.php';

// Route Front Page to landing-page/landing-page.php & Login Page to login/login-page.php
function cic_template_include($template) {
    if (is_front_page() || is_home()) {
        $landing_page = get_template_directory() . '/landing-page/landing-page.php';
        if (file_exists($landing_page)) {
            return $landing_page;
        }
    }

    if (is_page('login') || is_page_template('login/login-page.php') || is_page_template('page-login.php')) {
        $login_page = get_template_directory() . '/login/login-page.php';
        if (file_exists($login_page)) {
            return $login_page;
        }
    }

    return $template;
}
add_filter('template_include', 'cic_template_include');

// Include Theme Admin Panel
require_once get_template_directory() . '/inc/admin/admin-options.php';

// Include Pages Manager & Admin Cleanup (Posts/Comments removal, URL display, Code Page protections)
require_once get_template_directory() . '/inc/admin/admin-pages-manager.php';

// Include Authentication & Role Handler
require_once get_template_directory() . '/inc/auth.php';
require_once get_template_directory() . '/inc/password-recovery.php';
require_once get_template_directory() . '/inc/account-verification.php';

// Include Faculty Manager & Data Helper
require_once get_template_directory() . '/inc/image-framing.php';
require_once get_template_directory() . '/inc/faculty.php';
require_once get_template_directory() . '/inc/faculty-dashboard.php';
require_once get_template_directory() . '/inc/erp-profile.php';

require_once __DIR__ . '/inc/announcements.php';
require_once __DIR__ . '/inc/profile-media.php';
require_once get_template_directory() . '/inc/social-links.php';
require_once get_template_directory() . '/inc/academics.php';
require_once get_template_directory() . '/inc/courses.php';
require_once get_template_directory() . '/inc/department-content.php';
require_once get_template_directory() . '/inc/students.php';
require_once get_template_directory() . '/inc/staff-users.php';
require_once get_template_directory() . '/inc/admin/institute-data-sync.php';
require_once get_template_directory() . '/inc/jobs.php';

require_once get_template_directory() . '/inc/academic-cards.php';

require_once get_template_directory() . '/inc/projects.php';

require_once get_template_directory() . '/inc/photo-gallery.php';
