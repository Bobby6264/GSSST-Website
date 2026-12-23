<?php
/** Faculty-owned projects, academic records and the department project overview. */
if (!defined('ABSPATH')) {
    exit();
}

add_action('init', function () {
    foreach (
        [
            'cic_project' => ['Projects', 'Project'],
            'cic_course' => ['Courses', 'Course'],
            'cic_publication' => ['Publications', 'Publication'],
        ]
        as $type => $labels
    ) {
        register_post_type($type, [
            'labels' => [
                'name' => $labels[0],
                'singular_name' => $labels[1],
                'add_new_item' => 'Add ' . $labels[1],
            ],
            'public' => true,
            'show_in_rest' => true,
            'capability_type' => [$type, $type . 's'],
            'map_meta_cap' => true,
            'show_in_menu' => in_array($type, ['cic_project', 'cic_publication'], true)
                ? false
                : true,
            'rewrite' => [
                'slug' =>
                    $type === 'cic_project'
                        ? 'projects'
                        : ($type === 'cic_publication'
                            ? 'publications'
                            : 'courses'),
            ],
            'supports' =>
                $type === 'cic_course'
                    ? ['title']
                    : array_merge(
                        ['title', 'editor', 'excerpt', 'author', 'revisions'],
                        $type === 'cic_project' ? ['thumbnail'] : [],
                    ),
            'menu_icon' =>
                $type === 'cic_publication'
                    ? 'dashicons-media-text'
                    : 'dashicons-welcome-learn-more',
        ]);
    }
});
add_action('add_meta_boxes', function () {
    foreach (['cic_project', 'cic_publication'] as $type) {
        add_meta_box('cic_academic_record', 'Record details', 'cic_academic_record_form', $type);
    }
});
function cic_academic_record_form($post)
{
    wp_nonce_field('cic_academic_record', 'cic_academic_nonce');
    $data = (array) get_post_meta($post->ID, 'cic_record', true);
    $statuses =
        $post->post_type === 'cic_project'
            ? ['current' => 'Ongoing', 'completed' => 'Completed']
            : ['current' => 'Current', 'archived' => 'Archived'];
    if ($post->post_type === 'cic_project') {
        echo '<p><label>Status <select name="cic_record[status]">';
        foreach ($statuses as $value => $label) {
            echo '<option value="' .
                esc_attr($value) .
                '" ' .
                selected($data['status'] ?? 'current', $value, false) .
                '>' .
                esc_html($label) .
                '</option>';
        }
        echo '</select></label></p>';
    }
    if ($post->post_type === 'cic_project') {
        echo '<p>Use the editor for the full project description, the excerpt for a short summary, and Featured image for an optional project image. Faculty can manage their own projects; administrators can assign ownership.</p>';
    }
    if (
        in_array($post->post_type, ['cic_project', 'cic_publication'], true) &&
        (current_user_can(
            'edit_cic_' . ($post->post_type === 'cic_project' ? 'projects' : 'publications'),
        ) ||
            current_user_can('manage_options') ||
            ($post->ID && current_user_can('edit_post', $post->ID)))
    ) {
        $prefix = $post->post_type;
        $visibility = get_post_meta($post->ID, $prefix . '_visibility', true) ?: 'public';
        $contributors = array_map(
            'absint',
            (array) get_post_meta($post->ID, $prefix . '_contributors', true),
        );
        $viewers = array_map(
            'absint',
            (array) get_post_meta($post->ID, $prefix . '_viewers', true),
        );
        $administrator_ids = array_map(
            'absint',
            get_users(['role' => 'administrator', 'fields' => 'ID']),
        );
        $contributors = array_values(array_unique(array_merge($contributors, $administrator_ids)));
        $viewers = array_values(
            array_unique(array_merge($viewers, $contributors, $administrator_ids)),
        );
        $people = get_users([
            'orderby' => 'display_name',
            'order' => 'ASC',
            'number' => -1,
            'fields' => ['ID', 'display_name'],
        ]);
        echo '<hr><h3>' .
            esc_html($post->post_type === 'cic_project' ? 'Project' : 'Publication') .
            ' visibility and access</h3><p><label for="' .
            esc_attr($prefix) .
            '_visibility"><strong>Visibility</strong></label><br><select id="' .
            esc_attr($prefix) .
            '_visibility" name="' .
            esc_attr($prefix) .
            '_visibility"><option value="public" ' .
            selected($visibility, 'public', false) .
            '>Public — anyone can view</option><option value="users" ' .
            selected($visibility, 'users', false) .
            '>All signed-in users</option><option value="private" ' .
            selected($visibility, 'private', false) .
            '>Private — selected team only</option></select></p>';
        echo '<p>Administrators automatically have contributor and viewer access. Contributors automatically have viewer access. Private records are hidden from everyone outside the selected team.</p>';
        if (current_user_can('manage_options')) {
            $requested_owner = isset($_GET['cic_faculty_owner'])
                ? absint(wp_unslash($_GET['cic_faculty_owner']))
                : 0;
            $selected_owner = $requested_owner ?: (int) $post->post_author;
            $faculty_users = get_users([
                'role' => 'faculty',
                'orderby' => 'display_name',
                'order' => 'ASC',
                'number' => -1,
            ]);
            echo '<p><label for="cic_record_faculty_owner"><strong>Faculty owner</strong></label><br><select class="widefat" id="cic_record_faculty_owner" name="cic_record_faculty_owner"><option value="0">Select faculty</option>';
            foreach ($faculty_users as $faculty_user) {
                echo '<option value="' .
                    (int) $faculty_user->ID .
                    '" ' .
                    selected($selected_owner, (int) $faculty_user->ID, false) .
                    '>' .
                    esc_html($faculty_user->display_name) .
                    '</option>';
            }
            echo '</select><span class="description">The record appears on this faculty member’s profile. Add other faculty as contributors below.</span></p>';
        }
        foreach (
            ['contributors' => ['Contributors', $contributors], 'viewers' => ['Viewers', $viewers]]
            as $field => $details
        ) {
            echo '<p><label for="' .
                esc_attr($prefix . '_' . $field) .
                '"><strong>' .
                esc_html($details[0]) .
                '</strong></label><br><select class="widefat" multiple size="6" id="' .
                esc_attr($prefix . '_' . $field) .
                '" name="' .
                esc_attr($prefix . '_' . $field) .
                '[]">';
            foreach ($people as $person) {
                echo '<option value="' .
                    (int) $person->ID .
                    '" ' .
                    selected(in_array((int) $person->ID, $details[1], true), true, false) .
                    '>' .
                    esc_html($person->display_name) .
                    '</option>';
            }
            echo '</select><span class="description">Hold Ctrl (Windows/Linux) or Command (Mac) to select multiple people.</span></p>';
        }
    }
    $record_fields = cic_academic_record_fields($post->post_type);
    foreach ($record_fields as $key => $label) {
        if (
            $post->post_type === 'cic_project' &&
            $key === 'lead' &&
            !current_user_can('manage_options')
        ) {
            echo '<p>Project lead: ' .
                esc_html(
                    get_the_author_meta(
                        'display_name',
                        $post->post_author ?: get_current_user_id(),
                    ),
                ) .
                '</p>';
            continue;
        }
        echo '<p><label>' .
            esc_html($label) .
            '<br><input class="widefat" type="' .
            ($key === 'url' ? 'url' : 'text') .
            '" name="cic_record[' .
            esc_attr($key) .
            ']" required value="' .
            esc_attr($data[$key] ?? '') .
            '"></label></p>';
    }
}
function cic_academic_record_fields($type)
{
    return $type === 'cic_publication'
        ? [
            'year' => 'Publication year',
            'venue' => 'Journal / conference',
            'doi' => 'DOI',
            'url' => 'Publication URL',
        ]
        : [
            'code' => 'Project code',
            'lead' => 'Faculty / investigator',
            'sponsor' => 'Sponsor or programme',
            'url' => 'Related webpage URL',
        ];
}

