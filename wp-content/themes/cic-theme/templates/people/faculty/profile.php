<?php
/** Faculty dashboard and filtered project, student and teaching views. */
if (!defined('ABSPATH')) {
    exit();
}
$member = $single_member;
$statement = cic_erp_restore_statement_spacing((string) ($member['research_statement'] ?? ''));
$view =
    isset($_GET['view']) && is_string($_GET['view'])
        ? sanitize_key(wp_unslash($_GET['view']))
        : 'dashboard';
if (!in_array($view, ['dashboard', 'projects', 'students', 'teaching'], true)) {
    $view = 'dashboard';
}
$profile_url = $member['profile_url'];
$view_url = static function ($target) use ($profile_url) {
    return add_query_arg(['view' => $target], $profile_url);
};
$dashboard_url = $view_url('dashboard');
$dashboard_section_url = static function ($section) use ($dashboard_url) {
    return $dashboard_url . '#faculty-' . sanitize_html_class($section);
};
$projects = [];
$managed_project_titles = [];
foreach (cic_faculty_project_records($member['id']) as $record) {
    $data = (array) get_post_meta($record->ID, 'cic_record', true);
    $managed_project_titles[cic_project_title_key($record->post_title)] = true;
    $projects[] = [
        'title' => cic_project_title($record->post_title),
        'url' => get_permalink($record),
        'status' => $data['status'] ?? 'current',
        'summary' => cic_project_summary($record),
    ];
}
$projects = array_merge(
    $projects,
    array_values(array_diff_key(cic_imported_projects($member), $managed_project_titles)),
);
$students = [];
foreach ((array) ($member['students'] ?? []) as $student) {
    if (!is_array($student) || empty($student['name'])) {
        continue;
    }
    $raw_type = strtolower((string) ($student['programme'] ?? ''));
    if (preg_match('/ph\.?\s*d|doctoral|research scholar/', $raw_type)) {
        $type = 'PhD';
    } elseif (preg_match('/m\.?\s*tech|master of technology/', $raw_type)) {
        $type = 'MTech';
    } elseif (preg_match('/\bm\.?\s*s\.?\b|master of science/', $raw_type)) {
        $type = 'MS';
    } elseif (preg_match('/b\.?\s*tech|bachelor of technology/', $raw_type)) {
        $type = 'BTech';
    } elseif (preg_match('/\bb\.?\s*s\.?\b|bachelor of science/', $raw_type)) {
        $type = 'BS';
    } elseif (strpos($raw_type, 'dual') !== false) {
        $type = 'Dual Degree';
    } else {
        $type = 'Other';
    }
    $student['display_type'] = $type;
    $students[] = $student;
}
$student_types = [
    'PhD' => 'Ph.D.',
    'MTech' => 'M.Tech',
    'MS' => 'MS',
    'BTech' => 'B.Tech',
    'BS' => 'BS',
    'Dual Degree' => 'Dual Degree',
    'Other' => 'Other',
];
$profile_courses = [];
foreach (
    cic_faculty_profile_courses(get_user_meta($member['id'], 'cic_profile_courses', true))
    as $course
) {
    if ($course['name'] !== '') {
        $profile_courses[mb_strtolower($course['name'])] = $course;
    }
}
$courses = [];
$managed_course_names = [];
$semester_order = ['spring' => 1, 'autumn' => 2];
$course_posts = get_posts([
    'post_type' => 'cic_course',
    'post_status' => 'publish',
    'numberposts' => -1,
    'orderby' => 'title',
    'order' => 'ASC',
]);
foreach ($course_posts as $course) {
    $data = (array) get_post_meta($course->ID, 'cic_record', true);
    $semester = trim((string) ($data['semester'] ?? ''));
    if (
        (int) $course->post_author !== (int) $member['id'] &&
        ($semester !== '' ||
            strcasecmp(trim((string) ($data['lead'] ?? '')), trim($member['name'])) !== 0)
    ) {
        continue;
    }

    $name = $course->post_title;
    $key = mb_strtolower(trim($name));
    $managed_course_names[$key] = true;
    $year = trim((string) ($data['year'] ?? ''));
    $courses[] = [
        'name' => $name,
        'url' => $profile_courses[$key]['url'] ?? '' ?: $data['url'] ?? '',
        'year' => $year,
        'term' => trim($semester . ' ' . $year),
        'date' => preg_match('/^[1-9][0-9]{3}$/D', $year)
            ? (int) $year * 10 + ($semester_order[strtolower($semester)] ?? 0)
            : 0,
    ];
}
foreach (array_diff_key($profile_courses, $managed_course_names) as $course) {
    $courses[] = $course + ['year' => '', 'term' => '', 'date' => 0];
}
$student_filter = is_string($_GET['student_filter'] ?? null)
    ? wp_unslash($_GET['student_filter'])
    : 'all';
