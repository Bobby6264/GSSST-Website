<?php
/** Add clearly labelled, removable sample course records for a local preview. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require '/var/www/html/wp-load.php';
$faculty = get_users(['role' => 'faculty', 'orderby' => 'display_name', 'order' => 'ASC']);
$created = 0;
foreach ($faculty as $person) {
    foreach (['2024', '2025', '2026'] as $year) {
        $title = '[DEMO] Sample course ' . substr($year, -2);
        $existing = get_posts([
            'post_type' => 'cic_course',
            'post_status' => 'any',
            'author' => $person->ID,
            'meta_key' => 'cic_demo_teaching_year',
            'meta_value' => $year,
            'numberposts' => 1,
            'fields' => 'ids',
        ]);
        if ($existing) {
            continue;
        }
        $id = wp_insert_post(
            [
                'post_type' => 'cic_course',
                'post_status' => 'publish',
                'post_title' => $title,
                'post_excerpt' => '',
                'post_author' => $person->ID,
            ],
            true,
        );
        if (is_wp_error($id)) {
            throw new RuntimeException($id->get_error_message());
        }
        update_post_meta($id, 'cic_record', ['year' => $year, 'url' => '', 'status' => 'current']);
        update_post_meta($id, 'cic_demo_teaching_record', 1);
        update_post_meta($id, 'cic_demo_teaching_year', $year);
        $created++;
    }
}
echo "Created {$created} clearly labelled demo course records across " .
    count($faculty) .
    " faculty accounts. Remove posts marked cic_demo_teaching_record to clean them up.\n";
