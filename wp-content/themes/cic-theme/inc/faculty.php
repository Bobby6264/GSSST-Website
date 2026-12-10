<?php
/**
 * Faculty Management & Data Helper
 *
 * Handles faculty role querying, metadata, seeding, profile fields,
 * and database photo resolution.
 *
 * @package cic-theme
 */

if (!defined('ABSPATH')) {
    exit;
}

/**
 * Generate a local, elegant SVG avatar with initials for faculty without an uploaded photo.
 * Ensures 100% self-contained rendering with ZERO internet dependencies.
 *
 * @param string $name Faculty display name.
 * @return string Data URI of the SVG avatar.
 */
function cic_get_faculty_initials_avatar($name) {
    // Extract initials (e.g. "Prof. Vikram Desai" -> "VD", "Dr. Elena Rostova" -> "ER")
    $clean_name = trim(preg_replace('/^(Prof\.|Dr\.|Mr\.|Ms\.|Mrs\.)\s+/i', '', $name));
    $parts = preg_split('/\s+/', $clean_name);
    $initials = '';
    if (count($parts) >= 2) {
        $initials = mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1);
    } elseif (!empty($parts[0])) {
        $initials = mb_substr($parts[0], 0, 2);
    } else {
        $initials = 'FA';
    }
    $initials = strtoupper($initials);

    // Pick consistent subtle colors based on initials
    $hash = crc32($initials);
    $gradients = array(
        array('#0f172a', '#1e3a8a'),
        array('#1e293b', '#2563eb'),
        array('#1e1b4b', '#3730a3'),
        array('#064e3b', '#0d9488'),
        array('#312e81', '#1d4ed8'),
    );
    $c = $gradients[abs($hash) % count($gradients)];

    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" width="400" height="400">' .
        '<defs>' .
        '<linearGradient id="grad" x1="0%" y1="0%" x2="100%" y2="100%">' .
        '<stop offset="0%" stop-color="' . $c[0] . '"/>' .
        '<stop offset="100%" stop-color="' . $c[1] . '"/>' .
        '</linearGradient>' .
        '</defs>' .
        '<rect width="400" height="400" fill="url(#grad)"/>' .
        '<circle cx="200" cy="200" r="160" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="2"/>' .
        '<path d="M200 80 L260 115 L200 150 L140 115 Z" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="2"/>' .
        '<path d="M165 130 L165 170 Q200 195 235 170 L235 130" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="2"/>' .
        '<text x="200" y="245" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="82" font-weight="700" fill="#ffffff" text-anchor="middle" letter-spacing="4">' . esc_html($initials) . '</text>' .
        '</svg>';

    return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
}

/** Read the cover gallery, including profiles with a legacy single cover. */
function cic_faculty_cover_ids($user_id) {
    $ids = get_user_meta($user_id, 'faculty_cover_images', true);
    if (!is_array($ids)) {
        $ids = array(get_user_meta($user_id, 'faculty_cover_image', true));
    }
    return array_values(array_unique(array_filter(array_map('absint', $ids), 'wp_attachment_is_image')));
}

/**
 * Retrieve all faculty members from the WordPress database.
 * Queries all users assigned the 'faculty' role.
 *
 * @return array Array of formatted faculty member associative arrays.
 */
function cic_get_faculty_members() {
    $faculty_list = array_map('cic_format_faculty_member', cic_get_faculty_users());

    // Sort by priority first (Head -> Professor -> Associate -> Assistant), then by Name.
    usort($faculty_list, static function ($left, $right) {
        return ($left['priority'] <=> $right['priority']) ?: strcmp($left['name'], $right['name']);
    });
    return $faculty_list;
}

function cic_get_faculty_users() {
    // A Head of School is faculty by definition. Include the saved head record
    // even if the account was not assigned the faculty role in WordPress.
    $args = array(
        'role'    => 'faculty',
        'orderby' => 'display_name',
        'order'   => 'ASC',
    );

    $users = get_users($args);
    $head_users = get_users(array(
        'meta_key' => 'designation',
        'meta_value' => 'Head of School',
        'fields' => 'all',
    ));
    $users_by_id = array();
    foreach (array_merge($users, $head_users) as $user) {
        if ($user instanceof WP_User) $users_by_id[$user->ID] = $user;
    }
    return array_values($users_by_id);
}

function cic_faculty_research_area_choices() {
    $areas = get_posts(array(
        'post_type' => 'cic_research_area',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ));
    return wp_list_pluck($areas, 'post_title', 'ID');
}

function cic_faculty_legacy_research_areas($user_id) {
    $areas = get_user_meta($user_id, 'research_areas', true);
    $erp_areas = get_user_meta($user_id, 'erp_research_areas', true);
    if (!get_user_meta($user_id, 'cic_manual_research_areas', true) && is_array($erp_areas) && $erp_areas) {
        return $erp_areas;
    }
    return is_array($areas) ? $areas : array_filter(array_map('trim', explode(',', (string) $areas)));
}

/** Reject the entire submitted selection if any record is outside the published list. */
function cic_faculty_validate_research_area_ids($values, $choices) {
    if (!is_array($values) || !$values) return array();
    $ids = array();
    foreach ($values as $value) {
        if (!is_string($value) || !ctype_digit($value) || !isset($choices[(int) $value])) return array();
        $ids[] = (int) $value;
    }
    return array_values(array_unique($ids));
}

