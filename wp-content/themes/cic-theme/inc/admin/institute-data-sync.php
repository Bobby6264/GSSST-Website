<?php
/** Admin-only, review-before-applying import from IIT Kharagpur's GSSST page. */
if (!defined('ABSPATH')) exit;

function cic_institute_sync_preview_key($user_id) {
    return 'cic_institute_sync_preview_' . absint($user_id);
}

function cic_institute_sync_notice($message, $kind = 'success') {
    set_transient('cic_institute_sync_notice_' . get_current_user_id(), array('message' => $message, 'kind' => $kind), 60);
}

function cic_institute_sync_redirect() {
    wp_safe_redirect(admin_url('admin.php?page=cic-institute-data-sync'));
    exit;
}

function cic_institute_sync_text($node) {
    if (!$node) return '';
    $text = html_entity_decode($node->textContent, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    return trim(preg_replace('/\s+/u', ' ', $text));
}

function cic_institute_sync_read($url) {
    $args = array(
        'timeout' => 25,
        'redirection' => 0,
        'limit_response_size' => 1800000,
        'user-agent' => 'Mozilla/5.0 (compatible; GSSST-Content-Sync/1.0)',
        'headers' => array('Accept' => 'text/html,application/xhtml+xml,application/json'),
    );
    $response = wp_remote_get($url, $args);
    if (is_wp_error($response)) return $response;
    $code = wp_remote_retrieve_response_code($response);
    $body = wp_remote_retrieve_body($response);
    if ($code < 200 || $code >= 300 || !$body) return new WP_Error('cic_institute_http', 'The IIT Kharagpur page returned HTTP ' . (int) $code . '.');
    return $body;
}

function cic_institute_sync_parse_page($html) {
    if (!class_exists('DOMDocument')) return new WP_Error('cic_institute_dom', 'The server needs PHP DOM support to read the institute page.');
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);
    $plain = cic_institute_sync_text($dom->documentElement);
    if (stripos($plain, 'G. S. Sanyal School of Telecommunication') === false || stripos($plain, 'About The Department') === false) {
        return new WP_Error('cic_institute_wrong_page', 'The fetched page does not identify itself as the G.S. Sanyal School of Telecommunication. No site data was changed.');
    }
    $about = $dom->getElementById('more');
    $message = $dom->getElementById('moreHodMsg');
    $head_heading = null;
    foreach ($xpath->query('//h2|//h3|//h4') as $heading) {
        if (strcasecmp(cic_institute_sync_text($heading), 'Message from the Head') === 0) { $head_heading = $heading; break; }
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
            if (!$head_email && stripos($href, 'mailto:') === 0) $head_email = sanitize_email(substr($href, 7));
        }
        if (!$head_email && preg_match('/[A-Z0-9._%+-]+@gssst\.iitkgp\.ac\.in/i', cic_institute_sync_text($head_panel), $email_match)) {
            $head_email = sanitize_email($email_match[0]);
        }
    }
    $source_control = $xpath->query('//*[@id="show_people_former_staff"]')->item(0);
    $handler = $source_control ? $source_control->getAttribute('onchange') : '';
    if (!preg_match("/show_people_former_staff\\('([A-Za-z0-9_-]+)'\\s*,\\s*'([0-9]+)'\\)/", $handler, $match) || strtoupper($match[1]) !== 'GS') {
        return new WP_Error('cic_institute_selector', 'The GSSST former-faculty selector was not found. No site data was changed.');
    }
    $about_text = preg_replace('/\s*Read less\s*$/i', '', cic_institute_sync_text($about));
    $message_text = preg_replace('/\s*Read less\s*$/i', '', cic_institute_sync_text($message));
    if (!$about_text || !$message_text || !$head_name || !$head_email) {
        return new WP_Error('cic_institute_sections', 'The source page is missing its About text or Head details. No site data was changed.');
    }
    return array(
        'source_url' => 'https://www.iitkgp.ac.in/department/GS',
        'fetched_at' => current_time('mysql'),
        'about_body' => $about_text,
        'head_message' => $message_text,
        'head_name' => $head_name,
        'head_email' => $head_email,
        'head_profile_url' => $head_profile_url,
        'department_code' => $match[1],
        'head_id' => $match[2],
        'former_faculty' => array(),
    );
}

