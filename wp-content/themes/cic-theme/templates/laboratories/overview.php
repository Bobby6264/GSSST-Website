<?php
/** Single laboratory with its administrator-managed gallery and details. */
get_header(); ?>
<main id="main-content" class="laboratories-page laboratory-detail-page">
    <?php while (have_posts()):

        the_post();
        $source_id = is_page()
            ? absint(get_post_meta(get_the_ID(), '_cic_laboratory_source', true))
            : get_the_ID();
        $data = (array) get_post_meta($source_id, 'cic_directory_record', true);
        $preview = empty($data['description']) ? get_post_meta($source_id, '_cic_laboratory_preview', true) : [];
        $preview = is_array($preview) ? $preview : [];
        $data = array_replace($preview, $data);
        $is_open = !post_password_required();
        $photos = array_values(array_filter((array) ($data['photos'] ?? []), 'wp_attachment_is_image'));
        $gallery_loop = $photos;
        while ($gallery_loop && count($gallery_loop) < 8) {
            $gallery_loop = array_merge($gallery_loop, $photos);
        }
        $students = array_intersect_key(
            cic_laboratory_students(),
            array_flip(array_map('absint', (array) ($data['student_ids'] ?? []))),
        );
        $other_labs = get_posts([
            'post_type' => 'cic_lab',
            'post_status' => 'publish',
            'post__not_in' => [$source_id],
            'numberposts' => 3,
            'orderby' => 'title',
            'order' => 'ASC',
        ]);
        ?>
        <article <?php post_class('laboratory-detail'); ?>>
            <header class="laboratory-hero">
                <div class="container laboratory-hero-inner">
                    <div>
                        <a class="laboratory-back" href="<?php echo esc_url(
                            cic_laboratories_section_url(),
                        ); ?>"><span aria-hidden="true">←</span> All laboratories</a>
                        <h1><?php echo esc_html(get_the_title($source_id)); ?></h1>
                    </div>
                    <div class="laboratory-hero-art" aria-hidden="true"><?php echo cic_laboratory_icon_markup($source_id); ?></div>
                </div>
            </header>
            <?php if ($is_open && $photos): ?>
                <section class="laboratory-gallery" aria-label="Laboratory photos" tabindex="0">
                    <div class="laboratory-gallery-track">
                        <?php foreach ([false, true] as $duplicate): ?>
                            <div class="laboratory-gallery-group"<?php echo $duplicate ? ' aria-hidden="true"' : ''; ?>>
                                <?php foreach ($gallery_loop as $index => $photo): ?>
                                    <figure<?php echo $index >= count($photos) ? ' aria-hidden="true"' : ''; ?>>
                                        <?php echo wp_get_attachment_image($photo, 'large', false, ['loading' => 'lazy',
                                            'style' => cic_image_frame_style($data['frames']['photos'][$photo] ?? []),
                                        ]); ?>
                                    </figure>
                                <?php endforeach; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
            <div class="container laboratories-content laboratory-detail-layout" id="laboratory-overview">
                <div class="laboratory-main">
                    <?php if ($is_open && !empty($data['description'])): ?>
                        <section class="laboratory-overview" aria-labelledby="lab-overview-title">
                            <h2 id="lab-overview-title">Overview</h2>
                            <?php if ($preview): ?><small class="laboratory-sample-label">Sample lab details and assignments</small><?php endif; ?>
                            <?php echo wpautop(esc_html($data['description'])); ?>
                        </section>
                        <?php if (!empty($data['facilities'])): ?>
                            <section class="laboratory-section" aria-labelledby="lab-facilities-title">
                                <h2 id="lab-facilities-title">Facilities and equipment</h2>
                                <ul class="laboratory-equipment">
                                    <?php foreach (preg_split('/[\r\n,]+/', $data['facilities'], -1, PREG_SPLIT_NO_EMPTY) as $facility): ?>
                                        <li><?php echo esc_html(trim($facility)); ?></li>
                                    <?php endforeach; ?>
                                </ul>
                            </section>
                        <?php endif; ?>
                        <section class="laboratory-section" aria-labelledby="lab-supervisors-title">
                            <h2 id="lab-supervisors-title">Faculty supervisors</h2>
                            <div class="laboratory-people">
                                <?php foreach ((array) ($data['supervisors'] ?? []) as $id):
                                    $faculty = cic_get_faculty_member((int) $id);
                                    if (!$faculty) continue;
                                    ?>
                                    <a class="laboratory-person" href="<?php echo esc_url(add_query_arg('member', (int) $id, home_url('/faculty/'))); ?>">
                                        <span class="laboratory-avatar" aria-hidden="true"><?php echo cic_render_faculty_photo($faculty, 'laboratory-portrait'); ?></span>
                                        <span><strong><?php echo esc_html($faculty['name']); ?></strong>
                                            <?php if (!empty($faculty['designation'])): ?><small><?php echo esc_html($faculty['designation']); ?></small><?php endif; ?>
                                        </span>
                                        <span class="laboratory-person-arrow" aria-hidden="true">↗</span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        </section>
                        <section class="laboratory-section" aria-labelledby="lab-students-title">
                            <h2 id="lab-students-title">Research students</h2>
                            <?php if ($students): ?>
                                <div class="laboratory-people">
                                    <?php foreach ($students as $student): ?>
                                        <div class="laboratory-person">
                                            <span class="laboratory-avatar" aria-hidden="true">
                                                <?php if (!empty($student['photo_id'])):
                                                    echo wp_get_attachment_image($student['photo_id'], 'thumbnail', false, [
                                                        'alt' => '', 'style' => cic_image_frame_style($student['photo_frame'] ?? []),
                                                    ]);
                                                else:
                                                    echo esc_html(mb_strtoupper(mb_substr($student['name'], 0, 1)));
                                                endif; ?>
                                            </span>
                                            <span><strong><?php echo esc_html($student['name']); ?></strong>
                                                <small><?php echo esc_html($student['degree']); ?></small>
                                            </span>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php elseif (!empty($data['students'])):
                                echo wpautop(esc_html($data['students']));
                            endif; ?>
                        </section>
                    <?php endif; ?>
                    <?php if (!$is_open): ?>
                        <?php echo get_the_password_form(); ?>
                    <?php endif; ?>
                </div>
                <?php if ($is_open): ?>
                    <aside class="laboratory-sidebar" aria-label="Laboratory resources">
                        <?php if (!empty($data['description'])): ?>
                            <section class="laboratory-side-card laboratory-essentials">
                                <h2>Lab essentials</h2>
                                <dl>
                                    <div><dt><i class="fas fa-location-dot" aria-hidden="true"></i> Room</dt><dd><?php echo esc_html($data['room']); ?></dd></div>
                                    <div><dt><i class="fas fa-clock" aria-hidden="true"></i> Opening hours</dt><dd><?php echo esc_html($data['opens'] . ' – ' . $data['closes']); ?></dd></div>
                                    <div><dt><i class="fas fa-key" aria-hidden="true"></i> Access and booking</dt><dd><?php echo esc_html($data['access']); ?></dd></div>
                                </dl>
                            </section>
                        <?php endif; ?>
                        <?php if ($other_labs): ?>
                            <nav class="laboratory-side-card" aria-label="Other laboratories">
                                <h2>Other laboratories</h2>
                                <ul>
                                    <?php foreach ($other_labs as $other_lab): ?>
                                        <li><a href="<?php echo esc_url(
                                            cic_laboratory_destination($other_lab),
                                        ); ?>"><?php echo esc_html(
    $other_lab->post_title,
); ?> <span aria-hidden="true">→</span></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </nav>
                        <?php endif; ?>
                    </aside>
                <?php endif; ?>
            </div>
        </article>
    <?php
    endwhile; ?>
</main>
<?php get_footer(); ?>
