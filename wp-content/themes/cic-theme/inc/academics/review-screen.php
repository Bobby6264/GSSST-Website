<?php
namespace GSSST\Review;
defined('ABSPATH') || exit();

add_action('admin_menu', function () {
    if (!allowed()) {
        return;
    }
    $hook = add_menu_page(
        'Academic Review',
        'Academic Review',
        'read',
        'cic-review',
        __NAMESPACE__ . '\\screen',
        'dashicons-chart-bar',
        4,
    );
    add_action('load-' . $hook, function () {
        if (!allowed()) {
            wp_die('Faculty or administrator access required.', '', ['response' => 403]);
        }
        nocache_headers();
        install();
        wp_enqueue_style(
            'cic-review',
            get_template_directory_uri() . '/assets/admin/academics/review.css',
            [],
            filemtime(get_template_directory() . '/assets/admin/academics/review.css'),
        );
        wp_enqueue_script(
            'cic-review',
            get_template_directory_uri() . '/assets/admin/academics/review.js',
            [],
            filemtime(get_template_directory() . '/assets/admin/academics/review.js'),
            true,
        );
        if (isset($_GET['download'])) {
            check_admin_referer('review-download');
            download(wp_unslash($_GET));
        }
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            check_admin_referer('review-save');
            $result = save(wp_unslash($_POST));
            if (is_wp_error($result)) {
                $GLOBALS['cic_review_error'] = $result->get_error_message();
                return;
            }
            wp_safe_redirect(url(['saved' => $result]));
            exit();
        }
    });
});

