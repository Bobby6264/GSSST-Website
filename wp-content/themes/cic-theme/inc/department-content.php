<?php
/** Administrator-maintained public directories. Records do not create login accounts. */
if (!defined('ABSPATH')) exit;

function cic_directory_types() {
    return array(
        'cic_alumni' => array('label' => 'Alumni', 'slug' => 'alumni', 'fields' => array(
            'category' => array('Category', 'select', array('faculty' => 'Former Faculty', 'students' => 'Former Student', 'staff' => 'Former Staff')),
            'email' => array('Email', 'email'), 'phone' => array('Contact number (admin only)', 'tel'),
            'start_year' => array('Start year', 'year'), 'end_year' => array('End year', 'year'),
        )),
        'cic_staff' => array('label' => 'Staff & Administration', 'slug' => 'staff', 'fields' => array(
            'category' => array('Staff category', 'select', array('technical' => 'Technical staff', 'administrative' => 'Administrative staff', 'other' => 'Other staff')),
            'role' => array('Role / designation', 'text'), 'office' => array('Office / location', 'text'),
            'email' => array('Official email', 'email'), 'phone' => array('Official phone', 'text'),
        )),
        'cic_lab' => array('label' => 'Laboratories & Facilities', 'slug' => 'laboratories', 'fields' => array(
            'facilities' => array('Facilities / equipment', 'textarea'), 'lead' => array('Faculty in charge', 'text'),
            'url' => array('Lab website (optional)', 'url'),
        )),
        'cic_research_area' => array('label' => 'Research Areas', 'slug' => 'research', 'fields' => array(
            'description' => array('Description', 'textarea'),
            'faculty_ids' => array('Associated faculty', 'faculty'),
        )),
    );
}

/** Mark parent menus for any linked department page, including custom menu entries. */
function cic_nav_item_is_current($item) {
    if (!is_singular()) return false;
    $url = $item['url'] ?? '';
    $parts = wp_parse_url($url);
    $current = wp_parse_url(is_singular('cic_job') ? home_url('/jobs/') : get_permalink(get_queried_object_id()));
    if ($url && $url[0] !== '#' && empty($parts['fragment']) && !empty($parts['path']) &&
        (empty($parts['host']) || ($parts['host'] === ($current['host'] ?? '') && ($parts['port'] ?? null) === ($current['port'] ?? null))) &&
        rtrim($parts['path'], '/') === rtrim($current['path'] ?? '', '/')) return true;
    foreach (array('subheadings', 'sub_subheadings') as $key) {
        foreach ($item[$key] ?? array() as $child) if (cic_nav_item_is_current($child)) return true;
    }
    return false;
}

add_action('init', function () {
    $caps = array_fill_keys(array('edit_post', 'edit_posts', 'edit_others_posts', 'publish_posts', 'read_private_posts', 'delete_post', 'delete_posts', 'delete_private_posts', 'delete_published_posts', 'delete_others_posts', 'edit_private_posts', 'edit_published_posts', 'create_posts'), 'manage_options');
    $caps['read_post'] = 'read';
    foreach (cic_directory_types() as $type => $config) {
        $is_lab = $type === 'cic_lab';
        $form_only = in_array($type, array('cic_alumni', 'cic_research_area', 'cic_staff'), true);
        $labels = array('name' => $config['label'], 'singular_name' => $config['label'] . ' record', 'add_new_item' => 'Add ' . $config['label'] . ' record');
        if ($is_lab) {
            $labels['singular_name'] = 'Laboratory';
            $labels['add_new_item'] = 'Add Laboratory';
            $labels['edit_item'] = 'Edit Laboratory';
        }
        if ($type === 'cic_staff') {
            $labels = array('name' => 'Staff', 'singular_name' => 'Staff Profile', 'add_new' => 'Add Staff', 'add_new_item' => 'Add Staff', 'edit_item' => 'Edit Staff Profile');
        }
        if (in_array($type, array('cic_alumni', 'cic_staff'), true)) {
            $labels += array('featured_image' => 'Photo', 'set_featured_image' => 'Choose photo', 'remove_featured_image' => 'Remove photo', 'use_featured_image' => 'Use as photo');
        }
        register_post_type($type, array(
            'labels' => $labels,
            'public' => $is_lab, 'show_ui' => true, 'show_in_rest' => true,
            'publicly_queryable' => $is_lab,
            'rewrite' => $is_lab ? array('slug' => 'laboratories', 'with_front' => false) : false,
            'query_var' => $is_lab,
            'template' => $is_lab ? array(array('core/paragraph', array('placeholder' => 'Introduce the laboratory…'))) : array(),
            'capabilities' => $caps, 'map_meta_cap' => false,
            'show_in_menu' => $type !== 'cic_staff',
            'supports' => $form_only ? (in_array($type, array('cic_alumni', 'cic_staff'), true) ? array('title', 'thumbnail') : array('title')) : array('title', 'editor', 'thumbnail', 'excerpt', 'revisions'),
            'menu_icon' => $type === 'cic_lab' ? 'dashicons-building' : 'dashicons-groups',
        ));
    }
});

