<?php
/**
 * GSSST Theme Admin Panel - Options & Settings Registration
 */

if (!defined('ABSPATH')) {
    exit;
}

require_once get_template_directory() . '/inc/admin/admin-views.php';

/**
 * Register Top-level Admin Menu & Submenus
 */
function cic_register_admin_menus() {
    $capability = 'manage_options';

    // Top Level Menu: Landing Page
    add_menu_page(
        __('Landing Page Settings', 'cic-theme'),
        __('Landing Page', 'cic-theme'),
        $capability,
        'cic-landing-hero',
        'cic_render_hero_page',
        'dashicons-admin-generic',
        25
    );

    // Submenu: Hero Section (same as parent)
    add_submenu_page(
        'cic-landing-hero',
        __('Hero Section', 'cic-theme'),
        __('Hero Section', 'cic-theme'),
        $capability,
        'cic-landing-hero',
        'cic_render_hero_page'
    );

    // Submenu: News & Ticker (Renamed to News & Events)
    add_submenu_page(
        'cic-landing-hero',
        __('News & Events Settings', 'cic-theme'),
        __('News & Events', 'cic-theme'),
        $capability,
        'cic-landing-news',
        'cic_render_news_page'
    );

    add_menu_page(
        __('Notices & Announcements', 'cic-theme'),
        __('Notices & Announcements', 'cic-theme'),
        $capability,
        'cic-landing-news',
        'cic_render_news_page',
        'dashicons-megaphone',
        25.1
    );

    // Submenu: About Us & Head
    add_submenu_page(
        'cic-landing-hero',
        __('About Us & Head Message', 'cic-theme'),
        __('About & Head', 'cic-theme'),
        $capability,
        'cic-landing-about-head',
        'cic_render_about_head_page'
    );

    // Submenu: Explore Department
    add_submenu_page(
        'cic-landing-hero',
        __('Explore Our Department', 'cic-theme'),
        __('Explore Department', 'cic-theme'),
        $capability,
        'cic-landing-dept',
        'cic_render_dept_page'
    );

    // Submenu: Academics & Resources
    add_submenu_page(
        'cic-landing-hero',
        __('Academics & Resources', 'cic-theme'),
        __('Academics & Resources', 'cic-theme'),
        $capability,
        'cic-landing-academics',
        'cic_render_academics_page'
    );

    // Submenu: Photo Gallery
    add_submenu_page(
        'cic-landing-hero',
        __('Photo Gallery', 'cic-theme'),
        __('Gallery', 'cic-theme'),
        $capability,
        'cic-landing-gallery',
        'cic_render_gallery_page'
    );

    // Header and footer keep separate forms and their existing saved options.
    add_menu_page(__('Header Settings', 'cic-theme'), __('Header', 'cic-theme'), $capability, 'cic-header', 'cic_render_header_page', 'dashicons-heading', 26.1);
    add_menu_page(__('Footer Settings', 'cic-theme'), __('Footer', 'cic-theme'), $capability, 'cic-footer', 'cic_render_footer_page', 'dashicons-editor-kitchensink', 26.2);

    // Top Level Menu: Faculty Page
    add_menu_page(
        __('Faculty Page Settings', 'cic-theme'),
        __('Faculty Page', 'cic-theme'),
        $capability,
        'cic-faculty-page',
        'cic_render_faculty_page_settings',
        'dashicons-groups',
        27
    );
}
add_action('admin_menu', 'cic_register_admin_menus');

/**
 * Enqueue Admin Assets (Media uploader, scripts, styles)
 */
