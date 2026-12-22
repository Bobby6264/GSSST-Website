<?php
/** Run with docker compose exec -T -u www-data wordpress php < scripts/migrations/import-laboratory-icons.php */
if (PHP_SAPI !== 'cli') {
    exit(1);
}
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/image.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
require_once ABSPATH . 'wp-admin/includes/media.php';

$failed = false;
foreach (['hardware-laboratory', 'mspc-lab', 'network-lab', 'project-lab'] as $slug) {
    $lab = get_page_by_path($slug, OBJECT, 'cic_lab');
    if (!$lab) {
        fwrite(STDERR, "Laboratory not found: $slug\n");
        $failed = true;
        continue;
    }
    $record = (array) get_post_meta($lab->ID, 'cic_directory_record', true);
    $existing = get_posts([
        'post_type' => 'attachment',
        'post_status' => 'inherit',
        'fields' => 'ids',
        'numberposts' => 1,
        'meta_key' => '_cic_seed_laboratory_icon',
        'meta_value' => $slug,
    ]);
    $id = $existing[0] ?? 0;
    if (!$id || !wp_attachment_is_image($id)) {
        $source = get_theme_file_path("assets/images/laboratory-icons/$slug.png");
        $temporary = wp_tempnam($source);
        if (!$temporary || !copy($source, $temporary)) {
            fwrite(STDERR, "Could not prepare icon for $slug\n");
            $failed = true;
            continue;
        }
        $id = media_handle_sideload([
            'name' => "$slug-icon.png",
            'tmp_name' => $temporary,
        ], $lab->ID, $lab->post_title . ' icon');
        if (is_wp_error($id)) {
            wp_delete_file($temporary);
            fwrite(STDERR, "$slug: " . $id->get_error_message() . "\n");
            $failed = true;
            continue;
        }
        update_post_meta($id, '_cic_seed_laboratory_icon', $slug);
    }
    if (!wp_attachment_is_image(absint($record['icon'] ?? 0))) {
        $record['icon'] = $id;
        update_post_meta($lab->ID, 'cic_directory_record', wp_slash($record));
    }
    echo "$slug: Media Library attachment $id\n";
}
exit($failed ? 1 : 0);
