<?php
/** Image framing belongs to the profile or record, so shared media remains intact. */
if (!defined('ABSPATH')) exit;

function cic_image_frame($input) {
    if (!is_array($input)) return array();
    $bounds = array('x' => array(0, 100), 'y' => array(0, 100), 'zoom' => array(100, 200));
    $frame = array();
    foreach ($bounds as $key => list($min, $max)) {
        $value = $input[$key] ?? null;
        if (!is_numeric($value)) return array();
        $frame[$key] = min($max, max($min, (int) $value));
    }
    return $frame;
}

function cic_image_frame_style($input) {
    $frame = cic_image_frame($input);
    if (!$frame) return '';
    $position = $frame['x'] . '% ' . $frame['y'] . '%';
    return 'object-fit:cover;object-position:' . $position . ';transform-origin:' . $position . ';scale:' . ($frame['zoom'] / 100) . ';';
}

function cic_image_frame_controls($name, $url, $frame, $context = 'portrait', $default_y = 0) {
    $frame = cic_image_frame($frame);
    $values = $frame ?: array('x' => 50, 'y' => $default_y, 'zoom' => 100);
    ?>
    <div class="cic-image-frame" data-image-frame data-frame-default-y="<?php echo esc_attr($default_y); ?>" data-frame-context="<?php echo esc_attr($context); ?>" <?php echo !$url ? 'hidden' : ''; ?>>
        <div class="cic-image-frame-preview">
            <img <?php if ($url) : ?>src="<?php echo esc_url($url); ?>"<?php endif; ?> alt="" style="<?php echo esc_attr(cic_image_frame_style($values)); ?>">
        </div>
        <div class="cic-image-frame-fields">
            <input type="hidden" name="<?php echo esc_attr($name); ?>[enabled]" data-frame-enabled value="<?php echo $frame ? '1' : '0'; ?>">
            <?php foreach (array('x' => 'Horizontal position', 'y' => 'Vertical position', 'zoom' => 'Zoom') as $key => $label) : ?>
                <label>
                    <?php echo esc_html($label); ?>
                    <input type="range" name="<?php echo esc_attr($name . '[' . $key . ']'); ?>" data-frame-value="<?php echo esc_attr($key); ?>" min="<?php echo $key === 'zoom' ? '100' : '0'; ?>" max="<?php echo $key === 'zoom' ? '200' : '100'; ?>" value="<?php echo esc_attr($values[$key]); ?>">
                </label>
            <?php endforeach; ?>
            <button type="button" class="button" data-frame-reset>Reset framing</button>
        </div>
    </div>
    <?php
}

function cic_submitted_image_frame($data) {
    return is_array($data) && ($data['enabled'] ?? '') === '1' ? cic_image_frame($data) : array();
}

function cic_person_photo_types() {
    return array('cic_student', 'cic_staff', 'cic_alumni');
}

add_action('admin_enqueue_scripts', function ($hook) {
    $screen = get_current_screen();
    $is_profile = in_array($hook, array('profile.php', 'user-edit.php'), true);
    $is_person = in_array($hook, array('post.php', 'post-new.php'), true) && $screen && in_array($screen->post_type, cic_person_photo_types(), true);
    if (!$is_profile && !$is_person) return;
    if ($is_person) wp_enqueue_media();
    $directory = get_template_directory();
    $url = get_template_directory_uri();
    wp_enqueue_style('cic-image-framing', $url . '/inc/admin/assets/image-framing.css', array(), filemtime($directory . '/inc/admin/assets/image-framing.css'));
    wp_enqueue_script('cic-image-framing', $url . '/inc/admin/assets/image-framing.js', array(), filemtime($directory . '/inc/admin/assets/image-framing.js'), true);
});

add_action('add_meta_boxes', function ($type) {
    if (!in_array($type, cic_person_photo_types(), true)) return;
    remove_meta_box('postimagediv', $type, 'side');
    add_meta_box('cic_person_photo', 'Profile photo', function ($post) {
        $id = get_post_thumbnail_id($post);
        $bound = (array) get_post_meta($post->ID, '_cic_person_photo_frame', true);
        wp_nonce_field('cic_person_photo_' . $post->ID, 'cic_person_photo_nonce');
        ?>
        <div data-person-photo-picker>
            <input type="hidden" name="cic_person_photo" data-person-photo-id value="<?php echo esc_attr($id ?: ''); ?>">
            <p><button type="button" class="button" data-person-photo-choose>Choose photo</button>
                <button type="button" class="button" data-person-photo-remove <?php echo !$id ? 'hidden' : ''; ?>>Remove photo</button></p>
            <?php cic_image_frame_controls('cic_person_photo_frame', wp_get_attachment_image_url($id, 'large'), (int) ($bound['image'] ?? 0) === (int) $id ? ($bound['frame'] ?? array()) : array(), $post->post_type === 'cic_student' ? 'square' : 'portrait', $post->post_type === 'cic_student' ? 50 : 0); ?>
        </div>
        <?php
    }, $type, 'side');
}, 20);

add_action('save_post', function ($id, $post) {
    $nonce = $_POST['cic_person_photo_nonce'] ?? '';
    if (!in_array($post->post_type, cic_person_photo_types(), true) || !current_user_can('edit_post', $id)
        || wp_is_post_revision($id) || (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
        || !is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'cic_person_photo_' . $id)
        || !is_string($_POST['cic_person_photo'] ?? null)) return;
    $image = absint($_POST['cic_person_photo']);
    $saved = (int) get_post_thumbnail_id($id);
    if (!$image) {
        delete_post_thumbnail($id);
        delete_post_meta($id, '_cic_person_photo_frame');
        return;
    }
    if (!wp_attachment_is_image($image) || ($image !== $saved && !current_user_can('edit_post', $image))) return;
    if ($image !== $saved && !set_post_thumbnail($id, $image)) return;
    $frame = cic_submitted_image_frame($_POST['cic_person_photo_frame'] ?? null);
    if ($frame) update_post_meta($id, '_cic_person_photo_frame', array('image' => $image, 'frame' => $frame));
    else delete_post_meta($id, '_cic_person_photo_frame');
}, 15, 2);

function cic_person_photo_frame($post_id, $photo_id) {
    $saved = (array) get_post_meta($post_id, '_cic_person_photo_frame', true);
    return (int) ($saved['image'] ?? 0) === (int) $photo_id ? ($saved['frame'] ?? array()) : array();
}
