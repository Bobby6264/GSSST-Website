<?php

/** Serve shared and feature assets with the file modification time as the cache version. */
function cic_enqueue_style($handle, $path, $dependencies = [])
{
    wp_enqueue_style(
        $handle,
        get_template_directory_uri() . $path,
        $dependencies,
        filemtime(get_template_directory() . $path),
    );
}

function cic_enqueue_script($handle, $path, $dependencies = [])
{
    wp_enqueue_script(
        $handle,
        get_template_directory_uri() . $path,
        $dependencies,
        filemtime(get_template_directory() . $path),
        true,
    );
}

function cic_enqueue_scripts()
{
    // Common / Global Assets (Loaded on all pages)
    cic_enqueue_style('cic-main-style', '/assets/shared/main.css');
    cic_enqueue_script('cic-main-script', '/assets/shared/main.js', ['jquery']);

    // Landing Page Specific Assets (Loaded only on Landing Page)
    if (is_front_page() || is_home() || is_page_template('landing-page/landing-page.php')) {
        cic_enqueue_style('cic-landing-style', '/assets/home/landing-page.css', ['cic-main-style']);
        cic_enqueue_script('cic-landing-script', '/assets/home/landing-page.js', [
            'jquery',
            'cic-main-script',
        ]);
    }

    // Login Page Specific Assets (Loaded on Login Page)
    if (
        is_page('login') ||
        is_page_template('login/login-page.php') ||
        is_page_template('page-login.php')
    ) {
        cic_enqueue_style('cic-login-style', '/assets/auth/login-page.css', ['cic-main-style']);
        cic_enqueue_script('cic-login-script', '/assets/auth/login-page.js', [
            'jquery',
            'cic-main-script',
        ]);
        wp_localize_script('cic-login-script', 'cic_login_ajax', [
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('cic_login_nonce'),
        ]);
    }

    $is_faculty_page =
        is_page('faculty') || is_page_template(['faculty/faculty-page.php', 'page-faculty.php']);
    $shared_directory_hero =
        $is_faculty_page ||
        is_page(['staff', 'alumni']) ||
        is_page_template('page-students.php') ||
        (is_page_template('page-department-directory.php') &&
            in_array(
                get_post_meta(get_queried_object_id(), 'cic_directory_type', true),
                ['cic_staff', 'cic_alumni'],
                true,
            ));
    if ($shared_directory_hero) {
        cic_enqueue_style('cic-directory-hero', '/assets/people/directory-hero.css', [
            'cic-main-style',
        ]);
        wp_register_script(
            'cic-faculty-tree',
            get_template_directory_uri() . '/assets/people/directory-hero.js',
            [],
            filemtime(get_template_directory() . '/assets/people/directory-hero.js'),
            true,
        );
        if (!$is_faculty_page) {
            wp_enqueue_script('cic-faculty-tree');
        }
    }

    // Faculty Directory & Profile Specific Assets
    if ($is_faculty_page || is_page_template('page-students.php')) {
        cic_enqueue_style('cic-faculty-style', '/assets/people/faculty-page.css', [
            'cic-main-style',
        ]);
    }
    if ($is_faculty_page) {
        wp_register_script(
            'cic-faculty-script',
            get_template_directory_uri() . '/assets/people/faculty-page.js',
            ['jquery', 'cic-main-script'],
            filemtime(get_template_directory() . '/assets/people/faculty-page.js'),
            true,
        );
        if (!empty($_GET['member'])) {
            cic_enqueue_style('cic-faculty-profile', '/assets/people/faculty-profile.css', [
                'cic-faculty-style',
            ]);
            cic_enqueue_script('cic-faculty-profile', '/assets/people/faculty-profile.js');
        }
    }
}
add_action('wp_enqueue_scripts', 'cic_enqueue_scripts');

function cic_enqueue_responsive_styles()
{
    cic_enqueue_style('cic-responsive', '/assets/shared/responsive.css', ['cic-main-style']);
}
add_action('wp_enqueue_scripts', 'cic_enqueue_responsive_styles', 100);