if (!isset($student_types[$student_filter]) && $student_filter !== 'alumni') {
    $student_filter = 'all';
}
$student_filter_url = static function ($filter) use ($view_url) {
    $url = $view_url('students');
    return $filter === 'all' ? $url : add_query_arg('student_filter', $filter, $url);
};
$matching_students =
    $student_filter === 'all'
        ? $students
        : array_values(
            array_filter($students, static function ($student) use ($student_filter) {
                return $student_filter === 'alumni'
                    ? !empty($student['is_alumni'])
                    : $student['display_type'] === $student_filter;
            }),
        );
$record_url = $view === 'students' ? $student_filter_url($student_filter) : $view_url($view);
$record_page = max(1, absint($_GET['record_page'] ?? 1));
$record_page_size = 20;
$view_records = $view === 'students' ? $matching_students : ($view === 'projects' ? $projects : []);
$record_page_count = max(1, (int) ceil(count($view_records) / $record_page_size));
$record_page = min($record_page, $record_page_count);
$record_offset = ($record_page - 1) * $record_page_size;
$students_page = array_slice($matching_students, $record_offset, $record_page_size);
$projects_page = array_slice($projects, $record_offset, $record_page_size);
if ($view === 'teaching') {
    // Managed records arrive alphabetically, breaking ties within the same start term.
    usort($courses, static function ($left, $right) {
        return $right['date'] <=> $left['date'];
    });
}
$render_record_pagination = static function () use (
    $record_page,
    $record_page_count,
    $view,
    $record_url,
) {
    if ($record_page_count <= 1) {
        return;
    }
    $url_for = static function ($page) use ($record_url) {
        return add_query_arg('record_page', $page, $record_url);
    };
    echo '<nav class="faculty-record-pagination" aria-label="' .
        esc_attr(ucfirst($view) . ' pages') .
        '">';
    if ($record_page > 1) {
        echo '<a class="faculty-record-page-step" href="' .
            esc_url($url_for($record_page - 1)) .
            '">← Previous</a>';
    }
    $start = max(1, $record_page - 2);
    $end = min($record_page_count, $record_page + 2);
    if ($start > 1) {
        echo '<a href="' . esc_url($url_for(1)) . '">1</a><span aria-hidden="true">…</span>';
    }
    for ($page_number = $start; $page_number <= $end; $page_number++) {
        if ($page_number === $record_page) {
            echo '<span class="is-current" aria-current="page">' . $page_number . '</span>';
        } else {
            echo '<a href="' . esc_url($url_for($page_number)) . '">' . $page_number . '</a>';
        }
    }
    if ($end < $record_page_count) {
        echo '<span aria-hidden="true">…</span><a href="' .
            esc_url($url_for($record_page_count)) .
            '">' .
            $record_page_count .
            '</a>';
    }
    if ($record_page < $record_page_count) {
        echo '<a class="faculty-record-page-step" href="' .
            esc_url($url_for($record_page + 1)) .
            '">Next →</a>';
    }
    echo '</nav>';
};
$publications = array_map(static function ($title) {
    return ['title' => $title, 'url' => '', 'details' => ''];
}, array_values(array_filter((array) $member['selected_publications'])));
foreach ((array) ($member['managed_publications'] ?? []) as $publication) {
    $publication_data = (array) get_post_meta($publication->ID, 'cic_record', true);
    $details = array_filter([
        $publication_data['venue'] ?? '',
        $publication_data['year'] ?? '',
        $publication_data['doi'] ?? '',
    ]);
    $publications[] = [
        'title' => $publication->post_title,
        'url' => get_permalink($publication),
        'details' => implode(' · ', $details),
        'id' => $publication->ID,
    ];
}
?>
<div class="faculty-detail">
    <section class="faculty-detail-hero">
        <?php if (
            !empty($member['cover_urls'])
        ): ?><div class="faculty-detail-covers" aria-hidden="true"><?php foreach (
    $member['cover_urls']
    as $index => $url
): ?><img src="<?php echo esc_url($url); ?>" alt="" style="<?php echo esc_attr(
    cic_image_frame_style($member['cover_frames'][$url] ?? []),
); ?>" <?php if ($index) {
    echo 'hidden';
} ?>><?php endforeach; ?></div><?php endif; ?>
        <div class="faculty-detail-wrap">
            <div class="faculty-hero-actions">
                <a class="faculty-directory-back" href="<?php echo esc_url(
                    home_url('/faculty/'),
                ); ?>">
                    <span aria-hidden="true">←</span> Back to Faculty
                </a>
                <?php if (
                    (int) $member['id'] === get_current_user_id() &&
                    cic_is_faculty_manager(wp_get_current_user())
                ): ?>
                    <a class="faculty-manage-page" href="<?php echo esc_url(
                        cic_faculty_management_url(),
                    ); ?>">
                        Manage My Page <span aria-hidden="true">→</span>
                    </a>
                <?php endif; ?>
            </div>
            <h1><?php echo esc_html($member['name']); ?></h1>
            <?php if ($member['designation'] !== ''): ?>
                <p class="faculty-detail-role"><?php echo esc_html($member['designation']); ?></p>
            <?php endif; ?>
        </div>
    </section>
    <div class="faculty-dashboard-nav">
        <div class="faculty-detail-wrap">
            <nav class="faculty-dashboard-links" aria-label="Faculty profile dashboard">
                <a class="<?php echo $view === 'dashboard'
                    ? 'is-active'
                    : ''; ?>" href="<?php echo esc_url($profile_url); ?>">Dashboard</a>
                <a href="<?php echo esc_url(
                    $dashboard_section_url('interests'),
                ); ?>">Research interests</a>
                <?php if ($statement !== ''): ?><a href="<?php echo esc_url(
    $dashboard_section_url('statement'),
); ?>">Statement</a><?php endif; ?>
                <?php if ($publications): ?><a href="<?php echo esc_url(
    $dashboard_section_url('publications'),
); ?>">Publications</a><?php endif; ?>
                <a class="<?php echo $view === 'projects'
                    ? 'is-active'
                    : ''; ?>" href="<?php echo esc_url(
    $view_url('projects'),
); ?>">Projects <span><?php echo count($projects); ?></span></a>
                <a class="<?php echo $view === 'students'
                    ? 'is-active'
                    : ''; ?>" href="<?php echo esc_url(
    $view_url('students'),
); ?>">Students <span><?php echo count($students); ?></span></a>
                <a class="<?php echo $view === 'teaching'
                    ? 'is-active'
                    : ''; ?>" href="<?php echo esc_url(
    $view_url('teaching'),
); ?>">Teaching <span><?php echo count($courses); ?></span></a>
            </nav>
            <label class="faculty-profile-search"><span class="screen-reader-text">Search this faculty profile</span><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="10.8" cy="10.8" r="6.3"/><path d="m16 16 4.2 4.2"/></svg><input type="search" data-faculty-profile-search placeholder="Search this profile"><button type="button" data-profile-search-clear aria-label="Clear search" hidden>×</button></label>
        </div>
    </div>
    <div class="faculty-detail-wrap faculty-dashboard-layout">
        <div class="faculty-dashboard-main">
        <?php if ($view === 'dashboard'): ?>
            <section class="faculty-dashboard-card faculty-dashboard-interests" id="faculty-interests" data-profile-search-item><div class="faculty-dashboard-section-heading"><div><h2>Research interests</h2></div></div>
                <?php if (
                    !empty($member['research_areas'])
                ): ?><div class="faculty-detail-tags"><?php foreach (
    $member['research_areas']
    as $area
): ?><span><?php echo esc_html(
    $area,
); ?></span><?php endforeach; ?></div><?php else: ?><div class="faculty-detail-tags"></div><?php endif; ?>
            </section>
            <?php if (
                $statement !== ''
            ): ?><section class="faculty-dashboard-card" id="faculty-statement" data-profile-search-item><h2>Research statement</h2><div class="faculty-detail-statement" data-collapsible-text><?php echo wpautop(
    esc_html($statement),
); ?></div><button class="faculty-detail-expand" type="button" data-text-toggle hidden>Show more</button></section><?php endif; ?>
            <div class="faculty-dashboard-grid">
                <a class="faculty-dashboard-tile" data-profile-search-item href="<?php echo esc_url(
                    $view_url('projects'),
                ); ?>"><span class="faculty-dashboard-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M4 7.5h6l2 2h8v9H4z"/><path d="M4 7.5V5h6l2 2"/></svg></span><strong>Projects</strong><b><?php echo count(
    $projects,
); ?></b></a>
                <a class="faculty-dashboard-tile" data-profile-search-item href="<?php echo esc_url(
                    $view_url('students'),
                ); ?>"><span class="faculty-dashboard-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><circle cx="9" cy="8" r="3"/><path d="M3.5 19v-1.3a5.5 5.5 0 0 1 11 0V19zM16 5.5a3 3 0 0 1 0 5.8M17 14a5 5 0 0 1 3.5 4.8V19h-4"/></svg></span><strong>Students</strong><b><?php echo count(
    $students,
); ?></b></a>
                <a class="faculty-dashboard-tile" data-profile-search-item href="<?php echo esc_url(
                    $view_url('teaching'),
                ); ?>"><span class="faculty-dashboard-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8"><path d="M5 3.5h10l4 4V21H5z"/><path d="M15 3.5V8h4M8 12h8M8 16h8"/></svg></span><strong>Teaching</strong><b><?php echo count(
    $courses,
); ?></b></a>
            </div>
            <?php if (
                $publications
            ): ?><section class="faculty-dashboard-card" id="faculty-publications" data-profile-search-item><h2>Selected publications</h2><ul class="faculty-dashboard-publications" data-collapsible-list data-preview-limit="3"><?php foreach (
    $publications
    as $publication
): ?><li data-preview-item><?php
if ($publication['url']): ?><a href="<?php echo esc_url(
    $publication['url'],
); ?>"><?php echo esc_html($publication['title']); ?></a><?php else:echo esc_html(
        $publication['title'],
    );endif;