function cic_academic_record_is_form_save($id)
{
    return $id &&
        current_user_can('edit_post', $id) &&
        !wp_is_post_revision($id) &&
        !(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) &&
        is_string($_POST['cic_academic_nonce'] ?? null) &&
        wp_verify_nonce(wp_unslash($_POST['cic_academic_nonce']), 'cic_academic_record');
}

function cic_academic_record_form_data($type, $id)
{
    $input = is_array($_POST['cic_record'] ?? null) ? wp_unslash($_POST['cic_record']) : [];
    $clean = [];
    foreach (array_keys(cic_academic_record_fields($type)) as $key) {
        $value = is_string($input[$key] ?? null) ? $input[$key] : '';
        $clean[$key] =
            $key === 'url' ? esc_url_raw($value, ['http', 'https']) : sanitize_text_field($value);
    }
    if ($type === 'cic_project') {
        if (!current_user_can('manage_options')) {
            $clean['lead'] = get_the_author_meta(
                'display_name',
                get_post_field('post_author', $id),
            );
        }
        $clean['status'] = in_array($input['status'] ?? '', ['current', 'completed'], true)
            ? $input['status']
            : '';
    }
    return $clean;
}

add_filter(
    'wp_insert_post_data',
    function ($data, $postarr) {
        $type = $data['post_type'];
        $id = absint($postarr['ID'] ?? 0);
        if (
            !in_array($type, ['cic_project', 'cic_publication'], true) ||
            !cic_academic_record_is_form_save($id)
        ) {
            return $data;
        }

        $clean = cic_academic_record_form_data($type, $id);
        $missing = [];
        foreach (
            ['post_title' => 'Title', 'post_content' => 'Description', 'post_excerpt' => 'Excerpt']
            as $key => $label
        ) {
            if (trim(wp_strip_all_tags(wp_unslash($data[$key]))) === '') {
                $missing[] = $label;
            }
        }
        $labels = cic_academic_record_fields($type) + ['status' => 'Status'];
        foreach ($clean as $key => $value) {
            if (
                $value === '' ||
                ($key === 'url' && !wp_parse_url($value, PHP_URL_HOST)) ||
                ($key === 'year' && !preg_match('/^[1-9][0-9]{3}$/D', $value))
            ) {
                $missing[] = $labels[$key];
            }
        }
        if ($missing) {
            wp_die(
                esc_html('Complete these fields before saving: ' . implode(', ', $missing) . '.'),
                'Academic record details required',
                ['response' => 422, 'back_link' => true],
            );
        }
        return $data;
    },
    10,
    2,
);

