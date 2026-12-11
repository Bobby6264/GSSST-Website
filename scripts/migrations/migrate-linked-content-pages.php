<?php
/** Preserve existing announcement articles and lab overviews as editable WordPress Pages. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require '/var/www/html/wp-load.php';

global $wpdb;
$lock = 'cic-announcement-pages-' . md5($wpdb->posts);
if ((string) $wpdb->get_var($wpdb->prepare('SELECT GET_LOCK(%s, 0)', $lock)) !== '1') {
    exit(1);
}
$failed = 0;
try {
    foreach (
        get_posts([
            'post_type' => ['news', 'event', 'cic_lab'],
            'post_status' => 'publish',
            'numberposts' => -1,
        ])
        as $post
    ) {
        $is_lab = $post->post_type === 'cic_lab';
        $data = $is_lab ? (array) get_post_meta($post->ID, 'cic_directory_record', true) : [];
        $external = $is_lab
            ? $data['url'] ?? ''
            : get_post_meta($post->ID, '_cic_announcement_url', true);
        if (cic_link_record_url($external)) {
            continue;
        }
        $link_key = $is_lab ? '_cic_laboratory_page' : '_cic_announcement_page';
        $source_key = $is_lab ? '_cic_laboratory_source' : '_cic_announcement_source';
        $linked = (int) get_post_meta($post->ID, $link_key, true);
        if ($linked && get_post_type($linked) === 'page') {
            continue;
        }
        $pages = get_posts([
            'post_type' => 'page',
            'post_status' => ['publish', 'draft', 'private', 'trash'],
            'numberposts' => 1,
            'fields' => 'ids',
            'meta_key' => $source_key,
            'meta_value' => $post->ID,
        ]);
        $page =
            $pages[0] ??
            wp_insert_post(
                wp_slash([
                    'post_type' => 'page',
                    'post_status' => 'publish',
                    'post_title' => $post->post_title,
                    'post_name' =>
                        ($is_lab ? 'lab-overview-' : $post->post_type . '-article-') .
                        $post->post_name,
                    'post_content' => $post->post_content,
                    'post_excerpt' => $post->post_excerpt,
                    'post_author' => $post->post_author,
                    'post_date' => $post->post_date,
                    'post_date_gmt' => $post->post_date_gmt,
                    'post_password' => $post->post_password,
                    'comment_status' => 'closed',
                    'ping_status' => 'closed',
                    'meta_input' => $is_lab
                        ? [$source_key => $post->ID]
                        : [
                            $source_key => $post->ID,
                            '_cic_announcement_article_type' => $post->post_type,
                        ],
                ]),
                true,
            );
        if (!$page || is_wp_error($page)) {
            fwrite(STDERR, 'Could not migrate record ' . $post->ID . PHP_EOL);
            $failed++;
            continue;
        }
        $image = get_post_thumbnail_id($post);
        if (!$pages && $image) {
            set_post_thumbnail($page, $image);
        }
        update_post_meta($post->ID, $link_key, $page);
        echo 'Linked record ', $post->ID, ' to page ', $page, PHP_EOL;
    }
} finally {
    $wpdb->get_var($wpdb->prepare('SELECT RELEASE_LOCK(%s)', $lock));
}
exit($failed ? 1 : 0);
