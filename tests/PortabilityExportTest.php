<?php
if (PHP_SAPI !== 'cli') { http_response_code(403); exit; }
require_once __DIR__ . '/../admin/report/report_export.php';
$book = rmis_export_workbook([
 'headers'=>['No.','ID','Name','Course','Year','Sex','Units','Status','Remarks'],
 'rows'=>[['1','DEMO','Portability test','BSCS','1','M','3','Test','']],
 'widths'=>array_fill_keys(range('A','I'),15), 'school'=>['school_name'=>'Portability test'],
 'sheet_title'=>'Portability','report_title'=>'Enrollment report','course_name'=>'BSCS',
 'academic_year'=>'2026-2027','semester'=>'First Semester','prepared_by'=>'Test',
 'checked_by'=>'Test','prepared_role'=>'Test'
]);
$file=__DIR__.'/../tmp/portability-export.xlsx';
(new PhpOffice\PhpSpreadsheet\Writer\Xlsx($book))->save($file);
$reloaded=PhpOffice\PhpSpreadsheet\IOFactory::load($file);
if($reloaded->getActiveSheet()->getCell('C10')->getValue()!=='Portability test')throw new RuntimeException('XLSX round trip failed');
$profile=PhpOffice\PhpSpreadsheet\IOFactory::load(__DIR__.'/../admin/report/Format-of-Student-Profile.xlsx');
echo "PASS report XLSX round trip and existing profile template load (GD/ZIP enabled for this process only)\n";
unlink($file);
