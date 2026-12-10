<?php
get_header();
$type = get_post_meta(get_queried_object_id(), 'cic_directory_type', true);
$types = cic_directory_types();
if (!isset($types[$type])) {
    $type = 'cic_alumni';
    foreach ($types as $candidate => $config) {
        if ($config['slug'] === get_post_field('post_name', get_queried_object_id())) {
            $type = $candidate;
        }
    }
}
$query = [
    'post_type' => $type,
    'post_status' => 'publish',
    'numberposts' => -1,
    'orderby' => 'title',
    'order' => 'ASC',
];
$records = $type === 'cic_alumni' ? cic_alumni_directory_records() : get_posts($query);
$faculty = $type === 'cic_research_area' ? cic_get_faculty_members() : [];
$selected_area = null;
if ($type === 'cic_research_area' && isset($_GET['area']) && is_scalar($_GET['area'])) {
    foreach ($records as $record) {
        if ($record->ID === absint($_GET['area'])) {
            $selected_area = $record;
        }
    }
}
$person_directory = in_array($type, ['cic_staff', 'cic_alumni'], true);
if ($type !== 'cic_research_area' && $type !== 'cic_alumni') {
    $records = array_map(static function ($record) {
        $photo_id = get_post_thumbnail_id($record);
        return [
            'name' => $record->post_title,
            'data' => (array) get_post_meta($record->ID, 'cic_directory_record', true),
            'photo_id' => $photo_id,
            'photo_frame' => in_array($record->post_type, cic_person_photo_types(), true)
                ? cic_person_photo_frame($record->ID, $photo_id)
                : [],
            'content' => $record->post_content,
        ];
    }, $records);
}
if ($type === 'cic_staff') {
    $records = array_merge($records, cic_staff_directory_users());
}
if ($person_directory) {
    usort($records, static function ($left, $right) {
        return strnatcasecmp($left['name'], $right['name']);
    });
}

