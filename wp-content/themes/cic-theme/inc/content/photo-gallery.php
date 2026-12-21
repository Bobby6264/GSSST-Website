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
        $photo['cover_url'] =
            $photo['type'] === 'video' ? $photo['cover_url'] ?? '' : $photo['image_url'];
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
function cic_gallery_video_tile($photo)
{
    $cover = esc_url_raw($photo['cover_url'] ?? '', ['http', 'https']);
    $frame = cic_image_frame($photo['frame'] ?? []);
    $position = $frame ? $frame['x'] . '% ' . $frame['y'] . '%' : 'center';
    $zoom = $frame ? $frame['zoom'] / 100 : 1;
    ?>
    <span class="gallery-video-placeholder" aria-hidden="true">
        <?php if ($cover): ?>
            <span class="gallery-video-artwork" style="<?php echo esc_attr(
                'background-image:url(' .
                    wp_json_encode($cover, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) .
                    ');background-position:' . $position . ';transform-origin:' . $position .
                    ';scale:' . $zoom,
            ); ?>"></span>
        <?php endif; ?>
        <span class="gallery-video-indicator">
            <span class="gallery-video-play">▶</span>
            <span class="gallery-video-label"><?php esc_html_e('Video', 'cic-theme'); ?></span>
        </span>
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
