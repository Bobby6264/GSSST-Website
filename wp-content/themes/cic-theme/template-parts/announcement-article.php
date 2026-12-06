<?php get_header(); ?>
<main id="main-content" class="announcement-article-page">
    <?php while (have_posts()) : the_post();
        $type = get_post_type();
        $label = $type === 'event' ? 'Events' : 'News';
        $archive_url = get_post_type_archive_link($type);
    ?>
        <article <?php post_class('announcement-article'); ?>>
            <header class="announcement-article-header">
                <div class="announcement-reading-width">
                    <a class="announcement-article-back" href="<?php echo esc_url($archive_url); ?>"><span aria-hidden="true">←</span> <?php echo esc_html($label); ?></a>
                    <h1><?php the_title(); ?></h1>
                    <time datetime="<?php echo esc_attr(get_the_date('c')); ?>">Published <?php echo esc_html(get_the_date('j M Y')); ?></time>
                </div>
            </header>
            <div class="entry-content announcement-article-body announcement-reading-width">
                <?php if (has_post_thumbnail() && !has_block('core/image')) : ?>
                    <figure class="announcement-article-featured">
                        <?php the_post_thumbnail('large'); ?>
                        <?php if (get_the_post_thumbnail_caption()) : ?>
                            <figcaption><?php echo esc_html(get_the_post_thumbnail_caption()); ?></figcaption>
                        <?php endif; ?>
                    </figure>
                <?php endif; ?>
                <?php the_content(); ?>
                <?php wp_link_pages(array('before' => '<nav class="page-links" aria-label="Article pages">Pages: ', 'after' => '</nav>')); ?>
            </div>
        </article>
    <?php endwhile; ?>
</main>
<?php get_footer(); ?>