/** Format a faculty user for the public directory and profile. */
function cic_format_faculty_member($user) {
    $user_id = $user->ID;
    $name    = $user->display_name ?: trim($user->first_name . ' ' . $user->last_name);
    if (empty($name)) {
        $name = $user->user_login;
    }

    $designation = trim((string) get_user_meta($user_id, 'designation', true));
    if (strcasecmp($designation, 'Faculty Member') === 0) $designation = '';

    $email  = $user->user_email;
    $phone  = get_user_meta($user_id, 'phone', true);
    $office = get_user_meta($user_id, 'office', true);
    $dept   = get_user_meta($user_id, 'department', true) ?: 'G.S. Sanyal School of Telecommunication';

    // Resolve photo from database or local assets (ZERO external internet images)
    $photo_url = '';
    $raw_photo = get_user_meta($user_id, 'faculty_photo', true);

    if (!empty($raw_photo)) {
        if (is_numeric($raw_photo)) {
            $img_src = wp_get_attachment_image_url((int) $raw_photo, 'large');
            if ($img_src) {
                $photo_url = $img_src;
            }
        } elseif (strpos($raw_photo, 'http') === 0) {
            // If it points to local host/media, use it
            $photo_url = $raw_photo;
        } elseif ($raw_photo === 'head.jpg') {
            $photo_url = get_template_directory_uri() . '/assets/images/head.jpg';
        }
    }

    // If still no photo, generate clean initials academic avatar (no internet requests)
    if (empty($photo_url)) {
        $photo_url = cic_get_faculty_initials_avatar($name);
    }

    // Bio & Research Areas
    $bio = $user->description ?: '';
    $area_ids = get_user_meta($user_id, 'cic_research_area_ids', true);
    $research_areas = is_array($area_ids)
        ? array_values(array_intersect_key(cic_faculty_research_area_choices(), array_fill_keys($area_ids, true)))
        : cic_faculty_legacy_research_areas($user_id);

    $education = get_user_meta($user_id, 'education', true);
    $cover_urls = array();
    $cover_frames = array();
    $saved_cover_frames = (array) get_user_meta($user_id, 'faculty_cover_frames', true);
    foreach (cic_faculty_cover_ids($user_id) as $cover_id) {
        $url = wp_get_attachment_image_url($cover_id, 'full');
        if (!$url) continue;
        $cover_urls[] = $url;
        $cover_frames[$url] = $saved_cover_frames[$cover_id] ?? array();
    }
    $photo_frame = (array) get_user_meta($user_id, 'faculty_photo_frame', true);
    if (($photo_frame['image'] ?? null) !== (string) $raw_photo) $photo_frame = array();
    $social_links = get_user_meta($user_id, 'faculty_social_links', true);
    if (!is_array($social_links)) $social_links = array();

    // Priority weighting for sorting:
    // Head / Professor & Head -> 1
    // Professor -> 2
    // Associate Professor -> 3
    // Assistant Professor -> 4
    // Others -> 5
    $prio = 5;
    $desig_lower = strtolower($designation);
    if (strpos($desig_lower, 'head') !== false) {
        $prio = 1;
    } elseif (strpos($desig_lower, 'associate') !== false) {
        $prio = 3;
    } elseif (strpos($desig_lower, 'assistant') !== false) {
        $prio = 4;
    } elseif (strpos($desig_lower, 'professor') !== false) {
        $prio = 2;
    }

    return array(
        'id'             => $user_id,
        'username'       => $user->user_login,
        'name'           => $name,
        'designation'    => $designation,
        'priority'       => $prio,
        'email'          => $email,
        'phone'          => $phone,
        'office'         => $office,
        'department'     => $dept,
        'photo_url'      => $photo_url,
        'bio'            => $bio,
        'research_areas' => $research_areas,
        'research_area_ids' => is_array($area_ids) ? $area_ids : null,
        'education'      => $education,

        'cover_urls'     => $cover_urls,
        'cover_frames'   => $cover_frames,
        'photo_frame'    => $photo_frame['frame'] ?? array(),
        'social_links'   => $social_links,
        'research_statement' => cic_faculty_research_statement($user_id),
        'selected_publications' => array_filter((array) get_user_meta($user_id, 'erp_selected_publications', true)),
        'managed_publications' => function_exists('cic_faculty_publication_records') ? cic_faculty_publication_records($user_id) : array(),
        'current_projects' => array_filter((array) get_user_meta($user_id, 'erp_current_projects', true)),
        'students' => cic_supervised_students($user_id, cic_faculty_imported_students($user_id)),
        'completed_projects' => array_filter((array) get_user_meta($user_id, 'erp_completed_projects', true)),
        'iitkgp_profile_url' => get_user_meta($user_id, 'iitkgp_profile_url', true),
        'website_url'    => get_user_meta($user_id, 'website_url', true),
        'profile_url'    => add_query_arg('member', $user_id, home_url('/faculty/')),
    );
}

/** Return the institute students already saved for a public faculty profile. */
function cic_faculty_imported_students($user_id) {
    $fetched_students = (array) get_user_meta($user_id, 'faculty_students', true);
    $has_erp_fetch = (bool) get_user_meta($user_id, 'erp_last_fetched', true);
    $students = array();
    foreach ($fetched_students as $student) {
        if (!is_array($student) || (($student['source'] ?? '') !== 'erp' && !($has_erp_fetch && empty($student['source'])))) continue;
        foreach (array('name', 'research', 'thesis') as $field) {
            $student[$field] = cic_erp_student_field($student[$field] ?? '');
        }
        if ($student['name'] !== '') $students[] = $student;
    }
    return $students;
}

/** The Users table's View action opens the custom faculty profile dashboard. */
add_filter('user_row_actions', function ($actions, $user) {
    if (!($user instanceof WP_User) || (!in_array('faculty', (array) $user->roles, true) && cic_faculty_designation_key(get_user_meta($user->ID, 'designation', true)) !== 'head')) return $actions;
    $profile_url = add_query_arg('member', $user->ID, home_url('/faculty/'));
    $actions['view'] = '<a href="' . esc_url($profile_url) . '">View</a>';
    return $actions;
}, 10, 2);

/**
 * Retrieve a single faculty member by ID or username/slug.
 *
 * @param int|string $id_or_slug Member user ID or login slug.
 * @return array|null Faculty array or null if not found.
 */
function cic_get_faculty_member($id_or_slug) {
    $id_or_slug = (string) $id_or_slug;
    if (ctype_digit($id_or_slug) && (string) (int) $id_or_slug === $id_or_slug) {
        $user = get_user_by('id', (int) $id_or_slug);
        if ($user && cic_user_is_faculty_or_head($user)) {
            return cic_format_faculty_member($user);
        }
    }

    $user = get_user_by('login', $id_or_slug);
    return $user && strcasecmp($user->user_login, $id_or_slug) === 0 && cic_user_is_faculty_or_head($user)
        ? cic_format_faculty_member($user)
        : null;
}

/** The Head of School designation is sufficient for directory/profile inclusion. */
function cic_user_is_faculty_or_head($user) {
    if (!$user instanceof WP_User) return false;
    return in_array('faculty', (array) $user->roles, true)
        || cic_faculty_designation_key(get_user_meta($user->ID, 'designation', true)) === 'head';
}



/** Map older free-text faculty titles to the profile's fixed choices. */
function cic_faculty_designation_key($designation) {
    $title = strtolower(trim((string) $designation));
    if (strpos($title, 'head') !== false) return 'head';
    if (strpos($title, 'associate') !== false) return 'associate';
    if (strpos($title, 'assistant') !== false) return 'assistant';
    if (strpos($title, 'professor') !== false) return 'professor';
    return '';
}

function cic_faculty_designation_choices() {
    return array(
        'head' => 'Head of School',
        'professor' => 'Professor',
        'associate' => 'Associate Professor',
        'assistant' => 'Assistant Professor',
    );
}

/** The Head of School appointment is managed separately from faculty ranks. */
function cic_editable_faculty_designations() {
    $choices = cic_faculty_designation_choices();
    if (!cic_current_user_is_school_admin()) unset($choices['head']);
    return $choices;
}

function cic_faculty_designation_is_read_only($designation) {
    return cic_faculty_designation_key($designation) === 'head' && !cic_current_user_is_school_admin();
}

