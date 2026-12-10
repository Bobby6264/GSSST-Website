<?php
/** Project detail for a WordPress record. */
the_post();
$data = (array) get_post_meta(get_the_ID(), 'cic_record', true);
$title = cic_project_title(get_the_title());
$lead = $data['lead'] ?? '' ?: get_the_author_meta('display_name');
$lead_url = $lead ? cic_project_lead_profile_url($lead, get_the_author_meta('ID')) : '';
$status = ($data['status'] ?? 'current') === 'completed' ? 'Completed' : 'Ongoing';
$is_demo = cic_project_is_demo($data);
$edit_url = current_user_can('edit_post', get_the_ID()) ? get_edit_post_link() : '';
get_header();
?>
<main id="main-content" class="project-detail">
    <header class="project-detail-hero">
        <div class="container">
            <a class="project-detail-action" href="<?php echo esc_url(
                home_url('/research/#projects'),
            ); ?>"><span aria-hidden="true">←</span> Back to Department Projects</a>
            <h1><?php echo esc_html($title); ?></h1>
        </div>
    </header>
    <div class="container project-detail-layout">
        <aside class="project-detail-facts" aria-label="Project details">
            <dl>
                <?php if (!$is_demo): ?><dt>Status</dt><dd><?php echo esc_html(
    $status,
); ?></dd><?php endif; ?>
                <?php if ($lead): ?>
                    <dt>Project lead</dt>
                    <dd><?php if ($lead_url): ?>
                        <a class="project-detail-lead" href="<?php echo esc_url(
                            $lead_url,
                        ); ?>"><?php echo esc_html($lead); ?></a>
                    <?php else: ?>
                        <?php echo esc_html($lead); ?>
                    <?php endif; ?></dd>
                <?php endif; ?>
                <?php if (
                    !$is_demo &&
                    !empty($data['sponsor'])
                ): ?><dt>Sponsor</dt><dd><?php echo esc_html(
    $data['sponsor'],
); ?></dd><?php endif; ?>
                <?php if (
                    !$is_demo &&
                    !empty($data['code'])
                ): ?><dt>Project code</dt><dd><?php echo esc_html(
    $data['code'],
); ?></dd><?php endif; ?>
            </dl>
            <?php if ($edit_url): ?><a class="project-detail-action" href="<?php echo esc_url(
    $edit_url,
); ?>">Edit project</a><?php endif; ?>
        </aside>
        <?php if (
            has_post_thumbnail() ||
            trim(get_the_content()) !== '' ||
            !empty($data['url'])
        ): ?>
            <article class="project-detail-body entry-content">
                <?php if (has_post_thumbnail()): ?><figure><?php the_post_thumbnail(
    'large',
); ?></figure><?php endif; ?>
                <?php the_content(); ?>
                <?php if (!empty($data['url'])): ?><p><a href="<?php echo esc_url(
    $data['url'],
); ?>">Related project website</a></p><?php endif; ?>
            </article>
        <?php endif; ?>
    </div>
</main>
<?php get_footer(); ?>