add_action('add_meta_boxes', function () {
    foreach (cic_directory_types() as $type => $config) {
        add_meta_box('cic_directory_details', 'Directory details', 'cic_directory_record_form', $type);
    }
});

function cic_directory_record_form($post) {
    $config = cic_directory_types()[$post->post_type];
    $data = (array) get_post_meta($post->ID, 'cic_directory_record', true);
    wp_nonce_field('cic_directory_record', 'cic_directory_nonce');
    if ($post->post_type === 'cic_lab') {
        echo '<p>Build the lab page with blocks in the main editor. Use Excerpt and Featured image for the directory card. The fields below add an optional lab information section.</p>';
    }
    if ($post->post_type === 'cic_research_area' && !array_key_exists('description', $data)) {
        $data['description'] = cic_research_area_legacy_description($post);
    }
    if ($post->post_type === 'cic_alumni' && empty($data['start_year']) && empty($data['end_year']) && !empty($data['years'])) {
        if (preg_match('/^([1-9][0-9]{3})\s*[-–—]\s*([1-9][0-9]{3})$/uD', trim($data['years']), $years)) {
            $data['start_year'] = $years[1];
            $data['end_year'] = $years[2];
        } else {
            echo '<p>Previously saved years: ' . esc_html($data['years']) . '</p>';
        }
    }
    foreach ($config['fields'] as $key => $field) {
        $required = $key !== 'phone' && in_array($post->post_type, array('cic_alumni', 'cic_research_area', 'cic_staff'), true) ? ' required' : '';
        $id = 'cic_directory_' . $key;
        $name = 'cic_directory_record[' . $key . ']';
        echo '<p><label for="' . esc_attr($id) . '"><strong>' . esc_html($field[0]) . '</strong></label><br>';
        if ($field[1] === 'select') {
            echo '<select id="' . esc_attr($id) . '" name="' . esc_attr($name) . '"' . $required . '>';
            if (in_array($post->post_type, array('cic_alumni', 'cic_staff'), true)) echo '<option value="">Select category</option>';
            $default = $post->post_type === 'cic_staff' && $post->post_status !== 'auto-draft' ? 'other' : '';
            foreach ($field[2] as $value => $label) echo '<option value="' . esc_attr($value) . '" ' . selected($data[$key] ?? $default, $value, false) . '>' . esc_html($label) . '</option>';
            echo '</select>';
        } elseif ($field[1] === 'faculty') {
            echo '<select multiple size="6" class="widefat" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '[]"' . $required . '>';
            foreach (get_users(array('role' => 'faculty', 'orderby' => 'display_name')) as $faculty) {
                echo '<option value="' . esc_attr($faculty->ID) . '" ' . selected(in_array($faculty->ID, array_map('intval', (array) ($data[$key] ?? array())), true), true, false) . '>' . esc_html($faculty->display_name) . '</option>';
            }
            echo '</select><span class="description">Hold Ctrl or Command to select multiple faculty.</span>';
        } elseif ($field[1] === 'textarea') {
            echo '<textarea rows="4" class="widefat" id="' . esc_attr($id) . '" name="' . esc_attr($name) . '"' . $required . '>' . esc_textarea($data[$key] ?? '') . '</textarea>';
        } elseif ($field[1] === 'year') {
            echo '<input id="' . esc_attr($id) . '" type="number" min="1000" max="9999" name="' . esc_attr($name) . '" value="' . esc_attr($data[$key] ?? '') . '"' . $required . '>';
        } else {
            echo '<input class="widefat" id="' . esc_attr($id) . '" type="' . esc_attr($field[1]) . '" name="' . esc_attr($name) . '" value="' . esc_attr($data[$key] ?? '') . '"' . $required . '>';
        }
        echo '</p>';
    }
}

