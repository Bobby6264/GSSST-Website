<?php
/** Research student records and the public People directory. */
if (!defined('ABSPATH')) exit;

add_action('init', function () {
    register_post_type('cic_student', array(
        'labels' => array(
            'name' => 'Students',
            'singular_name' => 'Student',
            'add_new' => 'Add Student',
            'add_new_item' => 'Add Student',
            'edit_item' => 'Edit Student',
        ),
        'public' => false,
        'show_ui' => true,
        'menu_icon' => 'dashicons-welcome-learn-more',
        'capability_type' => array('cic_student', 'cic_students'),
        'map_meta_cap' => true,
        'supports' => array('title', 'thumbnail'),
    ));
}, 15);

add_action('init', function () {
    if (get_option('cic_student_permissions_v1')) return;
    $faculty = get_role('faculty');
    $admin = get_role('administrator');
    if (!$faculty || !$admin) return;
    $own = array('edit_cic_students', 'edit_published_cic_students', 'publish_cic_students', 'delete_cic_students', 'delete_published_cic_students');
    foreach ($own as $cap) $faculty->add_cap($cap);
    foreach (array_merge($own, array('edit_others_cic_students', 'delete_others_cic_students', 'read_private_cic_students', 'edit_private_cic_students', 'delete_private_cic_students')) as $cap) {
        $admin->add_cap($cap);
    }
    update_option('cic_student_permissions_v1', 1);
}, 25);

function cic_ensure_students_page() {
    if (!current_user_can('manage_options') || get_page_by_path('students')) return;
    wp_insert_post(array(
        'post_type' => 'page',
        'post_title' => 'Students',
        'post_name' => 'students',
        'post_status' => 'publish',
        'page_template' => 'page-students.php',
        'comment_status' => 'closed',
        'ping_status' => 'closed',
    ));
}

add_action('pre_get_posts', function ($query) {
    if (is_admin() && $query->is_main_query() && $query->get('post_type') === 'cic_student' && !current_user_can('edit_others_cic_students')) {
        $query->set('author', get_current_user_id());
    }
});

add_filter('enter_title_here', function ($placeholder, $post) {
    return $post->post_type === 'cic_student' ? 'Full name' : $placeholder;
}, 10, 2);

function cic_student_fields($data) {
    $email = is_string($data['email'] ?? null) ? trim($data['email']) : '';
    return array(
        'degree' => sanitize_text_field($data['degree'] ?? ''),
        'research' => sanitize_text_field($data['research'] ?? ''),
        'email' => is_email($email) ? $email : '',
    );
}

add_action('add_meta_boxes_cic_student', function ($post) {
    add_meta_box('cic_student_details', 'Student details', function ($post) {
        $details = cic_student_fields((array) get_post_meta($post->ID, 'cic_student_details', true));
        wp_nonce_field('cic_student_details', 'cic_student_nonce');
        ?>
        <p><label for="cic_student_degree">Degree (required)</label><br>
            <input class="regular-text" id="cic_student_degree" name="cic_student[degree]" required value="<?php echo esc_attr($details['degree']); ?>"></p>
        <p><label for="cic_student_research">Area of research</label><br>
            <input class="large-text" id="cic_student_research" name="cic_student[research]" required value="<?php echo esc_attr($details['research']); ?>"></p>
        <p><label for="cic_student_email">Public email address</label><br>
            <input type="email" class="regular-text" id="cic_student_email" name="cic_student[email]" required value="<?php echo esc_attr($details['email']); ?>"></p>
        <?php if (current_user_can('manage_options')) : ?>
            <?php $requested = isset($_GET['cic_faculty_owner']) && is_string($_GET['cic_faculty_owner']) ? absint($_GET['cic_faculty_owner']) : 0; ?>
            <p><label for="cic_student_supervisor">Faculty supervisor</label><br>
                <select id="cic_student_supervisor" name="cic_student_supervisor">
                    <option value="0">Department roster</option>
                    <?php foreach (get_users(array('role' => 'faculty', 'orderby' => 'display_name')) as $faculty) : ?>
                        <option value="<?php echo esc_attr($faculty->ID); ?>" <?php selected($requested ?: $post->post_author, $faculty->ID); ?>><?php echo esc_html($faculty->display_name); ?></option>
                    <?php endforeach; ?>
                </select></p>
        <?php endif; ?>
        <?php
    }, 'cic_student', 'normal', 'high');
});

function cic_student_form_details($id) {
    if (!$id || !current_user_can('edit_post', $id) || !isset($_POST['cic_student_nonce'], $_POST['cic_student'])
        || !is_string($_POST['cic_student_nonce']) || !is_array($_POST['cic_student'])
        || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['cic_student_nonce'])), 'cic_student_details')) return null;
    return cic_student_fields(wp_unslash($_POST['cic_student']));
}

add_filter('wp_insert_post_data', function ($data, $postarr) {
    if ($data['post_type'] !== 'cic_student' || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return $data;
    $id = absint($postarr['ID'] ?? 0);
    $details = cic_student_form_details($id);
    if ($details === null) return $data;

    if (sanitize_text_field(wp_unslash($data['post_title'])) === '' || in_array('', $details, true)) {
        wp_die('Enter the student’s full name, degree, research area and a valid public email address.', 'Student details required', array('response' => 422, 'back_link' => true));
    }
    if (!current_user_can('edit_others_cic_students')) {
        $data['post_author'] = get_current_user_id();
    } elseif (current_user_can('manage_options') && isset($_POST['cic_student_supervisor']) && is_string($_POST['cic_student_supervisor'])) {
        $supervisor_id = absint($_POST['cic_student_supervisor']);
        $supervisor = $supervisor_id ? get_userdata($supervisor_id) : null;
        if ($supervisor_id && (!$supervisor || !in_array('faculty', $supervisor->roles, true))) {
            wp_die('Select a faculty supervisor or the department roster.', 'Invalid supervisor', array('response' => 422, 'back_link' => true));
        }
        $data['post_author'] = $supervisor_id ?: get_current_user_id();
    }
    return $data;
}, 10, 2);

add_action('save_post_cic_student', function ($id) {
    if (wp_is_post_autosave($id) || wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)) return;
    $details = cic_student_form_details($id);
    if ($details !== null) update_post_meta($id, 'cic_student_details', wp_slash($details));
});

