<?php

if (!defined('ABSPATH')) {
    exit();
}

function cic_faculty_research_statement($id)
{
    return get_user_meta($id, 'faculty_research_statement', true) ?:
        get_user_meta($id, 'erp_research_statement', true);
}

function cic_faculty_erp_list_fields()
{
    return [
        'research_areas' => 'Imported research areas',
        'selected_publications' => 'Selected publications',
        'current_projects' => 'Current projects',
        'completed_projects' => 'Completed projects',
    ];
}

function cic_faculty_erp_editor_data($id)
{
    $data = [];
    foreach (cic_faculty_erp_list_fields() as $key => $label) {
        $data[$key] = implode(
            "\n",
            array_filter((array) get_user_meta($id, 'erp_' . $key, true), 'is_string'),
        );
    }
    $data['students'] = array_values(
        array_filter((array) get_user_meta($id, 'faculty_students', true), static function (
            $student,
        ) {
            return is_array($student) && !empty($student['name']);
        }),
    );
    return $data;
}

function cic_faculty_erp_revision($id, $data)
{
    return hash(
        'sha256',
        serialize([
            $data,
            cic_faculty_research_statement($id),
            get_user_meta($id, 'erp_last_fetched', true),
        ]),
    );
}

function cic_faculty_erp_editor_input($json, $allow_incomplete = false)
{
    if (!is_string($json) || strlen($json) > 1500000) {
        return null;
    }
    $data = json_decode($json, true);
    if (
        !is_array($data) ||
        !is_array($data['students'] ?? null) ||
        count($data['students']) > 200
    ) {
        return null;
    }
    foreach (cic_faculty_erp_list_fields() as $key => $label) {
        if (!is_string($data[$key] ?? null)) {
            return null;
        }
        $data[$key] = sanitize_textarea_field($data[$key]);
    }
    foreach ($data['students'] as &$student) {
        if (!is_array($student)) {
            return null;
        }
        $clean = [];
        foreach (['name', 'programme', 'research', 'thesis', 'year'] as $key) {
            if (!is_string($student[$key] ?? null)) {
                return null;
            }
            $clean[$key] = sanitize_text_field($student[$key]);
        }
        if ($clean['name'] === '' && !$allow_incomplete) {
            return null;
        }
        $clean['email'] =
            is_string($student['email'] ?? null) && is_email($student['email'])
                ? $student['email']
                : '';
        $clean['is_alumni'] = !empty($student['is_alumni']);
        $clean['source'] = 'erp';
        $student = $clean;
    }
    unset($student);
    return $data;
}

function cic_validate_faculty_import_fields($errors, $id, $fields)
{
    $revision = $fields['cic_erp_revision'] ?? null;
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
            'The imported research changed since this page was opened. Reload the page before saving.',
        );
    }
    $edits = $fields['cic_erp_edits'] ?? '';
    if ($edits !== '' && !cic_faculty_erp_editor_input(wp_unslash($edits))) {
        $errors->add(
            'cic_erp_invalid',
            'Each imported student needs a name. Check the imported records before saving.',
        );
    }
}

function cic_save_faculty_import_fields($user_id, $fields)
{
    if (is_string($fields['faculty_research_statement'] ?? null)) {
        $statement = sanitize_textarea_field(wp_unslash($fields['faculty_research_statement']));
        if (
            $statement !==
                sanitize_textarea_field(get_user_meta($user_id, 'erp_research_statement', true)) ||
            metadata_exists('user', $user_id, 'faculty_research_statement')
        ) {
            update_user_meta($user_id, 'faculty_research_statement', wp_slash($statement));
        }
    }
    $import = cic_faculty_erp_editor_input(wp_unslash($fields['cic_erp_edits'] ?? ''));
    if ($import) {
        foreach (cic_faculty_erp_list_fields() as $key => $label) {
            $items = array_values(
                array_filter(array_map('trim', explode("\n", $import[$key])), 'strlen'),
            );
            update_user_meta($user_id, 'erp_' . $key, wp_slash($items));
        }
        update_user_meta($user_id, 'faculty_students', wp_slash($import['students']));
    }
    if (is_string($fields['iitkgp_profile_url'] ?? null)) {
        update_user_meta(
            $user_id,
            'iitkgp_profile_url',
            esc_url_raw(wp_unslash($fields['iitkgp_profile_url'])),
        );
    }
}
