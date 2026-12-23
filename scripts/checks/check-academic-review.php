<?php
namespace GSSST\Review;
// Run with docker compose exec -T wordpress php < scripts/checks/check-academic-review.php > /tmp/review.xlsx
if (PHP_SAPI !== 'cli') {
    exit();
}
require '/var/www/html/wp-load.php';
require_once ABSPATH . 'wp-admin/includes/file.php';
function verify($test, $label)
{
    if (!$test) {
        throw new \Exception($label);
    }
    file_put_contents('php://stderr', "OK $label\n");
}
global $wpdb;
verify(count(faculty()) >= 2, 'two faculty available');
[$a, $b] = array_keys(faculty());
wp_set_current_user(0);
verify(!allowed() && is_wp_error(save([])), 'anonymous blocked');
$admins = get_users(['role' => 'administrator', 'fields' => 'ID', 'number' => 1]);
if ($admins) {
    wp_set_current_user($admins[0]);
    verify(allowed(), 'administrator access');
}
wp_set_current_user($a);
verify(allowed(), 'faculty access');
install();
$t = table();
$ddl = $wpdb->get_row("SHOW CREATE TABLE $t", ARRAY_N)[1];
verify(
    false !== $wpdb->query(str_replace('CREATE TABLE', 'CREATE TEMPORARY TABLE', $ddl)),
    'isolated test table',
);
$x = [
    'kind' => 'proposal',
    'members' => [$b],
    'activity' => '2025-01-31',
    'title' => '=1+1 & research',
    'amount' => '12.5',
    'reference' => 'R-1',
];
$id = save($x);
verify(is_int($id), 'create');
verify(is_wp_error(save($x)), 'duplicate blocked');
$x['kind'] = 'sanction';
$x['activity'] = '2025-02-01';
verify(is_int(save($x)), 'separate sanction');
wp_set_current_user($b);
verify(is_wp_error(save(['id' => $id] + $x)), 'non-owner blocked');
$f = ['from' => '2025-01', 'to' => '2025-01', 'people' => [$a, $b], 'types' => ['proposal']];
[$rows, $s] = report($f);
verify(count($rows) === 1 && $s['proposal'][1] === 1250000, 'shared count, month and amount');
verify(count(report(['basis' => 'added', 'from' => current_time('Y-m')])[0]) === 2, 'added date');
ob_start();
screen();
$html = ob_get_clean();
verify(
    !str_contains($html, 'Edit entry') && str_contains($html, 'Export to Excel'),
    'read only summary',
);
wp_set_current_user($a);
verify(
    save(['id' => $id, 'kind' => 'proposal', 'activity' => '2025-01-31'] + $x) === $id,
    'owner edit',
);
ob_start();
editor(['edit' => $id], faculty(), array_merge(...array_values(TYPES)));
$html = ob_get_clean();
verify(str_contains($html, 'Save activity'), 'edit form');
verify(
    is_wp_error(save(['kind' => 'journal', 'quartile' => 'Q1'] + $x)),
    'ranking source required',
);
verify(
    is_int(
        save(
            ['kind' => 'journal', 'quartile' => 'Q1', 'source' => 'Test', 'ranking' => '2025'] + $x,
        ),
    ),
    'journal',
);
verify(report(['types' => ['journal']])[1]['journal'][2] === 1, 'Q1 count');
verify(is_wp_error(save(['kind' => 'filed', 'reference' => ''] + $x)), 'patent reference required');
verify(
    count(report(['basis' => 'updated', 'from' => current_time('Y-m')])[0]) === 3,
    'modified date',
);
verify(is_wp_error(save(['kind'=>'visit', 'end'=>'2025-01-01'] + $x)), 'visit dates');
verify(is_wp_error(save(['kind'=>'course'] + $x)), 'receipt date required for revenue');
foreach (array_merge(...array_values(TYPES)) as $kind => $label) {
    if (in_array($kind, ['proposal', 'sanction', 'journal'], true)) continue;
    verify(is_int(save(['kind'=>$kind, 'receipt'=>'2025-03-01', 'end'=>'2025-02-02'] + $x)), $label);
}
verify(count(report(['people'=>[$a, $b]])[0]) === 16, 'all types counted once');
verify(count(report(['types'=>['filed','licensed']])[0]) === 2, 'combined patent filter');
ob_start();
screen();
$html = ob_get_clean();
verify(str_contains($html, 'View all matching entries (16)') && str_contains($html, 'Edit entry'), 'owner report');
verify(str_contains($html, '₹12.5 lakh') && str_contains($html, '1 in Q1'), 'summary totals');
if ($admins) {
    wp_set_current_user($admins[0]);
    verify(is_wp_error(save($x)), 'administrator must choose a faculty owner');
    $new = save(['owner' => $b, 'reference' => 'ADMIN-1', 'activity' => '2025-03-01'] + $x);
    verify(is_int($new) && (int) editable_entry($new)['owner'] === $b, 'admin creates for faculty');
    verify(save(['id' => $new, 'owner' => $a, 'reference' => 'ADMIN-1', 'amount' => '20'] + $x) === $new,
        'administrator edits another account’s entry');
    verify((int) editable_entry($new)['owner'] === $b, 'admin edit preserves owner');
    verify(count(report([])[0]) === 17, 'admin department summary');
    ob_start();
    editor(['new' => 'proposal'], faculty(), array_merge(...array_values(TYPES)));
    $html = ob_get_clean();
    verify(str_contains($html, 'name="owner"'), 'admin owner control');
    wp_set_current_user($a);
    verify(!editable_entry($new), 'other faculty still blocked');
    wp_set_current_user($b);
    verify((bool) editable_entry($new), 'assigned faculty can edit');
    wp_set_current_user($admins[0]);
}
download($f);
