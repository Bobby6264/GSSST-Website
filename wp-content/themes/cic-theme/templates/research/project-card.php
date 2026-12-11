<?php
/** A project listing displays only its title and explicitly saved summary. */
if (!defined('ABSPATH')) {
    exit();
} ?>
<h3 class="project-preview-title">
    <?php if (!empty($args['url'])): ?>
        <a href="<?php echo esc_url($args['url']); ?>"><?php echo esc_html($args['title']); ?></a>
    <?php else: ?>
        <?php echo esc_html($args['title']); ?>
    <?php endif; ?>
</h3>
<?php if ($args['summary'] !== ''): ?>
    <p class="project-preview-summary"><?php echo esc_html($args['summary']); ?></p>
<?php endif; ?>