$directory_label = $types[$type]['label'];
?>
<main id="main-content" class="department-content-page<?php
if ($type === 'cic_staff') {
    echo ' staff-directory';
}
if ($type === 'cic_alumni') {
    echo ' alumni-directory';
}
if ($type === 'cic_research_area') {
    echo ' research-directory';
}
if ($type === 'cic_lab') {
    echo ' laboratories-directory';
}
?>">
    <?php if (in_array($type, ['cic_staff', 'cic_alumni'], true)): ?>
        <?php while (have_posts()):
            the_post();
            get_template_part('templates/shared/directory-hero', null, [
                'title' => get_the_title(),
                'description_html' => apply_filters('the_content', get_the_content()),
            ]);
        endwhile; ?>
    <?php else: ?>
        <header class="department-page-hero<?php if (
            in_array($type, ['cic_research_area', 'cic_lab'], true)
        ) {
            echo ' research-globe-hero';
        } ?>">
            <?php if (
                in_array($type, ['cic_research_area', 'cic_lab'], true)
            ): ?><canvas class="research-globe-canvas" aria-hidden="true"></canvas><?php endif; ?>
            <div class="container">
            <?php while (have_posts()):
                the_post(); ?><h1><?php the_title(); ?></h1><div class="entry-content"><?php the_content(); ?></div><?php
            endwhile; ?>
        </div></header>
    <?php endif; ?>
    <div class="container department-directory-body">
        <?php if ($person_directory && $records):

            $is_staff = $type === 'cic_staff';
            $categories = $types[$type]['fields']['category'][2];
            $category_counts = array_fill_keys(array_keys($categories), 0);
            $record_categories = [];
            foreach ($records as $index => $person_record) {
                $person_data = $person_record['data'];
                $category = $person_data['category'] ?? '';
                if (!is_string($category) || !isset($categories[$category])) {
                    $category = $is_staff ? 'other' : 'students';
                }
                $record_categories[$index] = $category;
                $category_counts[$category]++;
            }
            $search_id = $is_staff ? 'staff-search' : 'alumni-search';
            ?>
        <div class="directory-search-controls" data-directory-controls hidden>
            <fieldset class="directory-category-filters">
                <legend class="screen-reader-text"><?php echo $is_staff
                    ? 'Filter staff'
                    : 'Filter alumni'; ?></legend>
                <label><input type="checkbox" value="all" checked> <?php echo $is_staff
                    ? 'All staff'
                    : 'All alumni'; ?> <span>(<?php echo count($records); ?>)</span></label>
                <?php foreach ($categories as $category => $category_label):
                    if (!$category_counts[$category]) {
                        continue;
                    } ?>
                <label><input type="checkbox" value="<?php echo esc_attr(
                    $category,
                ); ?>"> <?php echo esc_html($category_label); ?> <span>(<?php echo $category_counts[
     $category
 ]; ?>)</span></label>
                <?php
                endforeach; ?>
            </fieldset>
            <div class="directory-search">
                <label class="screen-reader-text" for="<?php echo esc_attr(
                    $search_id,
                ); ?>"><?php echo $type === 'cic_staff'
    ? 'Search staff'
    : 'Search alumni'; ?></label>
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" id="<?php echo esc_attr(
                    $search_id,
                ); ?>" data-directory-query placeholder="Search by name or role" autocomplete="off">
            </div>
            <p class="screen-reader-text" data-directory-status role="status" aria-live="polite"></p>
        </div>
        <?php
        endif; ?>
        <?php if ($type === 'cic_research_area'): ?>
        <section class="department-directory-section research-topics" aria-labelledby="research-areas-title">
            <h2 id="research-areas-title">Research Areas</h2>
            <ul class="research-area-links" id="research-topic-list">
                <?php foreach ($records as $area):
                    $members = cic_research_area_faculty($area, $faculty); ?>
                <li><a href="<?php echo esc_url(
                    add_query_arg('area', $area->ID, get_permalink()) . '#research-faculty',
                ); ?>" <?php if ($selected_area && $selected_area->ID === $area->ID) {
    echo 'aria-current="true"';
} ?>>
                    <span><?php echo esc_html(
                        $area->post_title,
                    ); ?></span><span class="research-faculty-count"><?php echo esc_html(
    count($members),
); ?><span class="screen-reader-text"><?php echo count($members) === 1
    ? ' faculty member'
    : ' faculty members'; ?></span></span>
                </a></li>
                <?php
                endforeach; ?>
            </ul>
            <button type="button" class="research-topics-toggle" aria-expanded="false" aria-controls="research-topic-list" hidden>View all areas</button>
            <?php if (
                !$records
            ): ?><p class="department-empty">No research areas have been published yet.</p><?php endif; ?>
        </section>
        <?php if ($selected_area):
            $members = cic_research_area_faculty($selected_area, $faculty); ?>
        <section id="research-faculty" class="department-directory-section">
            <h2><?php echo esc_html($selected_area->post_title); ?></h2>
            <?php $area_data = (array) get_post_meta(
                $selected_area->ID,
                'cic_directory_record',
                true,
            ); ?>
            <?php if (array_key_exists('description', $area_data)): ?>
                <?php if (
                    $area_data['description'] !== ''
                ): ?><div class="entry-content"><?php echo wpautop(
    esc_html($area_data['description']),
); ?></div><?php endif; ?>
            <?php elseif ($selected_area->post_content): ?>
                <div class="entry-content"><?php echo apply_filters(
                    'the_content',
                    $selected_area->post_content,
                ); ?></div>
            <?php endif; ?>
            <h3 class="research-faculty-heading">Faculty working in this area</h3>
            <ul class="research-faculty-icons" aria-label="Faculty working in this research area">
                <?php foreach ($members as $member):

                    $photo_url = esc_url($member['photo_url']);
                    $name_parts = preg_split(
                        '/\s+/u',
                        trim($member['name']),
                        -1,
                        PREG_SPLIT_NO_EMPTY,
                    );
                    $initials = $name_parts
                        ? mb_substr($name_parts[0], 0, 1) .
                            (count($name_parts) > 1 ? mb_substr(end($name_parts), 0, 1) : '')
                        : '';
                    ?>
                <li><a class="research-faculty-link" href="<?php echo esc_url(
                    $member['profile_url'],
                ); ?>">
                    <span class="research-faculty-portrait" aria-hidden="true">
                        <?php if (
                            $photo_url
                        ): ?><img src="<?php echo $photo_url; ?>" alt="" width="112" height="112" loading="lazy" style="<?php echo esc_attr(
    cic_image_frame_style($member['photo_frame'] ?? []),
); ?>"><?php else: ?><span><?php echo esc_html(mb_strtoupper($initials)); ?></span><?php endif; ?>
                    </span>
                    <span class="research-faculty-name"><?php echo esc_html(
                        $member['name'],
                    ); ?></span>
                </a></li>
                <?php
                endforeach; ?>
            </ul>
            <?php if (
                !$members
            ): ?><p class="department-empty">No faculty members are currently listed for this area.</p><?php endif; ?>
        </section>
        <?php
        endif; ?>
        <?php else: ?>
        <section id="all" class="department-directory-section">
            <?php if (!$person_directory): ?><h2><?php echo esc_html(
    $directory_label,
); ?></h2><?php endif; ?>
            <?php if (!$records): ?><p class="department-empty">No <?php echo esc_html(
    strtolower($directory_label),
); ?> records have been published yet.</p>
            <?php else: ?>
            <div class="department-record-grid">
            <?php foreach ($records as $index => $record):

                $data = $record['data'];
                if ($type === 'cic_alumni') {
                    $data['years'] = cic_alumni_years($data);
                }
                $alumni_category =
                    $type === 'cic_alumni' ? $categories[$record_categories[$index]] : '';
                $search_text =
                    $type === 'cic_alumni'
                        ? implode(' ', [
                            $record['name'],
                            $alumni_category,
                            $data['programme_role'] ?? '',
                            $data['years'],
                            $data['affiliation'] ?? '',
                        ])
                        : $record['name'] . ' ' . ($data['role'] ?? '');
                ?>
                <article class="department-record-card"<?php if (
                    $person_directory
                ): ?> data-directory-category="<?php echo esc_attr(
     $record_categories[$index],
 ); ?>" data-directory-search="<?php echo esc_attr($search_text); ?>"<?php endif; ?>>
                    <?php if (!empty($record['photo_id']) || $type === 'cic_alumni'): ?>
                        <div class="department-record-photo<?php echo $type === 'cic_lab'
                            ? ' lab-photo'
                            : ''; ?>">
                            <?php if (!empty($record['photo_id'])): ?>
                                <?php echo wp_get_attachment_image(
                                    $record['photo_id'],
                                    'medium_large',
                                    [
                                        'loading' => 'lazy',
                                        'style' => cic_image_frame_style(
                                            $record['photo_frame'] ?? [],
                                        ),
                                    ],
                                ); ?>
                            <?php else: ?>
                                <span class="alumni-no-photo" role="img" aria-label="No profile photo">
                                    <svg viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="21" r="12"/><path d="M9 58c1-13 10-21 23-21s22 8 23 21H9Z"/></svg>
                                </span>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                    <div class="department-record-copy"><h3><?php echo esc_html(
                        $record['name'],
                    ); ?></h3>
                    <?php if ($person_directory):

                        $role =
                            $type === 'cic_staff'
                                ? $data['role'] ?? ''
                                : $data['programme_role'] ?? '';
                        $detail_labels =
                            $type === 'cic_staff'
                                ? ['email' => 'Email', 'phone' => 'Phone', 'office' => 'Office']
                                : [
                                    'years' => 'Years',
                                    'research' => 'Research area',
                                    'email' => 'Email',
                                    'affiliation' => 'Affiliation',
                                ];
                        $detail_labels = array_filter(
                            $detail_labels,
                            static function ($field) use ($data) {
                                return isset($data[$field]) && trim($data[$field]) !== '';
                            },
                            ARRAY_FILTER_USE_KEY,
                        );
                        ?>
                        <?php if ($alumni_category !== ''): ?>
                            <p class="directory-person-role alumni-card-category"><?php echo esc_html(
                                $alumni_category,
                            ); ?></p>
                        <?php endif; ?>
                        <?php if (
                            $role !== '' &&
                            strcasecmp(trim($role), $alumni_category) !== 0
                        ): ?>
                            <p class="directory-person-role"><?php echo nl2br(
                                esc_html($role),
                            ); ?></p>
                        <?php endif; ?>
                        <?php if ($detail_labels): ?>
                            <dl class="directory-person-details">
                                <?php foreach ($detail_labels as $field => $detail_label): ?>
                                    <div>
                                        <dt><?php echo esc_html($detail_label); ?></dt>
                                        <dd><?php if ($field === 'email'):
                                            $email_parts = explode('@', $data[$field], 2); ?>
                                            <a href="<?php echo esc_url(
                                                'mailto:' . $data[$field],
                                            ); ?>"><?php