if ($publication['details']): ?><small><?php echo esc_html(
    $publication['details'],
); ?></small><?php endif;
if (
    !empty($publication['id']) &&
    current_user_can('edit_post', $publication['id'])
): ?><a class="faculty-project-card-link" href="<?php echo esc_url(
    admin_url('post.php?post=' . absint($publication['id']) . '&action=edit'),
); ?>">Edit publication</a><?php endif;
?></li><?php endforeach; ?></ul><button class="faculty-detail-expand" type="button" data-collapsible-toggle hidden>Show more</button></section><?php endif; ?>
            <?php if (
                !empty($member['bio'])
            ): ?><section class="faculty-dashboard-card" data-profile-search-item><h2>About</h2><?php echo wpautop(
    esc_html($member['bio']),
); ?></section><?php endif; ?>
            <?php if (
                !empty($member['education'])
            ): ?><section class="faculty-dashboard-card" data-profile-search-item><h2>Education</h2><?php echo wpautop(
    esc_html($member['education']),
); ?></section><?php endif; ?>
        <?php elseif ($view === 'students'): ?>
            <section class="faculty-dashboard-card faculty-records-page faculty-students-panel">
                <div class="faculty-dashboard-section-heading"><h2>Students</h2></div>
                <?php if ($students): ?>
                    <nav class="faculty-filter-row" aria-label="Filter students">
                        <?php
                        $filters = ['all' => ['All', count($students)]];
                        $type_counts = array_count_values(array_column($students, 'display_type'));
                        foreach ($student_types as $key => $label) {
                            if (!empty($type_counts[$key])) {
                                $filters[$key] = [$label, $type_counts[$key]];
                            }
                        }
                        $alumni_count = count(array_filter(array_column($students, 'is_alumni')));
                        if ($alumni_count) {
                            $filters['alumni'] = ['Alumni', $alumni_count];
                        }
                        foreach ($filters as $key => [$label, $count]): ?>
                            <a class="faculty-record-filter<?php echo $student_filter === $key
                                ? ' is-active'
                                : ''; ?>" href="<?php echo esc_url(
    $student_filter_url($key),
); ?>" <?php if ($student_filter === $key) {
    echo 'aria-current="true"';
} ?>><?php echo esc_html($label); ?> <span><?php echo esc_html($count); ?></span></a>
                        <?php endforeach;
                        ?>
                    </nav>
                    <?php if (
                        !$students_page
                    ): ?><p>No students match this filter.</p><?php endif; ?>
                    <div class="faculty-student-grid">
                        <?php foreach ($students_page as $student): ?>
                            <article class="faculty-student-card" data-profile-search-item data-record-type="<?php echo esc_attr(
                                $student['display_type'],
                            ); ?>" data-record-alumni="<?php echo !empty($student['is_alumni'])
    ? '1'
    : '0'; ?>">
                                <?php if (!empty($student['photo_id'])): ?>
                                    <span class="student-card-photo"><?php echo wp_get_attachment_image(
                                        $student['photo_id'],
                                        'medium',
                                        [
                                            'alt' => '',
                                            'loading' => 'lazy',
                                            'style' => cic_image_frame_style(
                                                $student['photo_frame'] ?? [],
                                            ),
                                        ],
                                    ); ?></span>
                                <?php endif; ?>
                                <h3><?php echo esc_html($student['name']); ?></h3>
                                <div class="faculty-student-meta">
                                    <?php if (
                                        $student['display_type'] !== 'Other' ||
                                        !empty($student['programme'])
                                    ): ?>
                                        <span class="faculty-student-type"><?php echo esc_html(
                                            $student['display_type'] === 'Other'
                                                ? $student['programme']
                                                : $student_types[$student['display_type']],
                                        ); ?></span>
                                    <?php endif; ?>
                                    <?php if (
                                        !empty($student['year'])
                                    ): ?><span><?php echo esc_html(
    $student['year'],
); ?></span><?php endif; ?>
                                    <?php if (
                                        !empty($student['is_alumni'])
                                    ): ?><span class="faculty-student-alumni">Alumni</span><?php endif; ?>
                                </div>
                                <?php if (
                                    $student['research'] !== '' ||
                                    $student['thesis'] !== ''
                                ): ?>
                                    <dl class="faculty-student-details">
                                        <?php if ($student['research'] !== ''): ?>
                                            <div><dt>Research area</dt><dd><?php echo esc_html(
                                                $student['research'],
                                            ); ?></dd></div>
                                        <?php endif; ?>
                                        <?php if ($student['thesis'] !== ''): ?>
                                            <div><dt>Thesis</dt><dd class="faculty-student-thesis"><?php echo esc_html(
                                                $student['thesis'],
                                            ); ?></dd></div>
                                        <?php endif; ?>
                                    </dl>
                                <?php endif; ?>
                                <?php if (
                                    !empty($student['email'])
                                ): ?><p><a href="<?php echo esc_url(
    'mailto:' . $student['email'],
); ?>"><?php echo esc_html($student['email']); ?></a></p><?php endif; ?>
                                <?php if (
                                    !empty($student['id']) &&
                                    current_user_can('edit_post', $student['id'])
                                ): ?>
                                    <a class="faculty-project-card-link" href="<?php echo esc_url(
                                        get_edit_post_link($student['id'], 'raw'),
                                    ); ?>">Edit student</a>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <?php $render_record_pagination(); ?>
                <?php else: ?>
                    <p>No students are listed for this profile.</p>
                <?php endif; ?>
            </section>
        <?php elseif ($view === 'projects'): ?>
            <section class="faculty-dashboard-card faculty-records-page faculty-projects-panel">
                <div class="faculty-dashboard-section-heading"><h2 class="project-list-title">Projects</h2></div>
                <div class="faculty-filter-row" role="group" aria-label="Filter projects">
                    <button type="button" class="faculty-record-filter is-active" data-record-filter="all">All <span><?php echo count(
                        $projects,
                    ); ?></span></button>
                    <?php foreach (
                        ['current' => 'Ongoing', 'completed' => 'Completed']
                        as $status => $label
                    ): ?>
                        <button type="button" class="faculty-record-filter" data-record-filter="<?php echo esc_attr(
                            $status,
                        ); ?>">
                            <?php echo esc_html($label); ?> <span><?php echo count(
     array_filter($projects, static function ($project) use ($status) {
         return $project['status'] === $status;
     }),
 ); ?></span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <?php if ($projects): ?>
                    <div class="faculty-project-grid">
                        <?php foreach ($projects_page as $project): ?>
                            <article class="faculty-project-card project-preview" data-profile-search-item data-record-type="<?php echo esc_attr(
                                $project['status'],
                            ); ?>">
                                <?php get_template_part(
                                    'templates/research/project-card',
                                    null,
                                    $project,
                                ); ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <?php $render_record_pagination(); ?>
                <?php endif; ?>
            </section>
        <?php else: ?>
            <section class="faculty-dashboard-card faculty-records-page">
                <div class="faculty-dashboard-section-heading"><div><h2>Courses taught</h2></div></div>
                <?php if ($courses): ?>
                    <?php
                    $course_years = array_values(
                        array_unique(array_filter(array_column($courses, 'year'))),
                    );
                    rsort($course_years, SORT_NATURAL);
                    ?>
                    <div class="faculty-teaching-controls">
                        <label>Course name<input type="search" data-teaching-name placeholder="Search course names"></label>
                        <label>Start year
                            <select data-teaching-year>
                                <option value="">All years</option>
                                <?php foreach ($course_years as $year): ?>
                                    <option value="<?php echo esc_attr(
                                        $year,
                                    ); ?>"><?php echo esc_html($year); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </label>
                        <label hidden data-teaching-sort-control>Sort by
                            <select data-teaching-sort>
                                <option value="newest">Start date (newest first)</option>
                                <option value="oldest">Start date (oldest first)</option>
                                <option value="name">Course name (A–Z)</option>
                            </select>
                        </label>
                    </div>
                    <div class="faculty-course-list" data-teaching-list>
                        <?php foreach ($courses as $course): ?>
                            <article class="faculty-course-row" data-teaching-item data-course-date="<?php echo esc_attr(
                                $course['date'],
                            ); ?>" data-course-name="<?php echo esc_attr(
    mb_strtolower($course['name']),
); ?>" data-course-year="<?php echo esc_attr($course['year']); ?>">
                                <div class="faculty-course-row-main">
                                    <h3>
                                        <?php if ($course['url'] !== ''): ?>
                                            <a href="<?php echo esc_url(
                                                $course['url'],
                                            ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(
    $course['name'],
); ?></a>
                                        <?php else: ?>
                                            <?php echo esc_html($course['name']); ?>
                                        <?php endif; ?>
                                    </h3>
                                    <?php if (
                                        $course['term'] !== ''
                                    ): ?><span class="faculty-course-year"><?php echo esc_html(
    $course['term'],
); ?></span><?php endif; ?>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                    <p class="faculty-teaching-empty" data-teaching-empty hidden>No courses match these filters.</p>
                    <nav class="faculty-record-pagination" data-teaching-pagination aria-label="Teaching pages"></nav>
                <?php else: ?>
                    <p>No courses are listed for this profile.</p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        </div>
        <aside class="faculty-detail-card" aria-label="Faculty contact and profile links">
            <div class="faculty-detail-photo"><?php echo cic_render_faculty_photo(
                $member,
                'faculty-detail-portrait',
            ); ?></div>
            <dl><?php
            if ($member['email']): ?><dt>Email</dt><dd><a href="mailto:<?php echo esc_attr(
    $member['email'],
); ?>"><?php echo esc_html($member['email']); ?></a></dd><?php endif;
            if ($member['phone']): ?><dt>Phone</dt><dd><a href="tel:<?php echo esc_attr(
    $member['phone'],
); ?>"><?php echo esc_html($member['phone']); ?></a></dd><?php endif;
            if ($member['office']): ?><dt>Office</dt><dd><?php echo esc_html(
    $member['office'],
); ?></dd><?php endif;
            ?></dl>
            <div class="faculty-detail-links"><?php
            if ($member['iitkgp_profile_url']): ?><a href="<?php echo esc_url(
    $member['iitkgp_profile_url'],
); ?>" target="_blank" rel="noopener noreferrer">Institute profile</a><?php endif;
            if ($member['website_url']): ?><a href="<?php echo esc_url(
    $member['website_url'],
); ?>" target="_blank" rel="noopener noreferrer">Personal website</a><?php endif;
            ?><div class="faculty-detail-social"><?php foreach ($member['social_links'] as $link):
    if (empty($link['url']) || empty($link['label'])) {
        continue;
    } ?><a href="<?php echo esc_url(
    $link['url'],
); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr(
    $link['label'],
); ?>" aria-label="<?php echo esc_attr(
    $link['label'] . ' (opens in a new tab)',
); ?>"><?php echo cic_social_symbol($link); ?></a><?php
endforeach; ?></div></div>
        </aside>
    </div>
</div>
