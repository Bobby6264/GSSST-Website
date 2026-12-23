<?php
defined('ABSPATH') || exit();

// Use the same public visibility for visitors, faculty and administrators.
$faculty = cic_get_faculty_members();
$projects = cic_academic_projects($faculty, 0);
$statuses = array_count_values(array_column($projects, 'status'));
$publications = [];
foreach ($faculty as $member) {
    foreach ($member['selected_publications'] as $citation) {
        $title = preg_replace('/ by .+\(\d{4}\)\s*$/u', '', $citation);
        $publications[cic_project_title_key($title)] = true;
    }
}
foreach (get_posts([
    'post_type' => 'cic_publication',
    'post_status' => 'publish',
    'has_password' => false,
    'numberposts' => -1,
]) as $paper) {
    if (cic_user_can_access_project($paper->ID, 0)) {
        $publications[cic_project_title_key($paper->post_title)] = true;
    }
}
unset($publications['']);
$students = cic_student_directory_records();
$former = count(array_filter($students, static fn($s) => $s['status'] === 'Former Student'));
$count = static function ($type) {
    return count(get_posts([
        'post_type' => $type,
        'post_status' => 'publish',
        'has_password' => false,
        'numberposts' => -1,
        'fields' => 'ids',
    ]));
};
$groups = [
    'Research' => [
        ['Projects', count($projects), '/research/#projects'],
        ['Selected publications', count($publications), '/faculty/'],
        ['Laboratories', $count('cic_lab'), '/research/#laboratories'],
        ['Research areas', $count('cic_research_area'), '/research/'],
    ],
    'People' => [
        ['Faculty', count($faculty), '/faculty/'],
        ['Current students', count($students) - $former, '/students/'],
        ['Former students', $former, '/alumni/'],
        ['Staff', $count('cic_staff'), '/staff/'],
    ],
];
get_header();
?>
<main id="main-content" class="department-content-page academics-overview school-statistics">
    <header class="department-page-hero academics-hero">
        <canvas class="academics-hero-canvas" aria-hidden="true"></canvas>
        <div class="container"><h1><?php the_title(); ?></h1></div>
    </header>
    <div class="container programme-content entry-content">
        <a href="<?= esc_url(home_url('/academics/')) ?>">← Academics</a>
        <?php while (have_posts()): the_post(); the_content(); endwhile; ?>
        <?php foreach ($groups as $heading => $cards): ?>
        <section>
            <h2><?= esc_html($heading) ?></h2>
            <div class="school-stat-grid">
            <?php foreach ($cards as [$label, $value, $path]): ?>
                <a href="<?= esc_url(home_url($path)) ?>">
                    <span><?= esc_html($label) ?></span>
                    <strong><?= esc_html(number_format_i18n($value)) ?></strong>
                </a>
            <?php endforeach; ?>
            </div>
            <?php if ($heading === 'Research' && $projects): ?>
            <div class="academic-programme-card">
                <h3>Project status</h3>
                <?php foreach (['current' => 'Ongoing', 'completed' => 'Completed'] as $status => $label):
                    $value = $statuses[$status] ?? 0; ?>
                    <label class="school-stat-bar">
                        <?= esc_html($label) ?>
                        <progress value="<?= (int) $value ?>" max="<?= count($projects) ?>"></progress>
                        <strong><?= (int) $value ?></strong>
                    </label>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
        </section>
        <?php endforeach; ?>
        <p>Totals cover all years in the public directories and faculty profiles. Projects and selected
        publications are counted by distinct title. Student counts reflect directory entries by degree.</p>
    </div>
</main>
<?php get_footer(); ?>