function screen()
{
    if (!allowed()) {
        wp_die('Faculty or administrator access required.', '', ['response' => 403]);
    }
    $filters = wp_unslash($_GET);
    $names = faculty();
    $types = array_merge(...array_values(TYPES));
    $me = get_current_user_id();
    echo '<div class="wrap review"><h1>Academic Review</h1>';
    if (isset($filters['edit']) || isset($filters['new'])) {
        editor($filters, $names, $types);
        echo '</div>';
        return;
    }
    [$rows, $stats] = report($filters);
    $people = array_map('absint', (array) ($filters['people'] ?? []));
    if (isset($filters['saved'])) {
        echo '<p role="status">Activity saved.</p>';
    }
    ?>
    <form method="get" action="<?= esc_url(admin_url('admin.php')) ?>" class="review-panel">
        <input type="hidden" name="page" value="cic-review">
        <div class="review-header">
            <h2>GSSST | Academic Review</h2>
            <button class="button review-export" name="download" value="1">Export to Excel</button>
            <a class="button button-primary" href="<?= esc_url(url(['new' => 1])) ?>">+ Add activity</a>
        </div>
        <div class="review-filters">
            <div>Faculty
                <details data-picker="All faculty">
                    <summary><?= esc_html($people ? member_names(['members'=>$people], $names) : 'All faculty') ?></summary>
                    <div class="review-options">
                        <button type="button" data-clear>All faculty</button>
                        <?php if (isset($names[$me])): ?>
                            <button type="button" data-mine="<?= (int)$me ?>">My summary</button>
                        <?php endif; ?>
                        <?php foreach ($names as $uid => $name): ?>
                            <label><input type="checkbox" name="people[]" value="<?= (int)$uid ?>" <?php checked(in_array($uid, $people,true)); ?>><?= esc_html($name) ?></label>
                        <?php endforeach; ?>
                    </div>
                </details>
            </div>
            <div>Activity
                <details data-picker="All entries">
                    <summary><?= empty($filters['types']) ? 'All entries' : count($stats).' selected' ?></summary>
                    <div class="review-options">
                        <button type="button" data-clear>All entries</button>
                        <?php foreach (TYPES as $group => $options): ?>
                            <fieldset data-review-group><legend><?= esc_html($group) ?></legend>
                            <?php foreach ($options as $key => $label): ?>
                                <label><input type="checkbox" name="types[]" value="<?= esc_attr($key) ?>" <?php checked(!empty($filters['types']) && isset($stats[$key])); ?>><?= esc_html($label) ?></label>
                            <?php endforeach; ?>
                            </fieldset>
                        <?php endforeach; ?>
                    </div>
                </details>
            </div>
        </div>
        <div class="review-grid">
            <label>From<input type="month" name="from" value="<?= esc_attr($filters['from'] ?? '') ?>"></label>
            <label>To (optional)<input type="month" name="to" value="<?= esc_attr($filters['to'] ?? '') ?>"></label>
            <label>Date basis<select name="basis">
                <?php foreach (['activity'=>'Activity date','added'=>'Date added','updated'=>'Last updated'] as $key=>$label): ?>
                    <option value="<?= esc_attr($key) ?>" <?php selected($filters['basis'] ?? 'activity',$key); ?>><?= esc_html($label) ?></option>
                <?php endforeach; ?>
            </select></label>
        </div>
        <p>Leave dates blank for all records through today. Both selected months are included.</p>
        <button class="button button-primary" type="submit">Apply filters</button>
        <a class="button" href="<?= esc_url(url()) ?>">Reset</a>
        <?php wp_nonce_field('review-download', '_wpnonce', false); ?>
    </form>
    <section class="review-panel">
        <table class="review-summary">
            <thead><tr><th scope="col">Selected statistics</th><th scope="col">Total</th></tr></thead>
            <tbody>
            <?php foreach ($stats as $key => [$count, $amount, $q1]):
                if (!$count) continue;
                ?>
                <tr>
                    <th scope="row"><?= esc_html($types[$key]) ?>
                        <?php if ($key === 'journal'): ?>(<?= (int)$q1 ?> in Q1)<?php endif; ?>
                    </th>
                    <td><?= (int)$count ?><?php if ($amount !== null): ?> · ₹<?= esc_html((string)($amount / 100000)) ?> lakh<?php endif; ?></td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?>
                <tr><td colspan="2">No matching activities. Only entries submitted in this portal appear here.</td></tr>
            <?php endif; ?>
            </tbody>
        </table>
        <p>Shared work counts once. Programme revenue is grouped by launch date.</p>
    </section>
    <?php
    if (!$rows) {
        echo '</div>';
        return;
    }
    echo '<details class="review-panel"><summary>View all matching entries (' . count($rows) . ')</summary>';
    foreach ($rows as $row) {
        echo '<details class="review-panel"><summary>' .
            esc_html($row['activity'] . ' · ' . $types[$row['kind']] . ' · ' . $row['title']) .
            '</summary>';
        echo '<p>' . esc_html(member_names($row, $names)) . '</p>';
        foreach (
            ['reference' => 'Reference / DOI'] +
                fields($row['kind']) + ['added' => 'Added', 'updated' => 'Updated']
            as $key => $label
        ) {
            if ($row[$key] !== '') {
                echo '<p>' . esc_html($label . ' — ' . $row[$key]) . '</p>';
            }
        }
        if (is_review_admin() || (int) $row['owner'] === $me) {
            echo '<a class="button" href="' .
                esc_url(url(['edit' => $row['id']])) .
                '">Edit entry</a>';
        }
        echo '</details>';
    }
    echo '</details></div>';
}

function member_names($row, $names)
{
    return implode(
        ', ',
        array_map(fn($id) => $names[$id] ?? 'Former faculty #' . $id, $row['members']),
    );
}

