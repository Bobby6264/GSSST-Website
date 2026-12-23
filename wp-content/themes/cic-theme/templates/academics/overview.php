<?php
get_header(); ?>
<main id="main-content" class="department-content-page academics-overview">
    <?php while (have_posts()):
        the_post(); ?>
    <header class="department-page-hero academics-hero">
        <canvas class="academics-hero-canvas" aria-hidden="true"></canvas>
        <div class="container">
            <h1><?php the_title(); ?></h1>
        </div>
    </header>
    <div class="container programme-content entry-content">
        <section class="academic-programme-card">
            <h2>Academic statistics</h2>
            <p>Explore the school's research projects, publications, laboratories and people.</p>
            <div class="academic-card-actions">
                <a class="academic-card-button" href="<?= esc_url(home_url('/academics/statistics/')) ?>">View statistics →</a>
            </div>
        </section>
        <?php $department_calendar = cic_academic_card_data(0); ?>
        <?php if ($department_calendar['external_url']): ?>
        <section class="academic-programme-card" aria-labelledby="department-calendar-title">
            <h2 id="department-calendar-title">Department Calendar</h2>
            <div class="academic-card-actions"><a class="academic-card-button" href="<?php echo esc_url(
                $department_calendar['external_url'],
            ); ?>" target="_blank" rel="noopener noreferrer">View Department Calendar</a></div>
        </section>
        <?php endif; ?>
        <section class="academic-programme-card" aria-labelledby="iit-calendar-title">
            <h2 id="iit-calendar-title">IIT Kharagpur Academic Calendar</h2>
            <div class="academic-card-actions"><a class="academic-card-button" href="https://www.iitkgp.ac.in/academic-calendar-ug" target="_blank" rel="noopener noreferrer">View IIT Kharagpur Calendar</a></div>
        </section>
        <?php foreach (
            get_posts([
                'post_type' => 'cic_academic_card',
                'post_status' => 'publish',
                'numberposts' => -1,
                'orderby' => ['menu_order' => 'ASC', 'ID' => 'ASC'],
            ])
            as $card
        ):

            $data = cic_academic_card_data($card->ID);
            $pdf = cic_academic_pdf($data['pdf_id']);
            $pdf_title = $pdf
                ? ($data['pdf_label'] !== ''
                    ? $data['pdf_label']
                    : cic_academic_pdf_filename($data['pdf_id']))
                : '';
            ?>
        <section class="academic-programme-card" id="<?php echo esc_attr(
            $card->post_name,
        ); ?>" aria-labelledby="academic-card-<?php echo absint($card->ID); ?>">
            <h2 id="academic-card-<?php echo absint($card->ID); ?>"><?php echo esc_html(
    $card->post_title,
); ?></h2>
            <?php if (
                $data['description']
            ): ?><div class="academic-card-description"><?php echo wpautop(
    esc_html($data['description']),
); ?></div><?php endif; ?>
            <?php if (
                $data['links'] ||
                $pdf ||
                $data['external_url']
            ): ?><div class="academic-card-actions">
                <?php foreach ($data['links'] as $link): ?>
                <a class="academic-card-button" href="<?php echo esc_url(
                    $link['url'],
                ); ?>"><?php echo esc_html($link['label']); ?></a>
                <?php endforeach; ?>
                <?php if ($pdf): ?>
                <a class="academic-card-button academic-pdf-button" href="<?php echo esc_url(
                    $pdf,
                ); ?>" data-academic-pdf data-pdf-title="<?php echo esc_attr(
    $pdf_title,
); ?>"><?php echo esc_html($pdf_title); ?></a>
                <?php endif; ?>
                <?php if (
                    $data['external_url']
                ): ?><a class="academic-card-button" href="<?php echo esc_url(
    $data['external_url'],
); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html(
    $data['external_label'] !== '' ? $data['external_label'] : 'Open link',
); ?></a><?php endif; ?>
            </div><?php endif; ?>
        </section>
        <?php
        endforeach; ?>
    </div>
    <?php
    endwhile; ?>
</main>
<dialog id="academic-pdf-dialog" class="academic-pdf-dialog" aria-labelledby="academic-pdf-title">
    <div class="academic-pdf-toolbar">
        <h2 id="academic-pdf-title">Document</h2>
        <div class="academic-pdf-tools">
            <a data-pdf-open target="_blank" rel="noopener">Open in new tab</a>
            <a data-pdf-download download>Download PDF</a>
            <button type="button" data-pdf-close aria-label="Close PDF viewer">Close <span aria-hidden="true">×</span></button>
        </div>
    </div>
    <p class="academic-pdf-hint">Read the document below. If the preview is unavailable, open it in a new tab.</p>
    <div class="academic-pdf-controls" aria-label="Document controls">
        <button type="button" data-pdf-prev aria-label="Previous page">← Previous</button>
        <span data-pdf-page aria-live="polite"></span>
        <button type="button" data-pdf-next aria-label="Next page">Next →</button>
        <label>Zoom <select data-pdf-zoom><option value="fit">Fit width</option><option value="0.75">75%</option><option value="1">100%</option><option value="1.5">150%</option><option value="2">200%</option></select></label>
    </div>
    <p class="academic-pdf-status" data-pdf-status role="status">Loading document…</p>
    <div class="academic-pdf-pages" tabindex="0" aria-label="PDF page">
        <canvas aria-label="Document page"></canvas>
        <div class="screen-reader-text" data-pdf-text></div>
    </div>
</dialog>
<?php get_footer(); ?>
