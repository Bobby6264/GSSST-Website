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
    exit();
}

/**
 * Generate a local, elegant SVG avatar with initials for faculty without an uploaded photo.
 * Ensures 100% self-contained rendering with ZERO internet dependencies.
 *
 * @param string $name Faculty display name.
 * @return string Data URI of the SVG avatar.
 */
function cic_get_faculty_initials_avatar($name)
{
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
    $gradients = [
        ['#0f172a', '#1e3a8a'],
        ['#1e293b', '#2563eb'],
        ['#1e1b4b', '#3730a3'],
        ['#064e3b', '#0d9488'],
        ['#312e81', '#1d4ed8'],
    ];
    $c = $gradients[abs($hash) % count($gradients)];

    $svg =
        '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 400 400" width="400" height="400">' .
        '<defs>' .
        '<linearGradient id="grad" x1="0%" y1="0%" x2="100%" y2="100%">' .
        '<stop offset="0%" stop-color="' .
        $c[0] .
        '"/>' .
        '<stop offset="100%" stop-color="' .
        $c[1] .
        '"/>' .
        '</linearGradient>' .
        '</defs>' .
        '<rect width="400" height="400" fill="url(#grad)"/>' .
        '<circle cx="200" cy="200" r="160" fill="none" stroke="rgba(255,255,255,0.12)" stroke-width="2"/>' .
        '<path d="M200 80 L260 115 L200 150 L140 115 Z" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="2"/>' .
        '<path d="M165 130 L165 170 Q200 195 235 170 L235 130" fill="none" stroke="rgba(255,255,255,0.2)" stroke-width="2"/>' .
        '<text x="200" y="245" font-family="-apple-system, BlinkMacSystemFont, Segoe UI, Roboto, sans-serif" font-size="82" font-weight="700" fill="#ffffff" text-anchor="middle" letter-spacing="4">' .
        esc_html($initials) .
        '</text>' .
        '</svg>';

    return 'data:image/svg+xml;utf8,' . rawurlencode($svg);
}

/** Read the cover gallery, including profiles with a legacy single cover. */
function cic_faculty_cover_ids($user_id)
{
    $ids = get_user_meta($user_id, 'faculty_cover_images', true);
    if (!is_array($ids)) {
        $ids = [get_user_meta($user_id, 'faculty_cover_image', true)];
    }
    return array_values(
        array_unique(array_filter(array_map('absint', $ids), 'wp_attachment_is_image')),
    );
}

/**
 * Retrieve all faculty members from the WordPress database.
 * Queries all users assigned the 'faculty' role.
 *
 * @return array Array of formatted faculty member associative arrays.
 */
function cic_get_faculty_members()
{
    $faculty_list = array_map('cic_format_faculty_member', cic_get_faculty_users());

    // Sort by priority first (Head -> Professor -> Associate -> Assistant), then by Name.
    usort($faculty_list, static function ($left, $right) {
        return $left['priority'] <=> $right['priority'] ?: strcmp($left['name'], $right['name']);
    });
    return $faculty_list;
}

function cic_get_faculty_users()
{
    // A Head of School is faculty by definition. Include the saved head record
    // even if the account was not assigned the faculty role in WordPress.
    $args = [
        'role' => 'faculty',
        'orderby' => 'display_name',
        'order' => 'ASC',
    ];

    $users = get_users($args);
    $head_users = get_users([
        'meta_key' => 'designation',
        'meta_value' => 'Head of School',
        'fields' => 'all',
    ]);
    $users_by_id = [];
    foreach (array_merge($users, $head_users) as $user) {
        if ($user instanceof WP_User) {
            $users_by_id[$user->ID] = $user;
        }
    }
    return array_values($users_by_id);
}

function cic_faculty_research_area_choices()
{
    $areas = get_posts([
        'post_type' => 'cic_research_area',
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => 'title',
        'order' => 'ASC',
    ]);
    return wp_list_pluck($areas, 'post_title', 'ID');
}

