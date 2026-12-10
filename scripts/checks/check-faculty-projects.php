<?php
/** Disposable project checks against real faculty roles; no users or existing records changed. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require '/var/www/html/wp-load.php';
$users = get_users(['role' => 'faculty', 'number' => 2]);
if (count($users) < 2) {
    throw new RuntimeException('Two faculty accounts are needed for ownership checks.');
}
$admins = get_users(['role' => 'administrator', 'number' => 1]);
$ids = [];
$checks = [];
function cic_project_test_request($method, $path, $data = [])
{
    $request = new WP_REST_Request($method, $path);
    foreach ($data as $key => $value) {
        $request->set_param($key, $value);
    }
    return rest_do_request($request);
}
try {
    wp_set_current_user($users[0]->ID);
    $checks['faculty_can_create'] = current_user_can('publish_cic_projects');
    $r = cic_project_test_request('POST', '/wp/v2/cic_project', [
        'title' => 'Temporary project ownership verification',
        'content' => 'Temporary project description.',
        'status' => 'draft',
    ]);
    $data = $r->get_data();
    if ($r->get_status() !== 201) {
        throw new RuntimeException(json_encode($data));
    }
    $id = $data['id'];
    $ids[] = $id;
    $checks['new_project_owned_by_creator'] =
        (int) get_post_field('post_author', $id) === $users[0]->ID;
    $r = cic_project_test_request('POST', '/wp/v2/cic_project/' . $id, [
        'status' => 'publish',
        'content' => 'Updated project description.',
    ]);
    $checks['owner_can_publish_and_edit'] =
        $r->get_status() === 200 &&
        get_post_field('post_content', $id) === 'Updated project description.';
    $_POST = [
        'cic_academic_nonce' => wp_create_nonce('cic_academic_record'),
        'cic_record' => [
            'status' => 'completed',
            'lead' => 'Spoofed person',
            'url' => 'javascript:alert(1)',
        ],
    ];
    do_action('save_post', $id, get_post($id), true);
    $record = get_post_meta($id, 'cic_record', true);
    $checks['owner_can_complete_project'] = $record['status'] === 'completed';
    $checks['lead_is_creator'] = $record['lead'] === $users[0]->display_name;
    $checks['unsafe_url_rejected'] = $record['url'] === '';
    $_POST = [];
    $r = cic_project_test_request('POST', '/wp/v2/cic_project/' . $id, ['author' => $users[1]->ID]);
    $checks['faculty_cannot_reassign_owner'] =
        $r->get_status() === 403 && (int) get_post_field('post_author', $id) === $users[0]->ID;
    $projects = cic_faculty_project_records($users[0]->ID);
    $checks['project_on_faculty_profile'] = in_array($id, wp_list_pluck($projects, 'ID'), true);
    wp_set_current_user($users[1]->ID);
    $checks['other_faculty_cannot_edit'] = !current_user_can('edit_post', $id);
    $checks['other_faculty_cannot_delete'] = !current_user_can('delete_post', $id);
    $r = cic_project_test_request('POST', '/wp/v2/cic_project/' . $id, [
        'content' => 'Unauthorized change',
    ]);
    $checks['rest_rejects_cross_owner_update'] = $r->get_status() === 403;
    $r = cic_project_test_request('DELETE', '/wp/v2/cic_project/' . $id);
    $checks['rest_rejects_cross_owner_delete'] = $r->get_status() === 403;
    $_POST = [
        'cic_academic_nonce' => wp_create_nonce('cic_academic_record'),
        'cic_record' => ['status' => 'current'],
    ];
    do_action('save_post', $id, get_post($id), true);
    $checks['cross_owner_status_unchanged'] =
        get_post_meta($id, 'cic_record', true)['status'] === 'completed';
    $_POST = [];
    wp_set_current_user($admins[0]->ID);
    $checks['admin_retains_control'] =
        current_user_can('edit_post', $id) && current_user_can('delete_post', $id);
    $r = wp_remote_get('http://127.0.0.1/projects/' . get_post_field('post_name', $id) . '/', [
        'headers' => ['Host' => 'localhost:8000'],
    ]);
    $html = wp_remote_retrieve_body($r);
    $checks['public_description_and_status'] =
        wp_remote_retrieve_response_code($r) === 200 &&
        strpos($html, 'Updated project description.') !== false &&
        strpos($html, 'Completed') !== false;
    $research = wp_remote_get('http://127.0.0.1/research/', [
        'headers' => ['Host' => 'localhost:8000'],
    ]);
    $research_html = wp_remote_retrieve_body($research);
    $checks['completed_project_in_research_cards'] =
        preg_match(
            '/<article[^>]+data-project-status="completed"[^>]+data-project-search="Temporary project ownership verification/',
            $research_html,
        ) === 1;
    wp_set_current_user($users[0]->ID);
    $r = cic_project_test_request('DELETE', '/wp/v2/cic_project/' . $id);
    $checks['owner_can_remove_project'] =
        $r->get_status() === 200 && get_post_status($id) === 'trash';
    wp_set_current_user(0);
    $r = cic_project_test_request('POST', '/wp/v2/cic_project', [
        'title' => 'Unauthorized',
        'status' => 'draft',
    ]);
    $checks['anonymous_cannot_create'] = $r->get_status() === 401;
} finally {
    $_POST = [];
    wp_set_current_user($admins[0]->ID);
    foreach ($ids as $id) {
        wp_delete_post($id, true);
    }
}
foreach ($checks as $name => $ok) {
    echo ($ok ? 'PASS ' : 'FAIL ') . $name . "\n";
}
exit(in_array(false, $checks, true) ? 1 : 0);
