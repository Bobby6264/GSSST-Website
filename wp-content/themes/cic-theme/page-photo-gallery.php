<?php get_header(); $photos = cic_gallery_photos(); ?>
<main id="main-content" class="photo-gallery-page" aria-label="Photo Gallery">

    <div class="photo-gallery-grid">
    <?php foreach ($photos as $photo) : ?>
        <a class="gallery-photo" id="photo-<?php echo esc_attr($photo['key']); ?>" href="<?php echo esc_url($photo['image_url']); ?>" data-photo-key="<?php echo esc_attr($photo['key']); ?>">
            <img src="<?php echo esc_url($photo['image_url']); ?>" alt="<?php echo esc_attr(!empty($photo['alt']) ? $photo['alt'] : 'School gallery photo'); ?>" loading="lazy">
        </a>
    <?php endforeach; ?>
    </div>
    <?php if (!$photos) : ?><p class="gallery-empty">Photos will appear here when added to the school gallery.</p><?php endif; ?>
    <dialog class="gallery-viewer" aria-label="Photo viewer">
        <button class="gallery-close" type="button" aria-label="Close photo">×</button>
        <button class="gallery-prev" type="button" aria-label="Previous photo">‹</button>
        <figure><img class="gallery-full" alt=""><figcaption aria-live="polite"></figcaption></figure>
        <button class="gallery-next" type="button" aria-label="Next photo">›</button>
    </dialog>
</main>
<?php get_footer(); ?>
