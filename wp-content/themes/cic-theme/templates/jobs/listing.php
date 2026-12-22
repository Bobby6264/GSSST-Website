<?php
get_header();
$jobs = get_posts([
    'post_type' => 'cic_job',
    'post_status' => 'publish',
    'numberposts' => -1,
    'orderby' => 'date',
    'order' => 'DESC',
]);
$jobs = array_filter($jobs, static function ($job) {
    return cic_job_data($job->ID)['status'] !== 'example';
});
?>
<main id="main-content" class="department-content-page jobs-page">
    <header class="department-page-hero"><div class="container">
        <?php while (have_posts()):
            the_post();
            ?>
            <h1><?php the_title(); ?></h1>
        <?php endwhile; ?>
    </div></header>
    <div class="container department-directory-body">
        <nav class="job-opportunity-links" aria-label="Job categories">
            <a class="job-details-link" href="https://erp.iitkgp.ac.in/Jobs/auth/facapps.htm" target="_blank" rel="noopener">Faculty Openings &rarr;</a>
            <a class="job-details-link" href="https://www.iitkgp.ac.in/non-teaching-positions" target="_blank" rel="noopener">Staff Openings &rarr;</a>
            <a class="job-details-link" href="https://erp.iitkgp.ac.in/SRICStaffRecruitment2/temporaryJobs.htm" target="_blank" rel="noopener">Project Positions &rarr;</a>
            <a class="job-details-link" href="#job-list-title">Department Postings &darr;</a>
        </nav>
        <section aria-labelledby="job-list-title">
            <h2 id="job-list-title">Department Postings</h2>
            <div class="job-filters" hidden>
                <label>Search vacancies<input type="search" id="job-search" placeholder="Search"></label>
                <label>Category<select id="job-category"><option value="all">All categories</option><?php foreach (
                    cic_job_fields()['category'][2]
                    as $value => $label
                ): ?><option value="<?php echo esc_attr($value); ?>"><?php echo esc_html(
    $label,
); ?></option><?php endforeach; ?></select></label>
                <label>Status<select id="job-status"><option value="all">All listings</option><?php foreach (
                    array_diff_key(cic_job_fields()['status'][2], ['example' => true])
                    as $value => $label
                ): ?><option value="<?php echo esc_attr($value); ?>"><?php echo esc_html(
    $label,
); ?></option><?php endforeach; ?></select></label>
            </div>
            <p class="job-result-count" aria-live="polite"></p>
            <div class="job-list">
                <?php foreach ($jobs as $job):
                    $data = cic_job_data($job->ID);
                    $faculty = cic_job_contact_faculties($data['contact_faculty'] ?? []); ?>
                <article class="job-card" data-category="<?php echo esc_attr(
                    $data['category'],
                ); ?>" data-status="<?php echo esc_attr($data['status']); ?>">
                    <div class="job-card-main">
                        <div class="job-labels"><span class="job-category-label"><?php echo esc_html(
                            cic_job_label('category', $data['category']),
                        ); ?></span></div>
                        <h3><a href="<?php echo esc_url(
                            get_permalink($job),
                        ); ?>"><?php echo cic_job_display_inline($job->post_title, $data['formatted_heading'] ?? '', false); ?></a></h3>
                        <?php if (has_excerpt($job)): ?><p><?php echo cic_job_display_inline($job->post_excerpt, $data['formatted_summary'] ?? ''); ?></p><?php endif; ?>
                        <dl class="job-card-facts">
                            <?php if ($faculty): ?>
                                <div><dt>Faculty contact<?php echo count($faculty) > 1 ? 's' : ''; ?></dt>
                                    <dd><?php echo esc_html(implode(', ', array_column($faculty, 'display_name'))); ?></dd></div>
                            <?php endif; ?>
                            <?php foreach (['employment', 'reference'] as $key): ?>
                                <?php if (!empty($data[$key])): ?>
                                    <div><dt><?php echo esc_html(cic_job_fields()[$key][0]); ?></dt>
                                        <dd><?php echo esc_html($data[$key]); ?></dd></div>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </dl>
                    </div>
                    <div class="job-card-action">
                        <?php if (!empty($data['deadline'])): ?>
                            <div class="job-card-deadline">
                                <span>Last date to apply</span>
                                <time datetime="<?php echo esc_attr($data['deadline']); ?>"><?php echo esc_html(cic_job_deadline($data['deadline'])); ?></time>
                            </div>
                        <?php endif; ?>
                        <a class="job-details-link" href="<?php echo esc_url(
                            get_permalink($job),
                        ); ?>">View details &rarr;</a>
                    </div>
                </article>
                <?php
                endforeach; ?>
            </div>
            <nav class="job-pagination" aria-label="Job result pages" hidden>
                <button type="button" class="job-details-link" data-job-prev>Previous</button>
                <span data-job-page aria-live="polite"></span>
                <button type="button" class="job-details-link" data-job-next>Next</button>
            </nav>
            <p class="department-empty job-no-results" <?php if ($jobs) {
                echo 'hidden';
            } ?>>No vacancies match this selection.</p>
        </section>
    </div>
</main>
<?php get_footer(); ?>
