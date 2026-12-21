<?php

/**
 * Enqueue WordPress media uploader on user profile pages
 * so the faculty photo upload button works.
 */
function cic_enqueue_media_on_profile($hook)
{
    if ($hook === 'user-edit.php' || $hook === 'profile.php') {
        wp_enqueue_media();
    }
}
add_action('admin_enqueue_scripts', 'cic_enqueue_media_on_profile');

/**
 * Restrict Media Library access so users only see their own uploads.
 * Administrators can see all media.
 */
function cic_restrict_media_library_to_user($query)
{
    if (!current_user_can('manage_options')) {
        $query['author'] = get_current_user_id();
    }
    return $query;
}
add_filter('ajax_query_attachments_args', 'cic_restrict_media_library_to_user');

function cic_restrict_media_list_view($wp_query)
{
    if (strpos($_SERVER['REQUEST_URI'], '/wp-admin/upload.php') !== false) {
        if (!current_user_can('manage_options')) {
            $wp_query->set('author', get_current_user_id());
        }
    }
}
add_filter('parse_query', 'cic_restrict_media_list_view');

/** Keep image metadata editing to the name and one shared description. */
add_filter(
    'attachment_fields_to_edit',
    function ($fields, $attachment) {
        if (wp_attachment_is_image($attachment)) {
            unset($fields['image_alt'], $fields['post_excerpt']);
            if (isset($fields['post_title'])) {
                $fields['post_title']['label'] = 'Name';
            }
        }
        return $fields;
    },
    10,
    2,
);

add_action('admin_head', function () {
    ?>
    <style>
        .attachment-details :is(.settings, .attachment-info):has([data-setting="alt"]) [data-setting="caption"],
        .attachment-details:has([data-setting="alt"]) > [data-setting="caption"],
        .attachment-details [data-setting="alt"],
        .wp_attachment_details .attachment-alt-text,
        .wp_attachment_details .attachment-alt-text-description,
        .wp_attachment_details:has(#attachment_alt) p:has(#attachment_caption) {
            display: none;
        }
    </style>
    <?php
});

function cic_photo_description($attachment)
{
    $attachment = get_post($attachment);
    if (!$attachment || !wp_attachment_is_image($attachment)) {
        return '';
    }
    return sanitize_text_field(wp_strip_all_tags(strip_shortcodes($attachment->post_content)));
}

add_filter(
    'wp_get_attachment_caption',
    function ($caption, $id) {
        return cic_photo_description($id) ?: $caption;
    },
    10,
    2,
);

add_action(
    'attachment_updated',
    function ($id, $attachment, $before) {
        if ($attachment->post_content === $before->post_content) {
            return;
        }
        $description = cic_photo_description($attachment);
        if ($description !== '') {
            update_post_meta($id, '_wp_attachment_image_alt', wp_slash($description));
        }
    },
    10,
    3,
);

add_filter(
    'wp_prepare_attachment_for_js',
    function ($response, $attachment) {
        $description = cic_photo_description($attachment);
        if ($description !== '') {
            $response['alt'] = $description;
            $response['caption'] = $description;
        }
        return $response;
    },
    10,
    2,
);

add_filter(
    'enter_title_here',
    function ($placeholder, $post) {
        return $post->post_type === 'attachment' && wp_attachment_is_image($post)
            ? 'Enter image name'
            : $placeholder;
    },
    10,
    2,
);

/** Use WebP delivery files for supported static photo formats. */
add_filter('image_editor_output_format', function ($formats, $file, $mime) {
    foreach (['image/jpeg', 'image/bmp', 'image/heic', 'image/heif'] as $type) {
        $formats[$type] = 'image/webp';
    }
    if ($mime === 'image/png' && cic_is_static_png($file)) {
        $formats['image/png'] = 'image/webp';
    }
    return $formats;
}, 10, 3);

/** Animated PNGs declare their animation before the first image-data chunk. */
function cic_is_static_png($file)
{
    $stream = $file && is_file($file) ? fopen($file, 'rb') : false;
    if (!$stream) {
        return false;
    }

    try {
        if (fread($stream, 8) !== "\x89PNG\r\n\x1a\n") {
            return false;
        }

        while (strlen($header = fread($stream, 8)) === 8) {
            $type = substr($header, 4);
            if ($type === 'IDAT') {
                return true;
            }
            if ($type === 'acTL' || $type === 'IEND') {
                return false;
            }
            $length = unpack('N', substr($header, 0, 4))[1];
            if (fseek($stream, $length + 4, SEEK_CUR) !== 0) {
                return false;
            }
        }

        return false;
    } finally {
        fclose($stream);
    }
}
