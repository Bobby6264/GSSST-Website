<?php
/** Research student records and the public People directory. */
if (!defined('ABSPATH')) {
    exit();
}

add_action(
    'init',
    function () {
        register_post_type('cic_student', [
            'labels' => [
                'name' => 'Students',
                'singular_name' => 'Student',
                'add_new' => 'Add Student',
                'add_new_item' => 'Add Student',
                'edit_item' => 'Edit Student',
            ],
            'public' => false,
            'show_ui' => true,
            'menu_icon' => 'dashicons-welcome-learn-more',
            'capability_type' => ['cic_student', 'cic_students'],
            'map_meta_cap' => true,
            'supports' => ['title', 'thumbnail'],
        ]);
    },
    15,
);

add_action(
    'init',
    function () {
        if (get_option('cic_student_permissions_v1')) {
            return;
        }
        $faculty = get_role('faculty');
        $admin = get_role('administrator');
        if (!$faculty || !$admin) {
            return;
        }
        $own = [
            'edit_cic_students',
            'edit_published_cic_students',
            'publish_cic_students',
            'delete_cic_students',
            'delete_published_cic_students',
        ];
        foreach ($own as $cap) {
            $faculty->add_cap($cap);
        }
        foreach (
            array_merge($own, [
                'edit_others_cic_students',
                'delete_others_cic_students',
                'read_private_cic_students',
                'edit_private_cic_students',
                'delete_private_cic_students',
            ])
            as $cap
        ) {
            $admin->add_cap($cap);
        }
        update_option('cic_student_permissions_v1', 1);
    },
    25,
);

function cic_ensure_students_page()
{
    if (!current_user_can('manage_options') || get_page_by_path('students')) {
        return;
    }
    wp_insert_post([
        'post_type' => 'page',
        'post_title' => 'Students',
        'post_name' => 'students',
        'post_status' => 'publish',
        'page_template' => 'page-students.php',
        'comment_status' => 'closed',
        'ping_status' => 'closed',
    ]);
}

add_action('pre_get_posts', function ($query) {
    if (
        is_admin() &&
        $query->is_main_query() &&
        $query->get('post_type') === 'cic_student' &&
        !current_user_can('edit_others_cic_students')
    ) {
        $query->set('author', get_current_user_id());
    }
});

/** Prefill a new alumni record from an existing faculty-profile row. */
function cic_student_promotion_source($post)
{
    $index = $_GET['cic_imported_student'] ?? null;
    $owner = $_GET['cic_faculty_owner'] ?? null;
    if (
        $post->post_type !== 'cic_student' ||
        $post->post_status !== 'auto-draft' ||
        !is_string($index) ||
        !ctype_digit($index) ||
        !is_string($owner) ||
        !ctype_digit($owner)
    ) {
        return null;
    }
    $owner = absint($owner);
    if (!$owner || ($owner !== get_current_user_id() && !current_user_can('manage_options'))) {
        return null;
    }
    $rows = cic_faculty_erp_editor_data($owner)['students'];
    $student = $rows[(int) $index] ?? null;
    return $student && empty($student['is_alumni']) ? $student : null;
}

add_filter(
    'default_title',
    function ($title, $post) {
        $student = cic_student_promotion_source($post);
        return $student ? $student['name'] : $title;
    },
    10,
    2,
);

add_filter(
    'enter_title_here',
    function ($placeholder, $post) {
        return $post->post_type === 'cic_student' ? 'Full name' : $placeholder;
    },
    10,
    2,
);

function cic_student_fields($data)
{
    $email = is_string($data['email'] ?? null) ? trim($data['email']) : '';
    return [
        'degree' => sanitize_text_field($data['degree'] ?? ''),
        'research' => sanitize_text_field($data['research'] ?? ''),
        'email' => is_email($email) ? $email : '',
        'is_alumni' => !empty($data['is_alumni']),
        'start_year' => sanitize_text_field($data['start_year'] ?? ''),
        'end_year' => sanitize_text_field($data['end_year'] ?? ''),
    ];
}

