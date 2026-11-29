<?php
require_once __DIR__ . '/../../vendor/autoload.php';
require_once __DIR__ . '/../../initialize.php';

use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function rmis_export_post_value($name)
{
    return isset($_POST[$name]) ? trim((string)$_POST[$name]) : '';
}

function rmis_export_table_rows($json, $expectedColumns)
{
    $decoded = json_decode((string)$json, true);
    if (!is_array($decoded)) {
        return array();
    }

    // The browser payload includes its header row; the workbook supplies the
    // authoritative headers below, so only accept subsequent nine-cell rows.
    $rows = array();
    foreach (array_slice($decoded, 1) as $row) {
        if (!is_array($row) || count($row) !== $expectedColumns) {
            continue;
        }
        $rows[] = array_map(function ($value) {
            return trim((string)$value);
        }, array_values($row));
    }
    return $rows;
}

function rmis_export_database()
{
    $conn = new mysqli(DB_SERVER, DB_USERNAME, DB_PASSWORD, DB_NAME, DB_PORT);
    if ($conn->connect_error) {
        error_log('Report export database connection failed: ' . $conn->connect_error);
        return null;
    }
    $conn->set_charset('utf8mb4');
    $conn->query("SET time_zone = '+08:00'");
    return $conn;
}

function rmis_export_school($conn)
{
    $school = array();
    $result = $conn->query('SELECT school_name, address, telephone_number, email_ad, cp_number FROM school_info LIMIT 1');
    if ($result) {
        $school = $result->fetch_assoc() ?: array();
        $result->free();
    } else {
        error_log('Report export school query failed: ' . $conn->error);
    }
    return $school;
}

function rmis_export_signatories($conn, $type)
{
    $names = array();
    $stmt = $conn->prepare("SELECT UPPER(TRIM(CONCAT(firstname, ' ', IFNULL(CONCAT(UPPER(LEFT(middlename, 1)), '. '), ''), lastname))) AS whole_name FROM users WHERE type = ? ORDER BY id");
    if (!$stmt) {
        error_log('Report export signatory query failed: ' . $conn->error);
        return '';
    }
    $stmt->bind_param('i', $type);
    if ($stmt->execute()) {
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $names[] = $row['whole_name'];
        }
    } else {
        error_log('Report export signatory execution failed: ' . $stmt->error);
    }
    $stmt->close();
    return implode("\n", $names);
}

function rmis_export_write_text($sheet, $coordinate, $value)
{
    $sheet->setCellValueExplicit($coordinate, (string)$value, DataType::TYPE_STRING);
}

