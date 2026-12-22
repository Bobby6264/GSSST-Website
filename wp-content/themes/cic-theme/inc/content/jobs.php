<?php
/** Department vacancies and institute recruitment links. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_job_fields()
{
    return [
        'category' => [
            'Category',
            'select',
            [
                'faculty' => 'Faculty',
                'staff' => 'Staff',
                'project' => 'Project opening',
                'intern' => 'Internship',
                'walkin' => 'Walk-in',
                'postdoc' => 'Postdoctoral',
                'department' => 'Department vacancy',
            ] + (array) get_option('cic_custom_job_categories', []),
        ],
        'status' => [
            'Listing status',
            'select',
            [
                'example' => 'Example listing',
                'open' => 'Open',
                'upcoming' => 'Upcoming',
                'closed' => 'Closed',
            ],
        ],
        'reference' => ['Advertisement reference', 'text'],
        'employment' => ['Appointment type', 'text'],
        'duration' => ['Duration', 'text'],
        'salary' => ['Salary / fellowship', 'text'],
        'deadline' => ['Application deadline', 'date'],
        'apply_url' => ['Application link (optional)', 'url'],
        'contact' => ['Recruitment contact email (optional)', 'email'],
        'contact_faculty' => ['Contact faculty member', 'faculty'],
        'application_instructions' => ['How to apply', 'richtext'],
    ];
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
    register_post_type('cic_job', [
        'labels' => [
            'name' => 'Jobs',
            'singular_name' => 'Job',
            'add_new_item' => 'Add vacancy',
            'edit_item' => 'Edit vacancy',
        ],
        'public' => true,
        'show_in_rest' => true,
        'rewrite' => ['slug' => 'jobs', 'with_front' => false],
        'has_archive' => false,
        'supports' => ['title', 'editor', 'excerpt', 'revisions'],
        'capabilities' => $caps,
        'map_meta_cap' => false,
        'menu_icon' => 'dashicons-businessperson',
    ]);
});
add_action('add_meta_boxes', function () {
    add_meta_box('cic_job_details', 'Vacancy details', 'cic_job_editor', 'cic_job');
});
function cic_job_rich_editor($value, $id, $name, $allow_media = true)
{
    wp_editor(wp_kses_post($value), $id, [
        'textarea_name' => $name,
        'media_buttons' => $allow_media && current_user_can('upload_files'),
        'textarea_rows' => $allow_media ? 7 : 3,
        'tinymce' => [
            'toolbar1' => 'formatselect,fontselect,fontsizeselect,bold,italic,strikethrough,bullist,numlist,link,unlink',
            'toolbar2' => 'blockquote,undo,redo,removeformat' . ($allow_media ? ',cic_image_framing' : ''),
            'setup' => 'function (editor) {
                editor.on("input change undo redo", function () { editor.save(); });
            }',
        ],
    ]);
}

function cic_job_inline_format($markup, $allow_links = true)
{
    $tags = ['strong', 'b', 'em', 'i', 's', 'del', 'u', 'span', 'small', 'sub', 'sup', 'br'];
    if ($allow_links) {
        $tags[] = 'a';
    }
    $markup = preg_replace('~</(?:p|div|li|h[1-6]|blockquote)>~i', '$0 ', $markup);
    return trim(wp_kses($markup, array_intersect_key(wp_kses_allowed_html('post'), array_flip($tags))));
}

function cic_job_plain_text($markup)
{
    $text = html_entity_decode(wp_strip_all_tags(str_ireplace(['<br>', '<br />'], ' ', $markup)), ENT_QUOTES, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $text) ?? '');
}

function cic_job_display_inline($plain, $formatted, $allow_links = true)
{
    if ($formatted && cic_job_plain_text($formatted) === $plain) {
        return cic_job_inline_format($formatted, $allow_links);
    }
    return esc_html($plain);
}

function cic_job_editor($post)
{
    wp_nonce_field('cic_save_job', 'cic_job_nonce');
    $data = (array) get_post_meta($post->ID, 'cic_job', true);
    echo '<p>Use the main editor for About the role, the excerpt for the listing summary, and the How to apply editor below for application instructions. Example listings never show an Apply button. Open listings close automatically after their deadline in the site timezone.</p>';
    foreach (cic_job_fields() as $key => $field) {
        $id = 'cic_job_' . $key;
        if ($field[1] === 'richtext') {
            echo '<div class="cic-field-group"><label for="' . esc_attr($id) . '"><strong>' .
                esc_html($field[0]) . '</strong></label>';
            cic_job_rich_editor($data[$key] ?? '', $id, 'cic_job[' . $key . ']');
            echo '</div>';
            continue;
        }
        echo '<p><label for="' .
            esc_attr($id) .
            '"><strong>' .
            esc_html($field[0]) .
            '</strong></label><br>';
        if ($field[1] === 'select') {
            echo '<select id="' . esc_attr($id) . '" name="cic_job[' . esc_attr($key) . ']">';
            foreach ($field[2] as $value => $label) {
                echo '<option value="' .
                    esc_attr($value) .
                    '" ' .
                    selected($data[$key] ?? array_key_first($field[2]), $value, false) .
                    '>' .
                    esc_html($label) .
                    '</option>';
            }
            echo '</select>';
        } elseif ($field[1] === 'faculty') {
            cic_job_faculty_select($id, 'cic_job[contact_faculty]', $data[$key] ?? []);
        } else {
            echo '<input class="widefat" id="' .
                esc_attr($id) .
                '" type="' .
                esc_attr($field[1]) .
                '" name="cic_job[' .
                esc_attr($key) .
                ']" value="' .
                esc_attr($data[$key] ?? '') .
                '">';
        }
        echo '</p>';
    }
}
add_action('save_post_cic_job', function ($id) {
    if (
        !current_user_can('manage_options') ||
        !current_user_can('edit_post', $id) ||
        wp_is_post_revision($id) ||
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
    ) {
        return;
    }
    if (
        !isset($_POST['cic_job_nonce']) ||
        !is_string($_POST['cic_job_nonce']) ||
        !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['cic_job_nonce'])), 'cic_save_job')
    ) {
        return;
    }
    $input =
        isset($_POST['cic_job']) && is_array($_POST['cic_job'])
            ? wp_unslash($_POST['cic_job'])
            : [];
    $clean = (array) get_post_meta($id, 'cic_job', true);
    foreach (cic_job_fields() as $key => $field) {
        $value = isset($input[$key]) && is_string($input[$key]) ? $input[$key] : '';
        if ($field[1] === 'select') {
            $clean[$key] = isset($field[2][$value]) ? $value : array_key_first($field[2]);
        } elseif ($field[1] === 'url') {
            $clean[$key] = esc_url_raw($value, ['https', 'http']);
        } elseif ($field[1] === 'email') {
            $clean[$key] = sanitize_email($value);
        } elseif ($field[1] === 'faculty') {
            $clean[$key] = array_column(cic_job_contact_faculties($input[$key] ?? []), 'ID');
        } elseif ($field[1] === 'richtext') {
            if (array_key_exists($key, $input)) {
                $clean[$key] = wp_kses_post($value);
            }
        } elseif ($field[1] === 'date') {
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $value)
                ? DateTimeImmutable::createFromFormat('!Y-m-d', $value)
                : false;
            $clean[$key] = $date && $date->format('Y-m-d') === $value ? $value : '';
        } else {
            $clean[$key] = sanitize_text_field($value);
        }
    }
    update_post_meta($id, 'cic_job', wp_slash($clean));
});
function cic_job_data($id)
{
    $data = (array) get_post_meta($id, 'cic_job', true);
    foreach (cic_job_fields() as $key => $field) {
        if ($field[1] === 'select' && !isset($field[2][$data[$key] ?? ''])) {
            $data[$key] = array_key_first($field[2]);
        }
    }
    if (
        $data['status'] === 'open' &&
        !empty($data['deadline']) &&
        $data['deadline'] < wp_date('Y-m-d')
    ) {
        $data['status'] = 'closed';
    }
    return $data;
}
function cic_job_label($key, $value)
{
    return cic_job_fields()[$key][2][$value] ?? $value;
}
function cic_job_deadline($value)
{
    return wp_date(
        get_option('date_format'),
        strtotime($value . ' 12:00:00 UTC'),
        new DateTimeZone('UTC'),
    );
}
add_action('wp_enqueue_scripts', function () {
    if (is_page('jobs') || is_page_template('page-jobs.php') || is_singular('cic_job')) {
        cic_enqueue_style('cic-department-content', '/assets/department/department-content.css', [
            'cic-main-style',
        ]);
        cic_enqueue_style('cic-jobs', '/assets/jobs/jobs.css', ['cic-department-content']);
        cic_enqueue_script('cic-jobs', '/assets/jobs/jobs.js');
    }
});

function cic_job_creation_url()
{
    return admin_url('index.php?page=cic-create-job');
}

function cic_can_create_department_job()
{
    return current_user_can('manage_options') || cic_is_faculty_manager(wp_get_current_user());
}

add_action('admin_menu', function () {
    if (!cic_can_create_department_job()) {
        return;
    }
    $hook = add_submenu_page(
        'index.php', 'Create job posting', 'Create job posting', 'read',
        'cic-create-job', 'cic_render_job_creation_form',
    );
    add_action('load-' . $hook, 'cic_handle_job_creation');
});

add_action('wp_dashboard_setup', function () {
    if (current_user_can('manage_options')) {
        wp_add_dashboard_widget('cic_job_creation', 'Department Jobs', function () {
            echo '<a class="button button-primary" href="' . esc_url(cic_job_creation_url()) . '">Create job posting</a>';
        });
    }
});

function cic_job_contact_faculty($value)
{
    $user = is_scalar($value) ? get_user_by('id', absint($value)) : false;
    return $user && in_array('faculty', $user->roles, true) ? $user : null;
}

function cic_job_contact_faculties($values)
{
    $contacts = [];
    foreach ((array) $values as $value) {
        $faculty = cic_job_contact_faculty($value);
        if ($faculty) {
            $contacts[$faculty->ID] = $faculty;
        }
    }
    return array_values($contacts);
}

function cic_job_faculty_select($id, $name, $selected, $required = false)
{
    $ids = array_column(cic_job_contact_faculties($selected), 'ID');
    echo '<fieldset id="' . esc_attr($id) . '"><legend>Select faculty contacts' .
        ($required ? ' (at least one required)' : '') . '</legend>';
    foreach (get_users(['role' => 'faculty', 'orderby' => 'display_name']) as $faculty) {
        echo '<label style="display:block"><input type="checkbox" name="' . esc_attr($name) .
            '[]" value="' . esc_attr($faculty->ID) . '" ' .
            checked(in_array($faculty->ID, $ids, true), true, false) . '> ' .
            esc_html($faculty->display_name) . '</label>';
    }
    echo '</fieldset>';
}

add_action('load-post-new.php', function () {
    if (($_GET['post_type'] ?? '') === 'cic_job' && cic_can_create_department_job()) {
        wp_safe_redirect(cic_job_creation_url());
        exit;
    }
});

function cic_job_creation_fields()
{
    return [
        'heading' => 'Job heading',
        'summary' => 'Listing summary',
        'description' => 'About the role',
        'application_instructions' => 'How to apply',
    ];
}

function cic_handle_job_creation()
{
    if (!cic_can_create_department_job()) {
        wp_die('You cannot create job postings.', '', ['response' => 403]);
    }
    if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
        return;
    }
    check_admin_referer('cic_create_department_job');

    if (isset($_POST['new_job_category'])) {
        if (!current_user_can('manage_options')) {
            wp_die('Only administrators can add job categories.', '', ['response' => 403]);
        }
        $label = is_string($_POST['new_job_category']) ? sanitize_text_field(wp_unslash($_POST['new_job_category'])) : '';
        $key = sanitize_title($label);
        if ($key === '' || isset(cic_job_fields()['category'][2][$key])) {
            add_settings_error('cic_create_job', 'category', 'Enter a new, unique category name.');
            return;
        }
        $categories = (array) get_option('cic_custom_job_categories', []);
        $categories[$key] = $label;
        update_option('cic_custom_job_categories', $categories);
        wp_safe_redirect(cic_job_creation_url());
        exit;
    }


    $fields = [];
    foreach (cic_job_creation_fields() as $key => $label) {
        $value = $_POST[$key] ?? '';
        $value = is_string($value) ? wp_unslash($value) : '';
        $fields[$key] = in_array($key, ['description', 'application_instructions'], true)
            ? wp_kses_post($value)
            : cic_job_inline_format($value);
    }
    $faculty = cic_job_contact_faculties($_POST['contact_faculty'] ?? []);
    $category = is_string($_POST['category'] ?? null) ? wp_unslash($_POST['category']) : '';
    $deadline = is_string($_POST['deadline'] ?? null) ? wp_unslash($_POST['deadline']) : '';
    $date = preg_match('/^\d{4}-\d{2}-\d{2}$/D', $deadline)
        ? DateTimeImmutable::createFromFormat('!Y-m-d', $deadline)
        : false;
    $heading = cic_job_plain_text($fields['heading']);
    $summary = cic_job_plain_text($fields['summary']);
    $description = cic_job_plain_text($fields['description']);
    $instructions = cic_job_plain_text($fields['application_instructions']);
    if (!$faculty || !isset(cic_job_fields()['category'][2][$category]) ||
        !$date || $date->format('Y-m-d') !== $deadline || $heading === '' || $summary === '' || $description === '' || $instructions === '') {
        add_settings_error('cic_create_job', 'missing', 'Choose a category, faculty contact and valid application deadline, then complete the remaining fields.');
        return;
    }

    $id = wp_insert_post(wp_slash([
        'post_type' => 'cic_job',
        'post_status' => 'publish',
        'post_author' => get_current_user_id(),
        'post_title' => $heading,
        'post_content' => $fields['description'],
        'post_excerpt' => $summary,
        'meta_input' => ['cic_job' => [
            'category' => $category,
            'deadline' => $deadline,
            'status' => 'open',
            'formatted_heading' => $fields['heading'],
            'formatted_summary' => $fields['summary'],
            'contact_faculty' => array_column($faculty, 'ID'),
            'application_instructions' => $fields['application_instructions'],
        ]],
    ]), true);
    if (is_wp_error($id)) {
        add_settings_error('cic_create_job', 'save', 'The job posting could not be saved.');
        return;
    }
    wp_safe_redirect(add_query_arg('created', $id, cic_job_creation_url()));
    exit;
}

function cic_render_job_creation_form()
{
    $created = get_post(absint($_GET['created'] ?? 0));
    ?>
    <div class="wrap cic-admin-wrap">
        <h1>Create job posting</h1>
        <?php settings_errors('cic_create_job'); ?>
        <?php if ($created && $created->post_type === 'cic_job' && $created->post_status === 'publish'): ?>
            <div class="notice notice-success"><p>Job published. <a href="<?php echo esc_url(get_permalink($created)); ?>">View posting</a></p></div>
        <?php endif; ?>
        <form method="post" class="cic-admin-form">
            <?php wp_nonce_field('cic_create_department_job'); ?>
            <div class="cic-admin-card"><div class="cic-card-body">
                <p class="cic-field-group">
                    <label for="job-category">Category</label>
                    <select id="job-category" name="category" required>
                        <?php foreach (cic_job_fields()['category'][2] as $key => $label): ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($_POST['category'] ?? 'department', $key); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </p>
                <p class="cic-field-group">
                    <label for="job-deadline">Last date to apply</label>
                    <input id="job-deadline" name="deadline" type="date" value="<?php echo esc_attr(is_string($_POST['deadline'] ?? null) ? wp_unslash($_POST['deadline']) : ''); ?>" required>
                </p>
                <div class="cic-field-group">
                    <?php cic_job_faculty_select('job-contact-faculty', 'contact_faculty', $_POST['contact_faculty'] ?? [], true); ?>
                </div>
                <?php foreach (cic_job_creation_fields() as $key => $label):
                    $value = isset($_POST[$key]) && is_string($_POST[$key]) ? wp_unslash($_POST[$key]) : '';
                    ?>
                    <div class="cic-field-group">
                        <label for="job_<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></label>
                        <?php cic_job_rich_editor($value, 'job_' . $key, $key, !in_array($key, ['heading', 'summary'], true)); ?>
                    </div>
                <?php endforeach; ?>
            </div></div>
            <?php submit_button('Publish job posting'); ?>
        </form>
        <?php if (current_user_can('manage_options')): ?>
            <form method="post" class="cic-admin-form">
                <?php wp_nonce_field('cic_create_department_job'); ?>
                <p><label for="new-job-category">New job category</label>
                   <input id="new-job-category" name="new_job_category" required>
                   <button class="button" type="submit">Add category</button></p>
            </form>
        <?php endif; ?>
    </div>
    <?php
}
