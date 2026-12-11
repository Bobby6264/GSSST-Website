<?php
/** Single laboratory with an editable block body and optional lab information. */
get_header(); ?>
<main id="main-content" class="laboratories-page laboratory-detail-page">
    <?php while (have_posts()):

        the_post();
        $source_id = is_page()
            ? absint(get_post_meta(get_the_ID(), '_cic_laboratory_source', true))
            : get_the_ID();
        $data = (array) get_post_meta($source_id, 'cic_directory_record', true);
        $is_open = !post_password_required();
        $icon = cic_laboratory_icon(get_post_field('post_name', $source_id));
        $other_labs = get_posts([
            'post_type' => 'cic_lab',
            'post_status' => 'publish',
            'post__not_in' => [$source_id],
            'numberposts' => 3,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);
        ?>
        <article <?php post_class('laboratory-detail'); ?>>
            <header class="laboratory-hero">
                <div class="container laboratory-hero-inner">
                    <div>
                        <a class="laboratory-back" href="<?php echo esc_url(
                            cic_laboratories_section_url(),
                        ); ?>"><span aria-hidden="true">←</span> All laboratories</a>
                        <h1><?php the_title(); ?></h1>
                        <?php if ($is_open && has_excerpt()): ?><p><?php echo esc_html(
    wp_strip_all_tags(get_the_excerpt()),
); ?></p><?php endif; ?>
                        <?php if (
                            $is_open
                        ): ?><a class="laboratory-hero-action" href="#laboratory-overview">Explore the lab <span aria-hidden="true">↓</span></a><?php endif; ?>
                    </div>
                    <div class="laboratory-hero-art" aria-hidden="true"><i class="fas <?php echo esc_attr(
                        $icon,
                    ); ?>"></i></div>
                </div>
            </header>
            <div class="container laboratories-content laboratory-detail-layout" id="laboratory-overview">
                <div class="laboratory-main">
                <?php if (
                    $is_open &&
                    has_post_thumbnail() &&
                    !has_block('core/image') &&
                    !has_block('core/gallery') &&
                    !has_block('core/cover') &&
                    !has_block('core/media-text')
                ): ?>
                    <figure class="laboratory-featured">
                        <?php the_post_thumbnail('large'); ?>
                        <?php if (
                            get_the_post_thumbnail_caption()
                        ): ?><figcaption><?php echo esc_html(
    get_the_post_thumbnail_caption(),
); ?></figcaption><?php endif; ?>
                    </figure>
                <?php endif; ?>
                <div class="entry-content laboratory-blocks">
                    <?php the_content(); ?>
                    <?php wp_link_pages([
                        'before' =>
                            '<nav class="page-links" aria-label="Laboratory article pages">Pages: ',
                        'after' => '</nav>',
                    ]); ?>
                </div>
                <?php if (
                    $is_open &&
                    (!empty($data['lead']) || !empty($data['facilities']) || !empty($data['url']))
                ): ?>
                    <section class="laboratory-details" aria-labelledby="laboratory-details-title">
                        <h2 id="laboratory-details-title">Lab information</h2>
                        <?php if (!empty($data['lead']) || !empty($data['facilities'])): ?>
                            <dl>
                                <?php if (
                                    !empty($data['lead'])
                                ): ?><div><dt>Faculty in charge</dt><dd><?php echo esc_html(
    $data['lead'],
); ?></dd></div><?php endif; ?>
                                <?php if (
                                    !empty($data['facilities'])
                                ): ?><div><dt>Facilities and equipment</dt><dd><?php echo wpautop(
    esc_html($data['facilities']),
); ?></dd></div><?php endif; ?>
                            </dl>
                        <?php endif; ?>
                        <?php if (!empty($data['url'])): ?><a href="<?php echo esc_url(
    $data['url'],
); ?>">Lab website <span aria-hidden="true">↗</span></a><?php endif; ?>
                    </section>
                <?php endif; ?>
                </div>
                <?php if ($is_open): ?>
                    <aside class="laboratory-sidebar" aria-label="Laboratory resources">
                        <section class="laboratory-side-card">
                            <h2>Lab enquiries</h2>
                            <p>Contact the School office for current equipment, access, or visits.</p>
                            <a href="mailto:office@gssst.iitkgp.ac.in">Email the School office <span aria-hidden="true">↗</span></a>
                        </section>
                        <?php if ($other_labs): ?>
                            <nav class="laboratory-side-card" aria-label="Other laboratories">
                                <h2>Other laboratories</h2>
                                <ul>
                                    <?php foreach ($other_labs as $other_lab): ?>
                                        <li><a href="<?php echo esc_url(
                                            cic_laboratory_destination($other_lab),
                                        ); ?>"><?php echo esc_html(
    $other_lab->post_title,
); ?> <span aria-hidden="true">→</span></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </aside>
                <?php endif; ?>
            </div>
        </article>
    <?php
    endwhile; ?>
</main>
<?php get_footer(); ?>