add_action('save_post', function ($id) {
    $type = get_post_type($id);
    if (
        !in_array($type, ['cic_project', 'cic_publication'], true) ||
        !cic_academic_record_is_form_save($id)
    ) {
        return;
    }
    $clean = cic_academic_record_form_data($type, $id);
    update_post_meta($id, 'cic_record', $clean);
    if (in_array(get_post_type($id), ['cic_project', 'cic_publication'], true)) {
        $prefix = get_post_type($id);
        if (current_user_can('manage_options') && isset($_POST['cic_record_faculty_owner'])) {
            $owner_id = absint(wp_unslash($_POST['cic_record_faculty_owner']));
            $owner = $owner_id ? get_userdata($owner_id) : false;
            if (
                $owner &&
                in_array('faculty', (array) $owner->roles, true) &&
                (int) get_post_field('post_author', $id) !== $owner_id
            ) {
                static $updating_faculty_owner = false;
                if (!$updating_faculty_owner) {
                    $updating_faculty_owner = true;
                    wp_update_post(['ID' => $id, 'post_author' => $owner_id]);
                    $updating_faculty_owner = false;
                }
            }
        }
        $visibility =
            isset($_POST[$prefix . '_visibility']) && is_string($_POST[$prefix . '_visibility'])
                ? sanitize_key(wp_unslash($_POST[$prefix . '_visibility']))
                : (get_post_meta($id, $prefix . '_visibility', true) ?:
                'public');
        update_post_meta(
            $id,
            $prefix . '_visibility',
            in_array($visibility, ['public', 'users', 'private'], true) ? $visibility : 'public',
        );
        $selected_contributors =
            isset($_POST[$prefix . '_contributors']) && is_array($_POST[$prefix . '_contributors'])
                ? array_map('absint', wp_unslash($_POST[$prefix . '_contributors']))
                : [];
        $selected_contributors = array_values(
            array_unique(
                array_filter(
                    array_merge(
                        $selected_contributors,
                        array_map(
                            'absint',
                            get_users(['role' => 'administrator', 'fields' => 'ID']),
                        ),
                    ),
                    static function ($user_id) {
                        return $user_id > 0 && get_userdata($user_id);
                    },
                ),
            ),
        );
        foreach (['contributors', 'viewers'] as $field) {
            $raw_ids =
                isset($_POST[$prefix . '_' . $field]) && is_array($_POST[$prefix . '_' . $field])
                    ? wp_unslash($_POST[$prefix . '_' . $field])
                    : [];
            $ids = array_values(
                array_unique(
                    array_filter(array_map('absint', $raw_ids), static function ($user_id) {
                        return $user_id > 0 && get_userdata($user_id);
                    }),
                ),
            );
            if ($field === 'viewers') {
                $ids = array_values(
                    array_unique(array_merge($ids, array_filter($selected_contributors))),
                );
            }
            update_post_meta($id, $prefix . '_' . $field, $ids);
        }
    }
});
function cic_project_title($title)
{
    return trim(
        preg_replace('/^(?:\s*\[demo(?: only)?\]\s*|\s*demo only\s*[:–—-]\s*)+/iu', '', $title),
    );
}