function cic_student_degree_key($degree) {
    return mb_strtolower(preg_replace('/[.\s]+/u', '', trim($degree)));
}

function cic_student_identity($name, $degree) {
    $normalized_name = preg_replace('/\s+/u', ' ', trim($name));
    return mb_strtolower($normalized_name) . '|' . cic_student_degree_key($degree);
}

/** Read the same saved institute lists as the public faculty profiles. */
function cic_department_imported_students($alumni_only = false) {
    $records = array();
    foreach (cic_get_faculty_users() as $faculty) {
        foreach (cic_faculty_imported_students($faculty->ID) as $student) {
            $alumni = !empty($student['is_alumni']);
            if ($alumni_only && !$alumni) continue;
            $degree = cic_erp_student_field($student['programme'] ?? '');
            $key = cic_student_identity($student['name'], $degree) . '|' . (int) $alumni;
            $year = $alumni ? cic_erp_student_field($student['year'] ?? '') : '';
            if (isset($records[$key])) {
                if ($records[$key]['research'] === '') $records[$key]['research'] = $student['research'];
                if ($records[$key]['years'] === '') $records[$key]['years'] = $year;
                continue;
            }
            $records[$key] = array(
                'name' => $student['name'],
                'degree' => $degree,
                'research' => $student['research'],
                'email' => '',
                'status' => $alumni ? 'Former Student' : '',
                'years' => $year,
                'photo_id' => 0,
                'photo_frame' => array(),
            );
        }
    }
    return $records;
}

function cic_student_directory_records() {
    $students = get_posts(array(
        'post_type' => 'cic_student',
        'post_status' => 'publish',
        'numberposts' => -1,
        'has_password' => false,
        'orderby' => 'ID',
        'order' => 'ASC',
    ));
    $records = array();
    foreach ($students as $student) {
        $details = cic_student_fields((array) get_post_meta($student->ID, 'cic_student_details', true));
        $key = cic_student_identity($student->post_title, $details['degree']) . '|0';
        $photo_id = get_post_thumbnail_id($student);
        if (!isset($records[$key]) || !get_post_meta($student->ID, '_cic_institute_student_key', true)) {
            $records[$key] = array_merge($details, array('name' => $student->post_title, 'status' => '', 'years' => '', 'photo_id' => $photo_id, 'photo_frame' => cic_person_photo_frame($student->ID, $photo_id)));
        }
    }
    $alumni = get_posts(array('post_type' => 'cic_alumni', 'post_status' => 'publish', 'numberposts' => -1, 'has_password' => false));
    $alumni_names_without_degree = array();
    foreach ($alumni as $person) {
        $details = (array) get_post_meta($person->ID, 'cic_directory_record', true);
        if (($details['category'] ?? '') !== 'students') continue;
        $programme = trim($details['programme_role'] ?? '');
        $programme = strcasecmp($programme, 'Former Student') === 0 ? '' : $programme;
        $photo_id = get_post_thumbnail_id($person);
        $key = cic_student_identity($person->post_title, $programme) . '|1';
        if ($programme === '') $alumni_names_without_degree[cic_student_identity($person->post_title, '')] = true;
        $records[$key] = array(
            'name' => $person->post_title,
            'degree' => $programme,
            'research' => '',
            'email' => cic_student_fields($details)['email'],
            'status' => 'Former Student',
            'years' => cic_alumni_years($details),
            'photo_id' => $photo_id,
            'photo_frame' => cic_person_photo_frame($person->ID, $photo_id),
        );
    }
    foreach (cic_department_imported_students() as $key => $record) {
        if ($record['status'] !== '' && isset($alumni_names_without_degree[cic_student_identity($record['name'], '')])) continue;
        if (!isset($records[$key])) $records[$key] = $record;
    }
    usort($records, static function ($left, $right) {
        return strnatcasecmp($left['name'], $right['name']) ?: strcmp($left['status'], $right['status']);
    });
    return $records;
}

/** Merge owned, published records into the matching faculty profile. */
function cic_supervised_students($faculty_id, $imported) {
    $records = get_posts(array(
        'post_type' => 'cic_student',
        'post_status' => 'publish',
        'has_password' => false,
        'author' => $faculty_id,
        'numberposts' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ));
    $students = array();
    foreach ($imported as $student) {
        $key = cic_student_identity($student['name'], $student['programme'] ?? '') . '|' . (int) !empty($student['is_alumni']);
        $students[$key] = $student;
    }
    foreach ($records as $record) {
        $details = cic_student_fields((array) get_post_meta($record->ID, 'cic_student_details', true));
        $key = cic_student_identity($record->post_title, $details['degree']) . '|0';
        $photo_id = get_post_thumbnail_id($record);
        $students[$key] = array_merge($students[$key] ?? array('thesis' => ''), array(
            'id' => $record->ID,
            'name' => $record->post_title,
            'programme' => $details['degree'],
            'research' => $details['research'],
            'email' => $details['email'],
            'photo_id' => $photo_id,
            'photo_frame' => cic_person_photo_frame($record->ID, $photo_id),
        ));
    }
    return array_values($students);
}
