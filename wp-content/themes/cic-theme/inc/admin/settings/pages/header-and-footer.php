<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * 7. Header & Footer Settings Page (Common to all pages)
 */
function cic_render_header_page()
{
    cic_render_header_footer_page('header');
}

function cic_render_footer_page()
{
    cic_render_header_footer_page('footer');
}

function cic_render_header_footer_page($section = 'header')
{
    if (!current_user_can('manage_options')) {
        return;
    }
    $header = cic_get_header_settings();
    $footer = cic_get_footer_settings();
    ?>
    <div class="wrap cic-admin-wrap">
        <h1><?php echo esc_html(
            $section === 'header'
                ? __('Header Settings', 'cic-theme')
                : __('Footer Settings', 'cic-theme'),
        ); ?></h1>

        <?php cic_admin_settings_notifications(); ?>

        <?php if ($section === 'header'): ?>
            <?php require __DIR__ . '/header-form.php'; ?>

        <?php endif; ?>

        <?php if ($section === 'footer'): ?>
            <?php require __DIR__ . '/footer-form.php'; ?>
        <?php endif; ?>
    </div>
    <?php
}
