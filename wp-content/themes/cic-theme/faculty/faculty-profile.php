<?php
/** Faculty dashboard and filtered project, student and teaching views. */
if (!defined('ABSPATH')) exit;
$member = $single_member;
$view = isset($_GET['view']) && is_string($_GET['view']) ? sanitize_key(wp_unslash($_GET['view'])) : 'dashboard';
if (!in_array($view, array('dashboard', 'projects', 'students', 'teaching'), true)) $view = 'dashboard';
$profile_url = $member['profile_url'];
$view_url = static function ($target) use ($profile_url) { return add_query_arg(array('view' => $target), $profile_url); };
$dashboard_url = $view_url('dashboard');
$dashboard_section_url = static function ($section) use ($dashboard_url) { return $dashboard_url . '#faculty-' . sanitize_html_class($section); };
$projects = array();
$project_titles = array();
$normalize_title = static function ($title) { return strtolower(trim(preg_replace('/\s+/', ' ', $title))); };
foreach (cic_faculty_project_records($member['id']) as $record) {
    $data = (array) get_post_meta($record->ID, 'cic_record', true);
    $project_titles[] = $normalize_title($record->post_title);
    $projects[] = array('id' => $record->ID, 'title' => $record->post_title, 'url' => get_permalink($record), 'sponsor' => $data['sponsor'] ?? '', 'status' => ($data['status'] ?? 'current') === 'completed' ? 'Completed' : 'Ongoing', 'description' => get_the_excerpt($record));
}
foreach ((array) $member['current_projects'] as $title) {
    if (!trim($title) || in_array($normalize_title($title), $project_titles, true)) continue;
    $project_titles[] = $normalize_title($title);
    $projects[] = array('title' => $title, 'url' => '', 'sponsor' => '', 'status' => 'Ongoing', 'description' => '');
}
foreach ((array) ($member['completed_projects'] ?? array()) as $title) {
    if (!trim($title) || in_array($normalize_title($title), $project_titles, true)) continue;
    $project_titles[] = $normalize_title($title);
    $projects[] = array('title' => $title, 'url' => '', 'sponsor' => '', 'status' => 'Completed', 'description' => '');
}
$students = array();
foreach ((array) ($member['students'] ?? array()) as $student) {
    if (!is_array($student) || empty($student['name'])) continue;
    $raw_type = strtolower((string) ($student['programme'] ?? ''));
    if (preg_match('/ph\.?\s*d|doctoral|research scholar/', $raw_type)) $type = 'PhD';
    elseif (preg_match('/m\.?\s*tech|master of technology/', $raw_type)) $type = 'MTech';
    elseif (preg_match('/\bm\.?\s*s\.?\b|master of science/', $raw_type)) $type = 'MS';
    elseif (preg_match('/b\.?\s*tech|bachelor of technology/', $raw_type)) $type = 'BTech';
    elseif (preg_match('/\bb\.?\s*s\.?\b|bachelor of science/', $raw_type)) $type = 'BS';
    elseif (strpos($raw_type, 'dual') !== false) $type = 'Dual Degree';
    else $type = 'Other';
    $student['display_type'] = $type;
    $students[] = $student;
}
$student_types = array('PhD' => 'Ph.D.', 'MTech' => 'M.Tech', 'MS' => 'MS', 'BTech' => 'B.Tech', 'BS' => 'BS', 'Dual Degree' => 'Dual Degree', 'Other' => 'Other');
$courses = get_posts(array('post_type' => 'cic_course', 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC'));
$courses = array_values(array_filter($courses, static function ($course) use ($member) {
    $data = (array) get_post_meta($course->ID, 'cic_record', true);
    return (int) $course->post_author === (int) $member['id'] || strcasecmp(trim((string) ($data['lead'] ?? '')), trim($member['name'])) === 0;
}));
$record_page = max(1, absint($_GET['record_page'] ?? 1));
$record_page_size = 20;
$view_records = $view === 'students' ? $students : ($view === 'projects' ? $projects : ($view === 'teaching' ? $courses : array()));
$record_page_count = max(1, (int) ceil(count($view_records) / $record_page_size));
$record_page = min($record_page, $record_page_count);
$record_offset = ($record_page - 1) * $record_page_size;
$students_page = array_slice($students, $record_offset, $record_page_size);
$projects_page = array_slice($projects, $record_offset, $record_page_size);
$courses_page = $courses;
$render_record_pagination = static function () use ($record_page, $record_page_count, $view, $view_url) {
    if ($record_page_count <= 1) return;
    $url_for = static function ($page) use ($view, $view_url) { return add_query_arg('record_page', $page, $view_url($view)); };
    echo '<nav class="faculty-record-pagination" aria-label="' . esc_attr(ucfirst($view) . ' pages') . '">';
    if ($record_page > 1) echo '<a class="faculty-record-page-step" href="' . esc_url($url_for($record_page - 1)) . '">← Previous</a>';
    $start = max(1, $record_page - 2);
    $end = min($record_page_count, $record_page + 2);
    if ($start > 1) echo '<a href="' . esc_url($url_for(1)) . '">1</a><span aria-hidden="true">…</span>';
    for ($page_number = $start; $page_number <= $end; $page_number++) {
        if ($page_number === $record_page) echo '<span class="is-current" aria-current="page">' . $page_number . '</span>';
        else echo '<a href="' . esc_url($url_for($page_number)) . '">' . $page_number . '</a>';
    }
    if ($end < $record_page_count) echo '<span aria-hidden="true">…</span><a href="' . esc_url($url_for($record_page_count)) . '">' . $record_page_count . '</a>';
    if ($record_page < $record_page_count) echo '<a class="faculty-record-page-step" href="' . esc_url($url_for($record_page + 1)) . '">Next →</a>';
    echo '</nav>';
};
$publications = array_map(static function ($title) { return array('title' => $title, 'url' => '', 'details' => ''); }, array_values(array_filter((array) $member['selected_publications'])));
foreach ((array) ($member['managed_publications'] ?? array()) as $publication) {
    $publication_data = (array) get_post_meta($publication->ID, 'cic_record', true);
    $details = array_filter(array($publication_data['venue'] ?? '', $publication_data['year'] ?? '', $publication_data['doi'] ?? ''));
    $publications[] = array('title' => $publication->post_title, 'url' => get_permalink($publication), 'details' => implode(' · ', $details), 'id' => $publication->ID);
}
?>
<div class="faculty-detail">
    <section class="faculty-detail-hero">
        <?php if (!empty($member['cover_urls'])) : ?><div class="faculty-detail-covers" aria-hidden="true"><?php foreach ($member['cover_urls'] as $index => $url) : ?><img src="<?php echo esc_url($url); ?>" alt="" <?php if ($index) echo 'hidden'; ?>><?php endforeach; ?></div><?php endif; ?>
        <div class="faculty-detail-wrap"><h1><?php echo esc_html($member['name']); ?></h1><p class="faculty-detail-role"><?php echo esc_html($member['designation']); ?></p><a class="faculty-directory-back" href="<?php echo esc_url(home_url('/faculty/')); ?>">← All faculty</a></div>
    </section>
    <nav class="faculty-dashboard-nav" aria-label="Faculty profile dashboard">
        <div class="faculty-detail-wrap">
            <a class="<?php echo $view === 'dashboard' ? 'is-active' : ''; ?>" href="<?php echo esc_url($profile_url); ?>">Dashboard</a>
            <a href="<?php echo esc_url($dashboard_section_url('interests')); ?>">Research interests</a>
            <?php if (!empty($member['research_statement'])) : ?><a href="<?php echo esc_url($dashboard_section_url('statement')); ?>">Statement</a><?php endif; ?>
            <?php if ($publications) : ?><a href="<?php echo esc_url($dashboard_section_url('publications')); ?>">Publications</a><?php endif; ?>
            <a class="<?php echo $view === 'projects' ? 'is-active' : ''; ?>" href="<?php echo esc_url($view_url('projects')); ?>">Projects <span><?php echo count($projects); ?></span></a>
            <a class="<?php echo $view === 'students' ? 'is-active' : ''; ?>" href="<?php echo esc_url($view_url('students')); ?>">Students <span><?php echo count($students); ?></span></a>
            <a class="<?php echo $view === 'teaching' ? 'is-active' : ''; ?>" href="<?php echo esc_url($view_url('teaching')); ?>">Teaching <span><?php echo count($courses); ?></span></a>
            <label class="faculty-profile-search"><span class="screen-reader-text">Search this faculty profile</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m16 16 4.2 4.2"/></svg><input type="search" data-faculty-profile-search placeholder="Search this profile"><button type="button" data-profile-search-clear aria-label="Clear search" hidden>×</button></label>
        </div>
    </nav>
    <div class="faculty-detail-wrap faculty-dashboard-layout">
        <div class="faculty-dashboard-main">
        <?php if ($view === 'dashboard') : ?>
            <section class="faculty-dashboard-card faculty-dashboard-interests" id="faculty-interests" data-profile-search-item><div class="faculty-dashboard-section-heading"><div><h2>Research interests</h2></div></div>
                <?php if (!empty($member['research_areas'])) : ?><div class="faculty-detail-tags"><?php foreach ($member['research_areas'] as $area) : ?><span><?php echo esc_html($area); ?></span><?php endforeach; ?></div><?php else : ?><div class="faculty-detail-tags"></div><?php endif; ?>
            </section>
            <?php if (!empty($member['research_statement'])) : ?><section class="faculty-dashboard-card" id="faculty-statement" data-profile-search-item><h2>Research statement</h2><div class="faculty-detail-statement" data-collapsible-text><?php echo wpautop(esc_html($member['research_statement'])); ?></div><button class="faculty-detail-expand" type="button" data-text-toggle hidden>Show more</button></section><?php endif; ?>
            <div class="faculty-dashboard-grid">
                <a class="faculty-dashboard-tile" data-profile-search-item href="<?php echo esc_url($view_url('projects')); ?>"><span class="faculty-dashboard-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7.5h6l2 2h8v9H4z"/><path d="M4 7.5V5h6l2 2"/></svg></span><span><strong>Projects</strong><small>Explore ongoing and completed work</small></span><b><?php echo count($projects); ?></b></a>
                <a class="faculty-dashboard-tile" data-profile-search-item href="<?php echo esc_url($view_url('students')); ?>"><span class="faculty-dashboard-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3"/><path d="M3.5 19v-1.3a5.5 5.5 0 0 1 11 0V19zM16 5.5a3 3 0 0 1 0 5.8M17 14a5 5 0 0 1 3.5 4.8V19h-4"/></svg></span><span><strong>Students</strong><small>Browse students by programme</small></span><b><?php echo count($students); ?></b></a>
                <a class="faculty-dashboard-tile" data-profile-search-item href="<?php echo esc_url($view_url('teaching')); ?>"><span class="faculty-dashboard-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 3.5h10l4 4V21H5z"/><path d="M15 3.5V8h4M8 12h8M8 16h8"/></svg></span><span><strong>Teaching</strong><small>Courses and course information</small></span><b><?php echo count($courses); ?></b></a>
            </div>
            <?php if ($publications) : ?><section class="faculty-dashboard-card" id="faculty-publications" data-profile-search-item><h2>Selected publications</h2><ul class="faculty-dashboard-publications" data-collapsible-list data-preview-limit="3"><?php foreach ($publications as $publication) : ?><li data-preview-item><?php if ($publication['url']) : ?><a href="<?php echo esc_url($publication['url']); ?>"><?php echo esc_html($publication['title']); ?></a><?php else : echo esc_html($publication['title']); endif; ?><?php if ($publication['details']) : ?><small><?php echo esc_html($publication['details']); ?></small><?php endif; ?><?php if (!empty($publication['id']) && current_user_can('edit_post', $publication['id'])) : ?><a class="faculty-project-card-link" href="<?php echo esc_url(admin_url('post.php?post=' . absint($publication['id']) . '&action=edit')); ?>">Edit publication</a><?php endif; ?></li><?php endforeach; ?></ul><button class="faculty-detail-expand" type="button" data-collapsible-toggle hidden>Show more</button></section><?php endif; ?>
            <?php if (!empty($member['bio'])) : ?><section class="faculty-dashboard-card" data-profile-search-item><h2>About</h2><?php echo wpautop(esc_html($member['bio'])); ?></section><?php endif; ?>
        <?php elseif ($view === 'students') : ?>
            <section class="faculty-dashboard-card faculty-records-page">
                <div class="faculty-dashboard-section-heading"><div><h2>Students</h2><p>Students supervised by <?php echo esc_html($member['name']); ?>, grouped by programme.</p></div></div>
                <div class="faculty-filter-row" role="group" aria-label="Filter students by programme"><button type="button" class="faculty-record-filter is-active" data-record-filter="all">All <span><?php echo count($students); ?></span></button><?php foreach ($student_types as $key => $label) : $count = count(array_filter($students, static function ($student) use ($key) { return $student['display_type'] === $key; })); ?><button type="button" class="faculty-record-filter" data-record-filter="<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?> <span><?php echo $count; ?></span></button><?php endforeach; ?><button type="button" class="faculty-record-filter" data-record-filter="alumni" data-filter-kind="alumni">Alumni <span><?php echo count(array_filter($students, static function ($student) { return !empty($student['is_alumni']); })); ?></span></button></div>
                <?php if ($students) : ?><div class="faculty-student-grid"><?php foreach ($students_page as $student) : ?><article class="faculty-student-card" data-profile-search-item data-record-type="<?php echo esc_attr($student['display_type']); ?>" data-record-alumni="<?php echo !empty($student['is_alumni']) ? '1' : '0'; ?>"><div class="faculty-student-card-top"><span class="faculty-student-mark" aria-hidden="true"><?php echo esc_html(strtoupper(mb_substr($student['name'], 0, 1))); ?></span><span class="faculty-student-type"><?php echo !empty($student['is_alumni']) ? 'Alumni · ' : ''; ?><?php echo esc_html($student_types[$student['display_type']]); ?><?php if (!empty($student['year'])) : ?> · <?php echo esc_html($student['year']); ?><?php endif; ?></span></div><h3><?php echo esc_html($student['name']); ?></h3><?php if (!empty($student['research'])) : ?><p><?php echo esc_html($student['research']); ?></p><?php endif; ?><?php if (!empty($student['thesis'])) : ?><p class="faculty-student-thesis"><strong>Thesis:</strong> <?php echo esc_html($student['thesis']); ?></p><?php endif; ?></article><?php endforeach; ?></div><?php $render_record_pagination(); ?><?php endif; ?>
            </section>
        <?php elseif ($view === 'projects') : ?>
            <section class="faculty-dashboard-card faculty-records-page">
                <div class="faculty-dashboard-section-heading"><div><h2>Projects</h2><p>Ongoing and completed projects led by <?php echo esc_html($member['name']); ?>.</p></div></div>
                <div class="faculty-filter-row" role="group" aria-label="Filter projects"><button type="button" class="faculty-record-filter is-active" data-record-filter="all">All <span><?php echo count($projects); ?></span></button><?php foreach (array('Ongoing', 'Completed') as $status) : ?><button type="button" class="faculty-record-filter" data-record-filter="<?php echo esc_attr($status); ?>"><?php echo esc_html($status); ?> <span><?php echo count(array_filter($projects, static function ($project) use ($status) { return $project['status'] === $status; })); ?></span></button><?php endforeach; ?></div>
                <?php if ($projects) : ?><div class="faculty-project-grid"> <?php foreach ($projects_page as $project) : ?><article class="faculty-project-card" data-profile-search-item data-record-type="<?php echo esc_attr($project['status']); ?>"><div class="faculty-project-card-meta"><span class="faculty-project-status <?php echo strtolower($project['status']) === 'completed' ? 'is-completed' : ''; ?>"><i></i><?php echo esc_html($project['status']); ?></span><?php if ($project['sponsor']) : ?><span><?php echo esc_html($project['sponsor']); ?></span><?php endif; ?></div><h3><?php if ($project['url']) : ?><a href="<?php echo esc_url($project['url']); ?>"><?php echo esc_html($project['title']); ?></a><?php else : echo esc_html($project['title']); endif; ?></h3><?php if ($project['description']) : ?><p><?php echo esc_html($project['description']); ?></p><?php endif; ?><?php if ($project['url']) : ?><a class="faculty-project-card-link" href="<?php echo esc_url($project['url']); ?>">View project <span aria-hidden="true">↗</span></a><?php endif; ?><?php if (!empty($project['id']) && current_user_can('edit_post', $project['id'])) : ?><a class="faculty-project-card-link" href="<?php echo esc_url(admin_url('post.php?post=' . absint($project['id']) . '&action=edit')); ?>">Edit project</a><?php endif; ?></article><?php endforeach; ?></div><?php $render_record_pagination(); ?><?php endif; ?>
            </section>
        <?php else : ?>
            <section class="faculty-dashboard-card faculty-records-page">
                <div class="faculty-dashboard-section-heading"><div><h2>Courses taught</h2><p>Filter courses by name or year taught.</p></div></div>
                <?php if ($courses) : ?><div class="faculty-teaching-controls"><label>Course name<input type="search" data-teaching-name placeholder="Search course names"></label><label>Year taught<select data-teaching-year><option value="">All years</option><?php $course_years = array_values(array_unique(array_filter(array_map(static function ($course) { $meta = (array) get_post_meta($course->ID, 'cic_record', true); return trim((string) ($meta['year'] ?? '')); }, $courses)))); rsort($course_years, SORT_NATURAL); foreach ($course_years as $year) : ?><option value="<?php echo esc_attr($year); ?>"><?php echo esc_html($year); ?></option><?php endforeach; ?></select></label></div><div class="faculty-course-list" data-teaching-list><?php foreach ($courses_page as $course) : $data = (array) get_post_meta($course->ID, 'cic_record', true); $year = trim((string) ($data['year'] ?? '')); ?><article class="faculty-course-row" data-teaching-item data-course-name="<?php echo esc_attr(mb_strtolower($course->post_title)); ?>" data-course-year="<?php echo esc_attr($year); ?>"><div class="faculty-course-row-main"><h3><?php if (!empty($data['url'])) : ?><a href="<?php echo esc_url($data['url']); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html($course->post_title); ?></a><?php else : echo esc_html($course->post_title); endif; ?></h3><?php if ($year !== '') : ?><span class="faculty-course-year"><?php echo esc_html($year); ?></span><?php endif; ?></div></article><?php endforeach; ?></div><p class="faculty-teaching-empty" data-teaching-empty hidden>No courses match these filters.</p><nav class="faculty-record-pagination" data-teaching-pagination aria-label="Teaching pages"></nav><?php endif; ?>
            </section>
        <?php endif; ?>
        </div>
        <aside class="faculty-detail-card" aria-label="Faculty contact and profile links">
            <div class="faculty-detail-photo"><?php echo cic_render_faculty_photo($member, 'faculty-detail-portrait'); ?></div>
            <dl><?php if ($member['email']) : ?><dt>Email</dt><dd><a href="mailto:<?php echo esc_attr($member['email']); ?>"><?php echo esc_html($member['email']); ?></a></dd><?php endif; ?><?php if ($member['phone']) : ?><dt>Phone</dt><dd><a href="tel:<?php echo esc_attr($member['phone']); ?>"><?php echo esc_html($member['phone']); ?></a></dd><?php endif; ?><?php if ($member['office']) : ?><dt>Office</dt><dd><?php echo esc_html($member['office']); ?></dd><?php endif; ?></dl>
            <?php if ($member['email']) : ?><a class="faculty-detail-mail" href="mailto:<?php echo esc_attr($member['email']); ?>">Send an email</a><?php endif; ?>
            <div class="faculty-detail-links"><?php if ($member['iitkgp_profile_url']) : ?><a href="<?php echo esc_url($member['iitkgp_profile_url']); ?>" target="_blank" rel="noopener noreferrer">Institute profile</a><?php endif; ?><?php if ($member['website_url']) : ?><a href="<?php echo esc_url($member['website_url']); ?>" target="_blank" rel="noopener noreferrer">Personal website</a><?php endif; ?><div class="faculty-detail-social"><?php foreach ($member['social_links'] as $link) : if (empty($link['url']) || empty($link['label'])) continue; ?><a href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr($link['label']); ?>" aria-label="<?php echo esc_attr($link['label'] . ' (opens in a new tab)'); ?>"><?php echo cic_social_symbol($link); ?></a><?php endforeach; ?></div></div>
        </aside>
    </div>
</div>
