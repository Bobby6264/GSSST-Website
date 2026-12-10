<?php
/** Explicit, repeat-safe migration: docker compose exec -T wordpress php < scripts/migrations/consolidate-academics.php */
if (PHP_SAPI !== 'cli') {
    exit();
}
require '/var/www/html/wp-load.php';
if (get_option('cic_academics_hub_v1')) {
    echo "Academics already consolidated; administrator edits preserved.\n";
    exit();
}
function cic_hub_paragraph($text)
{
    return '<!-- wp:paragraph --><p>' . $text . '</p><!-- /wp:paragraph -->' . "\n";
}
function cic_hub_heading($title, $anchor)
{
    return '<!-- wp:heading {"anchor":"' .
        $anchor .
        '"} --><h2 class="wp-block-heading" id="' .
        $anchor .
        '">' .
        esc_html($title) .
        '</h2><!-- /wp:heading -->' .
        "\n";
}
function cic_hub_buttons($links)
{
    $html = '<!-- wp:buttons --><div class="wp-block-buttons">';
    foreach ($links as $label => $url) {
        $html .=
            '<!-- wp:button {"className":"is-style-outline"} --><div class="wp-block-button is-style-outline"><a class="wp-block-button__link wp-element-button" href="' .
            esc_url($url) .
            '">' .
            esc_html($label) .
            '</a></div><!-- /wp:button -->';
    }
    return $html . '</div><!-- /wp:buttons -->' . "\n";
}
$hub = get_page_by_path('academics');
$content = cic_hub_paragraph(
    'Explore postgraduate study, research programmes and academic resources at the G.S. Sanyal School of Telecommunication.',
);
$content .= cic_hub_buttons([
    'M.Tech' => '#mtech',
    'Joint M.Tech / PhD' => '#joint-mtech-phd',
    'PhD' => '#phd',
    'M.S. by Research' => '#ms-research',
    'Academic resources' => '#resources',
]);
$programmes = [
    'mtech' => 'M.Tech — Wireless Communications and Networks',
    'joint-mtech-phd' => 'Joint M.Tech / PhD',
    'phd' => 'PhD Programme',
    'ms-research' => 'M.S. by Research',
];
foreach ($programmes as $slug => $title) {
    $page = get_page_by_path($slug);
    $content .=
        '<!-- wp:group {"className":"academic-programme-card"} --><div class="wp-block-group academic-programme-card">' .
        cic_hub_heading($title, $slug);
    if ($slug === 'mtech') {
        $content .= cic_hub_paragraph(
            'The official ERP lists Wireless Communications and Networks under GSSST with specialisation code GS1. View the semester-wise subjects, course codes, L–T–P and credits directly on the institute portal.',
        );
        $content .= cic_hub_buttons([
            'Course information · IIT Kharagpur ERP' =>
                'https://erp.iitkgp.ac.in/ERPWebServices/curricula/CurriculaSubjectsList.jsp?stuType=PG&splCode=GS1&curr_type=NEW',
        ]);
    } elseif ($slug === 'joint-mtech-phd') {
        $content .= cic_hub_paragraph(
            'Existing programme information is retained below as illustrative material. A separate GSSST Joint M.Tech / PhD curriculum link has not been verified.',
        );
    } else {
        $content .= cic_hub_paragraph(
            'Explore the School’s research areas and faculty. Programme-specific coursework and regulations should be confirmed with the School.',
        );
        $content .= cic_hub_buttons(['Research areas & faculty' => home_url('/research/')]);
    }
    if ($page && trim($page->post_content)) {
        // Namespace original in-page links and headings so combined content has no duplicate IDs.
        $old = preg_replace_callback(
            '/"anchor":"([^"]+)"|id="([^"]+)"|href="#([^"]+)"/',
            function ($m) use ($slug) {
                if (!empty($m[1])) {
                    return '"anchor":"' . $slug . '-' . $m[1] . '"';
                }
                if (!empty($m[2])) {
                    return 'id="' . $slug . '-' . $m[2] . '"';
                }
                return 'href="#' . $slug . '-' . $m[3] . '"';
            },
            $page->post_content,
        );
        $content .=
            '<!-- wp:details --><details class="wp-block-details"><summary>Existing programme details · illustrative content</summary>' .
            $old .
            '</details><!-- /wp:details -->';
    }
    $content .= '</div><!-- /wp:group -->' . "\n";
}
$content .=
    '<!-- wp:group {"className":"academic-programme-card"} --><div class="wp-block-group academic-programme-card">' .
    cic_hub_heading('Academic resources', 'resources');
$content .= cic_hub_buttons([
    'Official PG specialisation directory' =>
        'https://erp.iitkgp.ac.in/ERPWebServices/curricula/specialisationList_new_curr.jsp?stuType=PG',
    'GSSST · Institute information' => 'https://www.iitkgp.ac.in/department/GS',
    'Curriculum · local examples' => home_url('/curriculum/'),
    'Timetable & schedules · local examples' => home_url('/timetable/'),
    'Academic calendar · local examples' => home_url('/academic-calendar/'),
]);
$content .= cic_hub_paragraph(
    'The local curriculum, timetable and calendar pages contain illustrative examples. Use the official ERP for published M.Tech course information.',
);
$content .= '</div><!-- /wp:group -->';
$post = [
    'post_type' => 'page',
    'post_status' => 'publish',
    'post_title' => 'Academics',
    'post_name' => 'academics',
    'post_content' => $content,
];
if ($hub) {
    wp_save_post_revision($hub->ID);
    update_post_meta($hub->ID, 'cic_before_academics_hub', $hub->post_content);
    $post['ID'] = $hub->ID;
}
$id = wp_insert_post($post, true);
if (is_wp_error($id)) {
    throw new RuntimeException($id->get_error_message());
}
update_post_meta($id, '_wp_page_template', 'page-academics.php');
foreach ($programmes as $slug => $title) {
    $page = get_page_by_path($slug);
    if ($page) {
        update_post_meta($page->ID, 'cic_academics_hub_anchor', $slug);
    }
}
$header = cic_get_header_settings();
update_option('cic_before_academics_hub_header', $header);
foreach ($header['nav_headings'] as &$heading) {
    if (strcasecmp(trim($heading['title']), 'Academics') !== 0) {
        continue;
    }
    $heading['url'] = get_permalink($id);
    $heading['subheadings'] = [];
}
unset($heading);
update_option('cic_header_settings', $header);
// Update only known internal academic destinations, preserving custom administrator URLs.
$map = [home_url('/#academics') => get_permalink($id)];
foreach ($programmes as $slug => $title) {
    $map[home_url('/' . $slug . '/')] = get_permalink($id) . '#' . $slug;
}
$walk = function (&$items) use (&$walk, $map) {
    foreach ($items as $key => &$value) {
        if (is_array($value)) {
            $walk($value);
        } elseif (($key === 'url' || $key === 'link') && is_string($value) && isset($map[$value])) {
            $value = $map[$value];
        }
    }
    unset($value);
};
foreach (['cic_footer_settings', 'cic_hero_settings', 'cic_academics_settings'] as $option) {
    $settings = get_option($option, []);
    if (is_array($settings)) {
        $walk($settings);
        update_option($option, $settings);
    }
}
update_option('cic_academics_hub_v1', 1);
echo "Academics consolidated. Edit all text and links under Pages → Academics (ID $id). Original programme records preserved.\n";
