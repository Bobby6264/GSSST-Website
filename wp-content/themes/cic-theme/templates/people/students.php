<?php
get_header();
$search =
    isset($_GET['student_search']) && is_string($_GET['student_search'])
        ? sanitize_text_field(wp_unslash($_GET['student_search']))
        : '';
$degree =
    isset($_GET['student_degree']) && is_string($_GET['student_degree'])
        ? cic_student_degree_key(sanitize_text_field(wp_unslash($_GET['student_degree'])))
        : '';
$statuses = ['' => 'All statuses', 'current' => 'Current students', 'alumni' => 'Alumni'];
$status =
    isset($_GET['student_status']) && is_string($_GET['student_status'])
        ? sanitize_key(wp_unslash($_GET['student_status']))
        : '';
if (!isset($statuses[$status])) {
    $status = '';
}
$requested_page =
    isset($_GET['student_page']) && is_string($_GET['student_page'])
        ? max(1, (int) $_GET['student_page'])
        : 1;
$records = cic_student_directory_records();
$degree_labels = ['ms' => 'MS', 'phd' => 'PHD'];
$degrees = [];
foreach ($records as $record) {
    if ($record['degree'] !== '') {
        $key = cic_student_degree_key($record['degree']);
        $degrees[$key] ??= $degree_labels[$key] ?? $record['degree'];
    }
}
natcasesort($degrees);
if (!isset($degrees[$degree])) {
    $degree = '';
}

$degree_counts = array_fill_keys(array_keys($degrees), 0);
$status_counts = array_fill_keys(array_keys($statuses), 0);
$filtered = [];
$search_count = 0;
foreach ($records as $record) {
    $record_degree = cic_student_degree_key($record['degree']);
    $search_text = implode(' ', [
        $record['name'],
        $record['degree'],
        $degree_labels[$record_degree] ?? '',
        $record['research'],
        $record['status'],
        $record['years'],
        $record['email'],
    ]);
    if ($search !== '' && mb_stripos($search_text, $search) === false) {
        continue;
    }
    $record_status = $record['status'] === 'Former Student' ? 'alumni' : 'current';
    $matches_degree = $degree === '' || $record_degree === $degree;
    $matches_status = $status === '' || $record_status === $status;
    if ($matches_status) {
        $search_count++;
        if (isset($degree_counts[$record_degree])) {
            $degree_counts[$record_degree]++;
        }
    }
    if ($matches_degree) {
        $status_counts['']++;
        $status_counts[$record_status]++;
    }
    if ($matches_degree && $matches_status) {
        $filtered[] = $record;
    }
}

$per_page = 30;
$total_pages = max(1, (int) ceil(count($filtered) / $per_page));
$current_page = min($requested_page, $total_pages);
$offset = ($current_page - 1) * $per_page;
$students = array_slice($filtered, $offset, $per_page);
$page_url = get_permalink();
$search_url =
    $search === '' ? $page_url : add_query_arg('student_search', rawurlencode($search), $page_url);
$degree_url =
    $degree === ''
        ? $search_url
        : add_query_arg('student_degree', rawurlencode($degree), $search_url);
$status_url = $status === '' ? $search_url : add_query_arg('student_status', $status, $search_url);
$filtered_url =
    $status === '' ? $degree_url : add_query_arg('student_status', $status, $degree_url);
$intro = get_post_field('post_content', get_queried_object_id(), 'raw');
$intro =
    trim($intro) === ''
        ? 'Research scholars at the G.S. Sanyal School of Telecommunication, IIT Kharagpur.'
        : $intro;