function cic_faculty_legacy_research_areas($user_id)
{
    $areas = get_user_meta($user_id, 'research_areas', true);
    $erp_areas = get_user_meta($user_id, 'erp_research_areas', true);
    if (
        !get_user_meta($user_id, 'cic_manual_research_areas', true) &&
        is_array($erp_areas) &&
        $erp_areas
    ) {
        return $erp_areas;
    }
    return is_array($areas)
        ? $areas
        : array_filter(array_map('trim', explode(',', (string) $areas)));
}

/** Reject the entire submitted selection if any record is outside the published list. */
function cic_faculty_validate_research_area_ids($values, $choices)
{
    if (!is_array($values) || !$values) {
        return [];
    }
    $ids = [];
    foreach ($values as $value) {
        if (!is_string($value) || !ctype_digit($value) || !isset($choices[(int) $value])) {
            return [];
        }
        $ids[] = (int) $value;
    }
    return array_values(array_unique($ids));
}

/** Format a faculty user for the public directory and profile. */
function cic_format_faculty_member($user)
{
    $user_id = $user->ID;
    $name = $user->display_name ?: implode(' ', array_filter([
        $user->first_name,
        get_user_meta($user_id, 'cic_middle_name', true),
        $user->last_name,
    ], 'strlen'));
    if (empty($name)) {
        $name = $user->user_login;
    }

    $designation = trim((string) get_user_meta($user_id, 'designation', true));
    if (strcasecmp($designation, 'Faculty Member') === 0) {
        $designation = '';
    }

    $email = $user->user_email;
    $phone = get_user_meta($user_id, 'phone', true);
    $office = get_user_meta($user_id, 'office', true);
    $dept =
        get_user_meta($user_id, 'department', true) ?: 'G.S. Sanyal School of Telecommunication';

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
        ? array_values(
            array_intersect_key(
                cic_faculty_research_area_choices(),
                array_fill_keys($area_ids, true),
            ),
        )
        : cic_faculty_legacy_research_areas($user_id);

    $education = get_user_meta($user_id, 'education', true);
    $cover_urls = [];
    $cover_frames = [];
    $saved_cover_frames = (array) get_user_meta($user_id, 'faculty_cover_frames', true);
    foreach (cic_faculty_cover_ids($user_id) as $cover_id) {
        $url = wp_get_attachment_image_url($cover_id, 'full');
        if (!$url) {
            continue;
        }
        $cover_urls[] = $url;
        $cover_frames[$url] = $saved_cover_frames[$cover_id] ?? [];
    }
    $photo_frame = (array) get_user_meta($user_id, 'faculty_photo_frame', true);
    if (($photo_frame['image'] ?? null) !== (string) $raw_photo) {
        $photo_frame = [];
    }
    $social_links = get_user_meta($user_id, 'faculty_social_links', true);
    if (!is_array($social_links)) {
        $social_links = [];
    }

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

    return [
        'id' => $user_id,
        'username' => $user->user_login,
        'name' => $name,
        'designation' => $designation,
        'priority' => $prio,
        'email' => $email,
        'phone' => $phone,
        'office' => $office,
        'department' => $dept,
        'photo_url' => $photo_url,
        'bio' => $bio,
        'research_areas' => $research_areas,
        'research_area_ids' => is_array($area_ids) ? $area_ids : null,
        'education' => $education,

        'cover_urls' => $cover_urls,
        'cover_frames' => $cover_frames,
        'photo_frame' => $photo_frame['frame'] ?? [],
        'social_links' => $social_links,
        'research_statement' => cic_faculty_research_statement($user_id),
        'selected_publications' => array_filter(
            (array) get_user_meta($user_id, 'erp_selected_publications', true),
        ),
        'managed_publications' => function_exists('cic_faculty_publication_records')
            ? cic_faculty_publication_records($user_id)
            : [],
        'current_projects' => array_filter(
            (array) get_user_meta($user_id, 'erp_current_projects', true),
        ),
        'students' => cic_supervised_students($user_id, cic_faculty_imported_students($user_id)),
        'completed_projects' => array_filter(
            (array) get_user_meta($user_id, 'erp_completed_projects', true),
        ),
        'iitkgp_profile_url' => get_user_meta($user_id, 'iitkgp_profile_url', true),
        'website_url' => get_user_meta($user_id, 'website_url', true),
        'profile_url' => add_query_arg('member', $user_id, home_url('/faculty/')),
    ];
}

