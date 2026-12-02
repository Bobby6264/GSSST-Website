<?php
/** Compact, progressively enhanced project cards. No sample project copy is generated. */
if (!defined('ABSPATH')) exit;
$projects = $args['projects'] ?? array();
?>
<section id="projects" class="department-directory-section research-projects" aria-labelledby="research-projects-title">
    <div class="research-projects-heading">
        <div><p class="research-eyebrow">Research at GSSST</p><h2 id="research-projects-title">Department projects</h2></div>
        <div class="research-project-search" hidden>
            <label class="research-sr-only" for="research-project-search">Search projects by title, faculty or sponsor</label>
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
            <input type="search" id="research-project-search" placeholder="Search projects…" autocomplete="off">
        </div>
    </div>
    <div class="research-project-controls" hidden>
        <div class="research-project-filters" role="group" aria-label="Filter projects by status">
            <button type="button" data-project-filter="all" aria-pressed="true">All projects</button>
            <button type="button" data-project-filter="current" aria-pressed="false">Ongoing</button>
            <button type="button" data-project-filter="completed" aria-pressed="false">Completed</button>
        </div>
        <p class="research-project-results" role="status" aria-live="polite" aria-atomic="true"></p>
    </div>
    <div class="research-project-grid" id="research-project-grid">
        <?php foreach ($projects as $index => $project) :
            $status = $project['status'] === 'completed' ? 'completed' : 'current';
            $lead = trim($project['lead'] ?? '');
            $words = preg_split('/\s+/u', $lead, -1, PREG_SPLIT_NO_EMPTY);
            $initials = '';
            foreach (array_slice($words, 0, 2) as $word) $initials .= mb_substr($word, 0, 1);
            $description = trim(wp_strip_all_tags($project['description'] ?? ''));
            $sponsor = trim($project['sponsor'] ?? '');
            $search = implode(' ', array($project['title'], $lead, $description, $sponsor)); ?>
        <article class="research-project-card" data-project-status="<?php echo esc_attr($status); ?>" data-project-search="<?php echo esc_attr($search); ?>" aria-labelledby="research-project-<?php echo absint($index); ?>">
            <div class="research-project-status <?php echo esc_attr($status); ?>"><span aria-hidden="true"></span><?php echo $status === 'completed' ? 'Completed' : 'Ongoing'; ?></div>
            <h3 id="research-project-<?php echo absint($index); ?>"><a href="<?php echo esc_url($project['url']); ?>"><?php echo esc_html($project['title']); ?></a></h3>
            <?php if ($description) : ?><p class="research-project-summary"><?php echo esc_html($description); ?></p><?php endif; ?>
            <?php if ($sponsor) : ?><p class="research-project-sponsor">Sponsor: <?php echo esc_html($sponsor); ?></p><?php endif; ?>
            <footer class="research-project-footer">
                <?php if ($lead) : ?><div class="research-project-lead"><span class="research-project-initials" aria-hidden="true"><?php echo esc_html(mb_strtoupper($initials)); ?></span>
                    <?php if (!empty($project['faculty_url'])) : ?><a href="<?php echo esc_url($project['faculty_url']); ?>"><?php echo esc_html($lead); ?></a><?php else : ?><span><?php echo esc_html($lead); ?></span><?php endif; ?>
                </div><?php endif; ?>
                <a class="research-project-open" href="<?php echo esc_url($project['url']); ?>">View project<span class="research-sr-only">: <?php echo esc_html($project['title']); ?></span></a>
            </footer>
        </article>
        <?php endforeach; ?>
    </div>
    <p class="research-project-empty department-empty" hidden>No projects match your search or selected status.</p>
    <div class="research-project-more" hidden><button type="button" aria-controls="research-project-grid">Load more projects</button></div>
    <?php if (!$projects) : ?><p class="department-empty">No projects have been published yet.</p><?php endif; ?>
</section>
