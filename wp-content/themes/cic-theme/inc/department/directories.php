<?php
/** Administrator-maintained public directories. Records do not create login accounts. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_directory_types()
{
    return [
        'cic_alumni' => [
            'label' => 'Alumni',
            'slug' => 'alumni',
            'fields' => [
                'category' => [
                    'Category',
                    'select',
                    [
                        'faculty' => 'Former Faculty',
                        'students' => 'Former Student',
                        'staff' => 'Former Staff',
                    ],
                ],
                'email' => ['Email', 'email'],
                'phone' => ['Contact number (admin only)', 'tel'],
                'start_year' => ['Start year', 'year'],
                'end_year' => ['End year', 'year'],
            ],
        ],
        'cic_staff' => [
            'label' => 'Staff & Administration',
            'slug' => 'staff',
            'fields' => [
                'category' => [
                    'Staff category',
                    'select',
                    [
                        'technical' => 'Technical staff',
                        'administrative' => 'Administrative staff',
                        'other' => 'Other staff',
                    ],
                ],
                'role' => ['Role / designation', 'text'],
                'office' => ['Office / location', 'text'],
                'email' => ['Official email', 'email'],
                'phone' => ['Official phone', 'text'],
            ],
        ],
        'cic_lab' => [
            'label' => 'Laboratories & Facilities',
            'slug' => 'laboratories',
            'fields' => [
                'url' => ['Link to page', 'url'],
            ],
        ],
        'cic_research_area' => [
            'label' => 'Research Areas',
            'slug' => 'research',
            'fields' => [
                'description' => ['Description', 'textarea'],
                'faculty_ids' => ['Associated faculty', 'faculty'],
            ],
        ],
    ];
}

/** Mark parent menus for any linked department page, including custom menu entries. */
function cic_nav_item_is_current($item)
{
    if (!is_singular()) {
        return false;
    }
    $url = $item['url'] ?? '';
    $parts = wp_parse_url($url);
    $current = wp_parse_url(
        is_singular('cic_job') ? home_url('/jobs/') : get_permalink(get_queried_object_id()),
    );
    if (
        $url &&
        $url[0] !== '#' &&
        empty($parts['fragment']) &&
        !empty($parts['path']) &&
        (empty($parts['host']) ||
            ($parts['host'] === ($current['host'] ?? '') &&
                ($parts['port'] ?? null) === ($current['port'] ?? null))) &&
        rtrim($parts['path'], '/') === rtrim($current['path'] ?? '', '/')
    ) {
        return true;
    }
    foreach (['subheadings', 'sub_subheadings'] as $key) {
        foreach ($item[$key] ?? [] as $child) {
            if (cic_nav_item_is_current($child)) {
                return true;
            }
        }
    }
    return false;
}

