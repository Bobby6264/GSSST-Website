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
        'last_name',
        'nickname',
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
        ['first_name', 'last_name', 'nickname', 'display_name', 'email', 'description']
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
    $saved_import = cic_faculty_erp_editor_data($user->ID);
    $revision = cic_faculty_erp_revision($user->ID, $saved_import);
    $submitted_import = cic_faculty_erp_editor_input($submitted['cic_erp_edits'] ?? null, true);
    $editor = $submitted_import ?? $saved_import;
    $editor_revision =
        $submitted_import && is_string($submitted['cic_erp_revision'] ?? null)
            ? $submitted['cic_erp_revision']
            : $revision;
    ?>
    <table class="form-table">
        <tr data-cic-imported-research>
            <th><label for="iitkgp_profile_url">IIT Kharagpur Profile URL</label></th>
            <td>
                <div class="cic-research-source">
                    <input type="url" name="iitkgp_profile_url" id="iitkgp_profile_url" value="<?php echo esc_attr(
                        $value(
                            'iitkgp_profile_url',
                            get_user_meta($user->ID, 'iitkgp_profile_url', true),
                        ),
                    ); ?>" placeholder="https://www.iitkgp.ac.in/…">
                    <input type="hidden" id="cic-erp-user-id" value="<?php echo esc_attr(
                        $user->ID,
                    ); ?>">
                    <button type="button" class="button" data-cic-erp-fetch="profile">Fetch Profile Details</button>
                    <button type="button" class="button" data-cic-erp-fetch="research">Fetch Research &amp; Publications</button>
                    <button type="button" class="button" data-cic-erp-fetch="current_students">Fetch Current Students</button>
                    <button type="button" class="button" data-cic-erp-fetch="alumni_students">Fetch Alumni Students</button>
                </div>
                <p class="description">Profile details can be reviewed before saving. Research and student fetches refresh their imported lists from the official profile.</p>
                <span id="cic-erp-preview-status" class="description" aria-live="polite"><?php if (
                    isset($_GET['cic_erp_fetched'])
                ) {
                    echo 'Imported research refreshed.';
                } ?></span>
            </td>
        </tr>
        <tr data-cic-imported-research>
            <th><label for="faculty_research_statement">Research Statement</label></th>
            <td><textarea name="faculty_research_statement" id="faculty_research_statement" class="large-text" rows="5"><?php echo esc_textarea(
                $value('faculty_research_statement', cic_faculty_research_statement($user->ID)),
            ); ?></textarea></td>
        </tr>
        <tr data-cic-imported-research id="cic-erp-editor">
            <th scope="row">Imported records</th>
            <td>
                <input type="hidden" name="cic_erp_revision" value="<?php echo esc_attr(
                    $editor_revision,
                ); ?>">
                <input type="hidden" name="cic_erp_edits" value="<?php echo esc_attr(
                    $submitted_import ? wp_json_encode($submitted_import) : '',
                ); ?>">
                <p class="description">Enter one item per line. Click Update User to save.</p>
                <div class="cic-imported-field-grid">
                <?php foreach (cic_faculty_erp_list_fields() as $key => $label): ?>
                    <label>
                        <strong><?php echo esc_html($label); ?></strong>
                        <textarea rows="5" data-cic-erp-list="<?php echo esc_attr(
                            $key,
                        ); ?>"><?php echo esc_textarea($editor[$key]); ?></textarea>
                    </label>
                <?php endforeach; ?>
                </div>
                <div class="cic-imported-student-groups">
                <?php foreach ([false, true] as $alumni): ?>
                    <section>
                    <h3><?php echo $alumni ? 'Alumni students' : 'Current students'; ?></h3>
                    <?php $has_students = false; ?>
                    <?php foreach ($editor['students'] as $index => $student): ?>
                        <?php if (!empty($student['is_alumni']) !== $alumni) {
                            continue;
                        } ?>
                        <?php $has_students = true; ?>
                        <details data-cic-erp-student="<?php echo $alumni ? '1' : '0'; ?>">
                            <summary><?php echo esc_html(
                                $student['name'] ?: 'Unnamed student',
                            ); ?></summary>
                            <?php foreach (
                                [
                                    'name' => 'Name',
                                    'programme' => 'Programme',
                                    'research' => 'Research area',
                                    'thesis' => 'Thesis',
                                    'year' => 'Year',
                                    'email' => 'Public email',
                                ]
                                as $key => $label
                            ): ?>
                                <p><label>
                                    <?php echo esc_html($label); ?>
                                    <input type="text" class="large-text" data-cic-erp-student-field="<?php echo esc_attr(
                                        $key,
                                    ); ?>" value="<?php echo esc_attr($student[$key] ?? ''); ?>">
                                </label></p>
                            <?php endforeach; ?>
                            <?php if (
                                !$alumni &&
                                !$submitted_import &&
                                current_user_can('edit_cic_students')
                            ): ?>
                                <p><a class="button" href="<?php echo esc_url(
                                    add_query_arg(
                                        [
                                            'post_type' => 'cic_student',
                                            'cic_faculty_owner' => $user->ID,
                                            'cic_imported_student' => $index,
                                        ],
                                        admin_url('post-new.php'),
                                    ),
                                ); ?>">Mark as Alumni</a></p>
                            <?php endif; ?>
                        </details>
                    <?php endforeach; ?>
                    <?php if (!$has_students): ?><p>No imported records.</p><?php endif; ?>
                    </section>
                <?php endforeach; ?>
                </div>
            </td>
        </tr>
    </table>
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
            const input = document.getElementById(name);
            if (!input || input.form?.id !== 'your-profile') return;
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

        $('[data-cic-erp-fetch]').on('click', function(){
            var url = $.trim($('#iitkgp_profile_url').val() || '');
            var $buttons = $('[data-cic-erp-fetch]');
            var section = this.dataset.cicErpFetch;
            var $status = $('#cic-erp-preview-status');
            if (!url) { $status.text('Enter the official profile URL first.'); return; }
            if (section !== 'profile' && !window.confirm('Refresh the selected data from IIT Kharagpur? Save any pending profile edits before fetching.')) return;
            $status.text('Fetching from IIT Kharagpur…');
            $buttons.prop('disabled', true);
            $.post(ajaxurl, {
                action: 'cic_preview_erp_profile',
                nonce: '<?php echo esc_js(wp_create_nonce('cic_preview_erp_profile')); ?>',
                user_id: $('#cic-erp-user-id').val(),
                url: url,
                section: section
            }).done(function(response){
                if (!response || !response.success) {
                    $status.text(response && response.data && response.data.message ? response.data.message : 'Could not read this page.');
                    return;
                }
                if (section === 'profile') {
                    var details = response.data.profile_details;
                    var fields = { description: 'Biography', education: 'Education', office: 'Office', phone: 'Phone', website_url: 'Personal website' };
                    var names = Object.keys(fields).filter(function(name) { return details[name]; });
                    if (!window.confirm(names.map(function(name) {
                        return fields[name] + ': ' + details[name];
                    }).join('\n') + '\n\nCopy these details into your profile form for review?')) {
                        $status.text('Profile details were fetched. Your form was not changed.');
                        return;
                    }
                    var form = document.getElementById('your-profile');
                    names.forEach(function(name) {
                        var field = form.elements.namedItem(name);
                        if (field) $(field).val(details[name]).trigger('change');
                    });
                    $status.text('Review the populated fields in Personal Info and Other Details, then save your profile.');
                    return;
                }
                // Only the fields replaced by the fetch should stop counting as unsaved.
                ['iitkgp_profile_url', 'faculty_research_statement', 'cic_erp_edits'].forEach(function(name) {
                    var field = document.getElementById('your-profile').elements.namedItem(name);
                    if (field) field.value = field.defaultValue;
                });
                var page = new URL(window.location.href);
                page.hash = 'research';
                page.searchParams.delete('updated');
                page.searchParams.set('cic_erp_fetched', Date.now());
                window.location.replace(page);
            }).fail(function(xhr){
                var message = xhr.responseJSON && xhr.responseJSON.data && xhr.responseJSON.data.message;
                $status.text(message || 'Could not fetch this page.');
            }).always(function(){ $buttons.prop('disabled', false); });
        });
    });
    </script>
    <?php
}
add_action('show_user_profile', 'cic_show_faculty_user_fields');
add_action('edit_user_profile', 'cic_show_faculty_user_fields');
