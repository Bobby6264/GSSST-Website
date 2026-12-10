<?php
/** Run once through Docker; preserve previous copy and all original programme pages. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require '/var/www/html/wp-load.php';
if (get_option('cic_academic_cards_v1')) {
    echo "Academic cards already configured.\n";
    exit();
}
$page = get_page_by_path('academics');
if (!$page) {
    throw new RuntimeException('Academics page is missing.');
}
wp_save_post_revision($page->ID);
update_post_meta($page->ID, 'cic_before_academic_cards', $page->post_content);
$cards = [
    'mtech' => [
        'M.Tech — Wireless Communications and Networks',
        'Explore the semester-wise curriculum, subjects and credits for Wireless Communications and Networks.',
        [
            [
                'label' => 'Course information',
                'url' =>
                    'https://erp.iitkgp.ac.in/ERPWebServices/curricula/CurriculaSubjectsList.jsp?stuType=PG&splCode=GS1&curr_type=NEW',
            ],
        ],
    ],
    'joint-mtech-phd' => ['Joint M.Tech / PhD', '', []],
    'phd' => [
        'PhD Programme',
        'Research in telecommunications and related fields.',
        [['label' => 'Research areas and faculty', 'url' => home_url('/research/')]],
    ],
    'ms-research' => [
        'M.S. by Research',
        'Explore research at the G.S. Sanyal School of Telecommunication.',
        [['label' => 'Research areas and faculty', 'url' => home_url('/research/')]],
    ],
    'resources' => [
        'Academic resources',
        '',
        [
            [
                'label' => 'Postgraduate curriculum directory',
                'url' =>
                    'https://erp.iitkgp.ac.in/ERPWebServices/curricula/specialisationList_new_curr.jsp?stuType=PG',
            ],
            [
                'label' => 'School information · IIT Kharagpur',
                'url' => 'https://www.iitkgp.ac.in/department/GS',
            ],
        ],
    ],
];
$order = 0;
foreach ($cards as $slug => $card) {
    $existing = get_posts([
        'post_type' => 'cic_academic_card',
        'post_status' => 'any',
        'name' => $slug,
        'numberposts' => 1,
    ]);
    if ($existing) {
        continue;
    }
    $id = wp_insert_post(
        [
            'post_type' => 'cic_academic_card',
            'post_status' => 'publish',
            'post_title' => $card[0],
            'post_name' => $slug,
            'menu_order' => $order++ * 10,
        ],
        true,
    );
    if (is_wp_error($id)) {
        throw new RuntimeException($id->get_error_message());
    }
    update_post_meta($id, 'cic_academic_card', [
        'description' => $card[1],
        'links' => $card[2],
        'pdf_id' => 0,
        'pdf_label' => '',
    ]);
}
$result = wp_update_post(
    [
        'ID' => $page->ID,
        'post_content' =>
            '<p>Explore postgraduate programmes, research degrees and academic resources at the G.S. Sanyal School of Telecommunication.</p>',
    ],
    true,
);
if (is_wp_error($result)) {
    throw new RuntimeException($result->get_error_message());
}
update_option('cic_academic_cards_v1', 1);
echo "Academic Cards configured. Sample content removed from Academics; originals preserved.\n";
