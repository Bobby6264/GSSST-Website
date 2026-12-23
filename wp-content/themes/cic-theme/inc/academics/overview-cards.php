<?php
/** Administrator-managed academic cards and optional Media Library PDFs. */
if (!defined('ABSPATH')) {
    exit();
}

add_action('init', function () {
    $caps = array_fill_keys(
        [
            'edit_post',
            'edit_posts',
            'edit_others_posts',
            'publish_posts',
            'read_private_posts',
            'delete_post',
            'delete_posts',
            'delete_private_posts',
            'delete_published_posts',
            'delete_others_posts',
            'edit_private_posts',
            'edit_published_posts',
            'create_posts',
        ],
        'manage_options',
    );
    $caps['read_post'] = 'manage_options';
    register_post_type('cic_academic_card', [
        'labels' => [
            'name' => 'Academic Cards',
            'singular_name' => 'Academic Card',
            'add_new_item' => 'Add academic card',
            'edit_item' => 'Edit academic card',
        ],
        'public' => false,
        'show_ui' => true,
        'show_in_rest' => false,
        'supports' => ['title', 'page-attributes'],
        'hierarchical' => false,
        'capabilities' => $caps,
        'map_meta_cap' => false,
        'menu_icon' => 'dashicons-welcome-learn-more',
    ]);
});
// A conventional editor keeps the short overview introduction easy to maintain.
add_filter(
    'use_block_editor_for_post',
    function ($use, $post) {
        return $post->post_type === 'page' && $post->post_name === 'academics' ? false : $use;
    },
    10,
    2,
);
function cic_academic_card_data($id)
{
    $stored = (array) get_post_meta($id, 'cic_academic_card', true);
    $data = array_merge(
        [
            'description' => '',
            'links' => [],
            'pdf_id' => 0,
            'pdf_label' => '',
            'external_url' => '',
            'external_label' => '',
        ],
        $stored,
    );
    if (!array_key_exists('external_label', $stored) && !$data['pdf_id'] && $data['external_url']) {
        $data['external_label'] = $data['pdf_label'];
        $data['pdf_label'] = '';
    }
    return $data;
}
function cic_academic_pdf($id)
{
    return $id &&
        get_post_type($id) === 'attachment' &&
        get_post_mime_type($id) === 'application/pdf'
        ? wp_get_attachment_url($id)
        : false;
}
function cic_academic_pdf_filename($id)
{
    $file = get_attached_file($id);
    if ($file) {
        return wp_basename($file);
    }
    $path = wp_parse_url(cic_academic_pdf($id) ?: '', PHP_URL_PATH);
    return $path ? rawurldecode(wp_basename($path)) : 'PDF document';
}

