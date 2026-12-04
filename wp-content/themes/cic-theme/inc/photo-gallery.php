<?php
/** Public gallery reuses the administrator's landing gallery collection. */
function cic_gallery_photos() {
    $photos = array();
    foreach (cic_get_gallery_settings()['images'] as $photo) {
        if (empty($photo['image_url'])) continue;
        $photo['key'] = substr(hash('sha256', $photo['image_url']), 0, 16);
        $photos[$photo['key']] = $photo;
    }
    return array_values($photos);
}
function cic_gallery_page_setup() {
    if (get_option('cic_photo_gallery_installed')) return;
    $page = get_page_by_path('photo-gallery');
    if (!$page) {
        $id = wp_insert_post(array('post_type'=>'page', 'post_status'=>'publish', 'post_title'=>'Photo Gallery', 'post_name'=>'photo-gallery'), true);
        if (is_wp_error($id) || !$id) return;
    }
    update_option('cic_photo_gallery_installed', 1, false);
}
add_action('init', 'cic_gallery_page_setup');
function cic_gallery_url($photo = null) {
    $page = get_page_by_path('photo-gallery');
    $url = $page ? get_permalink($page) : home_url('/photo-gallery/');
    return $photo ? $url . '#photo-' . substr(hash('sha256', $photo['image_url']), 0, 16) : $url;
}
add_action('wp_enqueue_scripts', function () {
    if (!is_page('photo-gallery')) return;
    wp_enqueue_style('cic-photo-gallery', get_template_directory_uri().'/assets/css/photo-gallery.css', array('cic-main-style'), filemtime(get_template_directory().'/assets/css/photo-gallery.css'));
    wp_enqueue_script('cic-photo-gallery', get_template_directory_uri().'/assets/js/photo-gallery.js', array(), filemtime(get_template_directory().'/assets/js/photo-gallery.js'), true);
});
