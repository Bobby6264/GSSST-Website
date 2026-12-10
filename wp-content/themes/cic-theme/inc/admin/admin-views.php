<?php
/**
 * GSSST Theme Admin Panel - Page View Renderers
 */

if (!defined('ABSPATH')) {
    exit;
}

/** Render independent table pages without changing homepage display counts. */
function cic_admin_table_pagination($query, $current, $parameter) {
    $total = max(1, (int) $query->max_num_pages);
    $current = min($total, max(1, (int) $current));
    echo '<nav class="cic-table-pagination" aria-label="' . esc_attr($parameter === 'events_page' ? __('Events pages', 'cic-theme') : __('News pages', 'cic-theme')) . '">';
    echo '<a class="prev page-numbers" href="' . esc_url(add_query_arg($parameter, max(1, $current - 1))) . '">' . esc_html__('Previous', 'cic-theme') . '</a>';
    if ($total === 1) {
        echo '<span class="page-numbers current" aria-current="page">1</span>';
    }
    echo wp_kses_post(paginate_links(array(
        'base' => add_query_arg($parameter, '%#%'),
        'format' => '',
        'current' => $current,
        'total' => $total,
        'prev_next' => false,
    )));
    echo '<a class="next page-numbers" href="' . esc_url(add_query_arg($parameter, min($total, $current + 1))) . '">' . esc_html__('Next', 'cic-theme') . '</a>';
    echo '</nav>';
}

