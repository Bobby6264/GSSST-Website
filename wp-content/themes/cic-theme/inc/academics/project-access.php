<?php
/** Project ownership is enforced by WordPress post-author capabilities, including REST. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_install_project_permissions()
{
    if (get_option('cic_academic_record_permissions_v3')) {
        return;
    }
    $faculty = get_role('faculty');
    $admin = get_role('administrator');
    if (!$faculty || !$admin) {
        return;
    }
    $own = [
        'edit_cic_courses',
        'edit_published_cic_courses',
        'publish_cic_courses',
        'delete_cic_courses',
        'delete_published_cic_courses',
    ];
    $all = array_merge($own, [
        'edit_others_cic_courses',
        'delete_others_cic_courses',
        'read_private_cic_courses',
        'edit_private_cic_courses',
        'delete_private_cic_courses',
    ]);
    foreach ($own as $capability) {
        $faculty->add_cap($capability);
    }
    foreach ($all as $capability) {
        $admin->add_cap($capability);
    }
    update_option('cic_academic_record_permissions_v3', 1);
    if (get_option('cic_academic_record_permissions_v2')) {
        return;
    }
    foreach (
        ['cic_project' => 'cic_projects', 'cic_publication' => 'cic_publications']
        as $singular => $plural
    ) {
        $own = [
            'edit_' . $plural,
            'edit_published_' . $plural,
            'publish_' . $plural,
            'delete_' . $plural,
            'delete_published_' . $plural,
        ];
        $all = array_merge($own, [
            'edit_others_' . $plural,
            'delete_others_' . $plural,
            'read_private_' . $plural,
            'edit_private_' . $plural,
            'delete_private_' . $plural,
        ]);
        foreach ($own as $capability) {
            $faculty->add_cap($capability);
        }
        foreach ($all as $capability) {
            $admin->add_cap($capability);
        }
    }
    update_option('cic_academic_record_permissions_v2', 1);
}
// Install scoped project/publication capabilities without granting page or user-editing rights.
add_action('init', 'cic_install_project_permissions', 20);
add_filter('query_vars', function ($vars) {
    $vars[] = 'cic_faculty_id';
    return $vars;
});

add_action('pre_get_posts', function ($query) {
    if (
        !is_admin() ||
        !$query->is_main_query() ||
        !in_array($query->get('post_type'), ['cic_project', 'cic_publication'], true)
    ) {
        return;
    }
    $post_type = $query->get('post_type');
    $plural = $post_type === 'cic_project' ? 'cic_projects' : 'cic_publications';
    $requested_faculty_id = absint($query->get('cic_faculty_id') ?: $_GET['cic_faculty_id'] ?? 0);
    if (
        $requested_faculty_id &&
        !current_user_can('edit_user', $requested_faculty_id) &&
        $requested_faculty_id !== get_current_user_id()
    ) {
        $requested_faculty_id = 0;
    }
    if (!$requested_faculty_id && current_user_can('edit_others_' . $plural)) {
        return;
    }
    $user_id = $requested_faculty_id ?: get_current_user_id();
    $posts = get_posts([
        'post_type' => $post_type,
        'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
        'numberposts' => -1,
        'fields' => 'ids',
        'suppress_filters' => true,
    ]);
    $editable_ids = [];
    foreach ($posts as $project_id) {
        $contributors = array_map(
            'absint',
            (array) get_post_meta($project_id, $post_type . '_contributors', true),
        );
        if (
            (int) get_post_field('post_author', $project_id) === $user_id ||
            in_array($user_id, $contributors, true)
        ) {
            $editable_ids[] = absint($project_id);
        }
    }
    $query->set('post__in', $editable_ids ?: [0]);
});
// A conventional editor exposes description, status and media together without iframe issues.
add_filter(
    'use_block_editor_for_post_type',
    function ($use, $type) {
        return in_array($type, ['cic_project', 'cic_publication'], true) ? false : $use;
    },
    10,
    2,
);

function cic_faculty_project_records($faculty_id)
{
    return cic_faculty_academic_records($faculty_id, 'cic_project');
}

function cic_faculty_publication_records($faculty_id)
{
    return cic_faculty_academic_records($faculty_id, 'cic_publication');
}

function cic_faculty_academic_records($faculty_id, $post_type)
{
    $faculty_id = absint($faculty_id);
    $posts = get_posts([
        'post_type' => $post_type,
        'post_status' => 'publish',
        'numberposts' => -1,
        'orderby' => 'date',
        'order' => 'DESC',
    ]);
    return array_values(
        array_filter($posts, static function ($post) use ($faculty_id) {
            $post_type = $post->post_type;
            $contributors = array_map(
                'absint',
                (array) get_post_meta($post->ID, $post_type . '_contributors', true),
            );
            return ((int) $post->post_author === $faculty_id ||
                in_array($faculty_id, $contributors, true)) &&
                cic_user_can_access_project($post->ID);
        }),
    );
}

function cic_user_can_access_project($project_id, $user_id = null)
{
    $project = get_post($project_id);
    if (!$project || !in_array($project->post_type, ['cic_project', 'cic_publication'], true)) {
        return false;
    }
    $prefix = $project->post_type;
    $visibility = get_post_meta($project->ID, $prefix . '_visibility', true) ?: 'public';
    if ($visibility === 'public') {
        return true;
    }
    $user_id = $user_id === null ? get_current_user_id() : absint($user_id);
    if (!$user_id) {
        return false;
    }
    if (user_can($user_id, 'manage_options') || (int) $project->post_author === $user_id) {
        return true;
    }
    if ($visibility === 'users') {
        return true;
    }
    $contributors = array_map(
        'absint',
        (array) get_post_meta($project->ID, $prefix . '_contributors', true),
    );
    $viewers = array_map('absint', (array) get_post_meta($project->ID, $prefix . '_viewers', true));
    return in_array($user_id, $contributors, true) || in_array($user_id, $viewers, true);
}

function cic_project_visible_ids_for_user($user_id = null, $post_type = 'cic_project')
{
    static $visible_by_user = [];
    $cache_user_id = $user_id === null ? get_current_user_id() : absint($user_id);
    $cache_key = (string) $cache_user_id;
    $cache_key .= ':' . $post_type;
    if (isset($visible_by_user[$cache_key])) {
        return $visible_by_user[$cache_key];
    }
    $posts = get_posts([
        'post_type' => $post_type,
        'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
        'numberposts' => -1,
        'fields' => 'ids',
        'no_found_rows' => true,
    ]);
    $visible = array_values(
        array_filter(array_map('absint', $posts), static function ($project_id) use (
            $cache_user_id,
        ) {
            return cic_user_can_access_project($project_id, $cache_user_id);
        }),
    );
    $visible_by_user[$cache_key] = $visible ?: [0];
    return $visible_by_user[$cache_key];
}

// Contributors can edit only the project/publication for which they were assigned.
add_filter(
    'map_meta_cap',
    function ($caps, $cap, $user_id, $args) {
        if (
            empty($args[0]) ||
            !in_array(get_post_type($args[0]), ['cic_project', 'cic_publication'], true)
        ) {
            return $caps;
        }
        $project_id = absint($args[0]);
        $prefix = get_post_type($project_id);
        if (
            $cap === 'read_post' &&
            (get_post_meta($project_id, $prefix . '_visibility', true) ?: 'public') !== 'public' &&
            !cic_user_can_access_project($project_id, $user_id)
        ) {
            return ['do_not_allow'];
        }
        if ($cap !== 'edit_post') {
            return $caps;
        }
        $contributors = array_map(
            'absint',
            (array) get_post_meta($project_id, $prefix . '_contributors', true),
        );
        if (
            in_array(absint($user_id), $contributors, true) &&
            !user_can($user_id, 'manage_options')
        ) {
            return ['cic_edit_collaborative_record_' . $project_id];
        }
        return $caps;
    },
    10,
    4,
);
add_filter(
    'user_has_cap',
    function ($allcaps, $caps, $args, $user) {
        static $checking_collaborator_list = false;
        foreach ($caps as $required) {
            if (!preg_match('/^cic_edit_collaborative_record_(\d+)$/', $required, $match)) {
                continue;
            }
            $project_id = absint($match[1]);
            $post_type = get_post_type($project_id);
            if (!in_array($post_type, ['cic_project', 'cic_publication'], true)) {
                continue;
            }
            $contributors = array_map(
                'absint',
                (array) get_post_meta($project_id, $post_type . '_contributors', true),
            );
            if (in_array((int) $user->ID, $contributors, true)) {
                $allcaps[$required] = true;
            }
        }
        // Contributors who are not faculty may open their scoped project/publication
        // lists, but this does not grant them permission to create new records.
        $admin_script = basename((string) ($_SERVER['PHP_SELF'] ?? ''));
        $requested_type =
            isset($_GET['post_type']) && is_string($_GET['post_type'])
                ? sanitize_key(wp_unslash($_GET['post_type']))
                : '';
        if (
            is_admin() &&
            !$checking_collaborator_list &&
            $admin_script === 'edit.php' &&
            isset($user->ID)
        ) {
            $types = ['cic_project' => 'cic_projects', 'cic_publication' => 'cic_publications'];
            if (isset($types[$requested_type])) {
                $checking_collaborator_list = true;
                $records = get_posts([
                    'post_type' => $requested_type,
                    'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
                    'numberposts' => -1,
                    'fields' => 'ids',
                    'suppress_filters' => true,
                ]);
                foreach ($records as $record_id) {
                    $contributors = array_map(
                        'absint',
                        (array) get_post_meta($record_id, $requested_type . '_contributors', true),
                    );
                    if (in_array((int) $user->ID, $contributors, true)) {
                        $allcaps['edit_' . $types[$requested_type]] = true;
                        break;
                    }
                }
                $checking_collaborator_list = false;
            }
        }
        return $allcaps;
    },
    10,
    4,
);

// Remove private projects from every frontend query, including generic search,
// widgets, feeds and third-party loops that query this public post type.
add_filter(
    'posts_where',
    function ($where, $query) {
        static $resolving_visible_ids = false;
        global $wpdb;
        if (is_admin() || $resolving_visible_ids) {
            return $where;
        }
        $resolving_visible_ids = true;
        $visible_ids = array_merge(
            cic_project_visible_ids_for_user(null, 'cic_project'),
            cic_project_visible_ids_for_user(null, 'cic_publication'),
        );
        $resolving_visible_ids = false;
        $where .=
            ' AND (' .
            $wpdb->posts .
            ".post_type NOT IN ('cic_project','cic_publication') OR " .
            $wpdb->posts .
            '.ID IN (' .
            implode(',', array_map('absint', $visible_ids)) .
            '))';
        return $where;
    },
    10,
    2,
);
foreach (['cic_project', 'cic_publication'] as $public_record_type) {
    add_filter('rest_' . $public_record_type . '_query', function ($args) use (
        $public_record_type,
    ) {
        $args['post__in'] = cic_project_visible_ids_for_user(null, $public_record_type);
        return $args;
    });
}
add_filter(
    'wp_sitemaps_posts_query_args',
    function ($args, $post_type) {
        if (in_array($post_type, ['cic_project', 'cic_publication'], true)) {
            $args['post__in'] = cic_project_visible_ids_for_user(0, $post_type);
        }
        return $args;
    },
    10,
    2,
);
add_action('template_redirect', function () {
    if (!is_singular(['cic_project', 'cic_publication'])) {
        return;
    }
    $post_type = get_post_type(get_queried_object_id());
    if (get_post_meta(get_queried_object_id(), $post_type . '_visibility', true) === 'private') {
        nocache_headers();
    }
    if (!cic_user_can_access_project(get_queried_object_id())) {
        global $wp_query;
        $wp_query->set_404();
        status_header(404);
        nocache_headers();
        include get_404_template();
        exit();
    }
});
function cic_render_faculty_record_controls($user)
{
    if (!($user instanceof WP_User) || !current_user_can('edit_user', $user->ID)) {
        return;
    }
    $is_faculty = in_array('faculty', (array) $user->roles, true);
    $record_types = ['cic_project' => 'cic_projects', 'cic_publication' => 'cic_publications'];
    $has_assigned_records = false;
    foreach ($record_types as $post_type => $plural) {
        $records = get_posts([
            'post_type' => $post_type,
            'post_status' => ['publish', 'draft', 'pending', 'private', 'future'],
            'numberposts' => -1,
            'fields' => 'ids',
            'suppress_filters' => true,
        ]);
        foreach ($records as $record_id) {
            $contributors = array_map(
                'absint',
                (array) get_post_meta($record_id, $post_type . '_contributors', true),
            );
            if (in_array((int) $user->ID, $contributors, true)) {
                $has_assigned_records = true;
                break 2;
            }
        }
    }
    if (!$is_faculty && !$has_assigned_records) {
        return;
    }
    $can_add =
        $is_faculty &&
        (current_user_can('manage_options') ||
            current_user_can('edit_cic_projects') ||
            current_user_can('edit_cic_publications'));
    $faculty_id = absint($user->ID);
    echo '<div class="cic-faculty-record-controls"><h2>Projects and Publications</h2><p>' .
        ($is_faculty
            ? 'Add and manage this faculty member’s records here.'
            : 'Manage records for which this account is a contributor.') .
        ' Visibility controls determine who can view each record. Administrators always have full access.</p><p>';
    if ($can_add) {
        echo '<a class="button button-primary" href="' .
            esc_url(
                add_query_arg(
                    ['post_type' => 'cic_project', 'cic_faculty_owner' => $faculty_id],
                    admin_url('post-new.php'),
                ),
            ) .
            '">Add Project</a> ';
    }
    echo '<a class="button" href="' .
        esc_url(
            add_query_arg(
                ['post_type' => 'cic_project', 'cic_faculty_id' => $faculty_id],
                admin_url('edit.php'),
            ),
        ) .
        '">Manage Projects</a> ';
    if ($can_add) {
        echo '<a class="button button-primary" href="' .
            esc_url(
                add_query_arg(
                    ['post_type' => 'cic_publication', 'cic_faculty_owner' => $faculty_id],
                    admin_url('post-new.php'),
                ),
            ) .
            '">Add Publication</a> ';
    }
    echo '<a class="button" href="' .
        esc_url(
            add_query_arg(
                ['post_type' => 'cic_publication', 'cic_faculty_id' => $faculty_id],
                admin_url('edit.php'),
            ),
        ) .
        '">Manage Publications</a></p></div>';
}
add_action('show_user_profile', 'cic_render_faculty_record_controls', 30);
add_action('edit_user_profile', 'cic_render_faculty_record_controls', 30);
add_filter('document_title_parts', function ($parts) {
    if (is_singular('cic_project')) {
        $parts['title'] = cic_project_title(get_the_title(get_queried_object_id()));
    }
    return $parts;
});