echo esc_html($email_parts[0]);
if (isset($email_parts[1])): ?><wbr><?php echo esc_html('@' . $email_parts[1]);endif;
?></a>
                                        <?php
                                        elseif ($field === 'phone'): ?>
                                            <a href="<?php echo esc_url(
                                                'tel:' .
                                                    preg_replace('/[^+0-9]/', '', $data[$field]),
                                            ); ?>"><?php echo esc_html($data[$field]); ?></a>
                                        <?php else: ?>
                                            <?php echo esc_html($data[$field]); ?>
                                        <?php endif; ?></dd>
                                    </div>
                                <?php endforeach; ?>
                            </dl>
                        <?php endif; ?>
                    <?php
                    else:
                         ?>
                    <?php foreach ($types[$type]['fields'] as $field_key => $field):
                        if (
                            empty($data[$field_key]) ||
                            in_array($field_key, ['category', 'url', 'faculty_ids'], true)
                        ) {
                            continue;
                        } ?>
                        <p class="department-record-detail"><strong><?php echo esc_html(
                            $field[0],
                        ); ?>:</strong>
                        <?php if ($field[1] === 'email'): ?><a href="<?php echo esc_url(
    'mailto:' . $data[$field_key],
); ?>"><?php echo esc_html($data[$field_key]); ?></a>
                        <?php elseif ($field_key === 'phone'): ?><a href="<?php echo esc_url(
    'tel:' . preg_replace('/[^+0-9]/', '', $data[$field_key]),
); ?>"><?php echo esc_html($data[$field_key]); ?></a>
                        <?php else:echo nl2br(esc_html($data[$field_key]));endif; ?></p>
                    <?php
                    endforeach; ?>
                    <?php
                    endif; ?>
                    <?php if (
                        $type !== 'cic_lab' &&
                        trim($record['content'])
                    ): ?><div class="entry-content department-record-description"><?php echo apply_filters(
    'the_content',
    $record['content'],
); ?></div><?php endif; ?>
                    <?php if (
                        !empty($data['url'])
                    ): ?><a class="department-record-link" href="<?php echo esc_url(
    $data['url'],
); ?>"><?php echo $type === 'cic_lab'
    ? 'Visit lab website'
    : 'View public profile'; ?> &rarr;</a><?php endif; ?>
                    </div>
                </article>
            <?php
            endforeach; ?>
            </div>
            <?php if (
                $person_directory
            ): ?><p class="department-empty" data-directory-empty hidden><?php echo $type ===
