<?php

function cic_register_cpts()
{
    $types = [
        'news' => ['News', 'News Item', 'dashicons-format-aside'],
        'event' => ['Events', 'Event', 'dashicons-calendar-alt'],
    ];
    foreach ($types as $slug => [$name, $singular, $icon]) {
        register_post_type($slug, [
            'labels' => [
                'name' => $name,
                'singular_name' => $singular,
                'add_new_item' => 'Add New ' . $singular,
                'edit_item' => 'Edit ' . $singular,
            ],
            'public' => true,
            'has_archive' => true,
            'show_in_rest' => true,
            'show_in_menu' => false,
            'supports' => ['title', 'excerpt'],
            'menu_icon' => $icon,
        ]);
    }
}
add_action('init', 'cic_register_cpts');

function cic_link_record_url($value)
{
    if (!is_string($value)) {
        return '';
    }
    $url = esc_url_raw(trim($value), ['http', 'https']);
    $parts = wp_parse_url($url);
    return !empty($parts['host']) &&
        in_array($parts['scheme'] ?? '', ['http', 'https'], true) &&
        !isset($parts['user']) &&
        !isset($parts['pass'])
        ? $url
        : '';
}

function cic_announcement_destination($post)
{
    $post = get_post($post);
    $url = cic_link_record_url(get_post_meta($post->ID, '_cic_announcement_url', true));
    $page = absint(get_post_meta($post->ID, '_cic_announcement_page', true));
    return $url ?:
        ($page && get_post_status($page) === 'publish'
            ? get_permalink($page)
            : get_permalink($post));
}

function cic_render_link_record_field($id, $name, $url, $required = true)
{
    ?>
    <p><label for="<?php echo esc_attr($id); ?>"><strong>Link to page</strong></label></p>
    <input type="url" class="widefat" id="<?php echo esc_attr(
        $id,
    ); ?>" name="<?php echo esc_attr($name); ?>"
        value="<?php echo esc_attr($url); ?>" placeholder="https://…" <?php if ($required) {
    echo 'required';
} ?>>
    <details>
        <summary class="button">Help with creating or choosing a link</summary>
        <ol>
            <li>To write an article for this website, open <a href="<?php echo esc_url(
                admin_url('post-new.php?post_type=page'),
            ); ?>" target="_blank" rel="noopener noreferrer">Pages → Add New Page</a> in a new tab.</li>
            <li>Give the page a title, add your text and images, then click Publish.</li>
            <li>Click View Page and copy the address from the browser.</li>
            <li>Return here, paste the address into Link to page, and publish or update this record.</li>
        </ol>
        <p>For a newspaper, Google Site, or other external page, copy its full public address and paste it here. Check that visitors can open it without signing in.</p>
    </details>
    <?php
}

add_action(
    'add_meta_boxes',
    function () {
        foreach (['news', 'event'] as $type) {
            remove_meta_box('postexcerpt', $type, 'normal');
            add_meta_box(
                'cic_announcement_details',
                'Announcement details',
                function ($post) {
                    wp_nonce_field('cic_announcement_details', 'cic_announcement_nonce'); ?>
            <p><label for="excerpt"><strong>Summary (excerpt)</strong></label></p>
            <textarea class="widefat" rows="4" id="excerpt" name="excerpt" required><?php echo esc_textarea(
                $post->post_excerpt,
            ); ?></textarea>
            <p class="description">Shown on the homepage and in the News or Events archive.</p>
            <?php
            $destination = cic_announcement_destination($post);
            cic_render_link_record_field(
                'cic_announcement_url',
                'cic_announcement_url',
                $destination === get_permalink($post) ? '' : $destination,
            );
                },
                $type,
                'normal',
                'high',
            );
        }
    },
    20,
);

function cic_announcement_form_submitted($id)
{
    return $id &&
        current_user_can('edit_post', $id) &&
        is_string($_POST['cic_announcement_nonce'] ?? null) &&
        wp_verify_nonce(wp_unslash($_POST['cic_announcement_nonce']), 'cic_announcement_details');
}

add_filter(
    'wp_insert_post_data',
    function ($data, $postarr) {
        if (
            !in_array($data['post_type'], ['event', 'news'], true) ||
            !cic_announcement_form_submitted(absint($postarr['ID'] ?? 0))
        ) {
            return $data;
        }
        $url = cic_link_record_url(wp_unslash($_POST['cic_announcement_url'] ?? ''));
        if (
            trim(wp_strip_all_tags(wp_unslash($data['post_title']))) === '' ||
            !$url ||
            cic_announcement_needs_excerpt('publish', wp_unslash($data['post_excerpt']))
        ) {
            wp_die(
                'Enter a heading, summary, and a valid HTTP or HTTPS page link.',
                'Announcement details required',
                ['response' => 422, 'back_link' => true],
            );
        }
        return $data;
    },
    10,
    2,
);

