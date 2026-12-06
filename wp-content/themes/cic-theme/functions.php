<?php

function cic_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo');
    
    register_nav_menus(array(
        'top_menu' => 'Top Menu',
        'footer_links' => 'Footer Links',
        'footer_academics' => 'Footer Academics',
    ));
}
add_action('after_setup_theme', 'cic_theme_setup');

function cic_enqueue_scripts() {
    // Common / Global Assets (Loaded on all pages)
    wp_enqueue_style('cic-main-style', get_template_directory_uri() . '/assets/css/main.css', array(), filemtime(get_template_directory() . '/assets/css/main.css'));
    wp_enqueue_script('cic-main-script', get_template_directory_uri() . '/assets/js/main.js', array('jquery'), filemtime(get_template_directory() . '/assets/js/main.js'), true);

    // Landing Page Specific Assets (Loaded only on Landing Page)
    if (is_front_page() || is_home() || is_page_template('landing-page/landing-page.php')) {
        wp_enqueue_style('cic-landing-style', get_template_directory_uri() . '/landing-page/landing-page.css', array('cic-main-style'), filemtime(get_template_directory() . '/landing-page/landing-page.css'));
        wp_enqueue_script('cic-landing-script', get_template_directory_uri() . '/landing-page/landing-page.js', array('jquery', 'cic-main-script'), filemtime(get_template_directory() . '/landing-page/landing-page.js'), true);
    }

    // Login Page Specific Assets (Loaded on Login Page)
    if (is_page('login') || is_page_template('login/login-page.php') || is_page_template('page-login.php')) {
        wp_enqueue_style('cic-login-style', get_template_directory_uri() . '/login/login-page.css', array('cic-main-style'), filemtime(get_template_directory() . '/login/login-page.css'));
        wp_enqueue_script('cic-login-script', get_template_directory_uri() . '/login/login-page.js', array('jquery', 'cic-main-script'), filemtime(get_template_directory() . '/login/login-page.js'), true);
        wp_localize_script('cic-login-script', 'cic_login_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('cic_login_nonce'),
        ));
    }

    $directory_type = get_post_meta(get_queried_object_id(), 'cic_directory_type', true);
    $is_faculty_page = is_page('faculty') || is_page_template(array('faculty/faculty-page.php', 'page-faculty.php'));
    $shared_directory_hero = $is_faculty_page || is_page(array('staff', 'alumni'))
        || (is_page_template('page-department-directory.php') && in_array($directory_type, array('cic_staff', 'cic_alumni'), true));
    if ($shared_directory_hero) {
        wp_enqueue_style('cic-directory-hero', get_template_directory_uri() . '/faculty/directory-hero.css', array('cic-main-style'), filemtime(get_template_directory() . '/faculty/directory-hero.css'));
        wp_register_script('cic-faculty-tree', get_template_directory_uri() . '/faculty/faculty-tree.js', array(), filemtime(get_template_directory() . '/faculty/faculty-tree.js'), true);
        if (!$is_faculty_page) {
            wp_enqueue_script('cic-faculty-tree');
        }
    }

    // Faculty Directory & Profile Specific Assets
    if ($is_faculty_page) {
        wp_enqueue_style('cic-faculty-style', get_template_directory_uri() . '/faculty/faculty-page.css', array('cic-main-style'), filemtime(get_template_directory() . '/faculty/faculty-page.css'));
        wp_register_script('cic-faculty-script', get_template_directory_uri() . '/faculty/faculty-page.js', array('jquery', 'cic-main-script'), filemtime(get_template_directory() . '/faculty/faculty-page.js'), true);
        if (!empty($_GET['member'])) {
            wp_enqueue_style('cic-profile-font', 'https://fonts.googleapis.com/css2?family=Source+Serif+4:wght@600;700&display=swap', array(), null);
            wp_enqueue_style('cic-faculty-profile', get_template_directory_uri() . '/faculty/faculty-profile.css', array('cic-faculty-style', 'cic-profile-font'), filemtime(get_template_directory() . '/faculty/faculty-profile.css'));
            wp_enqueue_script('cic-faculty-profile', get_template_directory_uri() . '/faculty/faculty-profile.js', array(), filemtime(get_template_directory() . '/faculty/faculty-profile.js'), true);
        }
    }
}
add_action('wp_enqueue_scripts', 'cic_enqueue_scripts');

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
require_once get_template_directory() . '/inc/faculty.php';
require_once get_template_directory() . '/inc/erp-profile.php';

