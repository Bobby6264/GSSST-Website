<?php
/** Project ownership is enforced by WordPress post-author capabilities, including REST. */
if (!defined('ABSPATH')) exit;

function cic_install_project_permissions() {
    if (get_option('cic_project_permissions_v1')) return;
    $own = array('edit_cic_projects', 'edit_published_cic_projects', 'publish_cic_projects', 'delete_cic_projects', 'delete_published_cic_projects');
    $all = array_merge($own, array('edit_others_cic_projects', 'delete_others_cic_projects', 'read_private_cic_projects', 'edit_private_cic_projects', 'delete_private_cic_projects'));
    $faculty = get_role('faculty');
    $admin = get_role('administrator');
    if (!$faculty || !$admin) return;
    foreach ($own as $capability) $faculty->add_cap($capability);
    foreach ($all as $capability) $admin->add_cap($capability);
    update_option('cic_project_permissions_v1', 1);
}
// Install only the scoped project capabilities once; do not grant page or user-editing rights.
add_action('init', 'cic_install_project_permissions', 20);

add_action('pre_get_posts', function ($query) {
    if (!is_admin() || !$query->is_main_query() || $query->get('post_type') !== 'cic_project' || current_user_can('edit_others_cic_projects')) return;
    $query->set('author', get_current_user_id());
});
// A conventional editor exposes description, status and media together without iframe issues.
add_filter('use_block_editor_for_post_type', function ($use, $type) { return $type === 'cic_project' ? false : $use; }, 10, 2);

function cic_faculty_project_records($faculty_id) {
    return get_posts(array('post_type' => 'cic_project', 'post_status' => 'publish', 'author' => absint($faculty_id), 'numberposts' => -1));
}
add_action('show_user_profile', function ($user) {
    if (!in_array('faculty', (array) $user->roles, true) || !current_user_can('edit_cic_projects')) return;
    echo '<h2>Research projects</h2><p>Create and manage your own project pages, descriptions, images and ongoing/completed status.</p><p><a class="button" href="' . esc_url(admin_url('edit.php?post_type=cic_project')) . '">My projects</a> <a class="button" href="' . esc_url(admin_url('post-new.php?post_type=cic_project')) . '">Add project</a></p>';
});
add_action('wp_enqueue_scripts', function () {
    if (!is_singular('cic_project')) return;
    wp_enqueue_style('cic-department-content', get_template_directory_uri() . '/assets/css/department-content.css', array('cic-main-style'), filemtime(get_template_directory() . '/assets/css/department-content.css'));
});