function cic_project_is_demo($data)
{
    return ($data['code'] ?? '') === 'DEMO-VISIBILITY';
}

function cic_project_summary($post)
{
    if (!empty($post->post_password)) {
        return '';
    }
    return trim(wp_strip_all_tags($post->post_excerpt));
}

/** Link a project lead to a matching public faculty profile. */
function cic_project_lead_profile_url($lead, $author_id)
{
    $normalize = static function ($name) {
        $name = preg_replace('/^(?:(?:prof(?:essor)?|dr)\.?\s+)+/iu', '', trim($name));
        return mb_strtolower(preg_replace('/\s+/u', ' ', $name));
    };
    $author = get_userdata($author_id);
    $lead_name = $normalize($lead);
    if ($lead_name === '') {
        return '';
    }
    if (cic_user_is_faculty_or_head($author) && $lead_name === $normalize($author->display_name)) {
        return add_query_arg('member', $author->ID, home_url('/faculty/'));
    }
    $matches = [];
    foreach (cic_get_faculty_members() as $faculty) {
        if ($lead_name === $normalize($faculty['name'])) {
            $matches[] = $faculty['profile_url'];
        }
    }
    return count($matches) === 1 ? $matches[0] : '';
}

function cic_project_title_key($title)
{
    return strtolower(preg_replace('/\s+/', ' ', trim($title)));
}

function cic_imported_projects($faculty)
{
    $projects = [];
    foreach (
        ['current_projects' => 'current', 'completed_projects' => 'completed']
        as $field => $status
    ) {
        foreach ((array) ($faculty[$field] ?? []) as $title) {
            $key = cic_project_title_key($title);
            if ($key === '' || isset($projects[$key])) {
                continue;
            }
            $projects[$key] = [
                'title' => cic_project_title($title),
                'status' => $status,
                'lead' => $faculty['name'],
                'faculty_url' => $faculty['profile_url'],
                'summary' => '',
            ];
        }
    }
    return $projects;
}

function cic_academic_projects(array $faculty_members, $viewer_id = null)
{
    $projects = [];
    $faculty_names = array_column($faculty_members, 'name', 'id');
    $posts = get_posts(['post_type' => 'cic_project', 'numberposts' => -1]);
    if ($posts) {
        cache_users(array_unique(wp_list_pluck($posts, 'post_author')));
    }
    foreach ($posts as $post) {
        $data = (array) get_post_meta($post->ID, 'cic_record', true);
        if (($viewer_id === 0 && $post->post_password !== "") || !cic_user_can_access_project($post->ID, $viewer_id)) {
            continue;
        }
        $key = cic_project_title_key($post->post_title);
        $faculty_ids = array_map(
            'absint',
            (array) get_post_meta($post->ID, 'cic_project_contributors', true),
        );
        $faculty_ids[] = (int) $post->post_author;
        $projects[$key] = array_merge($data, [
            'title' => cic_project_title($post->post_title),
            'status' => $data['status'] ?? 'current',
            'lead' =>
                $data['lead'] ?? '' ?: get_the_author_meta('display_name', $post->post_author),
            'url' => get_permalink($post),
            'summary' => cic_project_summary($post),
            'faculty_names' => array_values(
                array_intersect_key($faculty_names, array_flip($faculty_ids)),
            ),
        ]);
    }
    $erp_projects = [];
    $erp_faculty_names = [];
    foreach ($faculty_members as $faculty) {
        foreach (cic_imported_projects($faculty) as $key => $project) {
            $erp_faculty_names[$key][] = $faculty['name'];
            if (
                !isset($erp_projects[$key]) ||
                ($erp_projects[$key]['status'] === 'completed' && $project['status'] === 'current')
            ) {
                $erp_projects[$key] = $project;
            }
        }
    }
    $projects += $erp_projects;
    foreach ($projects as $key => &$project) {
        $project['faculty_names'] = array_unique(
            array_merge($project['faculty_names'] ?? [], $erp_faculty_names[$key] ?? []),
        );
    }
    unset($project);
    return array_values($projects);
}
/** Resolve placeholders to their own pages, preserving administrator destinations. */
function cic_academic_link($title, $url = '')
{
    if (trim((string) $url) !== '' && trim((string) $url) !== '#') {
        return $url;
    }
    $base = home_url('/academics/');
    if (preg_match('/curriculum/i', $title)) {
        return home_url('/curriculum/');
    }
    if (preg_match('/time.?table|schedule/i', $title)) {
        return home_url('/timetable/');
    }
    if (preg_match('/calendar/i', $title)) {
        return home_url('/academic-calendar/');
    }
    if (preg_match('/project/i', $title)) {
        return home_url('/research/#projects');
    }
    if (preg_match('/research highlight/i', $title)) {
        return home_url('/research/');
    }
    if (preg_match('/job|vacanc/i', $title)) {
        return home_url('/jobs/');
    }
    if (preg_match('/joint.*m\.?tech/i', $title)) {
        return home_url('/academics/#joint-mtech-phd');
    }
    if (preg_match('/m\.?tech/i', $title)) {
        return home_url('/academics/#mtech');
    }
    if (preg_match('/ph\.?d/i', $title)) {
        return home_url('/academics/#phd');
    }
    if (preg_match('/m\.?s\..*research/i', $title)) {
        return home_url('/academics/#ms-research');
    }
    if (preg_match('/course/i', $title)) {
        return home_url('/curriculum/');
    }
    return $base;
}