function cic_register_cpts() {
    register_post_type('notice', array(
        'labels' => array(
            'name'          => 'Notices & Announcements',
            'singular_name' => 'Notice / Announcement',
            'add_new_item'  => 'Add New Notice / Announcement',
            'edit_item'     => 'Edit Notice / Announcement'
        ),
        'public'       => true,
        'has_archive'  => true,
        'show_in_menu' => false,
        'supports'     => array('title', 'editor', 'thumbnail', 'excerpt'),
        'menu_icon'    => 'dashicons-megaphone',
    ));

    register_post_type('announcement', array(
        'labels' => array(
            'name'          => 'Announcements',
            'singular_name' => 'Announcement',
            'add_new_item'  => 'Add New Announcement',
            'edit_item'     => 'Edit Announcement'
        ),
        'public'       => true,
        'has_archive'  => true,
        'show_in_menu' => false,
        'supports'     => array('title', 'editor', 'thumbnail', 'excerpt'),
        'menu_icon'    => 'dashicons-megaphone',
    ));

    register_post_type('news', array(
        'labels' => array(
            'name'          => 'News',
            'singular_name' => 'News Item',
            'add_new_item'  => 'Add New News Item',
            'edit_item'     => 'Edit News Item'
        ),
        'public'       => true,
        'has_archive'  => true,
        'show_in_rest' => true,
        'template'     => cic_announcement_editor_template(),
        'show_in_menu' => false,
        'supports'     => array('title', 'editor', 'thumbnail', 'excerpt'),
        'menu_icon'    => 'dashicons-format-aside',
    ));

    register_post_type('event', array(
        'labels' => array(
            'name'          => 'Events',
            'singular_name' => 'Event',
            'add_new_item'  => 'Add New Event',
            'edit_item'     => 'Edit Event'
        ),
        'public'       => true,
        'has_archive'  => true,
        'show_in_rest' => true,
        'template'     => cic_announcement_editor_template(),
        'show_in_menu' => false,
        'supports'     => array('title', 'editor', 'thumbnail', 'excerpt'),
        'menu_icon'    => 'dashicons-calendar-alt',
    ));
}
add_action('init', 'cic_register_cpts');

/**
 * Add "Show in Latest Ticker" Meta Box to News and Events
 */
function cic_add_latest_ticker_meta_box() {
    add_meta_box(
        'cic_latest_ticker_meta',
        __('Landing Page Ticker Options', 'cic-theme'),
        'cic_render_latest_ticker_meta_box',
        array('news', 'event'),
        'side',
        'high'
    );
}
add_action('add_meta_boxes', 'cic_add_latest_ticker_meta_box');

function cic_render_latest_ticker_meta_box($post) {
    wp_nonce_field('cic_save_latest_ticker_meta', 'cic_latest_ticker_nonce');
    // Default to '1' if the post is new or meta has not been explicitly saved as '0'
    $val = get_post_meta($post->ID, '_show_in_latest', true);
    if ($val === '') {
        $val = '1';
    }
    ?>
    <p>
        <label>
            <input type="checkbox" name="cic_show_in_latest" value="1" <?php checked($val, '1'); ?>>
            <strong><?php esc_html_e('Show in Latest Ticker', 'cic-theme'); ?></strong>
        </label>
    </p>
    <p class="description">
        <?php esc_html_e('When checked (default), this item appears in the scrolling LATEST ticker on the landing page.', 'cic-theme'); ?>
    </p>
    <?php
}

function cic_save_latest_ticker_meta($post_id) {
    $nonce = $_POST['cic_latest_ticker_nonce'] ?? '';
    if (!is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'cic_save_latest_ticker_meta')) {
        return;
    }
    if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
        return;
    }
    if (!current_user_can('edit_post', $post_id)) {
        return;
    }
    $show = !empty($_POST['cic_show_in_latest']) ? '1' : '0';
    update_post_meta($post_id, '_show_in_latest', $show);
}
add_action('save_post', 'cic_save_latest_ticker_meta');

/**
 * Enqueue WordPress media uploader on user profile pages
 * so the faculty photo upload button works.
 */
function cic_enqueue_media_on_profile($hook) {
    if ($hook === 'user-edit.php' || $hook === 'profile.php') {
        wp_enqueue_media();
    }
}
add_action('admin_enqueue_scripts', 'cic_enqueue_media_on_profile');

/**
 * Restrict Media Library access so users only see their own uploads.
 * Administrators can see all media.
 */
function cic_restrict_media_library_to_user($query) {
    if (!current_user_can('manage_options')) {
        $query['author'] = get_current_user_id();
    }
    return $query;
}
add_filter('ajax_query_attachments_args', 'cic_restrict_media_library_to_user');

function cic_restrict_media_list_view($wp_query) {
    if (strpos($_SERVER['REQUEST_URI'], '/wp-admin/upload.php') !== false) {
        if (!current_user_can('manage_options')) {
            $wp_query->set('author', get_current_user_id());
        }
    }
}
add_filter('parse_query', 'cic_restrict_media_list_view');

require_once get_template_directory() . '/inc/social-links.php';
require_once get_template_directory() . '/inc/academics.php';
require_once get_template_directory() . '/inc/department-content.php';
require_once get_template_directory() . '/inc/admin/institute-data-sync.php';
require_once get_template_directory() . '/inc/jobs.php';

function cic_enqueue_responsive_styles() {
    wp_enqueue_style('cic-responsive', get_template_directory_uri() . '/assets/css/responsive.css', array('cic-main-style'), filemtime(get_template_directory() . '/assets/css/responsive.css'));
}
add_action('wp_enqueue_scripts', 'cic_enqueue_responsive_styles', 100);

require_once get_template_directory() . '/inc/academic-cards.php';

require_once get_template_directory() . '/inc/projects.php';

require_once get_template_directory() . '/inc/photo-gallery.php';

require_once get_template_directory() . '/inc/announcement-archives.php';
