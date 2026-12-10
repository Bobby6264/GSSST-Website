<?php

if (!defined('ABSPATH')) {
    exit();
}

function cic_save_faculty_user_fields($user_id)
{
    if (!current_user_can('edit_user', $user_id)) {
        return;
    }
    $faculty_user = get_userdata($user_id);
    $nonce = $_POST['cic_faculty_nonce'] ?? '';
    if (
        !$faculty_user ||
        !in_array('faculty', (array) $faculty_user->roles, true) ||
        !is_string($nonce) ||
        !wp_verify_nonce(wp_unslash($nonce), 'cic_save_faculty_' . $user_id)
    ) {
        return;
    }
    if (
        !cic_faculty_designation_is_read_only(get_user_meta($user_id, 'designation', true)) &&
        is_string($_POST['designation'] ?? null)
    ) {
        $selected = sanitize_key(wp_unslash($_POST['designation']));
        $choices = cic_editable_faculty_designations();
        if (isset($choices[$selected])) {
            if ($selected === 'head') {
                $faculty_ids = get_users(['role' => 'faculty', 'fields' => 'ID']);
                if ($faculty_ids) {
                    update_meta_cache('user', $faculty_ids);
                }
                foreach ($faculty_ids as $other_id) {
                    if (
                        (int) $other_id !== (int) $user_id &&
                        cic_faculty_designation_key(
                            get_user_meta($other_id, 'designation', true),
                        ) === 'head'
                    ) {
                        update_user_meta($other_id, 'designation', $choices['professor']);
                    }
                }
            }
            update_user_meta($user_id, 'designation', $choices[$selected]);
        }
    }
    if (is_string($_POST['department'] ?? null)) {
        update_user_meta(
            $user_id,
            'department',
            sanitize_text_field(wp_unslash($_POST['department'])),
        );
    }
    if (is_string($_POST['phone'] ?? null)) {
        update_user_meta($user_id, 'phone', sanitize_text_field(wp_unslash($_POST['phone'])));
    }
    if (is_string($_POST['office'] ?? null)) {
        update_user_meta($user_id, 'office', sanitize_text_field(wp_unslash($_POST['office'])));
    }
    $area_ids = cic_faculty_validate_research_area_ids(
        $_POST['cic_research_area_ids'] ?? null,
        cic_faculty_research_area_choices(),
    );
    if ($area_ids) {
        update_user_meta($user_id, 'cic_research_area_ids', $area_ids);
    }
    if (is_string($_POST['faculty_research_statement'] ?? null)) {
        $statement = sanitize_textarea_field(wp_unslash($_POST['faculty_research_statement']));
        if (
            $statement !==
                sanitize_textarea_field(get_user_meta($user_id, 'erp_research_statement', true)) ||
            metadata_exists('user', $user_id, 'faculty_research_statement')
        ) {
            update_user_meta($user_id, 'faculty_research_statement', wp_slash($statement));
        }
    }
    $import = cic_faculty_erp_editor_input(wp_unslash($_POST['cic_erp_edits'] ?? ''));
    if ($import) {
        foreach (cic_faculty_erp_list_fields() as $key => $label) {
            $items = array_values(
                array_filter(array_map('trim', explode("\n", $import[$key])), 'strlen'),
            );
            update_user_meta($user_id, 'erp_' . $key, wp_slash($items));
        }
        update_user_meta($user_id, 'faculty_students', wp_slash($import['students']));
    }
    if (is_string($_POST['education'] ?? null)) {
        update_user_meta(
            $user_id,
            'education',
            sanitize_text_field(wp_unslash($_POST['education'])),
        );
    }
    if (is_string($_POST['website_url'] ?? null)) {
        update_user_meta($user_id, 'website_url', esc_url_raw(wp_unslash($_POST['website_url'])));
    }
    if (($_POST['cic_profile_courses_present'] ?? '') === '1') {
        $courses = cic_faculty_profile_courses(wp_unslash($_POST['cic_profile_courses'] ?? []));
        foreach ($courses as &$course) {
            $course['url'] = esc_url_raw($course['url'], ['http', 'https']);
        }
        unset($course);
        update_user_meta($user_id, 'cic_profile_courses', wp_slash($courses));
    }
    if (is_string($_POST['faculty_photo'] ?? null)) {
        $photo = wp_unslash($_POST['faculty_photo']);
        $attachment_id = ctype_digit($photo) ? absint($photo) : 0;
        if (
            $photo === '' ||
            $photo === get_user_meta($user_id, 'faculty_photo', true) ||
            ($attachment_id &&
                wp_attachment_is_image($attachment_id) &&
                current_user_can('edit_post', $attachment_id))
        ) {
            update_user_meta($user_id, 'faculty_photo', $photo);
            if (isset($_POST['faculty_photo_frame'])) {
                $frame = cic_submitted_image_frame($_POST['faculty_photo_frame']);
                if ($photo !== '' && $frame) {
                    update_user_meta($user_id, 'faculty_photo_frame', [
                        'image' => $photo,
                        'frame' => $frame,
                    ]);
                } else {
                    delete_user_meta($user_id, 'faculty_photo_frame');
                }
            }
        }
    }
    if (isset($_POST['faculty_cover_images']) && is_string($_POST['faculty_cover_images'])) {
        $existing = cic_faculty_cover_ids($user_id);
        $submitted = wp_unslash($_POST['faculty_cover_images']);
        $allowed = cic_faculty_allowed_cover_ids($submitted, $existing);
        if ($submitted === '' || $allowed) {
            update_user_meta($user_id, 'faculty_cover_images', $allowed);
            $frames = array_intersect_key(
                (array) get_user_meta($user_id, 'faculty_cover_frames', true),
                array_flip($allowed),
            );
            foreach ($allowed as $id) {
                if (!isset($_POST['faculty_cover_frames'][$id])) {
                    continue;
                }
                $frame = cic_submitted_image_frame($_POST['faculty_cover_frames'][$id]);
                if ($frame) {
                    $frames[$id] = $frame;
                } else {
                    unset($frames[$id]);
                }
            }
            update_user_meta($user_id, 'faculty_cover_frames', $frames);
        }
    }
    if (
        ($_POST['cic_social_links_present'] ?? '') === '1' &&
        is_array($_POST['cic_social_links'] ?? [])
    ) {
        $posted_links = wp_unslash($_POST['cic_social_links'] ?? []);
        update_user_meta($user_id, 'faculty_social_links', cic_clean_social_links($posted_links));
    }
    if (is_string($_POST['iitkgp_profile_url'] ?? null)) {
        update_user_meta(
            $user_id,
            'iitkgp_profile_url',
            esc_url_raw(wp_unslash($_POST['iitkgp_profile_url'])),
        );
    }
}
add_action('profile_update', 'cic_save_faculty_user_fields');