add_action('add_meta_boxes_cic_student', function ($post) {
    add_meta_box(
        'cic_student_details',
        'Student details',
        function ($post) {
            $details = cic_student_fields(
                (array) get_post_meta($post->ID, 'cic_student_details', true),
            );
            $from_import = cic_student_promotion_source($post);
            if (
                $post->post_status === 'auto-draft' &&
                ($_GET['student_status'] ?? '') === 'alumni'
            ) {
                $details['is_alumni'] = true;
            }
            if ($from_import) {
                $details = cic_student_fields([
                    'degree' => $from_import['programme'] ?? '',
                    'research' => $from_import['research'] ?? '',
                    'email' => $from_import['email'] ?? '',
                    'is_alumni' => true,
                    'end_year' => $from_import['year'] ?? '',
                ]);
            }
            wp_nonce_field('cic_student_details', 'cic_student_nonce');
            ?>
        <p><label for="cic_student_degree">Degree (required)</label><br>
            <input class="regular-text" id="cic_student_degree" name="cic_student[degree]" required value="<?php echo esc_attr(
                $details['degree'],
            ); ?>"></p>
        <p><label for="cic_student_research">Area of research</label><br>
            <input class="large-text" id="cic_student_research" name="cic_student[research]" required value="<?php echo esc_attr(
                $details['research'],
            ); ?>"></p>
        <p><label for="cic_student_email">Public email address</label><br>
            <input type="email" class="regular-text" id="cic_student_email" name="cic_student[email]" required value="<?php echo esc_attr(
                $details['email'],
            ); ?>"></p>
        <p><label for="cic_student_status">Student status</label><br>
            <select id="cic_student_status" name="cic_student[is_alumni]">
                <option value="0"<?php selected(!$details['is_alumni']); ?>>Current student</option>
                <option value="1"<?php selected(
                    $details['is_alumni'],
                ); ?>>Former Student (Alumni)</option>
            </select></p>
        <p><label for="cic_student_start">Start year (required for alumni)</label><br>
            <input id="cic_student_start" name="cic_student[start_year]" inputmode="numeric" pattern="[0-9]{4}" value="<?php echo esc_attr(
                $details['start_year'],
            ); ?>"></p>
        <p><label for="cic_student_end">End year (required for alumni)</label><br>
            <input id="cic_student_end" name="cic_student[end_year]" inputmode="numeric" pattern="[0-9]{4}" value="<?php echo esc_attr(
                $details['end_year'],
            ); ?>"></p>
        <?php if (current_user_can('manage_options')): ?>
            <?php $requested =
                isset($_GET['cic_faculty_owner']) && is_string($_GET['cic_faculty_owner'])
                    ? absint($_GET['cic_faculty_owner'])
                    : 0; ?>
            <p><label for="cic_student_supervisor">Faculty supervisor</label><br>
                <select id="cic_student_supervisor" name="cic_student_supervisor">
                    <option value="0">Department roster</option>
                    <?php foreach (
                        get_users(['role' => 'faculty', 'orderby' => 'display_name'])
                        as $faculty
                    ): ?>
                        <option value="<?php echo esc_attr($faculty->ID); ?>" <?php selected(
    $requested ?: $post->post_author,
    $faculty->ID,
); ?>><?php echo esc_html($faculty->display_name); ?></option>
                    <?php endforeach; ?>
                </select></p>
        <?php endif; ?>
        <?php
        },
        'cic_student',
        'normal',
        'high',
    );
});

function cic_student_form_details($id)
{
    if (
        !$id ||
        !current_user_can('edit_post', $id) ||
        !isset($_POST['cic_student_nonce'], $_POST['cic_student']) ||
        !is_string($_POST['cic_student_nonce']) ||
        !is_array($_POST['cic_student']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['cic_student_nonce'])),
            'cic_student_details',
        )
    ) {
        return null;
    }
    return cic_student_fields(wp_unslash($_POST['cic_student']));
}

