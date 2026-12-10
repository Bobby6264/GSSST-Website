<?php
/** Public gallery reuses the administrator's landing gallery collection. */
function cic_gallery_photos()
{
    $photos = [];
    foreach (cic_get_gallery_settings()['images'] as $photo) {
        if (empty($photo['image_url'])) {
            continue;
        }
        $photo['type'] = isset($photo['type']) && $photo['type'] === 'video' ? 'video' : 'image';
        $photo['name'] = isset($photo['name']) ? $photo['name'] : $photo['alt'] ?? '';
        $photo['description'] = isset($photo['description'])
            ? $photo['description']
            : $photo['caption'] ?? '';
        // A video link has no reliable local thumbnail. Use the standard video
        // card treatment instead of showing unrelated school artwork.
        $photo['cover_url'] = $photo['type'] === 'video' ? '' : $photo['image_url'];
        $photo['key'] = substr(
            hash(
                'sha256',
                $photo['type'] === 'video' ? 'video|' . $photo['image_url'] : $photo['image_url'],
            ),
            0,
            16,
        );
        $photos[$photo['key']] = $photo;
    }
    return array_values($photos);
}
function cic_gallery_video_placeholder()
{
    ?>
    <span class="gallery-video-placeholder" aria-hidden="true">
        <span class="gallery-video-play">▶</span>
        <span class="gallery-video-label"><?php esc_html_e('Video', 'cic-theme'); ?></span>
    </span>
    <?php
}

function cic_gallery_page_setup()
{
    if (get_option('cic_photo_gallery_installed')) {
        return;
    }
    $page = get_page_by_path('photo-gallery');
    if (!$page) {
        $id = wp_insert_post(
            [
                'post_type' => 'page',
                'post_status' => 'publish',
                'post_title' => 'Photo Gallery',
                'post_name' => 'photo-gallery',
            ],
            true,
        );
        if (is_wp_error($id) || !$id) {
            return;
        }
    }
    update_option('cic_photo_gallery_installed', 1, false);
}
add_action('init', 'cic_gallery_page_setup');
function cic_gallery_url($photo = null)
{
    $page = get_page_by_path('photo-gallery');
    $url = $page ? get_permalink($page) : home_url('/photo-gallery/');
    if (!$photo) {
        return $url;
    }
    $key_source =
        !empty($photo['type']) && $photo['type'] === 'video'
            ? 'video|' . $photo['image_url']
            : $photo['image_url'];
    return $url . '#photo-' . substr(hash('sha256', $key_source), 0, 16);
}
add_action('wp_enqueue_scripts', function () {
    if (!is_page('photo-gallery')) {
        return;
    }
    cic_enqueue_style('cic-photo-gallery', '/assets/gallery/photo-gallery.css', ['cic-main-style']);
    cic_enqueue_script('cic-photo-gallery', '/assets/gallery/photo-gallery.js');
});
