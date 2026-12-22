<?php
/** Image framing belongs to the profile or record, so shared media remains intact. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_image_frame($input)
{
    if (!is_array($input)) {
        return [];
    }
    $bounds = ['x' => [0, 100], 'y' => [0, 100], 'zoom' => [100, 200]];
    $frame = [];
    foreach ($bounds as $key => [$min, $max]) {
        $value = $input[$key] ?? null;
        if (!is_numeric($value)) {
            return [];
        }
        $frame[$key] = min($max, max($min, (int) $value));
    }
    return $frame;
}

function cic_image_frame_style($input, $fit = 'cover')
{
    $frame = cic_image_frame($input);
    if (!$frame) {
        return '';
    }
    $position = $frame['x'] . '% ' . $frame['y'] . '%';
    return 'object-fit:' .
        ($fit === 'contain' ? 'contain' : 'cover') .
        ';object-position:' .
        $position .
        ';transform-origin:' .
        $position .
        ';scale:' .
        $frame['zoom'] / 100 .
        ';';
}

function cic_image_frame_controls($name, $url, $frame, $context = 'portrait', $default_y = 0)
{
    $frame = cic_image_frame($frame);
    $values = $frame ?: ['x' => 50, 'y' => $default_y, 'zoom' => 100];
    ?>
    <div class="cic-image-frame" data-image-frame data-frame-default-y="<?php echo esc_attr(
        $default_y,
    ); ?>" data-frame-context="<?php echo esc_attr($context); ?>" <?php echo !$url ? 'hidden' : ''; ?>>
        <div class="cic-image-frame-preview">
            <img <?php if ($url): ?>src="<?php echo esc_url(
    $url,
); ?>"<?php endif; ?> alt="" style="<?php echo esc_attr(cic_image_frame_style($values, $context === 'logo' ? 'contain' : 'cover')); ?>">
        </div>
        <div class="cic-image-frame-fields">
            <input type="hidden" name="<?php echo esc_attr(
                $name,
            ); ?>[enabled]" data-frame-enabled value="<?php echo $frame ? '1' : '0'; ?>">
            <?php foreach (
                ['x' => 'Horizontal position', 'y' => 'Vertical position', 'zoom' => 'Zoom']
                as $key => $label
            ): ?>
                <label>
                    <?php echo esc_html($label); ?>
                    <input type="range" name="<?php echo esc_attr(
                        $name . '[' . $key . ']',
                    ); ?>" data-frame-value="<?php echo esc_attr($key); ?>" min="<?php echo $key ===
'zoom'
    ? '100'
    : '0'; ?>" max="<?php echo $key === 'zoom' ? '200' : '100'; ?>" value="<?php echo esc_attr(
    $values[$key],
); ?>">
                </label>
            <?php endforeach; ?>
            <button type="button" class="button" data-frame-reset>Reset framing</button>
        </div>
    </div>
    <?php
}

function cic_submitted_image_frame($data)
{
    return is_array($data) && ($data['enabled'] ?? '') === '1' ? cic_image_frame($data) : [];
}

function cic_saved_or_submitted_image_frame($data)
{
    return is_array($data) && array_key_exists('enabled', $data)
        ? cic_submitted_image_frame($data)
        : cic_image_frame($data);
}

function cic_theme_photo_types()
{
    return array_merge(cic_person_photo_types(), [
        'cic_lab',
        'cic_project',
        'cic_publication',
        'page',
        'post',
    ]);
}

function cic_person_photo_types()
{
    return ['cic_student', 'cic_staff', 'cic_alumni'];
}

add_action('admin_enqueue_scripts', function ($hook) {
    $screen = get_current_screen();
    $is_profile = in_array($hook, ['profile.php', 'user-edit.php'], true);
    $is_record =
        in_array($hook, ['post.php', 'post-new.php'], true) &&
        $screen &&
        ($screen->post_type === 'cic_lab' ||
            (in_array($screen->post_type, cic_theme_photo_types(), true) &&
                post_type_supports($screen->post_type, 'thumbnail')));
    $is_editor =
        in_array($hook, ['post.php', 'post-new.php'], true) &&
        $screen &&
        post_type_supports($screen->post_type, 'editor');
    if (!$is_profile && !$is_record && !$is_editor && strpos($hook, 'cic-') === false) {
        return;
    }
    if ($is_record) {
        wp_enqueue_media();
    }
    $directory = get_template_directory();
    $url = get_template_directory_uri();
    wp_enqueue_style(
        'cic-image-framing',
        $url . '/assets/admin/media/image-framing.css',
        [],
        filemtime($directory . '/assets/admin/media/image-framing.css'),
    );
    wp_enqueue_script(
        'cic-image-framing',
        $url . '/assets/admin/media/image-framing.js',
        [],
        filemtime($directory . '/assets/admin/media/image-framing.js'),
        true,
    );
});

add_action(
    'add_meta_boxes',
    function ($type) {
        if (
            !in_array($type, cic_theme_photo_types(), true) ||
            !post_type_supports($type, 'thumbnail')
        ) {
            return;
        }
        remove_meta_box('postimagediv', $type, 'side');
        $is_portrait = in_array($type, cic_person_photo_types(), true);
        $label = $is_portrait
            ? 'Profile photo'
            : ($type === 'cic_lab'
                ? 'Lab image'
                : 'Featured image');
        add_meta_box(
            'cic_person_photo',
            $label,
            function ($post) use ($is_portrait) {
                $id = get_post_thumbnail_id($post);
                $context = !$is_portrait
                    ? 'landscape'
                    : ($post->post_type === 'cic_student'
                        ? 'square'
                        : 'portrait');
                $default_y = $context === 'portrait' ? 0 : 50;
                wp_nonce_field('cic_person_photo_' . $post->ID, 'cic_person_photo_nonce');
                ?>
        <div data-person-photo-picker>
            <input type="hidden" name="cic_person_photo" data-person-photo-id value="<?php echo esc_attr(
                $id ?: '',
            ); ?>">
            <p><button type="button" class="button" data-person-photo-choose><?php echo $is_portrait
                ? 'Choose photo'
                : 'Choose image'; ?></button>
                <button type="button" class="button" data-person-photo-remove <?php echo !$id
                    ? 'hidden'
                    : ''; ?>>Remove photo</button></p>
            <?php cic_image_frame_controls(
                'cic_person_photo_frame',
                wp_get_attachment_image_url($id, 'large'),
                cic_person_photo_frame($post->ID, $id),
                $context,
                $default_y,
            ); ?>
        </div>
        <?php
            },
            $type,
            'side',
        );
    },
    20,
);

function cic_submitted_post_image($id)
{
    $nonce = $_POST['cic_person_photo_nonce'] ?? '';
    if (
        !$id ||
        !current_user_can('edit_post', $id) ||
        wp_is_post_revision($id) ||
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) ||
        !is_string($nonce) ||
        !wp_verify_nonce(wp_unslash($nonce), 'cic_person_photo_' . $id) ||
        !is_string($_POST['cic_person_photo'] ?? null)
    ) {
        return null;
    }
    $image = absint($_POST['cic_person_photo']);
    if (
        $image &&
        (!wp_attachment_is_image($image) ||
            ($image !== (int) get_post_thumbnail_id($id) && !current_user_can('edit_post', $image)))
    ) {
        return null;
    }
    return $image;
}

add_action(
    'save_post',
    function ($id, $post) {
        if (
            !in_array($post->post_type, cic_theme_photo_types(), true) ||
            !post_type_supports($post->post_type, 'thumbnail')
        ) {
            return;
        }
        $image = cic_submitted_post_image($id);
        if ($image === null) {
            return;
        }
        $saved = (int) get_post_thumbnail_id($id);
        if (!$image) {
            delete_post_thumbnail($id);
            delete_post_meta($id, '_cic_person_photo_frame');
            return;
        }
        if ($image !== $saved && !set_post_thumbnail($id, $image)) {
            return;
        }
        $frame = cic_submitted_image_frame($_POST['cic_person_photo_frame'] ?? null);
        if ($frame) {
            update_post_meta($id, '_cic_person_photo_frame', [
                'image' => $image,
                'frame' => $frame,
            ]);
        } else {
            delete_post_meta($id, '_cic_person_photo_frame');
        }
    },
    15,
    2,
);

function cic_person_photo_frame($post_id, $photo_id)
{
    $saved = (array) get_post_meta($post_id, '_cic_person_photo_frame', true);
    return (int) ($saved['image'] ?? 0) === (int) $photo_id ? $saved['frame'] ?? [] : [];
}

add_filter(
    'post_thumbnail_html',
    function ($html, $post_id, $image_id) {
        if (
            is_admin() ||
            !$html ||
            in_array(get_post_type($post_id), cic_person_photo_types(), true)
        ) {
            return $html;
        }
        $frame = cic_image_frame_style(cic_person_photo_frame($post_id, $image_id));
        if (!$frame) {
            return $html;
        }
        $tags = new WP_HTML_Tag_Processor($html);
        if (!$tags->next_tag('IMG')) {
            return $html;
        }
        $tags->set_attribute('style', $tags->get_attribute('style') . ';' . $frame);
        return '<span class="cic-featured-frame">' . $tags->get_updated_html() . '</span>';
    },
    10,
    3,
);

function cic_framed_image_blocks()
{
    return ['core/image', 'core/cover', 'core/media-text'];
}

add_filter(
    'register_block_type_args',
    function ($args, $name) {
        if (in_array($name, cic_framed_image_blocks(), true)) {
            $args['attributes']['cicImageFrame'] = ['type' => 'object'];
        }
        return $args;
    },
    10,
    2,
);

add_action('enqueue_block_editor_assets', function () {
    $screen = get_current_screen();
    $has_custom_thumbnail =
        $screen &&
        in_array($screen->post_type, cic_theme_photo_types(), true) &&
        post_type_supports($screen->post_type, 'thumbnail');
    $asset = '/assets/admin/media/block-image-framing.js';
    cic_enqueue_script('cic-block-image-framing', $asset, [
        'wp-hooks',
        'wp-element',
        'wp-components',
        'wp-block-editor',
        'wp-data',
        'wp-dom-ready',
    ]);
    wp_add_inline_script(
        'cic-block-image-framing',
        'window.cicCustomThumbnail = ' . wp_json_encode($has_custom_thumbnail) . ';',
        'before',
    );
});

add_filter(
    'render_block',
    function ($html, $block) {
        $name = $block['blockName'] ?? '';
        $saved = $block['attrs']['cicImageFrame'] ?? null;
        $frame = cic_image_frame($saved);
        $url =
            $name === 'core/media-text'
                ? $block['attrs']['mediaUrl'] ?? ''
                : $block['attrs']['url'] ?? '';
        if ($url !== '' && !empty($saved['url']) && $saved['url'] !== $url) {
            return $html;
        }
        if (!$frame || !in_array($name, cic_framed_image_blocks(), true)) {
            return $html;
        }
        if (
            $name !== 'core/image' &&
            array_key_exists('backgroundType', $block['attrs']) &&
            $block['attrs']['backgroundType'] !== 'image'
        ) {
            return $html;
        }
        if ($name === 'core/media-text' && ($block['attrs']['mediaType'] ?? 'image') !== 'image') {
            return $html;
        }
        $tags = new WP_HTML_Tag_Processor($html);
        $query =
            $name === 'core/cover'
                ? ['tag_name' => 'IMG', 'class_name' => 'wp-block-cover__image-background']
                : 'IMG';
        if (!$tags->next_tag($query)) {
            return $html;
        }
        if ($url === '' && !empty($saved['url']) && $tags->get_attribute('src') !== $saved['url']) {
            return $html;
        }
        $tags->set_attribute(
            'style',
            $tags->get_attribute('style') . ';' . cic_inline_image_frame_style($frame),
        );
        return $tags->get_updated_html();
    },
    10,
    2,
);

function cic_inline_image_frame_style($frame)
{
    // Compensate for the zoom around the selected origin to keep the original image boundary.
    $fraction = 1 - 100 / $frame['zoom'];
    $edges = [$frame['y'], 100 - $frame['x'], 100 - $frame['y'], $frame['x']];
    $inset = implode(
        ' ',
        array_map(static function ($edge) use ($fraction) {
            return round($edge * $fraction, 4) . '%';
        }, $edges),
    );
    return cic_image_frame_style($frame) . 'clip-path:inset(' . $inset . ');';
}

add_filter('mce_external_plugins', function ($plugins) {
    $file = '/assets/admin/media/classic-image-framing.js';
    $plugins['cic_image_framing'] = add_query_arg(
        'ver',
        filemtime(get_template_directory() . $file),
        get_template_directory_uri() . $file,
    );
    return $plugins;
});

add_filter('mce_buttons', function ($buttons) {
    $buttons[] = 'cic_image_framing';
    return $buttons;
});

add_action('admin_footer', function () {
    if (!wp_script_is('cic-image-framing', 'enqueued')) {
        return;
    } ?>
    <dialog id="cic-inline-image-frame" aria-labelledby="cic-inline-image-frame-title">
        <h2 id="cic-inline-image-frame-title">Image framing</h2>
        <?php cic_image_frame_controls('cic_inline_frame_preview', '', [], 'landscape', 50); ?>
        <form method="dialog">
            <button class="button button-primary" value="apply">Apply framing</button>
            <button class="button" value="cancel">Cancel</button>
        </form>
    </dialog>
    <?php
});

function cic_render_classic_image_frames($html)
{
    if (strpos($html, 'cic-crop-') === false) {
        return $html;
    }
    $tags = new WP_HTML_Tag_Processor($html);
    while ($tags->next_tag('IMG')) {
        $classes = $tags->get_attribute('class');
        if (
            !is_string($classes) ||
            !preg_match(
                '/(?:^|\s)cic-crop-([0-9]{1,3})-([0-9]{1,3})-([0-9]{1,3})(?=\s|$)/',
                $classes,
                $parts,
            )
        ) {
            continue;
        }
        $frame = cic_image_frame(['x' => $parts[1], 'y' => $parts[2], 'zoom' => $parts[3]]);
        $tags->set_attribute(
            'style',
            $tags->get_attribute('style') . ';' . cic_inline_image_frame_style($frame),
        );
    }
    return $tags->get_updated_html();
}
add_filter('the_content', 'cic_render_classic_image_frames');
