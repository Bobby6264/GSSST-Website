<?php
get_header();
$is_events = is_post_type_archive('event');
$type = $is_events ? 'event' : 'news';
$label = get_post_type_object($type)->labels->name;
$archive_url = get_post_type_archive_link($type);
$other_url = get_post_type_archive_link($is_events ? 'news' : 'event');
$filters = cic_announcement_archive_filters();
?>
<main id="main-content" class="announcement-archive">
    <header class="announcement-archive-hero">
        <?php get_template_part('templates/announcements/archive-art', null, [
            'is_events' => $is_events,
        ]); ?>
        <div class="container">
            <h1><?php echo esc_html($label); ?></h1>
            <p><?php echo $is_events
                ? 'Browse event announcements from the School.'
                : 'Read the latest updates from the School.'; ?></p>
            <a href="<?php echo esc_url($other_url); ?>"><?php echo $is_events
    ? 'Explore news'
    : 'Explore events'; ?> <span aria-hidden="true">→</span></a>
        </div>
    </header>

    <div class="container announcement-archive-body">
        <form class="announcement-archive-filters" method="get" action="<?php echo esc_url(
            $archive_url,
        ); ?>" role="search" aria-label="Search the archive">
            <?php if (!get_option('permalink_structure')): ?>
                <input type="hidden" name="post_type" value="<?php echo esc_attr($type); ?>">
            <?php endif; ?>
            <label>Search
                <input type="search" name="keyword" value="<?php echo esc_attr(
                    $filters['keyword'],
                ); ?>" placeholder="<?php echo esc_attr('Search ' . strtolower($label)); ?>">
            </label>
            <label>Publication year
                <input type="number" name="published_year" min="1000" max="9999" value="<?php echo esc_attr(
                    $filters['published_year'],
                ); ?>" placeholder="Any year">
            </label>
            <label>Sort by date
                <select name="order_by_date">
                    <option value="newest" <?php selected(
                        $filters['order_by_date'],
                        'newest',
                    ); ?>>Newest first</option>
                    <option value="oldest" <?php selected(
                        $filters['order_by_date'],
                        'oldest',
                    ); ?>>Oldest first</option>
                </select>
            </label>
            <button class="btn" type="submit">Apply filters</button>
            <?php if (
                $filters['keyword'] ||
                $filters['published_year'] ||
                $filters['order_by_date'] === 'oldest'
            ): ?>
                <a href="<?php echo esc_url($archive_url); ?>">Clear filters</a>
            <?php endif; ?>
        </form>

        <?php if (have_posts()): ?>
            <div class="announcement-archive-grid">
                <?php while (have_posts()):
                    the_post(); ?>
                    <article class="announcement-archive-item">
                        <time datetime="<?php echo esc_attr(
                            get_the_date('c'),
                        ); ?>">Published <?php echo esc_html(get_the_date('j M Y')); ?></time>
                        <h2><a href="<?php echo esc_url(
                            cic_announcement_destination(get_post()),
                        ); ?>"><?php the_title(); ?></a></h2>
                        <p><?php echo esc_html(cic_announcement_summary(get_post(), 30)); ?></p>
                    </article>
                <?php
                endwhile; ?>
            </div>
            <?php the_posts_pagination(['prev_text' => 'Previous', 'next_text' => 'Next']); ?>
        <?php else: ?>
            <p>No <?php echo esc_html(
                $type === 'news' ? 'news items' : strtolower($label),
            ); ?> found.</p>
        <?php endif; ?>
    </div>
</main>
<?php get_footer(); ?>
