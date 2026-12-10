<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Register Top-level Admin Menu & Submenus
 */
function cic_register_admin_menus()
{
    $capability = 'manage_options';

    // Top Level Menu: Landing Page
    add_menu_page(
        __('Landing Page Settings', 'cic-theme'),
        __('Landing Page', 'cic-theme'),
        $capability,
        'cic-landing-hero',
        'cic_render_hero_page',
        'dashicons-admin-generic',
        25,
    );

    // Submenu: Hero Section (same as parent)
    add_submenu_page(
        'cic-landing-hero',
        __('Hero Section', 'cic-theme'),
        __('Hero Section', 'cic-theme'),
        $capability,
        'cic-landing-hero',
        'cic_render_hero_page',
    );

    // Submenu: News & Ticker (Renamed to News & Events)
    add_submenu_page(
        'cic-landing-hero',
        __('News & Events Settings', 'cic-theme'),
        __('News & Events', 'cic-theme'),
        $capability,
        'cic-landing-news',
        'cic_render_news_page',
    );

    add_menu_page(
        __('Notices & Announcements', 'cic-theme'),
        __('Notices & Announcements', 'cic-theme'),
        $capability,
        'cic-landing-news',
        'cic_render_news_page',
        'dashicons-megaphone',
        25.1,
    );

    // Submenu: About Us & Head
    add_submenu_page(
        'cic-landing-hero',
        __('About Us & Head Message', 'cic-theme'),
        __('About & Head', 'cic-theme'),
        $capability,
        'cic-landing-about-head',
        'cic_render_about_head_page',
    );

    // Submenu: Explore Department
    add_submenu_page(
        'cic-landing-hero',
        __('Explore Our Department', 'cic-theme'),
        __('Explore Department', 'cic-theme'),
        $capability,
        'cic-landing-dept',
        'cic_render_dept_page',
    );

    // Submenu: Academics & Resources
    add_submenu_page(
        'cic-landing-hero',
        __('Academics & Resources', 'cic-theme'),
        __('Academics & Resources', 'cic-theme'),
        $capability,
        'cic-landing-academics',
        'cic_render_academics_page',
    );

    // Submenu: Photo Gallery
    add_submenu_page(
        'cic-landing-hero',
        __('Photo Gallery', 'cic-theme'),
        __('Gallery', 'cic-theme'),
        $capability,
        'cic-landing-gallery',
        'cic_render_gallery_page',
    );

    // Header and footer keep separate forms and their existing saved options.
    add_menu_page(
        __('Header Settings', 'cic-theme'),
        __('Header', 'cic-theme'),
        $capability,
        'cic-header',
        'cic_render_header_page',
        'dashicons-heading',
        26.1,
    );
    add_menu_page(
        __('Footer Settings', 'cic-theme'),
        __('Footer', 'cic-theme'),
        $capability,
        'cic-footer',
        'cic_render_footer_page',
        'dashicons-editor-kitchensink',
        26.2,
    );

    // Top Level Menu: Faculty Page
    add_menu_page(
        __('Faculty Page Settings', 'cic-theme'),
        __('Faculty Page', 'cic-theme'),
        $capability,
        'cic-faculty-page',
        'cic_render_faculty_page_settings',
        'dashicons-groups',
        27,
    );
}
add_action('admin_menu', 'cic_register_admin_menus');

/**
 * Enqueue Admin Assets (Media uploader, scripts, styles)
 */
function cic_admin_enqueue_assets($hook)
{
    // Apply shared sizing only inside the authenticated WordPress administration.
    wp_enqueue_style(
        'cic-admin-layout',
        get_template_directory_uri() . '/assets/admin/shared/admin-layout.css',
        [],
        filemtime(get_template_directory() . '/assets/admin/shared/admin-layout.css'),
    );
    wp_enqueue_script(
        'cic-admin-layout',
        get_template_directory_uri() . '/assets/admin/shared/admin-layout.js',
        [],
        filemtime(get_template_directory() . '/assets/admin/shared/admin-layout.js'),
        true,
    );
    // Only load on our theme settings pages
    if (strpos($hook, 'cic-') === false) {
        return;
    }

    // WordPress Media Uploader
    wp_enqueue_media();

    // FontAwesome for icon previews in admin
    wp_enqueue_style(
        'font-awesome',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
        [],
        '6.4.0',
    );

    // Admin CSS & JS
    cic_enqueue_style('cic-admin-style', '/assets/admin/settings/admin-style.css');
    cic_enqueue_script('cic-admin-script', '/assets/admin/settings/admin-script.js', [
        'jquery',
        'jquery-ui-sortable',
    ]);
    wp_localize_script('cic-admin-script', 'cicGalleryCover', [
        'url' => get_template_directory_uri() . '/assets/images/landingPage.jpeg',
    ]);
}
add_action('admin_enqueue_scripts', 'cic_admin_enqueue_assets');

// Keep the sidebar in the same order as the settings tabs, including Social Links.
add_action(
    'admin_menu',
    function () {
        global $submenu;
        $parent = 'cic-landing-hero';
        if (empty($submenu[$parent])) {
            return;
        }
        $order = array_flip([
            'cic-landing-hero',
            'cic-landing-news',
            'cic-landing-about-head',
            'cic-landing-dept',
            'cic-landing-academics',
            'cic-social-links',
            'cic-landing-gallery',
        ]);
        usort($submenu[$parent], function ($a, $b) use ($order) {
            return ($order[$a[2]] ?? 99) <=> ($order[$b[2]] ?? 99);
        });
    },
    100,
);

// Preserve old bookmarks without keeping a combined settings screen.
add_action('admin_init', function () {
    if (
        isset($_GET['page']) &&
        $_GET['page'] === 'cic-header-footer' &&
        current_user_can('manage_options')
    ) {
        wp_safe_redirect(admin_url('admin.php?page=cic-header'));
        exit();
    }
});

add_action(
    'admin_menu',
    function () {
        remove_menu_page('themes.php');
    },
    100,
);