add_filter(
    'wp_insert_post_data',
    function ($data, $postarr) {
        if ($data['post_type'] !== 'cic_student' || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) {
            return $data;
        }
        $id = absint($postarr['ID'] ?? 0);
        $details = cic_student_form_details($id);
        if ($details === null) {
            return $data;
        }

        if (
            sanitize_text_field(wp_unslash($data['post_title'])) === '' ||
            in_array('', [$details['degree'], $details['research'], $details['email']], true)
        ) {
            wp_die(
                'Enter the student’s full name, degree, research area and a valid public email address.',
                'Student details required',
                ['response' => 422, 'back_link' => true],
            );
        }
        if (
            $details['is_alumni'] &&
            (!preg_match('/^[1-9][0-9]{3}$/D', $details['start_year']) ||
                !preg_match('/^[1-9][0-9]{3}$/D', $details['end_year']) ||
                $details['end_year'] < $details['start_year'])
        ) {
            wp_die(
                'Enter valid start and end years in chronological order.',
                'Alumni years required',
                ['response' => 422, 'back_link' => true],
            );
        }
        if (!current_user_can('edit_others_cic_students')) {
            $data['post_author'] = get_current_user_id();
        } elseif (
            current_user_can('manage_options') &&
            isset($_POST['cic_student_supervisor']) &&
            is_string($_POST['cic_student_supervisor'])
        ) {
            $supervisor_id = absint($_POST['cic_student_supervisor']);
            $supervisor = $supervisor_id ? get_userdata($supervisor_id) : null;
            if (
                $supervisor_id &&
                (!$supervisor || !in_array('faculty', $supervisor->roles, true))
            ) {
                wp_die(
                    'Select a faculty supervisor or the department roster.',
                    'Invalid supervisor',
                    ['response' => 422, 'back_link' => true],
                );
            }
            $data['post_author'] = $supervisor_id ?: get_current_user_id();
        }
        return $data;
    },
    10,
    2,
);

add_action('save_post_cic_student', function ($id) {
    if (
        wp_is_post_autosave($id) ||
        wp_is_post_revision($id) ||
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
    ) {
        return;
    }
    $details = cic_student_form_details($id);
    if ($details === null) {
        return;
    }
    update_post_meta($id, 'cic_student_details', wp_slash($details));
    update_post_meta($id, '_cic_student_manually_saved', 1);
});

function cic_student_degree_key($degree)
{
    return mb_strtolower(preg_replace('/[.\s]+/u', '', trim($degree)));
}

function cic_student_identity($name, $degree)
{
    $normalized_name = preg_replace('/\s+/u', ' ', trim($name));
    return mb_strtolower($normalized_name) . '|' . cic_student_degree_key($degree);
}

/** Read the same saved institute lists as the public faculty profiles. */
function cic_department_imported_students($alumni_only = false)
{
    $records = [];
    foreach (cic_get_faculty_users() as $faculty) {
        foreach (cic_faculty_imported_students($faculty->ID) as $student) {
            $alumni = !empty($student['is_alumni']);
            if ($alumni_only && !$alumni) {
                continue;
            }
            $degree = cic_erp_student_field($student['programme'] ?? '');
            $key = cic_student_identity($student['name'], $degree) . '|' . (int) $alumni;
            $year = $alumni ? cic_erp_student_field($student['year'] ?? '') : '';
            if (isset($records[$key])) {
                if ($records[$key]['research'] === '') {
                    $records[$key]['research'] = $student['research'];
                }
                if ($records[$key]['years'] === '') {
                    $records[$key]['years'] = $year;
                }
                if ($records[$key]['email'] === '') {
                    $records[$key]['email'] = sanitize_email($student['email'] ?? '');
                }
                continue;
            }
            $records[$key] = [
                'name' => $student['name'],
                'faculty_id' => $faculty->ID,
                'degree' => $degree,
                'research' => $student['research'],
                'email' => sanitize_email($student['email'] ?? ''),
                'status' => $alumni ? 'Former Student' : '',
                'years' => $year,
                'photo_id' => 0,
                'photo_frame' => [],
            ];
        }
    }
    return $records;
}

