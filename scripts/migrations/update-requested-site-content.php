<?php
/**
 * Apply the requested About the School, navigation, and internal portal updates.
 * Run explicitly with: docker compose exec -T wordpress php < scripts/migrations/update-requested-site-content.php
 */

if (!defined('ABSPATH')) {
    exit("Run this file through WP-CLI.\n");
}

$about = get_option('cic_about_head_settings', []);
if (!is_array($about)) {
    $about = [];
}
$about_defaults = cic_get_about_head_settings();
$about = array_merge($about_defaults, $about);
$about['about_body'] =
    'The G.S. Sanyal School of Telecommunication at the Indian Institute of Technology Kharagpur advances education and research across modern communication technologies. The School brings together students, faculty and researchers to develop knowledge and solutions for a connected world.';
update_option('cic_about_head_settings', $about);

$header = cic_get_header_settings();
$header['nav_headings'] = array_values(
    array_filter($header['nav_headings'], function ($item) {
        return strcasecmp(trim($item['title'] ?? ''), 'IIT KGP') !== 0;
    }),
);

foreach ($header['nav_headings'] as &$heading) {
    $title = strtolower(trim($heading['title'] ?? ''));
    if ($title === 'about us') {
        $heading['url'] = '';
        foreach ($heading['subheadings'] as &$sub) {
            if (strcasecmp(trim($sub['title'] ?? ''), 'Our Department') === 0) {
                $sub['url'] = home_url('/#dept');
            }
        }
        unset($sub);
    } elseif ($title === 'people' || $title === 'research' || $title === 'internal') {
        $heading['url'] = '';
    }
}
unset($heading);

$jobs = null;
foreach ($header['nav_headings'] as $item) {
    if (strcasecmp(trim($item['title'] ?? ''), 'Jobs') === 0) {
        $jobs = $item;
        break;
    }
}
if ($jobs !== null) {
    foreach ($header['nav_headings'] as &$heading) {
        if (strcasecmp(trim($heading['title'] ?? ''), 'Jobs') === 0) {
            $heading['url'] = home_url('/jobs/');
        }
    }
    unset($heading);
}

foreach ($header['nav_headings'] as &$heading) {
    if (strcasecmp(trim($heading['title'] ?? ''), 'Internal') !== 0) {
        continue;
    }
    $heading['subheadings'] = array_values(
        array_filter($heading['subheadings'] ?? [], function ($item) {
            return !in_array(
                strtolower(trim($item['title'] ?? '')),
                ['erp login', 'moodle login'],
                true,
            );
        }),
    );
    $heading['subheadings'][] = [
        'title' => 'IIT KGP ERP Login',
        'url' => 'https://erp.iitkgp.ac.in/',
        'sub_subheadings' => [],
    ];
    $heading['subheadings'][] = [
        'title' => 'IIT KGP Moodle',
        'url' => 'https://moodle.iitkgp.ac.in/moodle/',
        'sub_subheadings' => [],
    ];
}
unset($heading);

// All top-level entries are non-navigating labels when they have children.
foreach ($header['nav_headings'] as &$heading) {
    if (!empty($heading['subheadings'])) {
        $heading['url'] = '';
    }
}
unset($heading);

update_option('cic_header_settings', $header);

$department = get_option('cic_dept_settings', []);
if (!is_array($department)) {
    $department = [];
}
$department = array_merge(cic_get_dept_settings(), $department);
foreach ($department['cards'] as &$card) {
    if (strcasecmp(trim($card['title'] ?? ''), 'Our Department') === 0) {
        $card['btn_url'] = home_url('/#dept');
    }
}
unset($card);
update_option('cic_dept_settings', $department);

WP_CLI::success(
    'Updated About the School content, top-level navigation labels, Our Department destination, and Internal Portal links.',
);
