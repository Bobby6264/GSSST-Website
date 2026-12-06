<?php
/** Template Name: Department Directory */
get_header();
$type = get_post_meta(get_queried_object_id(), 'cic_directory_type', true);
$types = cic_directory_types();
if (!isset($types[$type])) {
    $type = 'cic_alumni';
    foreach ($types as $candidate => $config) {
        if ($config['slug'] === get_post_field('post_name', get_queried_object_id())) $type = $candidate;
    }
}
$records = get_posts(array('post_type' => $type, 'post_status' => 'publish', 'numberposts' => -1, 'orderby' => 'title', 'order' => 'ASC'));
$faculty = $type === 'cic_research_area' ? cic_get_faculty_members() : array();
$selected_area = null;
if ($type === 'cic_research_area' && isset($_GET['area']) && is_scalar($_GET['area'])) {
    foreach ($records as $record) if ($record->ID === absint($_GET['area'])) $selected_area = $record;
}
$groups = $type === 'cic_alumni' ? $types[$type]['fields']['category'][2] : array('all' => $types[$type]['label']);
?>
<main id="main-content" class="department-content-page<?php if ($type === 'cic_staff') echo ' staff-directory'; if ($type === 'cic_alumni') echo ' alumni-directory'; if ($type === 'cic_research_area') echo ' research-directory'; if ($type === 'cic_lab') echo ' laboratories-directory'; ?>">
    <?php if (in_array($type, array('cic_staff', 'cic_alumni'), true)) : ?>
        <?php while (have_posts()) : the_post();
            get_template_part('template-parts/directory-hero', null, array(
                'title' => get_the_title(),
                'description_html' => apply_filters('the_content', get_the_content()),
            ));
        endwhile; ?>
    <?php else : ?>
        <header class="department-page-hero<?php if (in_array($type, array('cic_research_area', 'cic_lab'), true)) echo ' research-globe-hero'; ?>">
            <?php if (in_array($type, array('cic_research_area', 'cic_lab'), true)) : ?><canvas class="research-globe-canvas" aria-hidden="true"></canvas><?php endif; ?>
            <div class="container">
            <?php while (have_posts()) : the_post(); ?><h1><?php the_title(); ?></h1><div class="entry-content"><?php the_content(); ?></div><?php endwhile; ?>
        </div></header>
    <?php endif; ?>
    <div class="container department-directory-body">
        <?php if ($type === 'cic_alumni') : ?><nav class="department-section-nav" aria-label="Alumni categories">
            <?php foreach ($groups as $key => $label) : ?><a href="#<?php echo esc_attr($key); ?>"><?php echo esc_html($label); ?></a><?php endforeach; ?>
        </nav><?php endif; ?>
        <?php if ($type === 'cic_staff') :
            $staff_categories = $types[$type]['fields']['category'][2];
            $staff_counts = array_fill_keys(array_keys($staff_categories), 0);
            foreach ($records as $staff_record) {
                $staff_data = (array) get_post_meta($staff_record->ID, 'cic_directory_record', true);
                $category = isset($staff_categories[$staff_data['category'] ?? '']) ? $staff_data['category'] : 'other';
                $staff_counts[$category]++;
            }
        ?>
        <div class="staff-directory-controls" hidden>
            <fieldset class="staff-directory-filters"><legend class="screen-reader-text">Filter staff</legend>
                <label><input type="checkbox" value="all" checked> All staff <span>(<?php echo count($records); ?>)</span></label>
                <?php foreach ($staff_categories as $category => $category_label) : if (!$staff_counts[$category]) continue; ?>
                <label><input type="checkbox" value="<?php echo esc_attr($category); ?>"> <?php echo esc_html($category_label); ?> <span>(<?php echo $staff_counts[$category]; ?>)</span></label>
                <?php endforeach; ?>
            </fieldset>
            <div class="staff-directory-search">
                <label class="screen-reader-text" for="staff-search">Search staff</label>
                <i class="fas fa-search" aria-hidden="true"></i>
                <input type="search" id="staff-search" placeholder="Search staff by name or designation…" autocomplete="off">
            </div>
            <p class="staff-directory-results screen-reader-text" role="status" aria-live="polite"></p>
        </div>
        <?php endif; ?>
        <?php if ($type === 'cic_research_area') : ?>
        <section class="department-directory-section research-topics" aria-labelledby="research-areas-title">
            <h2 id="research-areas-title">Research Areas</h2><p>Select an area to meet the faculty working in it.</p>
            <ul class="research-area-links" id="research-topic-list">
                <?php foreach ($records as $area) : $members = cic_research_area_faculty($area, $faculty); ?>
                <li><a href="<?php echo esc_url(add_query_arg('area', $area->ID, get_permalink()) . '#research-faculty'); ?>" <?php if ($selected_area && $selected_area->ID === $area->ID) echo 'aria-current="true"'; ?>>
                    <span><?php echo esc_html($area->post_title); ?></span><span class="research-faculty-count"><?php echo esc_html(count($members)); ?><span class="screen-reader-text"><?php echo count($members) === 1 ? ' faculty member' : ' faculty members'; ?></span></span>
                </a></li>
                <?php endforeach; ?>
            </ul>
            <button type="button" class="research-topics-toggle" aria-expanded="false" aria-controls="research-topic-list" hidden>View all areas</button>
            <?php if (!$records) : ?><p class="department-empty">No research areas have been published yet.</p><?php endif; ?>
        </section>
        <?php if ($selected_area) : $members = cic_research_area_faculty($selected_area, $faculty); ?>
        <section id="research-faculty" class="department-directory-section">
            <h2><?php echo esc_html($selected_area->post_title); ?></h2>
            <?php if ($selected_area->post_content) : ?><div class="entry-content"><?php echo apply_filters('the_content', $selected_area->post_content); ?></div><?php endif; ?>
            <h3 class="research-faculty-heading">Faculty working in this area</h3>
            <ul class="research-faculty-icons" aria-label="Faculty working in this research area">
                <?php foreach ($members as $member) :
                    $photo_url = esc_url($member['photo_url']);
                    $name_parts = preg_split('/\s+/u', trim($member['name']), -1, PREG_SPLIT_NO_EMPTY);
                    $initials = $name_parts ? mb_substr($name_parts[0], 0, 1) . (count($name_parts) > 1 ? mb_substr(end($name_parts), 0, 1) : '') : '';
                ?>
                <li><a class="research-faculty-link" href="<?php echo esc_url($member['profile_url']); ?>">
                    <span class="research-faculty-portrait" aria-hidden="true">
                        <?php if ($photo_url) : ?><img src="<?php echo $photo_url; ?>" alt="" width="112" height="112" loading="lazy"><?php else : ?><span><?php echo esc_html(mb_strtoupper($initials)); ?></span><?php endif; ?>
                    </span>
                    <span class="research-faculty-name"><?php echo esc_html($member['name']); ?></span>
                </a></li>
                <?php endforeach; ?>
            </ul>
            <?php if (!$members) : ?><p class="department-empty">No faculty members are currently listed for this area.</p><?php endif; ?>
        </section>
        <?php endif; ?>
        <?php else : ?>
        <?php
        $records_by_category = array();
        if ($type === 'cic_alumni') {
            foreach ($records as $record) {
                $data = (array) get_post_meta($record->ID, 'cic_directory_record', true);
                $category = $data['category'] ?? 'students';
                if (is_string($category) && isset($groups[$category])) {
                    $records_by_category[$category][] = $record;
                }
            }
        }
        foreach ($groups as $key => $label) :
            $items = $type === 'cic_alumni' ? ($records_by_category[$key] ?? array()) : $records;
        ?>
        <section id="<?php echo esc_attr($key); ?>" class="department-directory-section">
            <?php if ($type !== 'cic_staff') : ?><h2><?php echo esc_html($label); ?></h2><?php endif; ?>
            <?php if (!$items) : ?><p class="department-empty">No <?php echo esc_html(strtolower($label)); ?> records have been published yet.</p><?php else : ?>
            <div class="department-record-grid">
            <?php foreach ($items as $record) : $data = (array) get_post_meta($record->ID, 'cic_directory_record', true); ?>
                <article class="department-record-card<?php if ($type === 'cic_alumni') echo ' alumni-record-card'; ?>"<?php if ($type === 'cic_staff') : ?> data-staff-category="<?php echo esc_attr(isset($staff_categories[$data['category'] ?? '']) ? $data['category'] : 'other'); ?>" data-staff-search="<?php echo esc_attr($record->post_title . ' ' . ($data['role'] ?? '')); ?>"<?php endif; ?>>
                    <?php if ($type === 'cic_alumni') : ?><div class="department-record-photo alumni-record-photo"><?php if (has_post_thumbnail($record)) : ?><?php echo get_the_post_thumbnail($record, 'medium_large', array('loading' => 'lazy')); ?><?php else : ?><span class="alumni-no-photo" role="img" aria-label="No profile photo"><svg viewBox="0 0 64 64" aria-hidden="true"><circle cx="32" cy="21" r="12"/><path d="M9 58c1-13 10-21 23-21s22 8 23 21H9Z"/></svg></span><?php endif; ?></div><?php elseif (has_post_thumbnail($record)) : ?><div class="department-record-photo <?php echo $type === 'cic_lab' ? 'lab-photo' : ''; ?>"><?php echo get_the_post_thumbnail($record, 'medium_large', array('loading' => 'lazy')); ?></div><?php endif; ?>
                    <div class="department-record-copy"><h3><?php echo esc_html($record->post_title); ?></h3>
                    <?php foreach ($types[$type]['fields'] as $field_key => $field) :
                        if (empty($data[$field_key]) || in_array($field_key, array('category', 'url', 'faculty_ids'), true)) continue;
                    ?>
                        <p class="department-record-detail"><strong><?php echo esc_html($field[0]); ?>:</strong>
                        <?php if ($field[1] === 'email') : ?><a href="<?php echo esc_url('mailto:' . $data[$field_key]); ?>"><?php echo esc_html($data[$field_key]); ?></a>
                        <?php elseif ($field_key === 'phone') : ?><a href="<?php echo esc_url('tel:' . preg_replace('/[^+0-9]/', '', $data[$field_key])); ?>"><?php echo esc_html($data[$field_key]); ?></a>
                        <?php else : echo nl2br(esc_html($data[$field_key])); endif; ?></p>
                    <?php endforeach; ?>
                    <?php if (trim($record->post_content)) : ?><div class="entry-content department-record-description"><?php echo apply_filters('the_content', $record->post_content); ?></div><?php endif; ?>
                    <?php if (!empty($data['url'])) : ?><a class="department-record-link" href="<?php echo esc_url($data['url']); ?>"><?php echo $type === 'cic_lab' ? 'Visit lab website' : 'View public profile'; ?> &rarr;</a><?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
            </div><?php if ($type === 'cic_staff') : ?><p class="staff-directory-empty department-empty" hidden>No staff match these filters.</p><?php endif; ?><?php endif; ?>
        </section>
        <?php endforeach; ?>
        <?php endif; ?>
        <?php if ($type === 'cic_research_area') : ?>
        <?php get_template_part('template-parts/research-projects', null, array('projects' => cic_academic_projects($faculty))); ?>
        <div class="department-section-nav"><a href="<?php echo esc_url(home_url('/faculty/')); ?>">Faculty research &amp; publications &rarr;</a><a href="<?php echo esc_url(home_url('/laboratories/')); ?>">Laboratories &amp; facilities &rarr;</a></div>
        <?php endif; ?>
    </div>
</main>
<?php get_footer(); ?>
