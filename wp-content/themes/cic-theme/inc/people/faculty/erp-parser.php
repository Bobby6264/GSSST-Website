<?php
/** IIT Kharagpur public faculty profile extraction. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_erp_text($node)
{
    return trim(preg_replace('/\s+/u', ' ', $node->textContent));
}

/** Restore spacing for the known statement flattened by the ERP importer. */
function cic_erp_restore_statement_spacing($statement)
{
    $phrases = [
        'Optical Access Networks - System and Protocol Design, Performance Analysis',
        'Open Access Network, Video Distribution and Local Sharing, Optical Access Network Protection and Restoration',
        'Optical Backbone - Elastic Optical Networks, SDN for Optical Control Plane design',
        'Optical Wireless Network Design',
        'Wireless Network Performance Evaluation using Stocastic Geometry',
    ];
    return $statement === implode('', $phrases) ? implode(' ', $phrases) : $statement;
}

function cic_erp_section_items($node)
{
    $items = [];
    $xpath = new DOMXPath($node->ownerDocument);
    foreach ($xpath->query('.//li', $node) as $li) {
        $value = cic_erp_text($li);
        if ($value && strcasecmp($value, 'No Record Found.') !== 0) {
            $items[] = $value;
        }
    }
    if (!$items) {
        foreach ($xpath->query('.//p', $node) as $item) {
            $value = cic_erp_text($item);
            if ($value && strlen($value) < 1200 && strcasecmp($value, 'No Record Found.') !== 0) {
                $items[] = $value;
            }
        }
    }
    return array_values(array_unique($items));
}

function cic_erp_extract_section($xpath, $labels)
{
    foreach (
        $xpath->query(
            '//*[self::h2 or self::h3 or self::h4 or self::button or self::a or @role="tab"]',
        )
        as $label_node
    ) {
        $label = strtolower(cic_erp_text($label_node));
        if (!in_array($label, $labels, true)) {
            continue;
        }

        // Bootstrap and similar tab systems point to a panel by ID.
        $target =
            $label_node->getAttribute('data-bs-target') ?: $label_node->getAttribute('data-target');
        if (!$target) {
            $target = $label_node->getAttribute('href');
        }
        if (!$target) {
            $target = $label_node->getAttribute('aria-controls');
        }
        if ($target && $target[0] === '#') {
            $target = substr($target, 1);
        }
        if ($target && preg_match('/^[A-Za-z][A-Za-z0-9_-]*$/', $target)) {
            $panel = $xpath->query('//*[@id="' . $target . '"]')->item(0);
            if ($panel) {
                return $panel;
            }
        }

        // For headings, collect the section up to the next heading.
        if (preg_match('/^h([2-4])$/i', $label_node->nodeName, $current_level)) {
            $fragment = $label_node->ownerDocument->createElement('div');
            for ($next = $label_node->nextSibling; $next; $next = $next->nextSibling) {
                if (
                    $next instanceof DOMElement &&
                    preg_match('/^h([2-4])$/i', $next->nodeName, $next_level) &&
                    (int) $next_level[1] <= (int) $current_level[1]
                ) {
                    break;
                }
                $fragment->appendChild($next->cloneNode(true));
            }
            if (cic_erp_text($fragment)) {
                $label_node->ownerDocument->documentElement->appendChild($fragment);
                return $fragment;
            }
        }
    }
    return null;
}

/** ERP empty-state text can appear in the same markup as a student field. */
function cic_erp_student_field($value)
{
    if (!is_string($value)) {
        return '';
    }
    $value = trim(preg_replace('/\s+/u', ' ', $value));
    return preg_match('/^no records? found[.!]?$/iu', $value) ? '' : $value;
}

/** Read the current group and the alumni modal as separate student lists. */
function cic_erp_extract_students($xpath)
{
    $current = cic_erp_extract_student_panel($xpath, 'group_members', false);
    $alumni = cic_erp_extract_student_panel($xpath, 'alumni_members', true);

    return [
        'records' => array_slice(array_merge($current['records'], $alumni['records']), 0, 200),
        'found' => $current['found'] || $alumni['found'],
        'current_found' => $current['found'],
        'alumni_found' => $alumni['found'],
    ];
}

