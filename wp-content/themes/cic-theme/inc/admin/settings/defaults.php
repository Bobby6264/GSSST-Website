<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Default Settings Getters
 */
function cic_get_header_settings()
{
    $defaults = [
        'dept_name' => 'G.S. Sanyal School of Telecommunication',
        'dept_subtitle' => 'INDIAN INSTITUTE OF TECHNOLOGY KHARAGPUR',
        'logo_url' => get_template_directory_uri() . '/assets/images/iitkgp-logo.png',
        'dept_logo_url' => get_template_directory_uri() . '/assets/images/Department-logo.png',
        'nav_headings' => [
            [
                'title' => 'HOME',
                'url' => home_url('/'),
                'subheadings' => [],
            ],
            [
                'title' => 'ABOUT US',
                'url' => '#',
                'subheadings' => [
                    ['title' => "Head's Message", 'url' => '#head', 'sub_subheadings' => []],
                    ['title' => 'Our Department', 'url' => '#dept', 'sub_subheadings' => []],
                    ['title' => 'History & Vision', 'url' => '#about', 'sub_subheadings' => []],
                ],
            ],
            [
                'title' => 'PEOPLE',
                'url' => '#',
                'subheadings' => [
                    [
                        'title' => 'Faculty Members',
                        'url' => '#',
                        'sub_subheadings' => [
                            ['title' => 'Professors', 'url' => '#'],
                            ['title' => 'Associate Professors', 'url' => '#'],
                            ['title' => 'Assistant Professors', 'url' => '#'],
                        ],
                    ],
                    [
                        'title' => 'Staff & Administration',
                        'url' => '#',
                        'sub_subheadings' => [
                            ['title' => 'Technical Staff', 'url' => '#'],
                            ['title' => 'Administrative Staff', 'url' => '#'],
                        ],
                    ],
                    ['title' => 'Notable Alumni', 'url' => '#', 'sub_subheadings' => []],
                ],
            ],
            [
                'title' => 'ACADEMICS',
                'url' => '#',
                'subheadings' => [
                    [
                        'title' => 'Programmes Offered',
                        'url' => '#',
                        'sub_subheadings' => [
                            ['title' => 'M.Tech Programmes', 'url' => '#'],
                            ['title' => 'Joint M.Tech/PhD', 'url' => '#'],
                            ['title' => 'PhD Programme', 'url' => '#'],
                        ],
                    ],
                    ['title' => 'Academic Curriculum', 'url' => '#', 'sub_subheadings' => []],
                    ['title' => 'Timetable & Schedules', 'url' => '#', 'sub_subheadings' => []],
                ],
            ],
            [
                'title' => 'RESEARCH',
                'url' => '#',
                'subheadings' => [
                    ['title' => 'Research Areas', 'url' => '#', 'sub_subheadings' => []],
                    ['title' => 'Publications', 'url' => '#', 'sub_subheadings' => []],
                    ['title' => 'Laboratories & Facilities', 'url' => '#', 'sub_subheadings' => []],
                    ['title' => 'Funded Projects', 'url' => '#', 'sub_subheadings' => []],
                ],
            ],
            [
                'title' => 'AWARDS',
                'url' => '#',
                'subheadings' => [
                    ['title' => 'Faculty Awards', 'url' => '#', 'sub_subheadings' => []],
                    ['title' => 'Student Awards', 'url' => '#', 'sub_subheadings' => []],
                ],
            ],
            [
                'title' => 'IIT KGP',
                'url' => 'https://www.iitkgp.ac.in',
                'subheadings' => [],
            ],
            ['title' => 'Jobs', 'url' => home_url('/jobs/'), 'subheadings' => []],
            [
                'title' => 'Internal',
                'url' => '#',
                'subheadings' => [
                    ['title' => 'Login', 'url' => home_url('/login/'), 'sub_subheadings' => []],
                ],
            ],
        ],
    ];

    $saved = get_option('cic_header_settings', []);
    return wp_parse_args($saved, $defaults);
}

function cic_get_footer_settings()
{
    $defaults = [
        'brand_title' => 'G.S. Sanyal School of Telecommunication',
        'brand_address' => 'Indian Institute of Technology Kharagpur, West Bengal, India - 721302',
        'brand_logo_url' => get_template_directory_uri() . '/assets/images/iitkgp-logo.png',
        'quick_links' => [
            ['title' => 'Institute Home', 'url' => 'https://www.iitkgp.ac.in'],
            ['title' => 'ERP Portal', 'url' => '#'],
            ['title' => 'Central Library', 'url' => '#'],
        ],
        'academics_links' => [
            ['title' => 'Programmes', 'url' => '#'],
            ['title' => 'Admissions', 'url' => '#'],
            ['title' => 'Academic Calendar', 'url' => '#'],
        ],
        'contact_email' => 'head@gssst.iitkgp.ac.in',
        'contact_phone' => '+91-3222-282227',
        'copyright_text' => '© ' . date('Y') . ' IIT Kharagpur. All Rights Reserved.',
        'legal_links' => [
            ['title' => 'Privacy Policy', 'url' => '#'],
            ['title' => 'Terms of Use', 'url' => '#'],
        ],
        'show_map' => 1,
        'map_title' => 'FIND US',
        'map_location_name' => 'Takshashila Building, IIT Kharagpur',
        'map_embed_url' =>
            'https://maps.google.com/maps?q=Takshashila+Building,+IIT+Kharagpur&t=&z=16&ie=UTF8&iwloc=&output=embed',
    ];

    $saved = get_option('cic_footer_settings', []);
    return wp_parse_args($saved, $defaults);
}

