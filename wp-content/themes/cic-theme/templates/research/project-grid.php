<?php
/** Compact, progressively enhanced project cards. No sample project copy is generated. */
if (!defined('ABSPATH')) {
    exit();
}
$projects = $args['projects'] ?? [];
?>
<section id="projects" class="department-directory-section research-projects" aria-labelledby="research-projects-title">
    <div class="research-projects-heading">
        <h2 class="project-list-title" id="research-projects-title">Department projects</h2>
        <div class="research-project-search" hidden>
            <label class="research-sr-only" for="research-project-search">Search projects by title, faculty or sponsor</label>
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/></svg>
            <input type="search" id="research-project-search" placeholder="Search projects or faculty…" autocomplete="off">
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
        <?php foreach ($projects as $project):

            $status = $project['status'] === 'completed' ? 'completed' : 'current';
            $search = implode(
                ' ',
                array_merge(
                    [
                        $project['title'],
                        $project['lead'] ?? '',
                        $project['summary'],
                        $project['sponsor'] ?? '',
                    ],
                    $project['faculty_names'],
                ),
            );
            ?>
            <article class="research-project-card project-preview" data-project-status="<?php echo esc_attr(
                $status,
            ); ?>" data-project-search="<?php echo esc_attr($search); ?>">
                <p class="research-project-status"><?php echo $status === 'completed'
                    ? 'Completed'
                    : 'Ongoing'; ?></p>
                <?php get_template_part('templates/research/project-card', null, $project); ?>
                <?php if ($project['faculty_names']): ?>
                    <p class="research-project-faculty"><?php echo esc_html(
                        implode(', ', $project['faculty_names']),
                    ); ?></p>
                <?php endif; ?>
            </article>
        <?php
        endforeach; ?>
    </div>
    <p class="research-project-empty department-empty" hidden>No projects match your search or selected status.</p>
    <div class="research-project-more" hidden><button type="button" aria-controls="research-project-grid">Load more projects</button></div>
    <?php if (
        !$projects
    ): ?><p class="department-empty">No projects have been published yet.</p><?php endif; ?>
</section>