add_action(
    'user_profile_update_errors',
    function ($errors, $update, $user) {
        $id = (int) ($user->ID ?? 0);
        $target = $id ? get_userdata($id) : null;
        $nonce = $_POST['cic_faculty_nonce'] ?? '';
        if (
            !$update ||
            !$target ||
            !in_array('faculty', $target->roles, true) ||
            !current_user_can('edit_user', $id) ||
            !is_string($nonce) ||
            !wp_verify_nonce(wp_unslash($nonce), 'cic_save_faculty_' . $id)
        ) {
            return;
        }
        $missing = [];
        $revision = $_POST['cic_erp_revision'] ?? null;
        if (
            $revision !== null &&
            (!is_string($revision) ||
                !hash_equals(
                    cic_faculty_erp_revision($id, cic_faculty_erp_editor_data($id)),
                    $revision,
                ))
        ) {
            $errors->add(
                'cic_erp_stale',
                'The imported research changed since this page was opened. Reload the profile before saving.',
            );
        }
        $edits = $_POST['cic_erp_edits'] ?? '';
        if ($edits !== '' && !cic_faculty_erp_editor_input(wp_unslash($edits))) {
            $errors->add(
                'cic_erp_invalid',
                'Each imported student needs a name. Check the imported records before saving.',
            );
        }
        if (($_POST['cic_profile_courses_present'] ?? '') === '1') {
            foreach (
                cic_faculty_profile_courses(wp_unslash($_POST['cic_profile_courses'] ?? []))
                as $course
            ) {
                $url = $course['url'];
                if (
                    $course['name'] === '' ||
                    ($url !== '' &&
                        (!preg_match('~^https?://~i', $url) ||
                            !wp_parse_url(esc_url_raw($url, ['http', 'https']), PHP_URL_HOST)))
                ) {
                    $errors->add(
                        'cic_profile_course_invalid',
                        'Enter a course name for each course and use a full HTTP or HTTPS URL if you include a link.',
                    );
                    break;
                }
            }
        }
        $fields = [
            'first_name' => 'First name',
            'last_name' => 'Last name',
            'description' => 'Biographical info',
            'department' => 'Department',
            'office' => 'Office / cabin location',
            'education' => 'Education and degrees',
            'website_url' => 'Personal website URL',
            'iitkgp_profile_url' => 'IIT Kharagpur profile URL',
            'faculty_research_statement' => 'Research statement',
        ];
        $legacy_profile_fields = ['description', 'office', 'education', 'website_url'];
        $admin_editing_faculty =
            current_user_can('manage_options') && get_current_user_id() !== $id;
        foreach ($fields as $field => $label) {
            $value = is_string($_POST[$field] ?? null)
                ? sanitize_text_field(wp_unslash($_POST[$field]))
                : '';
            if (
                $admin_editing_faculty &&
                in_array($field, $legacy_profile_fields, true) &&
                is_string($_POST[$field] ?? null) &&
                trim(wp_unslash($_POST[$field])) === '' &&
                trim((string) get_user_meta($id, $field, true)) === ''
            ) {
                continue;
            }
            if (
                $value === '' ||
                (substr($field, -4) === '_url' &&
                    !wp_parse_url(esc_url_raw($value, ['http', 'https']), PHP_URL_HOST))
            ) {
                $missing[] = $label;
            }
        }
        if (!cic_faculty_designation_is_read_only(get_user_meta($id, 'designation', true))) {
            $designation = is_string($_POST['designation'] ?? null)
                ? sanitize_key(wp_unslash($_POST['designation']))
                : '';
            if (!isset(cic_editable_faculty_designations()[$designation])) {
                $missing[] = 'Academic designation';
            }
        }
        $area_choices = cic_faculty_research_area_choices();
        if (
            $area_choices &&
            !cic_faculty_validate_research_area_ids(
                $_POST['cic_research_area_ids'] ?? null,
                $area_choices,
            )
        ) {
            $missing[] = 'Research areas (select at least one published area)';
        }
        if ($missing) {
            $errors->add(
                'cic_faculty_details_required',
                esc_html(
                    'Complete these profile fields before saving: ' .
                        implode(', ', $missing) .
                        '. Your entries are still in the form.',
                ),
            );
        }
        if (isset($_POST['cic_social_links']) && is_array($_POST['cic_social_links'])) {
            $links = wp_unslash($_POST['cic_social_links']);
            if (count(cic_clean_social_links($links)) !== count($links)) {
                $errors->add(
                    'cic_faculty_social_links',
                    'Complete the platform and URL for each social link, or remove that row.',
                );
            }
        }
    },
    10,
    3,
);