add_action('init', function () {
    $caps = array_fill_keys(
        [
            'edit_post',
            'edit_posts',
            'edit_others_posts',
            'publish_posts',
            'read_private_posts',
            'delete_post',
            'delete_posts',
            'delete_private_posts',
            'delete_published_posts',
            'delete_others_posts',
            'edit_private_posts',
            'edit_published_posts',
            'create_posts',
        ],
        'manage_options',
    );
    $caps['read_post'] = 'read';
    foreach (cic_directory_types() as $type => $config) {
        $is_lab = $type === 'cic_lab';
        $form_only = in_array(
            $type,
            ['cic_alumni', 'cic_research_area', 'cic_staff', 'cic_lab'],
            true,
        );
        $labels = [
            'name' => $config['label'],
            'singular_name' => $config['label'] . ' record',
            'add_new_item' => 'Add ' . $config['label'] . ' record',
        ];
        if ($is_lab) {
            $labels['singular_name'] = 'Laboratory';
            $labels['add_new_item'] = 'Add Laboratory';
            $labels['edit_item'] = 'Edit Laboratory';
            $labels += [
                'featured_image' => 'Image',
                'set_featured_image' => 'Choose image',
                'remove_featured_image' => 'Remove image',
                'use_featured_image' => 'Use as image',
            ];
        }
        if ($type === 'cic_staff') {
            $labels = [
                'name' => 'Staff',
                'singular_name' => 'Staff Profile',
                'add_new' => 'Add Staff',
                'add_new_item' => 'Add Staff',
                'edit_item' => 'Edit Staff Profile',
            ];
        }
        if (in_array($type, ['cic_alumni', 'cic_staff'], true)) {
            $labels += [
                'featured_image' => 'Photo',
                'set_featured_image' => 'Choose photo',
                'remove_featured_image' => 'Remove photo',
                'use_featured_image' => 'Use as photo',
            ];
        }
        register_post_type($type, [
            'labels' => $labels,
            'public' => $is_lab,
            'show_ui' => true,
            'show_in_rest' => true,
            'publicly_queryable' => $is_lab,
            'rewrite' => $is_lab ? ['slug' => 'laboratories', 'with_front' => false] : false,
            'query_var' => $is_lab,
            'capabilities' => $caps,
            'map_meta_cap' => false,
            'show_in_menu' => $type !== 'cic_staff',
            'supports' => $form_only
                ? (in_array($type, ['cic_alumni', 'cic_staff', 'cic_lab'], true)
                    ? ['title', 'thumbnail']
                    : ['title'])
                : ['title', 'editor', 'thumbnail', 'excerpt', 'revisions'],
            'menu_icon' => $type === 'cic_lab' ? 'dashicons-building' : 'dashicons-groups',
        ]);
    }
});

add_action('add_meta_boxes', function () {
    foreach (cic_directory_types() as $type => $config) {
        add_meta_box(
            'cic_directory_details',
            'Directory details',
            'cic_directory_record_form',
            $type,
        );
    }
});

