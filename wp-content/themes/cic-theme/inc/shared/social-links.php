<?php
/** Shared social link editor for department and faculty profiles. */
if (!defined('ABSPATH')) {
    exit();
}

/** Pick an icon from a fixed list; custom link labels use the link icon. */
function cic_faculty_social_icon($label)
{
    $name = strtolower(trim((string) $label));
    $icons = [
        'linkedin' => 'fab fa-linkedin-in',
        'youtube' => 'fab fa-youtube',
        'instagram' => 'fab fa-instagram',
        'facebook' => 'fab fa-facebook-f',
        'twitter' => 'fab fa-twitter',
        'x' => 'fab fa-twitter',
        'github' => 'fab fa-github',
        'google scholar' => 'fas fa-graduation-cap',
        'orcid' => 'fab fa-orcid',
        'website' => 'fas fa-globe',
    ];
    return isset($icons[$name]) ? $icons[$name] : 'fas fa-link';
}

function cic_social_platforms()
{
    return [
        'Instagram',
        'LinkedIn',
        'Twitter',
        'YouTube',
        'GitHub',
        'Google Scholar',
        'Facebook',
        'ORCID',
        'Website',
    ];
}

/** Only known platforms receive a brand class; custom symbols remain attachments. */
function cic_social_brand($label)
{
    $brand = sanitize_title((string) $label);
    $brands = [
        'instagram',
        'linkedin',
        'twitter',
        'youtube',
        'github',
        'google-scholar',
        'facebook',
        'orcid',
        'website',
    ];
    if ($brand === 'x') {
        return 'twitter';
    }
    return in_array($brand, $brands, true) ? $brand : 'custom';
}

