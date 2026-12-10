<?php

if (!defined('ABSPATH')) {
    exit();
}

/**
 * Register Settings with WP Settings API & Sanitization Callbacks
 */
function cic_register_settings()
{
    // 1. Header Settings
    register_setting('cic_header_settings_group', 'cic_header_settings', [
        'sanitize_callback' => 'cic_sanitize_header_settings',
    ]);

    // 2. Footer Settings
    register_setting('cic_footer_settings_group', 'cic_footer_settings', [
        'sanitize_callback' => 'cic_sanitize_footer_settings',
    ]);

    // 3. Hero Settings
    register_setting('cic_hero_settings_group', 'cic_hero_settings', [
        'sanitize_callback' => 'cic_sanitize_hero_settings',
    ]);

    // 4. News Settings
    register_setting('cic_news_settings_group', 'cic_news_settings', [
        'sanitize_callback' => 'cic_sanitize_news_settings',
    ]);

    // 5. About & Head Settings
    register_setting('cic_about_head_settings_group', 'cic_about_head_settings', [
        'sanitize_callback' => 'cic_sanitize_about_head_settings',
    ]);

    // 6. Explore Department Settings
    register_setting('cic_dept_settings_group', 'cic_dept_settings', [
        'sanitize_callback' => 'cic_sanitize_dept_settings',
    ]);

    // 7. Academics Settings
    register_setting('cic_academics_settings_group', 'cic_academics_settings', [
        'sanitize_callback' => 'cic_sanitize_academics_settings',
    ]);

    // 8. Photo Gallery Settings
    register_setting('cic_gallery_settings_group', 'cic_gallery_settings', [
        'sanitize_callback' => 'cic_sanitize_gallery_settings',
    ]);
}
add_action('admin_init', 'cic_register_settings');
