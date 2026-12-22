<?php

if (!defined('ABSPATH')) {
    exit();
}

function cic_faculty_profile_courses($rows)
{
    $courses = [];
    foreach ((array) $rows as $row) {
        if (!is_array($row)) {
            continue;
        }
        $name = is_string($row['name'] ?? null) ? sanitize_text_field($row['name']) : '';
        $url = is_string($row['url'] ?? null) ? trim($row['url']) : '';
        if ($name === '' && $url === '') {
            continue;
        }
        $courses[] = ['name' => $name, 'url' => $url];
    }
    return $courses;
}

/** Re-render submitted profile fields after WordPress rejects an update. */
function cic_faculty_profile_form_input($user_id)
{
    $nonce = $_POST['cic_faculty_nonce'] ?? '';
    if (
        !current_user_can('edit_user', $user_id) ||
        !is_string($nonce) ||
        !wp_verify_nonce(wp_unslash($nonce), 'cic_save_faculty_' . $user_id)
    ) {
        return [];
    }
    $fields = [
        'first_name',
        'cic_middle_name',
        'last_name',
        'display_name',
        'email',
        'description',
        'designation',
        'department',
        'phone',
        'office',
        'cic_research_area_ids',
        'education',
        'faculty_research_statement',
        'website_url',
        'iitkgp_profile_url',
        'cic_erp_edits',
        'cic_erp_revision',
        'cic_profile_courses_present',
        'cic_profile_courses',
        'faculty_photo',
        'faculty_cover_images',
        'faculty_photo_frame',
        'faculty_cover_frames',
        'cic_social_links_present',
        'cic_social_links',
    ];
    return wp_unslash(array_intersect_key($_POST, array_fill_keys($fields, true)));
}

function cic_faculty_allowed_cover_ids($submitted, $existing)
{
    $ids = array_values(array_unique(array_filter(array_map('absint', explode(',', $submitted)))));
    return array_values(
        array_filter($ids, static function ($id) use ($existing) {
            return wp_attachment_is_image($id) &&
                (in_array($id, $existing, true) || current_user_can('edit_post', $id));
        }),
    );
}