function cic_get_hero_settings()
{
    $defaults = [
        'dark_image_id' => 0,
        'light_image_id' => 0,
        'title' => 'Advancing the Frontiers of Telecommunication',
        'headings' =>
            "Connecting Ideas, People and Possibilities\nShaping the Future of Communication",
        'subtitle' =>
            'Interdisciplinary research, world-class academic programs, and industry collaborations shape the engineering leaders of tomorrow.',
        'buttons' => [
            ['text' => 'Explore Programmes', 'url' => '#', 'style' => 'primary', 'new_tab' => 0],
            ['text' => 'Research Highlights', 'url' => '#', 'style' => 'secondary', 'new_tab' => 0],
        ],
    ];

    $saved = get_option('cic_hero_settings', []);
    return wp_parse_args($saved, $defaults);
}

function cic_get_hero_effects($settings, $mode)
{
    $id = $settings[$mode . '_image_id'];
    $panorama = get_post_meta($id, '_cic_hero_panorama', true) === 'v4';
    // Coordinates are measured at the antenna tips in the 2172 × 724 panoramas.
    $tips = $mode === 'dark' ? [[368, 60], [1791, 60]] : [[368, 62], [1787, 62]];
    $default_points = $panorama ? array_map(
        static fn($tip) => [round(100 * $tip[0] / 2172, 2), round(100 * $tip[1] / 724, 2)],
        $tips,
    ) : [];

    return [
        'points' => $settings[$mode . '_points'] ?? $default_points,
        'stars' => (bool) ($settings[$mode . '_stars'] ?? $panorama),
        'panorama' => $panorama,
    ];
}

function cic_get_news_settings()
{
    $defaults = [
        'ticker_count' => 10,
        'events_count' => 10,
        'news_count' => 10,
    ];

    $saved = get_option('cic_news_settings', []);
    return wp_parse_args($saved, $defaults);
}

function cic_get_about_head_settings()
{
    $defaults = [
        'about_title' => 'About the School',
        'established_text' => 'Established 1996',
        'about_body' => '',
        'visible_lines' => 0, // 0 = all lines
        'read_more_text' => 'Read more about the School',
        'read_more_url' => '#',
        'details_table' => [
            ['label' => 'Location', 'value' => 'IIT Campus, Kharagpur'],
            ['label' => 'Affiliation', 'value' => 'IIT Kharagpur'],
        ],
        // Head Message Section
        'head_tagline' => '— MESSAGE FROM THE HEAD',
        'head_title' => 'Welcome to the <em>G.S. Sanyal School of Telecommunication</em>',
        'head_message' => '',
        'head_visible_lines' => 0,
        'head_read_more_text' => 'Read more',
        'head_name' => '',
        'head_role' => '',
        'head_email' => '',
        'head_photo_url' => '',
    ];

    $saved = get_option('cic_about_head_settings', []);
    return wp_parse_args($saved, $defaults);
}

function cic_landing_groups_with_minimum($groups, $defaults, $title_key)
{
    $groups = is_array($groups) ? $groups : [];
    foreach ($defaults as $default) {
        if (count($groups) >= 3) {
            break;
        }
        $titles = array_map('strtolower', array_column($groups, $title_key));
        if (!in_array(strtolower($default[$title_key]), $titles, true)) {
            $groups[] = $default;
        }
    }
    return $groups;
}

function cic_get_dept_settings()
{
    $defaults = [
        'section_title' => 'Explore Our Department',
        'section_description' => '',
        'cards' => [
            [
                'title' => 'Research & Innovation',
                'description' =>
                    'Engage with cutting-edge research that addresses global challenges.',
                'btn_text' => 'Explore',
                'btn_url' => home_url('/research/'),
                'icon_type' => 'chip',
            ],
            [
                'title' => 'Faculty & Staff',
                'description' =>
                    'Meet our distinguished faculty members committed to student success.',
                'btn_text' => 'Directory',
                'btn_url' => home_url('/faculty/'),
                'icon_type' => 'users',
            ],
            [
                'title' => 'Laboratories & Facilities',
                'description' => 'Explore the facilities that support teaching and research.',
                'btn_text' => 'Explore Labs',
                'btn_url' => cic_laboratories_section_url(),
                'icon_type' => 'flask',
            ],
        ],
    ];

    $saved = get_option('cic_dept_settings', []);
    $settings = wp_parse_args($saved, $defaults);
    $settings['cards'] = cic_landing_groups_with_minimum(
        $settings['cards'],
        $defaults['cards'],
        'title',
    );
    return $settings;
}

function cic_get_academics_settings()
{
    $defaults = [
        'section_title' => 'Academics & Resources',
        'columns' => [
            [
                'col_title' => 'Postgraduate Taught',
                'items' => [
                    ['title' => 'M.Tech Programs', 'url' => '#'],
                    ['title' => 'Joint M.Tech/PhD', 'url' => '#'],
                ],
            ],
            [
                'col_title' => 'Postgraduate Research',
                'items' => [
                    ['title' => 'M.S. by Research', 'url' => '#'],
                    ['title' => 'PhD Program', 'url' => '#'],
                ],
            ],
            [
                'col_title' => 'Resources',
                'items' => [
                    ['title' => 'Academic Curriculum', 'url' => '#'],
                    ['title' => 'Time Table', 'url' => '#'],
                ],
            ],
        ],
    ];

    $saved = get_option('cic_academics_settings', []);
    $settings = wp_parse_args($saved, $defaults);
    $settings['columns'] = cic_landing_groups_with_minimum(
        $settings['columns'],
        $defaults['columns'],
        'col_title',
    );
    return $settings;
}

function cic_get_gallery_settings()
{
    $defaults = [
        'images' => [],
        'speed' => 'slow',
        'pause_on_hover' => 1,
    ];

    $saved = get_option('cic_gallery_settings', []);
    return wp_parse_args($saved, $defaults);
}
