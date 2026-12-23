<?php
namespace GSSST\Review;
defined('ABSPATH') || exit();

function download($filters)
{
    [$rows, $stats] = report($filters);
    $names = faculty();
    $types = array_merge(...array_values(TYPES));
    $summary = [['Activity', 'Count', 'Amount (INR lakh)', 'Q1 journals']];
    foreach ($stats as $key => [$count, $amount, $q1]) {
        $summary[] = [
            $types[$key],
            $count,
            $amount === null ? '' : $amount / 100000,
            $key === 'journal' ? $q1 : '',
        ];
    }
    $summary[] = ['Matching entries', count($rows)];
    $summary[] = ['Date basis', $filters['basis'] ?? 'activity'];
    $summary[] = ['From', $filters['from'] ?? '' ?: 'Beginning'];
    $summary[] = ['Through', $filters['to'] ?? '' ?: current_time('Y-m-d')];
    $summary[] = [
        'Faculty',
        empty($filters['people'])
            ? 'All faculty'
            : member_names(['members' => $filters['people']], $names),
    ];
    $details = [
        [
            'Activity date',
            'Activity',
            'Title',
            'Faculty',
            'Faculty owner',
            'Reference / DOI',
            'PI',
            'Agency / venue / partner',
            'Amount (INR lakh)',
            'Receipt date',
            'Quartile',
            'Ranking source',
            'Ranking year',
            'Output',
            'Visit end',
            'Added',
            'Updated',
        ],
    ];
    foreach ($rows as $r) {
        $details[] = [
            $r['activity'],
            $types[$r['kind']],
            $r['title'],
            member_names($r, $names),
            $names[$r['owner']] ?? 'Former faculty',
            $r['reference'],
            $r['pi'] ?? '',
            $r['partner'] ?? '',
            ($r['amount'] ?? '') === '' ? '' : (float) $r['amount'],
            $r['receipt'] ?? '',
            $r['quartile'] ?? '',
            $r['source'] ?? '',
            $r['ranking'] ?? '',
            $r['output'] ?? '',
            $r['end'] ?? '',
            $r['added'],
            $r['updated'],
        ];
    }
    $file = wp_tempnam('review.xlsx');
    try {
        workbook($file, [$summary, $details]);
        nocache_headers();
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="academic-review.xlsx"');
        readfile($file);
    } finally {
        if ($file) {
            unlink($file);
        }
    }
    exit();
}

// Write OOXML directly with the WordPress image's ZipArchive. User text is always
// an inline string, never a formula or an external relationship.
function workbook($file, $sheets)
{
    $zip = new \ZipArchive();
    if ($zip->open($file, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
        throw new \RuntimeException('Cannot create export.');
    }
    $ns = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    $rel = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    $rels = '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">';
    $mime = 'application/vnd.openxmlformats-officedocument.spreadsheetml.';
    $zip->addFromString(
        '[Content_Types].xml',
        '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
        <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
        <Default Extension="xml" ContentType="application/xml"/>
        <Override PartName="/xl/workbook.xml" ContentType="' .
            $mime .
            'sheet.main+xml"/>
        <Override PartName="/xl/worksheets/sheet1.xml" ContentType="' .
            $mime .
            'worksheet+xml"/>
        <Override PartName="/xl/worksheets/sheet2.xml" ContentType="' .
            $mime .
            'worksheet+xml"/></Types>',
    );
    $zip->addFromString(
        '_rels/.rels',
        $rels .
            '<Relationship Id="rId1" Type="' .
            $rel .
            '/officeDocument" Target="xl/workbook.xml"/></Relationships>',
    );
    $zip->addFromString(
        'xl/workbook.xml',
        '<workbook xmlns="' .
            $ns .
            '" xmlns:r="' .
            $rel .
            '"><sheets>
        <sheet name="Summary" sheetId="1" r:id="rId1"/><sheet name="Entries" sheetId="2" r:id="rId2"/></sheets></workbook>',
    );
    foreach ($sheets as $index => $rows) {
        $n = $index + 1;
        $rels .=
            '<Relationship Id="rId' .
            $n .
            '" Type="' .
            $rel .
            '/worksheet" Target="worksheets/sheet' .
            $n .
            '.xml"/>';
        $xml =
            '<worksheet xmlns="' .
            $ns .
            '"><sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" state="frozen"/></sheetView></sheetViews><cols>';
        foreach ($rows[0] as $i => $heading) {
            $col = $i + 1;
            $width =
                ($n === 1 && $col <= 2) || ($n === 2 && in_array($col, [2, 3, 4, 8])) ? 44 : 24;
            $xml .=
                '<col min="' .
                $col .
                '" max="' .
                $col .
                '" width="' .
                $width .
                '" customWidth="1"/>';
        }
        $xml .= '</cols><sheetData>';
        foreach ($rows as $i => $row) {
            $xml .= '<row r="' . ($i + 1) . '">';
            foreach ($row as $j => $value) {
                $cell = chr(65 + $j) . ($i + 1);
                $xml .=
                    '<c r="' .
                    $cell .
                    '" ' .
                    (is_float($value) || is_int($value)
                        ? 't="n"><v>' . $value . '</v>'
                        : 't="inlineStr"><is><t>' .
                            htmlspecialchars($value, ENT_XML1 | ENT_SUBSTITUTE, 'UTF-8') .
                            '</t></is>') .
                    '</c>';
            }
            $xml .= '</row>';
        }
        $xml .= '</sheetData>';
        if ($n === 2) {
            $xml .= '<autoFilter ref="A1:Q' . count($rows) . '"/>';
        }
        $zip->addFromString("xl/worksheets/sheet$n.xml", $xml . '</worksheet>');
    }
    $zip->addFromString('xl/_rels/workbook.xml.rels', $rels . '</Relationships>');
    if (!$zip->close()) {
        throw new \RuntimeException('Cannot finish export.');
    }
}
