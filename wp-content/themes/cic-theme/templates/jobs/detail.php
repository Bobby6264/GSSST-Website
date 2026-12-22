<?php
get_header(); ?>
<main id="main-content" class="department-content-page jobs-page job-single">
    <?php while (have_posts()):

        the_post();
        $data = cic_job_data(get_the_ID());
        $contact_faculty = cic_job_contact_faculties($data['contact_faculty'] ?? []);
        ?>
    <header class="department-page-hero"><div class="container">
        <a href="<?php echo esc_url(
            home_url('/jobs/'),
        ); ?>">All jobs</a><h1><?php echo cic_job_display_inline(get_post_field('post_title'), $data['formatted_heading'] ?? ''); ?></h1>
        <p class="job-hero-category"><?php echo esc_html(cic_job_label('category', $data['category'])); ?></p>
    </div></header>
    <div class="container job-key-info">
        <section class="job-key-block">
            <h2>Last date to apply</h2>
            <?php if (!empty($data['deadline'])): ?>
                <time datetime="<?php echo esc_attr($data['deadline']); ?>"><?php echo esc_html(cic_job_deadline($data['deadline'])); ?></time>
            <?php else: ?>
                <p>Not specified</p>
            <?php endif; ?>
        </section>
        <?php if ($contact_faculty): ?>
            <section class="job-key-block">
                <h2>Faculty contacts</h2>
                <?php if ($contact_faculty): ?>
                    <ul class="job-faculty-links">
                        <?php foreach ($contact_faculty as $faculty): ?>
                            <li><a href="<?php echo esc_url(add_query_arg('member', $faculty->ID, home_url('/faculty/'))); ?>"><?php echo esc_html($faculty->display_name); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        <?php endif; ?>
    </div>
    <div class="container job-detail-layout">
        <article class="job-description entry-content">
            <?php if (
                $data['status'] === 'example'
            ): ?><p class="job-example-notice">Illustrative vacancy — this example is not accepting applications.</p><?php elseif (
                $data['status'] === 'closed'
            ): ?><p class="job-example-notice">Applications for this vacancy are closed.</p><?php endif; ?>
            <h2>About the role</h2>
            <?php the_content(); ?>
            <?php if (!empty($data['application_instructions'])): ?>
                <h2>How to apply</h2>
                <?php echo wpautop(wp_kses_post($data['application_instructions'])); ?>
            <?php endif; ?>
        </article>
        <aside class="job-detail-summary" aria-label="Vacancy summary">
            <?php if (!empty($data['contact_details'])): ?>
                <h2>Contact information</h2>
                <?php echo wpautop(esc_html($data['contact_details'])); ?>
            <?php endif; ?>
            <?php if (array_intersect_key(array_filter($data), array_flip(['reference', 'employment', 'duration', 'salary']))): ?>
            <h2>At a glance</h2><dl>
                <?php foreach (
                    ['reference', 'employment', 'duration', 'salary']
                    as $key
                ):
                    if (!empty($data[$key])): ?>
                <div><dt><?php echo esc_html(
                    cic_job_fields()[$key][0],
                ); ?></dt><dd><?php echo esc_html(
    $data[$key],
); ?></dd></div>
                <?php endif;
                endforeach; ?>
            </dl>
            <?php endif; ?>
            <?php if (
                $data['status'] === 'open' &&
                !empty($data['apply_url'])
            ): ?><a class="job-details-link job-apply" href="<?php echo esc_url(
    $data['apply_url'],
); ?>">Apply for this role &rarr;</a><?php endif; ?>
            <?php if (
                !empty($data['contact']) &&
                $data['status'] !== 'example'
            ): ?><p>Recruitment enquiries<br><a href="<?php echo esc_url(
    'mailto:' . $data['contact'],
); ?>"><?php echo esc_html($data['contact']); ?></a></p><?php endif; ?>
        </aside>
    </div>
    <?php
    endwhile; ?>
</main>
<?php get_footer(); ?>