function cic_admin_enqueue_assets($hook) {
    // Apply shared sizing only inside the authenticated WordPress administration.
    wp_enqueue_style('cic-admin-layout', get_template_directory_uri() . '/inc/admin/assets/admin-layout.css', array(), filemtime(__DIR__ . '/assets/admin-layout.css'));
    wp_enqueue_script('cic-admin-layout', get_template_directory_uri() . '/inc/admin/assets/admin-layout.js', array(), filemtime(__DIR__ . '/assets/admin-layout.js'), true);
    // Only load on our theme settings pages
    if (strpos($hook, 'cic-') === false) {
        return;
    }

    // WordPress Media Uploader
    wp_enqueue_media();

    // FontAwesome for icon previews in admin
    wp_enqueue_style('font-awesome', 'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css', array(), '6.4.0');

    // Admin CSS & JS
    cic_enqueue_style('cic-admin-style', '/inc/admin/assets/admin-style.css');
    cic_enqueue_script('cic-admin-script', '/inc/admin/assets/admin-script.js', array('jquery', 'jquery-ui-sortable'));
    wp_localize_script('cic-admin-script', 'cicGalleryCover', array('url' => get_template_directory_uri() . '/assets/images/landingPage.jpeg'));
}
add_action('admin_enqueue_scripts', 'cic_admin_enqueue_assets');

/**
 * Default Settings Getters
 */
function cic_get_header_settings() {
    $defaults = array(
        'dept_name'      => 'G.S. Sanyal School of Telecommunication',
        'dept_subtitle'  => 'INDIAN INSTITUTE OF TECHNOLOGY KHARAGPUR',
        'logo_url'       => get_template_directory_uri() . '/assets/images/iitkgp-logo.png',
        'dept_logo_url'  => get_template_directory_uri() . '/assets/images/Department-logo.png',
        'nav_headings'  => array(
            array(
                'title'       => 'HOME',
                'url'         => home_url('/'),
                'subheadings' => array()
            ),
            array(
                'title'       => 'ABOUT US',
                'url'         => '#',
                'subheadings' => array(
                    array('title' => "Head's Message", 'url' => '#head', 'sub_subheadings' => array()),
                    array('title' => 'Our Department', 'url' => '#dept', 'sub_subheadings' => array()),
                    array('title' => 'History & Vision', 'url' => '#about', 'sub_subheadings' => array()),
                )
            ),
            array(
                'title'       => 'PEOPLE',
                'url'         => '#',
                'subheadings' => array(
                    array(
                        'title'           => 'Faculty Members',
                        'url'             => '#',
                        'sub_subheadings' => array(
                            array('title' => 'Professors', 'url' => '#'),
                            array('title' => 'Associate Professors', 'url' => '#'),
                            array('title' => 'Assistant Professors', 'url' => '#')
                        )
                    ),
                    array(
                        'title'           => 'Staff & Administration',
                        'url'             => '#',
                        'sub_subheadings' => array(
                            array('title' => 'Technical Staff', 'url' => '#'),
                            array('title' => 'Administrative Staff', 'url' => '#')
                        )
                    ),
                    array('title' => 'Notable Alumni', 'url' => '#', 'sub_subheadings' => array()),
                )
            ),
            array(
                'title'       => 'ACADEMICS',
                'url'         => '#',
                'subheadings' => array(
                    array(
                        'title'           => 'Programmes Offered',
                        'url'             => '#',
                        'sub_subheadings' => array(
                            array('title' => 'M.Tech Programmes', 'url' => '#'),
                            array('title' => 'Joint M.Tech/PhD', 'url' => '#'),
                            array('title' => 'PhD Programme', 'url' => '#')
                        )
                    ),
                    array('title' => 'Academic Curriculum', 'url' => '#', 'sub_subheadings' => array()),
                    array('title' => 'Timetable & Schedules', 'url' => '#', 'sub_subheadings' => array())
                )
            ),
            array(
                'title'       => 'RESEARCH',
                'url'         => '#',
                'subheadings' => array(
                    array('title' => 'Research Areas', 'url' => '#', 'sub_subheadings' => array()),
                    array('title' => 'Publications', 'url' => '#', 'sub_subheadings' => array()),
                    array('title' => 'Laboratories & Facilities', 'url' => '#', 'sub_subheadings' => array()),
                    array('title' => 'Funded Projects', 'url' => '#', 'sub_subheadings' => array())
                )
            ),
            array(
                'title'       => 'AWARDS',
                'url'         => '#',
                'subheadings' => array(
                    array('title' => 'Faculty Awards', 'url' => '#', 'sub_subheadings' => array()),
                    array('title' => 'Student Awards', 'url' => '#', 'sub_subheadings' => array())
                )
            ),
            array(
                'title'       => 'IIT KGP',
                'url'         => 'https://www.iitkgp.ac.in',
                'subheadings' => array()
            ),
            array('title' => 'Jobs', 'url' => home_url('/jobs/'), 'subheadings' => array()),
            array(
                'title'       => 'Internal',
                'url'         => '#',
                'subheadings' => array(
                    array('title' => 'Login', 'url' => home_url('/login/'), 'sub_subheadings' => array())
                )
            )
        )
    );

    $saved = get_option('cic_header_settings', array());
    return wp_parse_args($saved, $defaults);
}

