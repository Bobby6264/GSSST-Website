<?php
/** Admin-only, review-before-applying import from IIT Kharagpur's GSSST page. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_institute_sync_preview_key($user_id, $section)
{
    return 'cic_institute_sync_preview_' . absint($user_id) . '_' . $section;
}

function cic_institute_sync_notice($message, $kind = 'success')
{
    set_transient(
        'cic_institute_sync_notice_' . get_current_user_id(),
        ['message' => $message, 'kind' => $kind],
        60,
    );
}

function cic_institute_sync_url($args = [])
{
    return add_query_arg($args, admin_url('admin.php?page=cic-institute-data-sync'));
}

function cic_institute_sync_redirect()
{
    wp_safe_redirect(cic_institute_sync_url());
    exit();
}

function cic_institute_sync_source_url($section)
{
    return get_option(
        'cic_institute_sync_source_' . $section,
        'https://www.iitkgp.ac.in/department/GS',
    );
}

function cic_institute_sync_text($node)
{
    if (!$node) {
        return '';
    }
    $text = html_entity_decode($node->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $text));
}

function cic_institute_sync_read($url)
{
    $args = [
        'timeout' => 25,
        'redirection' => 0,
        'limit_response_size' => 1800000,
        'user-agent' => 'Mozilla/5.0 (compatible; GSSST-Content-Sync/1.0)',
        'headers' => ['Accept' => 'text/html,application/xhtml+xml,application/json'],
    ];
    $response = wp_remote_get($url, $args);
    if (is_wp_error($response) && $response->get_error_code() === 'http_request_failed') {
        $response = wp_remote_get($url, $args);
    }
    if (is_wp_error($response)) {
        return $response;
    }
    $code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    if ($code < 200 || $code >= 300 || !$body) {
        return new WP_Error(
            'cic_institute_http',
            'The IIT Kharagpur page returned HTTP ' . (int) $code . '.',
        );
    }
    return $body;
}

function cic_institute_sync_parse_page($html)
{
    if (!class_exists('DOMDocument')) {
        return new WP_Error(
            'cic_institute_dom',
            'The server needs PHP DOM support to read the institute page.',
        );
    }
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);
    $plain = cic_institute_sync_text($dom->documentElement);
    if (
        stripos($plain, 'G. S. Sanyal School of Telecommunication') === false ||
        stripos($plain, 'About The Department') === false
    ) {
        return new WP_Error(
            'cic_institute_wrong_page',
            'The fetched page does not identify itself as the G.S. Sanyal School of Telecommunication. No site data was changed.',
        );
    }
    $about = $dom->getElementById('more');
    $message = $dom->getElementById('moreHodMsg');
    $head_heading = null;
    foreach ($xpath->query('//h2|//h3|//h4') as $heading) {
        if (strcasecmp(cic_institute_sync_text($heading), 'Message from the Head') === 0) {
            $head_heading = $heading;
            break;
        }
    }
    $head_panel = $head_heading ? $head_heading->parentNode : null;
    $head_name = '';
    $head_email = '';
    $head_profile_url = '';
    if ($head_panel) {
        foreach ($xpath->query('.//a[@href]', $head_panel) as $link) {
            $href = trim($link->getAttribute('href'));
            if (!$head_name && preg_match('~/department/[A-Za-z0-9_-]+/faculty/~', $href)) {
                $head_name = cic_institute_sync_text($link);
                $head_profile_url = esc_url_raw($href);
            }
            if (!$head_email && stripos($href, 'mailto:') === 0) {
                $head_email = sanitize_email(substr($href, 7));
            }
        }
        if (
            !$head_email &&
            preg_match(
                '/[A-Z0-9._%+-]+@gssst\.iitkgp\.ac\.in/i',
                cic_institute_sync_text($head_panel),
                $email_match,
            )
        ) {
            $head_email = sanitize_email($email_match[0]);
        }
    }
    $source_control = $dom->getElementById('show_people_former_staff');
    $handler = $source_control ? $source_control->getAttribute('onchange') : '';
    preg_match(
        "/show_people_former_staff\\('([A-Za-z0-9_-]+)'\\s*,\\s*'([0-9]+)'\\)/",
        $handler,
        $match,
    );
    $about_text = preg_replace('/\s*Read less\s*$/i', '', cic_institute_sync_text($about));
    $message_text = preg_replace('/\s*Read less\s*$/i', '', cic_institute_sync_text($message));
    return [
        'fetched_at' => current_time('mysql'),
        'about_body' => $about_text,
        'head_message' => $message_text,
        'head_name' => $head_name,
        'head_email' => $head_email,
        'head_profile_url' => $head_profile_url,
        'department_code' => $match[1] ?? '',
        'head_id' => $match[2] ?? '',
        'former_faculty' => [],
    ];
}

function cic_institute_sync_parse_former_faculty($html)
{
    if (!class_exists('DOMDocument')) {
        return new WP_Error(
            'cic_institute_dom',
            'The server needs PHP DOM support to read the former-faculty list.',
        );
    }
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><html><body>' . $html . '</body></html>');
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);
    $records = [];
    foreach (
        $xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " stfdetel ")]')
        as $card
    ) {
        $name_node = $xpath
            ->query('.//*[contains(concat(" ", normalize-space(@class), " "), " hndg ")]', $card)
            ->item(0);
        $years_node = $xpath
            ->query('.//*[contains(concat(" ", normalize-space(@class), " "), " tx22 ")]', $card)
            ->item(0);
        $name = $name_node ? cic_institute_sync_text($name_node) : '';
        $years = $years_node ? cic_institute_sync_text($years_node) : '';
        if (!$name || !$years || !preg_match('/(?:19|20)\d{2}\s*[-–]\s*(?:19|20)\d{2}/', $years)) {
            continue;
        }
        $email = '';
        foreach (
            $xpath->query('.//a[starts-with(translate(@href,"MAILTO","mailto"),"mailto:")]', $card)
            as $link
        ) {
            $email = sanitize_email(substr($link->getAttribute('href'), 7));
            if ($email) {
                break;
            }
        }
        $image = $xpath->query('.//img[1]', $card)->item(0);
        $image_src = $image ? trim($image->getAttribute('src')) : '';
        if (!preg_match('~^data:image/(?:jpeg|png);base64,\s*[A-Za-z0-9+/=\s]+$~', $image_src)) {
            $image_src = '';
        }
        $records[] = ['name' => $name, 'years' => $years, 'email' => $email, 'image' => $image_src];
    }
    $unique = [];
    foreach ($records as $record) {
        $unique[strtolower($record['name'] . '|' . $record['years'])] = $record;
    }
    return array_values($unique);
}

function cic_institute_sync_fetch_people($snapshot, $selection)
{
    $response = wp_remote_post('https://www.iitkgp.ac.in/Departments/showPeopleFormerStaff', [
        'timeout' => 25,
        'redirection' => 0,
        'limit_response_size' => 1800000,
        'user-agent' => 'Mozilla/5.0 (compatible; GSSST-Content-Sync/1.0)',
        'headers' => ['Accept' => 'application/json', 'Referer' => $snapshot['source_url']],
        'body' => [
            'show_people_former_staff' => $selection,
            'dept_code' => $snapshot['department_code'],
            'head' => $snapshot['head_id'],
        ],
    ]);
    if (is_wp_error($response)) {
        return $response;
    }
    $json = json_decode(wp_remote_retrieve_body($response), true);
    if (
        wp_remote_retrieve_response_code($response) !== 200 ||
        empty($json['status']) ||
        empty($json['message']) ||
        !is_string($json['message'])
    ) {
        return new WP_Error(
            'cic_institute_people',
            'The institute did not return a readable list.',
        );
    }
    return $json['message'];
}

function cic_institute_sync_parse_students($html)
{
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><html><body>' . $html . '</body></html>');
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);
    $table = $xpath->query('//table[thead/tr/th]')->item(0);
    $columns = [];
    if ($table) {
        foreach ($xpath->query('./thead/tr/th', $table) as $column) {
            $columns[] = cic_institute_sync_text($column);
        }
    }
    if ($columns !== ['Name', 'Degree', 'Area of Research']) {
        return new WP_Error(
            'cic_institute_student_table',
            'The expected Research Students table was not found.',
        );
    }
    $records = [];
    foreach ($xpath->query('./tbody/tr', $table) as $row) {
        $cells = $xpath->query('./td', $row);
        if ($cells->length !== 3) {
            continue;
        }
        $name = sanitize_text_field(cic_institute_sync_text($cells->item(0)));
        $degree = sanitize_text_field(cic_institute_sync_text($cells->item(1)));
        $research = sanitize_text_field(cic_institute_sync_text($cells->item(2)));
        if ($name === '' || $degree === '') {
            continue;
        }
        $email_link = $xpath
            ->query('.//a[starts-with(translate(@href,"MAILTO","mailto"),"mailto:")]', $row)
            ->item(0);
        $email = $email_link
            ? rawurldecode(explode('?', substr($email_link->getAttribute('href'), 7), 2)[0])
            : '';
        $records[] = [
            'name' => $name,
            'degree' => $degree,
            'research' => $research,
            'email' => is_email($email) ? $email : '',
        ];
    }
    return $records ?:
        new WP_Error(
            'cic_institute_empty_students',
            'The Research Students table contained no valid rows.',
        );
}

function cic_institute_sync_sections()
{
    return [
        'about' => 'About the Department',
        'head' => 'Head’s Message',
        'former_faculty' => 'Former Faculty',
        'students' => 'Research Students',
    ];
}

function cic_institute_sync_requested_section($action)
{
    if (!current_user_can('manage_options')) {
        wp_die('You are not allowed to manage institute data.', '', ['response' => 403]);
    }
    $section = is_string($_POST['section'] ?? null) ? sanitize_key($_POST['section']) : '';
    if (!isset(cic_institute_sync_sections()[$section])) {
        wp_die('Choose an institute content section.', '', ['response' => 400]);
    }
    check_admin_referer('cic_institute_sync_' . $action . '_' . $section);
    return $section;
}

function cic_institute_sync_save_source()
{
    $section = cic_institute_sync_requested_section('save_source');
    $url = is_string($_POST['source_url'] ?? null) ? trim(wp_unslash($_POST['source_url'])) : '';
    if (!preg_match('~^https://(?:www\.)?iitkgp\.ac\.in(/department/[A-Za-z0-9_-]+/?)$~iD', $url, $match)) {
        cic_institute_sync_notice('Enter an HTTPS IIT Kharagpur department page URL.', 'error');
        cic_institute_sync_redirect();
    }
    update_option('cic_institute_sync_source_' . $section, 'https://www.iitkgp.ac.in' . $match[1]);
    delete_transient(cic_institute_sync_preview_key(get_current_user_id(), $section));
    cic_institute_sync_notice('Source URL saved for ' . cic_institute_sync_sections()[$section] . '.');
    cic_institute_sync_redirect();
}
add_action('admin_post_cic_institute_sync_save_source', 'cic_institute_sync_save_source');

function cic_institute_sync_fetch()
{
    $section = cic_institute_sync_requested_section('fetch');
    $key = cic_institute_sync_preview_key(get_current_user_id(), $section);
    delete_transient($key);
    $source = cic_institute_sync_source_url($section);
    $html = cic_institute_sync_read($source);
    $snapshot = is_wp_error($html) ? $html : cic_institute_sync_parse_page($html);
    if (!is_wp_error($snapshot)) {
        $snapshot['source_url'] = $source;
        if ($section === 'students' || $section === 'former_faculty') {
            $selection = $section === 'students' ? 'research_students_on_roll' : 'former_faculty';
            $html =
                strtoupper($snapshot['department_code']) === 'GS' && $snapshot['head_id']
                    ? cic_institute_sync_fetch_people($snapshot, $selection)
                    : new WP_Error(
                        'cic_institute_selector',
                        'The GSSST people selector was not found.',
                    );
            $records = is_wp_error($html)
                ? $html
                : ($section === 'students'
                    ? cic_institute_sync_parse_students($html)
                    : cic_institute_sync_parse_former_faculty($html));
            if (is_wp_error($records) || !$records) {
                $snapshot = is_wp_error($records)
                    ? $records
                    : new WP_Error(
                        'cic_institute_empty',
                        'The institute returned no readable records.',
                    );
            } else {
                $snapshot[$section] = $records;
            }
        } elseif (
            ($section === 'about' && !$snapshot['about_body']) ||
            ($section === 'head' &&
                (!$snapshot['head_message'] || !$snapshot['head_name'] || !$snapshot['head_email']))
        ) {
            $snapshot = new WP_Error(
                'cic_institute_section',
                'The requested section is incomplete on the institute page.',
            );
        }
    }
    if (is_wp_error($snapshot)) {
        cic_institute_sync_notice($snapshot->get_error_message(), 'error');
        cic_institute_sync_redirect();
    }
    $snapshot['revision'] = wp_generate_uuid4();
    set_transient($key, $snapshot, 20 * MINUTE_IN_SECONDS);
    cic_institute_sync_notice(
        'Fetched the latest data. Review the preview and apply it when ready.',
    );
    cic_institute_sync_redirect();
}
add_action('admin_post_cic_institute_sync_fetch', 'cic_institute_sync_fetch');

function cic_institute_sync_import_former_faculty($records, $source_url)
{
    $created = 0;
    $updated = 0;
    $failed = 0;
    $existing = get_posts([
        'post_type' => 'cic_alumni',
        'post_status' => ['publish', 'draft', 'pending', 'private', 'future', 'trash'],
        'numberposts' => -1,
    ]);
    $imported = [];
    $manual = [];
    foreach ($existing as $post) {
        $data = (array) get_post_meta($post->ID, 'cic_directory_record', true);
        if (($data['category'] ?? '') !== 'faculty') {
            continue;
        }
        $key = get_post_meta($post->ID, '_cic_erp_former_faculty_key', true);
        $name = cic_student_identity($post->post_title, '');
        if ($key) {
            $imported[$name][] = $post;
        } else {
            $manual[$name][] = $post;
        }
    }
    $seen = [];
    foreach ($records as $record) {
        $name = cic_student_identity($record['name'], '');
        $key = hash('sha256', strtolower(trim($record['name']) . '|' . trim($record['years'])));
        $matches = $imported[$name] ?? [];
        $post = null;
        foreach ($matches as $candidate) {
            if (get_post_meta($candidate->ID, '_cic_erp_former_faculty_key', true) === $key) {
                $post = $candidate;
                break;
            }
        }
        if (
            !$post &&
            count($matches) === 1 &&
            count(
                array_filter($records, static function ($row) use ($name) {
                    return cic_student_identity($row['name'], '') === $name;
                }),
            ) === 1
        ) {
            $post = $matches[0];
        }
        if ($post && isset($seen[$post->ID])) {
            continue;
        }
        if ($post) {
            $seen[$post->ID] = true;
        }
        if ($post && $post->post_status === 'trash') {
            continue;
        }
        if (!$post && isset($manual[$name])) {
            continue;
        }

        $saved = $post ? (array) get_post_meta($post->ID, 'cic_directory_record', true) : [];
        preg_match('/((?:19|20)[0-9]{2})\s*[-–]\s*((?:19|20)[0-9]{2})/u', $record['years'], $years);
        $saved['category'] = 'faculty';
        $saved['programme_role'] = 'Former faculty';
        $saved['years'] = sanitize_text_field($record['years']);
        $saved['start_year'] = $years[1] ?? '';
        $saved['end_year'] = $years[2] ?? '';
        $saved['email'] = sanitize_email($record['email']) ?: $saved['email'] ?? '';
        $data = [
            'post_title' => $record['name'],
            'post_type' => 'cic_alumni',
            'meta_input' => [
                'cic_directory_record' => $saved,
                '_cic_erp_former_faculty_key' => $key,
                '_cic_erp_former_faculty_source' => $source_url,
            ],
        ];
        $id = $post
            ? wp_update_post(wp_slash(['ID' => $post->ID] + $data), true)
            : wp_insert_post(wp_slash(['post_status' => 'publish'] + $data), true);
        if (is_wp_error($id) || !$id) {
            $failed++;
            continue;
        }
        delete_post_meta($id, '_cic_institute_sync_missing');
        if ($post) {
            $updated++;
        } else {
            $created++;
        }
        if (!has_post_thumbnail($id) && !empty($record['image'])) {
            cic_institute_sync_attach_portrait($id, $record['image'], $record['name']);
        }
    }
    if (!$failed) {
        foreach ($imported as $matches) {
            foreach ($matches as $post) {
                if (!isset($seen[$post->ID])) {
                    update_post_meta($post->ID, '_cic_institute_sync_missing', 1);
                }
            }
        }
    }
    return [$created, $updated, $failed];
}

function cic_institute_sync_import_students($records)
{
    global $wpdb;
    $lock = 'cic-students-sync-' . md5($wpdb->posts);
    if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $lock)) !== '1') {
        return new WP_Error(
            'cic_student_sync_busy',
            'A student import is already running. Try again shortly.',
        );
    }
    try {
        $existing = get_posts([
            'post_type' => 'cic_student',
            'post_status' => ['publish', 'draft', 'pending', 'private', 'future', 'trash'],
            'numberposts' => -1,
        ]);
        $manual = [];
        $imported = [];
        foreach ($existing as $post) {
            $key = get_post_meta($post->ID, '_cic_institute_student_key', true);
            if ($key) {
                $imported[$key] = $post;
            } else {
                $details = (array) get_post_meta($post->ID, 'cic_student_details', true);
                $manual[cic_student_identity($post->post_title, $details['degree'] ?? '')] = true;
            }
        }
        $counts = ['added' => 0, 'updated' => 0, 'skipped' => 0, 'failed' => 0];
        $seen = [];
        foreach ($records as $record) {
            $identity = cic_student_identity($record['name'], $record['degree']);
            $key = hash('sha256', $identity);
            $post = $imported[$key] ?? null;
            if ($post && $post->post_status !== 'trash') {
                delete_post_meta($post->ID, '_cic_institute_sync_missing');
            }
            if (
                isset($seen[$key]) ||
                isset($manual[$identity]) ||
                ($post && $post->post_status === 'trash')
            ) {
                $counts['skipped']++;
                continue;
            }
            $seen[$key] = true;
            $saved_details = $post
                ? (array) get_post_meta($post->ID, 'cic_student_details', true)
                : [];
            $previous_source = $post
                ? (array) get_post_meta($post->ID, '_cic_institute_student_baseline', true)
                : [];
            $baseline = array_intersect_key($record, array_flip(['degree', 'research', 'email']));
            $details = $saved_details;
            foreach ($baseline as $field => $value) {
                if (
                    $value !== '' ||
                    ($saved_details[$field] ?? '') === ($previous_source[$field] ?? '')
                ) {
                    $details[$field] = $value;
                }
            }
            $details = cic_student_fields($details);
            if (
                $post &&
                $post->post_title === $record['name'] &&
                cic_student_fields($saved_details) === $details
            ) {
                update_post_meta($post->ID, '_cic_institute_student_baseline', wp_slash($baseline));
                $counts['skipped']++;
                continue;
            }
            $data = [
                'post_title' => $record['name'],
                'post_type' => 'cic_student',
                'meta_input' => [
                    'cic_student_details' => $details,
                    '_cic_institute_student_key' => $key,
                    '_cic_institute_student_baseline' => $baseline,
                ],
            ];
            if ($post) {
                $data['ID'] = $post->ID;
                $id = wp_update_post(wp_slash($data), true);
            } else {
                $data['post_status'] = 'publish';
                $id = wp_insert_post(wp_slash($data), true);
            }
            $counts[is_wp_error($id) || !$id ? 'failed' : ($post ? 'updated' : 'added')]++;
        }
        if (!$counts['failed']) {
            foreach ($imported as $key => $post) {
                if (!isset($seen[$key])) {
                    update_post_meta($post->ID, '_cic_institute_sync_missing', 1);
                }
            }
        }
        return $counts;
    } finally {
        $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
    }
}

function cic_institute_sync_attach_portrait($post_id, $data_uri, $name)
{
    if (
        !preg_match('~^data:image/(?:jpeg|png);base64,\s*([A-Za-z0-9+/=\s]+)$~', $data_uri, $match)
    ) {
        return false;
    }
    $bytes = base64_decode(preg_replace('/\s+/', '', $match[1]), true);
    if (!$bytes || strlen($bytes) > 1200000) {
        return false;
    }
    $image_info = getimagesizefromstring($bytes);
    $mime = $image_info['mime'] ?? '';
    if (!$image_info || !in_array($mime, ['image/jpeg', 'image/png'], true)) {
        return false;
    }
    $upload = wp_upload_bits(
        sanitize_title($name) . '-portrait.' . ($mime === 'image/jpeg' ? 'jpg' : 'png'),
        null,
        $bytes,
    );
    if (!empty($upload['error'])) {
        return false;
    }
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $attachment_id = wp_insert_attachment(
        [
            'post_mime_type' => $mime,
            'post_title' => sanitize_text_field($name) . ' portrait',
            'post_status' => 'inherit',
        ],
        $upload['file'],
        $post_id,
        true,
    );
    if (is_wp_error($attachment_id)) {
        return false;
    }
    wp_update_attachment_metadata(
        $attachment_id,
        wp_generate_attachment_metadata($attachment_id, $upload['file']),
    );
    set_post_thumbnail($post_id, $attachment_id);
    return true;
}

function cic_institute_sync_set_head($snapshot)
{
    $settings = cic_get_about_head_settings();
    $settings['head_message'] = wp_kses_post($snapshot['head_message']);
    $settings['head_name'] = sanitize_text_field($snapshot['head_name']);
    $settings['head_role'] = 'Head of School, G.S. Sanyal School of Telecommunication';
    $settings['head_email'] = sanitize_email($snapshot['head_email']);
    update_option('cic_about_head_settings', $settings);

    $head = get_user_by('email', $snapshot['head_email']);
    if (!$head || !in_array('faculty', (array) $head->roles, true)) {
        return false;
    }
    foreach (get_users(['role' => 'faculty', 'fields' => 'ID', 'number' => -1]) as $other_id) {
        if (
            (int) $other_id !== (int) $head->ID &&
            cic_faculty_designation_key(get_user_meta($other_id, 'designation', true)) === 'head'
        ) {
            update_user_meta(
                $other_id,
                'designation',
                cic_faculty_designation_choices()['professor'],
            );
        }
    }
    update_user_meta($head->ID, 'designation', cic_faculty_designation_choices()['head']);
    return true;
}

function cic_institute_sync_apply()
{
    $section = cic_institute_sync_requested_section('apply');
    $key = cic_institute_sync_preview_key(get_current_user_id(), $section);
    $snapshot = get_transient($key);
    $revision = is_string($_POST['revision'] ?? null) ? wp_unslash($_POST['revision']) : '';
    if (
        !is_array($snapshot) ||
        $revision !== ($snapshot['revision'] ?? '') ||
        ($snapshot['source_url'] ?? '') !== cic_institute_sync_source_url($section)
    ) {
        cic_institute_sync_notice(
            'This preview expired or was replaced. Fetch the latest data and try again.',
            'error',
        );
        cic_institute_sync_redirect();
    }
    $message = 'Updated ' . cic_institute_sync_sections()[$section] . '.';
    $failed = 0;
    switch ($section) {
        case 'about':
            $settings = cic_get_about_head_settings();
            $settings['about_body'] = wp_kses_post($snapshot['about_body']);
            update_option('cic_about_head_settings', $settings);
            break;
        case 'head':
            if (!cic_institute_sync_set_head($snapshot)) {
                $message .= ' No faculty account matched the Head’s email.';
            }
            break;
        case 'former_faculty':
            [$added, $updated, $failed] = cic_institute_sync_import_former_faculty(
                $snapshot[$section],
                $snapshot['source_url'],
            );
            $message .= sprintf(' %d added, %d updated, %d failed.', $added, $updated, $failed);
            break;
        case 'students':
            $counts = cic_institute_sync_import_students($snapshot[$section]);
            if (is_wp_error($counts)) {
                cic_institute_sync_notice($counts->get_error_message(), 'error');
                cic_institute_sync_redirect();
            }
            $failed = $counts['failed'];
            $message .= sprintf(
                ' %d added, %d updated, %d skipped, %d failed.',
                $counts['added'],
                $counts['updated'],
                $counts['skipped'],
                $failed,
            );
            break;
    }
    if (!$failed) {
        delete_transient($key);
    }
    cic_institute_sync_notice($message, $failed ? 'error' : 'success');
    cic_institute_sync_redirect();
}
add_action('admin_post_cic_institute_sync_apply', 'cic_institute_sync_apply');

function cic_institute_sync_selected_faculty()
{
    $value = $_GET['faculty'] ?? null;
    if (($_GET['view'] ?? '') !== 'faculty' || !is_string($value) || !ctype_digit($value)) {
        return null;
    }
    $user_id = (int) $value;
    $user = get_userdata($user_id);
    return $user && in_array('faculty', $user->roles, true) && current_user_can('edit_user', $user_id)
        ? $user
        : null;
}

function cic_load_institute_data_sync_page()
{
    if (!current_user_can('manage_options')) {
        wp_die('You are not allowed to manage institute data.', '', ['response' => 403]);
    }
    $faculty = cic_institute_sync_selected_faculty();
    if ($faculty) {
        cic_load_faculty_sync_form(
            $faculty,
            cic_institute_sync_url(['view' => 'faculty', 'faculty' => $faculty->ID]),
        );
    } elseif (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
        wp_die('Choose a faculty account you can edit.', '', ['response' => 403]);
    }
}

function cic_render_institute_sync_faculty()
{
    $faculty = cic_institute_sync_selected_faculty();
    $accounts = get_users(['role' => 'faculty', 'orderby' => 'display_name']);
    ?>
    <form method="get" action="<?php echo esc_url(admin_url('admin.php')); ?>">
        <input type="hidden" name="page" value="cic-institute-data-sync">
        <input type="hidden" name="view" value="faculty">
        <p>
            <label for="cic-sync-faculty">Faculty member</label>
            <select id="cic-sync-faculty" name="faculty" required>
                <option value="">Choose a faculty member</option>
                <?php foreach ($accounts as $account): ?>
                    <?php if (current_user_can('edit_user', $account->ID)): ?>
                        <option value="<?php echo esc_attr($account->ID); ?>" <?php selected(
                            $faculty ? $faculty->ID : 0,
                            $account->ID,
                        ); ?>><?php echo esc_html($account->display_name . ' (' . $account->user_login . ')'); ?></option>
                    <?php endif; ?>
                <?php endforeach; ?>
            </select>
            <?php submit_button('Open Sync Controls', 'secondary', 'submit', false); ?>
        </p>
    </form>
    <?php if ($faculty): ?>
        <h2><?php echo esc_html($faculty->display_name); ?></h2>
        <?php cic_render_faculty_sync_form(
            $faculty,
            cic_institute_sync_url(['view' => 'faculty', 'faculty' => $faculty->ID]),
        ); ?>
    <?php elseif (isset($_GET['faculty'])): ?>
        <?php wp_admin_notice('Choose a faculty account you can edit.', ['type' => 'error']); ?>
    <?php endif;
}

function cic_render_institute_data_sync_page()
{
    if (!current_user_can('manage_options')) {
        wp_die('You are not allowed to view this page.', '', ['response' => 403]);
    }
    $faculty_view = ($_GET['view'] ?? '') === 'faculty';
    $user_id = get_current_user_id();
    $notice_key = 'cic_institute_sync_notice_' . $user_id;
    $notice = get_transient($notice_key);
    if ($notice) {
        delete_transient($notice_key);
    }
    ?>
    <div class="wrap cic-admin-wrap">
        <h1>Institute Content Sync</h1>
        <nav class="nav-tab-wrapper" aria-label="Institute sync sections">
            <a class="nav-tab<?php echo $faculty_view ? '' : ' nav-tab-active'; ?>" href="<?php echo esc_url(
                cic_institute_sync_url(),
            ); ?>"<?php echo $faculty_view ? '' : ' aria-current="page"'; ?>>Department Content</a>
            <a class="nav-tab<?php echo $faculty_view ? ' nav-tab-active' : ''; ?>" href="<?php echo esc_url(
                cic_institute_sync_url(['view' => 'faculty']),
            ); ?>"<?php echo $faculty_view ? ' aria-current="page"' : ''; ?>>Faculty Content</a>
        </nav>
        <?php if ($faculty_view) {
            cic_render_institute_sync_faculty();
            echo '</div>';
            return;
        } ?>
        <?php if ($notice): ?><div class="notice notice-<?php echo esc_attr(
    $notice['kind'] === 'error' ? 'error' : 'success',
); ?> is-dismissible"><p><?php echo esc_html($notice['message']); ?></p></div><?php endif; ?>
        <?php foreach (cic_institute_sync_sections() as $section => $label):
            $source_url = cic_institute_sync_source_url($section);
            $snapshot = get_transient(cic_institute_sync_preview_key($user_id, $section)); ?>
            <section class="card">
                <h2><?php echo esc_html($label); ?></h2>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="cic_institute_sync_save_source">
                    <input type="hidden" name="section" value="<?php echo esc_attr($section); ?>">
                    <?php wp_nonce_field('cic_institute_sync_save_source_' . $section); ?>
                    <p>
                        <label for="cic-sync-source-<?php echo esc_attr($section); ?>">Source URL</label>
                        <input class="large-text" type="url" name="source_url" id="cic-sync-source-<?php echo esc_attr(
                            $section,
                        ); ?>" value="<?php echo esc_attr($source_url); ?>" required>
                    </p>
                    <p><?php submit_button('Save Source URL', 'secondary', 'submit', false); ?></p>
                </form>
                <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
                    <input type="hidden" name="action" value="cic_institute_sync_fetch">
                    <input type="hidden" name="section" value="<?php echo esc_attr($section); ?>">
                    <?php wp_nonce_field('cic_institute_sync_fetch_' . $section); ?>
                    <?php submit_button('Fetch ' . $label, 'secondary', 'submit', false); ?>
                </form>
                <?php if (is_array($snapshot) && ($snapshot['source_url'] ?? '') === $source_url): ?>
                    <p>Preview fetched <?php echo esc_html($snapshot['fetched_at']); ?></p>
                    <?php if ($section === 'about' || $section === 'head'): ?>
                        <?php if ($section === 'head'): ?><p><?php echo esc_html(
    $snapshot['head_name'] . ' · ' . $snapshot['head_email'],
); ?></p><?php endif; ?>
                        <textarea class="large-text" rows="5" readonly aria-label="<?php echo esc_attr(
                            $label,
                        ); ?>"><?php echo esc_textarea(
    $section === 'about' ? $snapshot['about_body'] : $snapshot['head_message'],
); ?></textarea>
                    <?php else:$columns =
                            $section === 'students'
                                ? [
                                    'name' => 'Name',
                                    'degree' => 'Degree',
                                    'research' => 'Area of research',
                                    'email' => 'Public email',
                                ]
                                : [
                                    'name' => 'Name',
                                    'years' => 'Years',
                                    'email' => 'Public email',
                                ]; ?>
                        <table class="widefat striped">
                            <thead><tr><?php foreach (
                                $columns
                                as $heading
                            ): ?><th scope="col"><?php echo esc_html(
    $heading,
); ?></th><?php endforeach; ?></tr></thead>
                            <tbody>
                            <?php foreach ($snapshot[$section] as $person): ?>
                                <tr><?php foreach (
                                    $columns
                                    as $field => $heading
                                ): ?><td><?php echo esc_html(
    $person[$field] ?? '',
); ?></td><?php endforeach; ?></tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    <?php endif; ?>
                    <form method="post" action="<?php echo esc_url(
                        admin_url('admin-post.php'),
                    ); ?>">
                        <input type="hidden" name="action" value="cic_institute_sync_apply">
                        <input type="hidden" name="section" value="<?php echo esc_attr(
                            $section,
                        ); ?>">
                        <input type="hidden" name="revision" value="<?php echo esc_attr(
                            $snapshot['revision'],
                        ); ?>">
                        <?php wp_nonce_field('cic_institute_sync_apply_' . $section); ?>
                        <?php submit_button('Apply ' . $label); ?>
                    </form>
                <?php endif; ?>
            </section>
        <?php
        endforeach; ?>
    </div>
    <?php
}

add_action(
    'admin_menu',
    function () {
        $screen = add_menu_page(
            'Institute Content Sync',
            'Institute Content Sync',
            'manage_options',
            'cic-institute-data-sync',
            'cic_render_institute_data_sync_page',
            'dashicons-update',
        );
        add_action('load-' . $screen, 'cic_load_institute_data_sync_page');
    },
    99,
);
