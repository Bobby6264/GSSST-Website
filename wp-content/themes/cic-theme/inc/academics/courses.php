<?php
/** Structured course records. Each faculty member owns their own WordPress record. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_course_semesters()
{
    return ['Spring', 'Autumn'];
}

/** Scope the Courses list and its status totals to the same faculty assignment. */
add_action('current_screen', function ($screen) {
    if ($screen->id !== 'edit-cic_course' || current_user_can('edit_others_cic_courses')) {
        return;
    }

    $faculty_id = get_current_user_id();
    add_action('pre_get_posts', static function ($query) use ($faculty_id) {
        if (!$query->is_main_query() || $query->get('post_type') !== 'cic_course') {
            return;
        }
        $query->set('author', $faculty_id);
        $query->set('author_name', '');
        $query->set('author__in', [$faculty_id]);
        $query->set('author__not_in', []);
    });

    add_filter(
        'wp_count_posts',
        static function ($counts, $type) use ($faculty_id) {
            if ($type !== 'cic_course') {
                return $counts;
            }

            global $wpdb;
            $scoped = (object) array_fill_keys(get_post_stati(), 0);
            $rows = $wpdb->get_results(
                $wpdb->prepare(
                    "SELECT post_status, COUNT(*) AS total FROM {$wpdb->posts}
             WHERE post_type = %s AND post_author = %d GROUP BY post_status",
                    $type,
                    $faculty_id,
                ),
            );
            foreach ($rows as $row) {
                $scoped->{$row->post_status} = (int) $row->total;
            }
            return $scoped;
        },
        10,
        2,
    );
});

add_filter(
    'enter_title_here',
    function ($placeholder, $post) {
        return $post->post_type === 'cic_course' ? 'Course name' : $placeholder;
    },
    10,
    2,
);

add_action('add_meta_boxes_cic_course', function () {
    add_meta_box(
        'cic_course_details',
        'Course details',
        'cic_course_form',
        'cic_course',
        'normal',
        'high',
    );
});

function cic_course_form($post)
{
    $data = (array) get_post_meta($post->ID, 'cic_record', true);
    $owner_id = (int) $post->post_author;
    wp_nonce_field('cic_course_' . $post->ID, 'cic_course_nonce');
    ?>
    <fieldset>
        <legend><strong>Semester and year of start</strong></legend>
        <p>
            <label>Semester
                <select name="cic_course_semester" required>
                    <option value="">Select semester</option>
                    <?php foreach (cic_course_semesters() as $semester): ?>
                        <option value="<?php echo esc_attr($semester); ?>" <?php selected(
    strtolower($semester),
    strtolower($data['semester'] ?? ''),
); ?>><?php echo esc_html($semester); ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label>Year <input type="text" inputmode="numeric" pattern="[1-9][0-9]{3}" name="cic_course_year" value="<?php echo esc_attr(
                $data['year'] ?? '',
            ); ?>" required></label>
        </p>
    </fieldset>
    <?php if (current_user_can('edit_others_cic_courses')):
        $faculty = get_users(['role' => 'faculty', 'orderby' => 'display_name']); ?>
        <fieldset>
            <legend><strong>Faculty teaching the course</strong></legend>
            <p>Choose one or more faculty members. Each gets an individual course entry. Existing entries for other faculty can be edited individually from the Courses list.</p>
            <?php foreach ($faculty as $teacher): ?>
                <label><input name="cic_course_teachers[]" type="checkbox" value="<?php echo (int) $teacher->ID; ?>" <?php checked(
    (int) $teacher->ID,
    $owner_id,
); ?>> <?php echo esc_html($teacher->display_name); ?></label><br>
            <?php endforeach; ?>
        </fieldset>
    <?php
    else:
         ?>
        <p><strong>Faculty teaching the course</strong><br><?php echo esc_html(
            get_the_author_meta('display_name', $owner_id ?: get_current_user_id()),
        ); ?></p>
    <?php
    endif;
}

function cic_course_is_form_save($id)
{
    return $id &&
        !(defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) &&
        is_string($_POST['cic_course_nonce'] ?? null) &&
        wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['cic_course_nonce'])),
            'cic_course_' . $id,
        ) &&
        current_user_can('edit_post', $id);
}