function editor($filters, $names, $types)
{
    if (!allowed()) {
        wp_die('Faculty or administrator access required.', '', ['response' => 403]);
    }
    $id = absint($filters['edit'] ?? 0);
    $data = [];
    $owner = is_review_admin() ? 0 : get_current_user_id();
    if ($id) {
        $record = editable_entry($id);
        if (!$record) {
            wp_die('You cannot edit this entry.', '', ['response' => 403]);
        }
        $owner = (int) $record['owner'];
        $data = $record + json_decode($record['details'], true);
    }
    if (isset($GLOBALS['cic_review_error'])) {
        echo '<p role="alert">' . esc_html($GLOBALS['cic_review_error']) . '</p>';
        $data = wp_unslash($_POST);
    }
    $kind = $data['kind'] ?? ($filters['new'] ?? '');
    echo '<p><a href="' . esc_url(url()) . '">← Academic Review</a></p>';
    if (!isset($types[$kind])) {
        echo '<h2>Choose an activity</h2>';
        foreach (TYPES as $group => $options) {
            echo '<h3>' . esc_html($group) . '</h3>';
            foreach ($options as $key => $label) {
                echo '<a class="button" href="' .
                    esc_url(url(['new' => $key])) .
                    '">' .
                    esc_html($label) .
                    '</a> ';
            }
        }
        return;
    }
    $dates = [
        'proposal' => 'Submission',
        'sanction' => 'Sanction',
        'industry' => 'Receipt',
        'filed' => 'Filing',
        'licensed' => 'Licensing',
        'visit' => 'Visit start',
    ];
    $date_label =
        $dates[$kind] ??
        (isset(TYPES['Programmes launched'][$kind])
            ? 'Launch'
            : (isset(TYPES['Publications'][$kind])
                ? 'Publication'
                : 'Activity'));
    ?>
    <form method="post" class="review-panel">
    <h2><?= esc_html($types[$kind]) ?></h2>
    <p>Visible to faculty and administrators. Add shared work once and select your collaborators. <?php if (isset(TYPES['Research projects'][$kind])): ?>Record each project stage separately using the same reference.<?php endif; ?></p>
    <?php wp_nonce_field('review-save'); ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="kind" value="<?= esc_attr($kind) ?>">
    <div class="review-grid">
    <?php foreach (
        [
            'title' => 'Title',
            'activity' => $date_label . ' date',
            'reference' => match ($kind) {
                'filed' => 'Patent application reference',
                'licensed' => 'Licence reference',
                default => 'Reference / DOI',
            },
        ] + fields($kind)
        as $key => $label
    ):

        $required =
            in_array($key, ['title', 'activity']) ||
            ($key === 'reference' && isset(TYPES['Patents'][$kind]));
        $type = in_array($key, ['activity', 'receipt', 'end']) ? 'date' : 'text';
        ?>
        <label><?= esc_html($label . ($required ? " *" : "")) ?>
        <?php if ($key === 'quartile'): ?>
        <select name="quartile"><option value="">Unspecified</option>
        <?php foreach (['Q1', 'Q2', 'Q3', 'Q4'] as $q): ?><option <?php selected(
    $data[$key] ?? '',
    $q,
); ?>><?= $q ?></option><?php endforeach; ?></select>
        <?php else: ?>
        <input type="<?= $type ?>" name="<?= $key ?>" maxlength="500" value="<?= esc_attr(
    $data[$key] ?? '',
) ?>" <?= $required ? 'required' : '' ?>>
        <?php endif; ?></label>
    <?php
    endforeach; ?></div>
    <?php if (!$id && is_review_admin()): ?>
        <label>Faculty owner *
            <select name="owner" required>
                <option value="">Choose a faculty member</option>
                <?php foreach ($names as $uid => $name): ?>
                    <option value="<?= (int) $uid ?>" <?php selected($data['owner'] ?? '', $uid); ?>><?= esc_html($name) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
    <?php else: ?>
        <p>Faculty owner · <?= esc_html($names[$owner] ?? 'Former faculty') ?></p>
    <?php endif; ?>
    <p>Required fields marked *</p>
    <details><summary>Additional faculty</summary>
    <?php foreach ($names as $uid => $name):
        if ($uid === $owner) {
            continue;
        } ?>
    <label><input type="checkbox" name="members[]" value="<?= intval($uid) ?>" <?php checked(
    in_array($uid, $data['members'] ?? []),
); ?>><?= esc_html($name) ?></label>
    <?php
    endforeach; ?></details>
    <p><button class="button button-primary">Save activity</button></p></form>
    <?php
}