'cic_staff'
    ? 'No staff match these filters.'
    : 'No alumni match these filters.'; ?></p><?php endif; ?>
            <?php endif; ?>
        </section>
        <?php endif; ?>
        <?php if ($type === 'cic_research_area'): ?>
        <?php $laboratories = get_posts([
            'post_type' => 'cic_lab',
            'post_status' => 'publish',
            'numberposts' => -1,
            'orderby' => 'title',
            'order' => 'ASC',
        ]); ?>
        <section id="laboratories" class="department-directory-section research-laboratories" aria-labelledby="research-laboratories-title">
            <h2 id="research-laboratories-title">Laboratories &amp; Facilities</h2>
            <ul class="research-laboratory-list" id="research-laboratory-list">
                <?php foreach ($laboratories as $laboratory): ?>
                    <li>
                        <a href="<?php echo esc_url(cic_laboratory_destination($laboratory)); ?>">
                            <span class="research-lab-image">
                                <?php if (has_post_thumbnail($laboratory)): ?>
                                    <?php
                                    $caption = wp_get_attachment_caption(
                                        get_post_thumbnail_id($laboratory),
                                    );
                                    echo get_the_post_thumbnail($laboratory, 'medium_large', [
                                        'loading' => 'lazy',
                                        'alt' => $caption ?: '',
                                    ]);
                                    ?>
                                <?php else: ?>
                                    <i class="fas <?php echo esc_attr(
                                        cic_laboratory_icon($laboratory->post_name),
                                    ); ?>" aria-hidden="true"></i>
                                <?php endif; ?>
                            </span>
                            <h3><?php echo esc_html($laboratory->post_title); ?></h3>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="research-laboratories-toggle" aria-expanded="false" aria-controls="research-laboratory-list" hidden>Show more</button>
        </section>
        <?php get_template_part('templates/research/project-grid', null, [
            'projects' => cic_academic_projects($faculty),
        ]); ?>
        <?php endif; ?>
    </div>
</main>
<?php get_footer(); ?>