function cic_current_user_is_school_admin() {
    return current_user_can('manage_options') && in_array('administrator', (array) wp_get_current_user()->roles, true);
}

/**
 * Add custom Faculty Profile Fields to WordPress admin profile screen.
 * Allows admin to edit designation, phone, office, and upload photos.
 */
function cic_faculty_research_statement($id) {
    return get_user_meta($id, 'faculty_research_statement', true) ?: get_user_meta($id, 'erp_research_statement', true);
}

function cic_faculty_erp_list_fields() {
    return array(
        'research_areas' => 'Imported research areas',
        'selected_publications' => 'Selected publications',
        'current_projects' => 'Current projects',
        'completed_projects' => 'Completed projects',
    );
}

function cic_faculty_erp_editor_data($id) {
    $data = array();
    foreach (cic_faculty_erp_list_fields() as $key => $label) {
        $data[$key] = implode("\n", array_filter((array) get_user_meta($id, 'erp_' . $key, true), 'is_string'));
    }
    $data['students'] = array_values(array_filter((array) get_user_meta($id, 'faculty_students', true), static function ($student) {
        return is_array($student) && !empty($student['name']);
    }));
    return $data;
}

function cic_faculty_erp_revision($id, $data) {
    return hash('sha256', serialize(array($data, cic_faculty_research_statement($id), get_user_meta($id, 'erp_last_fetched', true))));
}

function cic_faculty_erp_editor_input($json, $allow_incomplete = false) {
    if (!is_string($json) || strlen($json) > 1500000) return null;
    $data = json_decode($json, true);
    if (!is_array($data) || !is_array($data['students'] ?? null) || count($data['students']) > 200) return null;
    foreach (cic_faculty_erp_list_fields() as $key => $label) {
        if (!is_string($data[$key] ?? null)) return null;
        $data[$key] = sanitize_textarea_field($data[$key]);
    }
    foreach ($data['students'] as &$student) {
        if (!is_array($student)) return null;
        $clean = array();
        foreach (array('name', 'programme', 'research', 'thesis', 'year') as $key) {
            if (!is_string($student[$key] ?? null)) return null;
            $clean[$key] = sanitize_text_field($student[$key]);
        }
        if ($clean['name'] === '' && !$allow_incomplete) return null;
        $clean['email'] = is_string($student['email'] ?? null) && is_email($student['email']) ? $student['email'] : '';
        $clean['is_alumni'] = !empty($student['is_alumni']);
        $clean['source'] = 'erp';
        $student = $clean;
    }
    unset($student);
    return $data;
}

function cic_faculty_profile_courses($rows) {
    $courses = array();
    foreach ((array) $rows as $row) {
        if (!is_array($row)) continue;
        $name = is_string($row['name'] ?? null) ? sanitize_text_field($row['name']) : '';
        $url = is_string($row['url'] ?? null) ? trim($row['url']) : '';
        if ($name === '' && $url === '') continue;
        $courses[] = array('name' => $name, 'url' => $url);
    }
    return $courses;
}

/** Re-render submitted profile fields after WordPress rejects an update. */
function cic_faculty_profile_form_input($user_id) {
    $nonce = $_POST['cic_faculty_nonce'] ?? '';
    if (!current_user_can('edit_user', $user_id) || !is_string($nonce)
        || !wp_verify_nonce(wp_unslash($nonce), 'cic_save_faculty_' . $user_id)) return array();
    $fields = array(
        'first_name', 'last_name', 'nickname', 'display_name', 'email', 'description',
        'designation', 'department', 'phone', 'office', 'cic_research_area_ids', 'education',
        'faculty_research_statement', 'website_url', 'iitkgp_profile_url', 'cic_erp_edits', 'cic_erp_revision',
        'cic_profile_courses_present', 'cic_profile_courses',
        'faculty_photo', 'faculty_cover_images', 'faculty_photo_frame', 'faculty_cover_frames', 'cic_social_links_present', 'cic_social_links',
    );
    return wp_unslash(array_intersect_key($_POST, array_fill_keys($fields, true)));
}

function cic_faculty_allowed_cover_ids($submitted, $existing) {
    $ids = array_values(array_unique(array_filter(array_map('absint', explode(',', $submitted)))));
    return array_values(array_filter($ids, static function ($id) use ($existing) {
        return wp_attachment_is_image($id) && (in_array($id, $existing, true) || current_user_can('edit_post', $id));
    }));
}