function cic_erp_extract_student_panel($xpath, $panel_id, $is_alumni)
{
    $students = [];
    $sections_found = false;
    $panel = $xpath->query('//*[@id="' . $panel_id . '"]')->item(0);
    if (!$panel) {
        return ['records' => [], 'found' => false];
    }

    // Exclude the modal title and footer when checking for an empty alumni list.
    $modal_body = $is_alumni
        ? $xpath
            ->query('.//*[contains(concat(" ", normalize-space(@class), " "), " modal-body ")]', $panel)
            ->item(0)
        : null;
    $panel_text = cic_erp_text($modal_body ?: $panel);
    $sections_found =
        trim($panel_text) === '' ||
        (bool) preg_match('/^No records? found[.!]?$/iu', trim($panel_text));

    // The Alumni members link sits above the current cards. Only the modal contains alumni.
    $heading_query = './/*[self::h2 or self::h3 or self::h4 or self::h5]';
    if (!$is_alumni) {
        $heading_query .= '[not(ancestor::*[@id="alumni_members"])]';
    }
    $headings = iterator_to_array($xpath->query($heading_query, $panel));
    foreach ($headings as $index => $heading) {
        $label = cic_erp_text($heading);
        if (
            !preg_match(
                '/^(ph\.?\s*d\.?|m\.?\s*tech|m\.?\s*s\.?|b\.?\s*tech|b\.?\s*s\.?|dual degree|research scholars?)\s+students?$/i',
                $label,
                $match,
            )
        ) {
            continue;
        }
        $sections_found = true;
        $programme = $match[1];
        $level = (int) substr($heading->nodeName, 1);
        for ($next_index = $index + 1; $next_index < count($headings); $next_index++) {
            $name_node = $headings[$next_index];
            if (
                preg_match('/^h([2-5])$/i', $name_node->nodeName, $next_level) &&
                (int) $next_level[1] <= $level
            ) {
                break;
            }
            if (!preg_match('/^h[4-5]$/i', $name_node->nodeName)) {
                continue;
            }
            $name = cic_erp_student_field(cic_erp_text($name_node));
            if (
                !$name ||
                strlen($name) > 120 ||
                stripos($name, 'student') !== false ||
                stripos($name, 'area of research') !== false
            ) {
                continue;
            }
            $card = $name_node->parentNode;
            $card_text = cic_erp_text($card);
            if (
                strlen($card_text) < strlen($name) + 8 &&
                $card->parentNode &&
                $xpath->query($heading_query, $card->parentNode)->length === 1
            ) {
                $card = $card->parentNode;
                $card_text = cic_erp_text($card);
            }
            $email_link = $xpath
                ->query('.//a[starts-with(translate(@href,"MAILTO","mailto"),"mailto:")]', $card)
                ->item(0);
            $email = $email_link
                ? rawurldecode(explode('?', substr($email_link->getAttribute('href'), 7), 2)[0])
                : '';
            $year = '';
            if (preg_match('/\s+\(((?:19|20)\d{2})\)\s*$/', $name, $year_match)) {
                $year = $year_match[1];
                $name = trim(preg_replace('/\s+\(((?:19|20)\d{2})\)\s*$/', '', $name));
            }
            if (!cic_erp_student_field($name)) {
                continue;
            }
            preg_match(
                '/Area of Research:\s*(.*?)(?=\s*Thesis Title:|$)/iu',
                $card_text,
                $research_match,
            );
            preg_match('/Thesis Title:\s*(.*)$/iu', $card_text, $thesis_match);
            $students[] = [
                'name' => $name,
                'programme' => $programme,
                'research' => cic_erp_student_field($research_match[1] ?? ''),
                'thesis' => cic_erp_student_field($thesis_match[1] ?? ''),
                'year' => $year,
                'email' => is_email($email) ? $email : '',
                'is_alumni' => $is_alumni,
            ];
        }
    }
    $unique = [];
    foreach ($students as $student) {
        $unique[strtolower($student['name'] . '|' . $student['programme'])] = $student;
    }
    return ['records' => array_values($unique), 'found' => $sections_found];
}

/** Read completed project list items from the institute's Completed Projects panel. */
function cic_erp_extract_completed_projects($xpath)
{
    $node = cic_erp_extract_section($xpath, ['completed projects']);
    return $node ? array_slice(cic_erp_section_items($node), 0, 200) : [];
}

