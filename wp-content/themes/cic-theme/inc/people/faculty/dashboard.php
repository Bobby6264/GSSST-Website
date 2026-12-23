<?php
/** Management links for faculty, scoped to the signed-in account. */
if (!defined('ABSPATH')) {
    exit();
}

function cic_faculty_management_url()
{
    return admin_url('admin.php?page=cic-faculty-dashboard');
}

function cic_faculty_institute_sync_url()
{
    return admin_url('admin.php?page=cic-faculty-institute-sync');
}

function cic_is_faculty_manager($user)
{
    return $user instanceof WP_User &&
        in_array('faculty', $user->roles, true) &&
        !user_can($user, 'manage_options');
}

add_filter(
    'cic_login_role_redirect_url',
    function ($url, $user) {
        return cic_is_faculty_manager($user) ? cic_faculty_management_url() : $url;
    },
    10,
    2,
);

add_filter(
    'login_redirect',
    function ($url, $requested, $user) {
        return !$requested && cic_is_faculty_manager($user) ? cic_faculty_management_url() : $url;
    },
    10,
    3,
);

add_action('admin_menu', function () {
    if (!cic_is_faculty_manager(wp_get_current_user())) {
        return;
    }
    add_menu_page(
        'Faculty Dashboard',
        'Faculty Dashboard',
        'read',
        'cic-faculty-dashboard',
        'cic_render_faculty_dashboard',
        'dashicons-id',
        3,
    );
    $sync_screen = add_menu_page(
        'Institute Content Sync',
        'Institute Content Sync',
        'read',
        'cic-faculty-institute-sync',
        'cic_render_faculty_institute_sync',
        'dashicons-update',
        4,
    );
    add_action('load-' . $sync_screen, 'cic_load_faculty_institute_sync');
});

function cic_render_faculty_dashboard()
{
    $user = wp_get_current_user();
    if (!cic_is_faculty_manager($user)) {
        wp_die('This dashboard belongs to faculty accounts.', '', ['response' => 403]);
    }
    $profile_url = add_query_arg('member', $user->ID, home_url('/faculty/'));
    ?>
    <div class="wrap">
        <h1>Faculty Dashboard</h1>
        <p><?php echo esc_html($user->display_name); ?></p>
        <p>
            <a class="button button-primary" href="<?php echo esc_url(
                get_edit_profile_url($user->ID),
            ); ?>">Edit Profile</a>
            <a class="button" href="<?php echo esc_url($profile_url); ?>">View My Page</a>
            <a class="button" href="<?php echo esc_url(\GSSST\Review\url()); ?>">Academic Review</a>
            <a class="button" href="<?php echo esc_url(cic_job_creation_url()); ?>">Create job posting</a>
            <a class="button" href="<?php echo esc_url(
                cic_faculty_institute_sync_url(),
            ); ?>">Institute Content Sync</a>
            <a class="button" href="<?php echo esc_url(
                get_edit_profile_url($user->ID) . '#password',
            ); ?>">Change Password</a>
            <a class="button" href="<?php echo esc_url(
                cic_recovery_url(),
            ); ?>">Reset Password by Email</a>
        </p>
        <table class="widefat striped" style="max-width:760px">
            <thead><tr><th scope="col">Section</th><th scope="col">Manage</th></tr></thead>
            <tbody>
                <?php foreach (
                    [
                        'cic_project' => ['Projects', 'Project'],
                        'cic_course' => ['Teaching', 'Course'],
                        'cic_student' => ['Supervised Students', 'Student'],
                        'cic_publication' => ['Publications', 'Publication'],
                    ]
                    as $type => $labels
                ):

                    $object = get_post_type_object($type);
                    if (!$object || !current_user_can($object->cap->edit_posts)) {
                        continue;
                    }
                    ?>
                    <tr>
                        <th scope="row"><?php echo esc_html($labels[0]); ?></th>
                        <td>
                            <a class="button" href="<?php echo esc_url(
                                add_query_arg('post_type', $type, admin_url('edit.php')),
                            ); ?>">Manage <?php echo esc_html($labels[0]); ?></a>
                            <?php if (current_user_can($object->cap->create_posts)): ?>
                                <a class="button" href="<?php echo esc_url(
                                    add_query_arg('post_type', $type, admin_url('post-new.php')),
                                ); ?>">Add <?php echo esc_html($labels[1]); ?></a>
                                <?php if ($type === 'cic_student'): ?>
                                    <a class="button" href="<?php echo esc_url(
                                        add_query_arg(
                                            ['post_type' => $type, 'student_status' => 'alumni'],
                                            admin_url('post-new.php'),
                                        ),
                                    ); ?>">Add Alumni Student</a>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php
                endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php
}
