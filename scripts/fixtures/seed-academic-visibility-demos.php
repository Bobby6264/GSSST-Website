<?php
/** Seed isolated, clearly marked project/publication visibility demos; run through Docker. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require '/var/www/html/wp-load.php';

$demo_posts = get_posts([
    'post_type' => ['cic_project', 'cic_publication'],
    'post_status' => ['publish', 'draft', 'pending', 'private', 'trash'],
    'numberposts' => -1,
    'meta_key' => 'cic_demo_visibility_test',
    'meta_value' => '1',
]);
if (in_array('--remove', $argv, true)) {
    $count = 0;
    foreach ($demo_posts as $post) {
        if ($post->post_status !== 'trash') {
            wp_trash_post($post->ID);
            $count++;
        }
    }
    echo "Moved {$count} marked demo records to Trash. They can be restored from WordPress Trash.\n";
    exit();
}

$faculty = get_users([
    'role' => 'faculty',
    'orderby' => 'display_name',
    'order' => 'ASC',
    'number' => -1,
]);
if (count($faculty) < 5) {
    fwrite(
        STDERR,
        "At least five faculty accounts are needed to demonstrate distinct owners, contributors and viewers. No records were created.\n",
    );
    exit(1);
}
$admins = array_map(
    'absint',
    get_users(['role' => 'administrator', 'fields' => 'ID', 'number' => -1]),
);
$cases = [
    'contributors' => ['owner' => 0, 'members' => [1, 2]],
    'viewers' => ['owner' => 1, 'members' => [2, 3]],
    'public' => ['owner' => 2, 'members' => []],
];
$created = [];
foreach (['cic_project', 'cic_publication'] as $post_type) {
    $label = $post_type === 'cic_project' ? 'Project' : 'Publication';
    $prefix = $post_type;
    foreach ($cases as $case => $selection) {
        $owner = $faculty[$selection['owner']];
        $key = $post_type . ':' . $case . ':' . (int) $owner->ID;
        $existing = get_posts([
            'post_type' => $post_type,
            'post_status' => ['publish', 'draft', 'pending', 'private', 'trash'],
            'numberposts' => 1,
            'fields' => 'ids',
            'meta_key' => '_cic_demo_visibility_key',
            'meta_value' => $key,
        ]);
        if ($existing) {
            continue;
        }

        $case_label =
            $case === 'contributors'
                ? 'Two contributors'
                : ($case === 'viewers'
                    ? 'Viewers only, no faculty contributors'
                    : 'Public access');
        $title =
            '[DEMO] ' . $label . ' visibility test — ' . $case_label . ' — ' . $owner->display_name;
        $body =
            '<p><strong>DEMO RECORD — NOT REAL DEPARTMENT WORK.</strong></p><p>This placeholder exists only to check ' .
            esc_html(strtolower($label)) .
            ' visibility and contributor/viewer permissions. Owner: ' .
            esc_html($owner->display_name) .
            '.</p>';
        if ($case === 'contributors') {
            $names = [
                $faculty[$selection['members'][0]]->display_name,
                $faculty[$selection['members'][1]]->display_name,
            ];
            $body .= '<p>Faculty contributors: ' . esc_html(implode(' and ', $names)) . '.</p>';
        } elseif ($case === 'viewers') {
            $names = [
                $faculty[$selection['members'][0]]->display_name,
                $faculty[$selection['members'][1]]->display_name,
            ];
            $body .=
                '<p>Faculty viewers: ' .
                esc_html(implode(' and ', $names)) .
                '. No faculty contributors are assigned. Administrator access remains automatic.</p>';
        } else {
            $body .= '<p>This placeholder is public so it can be checked without signing in.</p>';
        }
        $id = wp_insert_post(
            [
                'post_type' => $post_type,
                'post_status' => 'publish',
                'post_title' => $title,
                'post_content' => $body,
                'post_excerpt' =>
                    'DEMO ONLY — placeholder for access-control testing; not a real ' .
                    strtolower($label) .
                    '.',
                'post_author' => (int) $owner->ID,
            ],
            true,
        );
        if (is_wp_error($id)) {
            fwrite(STDERR, $id->get_error_message() . "\n");
            continue;
        }

        if ($post_type === 'cic_project') {
            update_post_meta($id, 'cic_record', [
                'code' => 'DEMO-VISIBILITY',
                'lead' => $owner->display_name,
                'sponsor' => 'DEMO ONLY — not a real project',
                'url' => '',
                'status' => 'current',
            ]);
        } else {
            update_post_meta($id, 'cic_record', [
                'year' => '2026',
                'venue' => 'DEMO ONLY — not a real publication',
                'doi' => '',
                'url' => '',
            ]);
        }

        $selected_contributors =
            $case === 'contributors'
                ? array_map(static function ($index) use ($faculty) {
                    return (int) $faculty[$index]->ID;
                }, $selection['members'])
                : [];
        $selected_viewers =
            $case === 'viewers'
                ? array_map(static function ($index) use ($faculty) {
                    return (int) $faculty[$index]->ID;
                }, $selection['members'])
                : [];
        $contributors = array_values(array_unique($selected_contributors));
        $viewers = array_values(
            array_unique(array_merge($selected_contributors, $selected_viewers)),
        );
        update_post_meta($id, $prefix . '_visibility', $case === 'public' ? 'public' : 'private');
        update_post_meta($id, $prefix . '_contributors', $contributors);
        update_post_meta($id, $prefix . '_viewers', $viewers);
        update_post_meta($id, '_cic_demo_visibility_key', $key);
        update_post_meta($id, 'cic_demo_visibility_test', '1');
        update_post_meta($id, '_cic_demo_visibility_case', $case);
        $created[] = $id;
        echo $post_type .
            ' #' .
            $id .
            ' — ' .
            $case_label .
            ' — owner: ' .
            $owner->display_name .
            PHP_EOL;
    }
}
echo 'Created ' .
    count($created) .
    ' clearly marked demo records. Re-running is safe. Use --remove to move only these marked records to Trash.' .
    PHP_EOL;