function cic_student_directory_records()
{
    $students = get_posts([
        'post_type' => 'cic_student',
        'post_status' => 'publish',
        'numberposts' => -1,
        'has_password' => false,
        'orderby' => 'ID',
        'order' => 'ASC',
    ]);
    $records = [];
    foreach ($students as $student) {
        $details = cic_student_fields(
            (array) get_post_meta($student->ID, 'cic_student_details', true),
        );
        if (
            get_post_meta($student->ID, '_cic_institute_sync_missing', true) &&
            !get_post_meta($student->ID, '_cic_student_manually_saved', true)
        ) {
            continue;
        }
        $key =
            cic_student_identity($student->post_title, $details['degree']) .
            '|' .
            (int) $details['is_alumni'];
        $photo_id = get_post_thumbnail_id($student);
        if (
            !isset($records[$key]) ||
            !get_post_meta($student->ID, '_cic_institute_student_key', true) ||
            $details['is_alumni']
        ) {
            $records[$key] = array_merge($details, [
                'name' => $student->post_title,
                'post_id' => $student->ID,
                'faculty_id' => $student->post_author,
                'status' => $details['is_alumni'] ? 'Former Student' : '',
                'years' => $details['is_alumni'] ? cic_alumni_years($details) : '',
                'photo_id' => $photo_id,
                'photo_frame' => cic_person_photo_frame($student->ID, $photo_id),
            ]);
        }
    }
    $converted = [];
    foreach ($records as $key => $record) {
        if ($record['is_alumni']) {
            $converted[substr($key, 0, -1) . '0'] = true;
        }
    }
    $records = array_diff_key($records, $converted);
    $alumni = get_posts([
        'post_type' => 'cic_alumni',
        'post_status' => 'publish',
        'numberposts' => -1,
        'has_password' => false,
    ]);
    $alumni_names_without_degree = [];
    foreach ($alumni as $person) {
        $details = (array) get_post_meta($person->ID, 'cic_directory_record', true);
        if (($details['category'] ?? '') !== 'students') {
            continue;
        }
        $programme = trim($details['programme_role'] ?? '');
        $programme = strcasecmp($programme, 'Former Student') === 0 ? '' : $programme;
        $photo_id = get_post_thumbnail_id($person);
        $key = cic_student_identity($person->post_title, $programme) . '|1';
        if ($programme === '') {
            $alumni_names_without_degree[cic_student_identity($person->post_title, '')] = true;
        }
        if (isset($records[$key])) {
            continue;
        }
        $records[$key] = [
            'name' => $person->post_title,
            'post_id' => $person->ID,
            'degree' => $programme,
            'research' => '',
            'email' => cic_student_fields($details)['email'],
            'status' => 'Former Student',
            'years' => cic_alumni_years($details),
            'photo_id' => $photo_id,
            'photo_frame' => cic_person_photo_frame($person->ID, $photo_id),
            'alumni_content' => $person->post_content,
            'affiliation' => $details['affiliation'] ?? '',
        ];
    }
    foreach (cic_department_imported_students() as $key => $record) {
        if (isset($converted[$key])) {
            continue;
        }
        if (
            $record['status'] !== '' &&
            isset($alumni_names_without_degree[cic_student_identity($record['name'], '')])
        ) {
            continue;
        }
        if (!isset($records[$key])) {
            $records[$key] = $record;
        } else {
            foreach (['email', 'research', 'years'] as $field) {
                if ($records[$key][$field] === '') {
                    $records[$key][$field] = $record[$field];
                }
            }
        }
    }
    usort($records, static function ($left, $right) {
        return strnatcasecmp($left['name'], $right['name']) ?:
            strcmp($left['status'], $right['status']);
    });
    return $records;
}

/** Merge owned, published records into the matching faculty profile. */
function cic_supervised_students($faculty_id, $imported)
{
    $records = get_posts([
        'post_type' => 'cic_student',
        'post_status' => 'publish',
        'has_password' => false,
        'author' => $faculty_id,
        'numberposts' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ]);
    $students = [];
    foreach ($imported as $student) {
        $key =
            cic_student_identity($student['name'], $student['programme'] ?? '') .
            '|' .
            (int) !empty($student['is_alumni']);
        $students[$key] = $student;
    }
    foreach ($records as $record) {
        $details = cic_student_fields(
            (array) get_post_meta($record->ID, 'cic_student_details', true),
        );
        if (
            get_post_meta($record->ID, '_cic_institute_sync_missing', true) &&
            !get_post_meta($record->ID, '_cic_student_manually_saved', true)
        ) {
            continue;
        }
        $identity = cic_student_identity($record->post_title, $details['degree']);
        $key = $identity . '|' . (int) $details['is_alumni'];
        if ($details['is_alumni']) {
            unset($students[$identity . '|0']);
        }
        $photo_id = get_post_thumbnail_id($record);
        $students[$key] = array_merge($students[$key] ?? ['thesis' => ''], [
            'id' => $record->ID,
            'name' => $record->post_title,
            'programme' => $details['degree'],
            'research' => $details['research'],
            'email' => $details['email'] ?: $students[$key]['email'] ?? '',
            'is_alumni' => $details['is_alumni'],
            'year' => $details['is_alumni'] ? $details['end_year'] : '',
            'photo_id' => $photo_id,
            'photo_frame' => cic_person_photo_frame($record->ID, $photo_id),
        ]);
    }
    return array_values($students);
}