function cic_erp_extract_profile_details($xpath)
{
    $details = [];
    foreach (
        [
            'description' => ['biography', 'short biography', 'about me'],
            'education' => ['education', 'educational qualifications'],
            'office' => ['office', 'office address'],
        ]
        as $field => $labels
    ) {
        $section = cic_erp_extract_section($xpath, $labels);
        $value = $section ? cic_erp_student_field(cic_erp_text($section)) : '';
        if ($value !== '') {
            $details[$field] = sanitize_text_field($value);
        }
    }

    // The profile contact block is separate from student cards and the institute footer.
    $contact = $xpath
        ->query('//*[contains(concat(" ", normalize-space(@class), " "), " con_bk ")]')
        ->item(0);
    if ($contact) {
        $phone = $xpath->query('.//a[starts-with(@href, "tel:")]', $contact)->item(0);
        $phone_row = $xpath
            ->query(
                './/p[.//*[contains(concat(" ", normalize-space(@class), " "), " fa-phone-alt ")]]',
                $contact,
            )
            ->item(0);
        $value = $phone
            ? sanitize_text_field(rawurldecode(substr($phone->getAttribute('href'), 4)))
            : ($phone_row ? cic_erp_text($phone_row) : '');
        if (preg_match('/^[+0-9(). -]{5,30}$/D', $value)) {
            $details['phone'] = $value;
        }
        foreach ($xpath->query('.//a[@href]', $contact) as $link) {
            if (
                !in_array(
                    strtolower(cic_erp_text($link)),
                    ['website', 'personal website', 'homepage'],
                    true,
                )
            ) {
                continue;
            }
            $value = esc_url_raw($link->getAttribute('href'), ['http', 'https']);
            if ($value && wp_parse_url($value, PHP_URL_HOST)) {
                $details['website_url'] = $value;
            }
            break;
        }
    }
    return $details;
}

function cic_erp_parse_profile($html)
{
    if (!class_exists('DOMDocument')) {
        return new WP_Error(
            'dom_missing',
            'The server needs the PHP DOM extension to read this profile.',
        );
    }
    $dom = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $dom->loadHTML('<?xml encoding="utf-8" ?>' . $html);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);
    $xpath = new DOMXPath($dom);

    $areas_node = cic_erp_extract_section($xpath, ['research areas']);
    $statement_node = cic_erp_extract_section($xpath, ['research statement']);
    $publications_node = cic_erp_extract_section($xpath, ['selected publications']);
    $projects_node = cic_erp_extract_section($xpath, ['current projects']);
    $student_result = cic_erp_extract_students($xpath);
    $completed_projects = cic_erp_extract_completed_projects($xpath);

    $areas_list = $areas_node ? $xpath->query('.//ul|.//ol', $areas_node)->item(0) : null;
    $areas = $areas_list
        ? cic_erp_section_items($areas_list)
        : ($areas_node
            ? cic_erp_section_items($areas_node)
            : []);
    $statement = $statement_node ? cic_erp_text($statement_node) : '';
    $publications = $publications_node ? cic_erp_section_items($publications_node) : [];
    $projects = $projects_node ? cic_erp_section_items($projects_node) : [];

    // Empty lists on the institute page mean there are no listed records.
    if ($statement && strcasecmp($statement, 'No Record Found.') === 0) {
        $statement = '';
    }
    return [
        'profile_details' => cic_erp_extract_profile_details($xpath),
        'research_areas' => array_slice($areas, 0, 30),
        'research_statement' => mb_substr($statement, 0, 10000),
        'selected_publications' => array_slice($publications, 0, 50),
        'current_projects' => array_slice($projects, 0, 50),
        'students' => $student_result['records'],
        'completed_projects' => $completed_projects,
        '_found' => [
            'research_areas' => (bool) $areas_node,
            'research_statement' => (bool) $statement_node,
            'selected_publications' => (bool) $publications_node,
            'current_projects' => (bool) $projects_node,
            'students' => $student_result['found'],
            'current_students' => $student_result['current_found'],
            'alumni_students' => $student_result['alumni_found'],
        ],
    ];
}
