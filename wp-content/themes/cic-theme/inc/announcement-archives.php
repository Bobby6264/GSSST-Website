<?php

function cic_announcement_archive_filters() {
    $filters = array();
    foreach (array('keyword', 'published_year', 'order_by_date') as $name) {
        $filters[$name] = isset($_GET[$name]) && is_string($_GET[$name])
            ? sanitize_text_field(wp_unslash($_GET[$name]))
            : '';
    }

    $filters['published_year'] = preg_match('/^[1-9][0-9]{3}$/', $filters['published_year'])
        ? $filters['published_year']
        : '';
    $filters['order_by_date'] = $filters['order_by_date'] === 'oldest' ? 'oldest' : 'newest';

    return $filters;
}

add_action('pre_get_posts', function ($query) {
    if (is_admin() || !$query->is_main_query() || !$query->is_post_type_archive(array('event', 'news'))) {
        return;
    }

    $filters = cic_announcement_archive_filters();
    $query->set('post_status', 'publish');
    $query->set('posts_per_page', 12);
    $query->set('s', $filters['keyword']);
    if ($filters['published_year'] !== '') {
        $query->set('date_query', array(array('year' => (int) $filters['published_year'])));
    }
    $order = $filters['order_by_date'] === 'oldest' ? 'ASC' : 'DESC';
    $query->set('orderby', array('date' => $order, 'ID' => $order));
});

add_action('wp_enqueue_scripts', function () {
    if (is_post_type_archive(array('event', 'news')) || is_singular(array('event', 'news'))) {
        $asset = '/assets/css/announcement-archive.css';
        wp_enqueue_style('cic-announcement-archive', get_template_directory_uri() . $asset, array('cic-main-style'), filemtime(get_template_directory() . $asset));
    }
    if (is_post_type_archive(array('event', 'news'))) {
        $asset = is_post_type_archive('event') ? '/assets/js/event-hero-wave.js' : '/assets/js/news-hero-signals.js';
        wp_enqueue_script('cic-announcement-hero', get_template_directory_uri() . $asset, array(), filemtime(get_template_directory() . $asset), true);
    }
});

function cic_announcement_editor_template() {
    return array(
        array('core/paragraph', array('placeholder' => __('Write the opening text here…', 'cic-theme'))),
        array('core/image', array('sizeSlug' => 'large')),
        array('core/paragraph', array('placeholder' => __('Write the text that follows the image…', 'cic-theme'))),
    );
}

function cic_announcement_summary($post, $fallback_words) {
    $excerpt = wp_strip_all_tags(get_the_excerpt($post));
    return has_excerpt($post) ? $excerpt : wp_trim_words($excerpt, $fallback_words);
}

function cic_announcement_needs_excerpt($status, $excerpt) {
    if (!in_array($status, array('publish', 'future'), true)) {
        return false;
    }

    $plain = html_entity_decode(wp_strip_all_tags((string) $excerpt), ENT_QUOTES, 'UTF-8');
    return !preg_match('/[^\s\p{Z}\p{Cf}]/u', $plain);
}

foreach (array('event', 'news') as $announcement_type) {
    add_filter("rest_pre_insert_{$announcement_type}", function ($prepared, $request) {
        if (is_wp_error($prepared)) {
            return $prepared;
        }

        $existing = $request['id'] ? get_post((int) $request['id']) : null;
        $status = $prepared->post_status ?? ($existing->post_status ?? 'draft');
        $excerpt = $prepared->post_excerpt ?? ($existing->post_excerpt ?? '');

        if (cic_announcement_needs_excerpt($status, $excerpt)) {
            return new WP_Error(
                'cic_announcement_excerpt_required',
                __('Add an excerpt in Post settings before publishing or scheduling this item.', 'cic-theme'),
                array('status' => 400)
            );
        }

        return $prepared;
    }, 10, 2);
}
unset($announcement_type);

// Protect publish and schedule operations that bypass the block editor.
add_filter('wp_insert_post_empty_content', function ($empty, $post) {
    if (!in_array($post['post_type'] ?? '', array('event', 'news'), true)) {
        return $empty;
    }

    return $empty || cic_announcement_needs_excerpt($post['post_status'] ?? '', wp_unslash($post['post_excerpt'] ?? ''));
}, 10, 2);

add_filter('enter_title_here', function ($placeholder, $post) {
    return in_array($post->post_type, array('event', 'news'), true)
        ? __('Add the article heading', 'cic-theme')
        : $placeholder;
}, 10, 2);