foreach (['news', 'event'] as $type) {
    add_action('save_post_' . $type, function ($id) {
        if (!cic_announcement_form_submitted($id)) {
            return;
        }
        $url = cic_link_record_url(wp_unslash($_POST['cic_announcement_url'] ?? ''));
        $page = absint(get_post_meta($id, '_cic_announcement_page', true));
        if ($page && $url === get_permalink($page)) {
            delete_post_meta($id, '_cic_announcement_url');
        } else {
            update_post_meta($id, '_cic_announcement_url', $url);
        }
    });
}

add_action('template_redirect', function () {
    if (!is_singular(['news', 'event']) || is_preview() || post_password_required()) {
        return;
    }
    $post = get_queried_object();
    $destination = cic_announcement_destination($post);
    if (
        $destination &&
        untrailingslashit($destination) !== untrailingslashit(get_permalink($post))
    ) {
        wp_redirect($destination, 302);
        exit();
    }
});

function cic_announcement_archive_filters()
{
    $filters = [];
    foreach (['keyword', 'published_year', 'order_by_date'] as $name) {
        $filters[$name] =
            isset($_GET[$name]) && is_string($_GET[$name])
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
    if (
        is_admin() ||
        !$query->is_main_query() ||
        !$query->is_post_type_archive(['event', 'news'])
    ) {
        return;
    }

    $filters = cic_announcement_archive_filters();
    $query->set('post_status', 'publish');
    $query->set('posts_per_page', 12);
    $query->set('s', $filters['keyword']);
    if ($filters['published_year'] !== '') {
        $query->set('date_query', [['year' => (int) $filters['published_year']]]);
    }
    $order = $filters['order_by_date'] === 'oldest' ? 'ASC' : 'DESC';
    $query->set('orderby', ['date' => $order, 'ID' => $order]);
});

add_action('wp_enqueue_scripts', function () {
    if (
        is_post_type_archive(['event', 'news']) ||
        is_singular(['event', 'news']) ||
        (is_page() &&
            get_post_meta(get_queried_object_id(), '_cic_announcement_article_type', true))
    ) {
        $asset = '/assets/announcements/announcement-archive.css';
        cic_enqueue_style('cic-announcement-archive', $asset, ['cic-main-style']);
    }
    if (is_post_type_archive(['event', 'news'])) {
        $asset = is_post_type_archive('event')
            ? '/assets/announcements/event-hero-wave.js'
            : '/assets/announcements/news-hero-signals.js';
        cic_enqueue_script('cic-announcement-hero', $asset);
    }
});

function cic_announcement_summary($post, $fallback_words)
{
    $excerpt = wp_strip_all_tags(get_the_excerpt($post));
    return has_excerpt($post) ? $excerpt : wp_trim_words($excerpt, $fallback_words);
}

function cic_announcement_needs_excerpt($status, $excerpt)
{
    if (!in_array($status, ['publish', 'future'], true)) {
        return false;
    }

    $plain = html_entity_decode(wp_strip_all_tags((string) $excerpt), ENT_QUOTES, 'UTF-8');
    return !preg_match('/[^\s\p{Z}\p{Cf}]/u', $plain);
}

foreach (['event', 'news'] as $announcement_type) {
    add_filter(
        "rest_pre_insert_{$announcement_type}",
        function ($prepared, $request) {
            if (is_wp_error($prepared)) {
                return $prepared;
            }

            $existing = $request['id'] ? get_post((int) $request['id']) : null;
            $status = $prepared->post_status ?? ($existing->post_status ?? 'draft');
            $excerpt = $prepared->post_excerpt ?? ($existing->post_excerpt ?? '');

            if (cic_announcement_needs_excerpt($status, $excerpt)) {
                return new WP_Error(
                    'cic_announcement_excerpt_required',
                    __('Add a summary before publishing or scheduling this item.', 'cic-theme'),
                    ['status' => 400],
                );
            }

            return $prepared;
        },
        10,
        2,
    );
}
unset($announcement_type);

// Protect publish and schedule operations that bypass the block editor.
add_filter(
    'wp_insert_post_empty_content',
    function ($empty, $post) {
        if (!in_array($post['post_type'] ?? '', ['event', 'news'], true)) {
            return $empty;
        }

        return $empty ||
            cic_announcement_needs_excerpt(
                $post['post_status'] ?? '',
                wp_unslash($post['post_excerpt'] ?? ''),
            );
    },
    10,
    2,
);

add_filter(
    'enter_title_here',
    function ($placeholder, $post) {
        return in_array($post->post_type, ['event', 'news'], true)
            ? __('Enter the heading', 'cic-theme')
            : $placeholder;
    },
    10,
    2,
);

add_filter('template_include', function ($template) {
    if (
        is_page() &&
        in_array(
            get_post_meta(get_queried_object_id(), '_cic_announcement_article_type', true),
            ['news', 'event'],
            true,
        )
    ) {
        return get_template_directory() . '/templates/announcements/article.php';
    }
    return $template;
});
