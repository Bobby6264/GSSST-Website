<?php
// Fallback index.php
get_header(); ?>
<main id="main-content" class="archive-fallback">
    <div class="container">
        <?php
        if ( have_posts() ) {
            while ( have_posts() ) {
                the_post();
                if (get_post_type() === 'cic_project') {
                    echo '<article class="project-preview">';
                    get_template_part('template-parts/project-preview', null, array(
                        'title' => cic_project_title(get_the_title()),
                        'url' => get_permalink(),
                        'summary' => cic_project_summary(get_post()),
                    ));
                    echo '</article>';
                } else {
                    the_title('<h1>', '</h1>');
                    the_content();
                }
            }
        }
        ?>
    </div>
</main>
<?php get_footer(); ?>