function cic_institute_sync_parse_former_faculty($html) {
    if (!class_exists('DOMDocument')) return new WP_Error('cic_institute_dom', 'The server needs PHP DOM support to read the former-faculty list.');
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?><html><body>' . $html . '</body></html>');
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);
    $records = array();
    foreach ($xpath->query('//*[contains(concat(" ", normalize-space(@class), " "), " stfdetel ")]') as $card) {
        $name_node = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " hndg ")]', $card)->item(0);
        $years_node = $xpath->query('.//*[contains(concat(" ", normalize-space(@class), " "), " tx22 ")]', $card)->item(0);
        $name = $name_node ? cic_institute_sync_text($name_node) : '';
        $years = $years_node ? cic_institute_sync_text($years_node) : '';
        if (!$name || !$years || !preg_match('/(?:19|20)\d{2}\s*[-–]\s*(?:19|20)\d{2}/', $years)) continue;
        $email = '';
        foreach ($xpath->query('.//a[starts-with(translate(@href,"MAILTO","mailto"),"mailto:")]', $card) as $link) {
            $email = sanitize_email(substr($link->getAttribute('href'), 7));
            if ($email) break;
        }
        $image = $xpath->query('.//img[1]', $card)->item(0);
        $image_src = $image ? trim($image->getAttribute('src')) : '';
        if (!preg_match('~^data:image/(?:jpeg|png);base64,\s*[A-Za-z0-9+/=\s]+$~', $image_src)) $image_src = '';
        $records[] = array('name' => $name, 'years' => $years, 'email' => $email, 'image' => $image_src);
    }
    $unique = array();
    foreach ($records as $record) $unique[strtolower($record['name'] . '|' . $record['years'])] = $record;
    return array_values($unique);
}

function cic_institute_sync_fetch() {
    if (!current_user_can('manage_options')) wp_die('You are not allowed to fetch institute data.', '', array('response' => 403));
    check_admin_referer('cic_institute_sync_fetch');
    $html = cic_institute_sync_read('https://www.iitkgp.ac.in/department/GS');
    if (is_wp_error($html)) {
        cic_institute_sync_notice($html->get_error_message(), 'error');
        cic_institute_sync_redirect();
    }
    $snapshot = cic_institute_sync_parse_page($html);
    if (is_wp_error($snapshot)) {
        cic_institute_sync_notice($snapshot->get_error_message(), 'error');
        cic_institute_sync_redirect();
    }
    $endpoint = 'https://www.iitkgp.ac.in/Departments/showPeopleFormerStaff';
    $response = wp_remote_post($endpoint, array(
        'timeout' => 25,
        'redirection' => 0,
        'limit_response_size' => 1800000,
        'user-agent' => 'Mozilla/5.0 (compatible; GSSST-Content-Sync/1.0)',
        'headers' => array('Accept' => 'application/json', 'Referer' => $snapshot['source_url']),
        'body' => array('show_people_former_staff' => 'former_faculty', 'dept_code' => $snapshot['department_code'], 'head' => $snapshot['head_id']),
    ));
    if (is_wp_error($response)) {
        cic_institute_sync_notice('The official former-faculty request failed: ' . $response->get_error_message(), 'error');
        cic_institute_sync_redirect();
    }
    $json = json_decode(wp_remote_retrieve_body($response), true);
    if (wp_remote_retrieve_response_code($response) !== 200 || !is_array($json) || empty($json['status']) || empty($json['message'])) {
        cic_institute_sync_notice('The institute page loaded, but its former-faculty list could not be read. No data was changed.', 'error');
        cic_institute_sync_redirect();
    }
    $records = cic_institute_sync_parse_former_faculty($json['message']);
    if (is_wp_error($records)) {
        cic_institute_sync_notice($records->get_error_message(), 'error');
        cic_institute_sync_redirect();
    }
    $snapshot['former_faculty'] = $records;
    set_transient(cic_institute_sync_preview_key(get_current_user_id()), $snapshot, 20 * MINUTE_IN_SECONDS);
    cic_institute_sync_notice('Fetched official data. Review it below; nothing has been changed yet.');
    cic_institute_sync_redirect();
}
add_action('admin_post_cic_institute_sync_fetch', 'cic_institute_sync_fetch');