?>
<main id="main-content" class="department-content-page students-directory">
    <?php get_template_part('templates/shared/directory-hero', null, [
        'title' => get_the_title(),
        'description_html' => apply_filters('the_content', $intro),
    ]); ?>
    <div class="container department-directory-body">
        <section aria-label="Student directory">
            <div class="directory-search-controls students-toolbar">
                <div class="students-filter-groups">
                    <nav class="students-filters" aria-label="Filter by degree">
                        <?php foreach (['' => 'All degrees'] + $degrees as $key => $label):

                            $key = (string) $key;
                            $filter_url =
                                $key === ''
                                    ? $status_url
                                    : add_query_arg(
                                        'student_degree',
                                        rawurlencode($key),
                                        $status_url,
                                    );
                            $count = $key === '' ? $search_count : $degree_counts[$key];
                            ?>
                            <a href="<?php echo esc_url($filter_url); ?>"<?php if (
    $key === $degree
) {
    echo ' aria-current="true"';
} ?>><?php echo esc_html($label); ?> <span><?php echo esc_html(
     number_format_i18n($count),
 ); ?></span></a>
                        <?php
                        endforeach; ?>
                    </nav>
                    <nav class="students-filters" aria-label="Filter by student status">
                        <?php foreach ($statuses as $key => $label):
                            $filter_url =
                                $key === ''
                                    ? $degree_url
                                    : add_query_arg('student_status', $key, $degree_url); ?>
                            <a href="<?php echo esc_url($filter_url); ?>"<?php if (
    $key === $status
) {
    echo ' aria-current="true"';
} ?>><?php echo esc_html($label); ?> <span><?php echo esc_html(
     number_format_i18n($status_counts[$key]),
 ); ?></span></a>
                        <?php
                        endforeach; ?>
                    </nav>
                </div>
                <form class="students-search-form" method="get" action="<?php echo esc_url(
                    $page_url,
                ); ?>">
                    <?php if (!get_option('permalink_structure')): ?>
                        <input type="hidden" name="page_id" value="<?php echo esc_attr(
                            get_queried_object_id(),
                        ); ?>">
                    <?php endif; ?>
                    <?php if ($degree !== ''): ?>
                        <input type="hidden" name="student_degree" value="<?php echo esc_attr(
                            $degree,
                        ); ?>">
                    <?php endif; ?>
                    <?php if ($status !== ''): ?>
                        <input type="hidden" name="student_status" value="<?php echo esc_attr(
                            $status,
                        ); ?>">
                    <?php endif; ?>
                    <label class="directory-search">
                        <i class="fas fa-search" aria-hidden="true"></i>
                        <span class="screen-reader-text">Search students</span>
                        <input type="search" name="student_search" placeholder="Search students" value="<?php echo esc_attr(
                            $search,
                        ); ?>">
                    </label>
                    <button type="submit">Search</button>
                </form>
            </div>
            <?php if (!$students): ?>
                <p class="department-empty"><?php echo !$records
                    ? 'No students have been published yet.'
                    : 'No students match your filters.'; ?></p>
            <?php else: ?>
                <p class="students-result-count"><?php echo esc_html(
                    sprintf(
                        'Showing %s–%s of %s',
                        number_format_i18n($offset + 1),
                        number_format_i18n($offset + count($students)),
                        number_format_i18n(count($filtered)),
                    ),
                ); ?></p>
                <div class="faculty-directory-container student-card-directory"><div class="faculty-cards-grid">
                    <?php foreach ($students as $student):

                        $programme =
                            $degree_labels[cic_student_degree_key($student['degree'])] ??
                            $student['degree'];
                        $details = implode(
                            ' · ',
                            array_filter([$programme, $student['status'], $student['years']]),
                        );
                        ?>
                        <article class="faculty-card student-card">
                            <div class="faculty-card-photo-wrapper">
                                <?php if ($student['photo_id']): ?>
                                    <?php echo wp_get_attachment_image(
                                        $student['photo_id'],
                                        'medium_large',
                                        [
                                            'class' => 'faculty-card-photo',
                                            'loading' => 'lazy',
                                            'alt' => '',
                                            'style' => cic_image_frame_style(
                                                $student['photo_frame'] ?? [],
                                            ),
                                        ],
                                    ); ?>
                                <?php else: ?>
                                    <span class="alumni-no-photo" aria-hidden="true">
                                        <svg viewBox="0 0 64 64"><circle cx="32" cy="21" r="12"/><path d="M9 58c1-13 10-21 23-21s22 8 23 21H9Z"/></svg>
                                    </span>
                                <?php endif; ?>
                            </div>
                            <div class="faculty-card-body">
                                <h3 class="faculty-card-name"><?php echo esc_html(
                                    $student['name'],
                                ); ?></h3>
                                <?php if (
                                    $details !== ''
                                ): ?><p class="faculty-card-designation"><?php echo esc_html(
    $details,
); ?></p><?php endif; ?>
                                <?php if (
                                    $student['research'] !== ''
                                ): ?><p class="student-card-research"><?php echo esc_html(
    $student['research'],
); ?></p><?php endif; ?>
                                <?php if ($student['email'] !== ''): ?>
                                    <a class="student-card-email" href="<?php echo esc_url(
                                        'mailto:' . $student['email'],
                                    ); ?>"><?php echo esc_html($student['email']); ?></a>
                                <?php endif; ?>
                            </div>
                        </article>
                    <?php
                    endforeach; ?>
                </div></div>
                <?php if ($total_pages > 1): ?>
                    <nav class="students-pagination" aria-label="Student directory pages">
                        <?php echo paginate_links([
                            'base' => str_replace(
                                '999999',
                                '%#%',
                                add_query_arg('student_page', '999999', $filtered_url),
                            ),
                            'format' => '',
                            'current' => $current_page,
                            'total' => $total_pages,
                            'prev_text' => 'Previous',
                            'next_text' => 'Next',
                        ]); ?>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php get_footer(); ?>
