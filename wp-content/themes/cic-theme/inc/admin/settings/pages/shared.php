<?php

if (!defined('ABSPATH')) {
    exit();
}

/** Render independent table pages without changing homepage display counts. */
function cic_admin_table_pagination($query, $current, $parameter)
{
    $total = max(1, (int) $query->max_num_pages);
    $current = min($total, max(1, (int) $current));
    echo '<nav class="cic-table-pagination" aria-label="' .
        esc_attr(
            $parameter === 'events_page'
                ? __('Events pages', 'cic-theme')
                : __('News pages', 'cic-theme'),
        ) .
        '">';
    echo '<a class="prev page-numbers" href="' .
        esc_url(add_query_arg($parameter, max(1, $current - 1))) .
        '">' .
        esc_html__('Previous', 'cic-theme') .
        '</a>';
    if ($total === 1) {
        echo '<span class="page-numbers current" aria-current="page">1</span>';
    }
    echo wp_kses_post(
        paginate_links([
            'base' => add_query_arg($parameter, '%#%'),
            'format' => '',
            'current' => $current,
            'total' => $total,
            'prev_next' => false,
        ]),
    );
    echo '<a class="next page-numbers" href="' .
        esc_url(add_query_arg($parameter, min($total, $current + 1))) .
        '">' .
        esc_html__('Next', 'cic-theme') .
        '</a>';
    echo '</nav>';
}

/** Deliver settings results as data for the native browser notification. */
function cic_admin_settings_notifications()
{
    $messages = [];
    foreach (get_settings_errors() as $error) {
        $messages[] = html_entity_decode(
            wp_strip_all_tags($error['message']),
            ENT_QUOTES,
            get_bloginfo('charset'),
        );
    }
    if ($messages) {
        echo '<script type="application/json" class="cic-admin-notification">' .
            wp_json_encode($messages, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) .
            '</script>';
    }
}

/**
 * Common Admin Navigation Tabs Bar
 */
function cic_admin_nav_tabs($active_tab = 'hero')
{
    $tabs = [
        'hero' => [
            'title' => __('Hero Section', 'cic-theme'),
            'url' => admin_url('admin.php?page=cic-landing-hero'),
            'icon' => 'dashicons-format-image',
        ],
        'news' => [
            'title' => __('News & Events', 'cic-theme'),
            'url' => admin_url('admin.php?page=cic-landing-news'),
            'icon' => 'dashicons-megaphone',
        ],
        'about-head' => [
            'title' => __('About & Head', 'cic-theme'),
            'url' => admin_url('admin.php?page=cic-landing-about-head'),
            'icon' => 'dashicons-id-alt',
        ],
        'dept' => [
            'title' => __('Explore Department', 'cic-theme'),
            'url' => admin_url('admin.php?page=cic-landing-dept'),
            'icon' => 'dashicons-grid-view',
        ],
        'academics' => [
            'title' => __('Academics & Resources', 'cic-theme'),
            'url' => admin_url('admin.php?page=cic-landing-academics'),
            'icon' => 'dashicons-welcome-learn-more',
        ],
        'social' => [
            'title' => 'Social Links',
            'url' => admin_url('admin.php?page=cic-social-links'),
            'icon' => 'dashicons-share',
        ],
        'gallery' => [
            'title' => __('Gallery', 'cic-theme'),
            'url' => admin_url('admin.php?page=cic-landing-gallery'),
            'icon' => 'dashicons-format-gallery',
        ],
    ]; ?>
    <div class="cic-admin-header-bar">
        <div class="cic-admin-brand">
            <span class="dashicons dashicons-welcome-widgets-menus"></span>
            <div>
                <h2><?php esc_html_e('Landing Page Settings', 'cic-theme'); ?></h2>
                <p class="cic-admin-tagline"><?php esc_html_e(
                    'Manage the content shown on the landing page.',
                    'cic-theme',
                ); ?></p>
            </div>
        </div>
        <nav class="cic-admin-tabs">
            <?php foreach ($tabs as $key => $tab): ?>
                <a href="<?php echo esc_url(
                    $tab['url'],
                ); ?>" class="cic-tab-link <?php echo $active_tab === $key ? 'active' : ''; ?>">
                    <span class="dashicons <?php echo esc_attr($tab['icon']); ?>"></span>
                    <?php echo esc_html($tab['title']); ?>
                </a>
            <?php endforeach; ?>
        </nav>
    </div>
    <?php
}
