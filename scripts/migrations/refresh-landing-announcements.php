<?php
/** Explicit content refresh requested by the user. Run through Docker, never on page render. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require '/var/www/html/wp-load.php';
if (get_option('cic_landing_announcements_refresh_v1')) {
    echo "Announcements already refreshed; later edits preserved.\n";
    exit();
}
$old = [
    150 => 'e',
    148 => 'd',
    146 => 'c',
    144 => 'b',
    142 => 'a',
    37 => 'Annual Technology Symposium 2026: Call for Papers & Registrations',
    38 => 'International Workshop on Quantum Computing and High-Speed Optical Networks',
    39 => 'Distinguished Guest Lecture: Next-Gen Edge AI Architecture by Dr. Rajesh Patel',
    35 => 'GSSST Research Team Secures ₹4.5 Crore National Grant for Next-Gen 6G Testbed',
    36 => 'School of Telecommunication Students Win First Prize at National Smart Infrastructure Hackathon',
    34 => 'Prof. Arundhati Sharma Appointed to IEEE Editorial Board on Wireless Communications',
    31 => 'M.Tech. Admission 2026-27 Applications open',
    32 => 'PhD Admission Schedule 2026-27 (Autumn Session)',
    33 => 'Convocation 2026 — Official Date, Schedule and Guidelines',
];
$archived = [];
foreach ($old as $id => $title) {
    $post = get_post($id);
    if (
        !$post ||
        html_entity_decode($post->post_title, ENT_QUOTES, 'UTF-8') !== $title ||
        !in_array($post->post_type, ['news', 'event', 'notice'], true)
    ) {
        continue;
    }
    wp_save_post_revision($id);
    update_post_meta($id, 'cic_before_announcement_refresh', [
        'status' => $post->post_status,
        'title' => $post->post_title,
        'content' => $post->post_content,
        'excerpt' => $post->post_excerpt,
    ]);
    $result = wp_update_post(['ID' => $id, 'post_status' => 'draft'], true);
    if (is_wp_error($result)) {
        throw new RuntimeException($result->get_error_message());
    }
    $archived[] = $id;
}
$erp =
    'https://erp.iitkgp.ac.in/ERPWebServices/curricula/CurriculaSubjectsList.jsp?stuType=PG&splCode=GS1&curr_type=NEW';
$cep = 'https://erp.iitkgp.ac.in/CEP/courses.htm';
$school = 'https://www.iitkgp.ac.in/department/GS';
$entries = [
    [
        'news',
        'Wireless Communications and Networks: official curriculum',
        'Explore semester-wise subjects, course codes and credits for the School’s M.Tech specialisation on the institute ERP.',
        '<p>The official ERP curriculum for Wireless Communications and Networks is available by semester.</p><p><a href="' .
        esc_url($erp) .
        '">Open the official curriculum</a>.</p>',
        $erp,
    ],
    [
        'news',
        'Explore faculty research and ongoing projects',
        'Browse the School’s research interests, meet faculty working in each area, and explore department projects.',
        '<p>Explore research areas, faculty profiles and project information through the School’s research directory.</p><p><a href="' .
        esc_url(home_url('/research/')) .
        '">Explore research at GSSST</a>.</p>',
        home_url('/research/'),
    ],
    [
        'news',
        'Research degrees at the School of Telecommunication',
        'Discover the School’s M.S. and PhD research programmes and connect with faculty through the department directory.',
        '<p>The School’s research activities include M.S. and PhD programmes in telecommunications.</p><p><a href="' .
        esc_url($school) .
        '">School information on the IIT Kharagpur website</a> · <a href="' .
        esc_url(home_url('/academics/')) .
        '">Academic programmes</a>.</p>',
        $school,
    ],
    [
        'event',
        'IndoML 2026: responsible AI and machine learning',
        'Institute event · 18–20 December 2026. IIT Kharagpur’s Platinum Jubilee symposium focuses on machine learning and responsible AI.',
        '<p>IIT Kharagpur institute event: IndoML, 18–20 December 2026.</p><p><a href="' .
        esc_url($cep) .
        '">Official programme and registration information</a>.</p>',
        $cep,
    ],
    [
        'event',
        'AI for Transportation and Mobility',
        'Institute event · 28–30 December 2026. Explore this IIT Kharagpur conference through the official continuing-education programme listing.',
        '<p>IIT Kharagpur institute event: AI for Transportation and Mobility, 28–30 December 2026.</p><p><a href="' .
        esc_url($cep) .
        '">Official programme and registration information</a>.</p>',
        $cep,
    ],
    [
        'event',
        'Scientific communication workshop for STEMM students',
        'Institute event · 8–10 January 2027. A workshop on effective scientific communication, listed on IIT Kharagpur’s CEP portal.',
        '<p>IIT Kharagpur institute workshop: Empowering STEMM Students for Effective Scientific Communication, 8–10 January 2027.</p><p><a href="' .
        esc_url($cep) .
        '">Official programme and registration information</a>.</p>',
        $cep,
    ],
];
$created = [];
foreach ($entries as $entry) {
    $key = md5($entry[0] . '|' . $entry[1]);
    $existing = get_posts([
        'post_type' => $entry[0],
        'post_status' => 'any',
        'meta_key' => 'cic_announcement_refresh_key',
        'meta_value' => $key,
        'numberposts' => 1,
    ]);
    if ($existing) {
        continue;
    }
    $id = wp_insert_post(
        [
            'post_type' => $entry[0],
            'post_status' => 'publish',
            'post_title' => $entry[1],
            'post_excerpt' => $entry[2],
            'post_content' => $entry[3],
            'post_author' => get_users([
                'role' => 'administrator',
                'number' => 1,
                'fields' => 'ID',
            ])[0],
        ],
        true,
    );
    if (is_wp_error($id)) {
        throw new RuntimeException($id->get_error_message());
    }
    update_post_meta($id, 'cic_announcement_refresh_key', $key);
    update_post_meta($id, 'cic_announcement_source_url', $entry[4]);
    update_post_meta($id, '_show_in_latest', '1');
    $created[] = $id;
}
update_option('cic_landing_announcements_refresh_v1', [
    'archived' => $archived,
    'created' => $created,
    'checked' => current_time('mysql'),
]);
echo 'Archived ' .
    count($archived) .
    ' placeholder records as drafts; published ' .
    count($created) .
    " sourced updates. All remain editable in WordPress.\n";