function cic_directory_record_form($post)
{
    $config = cic_directory_types()[$post->post_type];
    $data = (array) get_post_meta($post->ID, 'cic_directory_record', true);
    wp_nonce_field('cic_directory_record', 'cic_directory_nonce');
    if ($post->post_type === 'cic_lab') {
        $url = cic_laboratory_destination($post);
        if ($url === get_permalink($post)) {
            $url = '';
        }
        $legacy_detail = trim($post->post_content) !== '';
        cic_render_link_record_field(
            'cic_directory_url',
            'cic_directory_record[url]',
            $url,
            !$legacy_detail,
        );
        if ($legacy_detail) {
            echo '<p class="description">Leave the link blank to keep the existing lab overview.</p>';
        }
        return;
    }
    if ($post->post_type === 'cic_research_area' && !array_key_exists('description', $data)) {
        $data['description'] = cic_research_area_legacy_description($post);
    }
    if (
        $post->post_type === 'cic_alumni' &&
        empty($data['start_year']) &&
        empty($data['end_year']) &&
        !empty($data['years'])
    ) {
        if (
            preg_match(
                '/^([1-9][0-9]{3})\s*[-–—]\s*([1-9][0-9]{3})$/uD',
                trim($data['years']),
                $years,
            )
        ) {
            $data['start_year'] = $years[1];
            $data['end_year'] = $years[2];
        } else {
            echo '<p>Previously saved years: ' . esc_html($data['years']) . '</p>';
        }
    }
    foreach ($config['fields'] as $key => $field) {
        $required =
            $key !== 'phone' &&
            in_array($post->post_type, ['cic_alumni', 'cic_research_area', 'cic_staff'], true)
                ? ' required'
                : '';
        $id = 'cic_directory_' . $key;
        $name = 'cic_directory_record[' . $key . ']';
        echo '<p><label for="' .
            esc_attr($id) .
            '"><strong>' .
            esc_html($field[0]) .
            '</strong></label><br>';
        if ($field[1] === 'select') {
            echo '<select id="' .
                esc_attr($id) .
                '" name="' .
                esc_attr($name) .
                '"' .
                $required .
                '>';
            if (in_array($post->post_type, ['cic_alumni', 'cic_staff'], true)) {
                echo '<option value="">Select category</option>';
            }
            $default =
                $post->post_type === 'cic_staff' && $post->post_status !== 'auto-draft'
                    ? 'other'
                    : '';
            foreach ($field[2] as $value => $label) {
                echo '<option value="' .
                    esc_attr($value) .
                    '" ' .
                    selected($data[$key] ?? $default, $value, false) .
                    '>' .
                    esc_html($label) .
                    '</option>';
            }
            echo '</select>';
        } elseif ($field[1] === 'faculty') {
            echo '<select multiple size="6" class="widefat" id="' .
                esc_attr($id) .
                '" name="' .
                esc_attr($name) .
                '[]"' .
                $required .
                '>';
            foreach (get_users(['role' => 'faculty', 'orderby' => 'display_name']) as $faculty) {
                echo '<option value="' .
                    esc_attr($faculty->ID) .
                    '" ' .
                    selected(
                        in_array(
                            $faculty->ID,
                            array_map('intval', (array) ($data[$key] ?? [])),
                            true,
                        ),
                        true,
                        false,
                    ) .
                    '>' .
                    esc_html($faculty->display_name) .
                    '</option>';
            }
            echo '</select><span class="description">Hold Ctrl or Command to select multiple faculty.</span>';
        } elseif ($field[1] === 'textarea') {
            echo '<textarea rows="4" class="widefat" id="' .
                esc_attr($id) .
                '" name="' .
                esc_attr($name) .
                '"' .
                $required .
                '>' .
                esc_textarea($data[$key] ?? '') .
                '</textarea>';
        } elseif ($field[1] === 'year') {
            echo '<input id="' .
                esc_attr($id) .
                '" type="number" min="1000" max="9999" name="' .
                esc_attr($name) .
                '" value="' .
                esc_attr($data[$key] ?? '') .
                '"' .
                $required .
                '>';
        } else {
            echo '<input class="widefat" id="' .
                esc_attr($id) .
                '" type="' .
                esc_attr($field[1]) .
                '" name="' .
                esc_attr($name) .
                '" value="' .
                esc_attr($data[$key] ?? '') .
                '"' .
                $required .
                '>';
        }
        echo '</p>';
    }
}

function cic_directory_is_form_save($id)
{
    return $id &&
        current_user_can('manage_options') &&
        current_user_can('edit_post', $id) &&
        !wp_is_post_revision($id) &&
        !(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) &&
        is_string($_POST['cic_directory_nonce'] ?? null) &&
        wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['cic_directory_nonce'])),
            'cic_directory_record',
        );
}

function cic_directory_form_values($type)
{
    $types = cic_directory_types();
    $input =
        isset($_POST['cic_directory_record']) && is_array($_POST['cic_directory_record'])
            ? wp_unslash($_POST['cic_directory_record'])
            : [];
    $clean = [];
    foreach ($types[$type]['fields'] as $key => $field) {
        $value = $input[$key] ?? '';
        if ($field[1] === 'faculty') {
            $clean[$key] = array_values(
                array_filter(array_unique(array_map('absint', (array) $value)), function (
                    $user_id,
                ) {
                    $user = get_userdata($user_id);
                    return $user && in_array('faculty', (array) $user->roles, true);
                }),
            );
        } else {
            $value = is_string($value) ? $value : '';
            if ($field[1] === 'select') {
                $clean[$key] = isset($field[2][$value]) ? $value : '';
            } elseif ($field[1] === 'url') {
                $clean[$key] = cic_link_record_url($value);
            } elseif ($field[1] === 'email') {
                $clean[$key] = sanitize_email($value);
            } elseif ($field[1] === 'year') {
                $clean[$key] = preg_match('/^[1-9][0-9]{3}$/D', $value) ? $value : '';
            } elseif ($field[1] === 'textarea') {
                $clean[$key] = sanitize_textarea_field($value);
            } else {
                $clean[$key] = sanitize_text_field($value);
            }
        }
    }
    return $clean;
}