function cic_institute_sync_import_former_faculty($records) {
    $created = 0;
    $updated = 0;
    foreach ($records as $record) {
        $key = hash('sha256', strtolower(trim($record['name']) . '|' . trim($record['years'])));
        $matches = get_posts(array('post_type' => 'cic_alumni', 'post_status' => array('publish', 'draft', 'private'), 'numberposts' => 1, 'fields' => 'ids', 'meta_key' => '_cic_erp_former_faculty_key', 'meta_value' => $key));
        $id = $matches ? absint($matches[0]) : 0;
        if (!$id) {
            foreach (get_posts(array('post_type' => 'cic_alumni', 'post_status' => array('publish', 'draft', 'private'), 'numberposts' => -1)) as $candidate) {
                $data = (array) get_post_meta($candidate->ID, 'cic_directory_record', true);
                if (($data['category'] ?? '') === 'faculty' && strcasecmp(trim($candidate->post_title), trim($record['name'])) === 0 && trim((string) ($data['years'] ?? '')) === trim($record['years'])) {
                    $id = absint($candidate->ID);
                    break;
                }
            }
        }
        if (!$id) {
            $id = wp_insert_post(array('post_type' => 'cic_alumni', 'post_status' => 'publish', 'post_title' => $record['name'], 'post_content' => '', 'post_author' => get_current_user_id()), true);
            if (is_wp_error($id)) continue;
            $created++;
        } else {
            wp_update_post(array('ID' => $id, 'post_title' => $record['name']));
            $updated++;
        }
        $current = (array) get_post_meta($id, 'cic_directory_record', true);
        $current['category'] = 'faculty';
        $current['programme_role'] = 'Former faculty';
        $current['years'] = sanitize_text_field($record['years']);
        $current['email'] = sanitize_email($record['email']);
        update_post_meta($id, 'cic_directory_record', $current);
        update_post_meta($id, '_cic_erp_former_faculty_key', $key);
        update_post_meta($id, '_cic_erp_former_faculty_source', 'https://www.iitkgp.ac.in/department/GS');
        if (!has_post_thumbnail($id) && !empty($record['image'])) cic_institute_sync_attach_portrait($id, $record['image'], $record['name']);
    }
    return array($created, $updated);
}

function cic_institute_sync_attach_portrait($post_id, $data_uri, $name) {
    if (!preg_match('~^data:image/(?:jpeg|png);base64,\s*([A-Za-z0-9+/=\s]+)$~', $data_uri, $match)) return false;
    $bytes = base64_decode(preg_replace('/\s+/', '', $match[1]), true);
    if (!$bytes || strlen($bytes) > 1200000) return false;
    $image_info = getimagesizefromstring($bytes);
    $mime = $image_info['mime'] ?? '';
    if (!$image_info || !in_array($mime, array('image/jpeg', 'image/png'), true)) return false;
    $upload = wp_upload_bits(sanitize_title($name) . '-portrait.' . ($mime === 'image/jpeg' ? 'jpg' : 'png'), null, $bytes);
    if (!empty($upload['error'])) return false;
    require_once ABSPATH . 'wp-admin/includes/image.php';
    $attachment_id = wp_insert_attachment(array('post_mime_type' => $mime, 'post_title' => sanitize_text_field($name) . ' portrait', 'post_status' => 'inherit'), $upload['file'], $post_id, true);
    if (is_wp_error($attachment_id)) return false;
    wp_update_attachment_metadata($attachment_id, wp_generate_attachment_metadata($attachment_id, $upload['file']));
    set_post_thumbnail($post_id, $attachment_id);
    return true;
}

function cic_institute_sync_set_head($snapshot) {
    $settings = cic_get_about_head_settings();
    $settings['head_message'] = wp_kses_post($snapshot['head_message']);
    $settings['head_name'] = sanitize_text_field($snapshot['head_name']);
    $settings['head_role'] = 'Head of School, G.S. Sanyal School of Telecommunication';
    $settings['head_email'] = sanitize_email($snapshot['head_email']);
    update_option('cic_about_head_settings', $settings);

    $head = get_user_by('email', $snapshot['head_email']);
    if (!$head || !in_array('faculty', (array) $head->roles, true)) return false;
    foreach (get_users(array('role' => 'faculty', 'fields' => 'ID', 'number' => -1)) as $other_id) {
        if ((int) $other_id !== (int) $head->ID && cic_faculty_designation_key(get_user_meta($other_id, 'designation', true)) === 'head') {
            update_user_meta($other_id, 'designation', cic_faculty_designation_choices()['professor']);
        }
    }
    update_user_meta($head->ID, 'designation', cic_faculty_designation_choices()['head']);
    return true;
}

function cic_institute_sync_apply() {
    if (!current_user_can('manage_options')) wp_die('You are not allowed to apply institute data.', '', array('response' => 403));
    check_admin_referer('cic_institute_sync_apply');
    $key = cic_institute_sync_preview_key(get_current_user_id());
    $snapshot = get_transient($key);
    if (!is_array($snapshot)) {
        cic_institute_sync_notice('The preview expired. Fetch the official page again before applying changes.', 'error');
        cic_institute_sync_redirect();
    }
    if (empty($_POST['apply_about']) && empty($_POST['apply_head']) && empty($_POST['apply_alumni'])) {
        cic_institute_sync_notice('Select at least one update before applying the preview.', 'error');
        cic_institute_sync_redirect();
    }
    $changes = array();
    if (!empty($_POST['apply_about'])) {
        $settings = cic_get_about_head_settings();
        $settings['about_body'] = wp_kses_post($snapshot['about_body']);
        update_option('cic_about_head_settings', $settings);
        $changes[] = 'department introduction';
    }
    $head_matched = true;
    if (!empty($_POST['apply_head'])) {
        $head_matched = cic_institute_sync_set_head($snapshot);
        $changes[] = 'Head name and message';
    }
    $counts = array(0, 0);
    if (!empty($_POST['apply_alumni'])) {
        $counts = cic_institute_sync_import_former_faculty($snapshot['former_faculty']);
        $changes[] = 'former faculty alumni';
    }
    delete_transient($key);
    $message = 'Applied ' . implode(', ', $changes) . '. Added ' . $counts[0] . ' alumni records and updated ' . $counts[1] . ' existing imported records.';
    if (!empty($_POST['apply_head']) && !$head_matched) $message .= ' The Head contact was saved, but no matching faculty account was found by email; update the faculty designation separately if needed.';
    cic_institute_sync_notice($message, 'success');
    cic_institute_sync_redirect();
}
add_action('admin_post_cic_institute_sync_apply', 'cic_institute_sync_apply');

