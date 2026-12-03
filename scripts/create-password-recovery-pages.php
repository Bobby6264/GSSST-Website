<?php
/** Run explicitly through the WordPress container, never on a public request. */
if (PHP_SAPI !== 'cli') { exit; }
require_once '/var/www/html/wp-load.php';
foreach (array('forgot-password' => 'Forgot Password', 'reset-password' => 'Reset Password') as $slug => $title) {
    $page = get_page_by_path($slug);
    if ($page) {
        if (get_page_template_slug($page->ID) !== 'page-password-recovery.php') { throw new RuntimeException('Existing page preserved; the recovery slug is already in use.'); }
        echo "Preserved $slug.\n";
        continue;
    }
    $id = wp_insert_post(array('post_type' => 'page', 'post_status' => 'publish', 'post_title' => $title, 'post_name' => $slug, 'post_content' => ''), true);
    if (is_wp_error($id)) { throw new RuntimeException($id->get_error_message()); }
    update_post_meta($id, '_wp_page_template', 'page-password-recovery.php');
    echo "Created $slug.\n";
}
flush_rewrite_rules(false);