function cic_directory_is_form_save($id) {
    return $id && current_user_can('manage_options') && current_user_can('edit_post', $id)
        && !wp_is_post_revision($id) && !(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        && is_string($_POST['cic_directory_nonce'] ?? null)
        && wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['cic_directory_nonce'])), 'cic_directory_record');
}

function cic_directory_form_values($type) {
    $types = cic_directory_types();
    $input = isset($_POST['cic_directory_record']) && is_array($_POST['cic_directory_record']) ? wp_unslash($_POST['cic_directory_record']) : array();
    $clean = array();
    foreach ($types[$type]['fields'] as $key => $field) {
        $value = $input[$key] ?? '';
        if ($field[1] === 'faculty') {
            $clean[$key] = array_values(array_filter(array_unique(array_map('absint', (array) $value)), function ($user_id) {
                $user = get_userdata($user_id);
                return $user && in_array('faculty', (array) $user->roles, true);
            }));
        } else {
            $value = is_string($value) ? $value : '';
            if ($field[1] === 'select') $clean[$key] = isset($field[2][$value]) ? $value : '';
            elseif ($field[1] === 'url') $clean[$key] = esc_url_raw($value, array('http', 'https'));
            elseif ($field[1] === 'email') $clean[$key] = sanitize_email($value);
            elseif ($field[1] === 'year') $clean[$key] = preg_match('/^[1-9][0-9]{3}$/D', $value) ? $value : '';
            elseif ($field[1] === 'textarea') $clean[$key] = sanitize_textarea_field($value);
            else $clean[$key] = sanitize_text_field($value);
        }
    }
    return $clean;
}

add_filter('wp_insert_post_data', function ($data, $postarr) {
    $type = $data['post_type'];
    $id = (int) ($postarr['ID'] ?? 0);
    if (!in_array($type, array('cic_alumni', 'cic_research_area', 'cic_staff'), true) || !cic_directory_is_form_save($id)) return $data;

    $fields = cic_directory_form_values($type);
    $title = sanitize_text_field(wp_unslash($data['post_title']));
    if ($type === 'cic_alumni') {
        if ($title === '' || !$fields['category'] || !is_email($fields['email']) ||
            !$fields['start_year'] || !$fields['end_year'] || $fields['start_year'] > $fields['end_year']) {
            wp_die('Enter a name, category, valid email, and start and end years in order.', 'Alumni details required', array('back_link' => true));
        }
    } elseif ($type === 'cic_staff') {
        if ($title === '' || !$fields['category'] || $fields['role'] === '' || $fields['office'] === '' || !is_email($fields['email'])) {
            wp_die('Enter the full name, staff category, designation, office location and a valid official email.', 'Staff details required', array('response' => 422, 'back_link' => true));
        }
    } elseif ($title === '' || $fields['description'] === '' || !$fields['faculty_ids']) {
        wp_die('Enter the research area name and description, and select at least one faculty member.', 'Research area details required', array('back_link' => true));
    }
    return $data;
}, 10, 2);

add_action('save_post', function ($id, $post) {
    $type = $post->post_type;
    if (!isset(cic_directory_types()[$type]) || !cic_directory_is_form_save($id)) return;

    $saved = (array) get_post_meta($id, 'cic_directory_record', true);
    $fields = cic_directory_form_values($type);
    if ($type === 'cic_research_area' && !array_key_exists('description', $saved) && $fields['description'] === cic_research_area_legacy_description($post)) {
        unset($fields['description']);
    }
    update_post_meta($id, 'cic_directory_record', wp_slash(array_replace($saved, $fields)));
}, 10, 2);

add_filter('enter_title_here', function ($placeholder, $post) {
    if (in_array($post->post_type, array('cic_alumni', 'cic_staff'), true)) return 'Full name';
    if ($post->post_type === 'cic_research_area') return 'Research area name';
    return $placeholder;
}, 10, 2);

function cic_research_area_legacy_description($post) {
    return sanitize_textarea_field(wp_strip_all_tags(excerpt_remove_blocks($post->post_content)));
}

function cic_alumni_years($data) {
    $start = $data['start_year'] ?? '';
    $end = $data['end_year'] ?? '';
    return $start && $end ? $start . '–' . $end : ($start ?: ($end ?: ($data['years'] ?? '')));
}

