<?php
if (PHP_SAPI !== 'cli') {
    exit();
}
require_once '/var/www/html/wp-load.php';
$parent = get_page_by_path('academics');
if (!$parent || $parent->post_status !== 'publish') {
    throw new RuntimeException('A published Academics page is required.');
}
$page = get_page_by_path('academics/statistics');
if (!$page) {
    $id = wp_insert_post([
        'post_type' => 'page',
        'post_status' => 'publish',
        'post_title' => 'Academic statistics',
        'post_name' => 'statistics',
        'post_parent' => $parent->ID,
        'post_author' => $parent->post_author,
        'page_template' => 'page-statistics.php',
        'comment_status' => 'closed',
    ], true);
    if (is_wp_error($id)) {
        throw new RuntimeException($id->get_error_message());
    }
    $page = get_post($id);
}
if (get_page_template_slug($page) !== 'page-statistics.php') {
    throw new RuntimeException('Existing page uses a different template. Left unchanged.');
}
echo get_permalink($page) . PHP_EOL;