function cic_show_faculty_user_fields($user)
{
    if (
        !current_user_can('edit_user', $user->ID) ||
        !in_array('faculty', (array) $user->roles, true)
    ) {
        return;
    }
    $submitted = cic_faculty_profile_form_input($user->ID);
    $profile_courses = cic_faculty_profile_courses(
        ($submitted['cic_profile_courses_present'] ?? '') === '1'
            ? $submitted['cic_profile_courses'] ?? []
            : get_user_meta($user->ID, 'cic_profile_courses', true),
    );
    $value = static function ($field, $saved) use ($submitted) {
        return is_string($submitted[$field] ?? null) ? $submitted[$field] : $saved;
    };
    $designation = get_user_meta($user->ID, 'designation', true);
    $designation_is_read_only = cic_faculty_designation_is_read_only($designation);
    if (!$designation_is_read_only) {
        $designation = $value('designation', $designation);
    }
    $phone = $value('phone', get_user_meta($user->ID, 'phone', true));
    $office = $value('office', get_user_meta($user->ID, 'office', true));
    $department = $value(
        'department',
        get_user_meta($user->ID, 'department', true) ?: 'G.S. Sanyal School of Telecommunication',
    );
    $area_choices = cic_faculty_research_area_choices();
    $selected_areas = get_user_meta($user->ID, 'cic_research_area_ids', true);
    if ($submitted) {
        $selected_areas = cic_faculty_validate_research_area_ids(
            $submitted['cic_research_area_ids'] ?? null,
            $area_choices,
        );
    } elseif (!is_array($selected_areas)) {
        $normalize = static function ($name) {
            return strtolower(trim(preg_replace('/\s+/', ' ', $name)));
        };
        $legacy_areas = array_map($normalize, cic_faculty_legacy_research_areas($user->ID));
        $selected_areas = [];
        foreach ($area_choices as $area_id => $title) {
            $record = (array) get_post_meta($area_id, 'cic_directory_record', true);
            $assigned = array_map('intval', (array) ($record['faculty_ids'] ?? []));
            if (
                in_array($user->ID, $assigned, true) ||
                in_array($normalize($title), $legacy_areas, true)
            ) {
                $selected_areas[] = $area_id;
            }
        }
    }
    $selected_area_choices = array_intersect_key($area_choices, array_flip($selected_areas));
    $education = $value('education', get_user_meta($user->ID, 'education', true));
    $photo_id = get_user_meta($user->ID, 'faculty_photo', true);
    $posted_photo = $value('faculty_photo', $photo_id);
    if (
        $posted_photo === '' ||
        $posted_photo === $photo_id ||
        (ctype_digit($posted_photo) &&
            wp_attachment_is_image((int) $posted_photo) &&
            current_user_can('edit_post', (int) $posted_photo))
    ) {
        $photo_id = $posted_photo;
    }
    $cover_ids = cic_faculty_cover_ids($user->ID);
    if (is_string($submitted['faculty_cover_images'] ?? null)) {
        $cover_ids = cic_faculty_allowed_cover_ids($submitted['faculty_cover_images'], $cover_ids);
    }
    $social_links = get_user_meta($user->ID, 'faculty_social_links', true);
    if (!is_array($social_links)) {
        $social_links = [];
    }
    if (($submitted['cic_social_links_present'] ?? '') === '1') {
        $social_links = [];
        foreach ((array) ($submitted['cic_social_links'] ?? []) as $row) {
            if (!is_array($row)) {
                continue;
            }
            $link = [];
            foreach (['label', 'custom_label', 'url'] as $field) {
                $link[$field] = is_string($row[$field] ?? null) ? $row[$field] : '';
            }
            $link['icon_image'] = is_scalar($row['icon_image'] ?? null)
                ? absint($row['icon_image'])
                : 0;
            $social_links[] = $link;
        }
    }
    $account_fields = [];
    foreach (
        ['first_name', 'last_name', 'display_name', 'email', 'description']
        as $field
    ) {
        if (is_string($submitted[$field] ?? null)) {
            $account_fields[$field] = $submitted[$field];
        }
    }
    $saved_portrait = (array) get_user_meta($user->ID, 'faculty_photo_frame', true);
    $portrait_frame =
        ($saved_portrait['image'] ?? null) === (string) $photo_id
            ? $saved_portrait['frame'] ?? []
            : [];
    if (isset($submitted['faculty_photo_frame'])) {
        $portrait_frame = cic_submitted_image_frame($submitted['faculty_photo_frame']);
    }
    $cover_frames = (array) get_user_meta($user->ID, 'faculty_cover_frames', true);
    if (is_array($submitted['faculty_cover_frames'] ?? null)) {
        foreach ($cover_ids as $id) {
            if (isset($submitted['faculty_cover_frames'][$id])) {
                $cover_frames[$id] = cic_submitted_image_frame(
                    $submitted['faculty_cover_frames'][$id],
                );
            }
        }
    }
    $photo_preview = '';
    if (is_numeric($photo_id)) {
        $photo_preview = wp_get_attachment_image_url((int) $photo_id, 'large');
    } elseif ($photo_id === 'head.jpg') {
        $photo_preview = get_template_directory_uri() . '/assets/images/head.jpg';
    }
    ?>
    <?php wp_nonce_field('cic_save_faculty_' . $user->ID, 'cic_faculty_nonce', false); ?>
    <h2>Faculty Details</h2>
    <table class="form-table">
        <tr id="cic-faculty-middle-name-row">
            <th><label for="cic_middle_name">Middle Name <span class="description">(optional)</span></label></th>
            <td>
                <input type="text" name="cic_middle_name" id="cic_middle_name" class="regular-text"
                    autocomplete="additional-name" value="<?php echo esc_attr(
                        $value('cic_middle_name', get_user_meta($user->ID, 'cic_middle_name', true)),
                    ); ?>">
            </td>
        </tr>
        <tr>
            <th><label for="designation">Academic Designation</label></th>
            <td>
                <?php if (!$designation_is_read_only): ?>
                    <select name="designation" id="designation">
                        <option value="">Select designation</option>
                        <?php foreach (cic_editable_faculty_designations() as $key => $label): ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected(
    cic_faculty_designation_key($designation),
    $key,
); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description">This designation appears on the faculty directory and public profile.
                        <?php if (
                            cic_current_user_is_school_admin()
                        ): ?>Choosing Head of School replaces the current head.<?php endif; ?>
                    </p>
                <?php else: ?>
                    <strong id="designation"><?php echo esc_html(
                        $designation ?: 'Not assigned',
                    ); ?></strong>
                    <p class="description">The school administrator manages the Head of School appointment.</p>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th><label for="department">Department</label></th>
            <td>
                <input type="text" name="department" id="department" value="<?php echo esc_attr(
                    $department,
                ); ?>" class="regular-text">
            </td>
        </tr>
        <tr>
            <th><label for="phone">Phone Number</label></th>
            <td>
                <input type="text" name="phone" id="phone" value="<?php echo esc_attr(
                    $phone,
                ); ?>" class="regular-text" placeholder="+91-3222-281001">
            </td>
        </tr>
        <tr>
            <th><label for="office">Office / Cabin Location</label></th>
            <td>
                <input type="text" name="office" id="office" value="<?php echo esc_attr(
                    $office,
                ); ?>" class="regular-text" placeholder="Takshashila Building, Room 204">
            </td>
        </tr>
        <tr>
            <th id="research_areas_label">Research Areas</th>
            <td>
                <fieldset id="research_areas" aria-labelledby="research_areas_label">
                    <?php if ($area_choices): ?>
                        <p class="description" id="cic-research-area-help">Select at least one published research area.</p>
                        <details class="cic-research-picker">
                            <summary aria-describedby="cic-research-area-help">
                                <span class="cic-research-selection">
                                    <?php foreach ($selected_area_choices as $title): ?>
                                        <span class="cic-research-chip"><?php echo esc_html(
                                            $title,
                                        ); ?></span>
                                    <?php endforeach; ?>
                                    <?php if (!$selected_area_choices): ?>
                                        <span>Choose research areas</span>
                                    <?php endif; ?>
                                </span>
                            </summary>
                            <div class="cic-research-picker-panel">
                                <input class="cic-research-search" type="search" aria-label="Search research areas" placeholder="Search research areas" hidden>
                                <div class="cic-research-options">
                                    <?php foreach ($area_choices as $area_id => $title): ?>
                                        <label>
                                            <input type="checkbox" name="cic_research_area_ids[]" value="<?php echo esc_attr(
                                                $area_id,
                                            ); ?>" <?php checked(
    in_array($area_id, $selected_areas, true),
); ?>>
                                            <span class="cic-research-chip"><?php echo esc_html(
                                                $title,
                                            ); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <p class="cic-research-empty" role="status" hidden>No matching research areas.</p>
                                <div class="cic-research-picker-footer" hidden>
                                    <button type="button" class="cic-research-reset">Reset</button>
                                </div>
                            </div>
                        </details>
                    <?php else: ?>
                        <p class="description">No research areas have been published yet.</p>
                    <?php endif; ?>
                </fieldset>
            </td>
        </tr>
        <tr>
            <th><label for="education">Education & Degrees</label></th>
            <td>
                <input type="text" name="education" id="education" value="<?php echo esc_attr(
                    $education,
                ); ?>" class="large-text" placeholder="e.g. Ph.D., IIT Kharagpur; M.Tech., IIT Bombay">
            </td>
        </tr>
        <tr>
            <th><label for="website_url">Personal Website URL</label></th>
            <td>
                <input type="url" name="website_url" id="website_url" value="<?php echo esc_attr(
                    $value('website_url', get_user_meta($user->ID, 'website_url', true)),
                ); ?>" class="regular-text" placeholder="https://example.com">
                <p class="description">Link to your personal homepage or Google Scholar profile.</p>
            </td>
        </tr>
        <tr id="cic-profile-courses">
            <th scope="row">Courses Taught</th>
            <td>
                <input type="hidden" name="cic_profile_courses_present" value="1">
                <p class="description">These courses appear on the public Teaching tab. A course link is optional.</p>
                <?php $render_course_row = static function ($index, $course) {
                    ?>
                    <div class="cic-profile-course-row">
                        <label>Course name<input type="text" name="cic_profile_courses[<?php echo esc_attr(
                            $index,
                        ); ?>][name]" value="<?php echo esc_attr($course['name']); ?>"></label>
                        <label>Course page URL (optional)<input type="url" name="cic_profile_courses[<?php echo esc_attr(
                            $index,
                        ); ?>][url]" value="<?php echo esc_attr(
    $course['url'],
); ?>" placeholder="https://"></label>
                        <button type="button" class="button cic-remove-profile-course" aria-label="Remove course">Remove</button>
                    </div>
                    <?php
                }; ?>
                <div class="cic-profile-course-rows">
                    <?php foreach ($profile_courses as $index => $course) {
                        $render_course_row($index, $course);
                    } ?>
                </div>
                <template><?php $render_course_row('__INDEX__', [
                    'name' => '',
                    'url' => '',
                ]); ?></template>
                <button type="button" class="button cic-add-profile-course">Add course</button>
            </td>
        </tr>
        <tr>
            <th><label for="faculty_photo">Profile Photo</label></th>
            <td>
                <input type="hidden" name="faculty_photo" id="faculty_photo" value="<?php echo esc_attr(
                    $photo_id,
                ); ?>">
                <div id="faculty-photo-framing"><?php cic_image_frame_controls(
                    'faculty_photo_frame',
                    $photo_preview,
                    $portrait_frame,
                ); ?></div>
                <button type="button" class="button" id="cic-upload-photo-btn">Choose Photo from Media Library</button>
                <button type="button" class="button" id="cic-remove-photo-btn" <?php echo empty(
                    $photo_preview
                )
                    ? 'style="display:none;"'
                    : ''; ?>>Remove Photo</button>
                <p class="description">Select or upload a photo directly to the WordPress database/media library.</p>
            </td>
        </tr>
        <tr>
            <th><label for="cic-upload-cover-btn">Profile Background Images</label></th>
            <td>
                <input type="hidden" name="faculty_cover_images" id="faculty_cover_image" value="<?php echo esc_attr(
                    implode(',', $cover_ids),
                ); ?>">
                <ul id="faculty-cover-preview">
                    <?php foreach ($cover_ids as $id): ?>
                    <li data-cover-id="<?php echo esc_attr($id); ?>">
                        <?php cic_image_frame_controls(
                            'faculty_cover_frames[' . $id . ']',
                            wp_get_attachment_image_url($id, 'large'),
                            $cover_frames[$id] ?? [],
                            'cover',
                            50,
                        ); ?>
                        <button type="button" class="button cic-remove-cover">Remove image</button>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <template id="cic-cover-framing-template">
                    <?php cic_image_frame_controls(
                        'faculty_cover_frames[IMAGE_ID]',
                        '',
                        [],
                        'cover',
                        50,
                    ); ?>
                </template>
                <button type="button" class="button" id="cic-upload-cover-btn">Add Background Images</button>
                <p class="description">Choose one or more landscape images, then save the profile. Images play in the order shown, every three seconds. Remove all images to restore the default background.</p>
            </td>
        </tr>
        <tr>
            <th>Social &amp; Web Links</th>
            <td>
                <input type="hidden" name="cic_social_links_present" value="1">
                <div id="cic_social_links"><?php cic_social_editor(
                    'cic_social_links',
                    $social_links,
                ); ?></div>
            </td>
        </tr>
    </table>
    <?php
    if (!cic_is_faculty_manager(wp_get_current_user())) {
        cic_render_faculty_import_fields($user, $submitted);
    }
    ?>
    <script>
    jQuery(document).ready(function($){
        const accountFields = <?php echo wp_json_encode(
            $account_fields,
            JSON_HEX_TAG |
                JSON_HEX_AMP |
                JSON_HEX_APOS |
                JSON_HEX_QUOT |
                JSON_INVALID_UTF8_SUBSTITUTE,
        ); ?>;
        Object.entries(accountFields).forEach(([name, value]) => {
            const input = document.getElementById('your-profile')?.elements.namedItem(name);
            if (!input) return;
            if (input instanceof HTMLSelectElement && !Array.from(input.options).some(option => option.value === value)) {
                input.add(new Option(value, value));
            }
            input.value = value;
        });
        var frame;
        $('#cic-upload-photo-btn').on('click', function(e){
            e.preventDefault();
            if (frame) { frame.open(); return; }
            frame = wp.media({
                title: 'Select Faculty Profile Photo',
                button: { text: 'Use this photo' },
                multiple: false
            });
            frame.on('select', function(){
                var attachment = frame.state().get('selection').first().toJSON();
                $('#faculty_photo').val(attachment.id);
                document.querySelector('#faculty-photo-framing [data-image-frame]').dispatchEvent(new CustomEvent('cic:frame-image', {
                    bubbles: true, detail: attachment.sizes?.large?.url || attachment.url
                }));
                $('#cic-remove-photo-btn').show();
            });
            frame.open();
        });
        $('#cic-remove-photo-btn').on('click', function(e){
            e.preventDefault();
            $('#faculty_photo').val('');
            document.querySelector('#faculty-photo-framing [data-image-frame]').dispatchEvent(new CustomEvent('cic:frame-image', { bubbles: true, detail: '' }));
            $(this).hide();
        });

        var coverFrame;
        var $covers = $('#faculty-cover-preview');
        function saveCoverSelection() {
            $('#faculty_cover_image').val($covers.children().map(function(){
                return this.dataset.coverId;
            }).get().join(','));
        }
        $('#cic-upload-cover-btn').on('click', function(){
            if (!coverFrame) {
                coverFrame = wp.media({
                    title: 'Choose Profile Background Images',
                    button: {text: 'Add images'},
                    library: {type: 'image'},
                    multiple: true
                });
                coverFrame.on('open', function(){
                    coverFrame.state().get('selection').reset();
                });
                coverFrame.on('select', function(){
                    coverFrame.state().get('selection').forEach(function(item){
                        var image = item.toJSON();
                        if ($covers.children().get().some(function(row){ return Number(row.dataset.coverId) === image.id; })) return;
                        var $row = $('<li>').attr('data-cover-id', image.id);
                        const template = document.getElementById('cic-cover-framing-template');
                        const control = template.content.firstElementChild.cloneNode(true);
                        control.querySelectorAll('[name]').forEach(input => { input.name = input.name.replace('IMAGE_ID', image.id); });
                        $row.append(control);
                        $('<button type="button" class="button cic-remove-cover">Remove image</button>').appendTo($row);
                        $covers.append($row);
                        control.dispatchEvent(new CustomEvent('cic:frame-image', { bubbles: true, detail: image.sizes?.large?.url || image.url }));
                    });
                    saveCoverSelection();
                });
            }
            coverFrame.open();
        });
        $covers.on('click', '.cic-remove-cover', function(){
            $(this).closest('li').remove();
            saveCoverSelection();
        });

    });
    </script>
    <?php
}
add_action('show_user_profile', 'cic_show_faculty_user_fields');
add_action('edit_user_profile', 'cic_show_faculty_user_fields');
