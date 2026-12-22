<?php

if (!defined('ABSPATH')) {
    exit();
}

function cic_faculty_institute_source_url($url)
{
    $parts = wp_parse_url($url);
    $host = isset($parts['host']) ? strtolower($parts['host']) : '';
    $path = isset($parts['path']) ? $parts['path'] : '';
    if (
        !$url ||
        !in_array($host, ['iitkgp.ac.in', 'www.iitkgp.ac.in'], true) ||
        ($parts['scheme'] ?? '') !== 'https' ||
        isset($parts['user']) ||
        isset($parts['pass']) ||
        (isset($parts['port']) && (int) $parts['port'] !== 443) ||
        isset($parts['query']) ||
        isset($parts['fragment']) ||
        !preg_match(
            '~^/department/[A-Za-z0-9_-]+/faculty/[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*/?$~',
            $path,
        )
    ) {
        return '';
    }
    // The institute serves faculty profiles with a TLS certificate for its www hostname.
    return 'https://www.iitkgp.ac.in' . $path;
}

/** Import research data from a public IIT Kharagpur faculty profile. */
function cic_preview_erp_profile()
{
    if (
        !is_string($_POST['nonce'] ?? null) ||
        !check_ajax_referer('cic_preview_erp_profile', 'nonce', false)
    ) {
        wp_send_json_error(
            ['message' => 'Security verification failed. Refresh and try again.'],
            403,
        );
    }
    $section = is_string($_POST['section'] ?? 'research') ? $_POST['section'] ?? 'research' : '';
    if (!in_array($section, ['profile', 'research', 'current_students', 'alumni_students'], true)) {
        wp_send_json_error(['message' => 'Choose a section to fetch.'], 400);
    }
    $submitted_id = $_POST['user_id'] ?? '';
    $user_id = is_string($submitted_id) && ctype_digit($submitted_id) ? absint($submitted_id) : 0;
    $faculty_user =
        $user_id && current_user_can('edit_user', $user_id) ? get_userdata($user_id) : false;
    if (!$faculty_user || !in_array('faculty', (array) $faculty_user->roles, true)) {
        wp_send_json_error(['message' => 'You cannot update this faculty profile.'], 403);
    }
    $url = is_string($_POST['url'] ?? null) ? esc_url_raw(wp_unslash($_POST['url'])) : '';
    $url = cic_faculty_institute_source_url($url);
    if (!$url) {
        wp_send_json_error(['message' => 'Enter an HTTPS IIT Kharagpur faculty profile URL.'], 400);
    }
    $request_args = [
        'timeout' => 20,
        // The URL is restricted to the IIT Kharagpur faculty endpoint above.
        // Do not let that endpoint redirect requests to another host.
        'redirection' => 0,
        'limit_response_size' => 1500000,
        'user-agent' => 'Mozilla/5.0 (compatible; GSSST-Faculty-Profile/1.0)',
        'headers' => ['Accept' => 'text/html,application/xhtml+xml'],
    ];
    $response = wp_remote_get($url, $request_args);
    // The institute host sometimes drops the first connection; a second request succeeds.
    if (
        is_wp_error($response) &&
        in_array(
            $response->get_error_code(),
            ['http_request_failed', 'http_request_not_executed'],
            true,
        )
    ) {
        $response = wp_remote_get($url, $request_args);
    }
    if (is_wp_error($response)) {
        wp_send_json_error(['message' => 'Request failed: ' . $response->get_error_message()], 502);
    }
    $code = wp_remote_retrieve_response_code($response);
    $html = wp_remote_retrieve_body($response);
    if ($code < 200 || $code >= 300 || !$html) {
        wp_send_json_error(
            ['message' => 'The profile page returned HTTP ' . (int) $code . '.'],
            502,
        );
    }
    $data = cic_erp_parse_profile($html);
    if (is_wp_error($data)) {
        wp_send_json_error(['message' => $data->get_error_message()], 500);
    }
    if ($section === 'profile') {
        if (!$data['profile_details']) {
            wp_send_json_error(
                ['message' => 'No supported personal details were found on this official profile.'],
                422,
            );
        }
        wp_send_json_success(['profile_details' => $data['profile_details']]);
    }
    if ($section === 'research') {
        $found = $data['_found'];
        if (
            !$found['research_areas'] &&
            !$found['research_statement'] &&
            !$found['selected_publications'] &&
            !$found['current_projects'] &&
            !$data['completed_projects']
        ) {
            wp_send_json_error(
                ['message' => 'No research sections were found. Existing data was kept.'],
                422,
            );
        }
        foreach (cic_faculty_erp_list_fields() as $key => $label) {
            update_user_meta($user_id, 'erp_' . $key, wp_slash($data[$key]));
        }
        update_user_meta($user_id, 'erp_research_statement', wp_slash($data['research_statement']));
        delete_user_meta($user_id, 'faculty_research_statement');
    } else {
        if (!$data['_found'][$section]) {
            wp_send_json_error(
                ['message' => 'The requested student list was not found. Existing data was kept.'],
                422,
            );
        }
        $is_alumni = $section === 'alumni_students';
        $previous = cic_faculty_imported_students($user_id);
        $saved_rows = [];
        $students = [];
        foreach ($previous as $student) {
            if (!empty($student['is_alumni']) !== $is_alumni) {
                $students[] = $student;
            } else {
                $saved_rows[
                    cic_student_identity($student['name'], $student['programme'] ?? '')
                ] = $student;
            }
        }
        foreach ($data['students'] as $student) {
            if (!empty($student['is_alumni']) !== $is_alumni) {
                continue;
            }
            $student['source'] = 'erp';
            $saved =
                $saved_rows[cic_student_identity($student['name'], $student['programme'])] ?? [];
            foreach (['email', 'research', 'thesis', 'year'] as $field) {
                if ($student[$field] === '') {
                    $student[$field] = $saved[$field] ?? '';
                }
            }
            $students[] = $student;
        }
        update_user_meta($user_id, 'faculty_students', wp_slash($students));
    }
    update_user_meta($user_id, 'iitkgp_profile_url', $url);
    update_user_meta($user_id, 'erp_last_fetched', current_time('mysql'));
    $data['final_url'] = $url;
    unset($data['_found']);
    wp_send_json_success($data);
}
add_action('wp_ajax_cic_preview_erp_profile', 'cic_preview_erp_profile');
