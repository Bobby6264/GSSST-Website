<?php
namespace GSSST\Review;
defined('ABSPATH') || exit();

const TYPES = [
    'Research projects' => [
        'proposal' => 'Proposal submitted',
        'sanction' => 'Project sanctioned',
        'industry' => 'Consultancy / industry funding',
    ],
    'Publications' => [
        'journal' => 'Journal article',
        'conference' => 'Conference paper',
        'chapter' => 'Book chapter',
    ],
    'Patents' => ['filed' => 'Patent filed', 'licensed' => 'Patent licensed'],
    'Programmes launched' => [
        'workshop' => 'Workshop / seminar',
        'event' => 'Conference launched',
        'course' => 'Short-term course',
        'other' => 'Other programme',
    ],
    'Collaborations' => [
        'company' => 'Industry collaboration',
        'international' => 'International academic collaboration',
        'domestic' => 'Domestic academic collaboration',
        'visit' => 'Foreign faculty visit',
    ],
];

function is_review_admin()
{
    return current_user_can('manage_options') &&
        in_array('administrator', wp_get_current_user()->roles, true);
}

function allowed()
{
    return current_user_can('read') &&
        (is_review_admin() || cic_is_faculty_manager(wp_get_current_user()));
}

function editable_entry($id)
{
    global $wpdb;
    if (!allowed()) {
        return null;
    }
    $table = table();
    $entry = $wpdb->get_row($wpdb->prepare("SELECT * FROM $table WHERE id=%d", $id), ARRAY_A);
    return $entry && (is_review_admin() || (int) $entry['owner'] === get_current_user_id())
        ? $entry : null;
}

function url($args = [])
{
    return add_query_arg(['page' => 'cic-review'] + $args, admin_url('admin.php'));
}

function table()
{
    global $wpdb;
    return $wpdb->prefix . 'cic_review';
}

// No public post, REST route, search index or attachment for confidential records.
function install()
{
    global $wpdb;
    if (get_option('cic_review_schema') === '1') {
        return;
    }
    $table = table();
    $ok = $wpdb->query(
        "CREATE TABLE IF NOT EXISTS $table (
        id bigint unsigned AUTO_INCREMENT PRIMARY KEY,
        owner bigint unsigned NOT NULL,
        fingerprint char(64) NOT NULL UNIQUE,
        kind varchar(24) NOT NULL,
        activity date NOT NULL,
        added datetime NOT NULL,
        updated datetime NOT NULL,
        details longtext NOT NULL,
        KEY activity (activity), KEY added (added), KEY updated (updated)
    ) " . $wpdb->get_charset_collate(),
    );
    if ($ok === false) {
        wp_die('Could not initialise academic review.');
    }
    update_option('cic_review_schema', '1');
}

function faculty()
{
    return wp_list_pluck(
        get_users(['role' => 'faculty', 'orderby' => 'display_name']),
        'display_name',
        'ID',
    );
}

function valid_date($value)
{
    return preg_match('/^[1-9]\d{3}-\d\d-\d\d$/D', $value) &&
        checkdate(substr($value, 5, 2), substr($value, 8, 2), substr($value, 0, 4));
}

function fields($kind)
{
    if (isset(TYPES['Research projects'][$kind])) {
        return [
            'pi' => 'Principal investigator',
            'partner' => 'Funding agency / company',
            'amount' => 'Amount (₹ lakh)',
        ];
    }
    if (isset(TYPES['Publications'][$kind])) {
        return ['partner' => 'Journal / conference / book'] +
            ($kind === 'journal'
                ? [
                    'quartile' => 'Quartile',
                    'source' => 'Ranking source',
                    'ranking' => 'Ranking year',
                ]
                : []);
    }
    if (isset(TYPES['Programmes launched'][$kind])) {
        return ['amount' => 'Revenue received (₹ lakh)', 'receipt' => 'Receipt date'];
    }
    if (isset(TYPES['Collaborations'][$kind])) {
        return ['partner' => 'Partner institution / company', 'output' => 'Activity or output'] +
            ($kind === 'visit' ? ['end' => 'Visit end date'] : []);
    }
    return [];
}

