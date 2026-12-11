<?php
/** Shared directory hero. Description is the existing, rendered WordPress content. */
if (!defined('ABSPATH')) {
    exit();
} ?>
<section class="faculty-directory-hero">
    <canvas class="faculty-network-canvas" aria-hidden="true"></canvas>
    <div class="container faculty-poster-container">
        <div class="faculty-poster-header-content">
            <h1 class="faculty-poster-title"><?php echo esc_html($args['title'] ?? ''); ?></h1>
            <div class="faculty-poster-subtitle"><?php echo $args['description_html'] ??
                ''; ?></div>
        </div>
    </div>
</section>