function rmis_export_workbook($config)
{
    $headers = $config['headers'];
    $rows = $config['rows'];
    $widths = $config['widths'];
    $school = $config['school'];
    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();
    $sheet->setTitle(substr($config['sheet_title'], 0, 31));
    $lastColumn = 'I';

    $sheet->mergeCells("A1:{$lastColumn}1");
    $sheet->mergeCells("A2:{$lastColumn}2");
    $sheet->mergeCells("A3:{$lastColumn}3");
    $sheet->mergeCells("A5:{$lastColumn}5");
    $sheet->mergeCells("A6:{$lastColumn}6");
    $sheet->mergeCells("A7:{$lastColumn}7");

    rmis_export_write_text($sheet, 'A1', isset($school['school_name']) ? $school['school_name'] : 'Registrar Management Information System');
    rmis_export_write_text($sheet, 'A2', isset($school['address']) ? $school['address'] : '');
    $contacts = array();
    if (!empty($school['email_ad'])) $contacts[] = 'Email: ' . $school['email_ad'];
    if (!empty($school['telephone_number'])) $contacts[] = 'Tel: ' . $school['telephone_number'];
    if (!empty($school['cp_number'])) $contacts[] = 'Mobile: ' . $school['cp_number'];
    rmis_export_write_text($sheet, 'A3', implode(' | ', $contacts));
    rmis_export_write_text($sheet, 'A5', strtoupper($config['report_title']));
    rmis_export_write_text($sheet, 'A6', $config['course_name']);
    rmis_export_write_text($sheet, 'A7', 'Academic Year ' . $config['academic_year'] . ' | ' . $config['semester']);

    $sheet->getStyle('A1:I7')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
    $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
    $sheet->getStyle('A5')->getFont()->setBold(true)->setSize(13);
    $sheet->getStyle('A6:A7')->getFont()->setSize(10);
    $sheet->getRowDimension(1)->setRowHeight(24);
    $sheet->getRowDimension(5)->setRowHeight(21);

    $headerRow = 9;
    foreach ($headers as $index => $header) {
        $column = chr(ord('A') + $index);
        rmis_export_write_text($sheet, $column . $headerRow, $header);
    }
    $sheet->getStyle("A{$headerRow}:I{$headerRow}")->applyFromArray(array(
        'font' => array('bold' => true, 'color' => array('rgb' => 'FFFFFF'), 'size' => 9),
        'fill' => array('fillType' => Fill::FILL_SOLID, 'startColor' => array('rgb' => '23384D')),
        'alignment' => array('horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true),
        'borders' => array('allBorders' => array('borderStyle' => Border::BORDER_THIN, 'color' => array('rgb' => '506274')))
    ));
    $sheet->getRowDimension($headerRow)->setRowHeight(30);

    $dataStart = $headerRow + 1;
    foreach ($rows as $rowOffset => $row) {
        $excelRow = $dataStart + $rowOffset;
        foreach ($row as $index => $value) {
            $column = chr(ord('A') + $index);
            rmis_export_write_text($sheet, $column . $excelRow, $value);
        }
        $sheet->getRowDimension($excelRow)->setRowHeight(-1);
    }
    $dataEnd = max($headerRow, $dataStart + count($rows) - 1);
    if (!empty($rows)) {
        $sheet->getStyle("A{$dataStart}:I{$dataEnd}")->applyFromArray(array(
            'font' => array('size' => 9),
            'alignment' => array('vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true),
            'borders' => array('allBorders' => array('borderStyle' => Border::BORDER_THIN, 'color' => array('rgb' => 'AEB9C3')))
        ));
        $sheet->getStyle("A{$dataStart}:B{$dataEnd}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        $sheet->getStyle("E{$dataStart}:I{$dataEnd}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    }

    $endRow = $dataEnd + 1;
    $sheet->mergeCells("A{$endRow}:I{$endRow}");
    rmis_export_write_text($sheet, 'A' . $endRow, '******** Nothing follows ********');
    $sheet->getStyle("A{$endRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
    $sheet->getStyle("A{$endRow}")->getFont()->setItalic(true)->setSize(9);

    if (!empty($config['footnote'])) {
        $noteRow = ++$endRow;
        $sheet->mergeCells("A{$noteRow}:I{$noteRow}");
        rmis_export_write_text($sheet, 'A' . $noteRow, $config['footnote']);
        $sheet->getStyle("A{$noteRow}")->getFont()->setItalic(true)->setSize(8);
        $sheet->getStyle("A{$noteRow}")->getAlignment()->setWrapText(true);
    }

    $labelRow = $endRow + 3;
    $nameRow = $labelRow + 3;
    $roleRow = $nameRow + 1;
    foreach (array("A{$labelRow}:C{$labelRow}", "D{$labelRow}:F{$labelRow}", "G{$labelRow}:I{$labelRow}", "A{$nameRow}:C{$nameRow}", "D{$nameRow}:F{$nameRow}", "G{$nameRow}:I{$nameRow}", "A{$roleRow}:C{$roleRow}", "D{$roleRow}:F{$roleRow}", "G{$roleRow}:I{$roleRow}") as $range) {
        $sheet->mergeCells($range);
    }
    rmis_export_write_text($sheet, 'A' . $labelRow, 'Prepared by:');
    rmis_export_write_text($sheet, 'D' . $labelRow, 'Checked by:');
    rmis_export_write_text($sheet, 'G' . $labelRow, 'Noted by:');
    rmis_export_write_text($sheet, 'A' . $nameRow, $config['prepared_by']);
    rmis_export_write_text($sheet, 'D' . $nameRow, $config['checked_by']);
    rmis_export_write_text($sheet, 'G' . $nameRow, 'RODOLFO M. ABAT');
    rmis_export_write_text($sheet, 'A' . $roleRow, $config['prepared_role']);
    rmis_export_write_text($sheet, 'D' . $roleRow, 'College Registrar');
    rmis_export_write_text($sheet, 'G' . $roleRow, 'College President');
    $sheet->getStyle("A{$labelRow}:I{$roleRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
    $sheet->getStyle("A{$nameRow}:I{$nameRow}")->getFont()->setBold(true)->setSize(9);
    $sheet->getStyle("A{$roleRow}:I{$roleRow}")->getFont()->setSize(8);
    $sheet->getStyle("A{$nameRow}:C{$nameRow}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
    $sheet->getStyle("D{$nameRow}:F{$nameRow}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
    $sheet->getStyle("G{$nameRow}:I{$nameRow}")->getBorders()->getBottom()->setBorderStyle(Border::BORDER_THIN);
    $sheet->getRowDimension($nameRow)->setRowHeight(30);

    foreach ($widths as $column => $width) {
        $sheet->getColumnDimension($column)->setWidth($width);
    }
    $sheet->freezePane('A10');
    $sheet->setAutoFilter("A{$headerRow}:I{$dataEnd}");
    $sheet->getPageSetup()->setOrientation(PageSetup::ORIENTATION_LANDSCAPE);
    $sheet->getPageSetup()->setPaperSize(PageSetup::PAPERSIZE_A4);
    $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
    $sheet->getPageSetup()->setRowsToRepeatAtTopByStartAndEnd($headerRow, $headerRow);
    $sheet->getPageMargins()->setTop(0.35)->setRight(0.25)->setBottom(0.35)->setLeft(0.25);
    $sheet->getPageSetup()->setPrintArea("A1:I{$roleRow}");
    $sheet->setShowGridlines(false);

    return $spreadsheet;
}

function rmis_export_download($config)
{
    $spreadsheet = rmis_export_workbook($config);
    if (ob_get_length()) {
        ob_end_clean();
    }
    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    header('Content-Disposition: attachment; filename="' . $config['filename'] . '"');
    header('Cache-Control: max-age=0');
    $writer = new Xlsx($spreadsheet);
    $writer->save('php://output');
    $spreadsheet->disconnectWorksheets();
    exit;
}
