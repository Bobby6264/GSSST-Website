<?php $is_events = !empty($args['is_events']); ?>
        <svg class="announcement-hero-field" viewBox="0 0 1200 320" preserveAspectRatio="none" aria-hidden="true" focusable="false">
            <path d="M0 224C140 224 175 98 340 98s211 147 374 147S1010 70 1200 70"/>
            <path d="M0 252C150 252 194 122 348 122s206 146 363 146S1003 92 1200 92"/>
            <path d="M0 278C160 278 214 146 356 146s201 145 352 145S996 114 1200 114"/>
        </svg>
        <svg class="announcement-hero-art<?php if (!$is_events) {
            echo ' announcement-hero-art-full';
        } ?>" viewBox="0 0 600 250" <?php if (!$is_events) {
    echo 'preserveAspectRatio="none"';
} ?> aria-hidden="true" focusable="false">
            <?php if ($is_events): ?>
                <g class="announcement-hero-faint">
                    <path data-event-leg d="M22 192H150l37-37h63l80-10"/>
                    <path data-event-leg d="M589 39h-52l-52 52h-75l-80 54"/>
                    <path data-event-leg d="M586 205h-49l-38-38h-89l-80-22"/>
                    <path data-event-leg d="M110 54h48l61 61h32l79 30"/>
                    <circle cx="22" cy="192" r="4"/><circle cx="110" cy="54" r="4"/>
                    <circle cx="589" cy="39" r="4"/><circle cx="586" cy="205" r="4"/>
                </g>
                <rect x="250" y="55" width="160" height="145" rx="16"/>
                <path d="M250 94h160M287 43v28M373 43v28"/>
                <path class="announcement-hero-faint" d="M269 130h122m-122 31h122m-102-50v70m41-70v70m41-70v70"/>
                <circle class="announcement-hero-accent" data-event-center cx="330" cy="145" r="6"/>
            <?php else: ?>
                <path class="announcement-hero-faint" d="M0 55h600M0 100h600M0 145h600M0 190h600M50 34v182m83-182v182m83-182v182m84-182v182m84-182v182m83-182v182m83-182v182"/>
                <path data-news-graph vector-effect="non-scaling-stroke" d="M0 164H30L62 88l33 54h34l36-82 40 110h31l29-61 42 92h27l34-131 35 75h31l29-78 37 107h31l25-104 25 48h19"/>
                <?php foreach (
                    [[62, 88], [165, 60], [265, 109], [368, 70], [463, 67], [556, 70]]
                    as [$x, $y]
                ): ?>
                    <circle class="announcement-hero-accent" data-news-marker cx="<?php echo esc_attr(
                        $x,
                    ); ?>" cy="<?php echo esc_attr($y); ?>" r="3"/>
                <?php endforeach; ?>
            <?php endif; ?>
        </svg>
