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