/** Deliver settings results as data for the native browser notification. */
function cic_admin_settings_notifications() {
    $messages = array();
    foreach (get_settings_errors() as $error) {
        $messages[] = html_entity_decode(wp_strip_all_tags($error['message']), ENT_QUOTES, get_bloginfo('charset'));
    }
    if ($messages) {
        echo '<script type="application/json" class="cic-admin-notification">' . wp_json_encode($messages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . '</script>';
    }
}

/**
 * Common Admin Navigation Tabs Bar
 */
function cic_admin_nav_tabs($active_tab = 'hero') {
    $tabs = array(
        'hero'           => array('title' => __('Hero Section', 'cic-theme'), 'url' => admin_url('admin.php?page=cic-landing-hero'), 'icon' => 'dashicons-format-image'),
        'news'           => array('title' => __('News & Events', 'cic-theme'), 'url' => admin_url('admin.php?page=cic-landing-news'), 'icon' => 'dashicons-megaphone'),
        'about-head'     => array('title' => __('About & Head', 'cic-theme'), 'url' => admin_url('admin.php?page=cic-landing-about-head'), 'icon' => 'dashicons-id-alt'),
        'dept'           => array('title' => __('Explore Department', 'cic-theme'), 'url' => admin_url('admin.php?page=cic-landing-dept'), 'icon' => 'dashicons-grid-view'),
        'academics'      => array('title' => __('Academics & Resources', 'cic-theme'), 'url' => admin_url('admin.php?page=cic-landing-academics'), 'icon' => 'dashicons-welcome-learn-more'),
        'social' => array('title' => 'Social Links', 'url' => admin_url('admin.php?page=cic-social-links'), 'icon' => 'dashicons-share'),
        'gallery'        => array('title' => __('Gallery', 'cic-theme'), 'url' => admin_url('admin.php?page=cic-landing-gallery'), 'icon' => 'dashicons-format-gallery'),
    );
    ?>
    <div class="cic-admin-header-bar">
        <div class="cic-admin-brand">
            <span class="dashicons dashicons-welcome-widgets-menus"></span>
            <div>
                <h2><?php esc_html_e('Landing Page Settings', 'cic-theme'); ?></h2>
                <p class="cic-admin-tagline"><?php esc_html_e('Manage the content shown on the landing page.', 'cic-theme'); ?></p>
            </div>
        </div>
        <nav class="cic-admin-tabs">
            <?php foreach ($tabs as $key => $tab) : ?>
                <a href="<?php echo esc_url($tab['url']); ?>" class="cic-tab-link <?php echo $active_tab === $key ? 'active' : ''; ?>">
                    <span class="dashicons <?php echo esc_attr($tab['icon']); ?>"></span>
                    <?php echo esc_html($tab['title']); ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
    <?php
}

/**
 * 1. Hero Section Settings Page
 */
function cic_render_hero_page() {
    $settings = cic_get_hero_settings();
    ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('hero'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php
            settings_fields('cic_hero_settings_group');
            ?>
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-format-aside"></span> <?php esc_html_e('Hero Copy & Headlines', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Customize the prominent text overlay displayed on the landing page hero slider.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-field-group">
                        <label for="hero_title"><?php esc_html_e('Hero Main Title', 'cic-theme'); ?></label>
                        <input type="text" id="hero_title" name="cic_hero_settings[title]" value="<?php echo esc_attr($settings['title']); ?>" class="large-text" placeholder="Advancing the Frontiers of Technology" required>
                    </div>

                    <div class="cic-field-group">
                        <label for="hero_headings">Additional rotating headings</label>
                        <textarea id="hero_headings" name="cic_hero_settings[headings]" rows="3" class="large-text"><?php echo esc_textarea($settings['headings']); ?></textarea>
                        <p class="description">One heading per line, after the main title. Changes every 3 seconds. Leave blank for a fixed title.</p>
                    </div>

                    <div class="cic-field-group">
                        <label for="hero_subtitle"><?php esc_html_e('Hero Subtitle / Description', 'cic-theme'); ?></label>
                        <textarea id="hero_subtitle" name="cic_hero_settings[subtitle]" rows="3" class="large-text"><?php echo esc_textarea($settings['subtitle']); ?></textarea>
                    </div>
                </div>
            </div>


            <!-- Action Buttons -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-button"></span> <?php esc_html_e('Hero Call-to-Action Buttons', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Manage buttons displayed on the hero banner. You can edit names, URLs, add more buttons, or remove them.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-repeater" id="hero-buttons-repeater">
                        <table class="widefat cic-repeater-table">
                            <thead>
                                <tr>
                                    <th style="width: 30px;"></th>
                                    <th><?php esc_html_e('Button Text', 'cic-theme'); ?></th>
                                    <th><?php esc_html_e('Destination URL', 'cic-theme'); ?></th>
                                    <th style="width: 130px;"><?php esc_html_e('Style', 'cic-theme'); ?></th>
                                    <th style="width: 100px;"><?php esc_html_e('New Tab?', 'cic-theme'); ?></th>
                                    <th style="width: 60px;"></th>
                                </tr>
                            </thead>
                            <tbody class="cic-repeater-items" data-name="cic_hero_settings[buttons]">
                                <?php 
                                if (!empty($settings['buttons'])) :
                                    foreach ($settings['buttons'] as $index => $btn) :
                                        $btn_text = isset($btn['text']) ? $btn['text'] : '';
                                        $btn_url  = isset($btn['url']) ? $btn['url'] : '';
                                        $btn_style = isset($btn['style']) ? $btn['style'] : 'primary';
                                        $new_tab  = !empty($btn['new_tab']) ? 1 : 0;
                                ?>
                                    <tr class="cic-repeater-row">
                                        <td class="cic-row-handle"><span class="dashicons dashicons-menu"></span></td>
                                        <td>
                                            <input type="text" name="cic_hero_settings[buttons][<?php echo $index; ?>][text]" value="<?php echo esc_attr($btn_text); ?>" class="regular-text" placeholder="e.g. Explore Programmes" required>
                                        </td>
                                        <td>
                                            <input type="text" name="cic_hero_settings[buttons][<?php echo $index; ?>][url]" value="<?php echo esc_attr($btn_url); ?>" class="regular-text" placeholder="https://... or #" required>
                                        </td>
                                        <td>
                                            <select name="cic_hero_settings[buttons][<?php echo $index; ?>][style]">
                                                <option value="primary" <?php selected($btn_style, 'primary'); ?>>Primary (Blue)</option>
                                                <option value="secondary" <?php selected($btn_style, 'secondary'); ?>>Secondary (Glass)</option>
                                                <option value="outline" <?php selected($btn_style, 'outline'); ?>>Outline</option>
                                            </select>
                                        </td>
                                        <td style="text-align:center;">
                                            <input type="checkbox" name="cic_hero_settings[buttons][<?php echo $index; ?>][new_tab]" value="1" <?php checked($new_tab, 1); ?>>
                                        </td>
                                        <td>
                                            <button type="button" class="button-link cic-row-delete-btn text-danger" title="Delete Button"><span class="dashicons dashicons-trash"></span></button>
                                        </td>
                                    </tr>
                                <?php 
                                    endforeach;
                                endif; 
                                ?>
                            </tbody>
                        </table>
                        <div style="margin-top: 12px;">
                            <button type="button" class="button button-secondary cic-repeater-add-btn-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Action Button', 'cic-theme'); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Hero Changes', 'cic-theme'), 'primary button-hero-save'); ?>
        </form>
    </div>
    <?php
}

/**
 * 2. News & Ticker Settings Page (with direct management of Events/News/Notices)
 */
function cic_render_news_page() {
    $settings = cic_get_news_settings();
    ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('news'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php
            settings_fields('cic_news_settings_group');
            ?>
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-admin-settings"></span> <?php esc_html_e('Display Counts on Landing Page', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Control how many items are fetched and displayed across the Latest ticker and the News/Events carousel.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-fields-grid-3">
                        <div class="cic-field-group">
                            <label for="ticker_count"><?php esc_html_e('Latest Ticker Messages Count', 'cic-theme'); ?></label>
                            <input type="number" id="ticker_count" name="cic_news_settings[ticker_count]" value="<?php echo esc_attr($settings['ticker_count']); ?>" min="1" max="50" class="small-text">
                            <p class="description"><?php esc_html_e('Number of news and event items scrolling in the ticker.', 'cic-theme'); ?></p>
                        </div>

                        <div class="cic-field-group">
                            <label for="events_count"><?php esc_html_e('Events Carousel Items Count', 'cic-theme'); ?></label>
                            <input type="number" id="events_count" name="cic_news_settings[events_count]" value="<?php echo esc_attr($settings['events_count']); ?>" min="1" max="50" class="small-text">
                            <p class="description"><?php esc_html_e('Maximum events shown in the Events tab.', 'cic-theme'); ?></p>
                        </div>

                        <div class="cic-field-group">
                            <label for="news_count"><?php esc_html_e('News Carousel Items Count', 'cic-theme'); ?></label>
                            <input type="number" id="news_count" name="cic_news_settings[news_count]" value="<?php echo esc_attr($settings['news_count']); ?>" min="1" max="50" class="small-text">
                            <p class="description"><?php esc_html_e('Maximum news items shown in the News tab.', 'cic-theme'); ?></p>
                        </div>
                    </div>
                </div>
                <div class="cic-card-footer">
                    <?php submit_button(__('Save Count Settings', 'cic-theme'), 'primary', 'submit', false); ?>
                </div>
            </div>
        </form>

        <!-- News and Events management -->
        <p><?php esc_html_e('Before publishing or scheduling an event or news item, add its summary under Post settings → Add an excerpt. The summary appears on the homepage and archive. Use the + inserter to build the article from any available block. Select text to open formatting controls such as bold, italic and links.', 'cic-theme'); ?></p>
        <div class="cic-admin-grid-2">
            <!-- Events Section -->
            <div class="cic-admin-card">
                <div class="cic-card-header cic-header-between">
                    <div>
                        <h3><span class="dashicons dashicons-calendar-alt"></span> <?php esc_html_e('Events Management', 'cic-theme'); ?> <a class="cic-management-view-all" href="<?php echo esc_url(admin_url('edit.php?post_type=event')); ?>"><?php esc_html_e('View all Events →', 'cic-theme'); ?></a></h3>
                        <p><?php esc_html_e('Manage events linked directly to detailed single event pages.', 'cic-theme'); ?></p>
                    </div>
                    <a href="<?php echo esc_url(admin_url('post-new.php?post_type=event')); ?>" class="button button-primary"><span class="dashicons dashicons-plus"></span> <?php esc_html_e('Add New Event', 'cic-theme'); ?></a>
                </div>
                <div class="cic-card-body cic-no-padding">
                    <?php
                    $events_page = isset($_GET['events_page']) ? max(1, absint($_GET['events_page'])) : 1;
                    $events_query = new WP_Query(array('post_type' => 'event', 'post_status' => array('publish', 'draft', 'pending', 'future', 'private'), 'posts_per_page' => 25, 'paged' => $events_page, 'orderby' => array('date' => 'DESC', 'ID' => 'DESC')));
                    if ($events_query->have_posts()) :
                    ?>
                        <table class="widefat striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Title', 'cic-theme'); ?></th>
                                    <th style="width: 100px;"><?php esc_html_e('Date', 'cic-theme'); ?></th>
                                    <th class="cic-actions-heading"><?php esc_html_e('Actions', 'cic-theme'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($events_query->have_posts()) : $events_query->the_post(); ?>
                                    <tr>
                                        <td><strong><a href="<?php echo esc_url(get_edit_post_link()); ?>"><?php the_title(); ?></a></strong></td>
                                        <td><?php echo get_the_date('M j, Y'); ?></td>
                                        <td class="cic-row-actions">
                                            <a href="<?php echo esc_url(get_edit_post_link()); ?>" class="button button-small" title="Edit Event"><span class="dashicons dashicons-edit"></span></a>
                                            <a href="<?php echo esc_url(get_permalink()); ?>" target="_blank" class="button button-small" title="View Event"><span class="dashicons dashicons-visibility"></span></a>
                                            <a href="<?php echo esc_url(get_delete_post_link()); ?>" class="button button-small text-danger" onclick="return confirm('Are you sure you want to delete this event?');" title="Delete"><span class="dashicons dashicons-trash"></span></a>
                                        </td>
                                    </tr>
                                <?php endwhile; wp_reset_postdata(); ?>
                            </tbody>
                        </table>
                        <?php cic_admin_table_pagination($events_query, $events_page, 'events_page'); ?>
                    <?php else : ?>
                        <div class="cic-empty-state">
                            <p><?php esc_html_e('No events published yet. Fallback demo events are currently being displayed on the homepage.', 'cic-theme'); ?></p>
                            <a href="<?php echo esc_url(admin_url('post-new.php?post_type=event')); ?>" class="button"><?php esc_html_e('Create your first Event', 'cic-theme'); ?></a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- News Section -->
            <div class="cic-admin-card">
                <div class="cic-card-header cic-header-between">
                    <div>
                        <h3><span class="dashicons dashicons-format-aside"></span> <?php esc_html_e('News Management', 'cic-theme'); ?> <a class="cic-management-view-all" href="<?php echo esc_url(admin_url('edit.php?post_type=news')); ?>"><?php esc_html_e('View all News →', 'cic-theme'); ?></a></h3>
                        <p><?php esc_html_e('Manage news stories with full articles and descriptions.', 'cic-theme'); ?></p>
                    </div>
                    <a href="<?php echo esc_url(admin_url('post-new.php?post_type=news')); ?>" class="button button-primary"><span class="dashicons dashicons-plus"></span> <?php esc_html_e('Add New News Item', 'cic-theme'); ?></a>
                </div>
                <div class="cic-card-body cic-no-padding">
                    <?php
                    $news_page = isset($_GET['news_page']) ? max(1, absint($_GET['news_page'])) : 1;
                    $news_query = new WP_Query(array('post_type' => 'news', 'post_status' => array('publish', 'draft', 'pending', 'future', 'private'), 'posts_per_page' => 25, 'paged' => $news_page, 'orderby' => array('date' => 'DESC', 'ID' => 'DESC')));
                    if ($news_query->have_posts()) :
                    ?>
                        <table class="widefat striped">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Title', 'cic-theme'); ?></th>
                                    <th style="width: 100px;"><?php esc_html_e('Date', 'cic-theme'); ?></th>
                                    <th class="cic-actions-heading"><?php esc_html_e('Actions', 'cic-theme'); ?></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php while ($news_query->have_posts()) : $news_query->the_post(); ?>
                                    <tr>
                                        <td><strong><a href="<?php echo esc_url(get_edit_post_link()); ?>"><?php the_title(); ?></a></strong></td>
                                        <td><?php echo get_the_date('M j, Y'); ?></td>
                                        <td class="cic-row-actions">
                                            <a href="<?php echo esc_url(get_edit_post_link()); ?>" class="button button-small" title="Edit News"><span class="dashicons dashicons-edit"></span></a>
                                            <a href="<?php echo esc_url(get_permalink()); ?>" target="_blank" class="button button-small" title="View News"><span class="dashicons dashicons-visibility"></span></a>
                                            <a href="<?php echo esc_url(get_delete_post_link()); ?>" class="button button-small text-danger" onclick="return confirm('Are you sure you want to delete this news item?');" title="Delete"><span class="dashicons dashicons-trash"></span></a>
                                        </td>
                                    </tr>
                                <?php endwhile; wp_reset_postdata(); ?>
                            </tbody>
                        </table>
                        <?php cic_admin_table_pagination($news_query, $news_page, 'news_page'); ?>
                    <?php else : ?>
                        <div class="cic-empty-state">
                            <p><?php esc_html_e('No news items published yet. Fallback demo news are currently shown on the homepage.', 'cic-theme'); ?></p>
                            <a href="<?php echo esc_url(admin_url('post-new.php?post_type=news')); ?>" class="button"><?php esc_html_e('Create your first News Item', 'cic-theme'); ?></a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Note about Latest Ticker sourcing from News & Events -->
        <div class="notice notice-info inline" style="margin-top: 24px; padding: 14px 18px; border-left-color: #2271b1; background: #f0f6fc; border-radius: 6px;">
            <p style="margin: 0; font-size: 13.5px; line-height: 1.5;">
                <span class="dashicons dashicons-info" style="color: #2271b1; margin-top: -2px;"></span>
                <strong><?php esc_html_e('Latest Ticker Sourcing:', 'cic-theme'); ?></strong>
                <?php esc_html_e('The scrolling LATEST ticker on the landing page automatically streams items directly from your published News and Events. When adding or editing any Event or News item, you can use the "Show in Latest Ticker" option to control whether it appears in the ticker.', 'cic-theme'); ?>
            </p>
        </div>
    </div>
    <?php
}

/**
 * 3. About Us & Head's Message Settings Page
 */
function cic_render_about_head_page() {
    $settings = cic_get_about_head_settings();
    ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('about-head'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php
            settings_fields('cic_about_head_settings_group');
            ?>
            <!-- About Us Section -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-welcome-learn-more"></span> <?php esc_html_e('About the School Card Settings', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Configure the introductory description, visibility line limits, and key info table.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-fields-grid-2">
                        <div class="cic-field-group">
                            <label for="about_title"><?php esc_html_e('Section Title', 'cic-theme'); ?></label>
                            <input type="text" id="about_title" name="cic_about_head_settings[about_title]" value="<?php echo esc_attr($settings['about_title']); ?>" class="large-text" placeholder="About the School">
                        </div>

                        <div class="cic-field-group">
                            <label for="established_text"><?php esc_html_e('Established Tag / Pill', 'cic-theme'); ?></label>
                            <input type="text" id="established_text" name="cic_about_head_settings[established_text]" value="<?php echo esc_attr($settings['established_text']); ?>" class="regular-text" placeholder="Established 1996">
                        </div>
                    </div>

                    <div class="cic-field-group">
                        <label for="about_body"><?php esc_html_e('About Us Paragraphs / Content', 'cic-theme'); ?></label>
                        <?php wp_editor($settings['about_body'], 'about_body', array(
                            'textarea_name' => 'cic_about_head_settings[about_body]',
                            'textarea_rows' => 8,
                            'media_buttons' => false,
                            'quicktags' => true,
                            'tinymce' => array('toolbar1' => 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo,cic_image_framing', 'toolbar2' => ''),
                        )); ?>
                        <p class="description"><?php esc_html_e('Use the visual toolbar to format paragraphs, headings, bold text and lists. The complete content is preserved when saved.', 'cic-theme'); ?></p>
                    </div>

                    <div class="cic-fields-grid-3">
                        <div class="cic-field-group">
                            <label for="visible_lines"><?php esc_html_e('Visible Lines Limit', 'cic-theme'); ?></label>
                            <input type="number" id="visible_lines" name="cic_about_head_settings[visible_lines]" value="<?php echo esc_attr($settings['visible_lines']); ?>" min="0" step="1" class="small-text" aria-describedby="visible-lines-help">
                            <p class="description" id="visible-lines-help"><?php esc_html_e('Count lines separated by an explicit line break or a new paragraph. Screen wrapping does not count. Use 0 to show all text.', 'cic-theme'); ?></p>
                        </div>

                        <div class="cic-field-group">
                            <label for="read_more_text"><?php esc_html_e('Read More Button Label', 'cic-theme'); ?></label>
                            <input type="text" id="read_more_text" name="cic_about_head_settings[read_more_text]" value="<?php echo esc_attr($settings['read_more_text']); ?>" class="regular-text" placeholder="Read more about the School">
                        </div>

                        <div class="cic-field-group">
                            <label for="read_more_url"><?php esc_html_e('Read More Button URL', 'cic-theme'); ?></label>
                            <input type="text" id="read_more_url" name="cic_about_head_settings[read_more_url]" value="<?php echo esc_attr($settings['read_more_url']); ?>" class="regular-text" placeholder="https://... or #">
                        </div>
                    </div>

                    <!-- Details Table Repeater -->
                    <div class="cic-repeater" id="about-details-repeater" style="margin-top: 20px;">
                        <label><strong><?php esc_html_e('About the School Key Details Table (Edit, Delete, Update)', 'cic-theme'); ?></strong></label>
                        <p class="description"><?php esc_html_e('Rows shown in the key information box (e.g. Location, Affiliation, Accreditation).', 'cic-theme'); ?></p>
                        
                        <table class="widefat cic-repeater-table" style="margin-top: 8px;">
                            <thead>
                                <tr>
                                    <th style="width: 30px;"></th>
                                    <th><?php esc_html_e('Label (e.g. Location)', 'cic-theme'); ?></th>
                                    <th><?php esc_html_e('Value (e.g. IIT Campus, Kharagpur)', 'cic-theme'); ?></th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody class="cic-repeater-items" data-name="cic_about_head_settings[details_table]">
                                <?php
                                if (!empty($settings['details_table'])) :
                                    foreach ($settings['details_table'] as $index => $row) :
                                        $label = isset($row['label']) ? $row['label'] : '';
                                        $value = isset($row['value']) ? $row['value'] : '';
                                ?>
                                    <tr class="cic-repeater-row">
                                        <td class="cic-row-handle"><span class="dashicons dashicons-menu"></span></td>
                                        <td>
                                            <input type="text" name="cic_about_head_settings[details_table][<?php echo $index; ?>][label]" value="<?php echo esc_attr($label); ?>" class="regular-text" placeholder="Label">
                                        </td>
                                        <td>
                                            <input type="text" name="cic_about_head_settings[details_table][<?php echo $index; ?>][value]" value="<?php echo esc_attr($value); ?>" class="regular-text" placeholder="Value">
                                        </td>
                                        <td>
                                            <button type="button" class="button-link cic-row-delete-btn text-danger" title="Delete Row"><span class="dashicons dashicons-trash"></span></button>
                                        </td>
                                    </tr>
                                <?php
                                    endforeach;
                                endif;
                                ?>
                            </tbody>
                        </table>
                        <div style="margin-top: 8px;">
                            <button type="button" class="button button-secondary cic-repeater-add-detail-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Detail Row', 'cic-theme'); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Head's Message Section -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-id-alt"></span> <?php esc_html_e('Message from the Head Section', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Edit the official message from the Head of Department and profile details.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-fields-grid-2">
                        <div class="cic-field-group">
                            <label for="head_tagline"><?php esc_html_e('Section Tagline', 'cic-theme'); ?></label>
                            <input type="text" id="head_tagline" name="cic_about_head_settings[head_tagline]" value="<?php echo esc_attr($settings['head_tagline']); ?>" class="large-text" placeholder="— MESSAGE FROM THE HEAD">
                        </div>

                        <div class="cic-field-group">
                            <label for="head_title"><?php esc_html_e('Heading Title (HTML allowed)', 'cic-theme'); ?></label>
                            <input type="text" id="head_title" name="cic_about_head_settings[head_title]" value="<?php echo esc_attr($settings['head_title']); ?>" class="large-text" placeholder="Welcome to the G.S. Sanyal School of Telecommunication">
                        </div>
                    </div>

                    <div class="cic-field-group">
                        <label for="head_message"><?php esc_html_e('Head Message Content', 'cic-theme'); ?></label>
                        <?php wp_editor($settings['head_message'], 'head_message', array(
                            'textarea_name' => 'cic_about_head_settings[head_message]',
                            'textarea_rows' => 8,
                            'media_buttons' => false,
                            'quicktags' => true,
                            'tinymce' => array('toolbar1' => 'formatselect,bold,italic,bullist,numlist,blockquote,link,unlink,undo,redo,cic_image_framing', 'toolbar2' => ''),
                        )); ?>
                        <p class="description"><?php esc_html_e('You can write multiple paragraphs. Separate them with empty lines.', 'cic-theme'); ?></p>
                    </div>

                    <div class="cic-fields-grid-2">
                        <div class="cic-field-group">
                            <label for="head_visible_lines"><?php esc_html_e('Head’s Message — Visible Lines Limit', 'cic-theme'); ?></label>
                            <input type="number" id="head_visible_lines" name="cic_about_head_settings[head_visible_lines]" value="<?php echo esc_attr($settings['head_visible_lines']); ?>" min="0" step="1" class="small-text" aria-describedby="head-visible-lines-help">
                            <p class="description" id="head-visible-lines-help"><?php esc_html_e('Count lines separated by an explicit line break or a new paragraph. Screen wrapping does not count. Use 0 to show the full message.', 'cic-theme'); ?></p>
                        </div>
                        <div class="cic-field-group">
                            <label for="head_read_more_text"><?php esc_html_e('Head’s Message — Read More Button Label', 'cic-theme'); ?></label>
                            <input type="text" id="head_read_more_text" name="cic_about_head_settings[head_read_more_text]" value="<?php echo esc_attr($settings['head_read_more_text']); ?>" class="regular-text" placeholder="Read more">
                        </div>
                    </div>

                    <div class="cic-fields-grid-3" style="margin-top: 15px;">
                        <div class="cic-field-group">
                            <label for="head_name"><?php esc_html_e('Head Name', 'cic-theme'); ?></label>
                            <input type="text" id="head_name" name="cic_about_head_settings[head_name]" value="<?php echo esc_attr($settings['head_name']); ?>" class="regular-text" placeholder="Prof. Vikram Desai">
                        </div>

                        <div class="cic-field-group">
                            <label for="head_role"><?php esc_html_e('Designation / Role', 'cic-theme'); ?></label>
                            <input type="text" id="head_role" name="cic_about_head_settings[head_role]" value="<?php echo esc_attr($settings['head_role']); ?>" class="regular-text" placeholder="Professor & Head, G.S. Sanyal School of Telecommunication">
                        </div>

                        <div class="cic-field-group">
                            <label for="head_email"><?php esc_html_e('Head Email Address', 'cic-theme'); ?></label>
                            <input type="email" id="head_email" name="cic_about_head_settings[head_email]" value="<?php echo esc_attr($settings['head_email']); ?>" class="regular-text" placeholder="vdesai@gssst.iitkgp.ac.in">
                        </div>
                    </div>

                    <!-- Head Photo -->
                    <div class="cic-field-group" style="margin-top: 15px;">
                        <label><?php esc_html_e('Head Portrait Photo', 'cic-theme'); ?></label>
                        <div class="cic-media-picker-group">
                            <div class="cic-media-preview-box cic-portrait-preview">
                                <img src="<?php echo esc_url($settings['head_photo_url']); ?>" alt="Head Photo" class="cic-img-preview" style="<?php echo empty($settings['head_photo_url']) ? 'display:none;' : ''; ?>">
                                <div class="cic-placeholder" style="<?php echo !empty($settings['head_photo_url']) ? 'display:none;' : ''; ?>"><span class="dashicons dashicons-businessman"></span></div>
                            </div>
                            <div>
                                <input type="text" name="cic_about_head_settings[head_photo_url]" value="<?php echo esc_attr($settings['head_photo_url']); ?>" class="regular-text cic-media-url-input" placeholder="Image URL or upload from Media Library">
                                <button type="button" class="button cic-media-upload-btn"><span class="dashicons dashicons-upload"></span> <?php esc_html_e('Upload / Select Photo', 'cic-theme'); ?></button>
                                <button type="button" class="button-link cic-media-remove-btn text-danger" style="<?php echo empty($settings['head_photo_url']) ? 'display:none;' : ''; ?>"><?php esc_html_e('Remove Photo', 'cic-theme'); ?></button>
                                <?php cic_image_frame_controls('cic_about_head_settings[head_photo_frame]', $settings['head_photo_url'], $settings['head_photo_frame'] ?? array(), 'portrait', 50); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save About & Head Changes', 'cic-theme'), 'primary'); ?>
        </form>
    </div>
    <?php
}

/**
 * 4. Explore Our Department Settings Page
 */
function cic_render_dept_page() {
    $settings = cic_get_dept_settings();
    ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('dept'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php
            settings_fields('cic_dept_settings_group');
            ?>
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-grid-view"></span> <?php esc_html_e('Explore Department Section', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Keep 3 to 5 cards under Explore Our Department.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-field-group">
                        <label for="section_title"><?php esc_html_e('Section Heading', 'cic-theme'); ?></label>
                        <input type="text" id="section_title" name="cic_dept_settings[section_title]" value="<?php echo esc_attr($settings['section_title']); ?>" class="large-text" placeholder="Explore Our Department">
                    </div>
                    <div class="cic-field-group">
                        <label for="dept_section_description"><?php esc_html_e('Section Introduction', 'cic-theme'); ?></label>
                        <textarea id="dept_section_description" name="cic_dept_settings[section_description]" rows="2" class="large-text"><?php echo esc_textarea($settings['section_description']); ?></textarea>
                    </div>

                    <!-- Department Cards Repeater -->
                    <div class="cic-repeater" id="dept-cards-repeater" style="margin-top: 20px;">
                        <label><strong><?php esc_html_e('Department Cards (Add, Edit, Delete, Reorder)', 'cic-theme'); ?></strong></label>
                        
                        <div class="cic-repeater-cards cic-repeater-items" data-name="cic_dept_settings[cards]">
                            <?php 
                            if (!empty($settings['cards'])) :
                                foreach ($settings['cards'] as $index => $card) :
                                    $title = isset($card['title']) ? $card['title'] : '';
                                    $desc  = isset($card['description']) ? $card['description'] : '';
                                    $b_text = isset($card['btn_text']) ? $card['btn_text'] : '';
                                    $b_url  = isset($card['btn_url']) ? $card['btn_url'] : '';
                                    $icon   = isset($card['icon_type']) ? $card['icon_type'] : 'chip';
                            ?>
                                <div class="cic-repeater-row cic-card-item">
                                    <div class="cic-card-item-header">
                                        <span class="cic-row-handle"><span class="dashicons dashicons-menu"></span></span>
                                        <h4 class="cic-card-item-title"><?php echo !empty($title) ? esc_html($title) : 'Card #' . ($index + 1); ?></h4>
                                        <button type="button" class="button-link cic-row-delete-btn text-danger" title="Delete Card"><span class="dashicons dashicons-trash"></span></button>
                                    </div>
                                    <div class="cic-card-item-body">
                                        <div class="cic-fields-grid-2">
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e('Card Title', 'cic-theme'); ?></label>
                                                <input type="text" name="cic_dept_settings[cards][<?php echo $index; ?>][title]" value="<?php echo esc_attr($title); ?>" class="regular-text card-title-input" placeholder="e.g. Research & Innovation" required>
                                            </div>
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e('Card Icon', 'cic-theme'); ?></label>
                                                <select name="cic_dept_settings[cards][<?php echo $index; ?>][icon_type]">
                                                    <option value="chip" <?php selected($icon, 'chip'); ?>>Microchip / Processor (Research)</option>
                                                    <option value="users" <?php selected($icon, 'users'); ?>>Users / Team (Faculty & Staff)</option>
                                                    <option value="award" <?php selected($icon, 'award'); ?>>Award / Trophy (Awards)</option>
                                                    <option value="book" <?php selected($icon, 'book'); ?>>Book / Graduation (Academics)</option>
                                                    <option value="flask" <?php selected($icon, 'flask'); ?>>Flask / Science (Labs)</option>
                                                    <option value="laptop" <?php selected($icon, 'laptop'); ?>>Laptop / Code (Technology)</option>
                                                </select>
                                            </div>
                                        </div>

                                        <div class="cic-field-group">
                                            <label><?php esc_html_e('Card Description', 'cic-theme'); ?></label>
                                            <textarea name="cic_dept_settings[cards][<?php echo $index; ?>][description]" rows="2" class="large-text" placeholder="Short description..."><?php echo esc_textarea($desc); ?></textarea>
                                        </div>

                                        <div class="cic-fields-grid-2">
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e('Button Text', 'cic-theme'); ?></label>
                                                <input type="text" name="cic_dept_settings[cards][<?php echo $index; ?>][btn_text]" value="<?php echo esc_attr($b_text); ?>" class="regular-text" placeholder="Explore">
                                            </div>
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e('Button Destination URL', 'cic-theme'); ?></label>
                                                <input type="text" name="cic_dept_settings[cards][<?php echo $index; ?>][btn_url]" value="<?php echo esc_attr($b_url); ?>" class="regular-text" placeholder="https://... or #">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php 
                                endforeach;
                            endif; 
                            ?>
                        </div>
                        <div style="margin-top: 15px;">
                            <button type="button" class="button button-secondary cic-repeater-add-dept-card-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Department Card', 'cic-theme'); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Department Changes', 'cic-theme'), 'primary'); ?>
        </form>
    </div>
    <?php
}

/**
 * 5. Academics & Resources Settings Page
 */
function cic_render_academics_page() {
    $settings = cic_get_academics_settings();
    ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('academics'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php
            settings_fields('cic_academics_settings_group');
            ?>
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-welcome-learn-more"></span> <?php esc_html_e('Academics & Resources Section', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Keep 3 to 5 groups under Academics & Resources. Each group can have its own resource links.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-field-group">
                        <label for="acad_section_title"><?php esc_html_e('Section Heading', 'cic-theme'); ?></label>
                        <input type="text" id="acad_section_title" name="cic_academics_settings[section_title]" value="<?php echo esc_attr($settings['section_title']); ?>" class="large-text" placeholder="Academics & Resources">
                    </div>

                    <!-- Columns Repeater -->
                    <div class="cic-repeater" id="academics-cols-repeater" style="margin-top: 20px;">
                        <label><strong><?php esc_html_e('Columns & Academic Items', 'cic-theme'); ?></strong></label>
                        
                        <div class="cic-repeater-cards cic-repeater-items" data-name="cic_academics_settings[columns]">
                            <?php 
                            if (!empty($settings['columns'])) :
                                foreach ($settings['columns'] as $c_idx => $col) :
                                    $c_title = isset($col['col_title']) ? $col['col_title'] : '';
                                    $items   = isset($col['items']) ? $col['items'] : array();
                            ?>
                                <div class="cic-repeater-row cic-card-item cic-acad-col-item">
                                    <div class="cic-card-item-header">
                                        <span class="cic-row-handle"><span class="dashicons dashicons-menu"></span></span>
                                        <h4 class="cic-card-item-title"><?php echo !empty($c_title) ? esc_html($c_title) : 'Column #' . ($c_idx + 1); ?></h4>
                                        <button type="button" class="button-link cic-row-delete-btn text-danger" title="Delete Column"><span class="dashicons dashicons-trash"></span></button>
                                    </div>
                                    <div class="cic-card-item-body">
                                        <div class="cic-field-group">
                                            <label><?php esc_html_e('Column Title', 'cic-theme'); ?></label>
                                            <input type="text" name="cic_academics_settings[columns][<?php echo $c_idx; ?>][col_title]" value="<?php echo esc_attr($c_title); ?>" class="regular-text acad-col-title-input" placeholder="e.g. Postgraduate Taught" required>
                                        </div>

                                        <!-- Sub items for this column -->
                                        <div class="cic-sub-repeater" style="margin-top: 10px;">
                                            <label><?php esc_html_e('Items / Programs in this column:', 'cic-theme'); ?></label>
                                            <table class="widefat cic-repeater-table" style="margin-top: 5px;">
                                                <thead>
                                                    <tr>
                                                        <th><?php esc_html_e('Link Title', 'cic-theme'); ?></th>
                                                        <th><?php esc_html_e('Link Destination URL', 'cic-theme'); ?></th>
                                                        <th style="width: 40px;"></th>
                                                    </tr>
                                                </thead>
                                                <tbody class="cic-sub-repeater-items" data-parent-idx="<?php echo $c_idx; ?>">
                                                    <?php 
                                                    if (!empty($items)) :
                                                        foreach ($items as $i_idx => $item) :
                                                            $i_title = isset($item['title']) ? $item['title'] : '';
                                                            $i_url   = isset($item['url']) ? $item['url'] : '';
                                                    ?>
                                                        <tr class="cic-sub-row">
                                                            <td>
                                                                <input type="text" name="cic_academics_settings[columns][<?php echo $c_idx; ?>][items][<?php echo $i_idx; ?>][title]" value="<?php echo esc_attr($i_title); ?>" class="regular-text" placeholder="Title">
                                                            </td>
                                                            <td>
                                                                <input type="text" name="cic_academics_settings[columns][<?php echo $c_idx; ?>][items][<?php echo $i_idx; ?>][url]" value="<?php echo esc_attr($i_url); ?>" class="regular-text" placeholder="URL">
                                                            </td>
                                                            <td>
                                                                <button type="button" class="button-link cic-sub-row-delete-btn text-danger" title="Delete Item"><span class="dashicons dashicons-trash"></span></button>
                                                            </td>
                                                        </tr>
                                                    <?php 
                                                        endforeach;
                                                    endif; 
                                                    ?>
                                                </tbody>
                                            </table>
                                            <div style="margin-top: 5px;">
                                                <button type="button" class="button button-small cic-sub-add-item-btn" data-parent-idx="<?php echo $c_idx; ?>"><span class="dashicons dashicons-plus"></span> <?php esc_html_e('Add Item', 'cic-theme'); ?></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php 
                                endforeach;
                            endif; 
                            ?>
                        </div>
                        <div style="margin-top: 15px;">
                            <button type="button" class="button button-secondary cic-repeater-add-acad-col-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Column', 'cic-theme'); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Academics Changes', 'cic-theme'), 'primary'); ?>
        </form>
    </div>
    <?php
}

/**
 * 6. Header & Footer Settings Page (Common to all pages)
 * 6. Photo Gallery Settings Page (Marquee Strip)
 */
function cic_render_gallery_page() {
    $settings = cic_get_gallery_settings();
    $images   = !empty($settings['images']) ? $settings['images'] : array();
    $speed    = isset($settings['speed']) ? $settings['speed'] : 'normal';
    $pause    = !empty($settings['pause_on_hover']) ? 1 : 0;
    ?>
    <div class="wrap cic-admin-wrap">
        <?php cic_admin_nav_tabs('gallery'); ?>

        <?php cic_admin_settings_notifications(); ?>

        <form method="post" action="options.php" class="cic-admin-form">
            <?php settings_fields('cic_gallery_settings_group'); ?>

            <div class="cic-admin-card">
                <div class="cic-card-header cic-header-between">
                    <div>
                        <h3><span class="dashicons dashicons-format-gallery"></span> <?php esc_html_e('Photo Gallery Strip (Landing Page)', 'cic-theme'); ?></h3>
                        <p><?php esc_html_e('Manage photos displayed in the horizontal marquee strip between Academics & Resources and the Footer. All images scroll continuously from right to left, sized so 7 images fit on desktop. If no images are added, this section automatically hides completely.', 'cic-theme'); ?></p>
                    </div>
                    <div style="display: flex; gap: 8px;">
                        <button type="button" class="button button-primary cic-gallery-batch-upload-btn">
                            <span class="dashicons dashicons-images-alt2"></span> <?php esc_html_e('Select / Upload Multiple Images', 'cic-theme'); ?>
                        </button>
                        <button type="button" class="button button-secondary cic-repeater-add-gallery-btn">
                            <span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Single Image', 'cic-theme'); ?>
                        </button>
                        <button type="button" class="button button-secondary cic-gallery-add-video-btn"><span class="dashicons dashicons-video-alt3"></span> <?php esc_html_e('Add Video Link', 'cic-theme'); ?></button>
                    </div>
                </div>

                <div class="cic-card-body">
                    <!-- Gallery Settings: Speed & Pause -->
                    <div class="cic-fields-grid-2" style="margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #f0f0f1;">
                        <div class="cic-field-group">
                            <label for="gallery_speed"><?php esc_html_e('Scrolling Speed', 'cic-theme'); ?></label>
                            <select id="gallery_speed" name="cic_gallery_settings[speed]">
                                <option value="slow" <?php selected($speed, 'slow'); ?>><?php esc_html_e('Slow (Gentle glide ~50s)', 'cic-theme'); ?></option>
                                <option value="normal" <?php selected($speed, 'normal'); ?>><?php esc_html_e('Normal (~35s)', 'cic-theme'); ?></option>
                                <option value="fast" <?php selected($speed, 'fast'); ?>><?php esc_html_e('Fast (~22s)', 'cic-theme'); ?></option>
                            </select>
                            <p class="description"><?php esc_html_e('Speed at which the photos travel from right to left across the screen.', 'cic-theme'); ?></p>
                        </div>
                        <div class="cic-field-group" style="display: flex; flex-direction: column; justify-content: center;">
                            <label>
                                <input type="checkbox" name="cic_gallery_settings[pause_on_hover]" value="1" <?php checked($pause, 1); ?>>
                                <strong><?php esc_html_e('Pause animation on hover', 'cic-theme'); ?></strong>
                            </label>
                            <p class="description"><?php esc_html_e('Pauses the marquee glide when a user hovers their mouse over the photos.', 'cic-theme'); ?></p>
                        </div>
                    </div>

                    <!-- Images Repeater Table -->
                    <div class="cic-repeater" id="gallery-images-repeater">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                            <label><strong><?php esc_html_e('Gallery Photos (Drag to Reorder)', 'cic-theme'); ?></strong></label>
                            <span class="description"><span id="cic-gallery-count"><?php echo count($images); ?></span> <?php esc_html_e('item(s) in gallery', 'cic-theme'); ?></span>
                        </div>

                        <table class="widefat striped cic-repeater-table cic-gallery-table">
                            <thead>
                                <tr>
                                    <th style="width: 32px;"></th>
                                    <th style="width: 100px;"><?php esc_html_e('Preview', 'cic-theme'); ?></th>
                                    <th><?php esc_html_e('Photo or Video Link', 'cic-theme'); ?></th>
                                    <th style="width: 220px;"><?php esc_html_e('Name and Description', 'cic-theme'); ?></th>
                                    <th style="width: 100px;"><?php esc_html_e('Landing Page', 'cic-theme'); ?></th>
                                    <th style="width: 50px;"></th>
                                </tr>
                            </thead>
                            <tbody class="cic-repeater-items" data-name="cic_gallery_settings[images]">
                                <?php
                                if (!empty($images)) :
                                    foreach ($images as $index => $img) :
                                        $url = isset($img['image_url']) ? $img['image_url'] : '';
                                        $alt = isset($img['alt']) ? $img['alt'] : '';
                                        $caption = isset($img['caption']) ? $img['caption'] : '';
                                        $type = isset($img['type']) ? $img['type'] : 'image';
                                        $name = isset($img['name']) ? $img['name'] : $alt;
                                        $description = isset($img['description']) ? $img['description'] : $caption;
                                ?>
                                    <tr class="cic-repeater-row cic-gallery-row">
                                        <td class="cic-row-handle" style="vertical-align: middle; cursor: grab;"><span class="dashicons dashicons-menu"></span></td>
                                        <td style="vertical-align: middle;">
                                            <div class="cic-media-preview-box cic-gallery-thumb-box">
                                                <img src="<?php echo esc_url($type === 'video' ? get_template_directory_uri() . '/assets/images/landingPage.jpeg' : $url); ?>" alt="Preview" class="cic-img-preview" style="<?php echo empty($url) ? 'display:none;' : ''; ?>">
                                                <div class="cic-placeholder" style="<?php echo !empty($url) ? 'display:none;' : ''; ?>"><span class="dashicons dashicons-format-image"></span></div>
                                            </div>
                                            <?php cic_image_frame_controls("cic_gallery_settings[images][$index][frame]", $type === 'image' ? $url : '', $img['frame'] ?? array(), 'landscape', 50); ?>
                                        </td>
                                        <td style="vertical-align: middle;">
                                            <div class="cic-media-row" style="display: flex; gap: 8px; align-items: center;">
                                                <select name="cic_gallery_settings[images][<?php echo $index; ?>][type]" class="cic-gallery-type"><option value="image" <?php selected($type, 'image'); ?>>Photo</option><option value="video" <?php selected($type, 'video'); ?>>Video link</option></select>
                                                <input type="text" name="cic_gallery_settings[images][<?php echo $index; ?>][image_url]" value="<?php echo esc_attr($url); ?>" class="regular-text cic-media-url-input" placeholder="https://..." style="width: 100%;" required>
                                                <button type="button" class="button cic-media-upload-btn" style="white-space: nowrap;<?php echo $type === 'video' ? 'display:none;' : ''; ?>"><span class="dashicons dashicons-upload"></span> <?php esc_html_e('Choose Image', 'cic-theme'); ?></button>
                                            </div>
                                        </td>
                                        <td style="vertical-align: middle;">
                                            <input type="text" name="cic_gallery_settings[images][<?php echo $index; ?>][name]" value="<?php echo esc_attr($name); ?>" aria-label="Name" placeholder="Name" style="width:100%;margin-bottom:5px">
                                            <input type="text" name="cic_gallery_settings[images][<?php echo $index; ?>][description]" value="<?php echo esc_attr($description); ?>" aria-label="Description" placeholder="Description" style="width:100%">
                                        </td>
                                        <td style="vertical-align:middle"><label><input type="hidden" name="cic_gallery_settings[images][<?php echo $index; ?>][show_on_landing]" value="0"><input type="checkbox" name="cic_gallery_settings[images][<?php echo $index; ?>][show_on_landing]" value="1" <?php checked(!isset($img['show_on_landing']) || !empty($img['show_on_landing'])); ?>> Show</label></td>
                                        <td style="vertical-align: middle; text-align: center;">
                                            <button type="button" class="button-link cic-row-delete-btn text-danger" title="<?php esc_attr_e('Delete Photo', 'cic-theme'); ?>"><span class="dashicons dashicons-trash"></span></button>
                                        </td>
                                    </tr>
                                <?php
                                    endforeach;
                                endif;
                                ?>
                            </tbody>
                        </table>

                        <template id="cic-gallery-framing-template"><?php cic_image_frame_controls('cic_gallery_settings[images][ROW_INDEX][frame]', '', array(), 'landscape', 50); ?></template>

                        <div style="margin-top: 15px; display: flex; gap: 10px; align-items: center;">
                            <button type="button" class="button button-primary cic-gallery-batch-upload-btn">
                                <span class="dashicons dashicons-images-alt2"></span> <?php esc_html_e('Select / Upload Multiple Images', 'cic-theme'); ?>
                            </button>
                            <button type="button" class="button button-secondary cic-repeater-add-gallery-btn">
                                <span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Single Image Row', 'cic-theme'); ?>
                            </button>
                            <?php if (!empty($images)) : ?>
                                <button type="button" class="button-link cic-gallery-clear-all-btn text-danger" style="margin-left: auto;">
                                    <span class="dashicons dashicons-trash"></span> <?php esc_html_e('Remove All Images (Hide Section)', 'cic-theme'); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Gallery Changes', 'cic-theme'), 'primary'); ?>
        </form>
    </div>
    <?php
}

/**
 * 7. Header & Footer Settings Page (Common to all pages)
 */
function cic_render_header_page() {
    cic_render_header_footer_page('header');
}

function cic_render_footer_page() {
    cic_render_header_footer_page('footer');
}

function cic_render_header_footer_page($section = 'header') {
    if (!current_user_can('manage_options')) { return; }
    $header = cic_get_header_settings();
    $footer = cic_get_footer_settings();
    ?>
    <div class="wrap cic-admin-wrap">
        <h1><?php echo esc_html($section === 'header' ? __('Header Settings', 'cic-theme') : __('Footer Settings', 'cic-theme')); ?></h1>

        <?php cic_admin_settings_notifications(); ?>

        <?php if ($section === 'header') : ?>
        <!-- HEADER SETTINGS -->
        <form method="post" action="options.php" class="cic-admin-form" style="margin-bottom: 40px;">
            <?php settings_fields('cic_header_settings_group'); ?>
            
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-heading"></span> <?php esc_html_e('Header: Branding & Logo', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Change the department name, institute subtitle, and logo shown in the top header.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-fields-grid-2">
                        <div class="cic-field-group">
                            <label for="dept_name"><?php esc_html_e('Department Name (Title)', 'cic-theme'); ?></label>
                            <input type="text" id="dept_name" name="cic_header_settings[dept_name]" value="<?php echo esc_attr($header['dept_name']); ?>" class="large-text" placeholder="G.S. Sanyal School of Telecommunication" required>
                        </div>

                        <div class="cic-field-group">
                            <label for="dept_subtitle"><?php esc_html_e('Institution Subtitle', 'cic-theme'); ?></label>
                            <input type="text" id="dept_subtitle" name="cic_header_settings[dept_subtitle]" value="<?php echo esc_attr($header['dept_subtitle']); ?>" class="large-text" placeholder="INDIAN INSTITUTE OF TECHNOLOGY KHARAGPUR" required>
                        </div>
                    </div>

                    <!-- Logo Upload -->
                    <div class="cic-field-group" style="margin-top: 15px;">
                        <label><?php esc_html_e('Header Logo Image', 'cic-theme'); ?></label>
                        <label><?php esc_html_e('Header Logo Image (IIT KGP)', 'cic-theme'); ?></label>
                        <div class="cic-media-picker-group">
                            <div class="cic-media-preview-box cic-logo-preview">
                                <img src="<?php echo esc_url($header['logo_url']); ?>" alt="Logo Preview" class="cic-img-preview" style="<?php echo empty($header['logo_url']) ? 'display:none;' : ''; ?>">
                                <div class="cic-placeholder" style="<?php echo !empty($header['logo_url']) ? 'display:none;' : ''; ?>"><span class="dashicons dashicons-format-image"></span></div>
                            </div>
                            <div>
                                <input type="text" name="cic_header_settings[logo_url]" value="<?php echo esc_attr($header['logo_url']); ?>" class="regular-text cic-media-url-input" placeholder="Logo image URL">
                                <button type="button" class="button cic-media-upload-btn"><span class="dashicons dashicons-upload"></span> <?php esc_html_e('Upload / Select Logo', 'cic-theme'); ?></button>
                                <button type="button" class="button-link cic-media-remove-btn text-danger" style="<?php echo empty($header['logo_url']) ? 'display:none;' : ''; ?>"><?php esc_html_e('Reset / Remove', 'cic-theme'); ?></button>
                                <?php cic_image_frame_controls('cic_header_settings[logo_frame]', $header['logo_url'], $header['logo_frame'] ?? array(), 'logo', 50); ?>
                            </div>
                        </div>
                    </div>

                    <!-- Department Logo Upload -->
                    <div class="cic-field-group" style="margin-top: 15px;">
                        <label><?php esc_html_e('Department Logo Image', 'cic-theme'); ?></label>
                        <div class="cic-media-picker-group">
                            <div class="cic-media-preview-box cic-logo-preview">
                                <img src="<?php echo esc_url($header['dept_logo_url']); ?>" alt="Dept Logo Preview" class="cic-img-preview" style="<?php echo empty($header['dept_logo_url']) ? 'display:none;' : ''; ?>">
                                <div class="cic-placeholder" style="<?php echo !empty($header['dept_logo_url']) ? 'display:none;' : ''; ?>"><span class="dashicons dashicons-format-image"></span></div>
                            </div>
                            <div>
                                <input type="text" name="cic_header_settings[dept_logo_url]" value="<?php echo esc_attr($header['dept_logo_url']); ?>" class="regular-text cic-media-url-input" placeholder="Department logo image URL">
                                <button type="button" class="button cic-media-upload-btn"><span class="dashicons dashicons-upload"></span> <?php esc_html_e('Upload / Select Dept Logo', 'cic-theme'); ?></button>
                                <button type="button" class="button-link cic-media-remove-btn text-danger" style="<?php echo empty($header['dept_logo_url']) ? 'display:none;' : ''; ?>"><?php esc_html_e('Reset / Remove', 'cic-theme'); ?></button>
                                <?php cic_image_frame_controls('cic_header_settings[dept_logo_frame]', $header['dept_logo_url'], $header['dept_logo_frame'] ?? array(), 'logo', 50); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Hierarchical Navigation Menu Builder (Headings, Subheadings & Sub-subheadings) -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-menu-alt"></span> <?php esc_html_e('Header: Navigation Menu (Headings & Dropdowns)', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Manage the top navigation bar. Top buttons are Headings. If a Heading has Subheadings, they appear in a dropdown on hover. Subheadings can also have Sub-subheadings (up to 3 levels). You can add, edit, or delete items at each level.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div id="cic-nav-builder" class="cic-nav-builder">
                        <div class="cic-nav-headings-list">
                            <?php 
                            if (!empty($header['nav_headings']) && is_array($header['nav_headings'])) :
                                foreach ($header['nav_headings'] as $h_idx => $heading) :
                                    $h_title = isset($heading['title']) ? $heading['title'] : '';
                                    $h_url   = isset($heading['url']) ? $heading['url'] : '';
                            ?>
                                <div class="cic-heading-item cic-tree-card" data-heading-idx="<?php echo $h_idx; ?>">
                                    <div class="cic-tree-card-header cic-heading-header" style="cursor: grab;">
                                        <span class="cic-tree-badge badge-heading">HEADING <?php echo ($h_idx + 1); ?></span>
                                        <strong class="cic-heading-label-preview"><?php echo esc_html(!empty($h_title) ? $h_title : 'New Heading'); ?></strong>
                                        <div class="cic-tree-actions">
                                            <button type="button" class="button button-small cic-move-heading-up-btn" title="<?php esc_attr_e('Move Up', 'cic-theme'); ?>"><span class="dashicons dashicons-arrow-up-alt2"></span> <?php esc_html_e('Up', 'cic-theme'); ?></button>
                                            <button type="button" class="button button-small cic-move-heading-down-btn" title="<?php esc_attr_e('Move Down', 'cic-theme'); ?>"><span class="dashicons dashicons-arrow-down-alt2"></span> <?php esc_html_e('Down', 'cic-theme'); ?></button>
                                            <button type="button" class="button-link cic-delete-heading-btn text-danger" title="Delete Heading"><span class="dashicons dashicons-trash"></span> <?php esc_html_e('Delete', 'cic-theme'); ?></button>
                                        </div>
                                    </div>
                                    <div class="cic-tree-card-body">
                                        <div class="cic-fields-grid-2">
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e('Heading Label (Top-level Button)', 'cic-theme'); ?></label>
                                                <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][title]" value="<?php echo esc_attr($h_title); ?>" class="regular-text cic-heading-title-input" placeholder="e.g. HOME, PEOPLE, ACADEMICS" required>
                                            </div>
                                            <div class="cic-field-group">
                                                <label><?php esc_html_e('Destination URL', 'cic-theme'); ?></label>
                                                <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][url]" value="<?php echo esc_attr($h_url); ?>" class="regular-text" placeholder="https://... or #">
                                            </div>
                                        </div>

                                        <!-- Subheadings Container -->
                                        <div class="cic-subheadings-wrapper">
                                            <div class="cic-level-header">
                                                <label><strong><span class="dashicons dashicons-arrow-down-alt2"></span> <?php esc_html_e('Dropdown Subheadings (Visible on hover)', 'cic-theme'); ?></strong></label>
                                                <span class="description"><?php esc_html_e('(Optional) If empty, this heading acts as a direct link without a dropdown', 'cic-theme'); ?></span>
                                            </div>
                                            <div class="cic-subheadings-list">
                                                <?php 
                                                if (!empty($heading['subheadings']) && is_array($heading['subheadings'])) :
                                                    foreach ($heading['subheadings'] as $s_idx => $sub) :
                                                        $s_title = isset($sub['title']) ? $sub['title'] : '';
                                                        $s_url   = isset($sub['url']) ? $sub['url'] : '';
                                                ?>
                                                    <div class="cic-subheading-item cic-tree-card-sub" data-sub-idx="<?php echo $s_idx; ?>">
                                                        <div class="cic-tree-card-header cic-subheading-header" style="cursor: grab;">
                                                            <span class="cic-tree-badge badge-subheading">SUBHEADING</span>
                                                            <strong class="cic-subheading-label-preview"><?php echo esc_html(!empty($s_title) ? $s_title : 'New Subheading'); ?></strong>
                                                            <div class="cic-tree-actions">
                                                                <button type="button" class="button button-small cic-move-sub-up-btn" title="<?php esc_attr_e('Move Up', 'cic-theme'); ?>"><span class="dashicons dashicons-arrow-up-alt2"></span></button>
                                                                <button type="button" class="button button-small cic-move-sub-down-btn" title="<?php esc_attr_e('Move Down', 'cic-theme'); ?>"><span class="dashicons dashicons-arrow-down-alt2"></span></button>
                                                                <button type="button" class="button-link cic-delete-subheading-btn text-danger" title="Delete Subheading"><span class="dashicons dashicons-trash"></span> <?php esc_html_e('Delete', 'cic-theme'); ?></button>
                                                            </div>
                                                        </div>
                                                        <div class="cic-tree-card-body">
                                                            <div class="cic-fields-grid-2">
                                                                <div class="cic-field-group">
                                                                    <label><?php esc_html_e('Subheading Label', 'cic-theme'); ?></label>
                                                                    <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][subheadings][<?php echo $s_idx; ?>][title]" value="<?php echo esc_attr($s_title); ?>" class="regular-text cic-subheading-title-input" placeholder="e.g. Faculty Members" required>
                                                                </div>
                                                                <div class="cic-field-group">
                                                                    <label><?php esc_html_e('Destination URL', 'cic-theme'); ?></label>
                                                                    <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][subheadings][<?php echo $s_idx; ?>][url]" value="<?php echo esc_attr($s_url); ?>" class="regular-text" placeholder="https://... or #">
                                                                </div>
                                                            </div>

                                                            <!-- Sub-subheadings Container -->
                                                            <div class="cic-subsubheadings-wrapper">
                                                                <div class="cic-level-header">
                                                                    <label><strong><span class="dashicons dashicons-arrow-right-alt2"></span> <?php esc_html_e('Sub-subheadings (Nested 3rd Level)', 'cic-theme'); ?></strong></label>
                                                                    <span class="description"><?php esc_html_e('(Optional) Displays nested side-dropdown when hovering this subheading', 'cic-theme'); ?></span>
                                                                </div>
                                                                <div class="cic-subsubheadings-list">
                                                                    <?php 
                                                                    if (!empty($sub['sub_subheadings']) && is_array($sub['sub_subheadings'])) :
                                                                        foreach ($sub['sub_subheadings'] as $ss_idx => $sub3) :
                                                                            $ss_title = isset($sub3['title']) ? $sub3['title'] : '';
                                                                            $ss_url   = isset($sub3['url']) ? $sub3['url'] : '';
                                                                    ?>
                                                                        <div class="cic-subsubheading-row">
                                                                            <span class="cic-tree-badge badge-subsub">LEVEL 3</span>
                                                                            <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][subheadings][<?php echo $s_idx; ?>][sub_subheadings][<?php echo $ss_idx; ?>][title]" value="<?php echo esc_attr($ss_title); ?>" class="regular-text" placeholder="e.g. Professors" required>
                                                                            <input type="text" name="cic_header_settings[nav_headings][<?php echo $h_idx; ?>][subheadings][<?php echo $s_idx; ?>][sub_subheadings][<?php echo $ss_idx; ?>][url]" value="<?php echo esc_attr($ss_url); ?>" class="regular-text" placeholder="https://... or #">
                                                                            <button type="button" class="button-link cic-delete-subsubheading-btn text-danger" title="Delete Sub-subheading"><span class="dashicons dashicons-trash"></span></button>
                                                                        </div>
                                                                    <?php 
                                                                        endforeach;
                                                                    endif; 
                                                                    ?>
                                                                </div>
                                                                <div style="margin-top: 8px;">
                                                                    <button type="button" class="button button-small cic-add-subsubheading-btn"><span class="dashicons dashicons-plus"></span> <?php esc_html_e('Add Sub-subheading', 'cic-theme'); ?></button>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </div>
                                                <?php 
                                                    endforeach;
                                                endif; 
                                                ?>
                                            </div>
                                            <div style="margin-top: 10px;">
                                                <button type="button" class="button button-secondary cic-add-subheading-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Subheading', 'cic-theme'); ?></button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            <?php 
                                endforeach;
                            endif; 
                            ?>
                        </div>
                        <?php 
                        $total_headings = (!empty($header['nav_headings']) && is_array($header['nav_headings'])) ? count($header['nav_headings']) : 0;
                        $is_heading_max = ($total_headings >= 8);
                        ?>
                        <div style="margin-top: 16px; display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                            <button type="button" class="button button-primary cic-add-heading-btn" <?php if ($is_heading_max) echo 'disabled'; ?>>
                                <span class="dashicons dashicons-plus-alt2"></span> <?php echo $is_heading_max ? esc_html__('Maximum 8 Headings Reached', 'cic-theme') : esc_html__('Add Heading (Top-Level Menu)', 'cic-theme'); ?>
                            </button>
                            <span class="cic-heading-counter" style="color: #646970; font-size: 13px;">
                                (<strong id="cic-heading-count-num"><?php echo intval($total_headings); ?></strong>/8 allowed)
                            </span>
                            <?php if ($is_heading_max) : ?>
                                <span id="cic-heading-limit-notice" style="color: #d63638; font-weight: 600; font-size: 13px;">(Maximum 8 navbar headings allowed)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Header Settings', 'cic-theme'), 'primary'); ?>
        </form>

        <?php endif; ?>

        <?php if ($section === 'footer') : ?>
        <!-- FOOTER SETTINGS -->
        <form method="post" action="options.php" class="cic-admin-form">
            <?php settings_fields('cic_footer_settings_group'); ?>

            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-editor-kitchensink"></span> <?php esc_html_e('Footer: Branding & Address', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Configure the department information in the footer.', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-field-group">
                        <label for="footer_brand_title"><?php esc_html_e('Footer Brand Title', 'cic-theme'); ?></label>
                        <input type="text" id="footer_brand_title" name="cic_footer_settings[brand_title]" value="<?php echo esc_attr($footer['brand_title']); ?>" class="large-text" placeholder="G.S. Sanyal School of Telecommunication">
                    </div>

                    <div class="cic-field-group">
                        <label for="footer_brand_address"><?php esc_html_e('Footer Address', 'cic-theme'); ?></label>
                        <textarea id="footer_brand_address" name="cic_footer_settings[brand_address]" rows="2" class="large-text"><?php echo esc_textarea($footer['brand_address']); ?></textarea>
                    </div>

                    <div class="cic-field-group">
                        <label><?php esc_html_e('Footer Crest / Logo Image', 'cic-theme'); ?></label>
                        <div class="cic-media-picker-group">
                            <div class="cic-media-preview-box cic-logo-preview">
                                <img src="<?php echo esc_url($footer['brand_logo_url']); ?>" alt="Footer Logo" class="cic-img-preview" style="<?php echo empty($footer['brand_logo_url']) ? 'display:none;' : ''; ?>">
                                <div class="cic-placeholder" style="<?php echo !empty($footer['brand_logo_url']) ? 'display:none;' : ''; ?>"><span class="dashicons dashicons-format-image"></span></div>
                            </div>
                            <div>
                                <input type="text" name="cic_footer_settings[brand_logo_url]" value="<?php echo esc_attr($footer['brand_logo_url']); ?>" class="regular-text cic-media-url-input" placeholder="Logo URL">
                                <button type="button" class="button cic-media-upload-btn"><span class="dashicons dashicons-upload"></span> <?php esc_html_e('Choose Logo', 'cic-theme'); ?></button>
                                <?php cic_image_frame_controls('cic_footer_settings[brand_logo_frame]', $footer['brand_logo_url'], $footer['brand_logo_frame'] ?? array(), 'logo', 50); ?>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Links Columns -->
            <div class="cic-admin-grid-2">
                <!-- Quick Links -->
                <div class="cic-admin-card">
                    <div class="cic-card-header">
                        <h3><span class="dashicons dashicons-admin-links"></span> <?php esc_html_e('Footer Quick Links', 'cic-theme'); ?></h3>
                    </div>
                    <div class="cic-card-body">
                        <div class="cic-repeater" id="footer-quick-links-repeater">
                            <table class="widefat cic-repeater-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e('Link Title', 'cic-theme'); ?></th>
                                        <th><?php esc_html_e('Destination URL', 'cic-theme'); ?></th>
                                        <th style="width: 40px;"></th>
                                    </tr>
                                </thead>
                                <tbody class="cic-repeater-items" data-name="cic_footer_settings[quick_links]">
                                    <?php 
                                    if (!empty($footer['quick_links'])) :
                                        foreach ($footer['quick_links'] as $index => $item) :
                                            $t = isset($item['title']) ? $item['title'] : '';
                                            $u = isset($item['url']) ? $item['url'] : '';
                                    ?>
                                        <tr class="cic-repeater-row">
                                            <td><input type="text" name="cic_footer_settings[quick_links][<?php echo $index; ?>][title]" value="<?php echo esc_attr($t); ?>" class="regular-text" placeholder="Title"></td>
                                            <td><input type="text" name="cic_footer_settings[quick_links][<?php echo $index; ?>][url]" value="<?php echo esc_attr($u); ?>" class="regular-text" placeholder="URL"></td>
                                            <td><button type="button" class="button-link cic-row-delete-btn text-danger"><span class="dashicons dashicons-trash"></span></button></td>
                                        </tr>
                                    <?php 
                                        endforeach;
                                    endif; 
                                    ?>
                                </tbody>
                            </table>
                            <div style="margin-top: 8px;">
                                <button type="button" class="button button-secondary cic-repeater-add-quick-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Quick Link', 'cic-theme'); ?></button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Academics Links -->
                <div class="cic-admin-card">
                    <div class="cic-card-header">
                        <h3><span class="dashicons dashicons-book"></span> <?php esc_html_e('Footer Academics Links', 'cic-theme'); ?></h3>
                    </div>
                    <div class="cic-card-body">
                        <div class="cic-repeater" id="footer-acad-links-repeater">
                            <table class="widefat cic-repeater-table">
                                <thead>
                                    <tr>
                                        <th><?php esc_html_e('Link Title', 'cic-theme'); ?></th>
                                        <th><?php esc_html_e('Destination URL', 'cic-theme'); ?></th>
                                        <th style="width: 40px;"></th>
                                    </tr>
                                </thead>
                                <tbody class="cic-repeater-items" data-name="cic_footer_settings[academics_links]">
                                    <?php 
                                    if (!empty($footer['academics_links'])) :
                                        foreach ($footer['academics_links'] as $index => $item) :
                                            $t = isset($item['title']) ? $item['title'] : '';
                                            $u = isset($item['url']) ? $item['url'] : '';
                                    ?>
                                        <tr class="cic-repeater-row">
                                            <td><input type="text" name="cic_footer_settings[academics_links][<?php echo $index; ?>][title]" value="<?php echo esc_attr($t); ?>" class="regular-text" placeholder="Title"></td>
                                            <td><input type="text" name="cic_footer_settings[academics_links][<?php echo $index; ?>][url]" value="<?php echo esc_attr($u); ?>" class="regular-text" placeholder="URL"></td>
                                            <td><button type="button" class="button-link cic-row-delete-btn text-danger"><span class="dashicons dashicons-trash"></span></button></td>
                                        </tr>
                                    <?php 
                                        endforeach;
                                    endif; 
                                    ?>
                                </tbody>
                            </table>
                            <div style="margin-top: 8px;">
                                <button type="button" class="button button-secondary cic-repeater-add-acad-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Academics Link', 'cic-theme'); ?></button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Footer Location Map -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-location"></span> <?php esc_html_e('Footer: Department Location & Interactive Map', 'cic-theme'); ?></h3>
                    <p><?php esc_html_e('Configure the interactive location map shown on the right side of the footer (e.g. Takshashila Building, IIT Kharagpur).', 'cic-theme'); ?></p>
                </div>
                <div class="cic-card-body">
                    <div class="cic-field-group">
                        <label>
                            <input type="checkbox" name="cic_footer_settings[show_map]" value="1" <?php checked(!empty($footer['show_map']), 1); ?>>
                            <strong><?php esc_html_e('Display Location Map in Footer (Right Column)', 'cic-theme'); ?></strong>
                        </label>
                    </div>

                    <div class="cic-fields-grid-2" style="margin-top: 15px;">
                        <div class="cic-field-group">
                            <label for="footer_map_title"><?php esc_html_e('Map Column Title', 'cic-theme'); ?></label>
                            <input type="text" id="footer_map_title" name="cic_footer_settings[map_title]" value="<?php echo esc_attr(!empty($footer['map_title']) ? $footer['map_title'] : 'FIND US'); ?>" class="regular-text" placeholder="FIND US">
                        </div>

                        <div class="cic-field-group">
                            <label for="footer_map_location_name"><?php esc_html_e('Location Caption / Venue', 'cic-theme'); ?></label>
                            <input type="text" id="footer_map_location_name" name="cic_footer_settings[map_location_name]" value="<?php echo esc_attr(!empty($footer['map_location_name']) ? $footer['map_location_name'] : 'Takshashila Building, IIT Kharagpur'); ?>" class="regular-text" placeholder="Takshashila Building, IIT Kharagpur">
                        </div>
                    </div>

                    <div class="cic-field-group" style="margin-top: 15px;">
                        <label for="footer_map_embed_url"><?php esc_html_e('Google Map Embed URL', 'cic-theme'); ?></label>
                        <input type="text" id="footer_map_embed_url" name="cic_footer_settings[map_embed_url]" value="<?php echo esc_attr(!empty($footer['map_embed_url']) ? $footer['map_embed_url'] : 'https://maps.google.com/maps?q=Takshashila+Building,+IIT+Kharagpur&t=&z=16&ie=UTF8&iwloc=&output=embed'); ?>" class="large-text" placeholder="https://maps.google.com/maps?...">
                        <p class="description"><?php esc_html_e('Google Maps embed URL for the iframe. Points to Takshashila Building, IIT Kharagpur by default.', 'cic-theme'); ?></p>
                    </div>
                </div>
            </div>

            <!-- Contact Information & Bottom Row -->
            <div class="cic-admin-card">
                <div class="cic-card-header">
                    <h3><span class="dashicons dashicons-email-alt"></span> <?php esc_html_e('Footer Contact Us & Legal', 'cic-theme'); ?></h3>
                </div>
                <div class="cic-card-body">
                    <div class="cic-fields-grid-2">
                        <div class="cic-field-group">
                            <label for="contact_email"><?php esc_html_e('Contact Email Address', 'cic-theme'); ?></label>
                            <input type="email" id="contact_email" name="cic_footer_settings[contact_email]" value="<?php echo esc_attr($footer['contact_email']); ?>" class="regular-text" placeholder="head@gssst.iitkgp.ac.in">
                        </div>

                        <div class="cic-field-group">
                            <label for="contact_phone"><?php esc_html_e('Contact Phone Number', 'cic-theme'); ?></label>
                            <input type="text" id="contact_phone" name="cic_footer_settings[contact_phone]" value="<?php echo esc_attr($footer['contact_phone']); ?>" class="regular-text" placeholder="+91-3222-282227">
                        </div>
                    </div>

                    <div class="cic-field-group" style="margin-top: 15px;">
                        <label for="copyright_text"><?php esc_html_e('Copyright Notice', 'cic-theme'); ?></label>
                        <input type="text" id="copyright_text" name="cic_footer_settings[copyright_text]" value="<?php echo esc_attr($footer['copyright_text']); ?>" class="large-text" placeholder="© 2026 IIT Kharagpur. All Rights Reserved.">
                    </div>

                    <!-- Legal links repeater -->
                    <div class="cic-repeater" id="footer-legal-links-repeater" style="margin-top: 15px;">
                        <label><strong><?php esc_html_e('Footer Legal Links (e.g. Privacy Policy, Terms of Use)', 'cic-theme'); ?></strong></label>
                        <table class="widefat cic-repeater-table" style="margin-top: 8px;">
                            <thead>
                                <tr>
                                    <th><?php esc_html_e('Link Title', 'cic-theme'); ?></th>
                                    <th><?php esc_html_e('Destination URL', 'cic-theme'); ?></th>
                                    <th style="width: 40px;"></th>
                                </tr>
                            </thead>
                            <tbody class="cic-repeater-items" data-name="cic_footer_settings[legal_links]">
                                <?php 
                                if (!empty($footer['legal_links'])) :
                                    foreach ($footer['legal_links'] as $index => $item) :
                                        $t = isset($item['title']) ? $item['title'] : '';
                                        $u = isset($item['url']) ? $item['url'] : '';
                                ?>
                                    <tr class="cic-repeater-row">
                                        <td><input type="text" name="cic_footer_settings[legal_links][<?php echo $index; ?>][title]" value="<?php echo esc_attr($t); ?>" class="regular-text" placeholder="Privacy Policy"></td>
                                        <td><input type="text" name="cic_footer_settings[legal_links][<?php echo $index; ?>][url]" value="<?php echo esc_attr($u); ?>" class="regular-text" placeholder="#"></td>
                                        <td><button type="button" class="button-link cic-row-delete-btn text-danger"><span class="dashicons dashicons-trash"></span></button></td>
                                    </tr>
                                <?php 
                                    endforeach;
                                endif; 
                                ?>
                            </tbody>
                        </table>
                        <div style="margin-top: 8px;">
                            <button type="button" class="button button-secondary cic-repeater-add-legal-btn"><span class="dashicons dashicons-plus-alt2"></span> <?php esc_html_e('Add Legal Link', 'cic-theme'); ?></button>
                        </div>
                    </div>
                </div>
            </div>

            <?php submit_button(__('Save Footer Settings', 'cic-theme'), 'primary'); ?>
        </form>
        <?php endif; ?>
    </div>
    <?php
}


/**
 * Faculty Page Settings View
 */
function cic_render_faculty_page_settings() {
    if (!current_user_can('manage_options')) return;

    if (isset($_POST['cic_faculty_settings_submit']) && check_admin_referer('cic_save_faculty_settings')) {
        foreach (array('cic_faculty_banner_title', 'cic_faculty_banner_subtitle') as $option) {
            if (is_string($_POST[$option] ?? null)) {
                update_option($option, sanitize_text_field(wp_unslash($_POST[$option])));
            }
        }
        add_settings_error('cic_faculty_page', 'saved', 'Faculty Page Settings Saved.', 'success');
        cic_admin_settings_notifications();
    }

    $title = get_option('cic_faculty_banner_title', 'Faculty Directory');
    $subtitle = get_option('cic_faculty_banner_subtitle', 'Meet our distinguished faculty driving the future of Telecommunication at IIT KGP');

    ?>
    <div class="wrap cic-admin-wrap">
        <div class="cic-admin-content">
            <h1 class="wp-heading-inline"><?php esc_html_e('Faculty Page Settings', 'cic-theme'); ?></h1>
            <p>
                <?php if (current_user_can('create_users')) : ?>
                    <a class="button button-primary" href="<?php echo esc_url(cic_add_user_url('faculty')); ?>">Add Faculty</a>
                <?php endif; ?>
                <?php if (current_user_can('list_users')) : ?>
                    <a class="button" href="<?php echo esc_url(admin_url('users.php?role=faculty')); ?>">List Faculty</a>
                <?php endif; ?>
                <a class="button" href="<?php echo esc_url(home_url('/faculty/')); ?>">View Faculty Directory</a>
            </p>
            <p class="description"><?php esc_html_e('Manage the title and subtitle for the Faculty Directory page.', 'cic-theme'); ?></p>
            
            <form method="post" action="">
                <?php wp_nonce_field('cic_save_faculty_settings'); ?>
                

                <div class="cic-admin-card">
                    <h3><span class="dashicons dashicons-edit"></span> Header Text Content</h3>
                    <table class="form-table">
                        <tr>
                            <th scope="row"><label>Banner Title</label></th>
                            <td>
                                <input type="text" name="cic_faculty_banner_title" value="<?php echo esc_attr($title); ?>" class="large-text">
                            </td>
                        </tr>
                        <tr>
                            <th scope="row"><label>Banner Subtitle</label></th>
                            <td>
                                <textarea name="cic_faculty_banner_subtitle" rows="3" class="large-text"><?php echo esc_attr($subtitle); ?></textarea>
                            </td>
                        </tr>
                    </table>
                </div>


                <p class="submit">
                    <button type="submit" name="cic_faculty_settings_submit" class="button button-primary button-hero">Save Faculty Settings</button>
                </p>
            </form>
        </div>
    </div>
    <?php
}
