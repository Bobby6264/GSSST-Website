<?php
/**
 *
 * @package cic-theme
 */

get_header();

$member_query =
    isset($_GET['member']) && is_string($_GET['member'])
        ? sanitize_text_field(wp_unslash($_GET['member']))
        : '';
$single_member = !empty($member_query) ? cic_get_faculty_member($member_query) : null;

$poster_title = get_option('cic_faculty_banner_title', 'Faculty Directory');
$poster_subtitle = get_option(
    'cic_faculty_banner_subtitle',
    'Meet our distinguished faculty driving the future of Telecommunication at IIT KGP',
);
?>

<main id="main-content" class="faculty-page-wrapper<?php echo $single_member
    ? ' faculty-single-page'
    : ''; ?>">

<?php if ($single_member): ?>
    <?php require get_template_directory() . '/templates/people/faculty/profile.php'; ?>

<?php else:
    $faculty_list = cic_get_faculty_members();
    wp_enqueue_script('cic-faculty-tree');
    wp_enqueue_script('cic-faculty-script');
    ?>
    <!-- ====================================================================
         FACULTY DIRECTORY LISTING VIEW
         ==================================================================== -->
    <?php get_template_part('templates/shared/directory-hero', null, [
        'title' => $poster_title,
        'description_html' => wpautop(esc_html($poster_subtitle)),
    ]); ?>

    <div class="container faculty-directory-container">
        <?php $course_search_records = get_posts([
            'post_type' => 'cic_course',
            'post_status' => 'publish',
            'numberposts' => -1,
        ]); ?>
        
        <div class="faculty-controls-row">
            <div class="faculty-filter-tabs">
                <button type="button" class="filter-tab active" data-filter="all">
                    <?php esc_html_e(
                        'All Faculty',
                        'cic-theme',
                    ); ?> <span class="tab-count">(<?php echo count($faculty_list); ?>)</span>
                </button>
                <button type="button" class="filter-tab" data-filter="head">
                    <?php esc_html_e(
                        'Head of School',
                        'cic-theme',
                    ); ?> <span class="tab-count">(<?php echo count(
     array_filter($faculty_list, static function ($member) {
         return strpos(strtolower($member['designation']), 'head') !== false;
     }),
 ); ?>)</span>
                </button>
                <button type="button" class="filter-tab" data-filter="professor">
                    <?php esc_html_e('Professors', 'cic-theme'); ?>
                </button>
                <button type="button" class="filter-tab" data-filter="associate">
                    <?php esc_html_e('Associate Professors', 'cic-theme'); ?>
                </button>
                <button type="button" class="filter-tab" data-filter="assistant">
                    <?php esc_html_e('Assistant Professors', 'cic-theme'); ?>
                </button>
            </div>
            <div class="faculty-search-col">
                <div class="faculty-search-box">
                    <span class="search-icon"><i class="fas fa-search"></i></span>
                    <input type="search" id="facultySearchInput" class="faculty-search-input" placeholder="<?php esc_attr_e(
                        'Search faculty, students, projects, publications…',
                        'cic-theme',
                    ); ?>" aria-label="Search faculty profiles, students, projects, publications, courses and research" autocomplete="off">
                    <button type="button" id="facultySearchClear" class="search-clear-btn" style="display:none;" title="<?php esc_attr_e(
                        'Clear search',
                        'cic-theme',
                    ); ?>"><i class="fas fa-times"></i></button>
                </div>
            </div>
        </div>

        <!-- Faculty cards -->
        <div class="faculty-cards-grid" id="facultyCardsGrid">
            <?php if (!empty($faculty_list)): ?>
                <?php foreach ($faculty_list as $member):

                    $role_tags = [];
                    $desig_lower = strtolower($member['designation']);
                    if (strpos($desig_lower, 'head') !== false) {
                        $role_tags[] = 'head';
                    }
                    if (strpos($desig_lower, 'associate') !== false) {
                        $role_tags[] = 'associate';
                    } elseif (strpos($desig_lower, 'assistant') !== false) {
                        $role_tags[] = 'assistant';
                    } elseif (
                        strpos($desig_lower, 'professor') !== false ||
                        in_array('head', $role_tags, true)
                    ) {
                        $role_tags[] = 'professor';
                    }
                    if (!$role_tags) {
                        $role_tags[] = 'other';
                    }
                    $search_content = [
                        $member['name'],
                        $member['designation'],
                        $member['email'],
                        $member['phone'],
                        $member['office'],
                        $member['bio'],
                        $member['education'],
                        $member['research_statement'],
                        implode(' ', (array) $member['research_areas']),
                        implode(' ', (array) $member['selected_publications']),
                        implode(' ', (array) $member['current_projects']),
                        implode(' ', (array) ($member['completed_projects'] ?? [])),
                    ];
                    foreach (
                        (array) ($member['managed_publications'] ?? [])
                        as $publication_record
                    ) {
                        $publication_data = (array) get_post_meta(
                            $publication_record->ID,
                            'cic_record',
                            true,
                        );
                        $search_content[] = implode(' ', [
                            $publication_record->post_title,
                            $publication_data['venue'] ?? '',
                            $publication_data['year'] ?? '',
                            $publication_data['doi'] ?? '',
                        ]);
                    }
                    foreach ((array) ($member['students'] ?? []) as $student) {
                        if (is_array($student)) {
                            $search_content[] = implode(
                                ' ',
                                array_intersect_key(
                                    $student,
                                    array_flip(['name', 'programme', 'research', 'thesis', 'year']),
                                ),
                            );
                        }
                    }
                    foreach (cic_faculty_project_records($member['id']) as $project_record) {
                        $project_data = (array) get_post_meta(
                            $project_record->ID,
                            'cic_record',
                            true,
                        );
                        $search_content[] = implode(' ', [
                            $project_record->post_title,
                            get_the_excerpt($project_record),
                            $project_data['sponsor'] ?? '',
                            $project_data['code'] ?? '',
                        ]);
                    }
                    foreach ($course_search_records as $course_record) {
                        $course_data = (array) get_post_meta(
                            $course_record->ID,
                            'cic_record',
                            true,
                        );
                        if (
                            (int) $course_record->post_author === (int) $member['id'] ||
                            strcasecmp(
                                trim((string) ($course_data['lead'] ?? '')),
                                trim($member['name']),
                            ) === 0
                        ) {
                            $search_content[] = implode(' ', [
                                $course_record->post_title,
                                $course_record->post_excerpt,
                                $course_data['code'] ?? '',
                            ]);
                        }
                    }
                    $search_keywords = strtolower(
                        implode(' ', array_filter(array_map('strval', $search_content))),
                    );
                    ?>
                    <article class="faculty-card<?php echo in_array('head', $role_tags, true)
                        ? ' faculty-card-head'
                        : ''; ?>" data-role="<?php echo esc_attr(
    implode(' ', $role_tags),
); ?>" data-search="<?php echo esc_attr($search_keywords); ?>">
                        
                        <!-- Top Image -->
                        <div class="faculty-card-photo-wrapper">
                            <?php echo cic_render_faculty_photo($member, 'faculty-card-photo'); ?>
                        </div>

                        <!-- Card Body -->
                        <div class="faculty-card-body">
                            <?php if ($member['designation'] !== ''): ?>
                                <div class="faculty-card-designation"><?php echo esc_html(
                                    $member['designation'],
                                ); ?></div>
                            <?php endif; ?>
                            <h3 class="faculty-card-name">
                                <?php echo esc_html($member['name']); ?>
                            </h3>
                            <?php if (!empty($member['research_areas'])): ?>
                                <p class="faculty-card-research"><?php echo esc_html(
                                    implode(', ', $member['research_areas']),
                                ); ?></p>
                            <?php endif; ?>

                            <a class="faculty-card-profile-link" href="<?php echo esc_url(
                                $member['profile_url'],
                            ); ?>">View profile<span class="screen-reader-text">: <?php echo esc_html(
    $member['name'],
); ?></span></a>
                        </div>

                    </article>
                <?php
                endforeach; ?>
            <?php else: ?>
                <div class="faculty-empty-state">
                    <i class="fas fa-user-graduate empty-icon"></i>
                    <p><?php esc_html_e(
                        'No faculty members found. Assign the "faculty" role to users in the WordPress admin panel to display them here.',
                        'cic-theme',
                    ); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- No search results notification -->
        <div id="facultyNoResults" class="faculty-no-results" style="display:none;">
            <i class="fas fa-search-minus no-results-icon"></i>
            <h3><?php esc_html_e('No matching faculty found', 'cic-theme'); ?></h3>
            <p><?php esc_html_e(
                'Try searching with a different name or clear your search term.',
                'cic-theme',
            ); ?></p>
            <button type="button" id="facultyResetFiltersBtn" class="btn btn-hero-secondary" style="padding: 8px 18px; font-size: 13px;">
                <?php esc_html_e('Reset Search & Filters', 'cic-theme'); ?>
            </button>
        </div>

    </div>

<?php endif; ?>

</main>

<?php get_footer(); ?>