add_filter(
    'wp_insert_post_data',
    function ($data, $postarr) {
        $type = $data['post_type'];
        $id = (int) ($postarr['ID'] ?? 0);
        if (!isset(cic_directory_types()[$type]) || !cic_directory_is_form_save($id)) {
            return $data;
        }

        $fields = cic_directory_form_values($type);
        $title = sanitize_text_field(wp_unslash($data['post_title']));
        if ($type === 'cic_alumni') {
            if (
                $title === '' ||
                !$fields['category'] ||
                !is_email($fields['email']) ||
                !$fields['start_year'] ||
                !$fields['end_year'] ||
                $fields['start_year'] > $fields['end_year']
            ) {
                wp_die(
                    'Enter a name, category, valid email, and start and end years in order.',
                    'Alumni details required',
                    ['back_link' => true],
                );
            }
        } elseif ($type === 'cic_lab') {
            $legacy = get_post($id);
            $image_id = cic_submitted_post_image($id);
            if ($image_id === null) {
                $image_id =
                    isset($_POST['_thumbnail_id']) && is_scalar($_POST['_thumbnail_id'])
                        ? max(0, (int) $_POST['_thumbnail_id'])
                        : get_post_thumbnail_id($id);
            }
            $submitted_url = $_POST['cic_directory_record']['url'] ?? '';
            if (
                !$title ||
                ((!$fields['url'] || !wp_attachment_is_image($image_id)) &&
                    trim($legacy->post_content) === '') ||
                ($submitted_url !== '' && !$fields['url'])
            ) {
                wp_die(
                    'Enter a heading, choose an image and enter a valid HTTP or HTTPS page link.',
                    'Laboratory details required',
                    ['response' => 422, 'back_link' => true],
                );
            }
        } elseif ($type === 'cic_staff') {
            if (
                $title === '' ||
                !$fields['category'] ||
                $fields['role'] === '' ||
                $fields['office'] === '' ||
                !is_email($fields['email'])
            ) {
                wp_die(
                    'Enter the full name, staff category, designation, office location and a valid official email.',
                    'Staff details required',
                    ['response' => 422, 'back_link' => true],
                );
            }
        } elseif ($title === '' || $fields['description'] === '' || !$fields['faculty_ids']) {
            wp_die(
                'Enter the research area name and description, and select at least one faculty member.',
                'Research area details required',
                ['back_link' => true],
            );
        }
        return $data;
    },
    10,
    2,
);

add_action(
    'save_post',
    function ($id, $post) {
        $type = $post->post_type;
        if (!isset(cic_directory_types()[$type]) || !cic_directory_is_form_save($id)) {
            return;
        }

        $saved = (array) get_post_meta($id, 'cic_directory_record', true);
        $fields = cic_directory_form_values($type);
        if (
            $type === 'cic_research_area' &&
            !array_key_exists('description', $saved) &&
            $fields['description'] === cic_research_area_legacy_description($post)
        ) {
            unset($fields['description']);
        }
        if ($type === 'cic_lab') {
            $page = absint(get_post_meta($id, '_cic_laboratory_page', true));
            if ($page && $fields['url'] === get_permalink($page)) {
                $fields['url'] = '';
            }
        }
        update_post_meta($id, 'cic_directory_record', wp_slash(array_replace($saved, $fields)));
        if ($type === 'cic_alumni') {
            update_post_meta($id, '_cic_alumni_manually_saved', 1);
        }
    },
    10,
    2,
);

add_filter(
    'enter_title_here',
    function ($placeholder, $post) {
        if (in_array($post->post_type, ['cic_alumni', 'cic_staff'], true)) {
            return 'Full name';
        }
        if ($post->post_type === 'cic_research_area') {
            return 'Research area name';
        }
        return $placeholder;
    },
    10,
    2,
);