function save($input)
{
    global $wpdb;
    if (!allowed()) {
        return new \WP_Error('access', 'Faculty or administrator access required.');
    }
    $id = absint($input['id'] ?? 0);
    $kind = sanitize_key($input['kind'] ?? '');
    $date = sanitize_text_field($input['activity'] ?? '');
    $table = table();
    $entry = $id ? editable_entry($id) : null;
    if ($id && !$entry) {
        return new \WP_Error('access', 'You cannot edit this entry.');
    }
    // Administrators can submit on behalf of faculty. Edits never transfer ownership.
    $owner = $entry ? (int) $entry['owner'] : get_current_user_id();
    if (!$id && is_review_admin()) {
        $owner = absint($input['owner'] ?? 0);
        if (!isset(faculty()[$owner])) {
            return new \WP_Error('invalid', 'Choose the faculty member who owns this entry.');
        }
    }
    if (!isset(array_merge(...array_values(TYPES))[$kind]) || !valid_date($date)) {
        return new \WP_Error('invalid', 'Choose an activity and a valid date.');
    }
    if ($date > current_time('Y-m-d')) {
        return new \WP_Error('invalid', 'Enter the date of an activity that has already taken place.');
    }
    $d = [];
    foreach (['title' => '', 'reference' => ''] + fields($kind) as $key => $label) {
        $d[$key] = sanitize_text_field($input[$key] ?? '');
        if (mb_strlen($d[$key]) > 500) {
            return new \WP_Error('invalid', 'Limit each field to 500 characters.');
        }
    }
    $members = array_unique(
        array_merge([$owner], array_map('absint', (array) ($input['members'] ?? []))),
    );
    if (
        array_diff($members, array_keys(faculty())) ||
        $d['title'] === '' ||
        (in_array($kind, ['filed', 'licensed'], true) && !$d['reference'])
    ) {
        return new \WP_Error('invalid', 'Check the title, faculty and patent reference.');
    }
    $d['members'] = array_values($members);
    if (($d['amount'] ?? '') !== '' && !preg_match('/^\d{1,9}(?:\.\d{1,5})?$/D', $d['amount'])) {
        return new \WP_Error(
            'invalid',
            'Enter a nonnegative amount in lakh with up to five decimal places.',
        );
    }
    if (
        isset($d['receipt']) &&
        (($d['amount'] !== '') !== ($d['receipt'] !== '') ||
            ($d['receipt'] !== '' && (!valid_date($d['receipt']) || $d['receipt'] > current_time('Y-m-d'))))
    ) {
        return new \WP_Error(
            'invalid',
            'Enter both revenue and receipt date, or leave both blank.',
        );
    }
    if (isset($d['end']) && $d['end'] !== '' && (!valid_date($d['end']) || $d['end'] < $date)) {
        return new \WP_Error('invalid', 'The visit must end on or after its start.');
    }
    if (
        $kind === 'journal' &&
        (!in_array($d['quartile'], ['', 'Q1', 'Q2', 'Q3', 'Q4'], true) ||
            ($d['quartile'] && (!$d['source'] || !preg_match('/^[12]\d{3}$/D', $d['ranking']))))
    ) {
        return new \WP_Error(
            'invalid',
            'Include the source and four-digit ranking year for a quartile.',
        );
    }
    // A project can be proposed and sanctioned under the same reference.
    $key = $d['reference'] !== '' ? $d['reference'] : $date . '|' . $d['title'];
    $row = [
        'kind' => $kind,
        'activity' => $date,
        'updated' => current_time('mysql'),
        'details' => wp_json_encode($d),
        'fingerprint' => hash('sha256', $kind . '|' . strtolower($key)),
    ];
    $previous = $wpdb->suppress_errors();
    $result = $id
        ? $wpdb->update($table, $row, ['id' => $id, 'owner' => $owner])
        : $wpdb->insert($table, $row + ['owner' => $owner, 'added' => $row['updated']]);
    $wpdb->suppress_errors($previous);
    if ($result === false) {
        return new \WP_Error(
            'save',
            'Could not save. Check for a duplicate activity with this reference or title and date.',
        );
    }
    return $id ?: $wpdb->insert_id;
}

function report($input)
{
    global $wpdb;
    if (!allowed()) {
        wp_die('Faculty or administrator access required.', '', ['response' => 403]);
    }
    $basis = $input['basis'] ?? 'activity';
    $from = $input['from'] ?? '';
    $to = $input['to'] ?? '';
    $people = array_map('absint', (array) ($input['people'] ?? []));
    $types = array_merge(...array_values(TYPES));
    $selected = (array) ($input['types'] ?? []);
    if (
        !in_array($basis, ['activity', 'added', 'updated'], true) ||
        ($from !== '' && !valid_date($from . '-01')) ||
        ($to !== '' && !valid_date($to . '-01')) ||
        ($from && $to && $from > $to) ||
        array_diff($selected, array_keys($types)) ||
        array_diff($people, array_keys(faculty()))
    ) {
        wp_die('Invalid review filters. Check the months and selections.');
    }
    $start = $from ? $from . '-01' : '1000-01-01';
    $end = $to ? gmdate('Y-m-t', strtotime($to . '-01 UTC')) : current_time('Y-m-d');
    $table = table();
    $rows = $stats = [];
    foreach ($types as $key => $label) {
        if (!$selected || in_array($key, $selected, true)) {
            $stats[$key] = [0, null, 0];
        }
    }
    $sql = $wpdb->prepare(
        "SELECT * FROM $table WHERE $basis BETWEEN %s AND %s ORDER BY $basis DESC,id DESC",
        $start,
        $end . ' 23:59:59',
    );
    $records = $wpdb->get_results($sql, ARRAY_A);
    if ($wpdb->last_error) {
        wp_die('Could not load review entries.');
    }
    foreach ($records as $row) {
        $k = $row['kind'];
        $d = json_decode($row['details'], true);
        if (!isset($stats[$k]) || ($people && !array_intersect($people, $d['members']))) {
            continue;
        }
        unset($row['details'], $row['fingerprint']);
        $rows[] = $row + $d;
        $stats[$k][0]++;
        if (($d['amount'] ?? '') !== '') {
            $stats[$k][1] += (int) round($d['amount'] * 100000);
        }
        if (($d['quartile'] ?? '') === 'Q1') {
            $stats[$k][2]++;
        }
    }
    return [$rows, $stats];
}

require_once __DIR__ . '/review-export.php';
require_once __DIR__ . '/review-screen.php';