function cic_research_area_faculty($area, $faculty) {
    $data = (array) get_post_meta($area->ID, 'cic_directory_record', true);
    $ids = array_map('intval', (array) ($data['faculty_ids'] ?? array()));
    $normalize = function ($value) { return strtolower(trim(preg_replace('/\s+/', ' ', $value))); };
    return array_values(array_filter($faculty, function ($member) use ($ids, $area, $normalize) {
        if ($ids) return in_array((int) $member['id'], $ids, true);
        foreach ($member['research_areas'] as $name) {
            if ($normalize($name) === $normalize($area->post_title)) return true;
        }
        return false;
    }));
}

add_action('wp_loaded', function () {
    if (get_option('cic_laboratory_routes_v1')) return;
    flush_rewrite_rules(false);
    update_option('cic_laboratory_routes_v1', 1);
});

function cic_laboratory_icon($slug) {
    $icons = array(
        'hardware-laboratory' => 'fa-microchip',
        'mspc-lab' => 'fa-wave-square',
        'network-lab' => 'fa-network-wired',
        'project-lab' => 'fa-diagram-project',
    );
    return $icons[$slug] ?? 'fa-flask';
}

function cic_laboratories_section_url() {
    return home_url('/research/#laboratories');
}

/** Resolve saved menu and card URLs that still point to the former lab directory. */
function cic_resolve_laboratories_link($url) {
    $target = wp_parse_url($url);
    $old = wp_parse_url(home_url('/laboratories/'));
    $section = wp_parse_url(cic_laboratories_section_url());
    if (!empty($target['host']) && (strcasecmp($target['host'], $old['host']) !== 0 || ($target['port'] ?? null) !== ($old['port'] ?? null))) {
        return $url;
    }
    $path = rtrim($target['path'] ?? '', '/');
    $is_old = $path === rtrim($old['path'], '/');
    $is_section = $path === rtrim($section['path'], '/') && ($target['fragment'] ?? '') === 'laboratories';
    if ((!$is_old && !$is_section) || !empty($target['query'])) return $url;

    return is_page('research') ? '#laboratories' : cic_laboratories_section_url();
}

add_action('template_redirect', function () {
    if (!is_page() || is_preview()) return;
    if (!is_page('laboratories') && get_post_meta(get_queried_object_id(), 'cic_directory_type', true) !== 'cic_lab') return;
    wp_safe_redirect(cic_laboratories_section_url(), 302);
    exit;
});

add_action('wp_enqueue_scripts', function () {
    if (!is_singular('cic_lab')) return;
    $asset = '/assets/css/laboratories.css';
    wp_enqueue_style('cic-laboratories', get_template_directory_uri() . $asset, array('cic-main-style'), filemtime(get_template_directory() . $asset));
});

add_action('wp_enqueue_scripts', function () {
    if (is_page(array('alumni', 'staff', 'laboratories', 'research', 'academics')) || is_page_template(array('page-department-directory.php', 'page-programme.php', 'page-academic-resource.php', 'page-students.php'))) {
        wp_enqueue_style('cic-department-content', get_template_directory_uri() . '/assets/css/department-content.css', array('cic-main-style'), filemtime(get_template_directory() . '/assets/css/department-content.css'));
    }
    if (is_page(array('staff', 'alumni')) || (is_page_template('page-department-directory.php') && in_array(get_post_meta(get_queried_object_id(), 'cic_directory_type', true), array('cic_staff', 'cic_alumni'), true))) {
        wp_enqueue_script('cic-directory-search', get_template_directory_uri() . '/assets/js/directory-search.js', array(), filemtime(get_template_directory() . '/assets/js/directory-search.js'), true);
    }
    if (is_page('research') || (is_page_template('page-department-directory.php') && get_post_meta(get_queried_object_id(), 'cic_directory_type', true) === 'cic_research_area')) {
        wp_enqueue_script('cic-research-globe', get_template_directory_uri() . '/assets/js/research-globe.js', array(), filemtime(get_template_directory() . '/assets/js/research-globe.js'), true);
        wp_enqueue_style('cic-research', get_template_directory_uri() . '/assets/css/research.css', array('cic-department-content'), filemtime(get_template_directory() . '/assets/css/research.css'));
        wp_enqueue_script('cic-research', get_template_directory_uri() . '/assets/js/research.js', array(), filemtime(get_template_directory() . '/assets/js/research.js'), true);
    }
    if (is_page_template('page-academic-resource.php')) {
        wp_enqueue_script('cic-academic-resource', get_template_directory_uri() . '/assets/js/academic-resource.js', array(), filemtime(get_template_directory() . '/assets/js/academic-resource.js'), true);
    }
});