function cic_student_admin_detail_columns()
{
    return [
        'degree' => 'Degree',
        'status' => 'Student status',
        'research' => 'Research area',
        'email' => 'Public email',
        'years' => 'Years',
        'supervisor' => 'Supervisor',
    ];
}

function cic_student_admin_detail($record, $field)
{
    if ($field === 'supervisor') {
        $faculty = !empty($record['faculty_id']) ? get_userdata($record['faculty_id']) : false;
        return $faculty && in_array('faculty', $faculty->roles, true) ? $faculty->display_name : '';
    }
    if ($field === 'status') {
        return $record['status'] ?: 'Current student';
    }
    return $record[$field] ?? '';
}

add_filter('manage_cic_student_posts_columns', function ($columns) {
    $date = $columns['date'] ?? 'Date';
    unset($columns['date']);
    $columns['title'] = 'Student name';
    foreach (cic_student_admin_detail_columns() as $field => $label) {
        $columns['cic_student_' . $field] = $label;
    }
    $columns['date'] = $date;
    return $columns;
});

add_action(
    'manage_cic_student_posts_custom_column',
    function ($column, $post_id) {
        if (strpos($column, 'cic_student_') !== 0) {
            return;
        }
        $details = cic_student_fields((array) get_post_meta($post_id, 'cic_student_details', true));
        $details['status'] = $details['is_alumni'] ? 'Former Student' : '';
        $details['years'] = $details['is_alumni'] ? cic_alumni_years($details) : '';
        $details['faculty_id'] = get_post_field('post_author', $post_id);
        $value = cic_student_admin_detail($details, substr($column, strlen('cic_student_')));
        echo esc_html($value !== '' ? $value : '—');
    },
    10,
    2,
);

add_action('admin_menu', function () {
    add_submenu_page(
        'edit.php?post_type=cic_student',
        'Students Directory Roster',
        'Directory Roster',
        'manage_options',
        'cic-student-roster',
        'cic_render_student_roster',
    );
    add_submenu_page(
        'edit.php?post_type=cic_alumni',
        'Alumni Directory Roster',
        'Directory Roster',
        'manage_options',
        'cic-alumni-roster',
        'cic_render_alumni_roster',
    );
});

add_action('load-edit.php', function () {
    $type = $_GET['post_type'] ?? '';
    if (
        !current_user_can('manage_options') ||
        ($_SERVER['REQUEST_METHOD'] ?? '') !== 'GET' ||
        count($_GET) !== 1 ||
        !in_array($type, ['cic_student', 'cic_alumni'], true)
    ) {
        return;
    }
    $page = $type === 'cic_alumni' ? 'cic-alumni-roster' : 'cic-student-roster';
    wp_safe_redirect(admin_url('edit.php?post_type=' . $type . '&page=' . $page));
    exit();
});

foreach (
    ['cic_student' => 'cic-student-roster', 'cic_alumni' => 'cic-alumni-roster']
    as $type => $page
) {
    add_filter('views_edit-' . $type, static function ($views) use ($type, $page) {
        if (current_user_can('manage_options')) {
            $url = admin_url('edit.php?post_type=' . $type . '&page=' . $page);
            $views['directory_roster'] = '<a href="' . esc_url($url) . '">Directory Roster</a>';
        }
        return $views;
    });
}

function cic_render_alumni_roster()
{
    cic_render_student_roster(true);
}

