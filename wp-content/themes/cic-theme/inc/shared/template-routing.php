<?php

if (!defined('ABSPATH')) {
    exit();
}

/** Keep the template IDs stored in WordPress even when their files move. */
function cic_page_templates()
{
    return [
        'landing-page/landing-page.php' => ['Landing Page', 'templates/home/homepage.php'],
        'login/login-page.php' => ['Login Page', 'templates/auth/login.php'],
        'faculty/faculty-page.php' => [
            'Faculty Directory & Profile',
            'templates/people/faculty/directory.php',
        ],
        'page-academic-resource.php' => ['Academic Resource', 'templates/academics/resource.php'],
        'page-statistics.php' => ['Academic Statistics', 'templates/academics/statistics.php'],
        'page-academics.php' => ['Academics Overview', 'templates/academics/overview.php'],
        'page-department-directory.php' => [
            'Department Directory',
            'templates/department/directory.php',
        ],
        'page-jobs.php' => ['Jobs', 'templates/jobs/listing.php'],
        'page-password-recovery.php' => [
            'Password Recovery',
            'templates/auth/password-recovery.php',
        ],
        'page-programme.php' => ['Programme Information', 'templates/academics/programme.php'],
        'page-students.php' => ['Students Directory', 'templates/people/students.php'],
    ];
}

add_filter('theme_page_templates', function ($templates) {
    foreach (cic_page_templates() as $id => [$label]) {
        $templates[$id] = $label;
    }
    return $templates;
});

function cic_route_theme_templates($candidates)
{
    $routes = [
        'archive-event.php' => 'templates/announcements/archive.php',
        'archive-news.php' => 'templates/announcements/archive.php',
        'page-faculty.php' => 'templates/people/faculty/directory.php',
        'page-login.php' => 'templates/auth/login.php',
        'page-photo-gallery.php' => 'templates/gallery/gallery.php',
        'page.php' => 'templates/shared/default-page.php',
        'single-cic_job.php' => 'templates/jobs/detail.php',
        'single-cic_lab.php' => 'templates/laboratories/overview.php',
        'single-cic_project.php' => 'templates/research/project-detail.php',
        'single-event.php' => 'templates/announcements/article.php',
        'single-news.php' => 'templates/announcements/article.php',
        'single.php' => 'templates/shared/default-article.php',
    ];

    foreach (cic_page_templates() as $id => [, $file]) {
        $routes[$id] = $file;
    }

    return array_map(static function ($candidate) use ($routes) {
        return $routes[$candidate] ?? $candidate;
    }, $candidates);
}

foreach (['page', 'single', 'archive'] as $type) {
    add_filter($type . '_template_hierarchy', 'cic_route_theme_templates');
}

function cic_template_include($template)
{
    if (is_front_page() || is_home()) {
        return get_theme_file_path('templates/home/homepage.php');
    }

    if (is_page('login') || is_page_template(['login/login-page.php', 'page-login.php'])) {
        return get_theme_file_path('templates/auth/login.php');
    }

    return $template;
}
add_filter('template_include', 'cic_template_include');

/** These page templates use the Page title and separately managed records. */
add_action('load-post.php', function () {
    $id = absint($_GET['post'] ?? 0);
    $post = $id ? get_post($id) : null;
    if (!$post || $post->post_type !== 'page' || get_post_meta($id, '_cic_laboratory_source', true)) {
        return;
    }

    if (in_array(get_page_template_slug($id), [
        'page-academics.php',
        'page-jobs.php',
        'page-students.php',
        'page-department-directory.php',
        'faculty/faculty-page.php',
    ], true)) {
        remove_post_type_support('page', 'editor');
    }
});