function cic_enqueue_social_styles()
{
    wp_enqueue_style(
        'cic-social-icons',
        get_template_directory_uri() . '/assets/shared/social-links.css',
        [],
        filemtime(get_template_directory() . '/assets/shared/social-links.css'),
    );
}
add_action('wp_enqueue_scripts', 'cic_enqueue_social_styles');
function cic_clean_social_links($input)
{
    $links = [];
    foreach (is_array($input) ? $input : [] as $link) {
        if (!is_array($link)) {
            continue;
        }
        $label = sanitize_text_field(
            ($link['label'] ?? '') === 'Custom'
                ? $link['custom_label'] ?? ''
                : $link['label'] ?? '',
        );
        $url = esc_url_raw($link['url'] ?? '', ['https', 'http']);
        if (!$label || !$url || !wp_parse_url($url, PHP_URL_HOST)) {
            continue;
        }
        $image = absint($link['icon_image'] ?? 0);
        if ($image && !wp_attachment_is_image($image)) {
            $image = 0;
        }
        $links[] = [
            'label' => $label,
            'url' => $url,
            'icon_image' => $image,
            'icon_frame' => $image
                ? cic_saved_or_submitted_image_frame($link['icon_frame'] ?? null)
                : [],
        ];
    }
    return $links;
}
function cic_social_editor($name, $links)
{
    $links = is_array($links) ? array_filter($links, 'is_array') : []; ?>
    <div class="cic-social-editor" data-name="<?php echo esc_attr($name); ?>">
        <div class="cic-social-rows">
        <?php foreach ($links as $index => $link) {
            cic_social_editor_row($name, $index, $link);
        } ?>
        </div>
        <template><?php cic_social_editor_row($name, '__INDEX__', []); ?></template>
        <?php if ($name === 'cic_department_social_links'): ?>
            <div class="cic-social-empty" <?php if ($links) {
                echo 'hidden';
            } ?>>
                <span class="dashicons dashicons-share" aria-hidden="true"></span>
                <h4>No social links added yet</h4>
                <p>Add the school’s social profiles to display them on the homepage and in the footer.</p>
            </div>
        <?php endif; ?>
        <button type="button" class="button cic-social-add"><span class="dashicons dashicons-plus-alt2" aria-hidden="true"></span> Add link</button>
        <p class="description">Choose a platform for its colored default icon. For another website, select Custom and choose an image as its symbol.<?php if (
            $name === 'cic_department_social_links'
        ): ?> Department links also appear at the bottom left of About the School and in the footer.<?php endif; ?></p>
    </div>
    <?php
}
function cic_social_editor_row($name, $index, $link)
{
    $prefix = $name . '[' . $index . ']';
    $label = $link['label'] ?? 'LinkedIn';
    $custom = !in_array($label, cic_social_platforms(), true);
    ?>
    <div class="cic-social-editor-row">
        <span class="cic-social-preview"><?php echo cic_social_symbol(
            array_merge($link, ['label' => $label]),
        ); ?></span>
        <select name="<?php echo esc_attr($prefix); ?>[label]" aria-label="Platform">
            <?php foreach (array_merge(cic_social_platforms(), ['Custom']) as $platform): ?>
            <option data-icon="<?php echo esc_attr(
                cic_faculty_social_icon($platform),
            ); ?>" data-brand="<?php echo esc_attr(cic_social_brand($platform)); ?>" <?php selected(
    $custom ? 'Custom' : $label,
    $platform,
); ?>><?php echo esc_html($platform); ?></option>
            <?php endforeach; ?>
        </select>
        <input type="text" name="<?php echo esc_attr(
            $prefix,
        ); ?>[custom_label]" value="<?php echo esc_attr($custom ? $link['custom_label'] ?? $label : ''); ?>" placeholder="Custom name" aria-label="Custom link name">
        <input type="url" name="<?php echo esc_attr(
            $prefix,
        ); ?>[url]" value="<?php echo esc_attr($link['url'] ?? ''); ?>" placeholder="https://" aria-label="Link URL">
        <input type="hidden" class="cic-social-image" name="<?php echo esc_attr(
            $prefix,
        ); ?>[icon_image]" value="<?php echo absint($link['icon_image'] ?? 0); ?>">
        <button type="button" class="button cic-social-image-picker"><?php echo empty(
            $link['icon_image']
        )
            ? 'Choose symbol'
            : 'Change symbol'; ?></button>
        <button type="button" class="button cic-social-image-clear">Default icon</button>
        <button type="button" class="button cic-social-remove">Remove link</button>
        <?php cic_image_frame_controls(
            $prefix . '[icon_frame]',
            wp_get_attachment_image_url(absint($link['icon_image'] ?? 0), 'medium'),
            $link['icon_frame'] ?? [],
            'logo',
            50,
        ); ?>
    </div>
    <?php
}
function cic_social_symbol($link)
{
    $image = absint($link['icon_image'] ?? 0);
    if ($image) {
        $style = cic_image_frame_style($link['icon_frame'] ?? [], 'contain');
        $html = wp_get_attachment_image($image, 'thumbnail', false, [
            'class' => 'cic-social-symbol',
            'alt' => '',
            'style' => $style,
        ]);
        if ($html) {
            return $style ? '<span class="cic-social-symbol-frame">' . $html . '</span>' : $html;
        }
    }
    $label = $link['label'] ?? '';
    return '<span class="cic-social-icon cic-social-icon--' .
        esc_attr(cic_social_brand($label)) .
        '" aria-hidden="true"><i class="' .
        esc_attr(cic_faculty_social_icon($label)) .
        '"></i></span>';
}
function cic_render_department_social_page()
{
    if (!current_user_can('manage_options')) {
        return;
    }
    echo '<div class="wrap cic-admin-wrap cic-department-social-page">';
    cic_admin_nav_tabs('social');
    cic_admin_settings_notifications();
    echo '<form action="options.php" method="post" class="cic-admin-form">';
    settings_fields('cic_social_links');
    echo '<div class="cic-admin-card"><div class="cic-card-header">';
    echo '<h3><span class="dashicons dashicons-share" aria-hidden="true"></span> Department Social Links</h3>';
    echo '<p>Manage the school’s social profiles and website links shown on the homepage and in the footer.</p></div>';
    echo '<div class="cic-card-body">';
    cic_social_editor('cic_department_social_links', get_option('cic_department_social_links', []));
    echo '</div><div class="cic-card-footer">';
    submit_button(__('Save Social Links', 'cic-theme'), 'primary', 'submit', false);
    echo '</div></div></form></div>';
}

add_action('admin_menu', function () {
    add_submenu_page(
        'cic-landing-hero',
        'Social links',
        'Social Links',
        'manage_options',
        'cic-social-links',
        'cic_render_department_social_page',
    );
});
add_action('admin_init', function () {
    register_setting('cic_social_links', 'cic_department_social_links', [
        'sanitize_callback' => 'cic_clean_social_links',
        'default' => [],
    ]);
});
add_action('admin_enqueue_scripts', function ($hook) {
    if (
        !in_array($hook, ['profile.php', 'user-edit.php'], true) &&
        strpos($hook, 'cic-social-links') === false
    ) {
        return;
    }
    cic_enqueue_social_styles();
    wp_enqueue_media();
    wp_enqueue_style(
        'font-awesome',
        'https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css',
        [],
        '6.4.0',
    );
    wp_enqueue_script(
        'cic-social-editor',
        get_template_directory_uri() . '/assets/admin/people/social-editor.js',
        ['jquery'],
        filemtime(get_template_directory() . '/assets/admin/people/social-editor.js'),
        true,
    );
});
