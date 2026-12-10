<?php
/** Explicit, one-time defaults requested on 30 November 2026. Run through Docker. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require_once '/var/www/html/wp-load.php';

if (get_option('cic_social_defaults_20261130')) {
    echo "Social defaults have already been applied.\n";
    return;
}

// Generic platform homepages, not claims about department or faculty accounts.
$defaults = [
    ['label' => 'Instagram', 'url' => 'https://www.instagram.com/', 'icon_image' => 0],
    ['label' => 'LinkedIn', 'url' => 'https://www.linkedin.com/', 'icon_image' => 0],
    ['label' => 'YouTube', 'url' => 'https://www.youtube.com/', 'icon_image' => 0],
    ['label' => 'Facebook', 'url' => 'https://www.facebook.com/', 'icon_image' => 0],
];
$links = get_option('cic_department_social_links', []);
if (!is_array($links)) {
    throw new RuntimeException('Unexpected department social data; left unchanged.');
}
$labels = array_map('strtolower', array_column($links, 'label'));
foreach ($defaults as $link) {
    if (!in_array(strtolower($link['label']), $labels, true)) {
        $links[] = $link;
    }
}
update_option('cic_department_social_links', cic_clean_social_links($links));

$count = 0;
foreach (get_users(['role' => 'faculty', 'fields' => 'ID']) as $user_id) {
    // Preserve every existing nonempty set, including custom URLs and symbols.
    if (get_user_meta($user_id, 'faculty_social_links', true)) {
        continue;
    }
    update_user_meta($user_id, 'faculty_social_links', $defaults);
    $count++;
}
update_option('cic_social_defaults_20261130', true);
echo "Department defaults saved; added editable social links to {$count} faculty profiles.\n";
