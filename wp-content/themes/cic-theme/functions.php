<?php

function cic_theme_setup()
{
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('wp-block-styles');
    add_theme_support('align-wide');
    add_theme_support('custom-logo');

    register_nav_menus([
        'top_menu' => 'Top Menu',
        'footer_links' => 'Footer Links',
        'footer_academics' => 'Footer Academics',
    ]);
}
add_action('after_setup_theme', 'cic_theme_setup');

require_once __DIR__ . '/inc/shared/assets.php';

require_once __DIR__ . '/inc/shared/template-routing.php';

// Admin menus, settings and system pages.
require_once __DIR__ . '/inc/admin/settings/bootstrap.php';

require_once __DIR__ . '/inc/admin/system-pages.php';

// Login, password recovery and account verification.
require_once __DIR__ . '/inc/auth/login.php';
require_once __DIR__ . '/inc/auth/password-recovery.php';
require_once __DIR__ . '/inc/auth/account-verification.php';

// Faculty profiles, research imports and image framing.
require_once __DIR__ . '/inc/media/image-framing.php';
require_once __DIR__ . '/inc/people/faculty/bootstrap.php';
require_once __DIR__ . '/inc/people/faculty/dashboard.php';
require_once __DIR__ . '/inc/academics/activity.php';
require_once __DIR__ . '/inc/people/faculty/erp-parser.php';

require_once __DIR__ . '/inc/content/announcements.php';
require_once __DIR__ . '/inc/media/media-library.php';
require_once __DIR__ . '/inc/shared/social-links.php';
require_once __DIR__ . '/inc/academics/records.php';
require_once __DIR__ . '/inc/academics/courses.php';
require_once __DIR__ . '/inc/department/directories.php';
require_once __DIR__ . '/inc/people/students.php';
require_once __DIR__ . '/inc/people/staff-profiles.php';
require_once __DIR__ . '/inc/admin/institute-sync.php';
require_once __DIR__ . '/inc/content/jobs.php';

require_once __DIR__ . '/inc/academics/overview-cards.php';

require_once __DIR__ . '/inc/academics/project-access.php';

require_once __DIR__ . '/inc/content/photo-gallery.php';