function cic_research_area_legacy_description($post)
{
    return sanitize_textarea_field(wp_strip_all_tags(excerpt_remove_blocks($post->post_content)));
}

function cic_alumni_directory_records()
{
    $posts = get_posts([
        'post_type' => 'cic_alumni',
        'post_status' => 'publish',
        'numberposts' => -1,
        'has_password' => false,
        'meta_query' => [
            'relation' => 'OR',
            ['key' => '_cic_institute_sync_missing', 'compare' => 'NOT EXISTS'],
            ['key' => '_cic_alumni_manually_saved', 'value' => 1],
        ],
    ]);
    $records = [];
    foreach ($posts as $post) {
        $details = (array) get_post_meta($post->ID, 'cic_directory_record', true);
        if (($details['category'] ?? '') === 'students') {
            continue;
        }
        $photo_id = get_post_thumbnail_id($post);
        $records[] = [
            'name' => $post->post_title,
            'post_id' => $post->ID,
            'data' => $details,
            'photo_id' => $photo_id,
            'photo_frame' => cic_person_photo_frame($post->ID, $photo_id),
            'content' => $post->post_content,
        ];
    }
    foreach (cic_student_directory_records() as $student) {
        if ($student['status'] !== 'Former Student') {
            continue;
        }
        $records[] = [
            'name' => $student['name'],
            'post_id' => $student['post_id'] ?? 0,
            'faculty_id' => $student['faculty_id'] ?? 0,
            'data' => [
                'category' => 'students',
                'years' => $student['years'],
                'programme_role' => $student['degree'],
                'email' => $student['email'],
                'research' => $student['research'],
                'affiliation' => $student['affiliation'] ?? '',
            ],
            'photo_id' => $student['photo_id'],
            'photo_frame' => $student['photo_frame'],
            'content' => $student['alumni_content'] ?? '',
        ];
    }
    return $records;
}

function cic_alumni_years($data)
{
    $start = $data['start_year'] ?? '';
    $end = $data['end_year'] ?? '';
    return $start && $end ? $start . '–' . $end : ($start ?: ($end ?: $data['years'] ?? ''));
}

function cic_research_area_faculty($area, $faculty)
{
    $data = (array) get_post_meta($area->ID, 'cic_directory_record', true);
    $ids = array_map('intval', (array) ($data['faculty_ids'] ?? []));
    $normalize = function ($value) {
        return strtolower(trim(preg_replace('/\s+/', ' ', $value)));
    };
    return array_values(
        array_filter($faculty, function ($member) use ($ids, $area, $normalize) {
            if (is_array($member['research_area_ids'] ?? null)) {
                return in_array((int) $area->ID, $member['research_area_ids'], true) ||
                    in_array((int) $member['id'], $ids, true);
            }
            if ($ids) {
                return in_array((int) $member['id'], $ids, true);
            }
            foreach ($member['research_areas'] as $name) {
                if ($normalize($name) === $normalize($area->post_title)) {
                    return true;
                }
            }
            return false;
        }),
    );
}

add_action('wp_loaded', function () {
    if (get_option('cic_laboratory_routes_v1')) {
        return;
    }
    flush_rewrite_rules(false);
    update_option('cic_laboratory_routes_v1', 1);
});

function cic_laboratory_destination($post)
{
    $post = get_post($post);
    $data = (array) get_post_meta($post->ID, 'cic_directory_record', true);
    $page = absint(get_post_meta($post->ID, '_cic_laboratory_page', true));
    return cic_link_record_url($data['url'] ?? '') ?:
        ($page && get_post_status($page) === 'publish'
            ? get_permalink($page)
            : get_permalink($post));
}

add_action('template_redirect', function () {
    if (!is_singular('cic_lab') || is_preview() || post_password_required()) {
        return;
    }
    $post = get_queried_object();
    $destination = cic_laboratory_destination($post);
    if (
        $destination &&
        untrailingslashit($destination) !== untrailingslashit(get_permalink($post))
    ) {
        wp_redirect($destination, 302);
        exit();
    }
});

