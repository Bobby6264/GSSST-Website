<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * 2. News & Ticker Settings Page (with direct management of Events/News/Notices)
 */
function cic_render_news_page()
{
    $settings = cic_get_news_settings(); ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('news'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php settings_fields('cic_news_settings_group'); ?>
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e(
                        'Display Counts on Landing Page',
                        'cic-theme',
                    ); ?></h3>
                    <p><?php esc_html_e(
                        'Control how many items are fetched and displayed across the Latest ticker and the News/Events carousel.',
                        'cic-theme',
                    ); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-fields-grid-3">
                        <div class="cic-field-group">
                            <label for="ticker_count"><?php esc_html_e(
                                'Latest Ticker Messages Count',
                                'cic-theme',
                            ); ?></label>
                            <input type="number" id="ticker_count" name="cic_news_settings[ticker_count]" value="<?php echo esc_attr(
                                $settings['ticker_count'],
                            ); ?>" min="1" max="50" class="small-text">
                            <p class="description"><?php esc_html_e(
                                'Number of news and event items scrolling in the ticker.',
                                'cic-theme',
                            ); ?></p>
                        </div>

                        <div class="cic-field-group">
                            <label for="events_count"><?php esc_html_e(
                                'Events Carousel Items Count',
                                'cic-theme',
                            ); ?></label>
                            <input type="number" id="events_count" name="cic_news_settings[events_count]" value="<?php echo esc_attr(
                                $settings['events_count'],
                            ); ?>" min="1" max="50" class="small-text">
                            <p class="description"><?php esc_html_e(
                                'Maximum events shown in the Events tab.',
                                'cic-theme',
                            ); ?></p>
                        </div>

                        <div class="cic-field-group">
                            <label for="news_count"><?php esc_html_e(
                                'News Carousel Items Count',
                                'cic-theme',
                            ); ?></label>
                            <input type="number" id="news_count" name="cic_news_settings[news_count]" value="<?php echo esc_attr(
                                $settings['news_count'],
                            ); ?>" min="1" max="50" class="small-text">
                            <p class="description"><?php esc_html_e(
                                'Maximum news items shown in the News tab.',
                                'cic-theme',
                            ); ?></p>
                        </div>
                    </div>
                </div>
                <div class="cic-card-footer">
                    <?php submit_button(
                        __('Save Count Settings', 'cic-theme'),
                        'primary',
                        'submit',
                        false,
                    ); ?>
                </div>
            </div>
        </form>

        <!-- News and Events management -->
        <p><?php esc_html_e(
            'Before publishing or scheduling an event or news item, add its summary under Post settings → Add an excerpt. The summary appears on the homepage and archive. Use the + inserter to build the article from any available block. Select text to open formatting controls such as bold, italic and links.',
            'cic-theme',
        ); ?></p>
        <div class="cic-admin-grid-2">
            <!-- Events Section -->
            <div class="cic-admin-card">
                <div class="cic-card-header cic-header-between">
                    <div>
                        <h3><span class="dashicons dashicons-calendar-alt"></span> <?php esc_html_e(
                            'Events Management',
                            'cic-theme',
                        ); ?> <a class="cic-management-view-all" href="<?php echo esc_url(
     admin_url('edit.php?post_type=event'),
 ); ?>"><?php esc_html_e('View all Events →', 'cic-theme'); ?></a></h3>
                        <p><?php esc_html_e(
                            'Manage events linked directly to detailed single event pages.',
                            'cic-theme',
                        ); ?></p>
                    </div>
                    <a href="<?php echo esc_url(
                        admin_url('post-new.php?post_type=event'),
                    ); ?>" class="button button-primary"><span class="dashicons dashicons-plus"></span> <?php esc_html_e(
    'Add New Event',
    'cic-theme',
); ?></a>
                </div>
                <div class="cic-card-body cic-no-padding">
                    <?php
                    $events_page = isset($_GET['events_page'])
                        ? max(1, absint($_GET['events_page']))
                        : 1;
                    $events_query = new WP_Query([
                        'post_type' => 'event',
                        'post_status' => ['publish', 'draft', 'pending', 'future', 'private'],
                        'posts_per_page' => 25,
                        'paged' => $events_page,
                        'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
                    ]);
                    if ($events_query->have_posts()): ?>
                        <table class="widefat striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Title', 'cic-theme'); ?></th>
                                    <th style="width: 100px;"><?php esc_html_e(
                                        'Date',
                                        'cic-theme',
                                    ); ?></th>
                                    <th class="cic-actions-heading"><?php esc_html_e(
                                        'Actions',
                                        'cic-theme',
                                    ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                while ($events_query->have_posts()):
                                    $events_query->the_post(); ?>
                                    <tr>
                                        <td><strong><a href="<?php echo esc_url(
                                            get_edit_post_link(),
                                        ); ?>"><?php the_title(); ?></a></strong></td>
                                        <td><?php echo get_the_date('M j, Y'); ?></td>
                                        <td class="cic-row-actions">
                                            <a href="<?php echo esc_url(
                                                get_edit_post_link(),
                                            ); ?>" class="button button-small" title="Edit Event"><span class="dashicons dashicons-edit"></span></a>
                                            <a href="<?php echo esc_url(
                                                get_permalink(),
                                            ); ?>" target="_blank" class="button button-small" title="View Event"><span class="dashicons dashicons-visibility"></span></a>
                                            <a href="<?php echo esc_url(
                                                get_delete_post_link(),
                                            ); ?>" class="button button-small text-danger" onclick="return confirm('Are you sure you want to delete this event?');" title="Delete"><span class="dashicons dashicons-trash"></span></a>
                                        </td>
                                    </tr>
                                <?php
                                endwhile;
                                wp_reset_postdata();
                                ?>
                            </tbody>
                        </table>
                        <?php cic_admin_table_pagination(
                            $events_query,
                            $events_page,
                            'events_page',
                        ); ?>
                    <?php else: ?>
                        <div class="cic-empty-state">
                            <p><?php esc_html_e(
                                'No events published yet. Fallback demo events are currently being displayed on the homepage.',
                                'cic-theme',
                            ); ?></p>
                            <a href="<?php echo esc_url(
                                admin_url('post-new.php?post_type=event'),
                            ); ?>" class="button"><?php esc_html_e(
    'Create your first Event',
    'cic-theme',
); ?></a>
                        </div>
                    <?php endif;
                    ?>
                </div>
            </div>

            <!-- News Section -->
            <div class="cic-admin-card">
                <div class="cic-card-header cic-header-between">
                    <div>
                        <h3><span class="dashicons dashicons-format-aside"></span> <?php esc_html_e(
                            'News Management',
                            'cic-theme',
                        ); ?> <a class="cic-management-view-all" href="<?php echo esc_url(
     admin_url('edit.php?post_type=news'),
 ); ?>"><?php esc_html_e('View all News →', 'cic-theme'); ?></a></h3>
                        <p><?php esc_html_e(
                            'Manage news stories with full articles and descriptions.',
                            'cic-theme',
                        ); ?></p>
                    </div>
                    <a href="<?php echo esc_url(
                        admin_url('post-new.php?post_type=news'),
                    ); ?>" class="button button-primary"><span class="dashicons dashicons-plus"></span> <?php esc_html_e(
    'Add New News Item',
    'cic-theme',
); ?></a>
                </div>
                <div class="cic-card-body cic-no-padding">
                    <?php
                    $news_page = isset($_GET['news_page']) ? max(1, absint($_GET['news_page'])) : 1;
                    $news_query = new WP_Query([
                        'post_type' => 'news',
                        'post_status' => ['publish', 'draft', 'pending', 'future', 'private'],
                        'posts_per_page' => 25,
                        'paged' => $news_page,
                        'orderby' => ['date' => 'DESC', 'ID' => 'DESC'],
                    ]);
                    if ($news_query->have_posts()): ?>
                        <table class="widefat striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Title', 'cic-theme'); ?></th>
                                    <th style="width: 100px;"><?php esc_html_e(
                                        'Date',
                                        'cic-theme',
                                    ); ?></th>
                                    <th class="cic-actions-heading"><?php esc_html_e(
                                        'Actions',
                                        'cic-theme',
                                    ); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                while ($news_query->have_posts()):
                                    $news_query->the_post(); ?>
                                    <tr>
                                        <td><strong><a href="<?php echo esc_url(
                                            get_edit_post_link(),
                                        ); ?>"><?php the_title(); ?></a></strong></td>
                                        <td><?php echo get_the_date('M j, Y'); ?></td>
                                        <td class="cic-row-actions">
                                            <a href="<?php echo esc_url(
                                                get_edit_post_link(),
                                            ); ?>" class="button button-small" title="Edit News"><span class="dashicons dashicons-edit"></span></a>
                                            <a href="<?php echo esc_url(
                                                get_permalink(),
                                            ); ?>" target="_blank" class="button button-small" title="View News"><span class="dashicons dashicons-visibility"></span></a>
                                            <a href="<?php echo esc_url(
                                                get_delete_post_link(),
                                            ); ?>" class="button button-small text-danger" onclick="return confirm('Are you sure you want to delete this news item?');" title="Delete"><span class="dashicons dashicons-trash"></span></a>
                                        </td>
                                    </tr>
                                <?php
                                endwhile;
                                wp_reset_postdata();
                                ?>
                            </tbody>
                        </table>
                        <?php cic_admin_table_pagination($news_query, $news_page, 'news_page'); ?>
                    <?php else: ?>
                        <div class="cic-empty-state">
                            <p><?php esc_html_e(
                                'No news items published yet. Fallback demo news are currently shown on the homepage.',
                                'cic-theme',
                            ); ?></p>
                            <a href="<?php echo esc_url(
                                admin_url('post-new.php?post_type=news'),
                            ); ?>" class="button"><?php esc_html_e(
    'Create your first News Item',
    'cic-theme',
); ?></a>
                        </div>
                    <?php endif;
                    ?>
                </div>
            </div>
        </div>

        <!-- Note about Latest Ticker sourcing from News & Events -->
        <div class="notice notice-info inline" style="margin-top: 24px; padding: 14px 18px; border-left-color: #2271b1; background: #f0f6fc; border-radius: 6px;">
            <p style="margin: 0; font-size: 13.5px; line-height: 1.5;">
                <span class="dashicons dashicons-info" style="color: #2271b1; margin-top: -2px;"></span>
                <strong><?php esc_html_e('Latest Ticker Sourcing:', 'cic-theme'); ?></strong>
                <?php esc_html_e(
                    'The scrolling LATEST ticker on the landing page automatically streams items directly from your published News and Events. When adding or editing any Event or News item, you can use the "Show in Latest Ticker" option to control whether it appears in the ticker.',
                    'cic-theme',
                ); ?>
            </p>
        </div>
    </div>
    <?php
}
