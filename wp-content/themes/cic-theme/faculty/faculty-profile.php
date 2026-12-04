<?php
/** Individual faculty profile. All content comes from the existing saved records. */
if (!defined('ABSPATH')) exit;
$member = $single_member;
$projects = array();
$project_titles = array();
$normalize_title = static function ($title) { return strtolower(trim(preg_replace('/\s+/', ' ', $title))); };
foreach (cic_faculty_project_records($member['id']) as $record) {
    $data = (array) get_post_meta($record->ID, 'cic_record', true);
    $project_titles[] = $normalize_title($record->post_title);
    $projects[] = array('title' => $record->post_title, 'url' => get_permalink($record), 'sponsor' => $data['sponsor'] ?? '', 'status' => ($data['status'] ?? 'current') === 'completed' ? 'Completed' : 'Ongoing');
}
foreach ((array) $member['current_projects'] as $title) {
    if (!trim($title) || in_array($normalize_title($title), $project_titles, true)) continue;
    $project_titles[] = $normalize_title($title);
    $projects[] = array('title' => $title, 'url' => '', 'sponsor' => '', 'status' => '');
}
$publications = array();
foreach (array_values(array_filter((array) $member['selected_publications'])) as $index => $text) {
    $entry = array('title' => $text, 'details' => '', 'year' => '', 'order' => $index);
    // Parse only the explicit imported "title by citation (year)" format.
    if (preg_match('/^(.+?)\s+by\s+(.+)\s+\(((?:19|20)\d{2})\)\s*$/us', trim($text), $parts)) {
        $entry['title'] = trim($parts[1]);
        $entry['details'] = 'by ' . trim($parts[2]);
        $entry['year'] = $parts[3];
    }
    $publications[] = $entry;
}
usort($publications, static function ($a, $b) {
    return ((int) $b['year'] <=> (int) $a['year']) ?: ($a['order'] <=> $b['order']);
});
$sections = array();
foreach (array('research_areas' => array('interests', 'Research interests'), 'research_statement' => array('statement', 'Statement'), 'selected_publications' => array('publications', 'Publications')) as $key => $tab) {
    if (!empty($member[$key])) $sections[] = $tab;
}
if ($projects) $sections[] = array('projects', 'Projects');
if (!empty($member['bio'])) $sections[] = array('about', 'About');
if (!empty($member['education'])) $sections[] = array('education', 'Education');
?>
<div class="faculty-detail">
    <section class="faculty-detail-hero">
        <?php if ($member['cover_urls']) : ?>
        <div class="faculty-detail-covers" aria-hidden="true">
            <?php foreach ($member['cover_urls'] as $index => $url) : ?>
            <img src="<?php echo esc_url($url); ?>" alt="" <?php if ($index) echo 'hidden'; ?>>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
        <div class="faculty-detail-wrap">
            <h1><?php echo esc_html($member['name']); ?></h1>
            <p class="faculty-detail-role"><?php echo esc_html($member['designation']); ?></p>
        </div>
    </section>
    <?php if ($sections) : ?>
    <nav class="faculty-detail-tabs" aria-label="On this faculty profile">
        <div class="faculty-detail-wrap">
            <?php foreach ($sections as $tab) : ?><a href="#faculty-<?php echo esc_attr($tab[0]); ?>"><?php echo esc_html($tab[1]); ?></a><?php endforeach; ?>
        </div>
    </nav>
    <?php endif; ?>
    <div class="faculty-detail-wrap faculty-detail-layout">
        <div class="faculty-detail-content">
            <?php if (!empty($member['research_areas'])) : ?>
            <section class="faculty-detail-section" id="faculty-interests">
                <h2>Research interests</h2>
                <div class="faculty-detail-tags"><?php foreach ($member['research_areas'] as $area) : ?><span><?php echo esc_html($area); ?></span><?php endforeach; ?></div>
            </section>
            <?php endif; ?>
            <?php if (!empty($member['research_statement'])) : ?>
            <section class="faculty-detail-section" id="faculty-statement">
                <h2>Research statement</h2>
                <div class="faculty-detail-statement" id="faculty-statement-text"><?php echo wpautop(esc_html($member['research_statement'])); ?></div>
                <button class="faculty-detail-expand" type="button" data-statement-toggle aria-controls="faculty-statement-text" aria-expanded="false" hidden>Read more</button>
            </section>
            <?php endif; ?>
            <?php if ($publications) : ?>
            <section class="faculty-detail-section" id="faculty-publications">
                <h2>Selected publications</h2>
                <ul class="faculty-detail-list" id="faculty-publication-list" data-preview-list>
                    <?php foreach ($publications as $publication) : ?>
                    <li class="faculty-detail-publication">
                        <?php if ($publication['year']) : ?><span class="faculty-detail-year"><?php echo esc_html($publication['year']); ?></span><?php endif; ?>
                        <div><div class="faculty-detail-record-title"><?php echo esc_html($publication['title']); ?></div>
                        <?php if ($publication['details']) : ?><p class="faculty-detail-record-meta"><?php echo esc_html($publication['details']); ?></p><?php endif; ?></div>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <button class="faculty-detail-expand" type="button" data-list-toggle aria-controls="faculty-publication-list" aria-expanded="false" hidden>Show all <?php echo count($publications); ?></button>
            </section>
            <?php endif; ?>
            <?php if ($projects) : ?>
            <section class="faculty-detail-section" id="faculty-projects">
                <h2>Projects</h2>
                <ul class="faculty-detail-list" id="faculty-project-list" data-preview-list>
                    <?php foreach ($projects as $project) : ?>
                    <li>
                        <div class="faculty-detail-record-title"><?php if ($project['url']) : ?><a href="<?php echo esc_url($project['url']); ?>"><?php echo esc_html($project['title']); ?></a><?php else : echo esc_html($project['title']); endif; ?></div>
                        <?php if ($project['sponsor'] || $project['status']) : ?><p class="faculty-detail-record-meta"><?php echo esc_html(implode(' · ', array_filter(array($project['sponsor'], $project['status'])))); ?></p><?php endif; ?>
                    </li>
                    <?php endforeach; ?>
                </ul>
                <button class="faculty-detail-expand" type="button" data-list-toggle aria-controls="faculty-project-list" aria-expanded="false" hidden>Show all <?php echo count($projects); ?></button>
            </section>
            <?php endif; ?>
            <?php if (!empty($member['bio'])) : ?>
            <section class="faculty-detail-section" id="faculty-about"><h2>About</h2><?php echo wpautop(esc_html($member['bio'])); ?></section>
            <?php endif; ?>
            <?php if (!empty($member['education'])) : ?>
            <section class="faculty-detail-section" id="faculty-education"><h2>Education</h2><ul class="faculty-detail-list"><?php foreach (array_filter(array_map('trim', explode(';', $member['education']))) as $degree) : ?><li><?php echo esc_html($degree); ?></li><?php endforeach; ?></ul></section>
            <?php endif; ?>
        </div>
        <aside class="faculty-detail-card" aria-label="Faculty contact and profile links">
            <div class="faculty-detail-photo"><?php echo cic_render_faculty_photo($member, 'faculty-detail-portrait'); ?></div>
            <dl>
                <?php if ($member['email']) : ?><dt>Email</dt><dd><a href="mailto:<?php echo esc_attr($member['email']); ?>"><?php echo esc_html($member['email']); ?></a></dd><?php endif; ?>
                <?php if ($member['phone']) : ?><dt>Phone</dt><dd><a href="tel:<?php echo esc_attr($member['phone']); ?>"><?php echo esc_html($member['phone']); ?></a></dd><?php endif; ?>
                <?php if ($member['office']) : ?><dt>Office</dt><dd><?php echo esc_html($member['office']); ?></dd><?php endif; ?>
            </dl>
            <?php if ($member['email']) : ?><a class="faculty-detail-mail" href="mailto:<?php echo esc_attr($member['email']); ?>">Send an email</a><?php endif; ?>
            <div class="faculty-detail-links">
                <?php if ($member['iitkgp_profile_url']) : ?><a href="<?php echo esc_url($member['iitkgp_profile_url']); ?>" target="_blank" rel="noopener noreferrer">Institute profile<span class="screen-reader-text"> (opens in a new tab)</span></a><?php endif; ?>
                <div class="faculty-detail-social">
                <?php foreach ($member['social_links'] as $link) : if (empty($link['url']) || empty($link['label'])) continue; ?>
                <a href="<?php echo esc_url($link['url']); ?>" target="_blank" rel="noopener noreferrer" title="<?php echo esc_attr($link['label']); ?>" aria-label="<?php echo esc_attr($link['label'] . ' (opens in a new tab)'); ?>"><?php echo cic_social_symbol($link); ?></a>
                <?php endforeach; ?>
                </div>
                <?php if ($member['website_url']) : ?><a href="<?php echo esc_url($member['website_url']); ?>" target="_blank" rel="noopener noreferrer">Personal website<span class="screen-reader-text"> (opens in a new tab)</span></a><?php endif; ?>
            </div>
        </aside>
    </div>
</div>
