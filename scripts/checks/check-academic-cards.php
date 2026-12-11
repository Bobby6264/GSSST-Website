<?php
/** Read-only checks for academic cards. Run through the WordPress Docker container. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require '/var/www/html/wp-load.php';
$checks = [];
$admins = get_users(['role' => 'administrator', 'number' => 1]);
wp_set_current_user($admins[0]->ID);
$type = get_post_type_object('cic_academic_card');
$checks['administrator_can_manage_cards'] = current_user_can($type->cap->create_posts);
wp_set_current_user(0);
$checks['anonymous_cannot_manage_cards'] = !current_user_can($type->cap->create_posts);
foreach (get_users(['role' => 'faculty', 'number' => 1]) as $faculty) {
    wp_set_current_user($faculty->ID);
    $checks['faculty_cannot_manage_cards'] = !current_user_can($type->cap->create_posts);
}
wp_set_current_user(0);
$clean = cic_sanitize_academic_card([
    'description' => '<script>alert(1)</script>Text',
    'links' => [
        ['label' => 'Unsafe', 'url' => 'javascript:alert(1)'],
        ['label' => '<b>Course</b>', 'url' => 'https://example.com/course'],
    ],
    'pdf_id' => get_page_by_path('academics')->ID,
]);
$checks['unsafe_urls_rejected'] =
    count($clean['links']) === 1 && $clean['links'][0]['label'] === 'Course';
$checks['non_pdf_attachment_rejected'] = $clean['pdf_id'] === 0;
$checks['description_sanitized'] = strpos($clean['description'], '<script>') === false;
$result = wp_remote_get('http://127.0.0.1/academics/', [
    'headers' => [
        'Host' =>
            wp_parse_url(home_url(), PHP_URL_HOST) .
            (wp_parse_url(home_url(), PHP_URL_PORT)
                ? ':' . wp_parse_url(home_url(), PHP_URL_PORT)
                : ''),
    ],
]);
$html = wp_remote_retrieve_body($result);
$checks['academics_public_200'] = wp_remote_retrieve_response_code($result) === 200;
$checks['no_sample_programme_details'] = !preg_match(
    '/Existing programme details|illustrative|local examples/i',
    $html,
);
$checks['official_curriculum_link'] = strpos($html, 'splCode=GS1') !== false;
$checks['document_controls'] =
    strpos($html, 'data-pdf-zoom') !== false && strpos($html, 'data-pdf-download') !== false;
$checks['native_page_editor'] = !use_block_editor_for_post(get_page_by_path('academics'));
$checks['direct_academics_navigation'] = false;
if ($html !== '') {
    $document = new DOMDocument();
    $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
    $xpath = new DOMXPath($document);
    $academics_link = $xpath
        ->query(
            '//ul[@class="top-nav-links"]/li/a[span[translate(normalize-space(.), "ABCDEFGHIJKLMNOPQRSTUVWXYZ", "abcdefghijklmnopqrstuvwxyz")="academics"]]',
        )
        ->item(0);
    $checks['direct_academics_navigation'] =
        $academics_link &&
        $academics_link->getAttribute('href') === home_url('/academics/') &&
        !$academics_link->hasAttribute('aria-haspopup');
}
foreach ($checks as $label => $passed) {
    echo ($passed ? 'PASS ' : 'FAIL ') . $label . "\n";
}
exit(in_array(false, $checks, true) ? 1 : 0);