function cic_laboratory_icon($slug)
{
    $icons = [
        'hardware-laboratory' => 'fa-microchip',
        'mspc-lab' => 'fa-wave-square',
        'network-lab' => 'fa-network-wired',
        'project-lab' => 'fa-diagram-project',
    ];
    return $icons[$slug] ?? 'fa-flask';
}

function cic_laboratories_section_url()
{
    return home_url('/research/#laboratories');
}

/** Resolve saved menu and card URLs that still point to the former lab directory. */
function cic_resolve_laboratories_link($url)
{
    $target = wp_parse_url($url);
    $old = wp_parse_url(home_url('/laboratories/'));
    $section = wp_parse_url(cic_laboratories_section_url());
    if (
        !empty($target['host']) &&
        (strcasecmp($target['host'], $old['host']) !== 0 ||
            ($target['port'] ?? null) !== ($old['port'] ?? null))
    ) {
        return $url;
    }
    $path = rtrim($target['path'] ?? '', '/');
    $is_old = $path === rtrim($old['path'], '/');
    $is_section =
        $path === rtrim($section['path'], '/') && ($target['fragment'] ?? '') === 'laboratories';
    if ((!$is_old && !$is_section) || !empty($target['query'])) {
        return $url;
    }

    return is_page('research') ? '#laboratories' : cic_laboratories_section_url();
}

add_action('template_redirect', function () {
    if (!is_page() || is_preview()) {
        return;
    }
    if (
        !is_page('laboratories') &&
        get_post_meta(get_queried_object_id(), 'cic_directory_type', true) !== 'cic_lab'
    ) {
        return;
    }
    wp_safe_redirect(cic_laboratories_section_url(), 302);
    exit();
});

add_action('wp_enqueue_scripts', function () {
    if (
        !is_singular('cic_lab') &&
        !(is_page() && get_post_meta(get_queried_object_id(), '_cic_laboratory_source', true))
    ) {
        return;
    }
    $asset = '/assets/department/laboratories.css';
    cic_enqueue_style('cic-laboratories', $asset, ['cic-main-style']);
});

add_action('wp_enqueue_scripts', function () {
    if (
        is_page(['alumni', 'staff', 'laboratories', 'research', 'academics']) ||
        is_page_template([
            'page-department-directory.php',
            'page-programme.php',
            'page-academic-resource.php',
            'page-students.php',
        ])
    ) {
        cic_enqueue_style('cic-department-content', '/assets/department/department-content.css', [
            'cic-main-style',
        ]);
    }
    if (
        is_page(['staff', 'alumni']) ||
        (is_page_template('page-department-directory.php') &&
            in_array(
                get_post_meta(get_queried_object_id(), 'cic_directory_type', true),
                ['cic_staff', 'cic_alumni'],
                true,
            ))
    ) {
        cic_enqueue_script('cic-directory-search', '/assets/people/directory-search.js');
    }
    if (
        is_page('research') ||
        (is_page_template('page-department-directory.php') &&
            get_post_meta(get_queried_object_id(), 'cic_directory_type', true) ===
                'cic_research_area')
    ) {
        cic_enqueue_script('cic-research-globe', '/assets/research/research-globe.js');
        cic_enqueue_style('cic-research', '/assets/research/research.css', [
            'cic-department-content',
        ]);
        cic_enqueue_script('cic-research', '/assets/research/research.js');
    }
    if (is_page_template('page-academic-resource.php')) {
        cic_enqueue_script('cic-academic-resource', '/assets/academics/academic-resource.js');
    }
});

add_filter('template_include', function ($template) {
    if (is_page() && get_post_meta(get_queried_object_id(), '_cic_laboratory_source', true)) {
        return get_theme_file_path('templates/laboratories/overview.php');
    }
    return $template;
});
