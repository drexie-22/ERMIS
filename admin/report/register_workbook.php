<?php
require_once __DIR__ . '/report_export.php';

/** The same subject matrix and student rows rendered by the register pages. */
function rmis_register_workbook($kind, $rows, $matrix, $slots, $context)
{
    $book = new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet = $book->getActiveSheet();
    $title = $kind === 'promotion' ? 'Promotional Report' : 'Enrollment Report';
    $sheet->setTitle($title);
    $headers = array('No.', 'Name of Student', 'Address', 'Gender');
    $widths = array(5, 26, 28, 9);
    for ($slot = 1; $slot <= $slots; $slot++) {
        $headers[] = 'Subject ' . $slot; $headers[] = 'Units ' . $slot;
        $widths[] = 12; $widths[] = 6;
        if ($kind === 'promotion') { $headers[] = 'Grade'; $widths[] = 6; }
    }
    $headers = array_merge($headers, array('Remarks', 'Year Level', 'Semester', 'School Year', 'Institution Code', 'Course'));
    $widths = array_merge($widths, array(18, 11, 17, 13, 14, 14));
    $column = function ($number) { return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($number); };
    $last = $column(count($headers));
    foreach (array(1=>$context['school']['school_name'] ?? '', 2=>$title, 3=>$context['course']['name'] ?? '',
        4=>'Academic Year ' . $context['academic_year'] . ' | ' . $context['semester'] . ' | ' . ($context['year_level'] ?: 'All year levels'),
        5=>implode(' | ', array_filter(array($context['school']['address'] ?? '', $context['school']['telephone_number'] ?? '', $context['school']['email_ad'] ?? '')))) as $line=>$text) {
        $sheet->mergeCells('A'.$line.':'.$last.$line);
        rmis_export_write_text($sheet, 'A'.$line, $text);
    }
    foreach ($headers as $index=>$header) {
        rmis_export_write_text($sheet, $column($index + 1).'6', $header);
        $sheet->getColumnDimension($column($index + 1))->setWidth($widths[$index]);
    }
    foreach ($rows as $index=>$row) {
        $id = (int)$row['internal_id'];
        $values = array($index + 1, trim($row['lastname'].', '.$row['firstname'].' '.$row['middlename']), $row['present_address'] ?? '', $row['gender'] ?? '');
        for ($slot = 0; $slot < $slots; $slot++) {
            $subject = $matrix['by_student'][$id][$slot] ?? array();
            $values[] = $subject['subject'] ?? ''; $values[] = $subject['units'] ?? '';
            if ($kind === 'promotion') $values[] = $subject['grade'] ?? '';
        }
        $values = array_merge($values, array($matrix['remarks'][$id] ?? ($row['remarks'] ?? ''),
            $row[$kind === 'promotion' ? 'from_year_level' : 'year_level'], $row['semester'], $context['academic_year'], $context['institution_code'], $row['course_name']));
        foreach ($values as $cell=>$value) rmis_export_write_text($sheet, $column($cell + 1).($index + 7), $value);
    }
    $end = 6 + count($rows);
    $sheet->getStyle('A1:'.$last.$end)->getFont()->setName('Arial')->setSize(10);
    $sheet->getStyle('A1:'.$last.$end)->getAlignment()->setVertical('center');
    $sheet->getStyle('A1:'.$last.'5')->getAlignment()->setHorizontal('center')->setWrapText(true);
    $sheet->getStyle('A1:'.$last.'2')->getFont()->setSize(14);
    foreach ([1=>30,2=>26,3=>22,4=>24,5=>30,6=>32] as $rowNumber=>$height) $sheet->getRowDimension($rowNumber)->setRowHeight($height);
    $sheet->getStyle('A6:'.$last.'6')->getAlignment()->setHorizontal('center')->setWrapText(true);
    $sheet->getStyle('A6:'.$last.'6')->getFill()->setFillType('solid')->getStartColor()->setARGB('FFE8EDF2');
    foreach ($headers as $index=>$header) {
        $col = $column($index + 1);
        if (!in_array($header, ['Name of Student','Address','Remarks','Course'], true)) {
            $sheet->getStyle($col.'7:'.$col.max(7,$end))->getAlignment()->setHorizontal('center');
        } else {
            $sheet->getStyle($col.'7:'.$col.max(7,$end))->getAlignment()->setWrapText(true);
        }
    }
    foreach ($rows as $index=>$row) {
        $height = max(24, 14 * (int)ceil(max(mb_strlen($row['present_address'] ?? '') / 28, mb_strlen($row['lastname'].' '.$row['firstname']) / 26,
            mb_strlen($matrix['remarks'][(int)$row['internal_id']] ?? ($row['remarks'] ?? '')) / 18)));
        $sheet->getRowDimension($index + 7)->setRowHeight($height);
    }
    $sheet->getStyle('A1:'.$last.'6')->getFont()->setBold(true);
    $sheet->getStyle('A6:'.$last.$end)->getBorders()->getAllBorders()->setBorderStyle('thin');
    $sheet->freezePane('C7');
    $sheet->setAutoFilter('A6:'.$last.$end);
    rmis_export_write_text($sheet, 'A'.($end + 2), 'Student count: '.count($rows));
    $sheet->mergeCells('A'.($end + 2).':D'.($end + 2));
    $line = $end + 4;
    $half = (int)floor(count($headers) / 2);
    foreach (['prepared','checked'] as $index=>$label) {
        $person = $context['signatories'][$label];
        $first = $index === 0 ? 2 : $half + 2;
        $finish = $index === 0 ? $half : count($headers) - 1;
        $left = $column($first); $right = $column($finish);
        foreach ([$line=>ucfirst($label).' by:', $line+2=>$person['name'], $line+3=>$person['position'] ?: ($label === 'checked' ? 'College Registrar' : ($kind === 'promotion' ? 'Academic Evaluator' : 'Enrollment Coordinator'))] as $r=>$text) {
            $sheet->mergeCells($left.$r.':'.$right.$r);
            rmis_export_write_text($sheet, $left.$r, $text);
            $sheet->getStyle($left.$r.':'.$right.$r)->getAlignment()->setHorizontal('center');
            $sheet->getRowDimension($r)->setRowHeight(22);
        }
        $sheet->getStyle($left.($line+2).':'.$right.($line+2))->getFont()->setBold(true);
        $sheet->getStyle($left.($line+2).':'.$right.($line+2))->getBorders()->getBottom()->setBorderStyle('thin');
    }
    $logo = rmis_register_asset_path($context['logo'] ?? '');
    if ($logo) {
        $drawing = new \PhpOffice\PhpSpreadsheet\Worksheet\Drawing();
        $drawing->setName('School logo')->setDescription('School logo')->setPath($logo)->setHeight(66)->setCoordinates('B1')->setOffsetX(4)->setOffsetY(4)->setWorksheet($sheet);
    }
    $sheet->getPageSetup()->setOrientation('landscape')->setPaperSize(9)->setScale(85);
    $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd(1, 6)->setColumnsToRepeatAtLeftByStartAndEnd('A', 'B');
    $sheet->getPageSetup()->setPrintArea('A1:'.$last.($line+3));
    $sheet->getPageMargins()->setTop(0.25)->setBottom(0.25)->setLeft(0.25)->setRight(0.25);
    $sheet->getHeaderFooter()->setOddFooter('&CPage &P of &N');
    return $book;
}

function rmis_register_asset_path($path)
{
    if (!is_string($path) || $path === '') return null;
    $root = realpath(__DIR__.'/../..');
    $file = realpath($root.DIRECTORY_SEPARATOR.ltrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $path), DIRECTORY_SEPARATOR));
    if (!$file || strpos($file, $root.DIRECTORY_SEPARATOR) !== 0 || !is_file($file)) return null;
    return @getimagesize($file) ? $file : null;
}
