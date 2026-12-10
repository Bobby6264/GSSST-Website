<?php

/** Serve shared and feature assets with the file modification time as the cache version. */
function cic_enqueue_style($handle, $path, $dependencies = array()) {
    wp_enqueue_style($handle, get_template_directory_uri() . $path, $dependencies, filemtime(get_template_directory() . $path));
}

function cic_enqueue_script($handle, $path, $dependencies = array()) {
    wp_enqueue_script($handle, get_template_directory_uri() . $path, $dependencies, filemtime(get_template_directory() . $path), true);
}

function cic_enqueue_scripts() {
    // Common / Global Assets (Loaded on all pages)
    cic_enqueue_style('cic-main-style', '/assets/css/main.css');
    cic_enqueue_script('cic-main-script', '/assets/js/main.js', array('jquery'));

    // Landing Page Specific Assets (Loaded only on Landing Page)
    if (is_front_page() || is_home() || is_page_template('landing-page/landing-page.php')) {
        cic_enqueue_style('cic-landing-style', '/landing-page/landing-page.css', array('cic-main-style'));
        cic_enqueue_script('cic-landing-script', '/landing-page/landing-page.js', array('jquery', 'cic-main-script'));
    }

    // Login Page Specific Assets (Loaded on Login Page)
    if (is_page('login') || is_page_template('login/login-page.php') || is_page_template('page-login.php')) {
        cic_enqueue_style('cic-login-style', '/login/login-page.css', array('cic-main-style'));
        cic_enqueue_script('cic-login-script', '/login/login-page.js', array('jquery', 'cic-main-script'));
        wp_localize_script('cic-login-script', 'cic_login_ajax', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce'    => wp_create_nonce('cic_login_nonce'),
        ));
    }

    $is_faculty_page = is_page('faculty') || is_page_template(array('faculty/faculty-page.php', 'page-faculty.php'));
    $shared_directory_hero = $is_faculty_page || is_page(array('staff', 'alumni')) || is_page_template('page-students.php')
        || (is_page_template('page-department-directory.php')
            && in_array(get_post_meta(get_queried_object_id(), 'cic_directory_type', true), array('cic_staff', 'cic_alumni'), true));
    if ($shared_directory_hero) {
        cic_enqueue_style('cic-directory-hero', '/assets/css/directory-hero.css', array('cic-main-style'));
        wp_register_script('cic-faculty-tree', get_template_directory_uri() . '/assets/js/directory-hero.js', array(), filemtime(get_template_directory() . '/assets/js/directory-hero.js'), true);
        if (!$is_faculty_page) {
            wp_enqueue_script('cic-faculty-tree');
        }
    }

    // Faculty Directory & Profile Specific Assets
    if ($is_faculty_page || is_page_template('page-students.php')) {
        cic_enqueue_style('cic-faculty-style', '/faculty/faculty-page.css', array('cic-main-style'));
    }
    if ($is_faculty_page) {
        wp_register_script('cic-faculty-script', get_template_directory_uri() . '/faculty/faculty-page.js', array('jquery', 'cic-main-script'), filemtime(get_template_directory() . '/faculty/faculty-page.js'), true);
        if (!empty($_GET['member'])) {
            cic_enqueue_style('cic-faculty-profile', '/faculty/faculty-profile.css', array('cic-faculty-style'));
            cic_enqueue_script('cic-faculty-profile', '/faculty/faculty-profile.js');
        }
    }
}
add_action('wp_enqueue_scripts', 'cic_enqueue_scripts');

function cic_enqueue_responsive_styles() {
    cic_enqueue_style('cic-responsive', '/assets/css/responsive.css', array('cic-main-style'));
}
add_action('wp_enqueue_scripts', 'cic_enqueue_responsive_styles', 100);
