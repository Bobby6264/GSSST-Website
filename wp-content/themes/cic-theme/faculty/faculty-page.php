<?php
/**
 * Template Name: Faculty Directory & Profile
 *
 * @package cic-theme
 */

get_header();

$member_query  = isset($_GET['member']) ? sanitize_text_field(wp_unslash($_GET['member'])) : '';
$single_member = !empty($member_query) ? cic_get_faculty_member($member_query) : null;
$faculty_list  = cic_get_faculty_members();

$poster_bg       = get_option('cic_faculty_banner_img', get_template_directory_uri() . '/assets/images/hero-bg.jpg');
$poster_title    = get_option('cic_faculty_banner_title', 'Faculty Directory');
$poster_subtitle = get_option('cic_faculty_banner_subtitle', 'Meet our distinguished faculty driving the future of Telecommunication at IIT KGP');
$dir_main_title  = get_option('cic_faculty_dir_title', 'Faculty Directory');
$dir_main_desc   = get_option('cic_faculty_dir_desc', 'Meet the academics driving excellence at our school.');
?>

<main id="main-content" class="faculty-page-wrapper<?php echo $single_member ? ' faculty-single-page' : ''; ?>">

<?php if ($single_member) : ?>
    <?php require get_template_directory() . '/faculty/faculty-profile.php'; ?>

<?php else : ?>
    <!-- ====================================================================
         FACULTY DIRECTORY LISTING VIEW
         ==================================================================== -->
    <?php get_template_part('template-parts/directory-hero', null, array(
        'title' => $poster_title,
        'description_html' => wpautop(esc_html($poster_subtitle)),
    )); ?>

    <div class="container faculty-directory-container">
        
        <div class="faculty-controls-row">
            <div class="faculty-filter-tabs">
                <button type="button" class="filter-tab active" data-filter="all">
                    <?php esc_html_e('All Faculty', 'cic-theme'); ?> <span class="tab-count">(<?php echo count($faculty_list); ?>)</span>
                </button>
                <button type="button" class="filter-tab" data-filter="head">
                    <?php esc_html_e('Head of School', 'cic-theme'); ?>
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
                    <input type="search" id="facultySearchInput" class="faculty-search-input" placeholder="<?php esc_attr_e('Search faculty by name or research…', 'cic-theme'); ?>" aria-label="Search faculty by name or research area" autocomplete="off">
                    <button type="button" id="facultySearchClear" class="search-clear-btn" style="display:none;" title="<?php esc_attr_e('Clear search', 'cic-theme'); ?>"><i class="fas fa-times"></i></button>
                </div>
            </div>
        </div>

        <!-- Faculty cards -->
        <div class="faculty-cards-grid" id="facultyCardsGrid">
            <?php if (!empty($faculty_list)) : ?>
                <?php foreach ($faculty_list as $member) : 
                    $role_tag = 'other';
                    $desig_lower = strtolower($member['designation']);
                    if (strpos($desig_lower, 'head') !== false) {
                        $role_tag = 'head';
                    } elseif (strpos($desig_lower, 'associate') !== false) {
                        $role_tag = 'associate';
                    } elseif (strpos($desig_lower, 'assistant') !== false) {
                        $role_tag = 'assistant';
                    } elseif (strpos($desig_lower, 'professor') !== false) {
                        $role_tag = 'professor';
                    }
                    $search_keywords = strtolower($member['name'] . ' ' . $member['designation'] . ' ' . implode(' ', $member['research_areas']) . ' ' . $member['email']);
                ?>
                    <article class="faculty-card<?php echo $role_tag === 'head' ? ' faculty-card-head' : ''; ?>" data-role="<?php echo esc_attr($role_tag); ?>" data-search="<?php echo esc_attr($search_keywords); ?>">
                        
                        <!-- Top Image -->
                        <div class="faculty-card-photo-wrapper">
                            <?php echo cic_render_faculty_photo($member, 'faculty-card-photo'); ?>
                        </div>

                        <!-- Card Body -->
                        <div class="faculty-card-body">
                            <div class="faculty-card-designation"><?php echo esc_html($member['designation']); ?></div>
                            <h3 class="faculty-card-name">
                                <?php echo esc_html($member['name']); ?>
                            </h3>
                            <?php if (!empty($member['research_areas'])) : ?>
                                <p class="faculty-card-research"><?php echo esc_html(implode(', ', $member['research_areas'])); ?></p>
                            <?php endif; ?>

                            <a class="faculty-card-profile-link" href="<?php echo esc_url($member['profile_url']); ?>">View profile<span class="screen-reader-text">: <?php echo esc_html($member['name']); ?></span></a>
                        </div>

                    </article>
                <?php endforeach; ?>
            <?php else : ?>
                <div class="faculty-empty-state">
                    <i class="fas fa-user-graduate empty-icon"></i>
                    <p><?php esc_html_e('No faculty members found. Assign the "faculty" role to users in the WordPress admin panel to display them here.', 'cic-theme'); ?></p>
                </div>
            <?php endif; ?>
        </div>

        <!-- No search results notification -->
        <div id="facultyNoResults" class="faculty-no-results" style="display:none;">
            <i class="fas fa-search-minus no-results-icon"></i>
            <h3><?php esc_html_e('No matching faculty found', 'cic-theme'); ?></h3>
            <p><?php esc_html_e('Try searching with a different name or clear your search term.', 'cic-theme'); ?></p>
            <button type="button" id="facultyResetFiltersBtn" class="btn btn-hero-secondary" style="padding: 8px 18px; font-size: 13px;">
                <?php esc_html_e('Reset Search & Filters', 'cic-theme'); ?>
            </button>
        </div>

    </div>

<?php endif; ?>

</main>

<?php get_footer(); ?>