/** Return the institute students already saved for a public faculty profile. */
function cic_faculty_imported_students($user_id)
{
    $fetched_students = (array) get_user_meta($user_id, 'faculty_students', true);
    $has_erp_fetch = (bool) get_user_meta($user_id, 'erp_last_fetched', true);
    $students = [];
    foreach ($fetched_students as $student) {
        if (
            !is_array($student) ||
            (($student['source'] ?? '') !== 'erp' && !($has_erp_fetch && empty($student['source'])))
        ) {
            continue;
        }
        foreach (['name', 'research', 'thesis'] as $field) {
            $student[$field] = cic_erp_student_field($student[$field] ?? '');
        }
        if ($student['name'] !== '') {
            $students[] = $student;
        }
    }
    return $students;
}

/** The Users table's View action opens the custom faculty profile dashboard. */
add_filter(
    'user_row_actions',
    function ($actions, $user) {
        if (
            !($user instanceof WP_User) ||
            (!in_array('faculty', (array) $user->roles, true) &&
                cic_faculty_designation_key(get_user_meta($user->ID, 'designation', true)) !==
                    'head')
        ) {
            return $actions;
        }
        $profile_url = add_query_arg('member', $user->ID, home_url('/faculty/'));
        $actions['view'] = '<a href="' . esc_url($profile_url) . '">View</a>';
        return $actions;
    },
    10,
    2,
);

/**
 * Retrieve a single faculty member by ID or username/slug.
 *
 * @param int|string $id_or_slug Member user ID or login slug.
 * @return array|null Faculty array or null if not found.
 */
function cic_get_faculty_member($id_or_slug)
{
    $id_or_slug = (string) $id_or_slug;
    if (ctype_digit($id_or_slug) && (string) (int) $id_or_slug === $id_or_slug) {
        $user = get_user_by('id', (int) $id_or_slug);
        if ($user && cic_user_is_faculty_or_head($user)) {
            return cic_format_faculty_member($user);
        }
    }

    $user = get_user_by('login', $id_or_slug);
    return $user &&
        strcasecmp($user->user_login, $id_or_slug) === 0 &&
        cic_user_is_faculty_or_head($user)
        ? cic_format_faculty_member($user)
        : null;
}

/** The Head of School designation is sufficient for directory/profile inclusion. */
function cic_user_is_faculty_or_head($user)
{
    if (!($user instanceof WP_User)) {
        return false;
    }
    return in_array('faculty', (array) $user->roles, true) ||
        cic_faculty_designation_key(get_user_meta($user->ID, 'designation', true)) === 'head';
}

/** Map older free-text faculty titles to the profile's fixed choices. */
function cic_faculty_designation_key($designation)
{
    $title = strtolower(trim((string) $designation));
    if (strpos($title, 'head') !== false) {
        return 'head';
    }
    if (strpos($title, 'associate') !== false) {
        return 'associate';
    }
    if (strpos($title, 'assistant') !== false) {
        return 'assistant';
    }
    if (strpos($title, 'professor') !== false) {
        return 'professor';
    }
    return '';
}

function cic_faculty_designation_choices()
{
    return [
        'head' => 'Head of School',
        'professor' => 'Professor',
        'associate' => 'Associate Professor',
        'assistant' => 'Assistant Professor',
    ];
}

/** The Head of School appointment is managed separately from faculty ranks. */
function cic_editable_faculty_designations()
{
    $choices = cic_faculty_designation_choices();
    if (!cic_current_user_is_school_admin()) {
        unset($choices['head']);
    }
    return $choices;
}

function cic_faculty_designation_is_read_only($designation)
{
    return cic_faculty_designation_key($designation) === 'head' &&
        !cic_current_user_is_school_admin();
}

function cic_current_user_is_school_admin()
{
    return current_user_can('manage_options') &&
        in_array('administrator', (array) wp_get_current_user()->roles, true);
}