function cic_render_student_roster($alumni = false)
{
    if (!current_user_can('manage_options')) {
        wp_die('You are not allowed to view this roster.', '', ['response' => 403]);
    }
    $type = $alumni ? 'cic_alumni' : 'cic_student';
    $page = $alumni ? 'cic-alumni-roster' : 'cic-student-roster';
    $title = $alumni ? 'Alumni Directory Roster' : 'Students Directory Roster';
    $columns = cic_student_admin_detail_columns();
    if ($alumni) {
        $categories = cic_directory_types()['cic_alumni']['fields']['category'][2];
        $statuses = ['' => 'All categories'] + $categories;
        $columns['status'] = 'Category';
        $columns['degree'] = 'Degree / role';
        $records = array_map(static function ($record) use ($categories) {
            $data = $record['data'];
            $category = $data['category'] ?? '';
            return [
                'name' => $record['name'],
                'post_id' => $record['post_id'],
                'faculty_id' => $record['faculty_id'] ?? 0,
                'degree' => $data['programme_role'] ?? '',
                'status' => $categories[$category] ?? 'Alumni',
                'filter_status' => $category,
                'years' => cic_alumni_years($data),
                'email' => $data['email'] ?? '',
                'research' => $data['research'] ?? '',
            ];
        }, cic_alumni_directory_records());
        usort($records, static function ($left, $right) {
            return strnatcasecmp($left['name'], $right['name']);
        });
    } else {
        $statuses = ['' => 'All statuses', 'current' => 'Current students', 'alumni' => 'Alumni'];
        $records = cic_student_directory_records();
    }

    $status = is_string($_GET['student_status'] ?? null)
        ? sanitize_key(wp_unslash($_GET['student_status']))
        : '';
    $search = is_string($_GET['roster_search'] ?? null)
        ? sanitize_text_field(wp_unslash($_GET['roster_search']))
        : '';
    if (!isset($statuses[$status])) {
        $status = '';
    }
    if ($status !== '' || $search !== '') {
        $records = array_filter($records, static function ($record) use ($status, $search) {
            $category =
                $record['filter_status'] ??
                ($record['status'] === 'Former Student' ? 'alumni' : 'current');
            return ($status === '' || $category === $status) &&
                ($search === '' || mb_stripos($record['name'], $search) !== false);
        });
    }
    ?>
    <div class="wrap">
        <h1 class="wp-heading-inline"><?php echo esc_html($title); ?></h1>
        <a class="page-title-action" href="<?php echo esc_url(
            admin_url('post-new.php?post_type=' . $type),
        ); ?>"><?php echo $alumni ? 'Add Alumni record' : 'Add Student'; ?></a>
        <a class="page-title-action" href="<?php echo esc_url(
            admin_url('edit.php?post_type=' . $type . '&cic_records=1'),
        ); ?>">Manage WordPress records</a>
        <hr class="wp-header-end">
        <form method="get" action="<?php echo esc_url(admin_url('edit.php')); ?>">
            <input type="hidden" name="post_type" value="<?php echo esc_attr($type); ?>">
            <input type="hidden" name="page" value="<?php echo esc_attr($page); ?>">
            <label for="cic-roster-status"><?php echo $alumni
                ? 'Category'
                : 'Student status'; ?></label>
            <select id="cic-roster-status" name="student_status">
                <?php foreach ($statuses as $key => $label): ?>
                    <option value="<?php echo esc_attr($key); ?>"<?php selected(
    $status,
    $key,
); ?>><?php echo esc_html($label); ?></option>
                <?php endforeach; ?>
            </select>
            <label for="cic-roster-search" class="screen-reader-text">Search by name</label>
            <input id="cic-roster-search" type="search" name="roster_search" placeholder="Search by name" value="<?php echo esc_attr(
                $search,
            ); ?>">
            <button type="submit" class="button">Filter</button>
        </form>
        <p><?php echo esc_html(sprintf('%s people', number_format_i18n(count($records)))); ?></p>
        <table class="widefat striped">
            <thead><tr>
                <th scope="col">Name</th>
                <?php foreach ($columns as $label): ?><th scope="col"><?php echo esc_html(
    $label,
); ?></th><?php endforeach; ?>
            </tr></thead>
            <tbody>
                <?php foreach ($records as $record):

                    $edit = !empty($record['post_id'])
                        ? get_edit_post_link($record['post_id'], 'raw')
                        : '';
                    if (
                        !$edit &&
                        empty($record['post_id']) &&
                        !empty($record['faculty_id']) &&
                        current_user_can('edit_user', $record['faculty_id'])
                    ) {
                        $edit = get_edit_user_link($record['faculty_id']) . '#research';
                    }
                    ?>
                    <tr>
                        <th scope="row">
                            <?php if ($edit): ?><a href="<?php echo esc_url(
    $edit,
); ?>"><?php echo esc_html($record['name']); ?></a>
                            <?php else:echo esc_html($record['name']);endif; ?>
                        </th>
                        <?php foreach ($columns as $field => $label):
                            $value = cic_student_admin_detail($record, $field); ?>
                            <td><?php echo esc_html($value !== '' ? $value : '—'); ?></td>
                        <?php
                        endforeach; ?>
                    </tr>
                <?php
                endforeach; ?>
                <?php if (!$records): ?><tr><td colspan="<?php echo count($columns) +
    1; ?>">No records match these filters.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <?php
}