function cic_get_footer_settings() {
    $defaults = array(
        'brand_title'       => 'G.S. Sanyal School of Telecommunication',
        'brand_address'     => 'Indian Institute of Technology Kharagpur, West Bengal, India - 721302',
        'brand_logo_url'    => get_template_directory_uri() . '/assets/images/iitkgp-logo.png',
        'quick_links'       => array(
            array('title' => 'Institute Home', 'url' => 'https://www.iitkgp.ac.in'),
            array('title' => 'ERP Portal', 'url' => '#'),
            array('title' => 'Central Library', 'url' => '#'),
        ),
        'academics_links'   => array(
            array('title' => 'Programmes', 'url' => '#'),
            array('title' => 'Admissions', 'url' => '#'),
            array('title' => 'Academic Calendar', 'url' => '#'),
        ),
        'contact_email'     => 'head@gssst.iitkgp.ac.in',
        'contact_phone'     => '+91-3222-282227',
        'copyright_text'    => '© ' . date('Y') . ' IIT Kharagpur. All Rights Reserved.',
        'legal_links'       => array(
            array('title' => 'Privacy Policy', 'url' => '#'),
            array('title' => 'Terms of Use', 'url' => '#'),
        ),
        'show_map'          => 1,
        'map_title'         => 'FIND US',
        'map_location_name' => 'Takshashila Building, IIT Kharagpur',
        'map_embed_url'     => 'https://maps.google.com/maps?q=Takshashila+Building,+IIT+Kharagpur&t=&z=16&ie=UTF8&iwloc=&output=embed'
    );

    $saved = get_option('cic_footer_settings', array());
    return wp_parse_args($saved, $defaults);
}

function cic_get_hero_settings() {
    $defaults = array(
        'title'    => 'Advancing the Frontiers of Telecommunication',
        'headings' => "Connecting Ideas, People and Possibilities\nShaping the Future of Communication",
        'subtitle' => 'Interdisciplinary research, world-class academic programs, and industry collaborations shape the engineering leaders of tomorrow.',
        'buttons'  => array(
            array('text' => 'Explore Programmes', 'url' => '#', 'style' => 'primary', 'new_tab' => 0),
            array('text' => 'Research Highlights', 'url' => '#', 'style' => 'secondary', 'new_tab' => 0),
        )
    );

    $saved = get_option('cic_hero_settings', array());
    return wp_parse_args($saved, $defaults);
}

function cic_get_news_settings() {
    $defaults = array(
        'ticker_count' => 10,
        'events_count' => 10,
        'news_count'   => 10,
    );

    $saved = get_option('cic_news_settings', array());
    return wp_parse_args($saved, $defaults);
}

function cic_get_about_head_settings() {
    $defaults = array(
        'about_title'        => 'About the School',
        'established_text'   => 'Established 1996',
        'about_body'         => '',
        'visible_lines'      => 0, // 0 = all lines
        'read_more_text'     => 'Read more about the School',
        'read_more_url'      => '#',
        'details_table'      => array(
            array('label' => 'Location', 'value' => 'IIT Campus, Kharagpur'),
            array('label' => 'Affiliation', 'value' => 'IIT Kharagpur'),
        ),
        // Head Message Section
        'head_tagline'       => '— MESSAGE FROM THE HEAD',
        'head_title'         => 'Welcome to the <em>G.S. Sanyal School of Telecommunication</em>',
        'head_message'       => '',
        'head_visible_lines' => 0,
        'head_read_more_text' => 'Read more',
        'head_name'          => '',
        'head_role'          => '',
        'head_email'         => '',
        'head_photo_url'     => ''
    );

    $saved = get_option('cic_about_head_settings', array());
    return wp_parse_args($saved, $defaults);
}