/** Connect existing placeholder links without changing administrator destinations. */
function cic_connect_academic_links()
{
    $settings = cic_get_header_settings();
    $connect = function (&$items) use (&$connect) {
        foreach ($items as &$item) {
            $is_group = !empty($item['subheadings']) || !empty($item['sub_subheadings']);
            if (!$is_group || !in_array($item['url'] ?? '', ['', '#'], true)) {
                $item['url'] = cic_academic_link($item['title'] ?? '', $item['url'] ?? '');
            }
            if (!empty($item['subheadings'])) {
                $connect($item['subheadings']);
            }
            if (!empty($item['sub_subheadings'])) {
                $connect($item['sub_subheadings']);
            }
        }
        unset($item);
    };
    foreach ($settings['nav_headings'] as &$heading) {
        if (stripos($heading['title'], 'academic') !== false) {
            $items = [$heading];
            $connect($items);
            $heading = $items[0];
        } elseif (
            stripos($heading['title'], 'research') !== false &&
            !empty($heading['subheadings'])
        ) {
            foreach ($heading['subheadings'] as &$sub) {
                if (stripos($sub['title'], 'project') !== false) {
                    $sub['url'] = cic_academic_link($sub['title'], $sub['url'] ?? '');
                }
            }
            unset($sub);
        }
    }
    unset($heading);
    update_option('cic_header_settings', $settings);
    $hero = cic_get_hero_settings();
    foreach ($hero['buttons'] as &$button) {
        if (preg_match('/programme|program|course|research highlight|project/i', $button['text'])) {
            $button['url'] = cic_academic_link($button['text'], $button['url'] ?? '');
        }
    }
    unset($button);
    update_option('cic_hero_settings', $hero);
    $footer = cic_get_footer_settings();
    foreach ($footer['academics_links'] as &$link) {
        $link['url'] = cic_academic_link($link['title'], $link['url'] ?? '');
    }
    unset($link);
    update_option('cic_footer_settings', $footer);
}

function cic_ensure_academics_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }
    if (!get_option('cic_academic_routes_v3')) {
        flush_rewrite_rules(false);
        update_option('cic_academic_routes_v3', 1);
    }
    if (!get_option('cic_academic_links_v1')) {
        cic_connect_academic_links();
        update_option('cic_academic_links_v1', 1);
    }
}
add_action('admin_init', 'cic_ensure_academics_page');

/** Keep previously shared programme URLs useful after consolidation. */
add_action('template_redirect', function () {
    if (!is_page() || is_preview()) {
        return;
    }
    $anchor = get_post_meta(get_queried_object_id(), 'cic_academics_hub_anchor', true);
    $hub = get_page_by_path('academics');
    if ($anchor && $hub && $hub->post_status === 'publish') {
        wp_safe_redirect(get_permalink($hub) . '#' . sanitize_title($anchor), 302);
        exit();
    }
});

/** Explain the overview/card editing split in the page editor. */
add_action('add_meta_boxes_page', function ($post) {
    if ($post->post_name !== 'academics') {
        return;
    }
    add_meta_box(
        'cic_academics_editing_help',
        'Academic cards',
        function () {
            echo '<p>This editor controls the page title and introduction. Add, edit, publish, hide or reorder cards under <a href="' .
                esc_url(admin_url('edit.php?post_type=cic_academic_card')) .
                '">Academic Cards</a>. Each card supports a heading, description, multiple links and an optional PDF.</p>';
        },
        'page',
        'normal',
        'default',
    );
});
