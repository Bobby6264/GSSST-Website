<?php
/** Faculty-maintained project details. */
get_header(); ?>
<main id="main-content" class="department-content-page">
    <?php while (have_posts()) : the_post(); $data = (array) get_post_meta(get_the_ID(), 'cic_record', true); ?>
    <header class="department-page-hero"><div class="container">
        <a href="<?php echo esc_url(home_url('/research/#projects')); ?>">Department projects</a>
        <h1><?php the_title(); ?></h1>
    </div></header>
    <article class="container programme-content entry-content">
        <p><?php echo ($data['status'] ?? 'current') === 'completed' ? 'Completed' : 'Ongoing'; ?></p>
        <?php $lead = ($data['lead'] ?? '') ?: get_the_author_meta('display_name'); if ($lead) : ?><p>Project lead: <?php echo esc_html($lead); ?></p><?php endif; ?>
        <?php if (!empty($data['sponsor'])) : ?><p>Sponsor: <?php echo esc_html($data['sponsor']); ?></p><?php endif; ?>
        <?php if (!empty($data['code'])) : ?><p>Project code: <?php echo esc_html($data['code']); ?></p><?php endif; ?>
        <?php if (has_post_thumbnail()) : ?><figure><?php the_post_thumbnail('large', array('style' => 'width:100%;height:auto;')); ?></figure><?php endif; ?>
        <?php the_content(); ?>
        <?php if (!empty($data['url'])) : ?><p><a href="<?php echo esc_url($data['url']); ?>">Related project website</a></p><?php endif; ?>
        <?php if (current_user_can('edit_post', get_the_ID())) : ?><p><a href="<?php echo esc_url(get_edit_post_link()); ?>">Edit project</a></p><?php endif; ?>
    </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
