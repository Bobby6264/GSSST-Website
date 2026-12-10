<?php
/** Replace the original lab placeholders with editable, sourced WordPress blocks. */
if (PHP_SAPI !== 'cli') {
    exit();
}
require '/var/www/html/wp-load.php';

$institute = 'https://www.iitkgp.ac.in/department/GS';
$curriculum =
    'https://erp.iitkgp.ac.in/ERPWebServices/curricula/CurriculaSubjectsList.jsp?curr_type=NEW&splCode=GS1&stuType=PG';
$annual_2015 =
    'https://www.iitsystem.ac.in/sites/default/files/annualreport/1/AnnualReport-2015-16.pdf#page=36';
$annual_2018 =
    'https://www.iitsystem.ac.in/sites/default/files/annualreport/1/iit%20kgp%20ar%2018-19_iitkgp.pdf#page=36';
$annual_2019 =
    'https://www.iitsystem.ac.in/sites/default/files/annualreport/1/iit%20kgp%20ar%202019-20%20hindi%20%26%20english%20combine_iitkgp.pdf#page=280';
$brochure = 'https://gateoffice.iitkgp.ac.in/jmp/docs/JMP_Brochure_Final.pdf#page=49';

$labs = [
    'hardware-laboratory' => [
        'summary' =>
            'The Hardware Laboratory brings the physical side of telecommunications into focus, from signals and RF hardware to practical measurements.',
        'sections' => [
            [
                'Communications hardware',
                'A radio link becomes a physical system through its transmitter, receiver and the measurements that connect the two. Hardware experiments let students compare what they expect from a communication system with what they can observe on a real signal path.',
            ],
            [
                'Postgraduate laboratory work',
                'The Wireless Communications and Networks curriculum lists Communications Hardware Laboratory (TE69001) as a core practical course. The Institute’s postgraduate brochure also describes hardware experiments as a complement to lecture-based teaching.',
                ['Official curriculum' => $curriculum, 'Postgraduate brochure' => $brochure],
            ],
            [
                'Hardware facilities documented by the School',
                'IIT Kharagpur’s 2015–16 annual report records the School’s acquisition of software-defined RF transceivers, vector signal transceiver equipment and baseband development modules. These are historical acquisitions reported for GSSST as a whole.',
                ['IIT Kharagpur Annual Report 2015–16' => $annual_2015],
            ],
        ],
    ],
    'mspc-lab' => [
        'summary' =>
            'Explore the MSPC Lab in the wider context of the School’s work on signal processing, communication algorithms and simulation.',
        'sections' => [
            [
                'MSPC Lab at GSSST',
                'IIT Kharagpur lists MSPC Lab as one of the School’s four laboratories. The School’s published research areas include signal processing for communication, VLSI signal processing and physical-layer communications.',
                ['Institute department directory' => $institute],
            ],
            [
                'From models to simulation',
                'A communication model makes it possible to study how a receiver behaves as noise or other channel conditions change. Simulation lets researchers compare algorithms under the same assumptions before testing with physical hardware.',
            ],
            [
                'Related postgraduate work',
                'The programme combines laboratory work in communications simulation with study of communications signal processing and algorithms. The official curriculum gives the current course names and structure.',
                ['Official curriculum' => $curriculum],
            ],
        ],
    ],
    'network-lab' => [
        'summary' =>
            'Explore communications beyond the radio link, including broadband access, network planning and the infrastructure that connects users and services.',
        'sections' => [
            [
                'Networks and broadband access',
                'Network engineering asks how individual links work together to deliver a service. Access capacity, traffic demand and the placement of processing can all affect performance, even when the underlying radio link remains the same.',
            ],
            [
                'Network systems reported by GSSST',
                'The 2018–19 annual report describes GSSST acquiring workstations, switches and routers for distributed radio access network development. The subsequent annual report documents the School’s Next Generation Wireless Communication Laboratory, including a distributed RAN setup and cloud and edge networking.',
                [
                    'IIT Kharagpur Annual Report 2018–19' => $annual_2018,
                    'IIT Kharagpur Annual Report 2019–20' => $annual_2019,
                ],
            ],
            [
                'Related teaching',
                'The Wireless Communications and Networks curriculum covers broadband access and telecommunications network planning. The School also lists computer communication, optical networks, and radio access networks among its research areas.',
                [
                    'Official curriculum' => $curriculum,
                    'Institute department directory' => $institute,
                ],
            ],
        ],
    ],
    'project-lab' => [
        'summary' =>
            'Explore how telecommunications project work brings research questions, system design, experimentation and evaluation together.',
        'sections' => [
            [
                'From question to evidence',
                'A telecommunications project starts with a clear question and a way to measure the outcome. A system model, simulation or prototype can then be used to test the design, compare results and document the trade-offs.',
            ],
            [
                'Postgraduate projects',
                'The Wireless Communications and Networks curriculum includes project work. The Institute’s postgraduate brochure describes the School’s funded research and the connection between postgraduate study and research in wireless communications, signal processing and networks.',
                ['Official curriculum' => $curriculum, 'Postgraduate brochure' => $brochure],
            ],
            [
                'Explore current research',
                'The School’s research directory brings together research areas, faculty profiles and projects. Use it to explore related work and identify the faculty involved.',
                ['School research and projects' => home_url('/research/#projects')],
            ],
        ],
    ],
];

function cic_lab_design_section($title, $text, $links = [])
{
    $section =
        '<!-- wp:group --><div class="wp-block-group">' .
        '<!-- wp:heading --><h2 class="wp-block-heading">' .
        esc_html($title) .
        '</h2><!-- /wp:heading -->' .
        '<!-- wp:paragraph --><p>' .
        esc_html($text) .
        '</p><!-- /wp:paragraph -->';
    foreach ($links as $label => $url) {
        $section .=
            '<!-- wp:paragraph --><p><a href="' .
            esc_url($url) .
            '">' .
            esc_html($label) .
            '</a></p><!-- /wp:paragraph -->';
    }
    return $section . '</div><!-- /wp:group -->';
}

$placeholder = 'Listed on IIT Kharagpur’s GSSST page.';
$errors = 0;
foreach ($labs as $slug => $design) {
    $lab = get_page_by_path($slug, OBJECT, 'cic_lab');
    if (!$lab) {
        fwrite(
            STDERR,
            "Missing lab: $slug
",
        );
        $errors++;
        continue;
    }
    $saved_text = trim(wp_strip_all_tags($lab->post_content));
    if ($saved_text !== '' && $saved_text !== $placeholder) {
        echo "Preserved edited lab: $slug
";
        continue;
    }
    $sections = [];
    foreach ($design['sections'] as $section) {
        $sections[] = cic_lab_design_section(...$section);
    }
    if ($lab->post_content !== '') {
        add_post_meta(
            $lab->ID,
            '_cic_original_laboratory_content',
            wp_slash($lab->post_content),
            true,
        );
    }
    $result = wp_update_post(
        wp_slash([
            'ID' => $lab->ID,
            'post_excerpt' => $lab->post_excerpt !== '' ? $lab->post_excerpt : $design['summary'],
            'post_content' => implode("\n\n", $sections),
        ]),
        true,
    );
    if (is_wp_error($result)) {
        fwrite(STDERR, "$slug: " . $result->get_error_message() . "\n");
        $errors++;
        continue;
    }
    echo "Updated $slug\n";
}
exit($errors ? 1 : 0);
