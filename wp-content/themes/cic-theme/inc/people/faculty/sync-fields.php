<?php
/** Faculty institute source and imported-record controls. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_render_faculty_import_fields($user, $submitted = [], $standalone = false)
{
    $value = static fn($field, $saved) =>
        is_string($submitted[$field] ?? null) ? $submitted[$field] : $saved;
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
                    echo 'Institute content refreshed.';
                } ?></span>
            </td>
        </tr>
        <?php if ($standalone):
            $preview = is_array($submitted['cic_sync_profile'] ?? null)
                ? $submitted['cic_sync_profile']
                : [];
            ?>
            <tr id="cic-sync-profile-preview"<?php echo $preview ? '' : ' hidden'; ?>>
                <th scope="row">Review fetched profile details</th>
                <td class="cic-imported-field-grid">
                    <?php foreach (cic_faculty_sync_profile_fields() as $key => $label):
                        $field = is_string($preview[$key] ?? null) ? $preview[$key] : '';
                        ?>
                        <label<?php echo $field === '' ? ' hidden' : ''; ?>>
                            <strong><?php echo esc_html($label); ?></strong>
                            <textarea name="cic_sync_profile[<?php echo esc_attr($key); ?>]" data-profile-field="<?php echo esc_attr($key); ?>" rows="<?php echo $key === 'description' ? '4' : '2'; ?>" <?php disabled($field === ''); ?>><?php echo esc_textarea($field); ?></textarea>
                        </label>
                    <?php endforeach; ?>
                </td>
            </tr>
        <?php endif; ?>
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
                <p class="description">Enter one item per line. Save the form to keep your edits.</p>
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
    jQuery(function($) {
        var editor = document.getElementById("cic-erp-editor");
        if (editor) {
          var edits = editor.querySelector('[name="cic_erp_edits"]');
          function serializeResearch() {
            var data = {};
            editor.querySelectorAll("[data-cic-erp-list]").forEach(function (field) {
              data[field.dataset.cicErpList] = field.value;
            });
            data.students = Array.from(editor.querySelectorAll("[data-cic-erp-student]"), function (row) {
              var student = { is_alumni: row.dataset.cicErpStudent === "1" };
              row.querySelectorAll("[data-cic-erp-student-field]").forEach(function (field) {
                student[field.dataset.cicErpStudentField] = field.value;
              });
              return student;
            });
            return JSON.stringify(data);
          }
          var originalResearch = serializeResearch();
          editor.addEventListener("input", function () {
            var currentResearch = serializeResearch();
            edits.value = currentResearch === originalResearch ? edits.defaultValue : currentResearch;
          });
        }


        $('[data-cic-erp-fetch]').on('click', function(){
            var url = $.trim($('#iitkgp_profile_url').val() || '');
            var $buttons = $('[data-cic-erp-fetch]');
            var section = this.dataset.cicErpFetch;
            var $status = $('#cic-erp-preview-status');
            if (!url) { $status.text('Enter the official profile URL first.'); return; }
            if (section !== 'profile' && !window.confirm('Refresh the selected data from IIT Kharagpur? Save any pending edits before fetching.')) return;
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
                    var fields = <?php echo wp_json_encode(cic_faculty_sync_profile_fields()); ?>;
                    var names = Object.keys(fields).filter(function(name) { return details[name]; });
                    if (document.getElementById('your-profile') && !window.confirm(names.map(function(name) {
                        return fields[name] + ': ' + details[name];
                    }).join('\n') + '\n\nCopy these details into your profile form for review?')) {
                        $status.text('Profile details were fetched. Your form was not changed.');
                        return;
                    }
                    var form = document.getElementById('your-profile');
                    if (!form) {
                        var preview = document.getElementById('cic-sync-profile-preview');
                        preview.hidden = false;
                        preview.querySelectorAll('input, textarea').forEach(function(field) {
                            var name = field.dataset.profileField;
                            field.disabled = !details[name];
                            field.closest('label').hidden = field.disabled;
                            field.value = details[name] || '';
                        });
                        $status.text('Review the fetched details below and save to apply them.');
                        return;
                    }
                    names.forEach(function(name) {
                        var field = form.elements.namedItem(name);
                        if (field) $(field).val(details[name]).trigger('change');
                    });
                    $status.text('Review the populated fields in Personal Info and Other Details, then save your profile.');
                    return;
                }
                // Only the fields replaced by the fetch should stop counting as unsaved.
                ['iitkgp_profile_url', 'faculty_research_statement', 'cic_erp_edits'].forEach(function(name) {
                    var field = document.querySelector('#your-profile, #cic-faculty-sync-form').elements.namedItem(name);
                    if (field) field.value = field.defaultValue;
                });
                var page = new URL(window.location.href);
                if (document.getElementById('your-profile')) page.hash = 'research';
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