function cic_course_selected_teachers()
{
    if (
        !current_user_can('edit_others_cic_courses') ||
        !is_array($_POST['cic_course_teachers'] ?? null)
    ) {
        return [];
    }
    $ids = array_filter(wp_unslash($_POST['cic_course_teachers']), static function ($id) {
        return is_string($id) && ctype_digit($id);
    });
    return array_values(
        array_filter(array_unique(array_map('absint', $ids)), static function ($id) {
            $user = get_userdata($id);
            return $user && in_array('faculty', $user->roles, true);
        }),
    );
}

function cic_course_start_term()
{
    $term = [];
    foreach (['semester', 'year'] as $field) {
        $value = $_POST['cic_course_' . $field] ?? '';
        $term[$field] = is_string($value) ? sanitize_text_field(wp_unslash($value)) : '';
    }
    return $term;
}

add_filter(
    'wp_insert_post_data',
    function ($data, $postarr) {
        $id = (int) ($postarr['ID'] ?? 0);
        if ($data['post_type'] !== 'cic_course' || !cic_course_is_form_save($id)) {
            return $data;
        }

        $term = cic_course_start_term();
        if (
            sanitize_text_field(wp_unslash($data['post_title'])) === '' ||
            !in_array($term['semester'], cic_course_semesters(), true) ||
            !preg_match('/^[1-9][0-9]{3}$/D', $term['year'])
        ) {
            wp_die(
                'Enter a course name, semester and four-digit start year.',
                'Course details required',
                ['back_link' => true],
            );
        }
        $teachers = cic_course_selected_teachers();
        $owner_id = (int) get_post_field('post_author', $id);
        if ($teachers) {
            $data['post_author'] = in_array($owner_id, $teachers, true) ? $owner_id : $teachers[0];
        }
        if (!$teachers && current_user_can('edit_others_cic_courses')) {
            wp_die('Choose at least one faculty member for this course.', 'Faculty required', [
                'back_link' => true,
            ]);
        }
        return $data;
    },
    10,
    2,
);

add_action(
    'wp_after_insert_post',
    function ($id, $post, $update, $before) {
        if ($post->post_type !== 'cic_course' || !$before || !cic_course_is_form_save($id)) {
            return;
        }

        $record = array_replace(
            (array) get_post_meta($id, 'cic_record', true),
            cic_course_start_term(),
        );
        update_post_meta($id, 'cic_record', wp_slash($record));

        $teachers = array_diff(cic_course_selected_teachers(), [(int) $post->post_author]);
        if (!$teachers) {
            return;
        }

        $matches = get_posts([
            'post_type' => 'cic_course',
            'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
            'title' => $post->post_title,
            'author__in' => $teachers,
            'numberposts' => -1,
        ]);
        $existing_teachers = [];
        foreach ($matches as $match) {
            $saved = (array) get_post_meta($match->ID, 'cic_record', true);
            if (
                ($saved['semester'] ?? '') === $record['semester'] &&
                ($saved['year'] ?? '') === $record['year']
            ) {
                $existing_teachers[] = (int) $match->post_author;
            }
        }

        foreach (array_diff($teachers, $existing_teachers) as $teacher_id) {
            $result = wp_insert_post(
                wp_slash([
                    'post_type' => 'cic_course',
                    'post_title' => $post->post_title,
                    'post_status' => $post->post_status,
                    'post_date' => $post->post_date,
                    'post_author' => $teacher_id,
                    'meta_input' => ['cic_record' => $record],
                ]),
                true,
            );
            if (is_wp_error($result)) {
                wp_die(
                    'Some course entries could not be saved. Check the Courses list before adding the missing entries.',
                    'Course save incomplete',
                    ['back_link' => true],
                );
            }
        }
    },
    10,
    4,
);

add_filter('manage_cic_course_posts_columns', function ($columns) {
    $columns['cic_course_term'] = 'Start term';
    $columns['cic_course_teacher'] = 'Faculty';
    return $columns;
});

add_action(
    'manage_cic_course_posts_custom_column',
    function ($column, $id) {
        if ($column === 'cic_course_teacher') {
            echo esc_html(
                get_the_author_meta('display_name', (int) get_post_field('post_author', $id)),
            );
        }
        if ($column === 'cic_course_term') {
            $record = (array) get_post_meta($id, 'cic_record', true);
            echo esc_html(trim(($record['semester'] ?? '') . ' ' . ($record['year'] ?? '')));
        }
    },
    10,
    2,
);