function cic_show_faculty_user_fields($user) {
    if (!current_user_can('edit_user', $user->ID) || !in_array('faculty', (array) $user->roles, true)) {
        return;
    }
    $submitted = cic_faculty_profile_form_input($user->ID);
    $profile_courses = cic_faculty_profile_courses(($submitted['cic_profile_courses_present'] ?? '') === '1'
        ? ($submitted['cic_profile_courses'] ?? array())
        : get_user_meta($user->ID, 'cic_profile_courses', true));
    $value = static function ($field, $saved) use ($submitted) {
        return is_string($submitted[$field] ?? null) ? $submitted[$field] : $saved;
    };
    $designation = get_user_meta($user->ID, 'designation', true);
    $designation_is_read_only = cic_faculty_designation_is_read_only($designation);
    if (!$designation_is_read_only) $designation = $value('designation', $designation);
    $phone = $value('phone', get_user_meta($user->ID, 'phone', true));
    $office = $value('office', get_user_meta($user->ID, 'office', true));
    $department = $value('department', get_user_meta($user->ID, 'department', true) ?: 'G.S. Sanyal School of Telecommunication');
    $area_choices = cic_faculty_research_area_choices();
    $selected_areas = get_user_meta($user->ID, 'cic_research_area_ids', true);
    if ($submitted) {
        $selected_areas = cic_faculty_validate_research_area_ids($submitted['cic_research_area_ids'] ?? null, $area_choices);
    } elseif (!is_array($selected_areas)) {
        $normalize = static function ($name) { return strtolower(trim(preg_replace('/\s+/', ' ', $name))); };
        $legacy_areas = array_map($normalize, cic_faculty_legacy_research_areas($user->ID));
        $selected_areas = array();
        foreach ($area_choices as $area_id => $title) {
            $record = (array) get_post_meta($area_id, 'cic_directory_record', true);
            $assigned = array_map('intval', (array) ($record['faculty_ids'] ?? array()));
            if (in_array($user->ID, $assigned, true) || in_array($normalize($title), $legacy_areas, true)) {
                $selected_areas[] = $area_id;
            }
        }
    }
    $selected_area_choices = array_intersect_key($area_choices, array_flip($selected_areas));
    $education = $value('education', get_user_meta($user->ID, 'education', true));
    $photo_id = get_user_meta($user->ID, 'faculty_photo', true);
    $posted_photo = $value('faculty_photo', $photo_id);
    if ($posted_photo === '' || $posted_photo === $photo_id || (ctype_digit($posted_photo) && wp_attachment_is_image((int) $posted_photo) && current_user_can('edit_post', (int) $posted_photo))) {
        $photo_id = $posted_photo;
    }
    $cover_ids = cic_faculty_cover_ids($user->ID);
    if (is_string($submitted['faculty_cover_images'] ?? null)) {
        $cover_ids = cic_faculty_allowed_cover_ids($submitted['faculty_cover_images'], $cover_ids);
    }
    $social_links = get_user_meta($user->ID, 'faculty_social_links', true);
    if (!is_array($social_links)) $social_links = array();
    if (($submitted['cic_social_links_present'] ?? '') === '1') {
        $social_links = array();
        foreach ((array) ($submitted['cic_social_links'] ?? array()) as $row) {
            if (!is_array($row)) continue;
            $link = array();
            foreach (array('label', 'custom_label', 'url') as $field) {
                $link[$field] = is_string($row[$field] ?? null) ? $row[$field] : '';
            }
            $link['icon_image'] = is_scalar($row['icon_image'] ?? null) ? absint($row['icon_image']) : 0;
            $social_links[] = $link;
        }
    }
    $account_fields = array();
    foreach (array('first_name', 'last_name', 'nickname', 'display_name', 'email', 'description') as $field) {
        if (is_string($submitted[$field] ?? null)) $account_fields[$field] = $submitted[$field];
    }
    $saved_portrait = (array) get_user_meta($user->ID, 'faculty_photo_frame', true);
    $portrait_frame = ($saved_portrait['image'] ?? null) === (string) $photo_id ? ($saved_portrait['frame'] ?? array()) : array();
    if (isset($submitted['faculty_photo_frame'])) $portrait_frame = cic_submitted_image_frame($submitted['faculty_photo_frame']);
    $cover_frames = (array) get_user_meta($user->ID, 'faculty_cover_frames', true);
    if (is_array($submitted['faculty_cover_frames'] ?? null)) {
        foreach ($cover_ids as $id) {
            if (isset($submitted['faculty_cover_frames'][$id])) {
                $cover_frames[$id] = cic_submitted_image_frame($submitted['faculty_cover_frames'][$id]);
            }
        }
    }
    $photo_preview  = '';
    if (is_numeric($photo_id)) {
        $photo_preview = wp_get_attachment_image_url((int)$photo_id, 'large');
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
                <?php if (!$designation_is_read_only) : ?>
                    <select name="designation" id="designation">
                        <option value="">Select designation</option>
                        <?php foreach (cic_editable_faculty_designations() as $key => $label) : ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected(cic_faculty_designation_key($designation), $key); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <p class="description">This designation appears on the faculty directory and public profile.
                        <?php if (cic_current_user_is_school_admin()) : ?>Choosing Head of School replaces the current head.<?php endif; ?>
                    </p>
                <?php else : ?>
                    <strong id="designation"><?php echo esc_html($designation ?: 'Not assigned'); ?></strong>
                    <p class="description">The school administrator manages the Head of School appointment.</p>
                <?php endif; ?>
            </td>
        </tr>
        <tr>
            <th><label for="department">Department</label></th>
            <td>
                <input type="text" name="department" id="department" value="<?php echo esc_attr($department); ?>" class="regular-text">
            </td>
        </tr>
        <tr>
            <th><label for="phone">Phone Number</label></th>
            <td>
                <input type="text" name="phone" id="phone" value="<?php echo esc_attr($phone); ?>" class="regular-text" placeholder="+91-3222-281001">
            </td>
        </tr>
        <tr>
            <th><label for="office">Office / Cabin Location</label></th>
            <td>
                <input type="text" name="office" id="office" value="<?php echo esc_attr($office); ?>" class="regular-text" placeholder="Takshashila Building, Room 204">
            </td>
        </tr>
        <tr>
            <th id="research_areas_label">Research Areas</th>
            <td>
                <fieldset id="research_areas" aria-labelledby="research_areas_label">
                    <?php if ($area_choices) : ?>
                        <p class="description" id="cic-research-area-help">Select at least one published research area.</p>
                        <details class="cic-research-picker">
                            <summary aria-describedby="cic-research-area-help">
                                <span class="cic-research-selection">
                                    <?php foreach ($selected_area_choices as $title) : ?>
                                        <span class="cic-research-chip"><?php echo esc_html($title); ?></span>
                                    <?php endforeach; ?>
                                    <?php if (!$selected_area_choices) : ?>
                                        <span>Choose research areas</span>
                                    <?php endif; ?>
                                </span>
                            </summary>
                            <div class="cic-research-picker-panel">
                                <input class="cic-research-search" type="search" aria-label="Search research areas" placeholder="Search research areas" hidden>
                                <div class="cic-research-options">
                                    <?php foreach ($area_choices as $area_id => $title) : ?>
                                        <label>
                                            <input type="checkbox" name="cic_research_area_ids[]" value="<?php echo esc_attr($area_id); ?>" <?php checked(in_array($area_id, $selected_areas, true)); ?>>
                                            <span class="cic-research-chip"><?php echo esc_html($title); ?></span>
                                        </label>
                                    <?php endforeach; ?>
                                </div>
                                <p class="cic-research-empty" role="status" hidden>No matching research areas.</p>
                                <div class="cic-research-picker-footer" hidden>
                                    <button type="button" class="cic-research-reset">Reset</button>
                                </div>
                            </div>
                        </details>
                    <?php else : ?>
                        <p class="description">No research areas have been published yet.</p>
                    <?php endif; ?>
                </fieldset>
            </td>
        </tr>
        <tr>
            <th><label for="education">Education & Degrees</label></th>
            <td>
                <input type="text" name="education" id="education" value="<?php echo esc_attr($education); ?>" class="large-text" placeholder="e.g. Ph.D., IIT Kharagpur; M.Tech., IIT Bombay">
            </td>
        </tr>
        <tr>
            <th><label for="website_url">Personal Website URL</label></th>
            <td>
                <input type="url" name="website_url" id="website_url" value="<?php echo esc_attr($value('website_url', get_user_meta($user->ID, 'website_url', true))); ?>" class="regular-text" placeholder="https://example.com">
                <p class="description">Link to your personal homepage or Google Scholar profile.</p>
            </td>
        </tr>
        <tr id="cic-profile-courses">
            <th scope="row">Courses Taught</th>
            <td>
                <input type="hidden" name="cic_profile_courses_present" value="1">
                <p class="description">These courses appear on the public Teaching tab. A course link is optional.</p>
                <?php
                $render_course_row = static function ($index, $course) {
                    ?>
                    <div class="cic-profile-course-row">
                        <label>Course name<input type="text" name="cic_profile_courses[<?php echo esc_attr($index); ?>][name]" value="<?php echo esc_attr($course['name']); ?>"></label>
                        <label>Course page URL (optional)<input type="url" name="cic_profile_courses[<?php echo esc_attr($index); ?>][url]" value="<?php echo esc_attr($course['url']); ?>" placeholder="https://"></label>
                        <button type="button" class="button cic-remove-profile-course" aria-label="Remove course">Remove</button>
                    </div>
                    <?php
                };
                ?>
                <div class="cic-profile-course-rows">
                    <?php foreach ($profile_courses as $index => $course) $render_course_row($index, $course); ?>
                </div>
                <template><?php $render_course_row('__INDEX__', array('name' => '', 'url' => '')); ?></template>
                <button type="button" class="button cic-add-profile-course">Add course</button>
            </td>
        </tr>
        <tr>
            <th><label for="faculty_photo">Profile Photo</label></th>
            <td>
                <input type="hidden" name="faculty_photo" id="faculty_photo" value="<?php echo esc_attr($photo_id); ?>">
                <div id="faculty-photo-framing"><?php cic_image_frame_controls('faculty_photo_frame', $photo_preview, $portrait_frame); ?></div>
                <button type="button" class="button" id="cic-upload-photo-btn">Choose Photo from Media Library</button>
                <button type="button" class="button" id="cic-remove-photo-btn" <?php echo empty($photo_preview) ? 'style="display:none;"' : ''; ?>>Remove Photo</button>
                <p class="description">Select or upload a photo directly to the WordPress database/media library.</p>
            </td>
        </tr>
        <tr>
            <th><label for="cic-upload-cover-btn">Profile Background Images</label></th>
            <td>
                <input type="hidden" name="faculty_cover_images" id="faculty_cover_image" value="<?php echo esc_attr(implode(',', $cover_ids)); ?>">
                <ul id="faculty-cover-preview">
                    <?php foreach ($cover_ids as $id) : ?>
                    <li data-cover-id="<?php echo esc_attr($id); ?>">
                        <?php cic_image_frame_controls('faculty_cover_frames[' . $id . ']', wp_get_attachment_image_url($id, 'large'), $cover_frames[$id] ?? array(), 'cover', 50); ?>
                        <button type="button" class="button cic-remove-cover">Remove image</button>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <template id="cic-cover-framing-template">
                    <?php cic_image_frame_controls('faculty_cover_frames[IMAGE_ID]', '', array(), 'cover', 50); ?>
                </template>
                <button type="button" class="button" id="cic-upload-cover-btn">Add Background Images</button>
                <p class="description">Choose one or more landscape images, then save the profile. Images play in the order shown, every three seconds. Remove all images to restore the default background.</p>
            </td>
        </tr>
        <tr>
            <th>Social &amp; Web Links</th>
            <td>
                <input type="hidden" name="cic_social_links_present" value="1">
                <div id="cic_social_links"><?php cic_social_editor('cic_social_links', $social_links); ?></div>
            </td>
        </tr>
    </table>
    <?php
    $saved_import = cic_faculty_erp_editor_data($user->ID);
    $revision = cic_faculty_erp_revision($user->ID, $saved_import);
    $submitted_import = cic_faculty_erp_editor_input($submitted['cic_erp_edits'] ?? null, true);
    $editor = $submitted_import ?? $saved_import;
    $editor_revision = $submitted_import && is_string($submitted['cic_erp_revision'] ?? null) ? $submitted['cic_erp_revision'] : $revision;
    ?>
    <table class="form-table">
        <tr data-cic-imported-research>
            <th><label for="iitkgp_profile_url">IIT Kharagpur Profile URL</label></th>
            <td>
                <div class="cic-research-source">
                    <input type="url" name="iitkgp_profile_url" id="iitkgp_profile_url" value="<?php echo esc_attr($value('iitkgp_profile_url', get_user_meta($user->ID, 'iitkgp_profile_url', true))); ?>" placeholder="https://www.iitkgp.ac.in/…">
                    <input type="hidden" id="cic-erp-user-id" value="<?php echo esc_attr($user->ID); ?>">
                    <button type="button" class="button" data-cic-erp-fetch="profile">Fetch Profile Details</button>
                    <button type="button" class="button" data-cic-erp-fetch="research">Fetch Research &amp; Publications</button>
                    <button type="button" class="button" data-cic-erp-fetch="current_students">Fetch Current Students</button>
                    <button type="button" class="button" data-cic-erp-fetch="alumni_students">Fetch Alumni Students</button>
                </div>
                <p class="description">Profile details can be reviewed before saving. Research and student fetches refresh their imported lists from the official profile.</p>
                <span id="cic-erp-preview-status" class="description" aria-live="polite"><?php if (isset($_GET['cic_erp_fetched'])) echo 'Imported research refreshed.'; ?></span>
            </td>
        </tr>
        <tr data-cic-imported-research>
            <th><label for="faculty_research_statement">Research Statement</label></th>
            <td><textarea name="faculty_research_statement" id="faculty_research_statement" class="large-text" rows="5"><?php echo esc_textarea($value('faculty_research_statement', cic_faculty_research_statement($user->ID))); ?></textarea></td>
        </tr>
        <tr data-cic-imported-research id="cic-erp-editor">
            <th scope="row">Imported records</th>
            <td>
                <input type="hidden" name="cic_erp_revision" value="<?php echo esc_attr($editor_revision); ?>">
                <input type="hidden" name="cic_erp_edits" value="<?php echo esc_attr($submitted_import ? wp_json_encode($submitted_import) : ''); ?>">
                <p class="description">Enter one item per line. Click Update User to save.</p>
                <div class="cic-imported-field-grid">
                <?php foreach (cic_faculty_erp_list_fields() as $key => $label) : ?>
                    <label>
                        <strong><?php echo esc_html($label); ?></strong>
                        <textarea rows="5" data-cic-erp-list="<?php echo esc_attr($key); ?>"><?php echo esc_textarea($editor[$key]); ?></textarea>
                    </label>
                <?php endforeach; ?>
                </div>
                <div class="cic-imported-student-groups">
                <?php foreach (array(false, true) as $alumni) : ?>
                    <section>
                    <h3><?php echo $alumni ? 'Alumni students' : 'Current students'; ?></h3>
                    <?php $has_students = false; ?>
                    <?php foreach ($editor['students'] as $index => $student) : ?>
                        <?php if (!empty($student['is_alumni']) !== $alumni) continue; ?>
                        <?php $has_students = true; ?>
                        <details data-cic-erp-student="<?php echo $alumni ? '1' : '0'; ?>">
                            <summary><?php echo esc_html($student['name'] ?: 'Unnamed student'); ?></summary>
                            <?php foreach (array('name' => 'Name', 'programme' => 'Programme', 'research' => 'Research area', 'thesis' => 'Thesis', 'year' => 'Year', 'email' => 'Public email') as $key => $label) : ?>
                                <p><label>
                                    <?php echo esc_html($label); ?>
                                    <input type="text" class="large-text" data-cic-erp-student-field="<?php echo esc_attr($key); ?>" value="<?php echo esc_attr($student[$key] ?? ''); ?>">
                                </label></p>
                            <?php endforeach; ?>
                            <?php if (!$alumni && !$submitted_import && current_user_can('edit_cic_students')) : ?>
                                <p><a class="button" href="<?php echo esc_url(add_query_arg(array(
                                    'post_type' => 'cic_student',
                                    'cic_faculty_owner' => $user->ID,
                                    'cic_imported_student' => $index,
                                ), admin_url('post-new.php'))); ?>">Mark as Alumni</a></p>
                            <?php endif; ?>
                        </details>
                    <?php endforeach; ?>
                    <?php if (!$has_students) : ?><p>No imported records.</p><?php endif; ?>
                    </section>
                <?php endforeach; ?>
                </div>
            </td>
        </tr>
    </table>
    <script>
    jQuery(document).ready(function($){
        const accountFields = <?php echo wp_json_encode($account_fields, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE); ?>;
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

function cic_save_faculty_user_fields($user_id) {
    if (!current_user_can('edit_user', $user_id)) {
        return;
    }
    $faculty_user = get_userdata($user_id);
    $nonce = $_POST['cic_faculty_nonce'] ?? '';
    if (!$faculty_user || !in_array('faculty', (array) $faculty_user->roles, true)
        || !is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'cic_save_faculty_' . $user_id)) {
        return;
    }
    if (!cic_faculty_designation_is_read_only(get_user_meta($user_id, 'designation', true))
        && is_string($_POST['designation'] ?? null)) {
        $selected = sanitize_key(wp_unslash($_POST['designation']));
        $choices = cic_editable_faculty_designations();
        if (isset($choices[$selected])) {
            if ($selected === 'head') {
                $faculty_ids = get_users(array('role' => 'faculty', 'fields' => 'ID'));
                if ($faculty_ids) {
                    update_meta_cache('user', $faculty_ids);
                }
                foreach ($faculty_ids as $other_id) {
                    if ((int) $other_id !== (int) $user_id && cic_faculty_designation_key(get_user_meta($other_id, 'designation', true)) === 'head') {
                        update_user_meta($other_id, 'designation', $choices['professor']);
                    }
                }
            }
            update_user_meta($user_id, 'designation', $choices[$selected]);
        }
    }
    if (is_string($_POST['department'] ?? null)) {
        update_user_meta($user_id, 'department', sanitize_text_field(wp_unslash($_POST['department'])));
    }
    if (is_string($_POST['phone'] ?? null)) {
        update_user_meta($user_id, 'phone', sanitize_text_field(wp_unslash($_POST['phone'])));
    }
    if (is_string($_POST['office'] ?? null)) {
        update_user_meta($user_id, 'office', sanitize_text_field(wp_unslash($_POST['office'])));
    }
    $area_ids = cic_faculty_validate_research_area_ids($_POST['cic_research_area_ids'] ?? null, cic_faculty_research_area_choices());
    if ($area_ids) update_user_meta($user_id, 'cic_research_area_ids', $area_ids);
    if (is_string($_POST['faculty_research_statement'] ?? null)) {
        $statement = sanitize_textarea_field(wp_unslash($_POST['faculty_research_statement']));
        if ($statement !== sanitize_textarea_field(get_user_meta($user_id, 'erp_research_statement', true))
            || metadata_exists('user', $user_id, 'faculty_research_statement')) {
            update_user_meta($user_id, 'faculty_research_statement', wp_slash($statement));
        }
    }
    $import = cic_faculty_erp_editor_input(wp_unslash($_POST['cic_erp_edits'] ?? ''));
    if ($import) {
        foreach (cic_faculty_erp_list_fields() as $key => $label) {
            $items = array_values(array_filter(array_map('trim', explode("\n", $import[$key])), 'strlen'));
            update_user_meta($user_id, 'erp_' . $key, wp_slash($items));
        }
        update_user_meta($user_id, 'faculty_students', wp_slash($import['students']));
    }
    if (is_string($_POST['education'] ?? null)) {
        update_user_meta($user_id, 'education', sanitize_text_field(wp_unslash($_POST['education'])));
    }
    if (is_string($_POST['website_url'] ?? null)) {
        update_user_meta($user_id, 'website_url', esc_url_raw(wp_unslash($_POST['website_url'])));
    }
    if (($_POST['cic_profile_courses_present'] ?? '') === '1') {
        $courses = cic_faculty_profile_courses(wp_unslash($_POST['cic_profile_courses'] ?? array()));
        foreach ($courses as &$course) $course['url'] = esc_url_raw($course['url'], array('http', 'https'));
        unset($course);
        update_user_meta($user_id, 'cic_profile_courses', wp_slash($courses));
    }
    if (is_string($_POST['faculty_photo'] ?? null)) {
        $photo = wp_unslash($_POST['faculty_photo']);
        $attachment_id = ctype_digit($photo) ? absint($photo) : 0;
        if ($photo === '' || $photo === get_user_meta($user_id, 'faculty_photo', true)
            || ($attachment_id && wp_attachment_is_image($attachment_id) && current_user_can('edit_post', $attachment_id))) {
            update_user_meta($user_id, 'faculty_photo', $photo);
            if (isset($_POST['faculty_photo_frame'])) {
                $frame = cic_submitted_image_frame($_POST['faculty_photo_frame']);
                if ($photo !== '' && $frame) update_user_meta($user_id, 'faculty_photo_frame', array('image' => $photo, 'frame' => $frame));
                else delete_user_meta($user_id, 'faculty_photo_frame');
            }
        }
    }
    if (isset($_POST['faculty_cover_images']) && is_string($_POST['faculty_cover_images'])) {
        $existing = cic_faculty_cover_ids($user_id);
        $submitted = wp_unslash($_POST['faculty_cover_images']);
        $allowed = cic_faculty_allowed_cover_ids($submitted, $existing);
        if ($submitted === '' || $allowed) {
            update_user_meta($user_id, 'faculty_cover_images', $allowed);
            $frames = array_intersect_key((array) get_user_meta($user_id, 'faculty_cover_frames', true), array_flip($allowed));
            foreach ($allowed as $id) {
                if (!isset($_POST['faculty_cover_frames'][$id])) continue;
                $frame = cic_submitted_image_frame($_POST['faculty_cover_frames'][$id]);
                if ($frame) $frames[$id] = $frame;
                else unset($frames[$id]);
            }
            update_user_meta($user_id, 'faculty_cover_frames', $frames);
        }
    }
    if (($_POST['cic_social_links_present'] ?? '') === '1'
        && is_array($_POST['cic_social_links'] ?? array())) {
        $posted_links = wp_unslash($_POST['cic_social_links'] ?? array());
        update_user_meta($user_id, 'faculty_social_links', cic_clean_social_links($posted_links));
    }
    if (is_string($_POST['iitkgp_profile_url'] ?? null)) {
        update_user_meta($user_id, 'iitkgp_profile_url', esc_url_raw(wp_unslash($_POST['iitkgp_profile_url'])));
    }
}
add_action('profile_update', 'cic_save_faculty_user_fields');

add_action('user_profile_update_errors', function ($errors, $update, $user) {
    $id = (int) ($user->ID ?? 0);
    $target = $id ? get_userdata($id) : null;
    $nonce = $_POST['cic_faculty_nonce'] ?? '';
    if (!$update || !$target || !in_array('faculty', $target->roles, true) || !current_user_can('edit_user', $id)
        || !is_string($nonce) || !wp_verify_nonce(wp_unslash($nonce), 'cic_save_faculty_' . $id)) return;
    $missing = array();
    $revision = $_POST['cic_erp_revision'] ?? null;
    if ($revision !== null && (!is_string($revision) || !hash_equals(cic_faculty_erp_revision($id, cic_faculty_erp_editor_data($id)), $revision))) {
        $errors->add('cic_erp_stale', 'The imported research changed since this page was opened. Reload the profile before saving.');
    }
    $edits = $_POST['cic_erp_edits'] ?? '';
    if ($edits !== '' && !cic_faculty_erp_editor_input(wp_unslash($edits))) {
        $errors->add('cic_erp_invalid', 'Each imported student needs a name. Check the imported records before saving.');
    }
    if (($_POST['cic_profile_courses_present'] ?? '') === '1') {
        foreach (cic_faculty_profile_courses(wp_unslash($_POST['cic_profile_courses'] ?? array())) as $course) {
            $url = $course['url'];
            if ($course['name'] === '' || ($url !== '' && (!preg_match('~^https?://~i', $url)
                || !wp_parse_url(esc_url_raw($url, array('http', 'https')), PHP_URL_HOST)))) {
                $errors->add('cic_profile_course_invalid', 'Enter a course name for each course and use a full HTTP or HTTPS URL if you include a link.');
                break;
            }
        }
    }
    $fields = array(
        'first_name' => 'First name', 'last_name' => 'Last name', 'description' => 'Biographical info',
        'department' => 'Department', 'office' => 'Office / cabin location', 'education' => 'Education and degrees',
        'website_url' => 'Personal website URL', 'iitkgp_profile_url' => 'IIT Kharagpur profile URL',
        'faculty_research_statement' => 'Research statement',
    );
    $legacy_profile_fields = array('description', 'office', 'education', 'website_url');
    $admin_editing_faculty = current_user_can('manage_options') && get_current_user_id() !== $id;
    foreach ($fields as $field => $label) {
        $value = is_string($_POST[$field] ?? null) ? sanitize_text_field(wp_unslash($_POST[$field])) : '';
        if ($admin_editing_faculty && in_array($field, $legacy_profile_fields, true)
            && is_string($_POST[$field] ?? null) && trim(wp_unslash($_POST[$field])) === ''
            && trim((string) get_user_meta($id, $field, true)) === '') {
            continue;
        }
        if ($value === '' || (substr($field, -4) === '_url' && !wp_parse_url(esc_url_raw($value, array('http', 'https')), PHP_URL_HOST))) {
            $missing[] = $label;
        }
    }
    if (!cic_faculty_designation_is_read_only(get_user_meta($id, 'designation', true))) {
        $designation = is_string($_POST['designation'] ?? null) ? sanitize_key(wp_unslash($_POST['designation'])) : '';
        if (!isset(cic_editable_faculty_designations()[$designation])) $missing[] = 'Academic designation';
    }
    $area_choices = cic_faculty_research_area_choices();
    if ($area_choices && !cic_faculty_validate_research_area_ids($_POST['cic_research_area_ids'] ?? null, $area_choices)) {
        $missing[] = 'Research areas (select at least one published area)';
    }
    if ($missing) $errors->add('cic_faculty_details_required', esc_html('Complete these profile fields before saving: ' . implode(', ', $missing) . '. Your entries are still in the form.'));
    if (isset($_POST['cic_social_links']) && is_array($_POST['cic_social_links'])) {
        $links = wp_unslash($_POST['cic_social_links']);
        if (count(cic_clean_social_links($links)) !== count($links)) {
            $errors->add('cic_faculty_social_links', 'Complete the platform and URL for each social link, or remove that row.');
        }
    }
}, 10, 3);

/** Import research data from a public IIT Kharagpur faculty profile. */
function cic_preview_erp_profile() {
    if (!is_string($_POST['nonce'] ?? null) || !check_ajax_referer('cic_preview_erp_profile', 'nonce', false)) {
        wp_send_json_error(array('message' => 'Security verification failed. Refresh and try again.'), 403);
    }
    $section = is_string($_POST['section'] ?? 'research') ? ($_POST['section'] ?? 'research') : '';
    if (!in_array($section, array('profile', 'research', 'current_students', 'alumni_students'), true)) {
        wp_send_json_error(array('message' => 'Choose a section to fetch.'), 400);
    }
    $submitted_id = $_POST['user_id'] ?? '';
    $user_id = is_string($submitted_id) && ctype_digit($submitted_id) ? absint($submitted_id) : 0;
    $faculty_user = $user_id && current_user_can('edit_user', $user_id) ? get_userdata($user_id) : false;
    if (!$faculty_user || !in_array('faculty', (array) $faculty_user->roles, true)) {
        wp_send_json_error(array('message' => 'You cannot update this faculty profile.'), 403);
    }
    $url = is_string($_POST['url'] ?? null) ? esc_url_raw(wp_unslash($_POST['url'])) : '';
    $parts = wp_parse_url($url);
    $host = isset($parts['host']) ? strtolower($parts['host']) : '';
    $path = isset($parts['path']) ? $parts['path'] : '';
    if (!$url || !in_array($host, array('iitkgp.ac.in', 'www.iitkgp.ac.in'), true)
        || ($parts['scheme'] ?? '') !== 'https'
        || isset($parts['user']) || isset($parts['pass'])
        || (isset($parts['port']) && (int) $parts['port'] !== 443)
        || isset($parts['query']) || isset($parts['fragment'])
        || !preg_match('~^/department/[A-Za-z0-9_-]+/faculty/[A-Za-z0-9_-]+(?:\.[A-Za-z0-9_-]+)*/?$~', $path)) {
        wp_send_json_error(array('message' => 'Enter an HTTPS IIT Kharagpur faculty profile URL.'), 400);
    }
    $request_args = array(
        'timeout' => 20,
        // The URL is restricted to the IIT Kharagpur faculty endpoint above.
        // Do not let that endpoint redirect requests to another host.
        'redirection' => 0,
        'limit_response_size' => 1500000,
        'user-agent' => 'Mozilla/5.0 (compatible; GSSST-Faculty-Profile/1.0)',
        'headers' => array('Accept' => 'text/html,application/xhtml+xml'),
    );
    $response = wp_remote_get($url, $request_args);
    // The institute host sometimes drops the first connection; a second request succeeds.
    if (is_wp_error($response) && in_array($response->get_error_code(), array('http_request_failed', 'http_request_not_executed'), true)) {
        $response = wp_remote_get($url, $request_args);
    }
    if (is_wp_error($response)) {
        wp_send_json_error(array('message' => 'Request failed: ' . $response->get_error_message()), 502);
    }
    $code = wp_remote_retrieve_response_code($response);
    $html = wp_remote_retrieve_body($response);
    if ($code < 200 || $code >= 300 || !$html) {
        wp_send_json_error(array('message' => 'The profile page returned HTTP ' . (int) $code . '.'), 502);
    }
    $data = cic_erp_parse_profile($html);
    if (is_wp_error($data)) wp_send_json_error(array('message' => $data->get_error_message()), 500);
    if ($section === 'profile') {
        if (!$data['profile_details']) {
            wp_send_json_error(array('message' => 'No supported personal details were found on this official profile.'), 422);
        }
        wp_send_json_success(array('profile_details' => $data['profile_details']));
    }
    if ($section === 'research') {
        $found = $data['_found'];
        if (!$found['research_areas'] && !$found['research_statement'] && !$found['selected_publications']
            && !$found['current_projects'] && !$data['completed_projects']) {
            wp_send_json_error(array('message' => 'No research sections were found. Existing data was kept.'), 422);
        }
        foreach (cic_faculty_erp_list_fields() as $key => $label) {
            update_user_meta($user_id, 'erp_' . $key, wp_slash($data[$key]));
        }
        update_user_meta($user_id, 'erp_research_statement', wp_slash($data['research_statement']));
        delete_user_meta($user_id, 'faculty_research_statement');
    } else {
        if (!$data['_found'][$section]) {
            wp_send_json_error(array('message' => 'The requested student list was not found. Existing data was kept.'), 422);
        }
        $is_alumni = $section === 'alumni_students';
        $previous = cic_faculty_imported_students($user_id);
        $saved_rows = array();
        $students = array();
        foreach ($previous as $student) {
            if (!empty($student['is_alumni']) !== $is_alumni) {
                $students[] = $student;
            } else {
                $saved_rows[cic_student_identity($student['name'], $student['programme'] ?? '')] = $student;
            }
        }
        foreach ($data['students'] as $student) {
            if (!empty($student['is_alumni']) !== $is_alumni) continue;
            $student['source'] = 'erp';
            $saved = $saved_rows[cic_student_identity($student['name'], $student['programme'])] ?? array();
            foreach (array('email', 'research', 'thesis', 'year') as $field) {
                if ($student[$field] === '') $student[$field] = $saved[$field] ?? '';
            }
            $students[] = $student;
        }
        update_user_meta($user_id, 'faculty_students', wp_slash($students));
    }
    update_user_meta($user_id, 'iitkgp_profile_url', $url);
    update_user_meta($user_id, 'erp_last_fetched', current_time('mysql'));
    $data['final_url'] = $url;
    unset($data['_found']);
    wp_send_json_success($data);
}
add_action('wp_ajax_cic_preview_erp_profile', 'cic_preview_erp_profile');

/**
 * Render faculty photo or high-fidelity local academic SVG avatar.
 * Guarantees zero external internet requests and zero broken images.
 *
 * @param array $member Faculty member data array.
 * @param string $class CSS class for the image element.
 * @return string HTML img or svg string.
 */
function cic_render_faculty_photo($member, $class = 'faculty-card-photo') {
    $photo_url = !empty($member['photo_url']) ? $member['photo_url'] : '';
    $name = !empty($member['name']) ? $member['name'] : 'Faculty';

    if (!empty($photo_url) && (strpos($photo_url, 'http') === 0 || strpos($photo_url, '/') === 0)) {
        return sprintf(
            '<img src="%s" alt="%s" class="%s" style="%s" loading="lazy">',
            esc_url($photo_url),
            esc_attr($name),
            esc_attr($class),
            esc_attr(cic_image_frame_style($member['photo_frame'] ?? array()))
        );
    }

    // Extract initials (e.g. "Prof. Arundhati Sharma" -> "AS", "Dr. Elena Rostova" -> "ER")
    $clean_name = trim(preg_replace('/^(Prof\.|Dr\.|Mr\.|Ms\.|Mrs\.)\s+/i', '', $name));
    $parts = preg_split('/\s+/', $clean_name);
    $initials = '';
    if (count($parts) >= 2) {
        $initials = mb_substr($parts[0], 0, 1) . mb_substr($parts[count($parts) - 1], 0, 1);
    } elseif (!empty($parts[0])) {
        $initials = mb_substr($parts[0], 0, 2);
    } else {
        $initials = 'FA';
    }
    $initials = strtoupper($initials);

    $hash = crc32($initials);
    $gradients = array(
        array('#0f172a', '#1e3a8a'),
        array('#1e293b', '#2563eb'),
        array('#1e1b4b', '#3730a3'),
        array('#064e3b', '#0d9488'),
        array('#312e81', '#1d4ed8'),
        array('#7c2d12', '#ea580c'),
    );
    $c = $gradients[abs($hash) % count($gradients)];
    $grad_id = 'grad_' . substr(md5($name), 0, 8);

    return sprintf(
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 340" class="%s faculty-avatar-svg" style="width:100%%;height:100%%;display:block;">' .
        '<defs><linearGradient id="%s" x1="0%%" y1="0%%" x2="100%%" y2="100%%">' .
        '<stop offset="0%%" stop-color="%s"/><stop offset="100%%" stop-color="%s"/>' .
        '</linearGradient></defs>' .
        '<rect width="400" height="340" fill="url(#%s)"/>' .
        '<circle cx="200" cy="170" r="130" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="2"/>' .
        '<path d="M200 65 L260 98 L200 130 L140 98 Z" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="2.5"/>' .
        '<path d="M165 112 L165 145 Q200 170 235 145 L235 112" fill="none" stroke="rgba(255,255,255,0.22)" stroke-width="2.5"/>' .
        '<text x="200" y="235" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="76" font-weight="800" fill="#ffffff" text-anchor="middle" letter-spacing="4">%s</text>' .
        '</svg>',
        esc_attr($class),
        esc_attr($grad_id),
        esc_attr($c[0]),
        esc_attr($c[1]),
        esc_attr($grad_id),
        esc_html($initials)
    );
}