function cic_landing_groups_with_minimum($groups, $defaults, $title_key) {
    $groups = is_array($groups) ? $groups : array();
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

function cic_get_dept_settings() {
    $defaults = array(
        'section_title' => 'Explore Our Department',
        'section_description' => 'Discover the people, research and facilities that bring our department together.',
        'cards'         => array(
            array(
                'title'       => 'Research & Innovation',
                'description' => 'Engage with cutting-edge research that addresses global challenges.',
                'btn_text'    => 'Explore',
                'btn_url'     => home_url('/research/'),
                'icon_type'   => 'chip'
            ),
            array(
                'title'       => 'Faculty & Staff',
                'description' => 'Meet our distinguished faculty members committed to student success.',
                'btn_text'    => 'Directory',
                'btn_url'     => home_url('/faculty/'),
                'icon_type'   => 'users'
            ),
            array(
                'title'       => 'Laboratories & Facilities',
                'description' => 'Explore the facilities that support teaching and research.',
                'btn_text'    => 'Explore Labs',
                'btn_url'     => cic_laboratories_section_url(),
                'icon_type'   => 'flask'
            ),
        )
    );

    $saved = get_option('cic_dept_settings', array());
    $settings = wp_parse_args($saved, $defaults);
    $settings['cards'] = cic_landing_groups_with_minimum($settings['cards'], $defaults['cards'], 'title');
    return $settings;
}

function cic_get_academics_settings() {
    $defaults = array(
        'section_title' => 'Academics & Resources',
        'columns'       => array(
            array(
                'col_title' => 'Postgraduate Taught',
                'items'     => array(
                    array('title' => 'M.Tech Programs', 'url' => '#'),
                    array('title' => 'Joint M.Tech/PhD', 'url' => '#'),
                )
            ),
            array(
                'col_title' => 'Postgraduate Research',
                'items'     => array(
                    array('title' => 'M.S. by Research', 'url' => '#'),
                    array('title' => 'PhD Program', 'url' => '#'),
                )
            ),
            array(
                'col_title' => 'Resources',
                'items'     => array(
                    array('title' => 'Academic Curriculum', 'url' => '#'),
                    array('title' => 'Time Table', 'url' => '#'),
                )
            )
        )
    );

    $saved = get_option('cic_academics_settings', array());
    $settings = wp_parse_args($saved, $defaults);
    $settings['columns'] = cic_landing_groups_with_minimum($settings['columns'], $defaults['columns'], 'col_title');
    return $settings;
}

function cic_get_gallery_settings() {
    $defaults = array(
        'images'         => array(),
        'speed'          => 'slow',
        'pause_on_hover' => 1
    );

    $saved = get_option('cic_gallery_settings', array());
    return wp_parse_args($saved, $defaults);
}

/**
 * Register Settings with WP Settings API & Sanitization Callbacks
 */
function cic_register_settings() {
    // 1. Header Settings
    register_setting('cic_header_settings_group', 'cic_header_settings', array(
        'sanitize_callback' => 'cic_sanitize_header_settings'
    ));

    // 2. Footer Settings
    register_setting('cic_footer_settings_group', 'cic_footer_settings', array(
        'sanitize_callback' => 'cic_sanitize_footer_settings'
    ));

    // 3. Hero Settings
    register_setting('cic_hero_settings_group', 'cic_hero_settings', array(
        'sanitize_callback' => 'cic_sanitize_hero_settings'
    ));

    // 4. News Settings
    register_setting('cic_news_settings_group', 'cic_news_settings', array(
        'sanitize_callback' => 'cic_sanitize_news_settings'
    ));

    // 5. About & Head Settings
    register_setting('cic_about_head_settings_group', 'cic_about_head_settings', array(
        'sanitize_callback' => 'cic_sanitize_about_head_settings'
    ));

    // 6. Explore Department Settings
    register_setting('cic_dept_settings_group', 'cic_dept_settings', array(
        'sanitize_callback' => 'cic_sanitize_dept_settings'
    ));

    // 7. Academics Settings
    register_setting('cic_academics_settings_group', 'cic_academics_settings', array(
        'sanitize_callback' => 'cic_sanitize_academics_settings'
    ));

    // 8. Photo Gallery Settings
    register_setting('cic_gallery_settings_group', 'cic_gallery_settings', array(
        'sanitize_callback' => 'cic_sanitize_gallery_settings'
    ));
}
add_action('admin_init', 'cic_register_settings');

/**
 * Sanitization Helpers
 */
function cic_sanitize_header_settings($input) {
    $clean = array();
    $clean['dept_name'] = isset($input['dept_name']) ? sanitize_text_field($input['dept_name']) : '';
    $clean['dept_subtitle'] = isset($input['dept_subtitle']) ? sanitize_text_field($input['dept_subtitle']) : '';
    $clean['logo_url'] = isset($input['logo_url']) ? esc_url_raw($input['logo_url']) : '';
    $clean['logo_frame'] = $clean['logo_url'] ? cic_saved_or_submitted_image_frame($input['logo_frame'] ?? null) : array();
    $clean['dept_logo_url'] = isset($input['dept_logo_url']) ? esc_url_raw($input['dept_logo_url']) : '';
    $clean['dept_logo_frame'] = $clean['dept_logo_url'] ? cic_saved_or_submitted_image_frame($input['dept_logo_frame'] ?? null) : array();
    
    // Multi-tier Hierarchical Nav Headings (Heading -> Subheading -> Sub-subheading)
    $clean['nav_headings'] = array();
    if (!empty($input['nav_headings']) && is_array($input['nav_headings'])) {
        // Enforce maximum 8 navbar headings
        $input_headings = array_slice($input['nav_headings'], 0, 8);
        foreach ($input_headings as $h) {
            $h_title = isset($h['title']) ? sanitize_text_field($h['title']) : '';
            $h_url   = isset($h['url']) ? esc_url_raw($h['url']) : '#';
            if ($h_title === '') {
                continue;
            }

            $subheadings = array();
            if (!empty($h['subheadings']) && is_array($h['subheadings'])) {
                foreach ($h['subheadings'] as $sub) {
                    $sub_title = isset($sub['title']) ? sanitize_text_field($sub['title']) : '';
                    $sub_url   = isset($sub['url']) ? esc_url_raw($sub['url']) : '#';
                    if ($sub_title === '') {
                        continue;
                    }

                    $sub_subheadings = array();
                    if (!empty($sub['sub_subheadings']) && is_array($sub['sub_subheadings'])) {
                        foreach ($sub['sub_subheadings'] as $sub3) {
                            $sub3_title = isset($sub3['title']) ? sanitize_text_field($sub3['title']) : '';
                            $sub3_url   = isset($sub3['url']) ? esc_url_raw($sub3['url']) : '#';
                            if ($sub3_title !== '') {
                                $sub_subheadings[] = array(
                                    'title' => $sub3_title,
                                    'url'   => $sub3_url
                                );
                            }
                        }
                    }

                    $subheadings[] = array(
                        'title'           => $sub_title,
                        'url'             => $sub_url,
                        'sub_subheadings' => $sub_subheadings
                    );
                }
            }

            $clean['nav_headings'][] = array(
                'title'       => $h_title,
                'url'         => $h_url,
                'subheadings' => $subheadings
            );
        }
    }

    return $clean;
}

function cic_sanitize_footer_settings($input) {
    $clean = array();
    $clean['brand_title'] = isset($input['brand_title']) ? sanitize_text_field($input['brand_title']) : '';
    $clean['brand_address'] = isset($input['brand_address']) ? sanitize_textarea_field($input['brand_address']) : '';
    $clean['brand_logo_url'] = isset($input['brand_logo_url']) ? esc_url_raw($input['brand_logo_url']) : '';
    $clean['brand_logo_frame'] = $clean['brand_logo_url'] ? cic_saved_or_submitted_image_frame($input['brand_logo_frame'] ?? null) : array();

    $clean['quick_links'] = array();
    if (!empty($input['quick_links']) && is_array($input['quick_links'])) {
        foreach ($input['quick_links'] as $item) {
            $title = isset($item['title']) ? sanitize_text_field($item['title']) : '';
            $url = isset($item['url']) ? esc_url_raw($item['url']) : '#';
            if ($title !== '') {
                $clean['quick_links'][] = array('title' => $title, 'url' => $url);
            }
        }
    }

    $clean['academics_links'] = array();
    if (!empty($input['academics_links']) && is_array($input['academics_links'])) {
        foreach ($input['academics_links'] as $item) {
            $title = isset($item['title']) ? sanitize_text_field($item['title']) : '';
            $url = isset($item['url']) ? esc_url_raw($item['url']) : '#';
            if ($title !== '') {
                $clean['academics_links'][] = array('title' => $title, 'url' => $url);
            }
        }
    }

    $clean['contact_email'] = isset($input['contact_email']) ? sanitize_email($input['contact_email']) : '';
    $clean['contact_phone'] = isset($input['contact_phone']) ? sanitize_text_field($input['contact_phone']) : '';
    $clean['copyright_text'] = isset($input['copyright_text']) ? wp_kses_post($input['copyright_text']) : '';

    $clean['legal_links'] = array();
    if (!empty($input['legal_links']) && is_array($input['legal_links'])) {
        foreach ($input['legal_links'] as $item) {
            $title = isset($item['title']) ? sanitize_text_field($item['title']) : '';
            $url = isset($item['url']) ? esc_url_raw($item['url']) : '#';
            if ($title !== '') {
                $clean['legal_links'][] = array('title' => $title, 'url' => $url);
            }
        }
    }

    $clean['show_map'] = !empty($input['show_map']) ? 1 : 0;
    $clean['map_title'] = isset($input['map_title']) ? sanitize_text_field($input['map_title']) : 'FIND US';
    $clean['map_location_name'] = isset($input['map_location_name']) ? sanitize_text_field($input['map_location_name']) : 'Takshashila Building, IIT Kharagpur';
    $clean['map_embed_url'] = isset($input['map_embed_url']) ? esc_url_raw($input['map_embed_url']) : '';

    return $clean;
}

function cic_sanitize_hero_settings($input) {
    $clean = array();
    $clean['title'] = isset($input['title']) ? sanitize_text_field($input['title']) : '';
    $clean['headings'] = isset($input['headings']) ? sanitize_textarea_field($input['headings']) : '';
    $clean['subtitle'] = isset($input['subtitle']) ? sanitize_textarea_field($input['subtitle']) : '';

    // Keep historical slides when saving the current hero settings.
    $saved = get_option('cic_hero_settings', array());
    if (isset($saved['slides'])) {
        $clean['slides'] = $saved['slides'];
    }

    $clean['buttons'] = array();
    if (!empty($input['buttons']) && is_array($input['buttons'])) {
        foreach ($input['buttons'] as $btn) {
            $text = isset($btn['text']) ? sanitize_text_field($btn['text']) : '';
            $url = isset($btn['url']) ? esc_url_raw($btn['url']) : '#';
            $style = isset($btn['style']) && in_array($btn['style'], array('primary', 'secondary', 'outline'), true) ? $btn['style'] : 'primary';
            $new_tab = !empty($btn['new_tab']) ? 1 : 0;
            if ($text !== '') {
                $clean['buttons'][] = array('text' => $text, 'url' => $url, 'style' => $style, 'new_tab' => $new_tab);
            }
        }
    }

    return $clean;
}

function cic_sanitize_news_settings($input) {
    $clean = array();
    $clean['ticker_count'] = isset($input['ticker_count']) ? max(1, min(50, absint($input['ticker_count']))) : 10;
    $clean['events_count'] = isset($input['events_count']) ? max(1, min(50, absint($input['events_count']))) : 10;
    $clean['news_count']   = isset($input['news_count']) ? max(1, min(50, absint($input['news_count']))) : 10;
    return $clean;
}

function cic_sanitize_about_head_settings($input) {
    $clean = array();
    $clean['about_title'] = isset($input['about_title']) ? sanitize_text_field($input['about_title']) : '';
    $clean['established_text'] = isset($input['established_text']) ? sanitize_text_field($input['established_text']) : '';
    $clean['about_body'] = isset($input['about_body']) ? wp_kses_post($input['about_body']) : '';
    $clean['visible_lines'] = isset($input['visible_lines']) ? absint($input['visible_lines']) : 0;
    $clean['read_more_text'] = isset($input['read_more_text']) ? sanitize_text_field($input['read_more_text']) : '';
    $clean['read_more_url'] = isset($input['read_more_url']) ? esc_url_raw($input['read_more_url']) : '#';

    $clean['details_table'] = array();
    if (!empty($input['details_table']) && is_array($input['details_table'])) {
        foreach ($input['details_table'] as $row) {
            $label = isset($row['label']) ? sanitize_text_field($row['label']) : '';
            $value = isset($row['value']) ? sanitize_text_field($row['value']) : '';
            if ($label !== '' || $value !== '') {
                $clean['details_table'][] = array('label' => $label, 'value' => $value);
            }
        }
    }

    // Head message
    $clean['head_tagline'] = isset($input['head_tagline']) ? sanitize_text_field($input['head_tagline']) : '';
    $clean['head_title'] = isset($input['head_title']) ? wp_kses_post($input['head_title']) : '';
    $clean['head_message'] = isset($input['head_message']) ? wp_kses_post($input['head_message']) : '';
    $clean['head_visible_lines'] = isset($input['head_visible_lines']) ? max(0, (int) $input['head_visible_lines']) : 0;
    $clean['head_read_more_text'] = isset($input['head_read_more_text']) ? sanitize_text_field($input['head_read_more_text']) : 'Read more';
    $clean['head_name'] = isset($input['head_name']) ? sanitize_text_field($input['head_name']) : '';
    $clean['head_role'] = isset($input['head_role']) ? sanitize_text_field($input['head_role']) : '';
    $clean['head_email'] = isset($input['head_email']) ? sanitize_email($input['head_email']) : '';
    $clean['head_photo_url'] = isset($input['head_photo_url']) ? esc_url_raw($input['head_photo_url']) : '';
    $clean['head_photo_frame'] = $clean['head_photo_url'] ? cic_saved_or_submitted_image_frame($input['head_photo_frame'] ?? null) : array();

    return $clean;
}

function cic_sanitize_dept_settings($input) {
    $clean = array();
    $clean['section_title'] = isset($input['section_title']) ? sanitize_text_field($input['section_title']) : '';
    $clean['section_description'] = isset($input['section_description']) ? sanitize_textarea_field($input['section_description']) : '';
    
    $clean['cards'] = array();
    if (!empty($input['cards']) && is_array($input['cards'])) {
        foreach ($input['cards'] as $card) {
            $title = isset($card['title']) ? sanitize_text_field($card['title']) : '';
            $desc = isset($card['description']) ? sanitize_textarea_field($card['description']) : '';
            $btn_text = isset($card['btn_text']) ? sanitize_text_field($card['btn_text']) : '';
            $btn_url = isset($card['btn_url']) ? esc_url_raw($card['btn_url']) : '#';
            $icon = isset($card['icon_type']) ? sanitize_text_field($card['icon_type']) : 'chip';
            if ($title !== '') {
                $clean['cards'][] = array(
                    'title'       => $title,
                    'description' => $desc,
                    'btn_text'    => $btn_text,
                    'btn_url'     => $btn_url,
                    'icon_type'   => $icon
                );
            }
        }
    }

    $count = count($clean['cards']);
    if ($count < 3 || $count > 5) {
        add_settings_error('cic_dept_settings', 'invalid_count', __('Enter between 3 and 5 department cards. Changes were not saved.', 'cic-theme'));
        return get_option('cic_dept_settings');
    }

    return $clean;
}

function cic_sanitize_academics_settings($input) {
    $clean = array();
    $clean['section_title'] = isset($input['section_title']) ? sanitize_text_field($input['section_title']) : '';
    
    $clean['columns'] = array();
    if (!empty($input['columns']) && is_array($input['columns'])) {
        foreach ($input['columns'] as $col) {
            $col_title = isset($col['col_title']) ? sanitize_text_field($col['col_title']) : '';
            $items = array();
            if (!empty($col['items']) && is_array($col['items'])) {
                foreach ($col['items'] as $item) {
                    $t = isset($item['title']) ? sanitize_text_field($item['title']) : '';
                    $u = isset($item['url']) ? esc_url_raw($item['url']) : '#';
                    if ($t !== '') {
                        $items[] = array('title' => $t, 'url' => $u);
                    }
                }
            }
            if ($col_title !== '' || !empty($items)) {
                $clean['columns'][] = array(
                    'col_title' => $col_title,
                    'items'     => $items
                );
            }
        }
    }

    $count = count($clean['columns']);
    if ($count < 3 || $count > 5) {
        add_settings_error('cic_academics_settings', 'invalid_count', __('Enter between 3 and 5 Academics & Resources groups. Changes were not saved.', 'cic-theme'));
        return get_option('cic_academics_settings');
    }

    return $clean;
}

function cic_sanitize_gallery_settings($input) {
    $clean = array();
    $clean['images'] = array();

    if (!empty($input['images']) && is_array($input['images'])) {
        foreach ($input['images'] as $img) {
            $type = isset($img['type']) && $img['type'] === 'video' ? 'video' : 'image';
            $url = isset($img['image_url']) ? esc_url_raw($img['image_url']) : '';
            $name = isset($img['name']) ? sanitize_text_field($img['name']) : '';
            $description = isset($img['description']) ? sanitize_text_field($img['description']) : '';
            $alt = isset($img['alt']) ? sanitize_text_field($img['alt']) : $name;
            $caption = isset($img['caption']) ? sanitize_text_field($img['caption']) : '';
            if (!empty($url)) {
                $clean['images'][] = array(
                    'image_url' => $url,
                    'type'      => $type,
                    'name'      => $name,
                    'description' => $description,
                    'show_on_landing' => isset($img['show_on_landing']) ? !empty($img['show_on_landing']) : 1,
                    'alt'       => $alt,
                    'caption'   => $caption,
                    'frame' => $type === 'image' ? cic_saved_or_submitted_image_frame($img['frame'] ?? null) : array(),
                );
            }
        }
    }

    $valid_speeds = array('slow', 'normal', 'fast');
    $clean['speed'] = isset($input['speed']) && in_array($input['speed'], $valid_speeds, true) ? $input['speed'] : 'normal';
    $clean['pause_on_hover'] = !empty($input['pause_on_hover']) ? 1 : 0;

    return $clean;
}


// Keep the sidebar in the same order as the settings tabs, including Social Links.
add_action('admin_menu', function () {
    global $submenu;
    $parent = 'cic-landing-hero';
    if (empty($submenu[$parent])) { return; }
    $order = array_flip(array('cic-landing-hero', 'cic-landing-news', 'cic-landing-about-head', 'cic-landing-dept', 'cic-landing-academics', 'cic-social-links', 'cic-landing-gallery'));
    usort($submenu[$parent], function ($a, $b) use ($order) {
        return ($order[$a[2]] ?? 99) <=> ($order[$b[2]] ?? 99);
    });
}, 100);

// Preserve old bookmarks without keeping a combined settings screen.
add_action('admin_init', function () {
    if (isset($_GET['page']) && $_GET['page'] === 'cic-header-footer' && current_user_can('manage_options')) {
        wp_safe_redirect(admin_url('admin.php?page=cic-header'));
        exit;
    }
});

add_action('admin_menu', function () {
    remove_menu_page('themes.php');
}, 100);