add_action('add_meta_boxes_cic_academic_card', function () {
    add_meta_box(
        'cic_academic_card_details',
        'Card content, links and PDF',
        'cic_academic_card_editor',
        'cic_academic_card',
        'normal',
        'high',
    );
});
function cic_academic_card_editor($post)
{
    $data = cic_academic_card_data($post->ID);
    wp_nonce_field('cic_save_academic_card', 'cic_academic_card_nonce');
    ?>
    <p>The title above is the public card heading. Publish to show this card on Academics, or save as draft to hide it. Use <strong>Order</strong> in Attributes to arrange cards (lower numbers appear first).</p>
    <p><label for="cic-card-description"><strong>Description</strong></label><br>
    <textarea id="cic-card-description" class="widefat" rows="5" name="cic_academic_card[description]"><?php echo esc_textarea(
        $data['description'],
    ); ?></textarea></p>
    <h3>Links</h3><p>Add as many links as needed. Each link has an editable button label and address.</p>
    <div id="cic-card-links">
    <?php foreach ($data['links'] as $index => $link) {
        cic_academic_card_link_row($index, $link);
    } ?>
    </div>
    <button type="button" class="button" id="cic-card-add-link">Add link</button>
    <template id="cic-card-link-template"><?php cic_academic_card_link_row('__INDEX__', [
        'label' => '',
        'url' => '',
    ]); ?></template>
    <h3>Optional PDF</h3>
    <input type="hidden" id="cic-card-pdf-id" name="cic_academic_card[pdf_id]" value="<?php echo absint(
        $data['pdf_id'],
    ); ?>">
    <p>Selected file: <span id="cic-card-pdf-name"><?php echo esc_html(
        cic_academic_pdf($data['pdf_id'])
            ? cic_academic_pdf_filename($data['pdf_id'])
            : 'No PDF selected',
    ); ?></span></p>
    <p><button type="button" class="button" id="cic-card-select-pdf">Choose or upload PDF</button> <button type="button" class="button" id="cic-card-remove-pdf">Remove PDF from card</button></p>
    <p><label for="cic-card-pdf-label"><strong>PDF display name</strong></label><br><input class="widefat" id="cic-card-pdf-label" name="cic_academic_card[pdf_label]" value="<?php echo esc_attr(
        $data['pdf_label'],
    ); ?>" placeholder="e.g. Programme handbook"><br><span class="description">Shown on the Academics card and in the PDF viewer. Leave blank to display the file name.</span></p>
    <p>Students can read the PDF in the page viewer, open it in a separate tab, or download a copy. Removing it here keeps the original file in the Media Library.</p>
    <h3>Optional document or link</h3>
    <p><label for="cic-card-external-url"><strong>External link address</strong></label><br><input class="widefat" type="url" id="cic-card-external-url" name="cic_academic_card[external_url]" value="<?php echo esc_attr(
        $data['external_url'],
    ); ?>" placeholder="https://…"></p>
    <p><label for="cic-card-external-label"><strong>External link display name</strong></label><br><input class="widefat" id="cic-card-external-label" name="cic_academic_card[external_label]" value="<?php echo esc_attr(
        $data['external_label'],
    ); ?>" placeholder="Open link"></p>
    <?php
}
function cic_academic_card_link_row($index, $link)
{
    $prefix = 'cic_academic_card[links][' . $index . ']';
    echo '<div class="cic-card-link-row" style="padding:12px;border:1px solid #c3c4c7;margin-bottom:12px">';
    echo '<p><label>Button label <input class="widefat" name="' .
        esc_attr($prefix . '[label]') .
        '" value="' .
        esc_attr($link['label']) .
        '"></label></p>';
    echo '<p><label>Link address <input class="widefat" type="url" placeholder="https://…" name="' .
        esc_attr($prefix . '[url]') .
        '" value="' .
        esc_attr($link['url']) .
        '"></label></p>';
    echo '<button type="button" class="button cic-card-remove-link">Remove link</button></div>';
}
function cic_sanitize_academic_card($input)
{
    $text = function ($key) use ($input) {
        return isset($input[$key]) && is_string($input[$key]) ? $input[$key] : '';
    };
    $clean = [
        'description' => sanitize_textarea_field($text('description')),
        'pdf_label' => sanitize_text_field($text('pdf_label')),
        'external_label' => sanitize_text_field($text('external_label')),
        'external_url' => esc_url_raw(trim($text('external_url')), ['https', 'http']),
        'links' => [],
    ];
    $pdf_id = isset($input['pdf_id']) && is_scalar($input['pdf_id']) ? absint($input['pdf_id']) : 0;
    $clean['pdf_id'] = cic_academic_pdf($pdf_id) ? $pdf_id : 0;
    foreach (isset($input['links']) && is_array($input['links']) ? $input['links'] : [] as $link) {
        if (
            !is_array($link) ||
            !is_string($link['label'] ?? null) ||
            !is_string($link['url'] ?? null)
        ) {
            continue;
        }
        $label = sanitize_text_field($link['label']);
        $url = esc_url_raw(trim($link['url']), ['https', 'http']);
        if ($label && $url) {
            $clean['links'][] = ['label' => $label, 'url' => $url];
        }
    }
    return $clean;
}
add_action('save_post_cic_academic_card', function ($id) {
    if (
        !current_user_can('manage_options') ||
        !current_user_can('edit_post', $id) ||
        wp_is_post_revision($id) ||
        (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE)
    ) {
        return;
    }
    if (
        !isset($_POST['cic_academic_card_nonce']) ||
        !is_string($_POST['cic_academic_card_nonce']) ||
        !wp_verify_nonce(
            sanitize_text_field(wp_unslash($_POST['cic_academic_card_nonce'])),
            'cic_save_academic_card',
        )
    ) {
        return;
    }
    $input =
        isset($_POST['cic_academic_card']) && is_array($_POST['cic_academic_card'])
            ? wp_unslash($_POST['cic_academic_card'])
            : [];
    update_post_meta($id, 'cic_academic_card', wp_slash(cic_sanitize_academic_card($input)));
});
add_action('admin_enqueue_scripts', function () {
    $screen = get_current_screen();
    if (!$screen || $screen->post_type !== 'cic_academic_card') {
        return;
    }
    wp_enqueue_media();
    cic_enqueue_script('cic-academic-card-editor', '/assets/admin/academics/academic-cards.js', [
        'jquery',
        'media-views',
    ]);
});
add_action('wp_enqueue_scripts', function () {
    if (is_page_template('page-statistics.php')) {
        cic_enqueue_script('cic-academics-hero', '/assets/academics/academics-hero.js');
        return;
    }
    if (!is_page('academics') && !is_page_template('page-academics.php')) {
        return;
    }
    cic_enqueue_script('cic-academics-hero', '/assets/academics/academics-hero.js');
    cic_enqueue_script('cic-academic-pdf', '/assets/academics/academic-pdf.js');
    wp_localize_script('cic-academic-pdf', 'cicAcademicPdf', [
        'library' => get_template_directory_uri() . '/assets/vendor/pdfjs/',
    ]);
});