function cic_render_institute_data_sync_page() {
    if (!current_user_can('manage_options')) wp_die('You are not allowed to view this page.', '', array('response' => 403));
    $notice_key = 'cic_institute_sync_notice_' . get_current_user_id();
    $notice = get_transient($notice_key);
    if ($notice) delete_transient($notice_key);
    $snapshot = get_transient(cic_institute_sync_preview_key(get_current_user_id()));
    ?>
    <div class="wrap cic-admin-wrap">
        <h1>Institute Content Sync</h1>
        <p>Fetch the current G.S. Sanyal School of Telecommunication page from IIT Kharagpur. Review the fetched About text, Head details and Former Faculty list before applying anything to this website.</p>
        <?php if ($notice) : ?><div class="notice notice-<?php echo esc_attr($notice['kind'] === 'error' ? 'error' : 'success'); ?> is-dismissible"><p><?php echo esc_html($notice['message']); ?></p></div><?php endif; ?>
        <p><strong>Source:</strong> <a href="https://www.iitkgp.ac.in/department/GS" target="_blank" rel="noopener noreferrer">iitkgp.ac.in/department/GS</a></p>
        <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
            <input type="hidden" name="action" value="cic_institute_sync_fetch">
            <?php wp_nonce_field('cic_institute_sync_fetch'); ?>
            <?php submit_button('Fetch latest institute content', 'secondary', 'submit', false); ?>
        </form>
        <?php if (is_array($snapshot)) : ?>
            <hr>
            <h2>Fetched preview</h2>
            <p>Fetched <?php echo esc_html($snapshot['fetched_at']); ?>. No site content has changed yet.</p>
            <h3>About the Department</h3><textarea class="large-text" rows="5" readonly><?php echo esc_textarea($snapshot['about_body']); ?></textarea>
            <h3>Message from the Head</h3><p><strong><?php echo esc_html($snapshot['head_name']); ?></strong> · <?php echo esc_html($snapshot['head_email']); ?></p><textarea class="large-text" rows="5" readonly><?php echo esc_textarea($snapshot['head_message']); ?></textarea>
            <h3>Former Faculty Members (<?php echo count($snapshot['former_faculty']); ?>)</h3>
            <?php if ($snapshot['former_faculty']) : ?><table class="widefat striped" style="max-width:900px"><thead><tr><th>Name</th><th>Years</th><th>Email</th></tr></thead><tbody><?php foreach ($snapshot['former_faculty'] as $person) : ?><tr><td><?php echo esc_html($person['name']); ?></td><td><?php echo esc_html($person['years']); ?></td><td><?php echo esc_html($person['email']); ?></td></tr><?php endforeach; ?></tbody></table><?php else : ?><p>No former faculty records were returned by the source.</p><?php endif; ?>
            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="margin-top:24px;padding:18px;background:#fff;border:1px solid #c3c4c7;max-width:900px">
                <input type="hidden" name="action" value="cic_institute_sync_apply">
                <?php wp_nonce_field('cic_institute_sync_apply'); ?>
                <p><label><input type="checkbox" name="apply_about" value="1"> Update the About the Department text</label></p>
                <p><label><input type="checkbox" name="apply_head" value="1"> Update Head’s name and message; set the matching faculty account as Head of School</label></p>
                <p><label><input type="checkbox" name="apply_alumni" value="1" checked> Add or refresh the fetched former faculty on the Alumni page</label></p>
                <?php submit_button('Apply selected updates', 'primary', 'submit', false); ?>
            </form>
        <?php endif; ?>
    </div>
    <?php
}

add_action('admin_menu', function () {
    add_submenu_page('cic-landing-hero', 'Institute Content Sync', 'Institute Content Sync', 'manage_options', 'cic-institute-data-sync', 'cic_render_institute_data_sync_page');
}, 99);
