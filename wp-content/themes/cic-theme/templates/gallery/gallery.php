<?php get_header();
$photos = cic_gallery_photos();
?>
<main id="main-content" class="photo-gallery-page" aria-label="Photo Gallery">

    <div class="photo-gallery-grid">
    <?php foreach ($photos as $photo): ?>
        <a class="gallery-photo" id="photo-<?php echo esc_attr(
            $photo['key'],
        ); ?>" href="<?php echo esc_url(
    $photo['image_url'],
); ?>" data-photo-key="<?php echo esc_attr($photo['key']); ?>" data-type="<?php echo esc_attr(
    $photo['type'],
); ?>" data-name="<?php echo esc_attr($photo['name']); ?>" data-description="<?php echo esc_attr(
    $photo['description'],
); ?>" <?php if ($photo['type'] === 'video'): ?>target="_blank" rel="noopener noreferrer" aria-label="<?php echo esc_attr(
    sprintf(__('Watch video: %s', 'cic-theme'), $photo['name'] ?: ($photo['description'] ?: __('Gallery video', 'cic-theme'))),
); ?>"<?php endif; ?>>
            <?php if ($photo['type'] === 'video'): ?>
                <?php cic_gallery_video_tile($photo); ?>
            <?php else: ?>
                <img src="<?php echo esc_url($photo['cover_url']); ?>" alt="<?php echo esc_attr(
    !empty($photo['name']) ? $photo['name'] : 'School gallery photo',
); ?>" loading="lazy" style="<?php echo esc_attr(cic_image_frame_style($photo['frame'] ?? [])); ?>">
            <?php endif; ?>
            <span class="gallery-description"><?php echo esc_html($photo['description']); ?></span>
        </a>
    <?php endforeach; ?>
    </div>
    <?php if (
        !$photos
    ): ?><p class="gallery-empty">Photos will appear here when added to the school gallery.</p><?php endif; ?>
    <dialog class="gallery-viewer" aria-label="Photo viewer">
        <button class="gallery-close" type="button" aria-label="Close photo">×</button>
        <button class="gallery-prev" type="button" aria-label="Previous photo">‹</button>
        <figure><img class="gallery-full" alt=""><div class="gallery-video-view" hidden><img class="gallery-video-cover" alt=""><a class="gallery-video-link" target="_blank" rel="noopener noreferrer">Open video</a></div><figcaption aria-live="polite"></figcaption></figure>
        <button class="gallery-next" type="button" aria-label="Next photo">›</button>
    </dialog>
</main>
<?php get_footer(); ?>
