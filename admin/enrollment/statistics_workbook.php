<?php
require_once(__DIR__.'/../report/report_export.php');

/** Build the same grouped report as the web view, with numeric cells and formula totals. */
function enrollment_statistics_workbook($report) {
    $book=new \PhpOffice\PhpSpreadsheet\Spreadsheet();
    $sheet=$book->getActiveSheet();$sheet->setTitle('Enrollment Data');
    $col=function($number) { return \PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($number); };
    $columnCount=count($report['counts'])*3+3;$last=$col($columnCount);
    foreach (array(1=>'ENROLLMENT DATA',2=>strtoupper($report['course']['name']),3=>'Academic Year '.$report['filters']['academic_year'],4=>$report['filters']['semester']) as $row=>$text) {
        $sheet->mergeCells('A'.$row.':'.$last.$row);rmis_export_write_text($sheet,'A'.$row,$text);
    }
    $maleCells=array();$femaleCells=array();$totalCells=array();$index=1;
    foreach ($report['counts'] as $year=>$count) {
        $a=$col($index);$b=$col($index+1);$c=$col($index+2);
        $sheet->mergeCells($a.'6:'.$c.'6');rmis_export_write_text($sheet,$a.'6',strtoupper($year));
        rmis_export_write_text($sheet,$a.'7','MALE');rmis_export_write_text($sheet,$b.'7','FEMALE');rmis_export_write_text($sheet,$c.'7','TOTAL');
        $sheet->setCellValue($a.'8',$count['male']);$sheet->setCellValue($b.'8',$count['female']);
        $unclassified=$count['total']-$count['male']-$count['female'];
        if ($unclassified) {
            $sheet->mergeCells($a.'10:'.$b.'10');rmis_export_write_text($sheet,$a.'10','Unclassified Sex');$sheet->setCellValue($c.'10',$unclassified);
        }
        $sheet->setCellValue($c.'8','=SUM('.$a.'8:'.$b.'8,'.$c.'10)');
        $maleCells[]=$a.'8';$femaleCells[]=$b.'8';$totalCells[]=$c.'8';
        $sheet->getStyle($c.'7:'.$c.'8')->getFill()->setFillType('solid')->getStartColor()->setRGB('E2EFDA');
        $index+=3;
    }
    $a=$col($index);$b=$col($index+1);$c=$col($index+2);
    $sheet->mergeCells($a.'6:'.$b.'6');rmis_export_write_text($sheet,$a.'6','SUBTOTAL ENROLLEES');rmis_export_write_text($sheet,$c.'6','TOTAL');
    foreach (array($a=>'MALE',$b=>'FEMALE',$c=>'TOTAL') as $column=>$label) rmis_export_write_text($sheet,$column.'7',$label);
    foreach (array($a=>$maleCells,$b=>$femaleCells,$c=>$totalCells) as $column=>$cells) $sheet->setCellValue($column.'8',$cells?'=SUM('.implode(',',$cells).')':0);
    $sheet->getStyle($c.'7:'.$c.'8')->getFill()->setFillType('solid')->getStartColor()->setRGB('E2EFDA');
    $sheet->getStyle('A6:'.$last.'8')->applyFromArray(array(
        'borders'=>array('allBorders'=>array('borderStyle'=>'thin','color'=>array('rgb'=>'808080'))),
        'alignment'=>array('horizontal'=>'center','vertical'=>'center','wrapText'=>true)
    ));
    $sheet->getStyle('A6:'.$last.'7')->getFont()->setBold(true);
    $sheet->getStyle('A8:'.$last.'8')->getNumberFormat()->setFormatCode('0');
    $sheet->getStyle('A6:'.$last.'6')->getFill()->setFillType('solid')->getStartColor()->setRGB('E9ECEF');
    if ($report['totals']['unclassified']) {
        $sheet->mergeCells('A11:'.$last.'11');rmis_export_write_text($sheet,'A11','Total includes '.$report['totals']['unclassified'].' enrollee(s) with unclassified Sex.');
    }
    $split=max(1,(int)floor($columnCount/2));$right=$col($split+1);
    foreach (array(12,14,15) as $row) {
        if ($split>1) $sheet->mergeCells('A'.$row.':'.$col($split).$row);
        if ($columnCount-$split>1) $sheet->mergeCells($right.$row.':'.$last.$row);
    }
    rmis_export_write_text($sheet,'A12','Prepared by:');rmis_export_write_text($sheet,$right.'12','Noted by:');
    rmis_export_write_text($sheet,'A14',$report['personnel']['prepared_by']);rmis_export_write_text($sheet,$right.'14',$report['personnel']['noted_by']);
    rmis_export_write_text($sheet,'A15','Enrollment Coordinator');rmis_export_write_text($sheet,$right.'15','College Registrar');
    $sheet->getStyle('A1:'.$last.'15')->getAlignment()->setVertical('center')->setWrapText(true);
    $sheet->getStyle('A1:'.$last.'4')->getAlignment()->setHorizontal('center');
    $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(13);
    $sheet->getStyle('A14:'.$last.'14')->getFont()->setBold(true);
    $sheet->getStyle('A12:'.$last.'15')->getAlignment()->setHorizontal('center');
    for ($i=1;$i<=$columnCount;$i++) $sheet->getColumnDimension($col($i))->setWidth(max(10,150/$columnCount));
    foreach (array(1=>25,2=>32,3=>22,4=>22,6=>34,7=>25,8=>28,10=>28,11=>25,12=>22,13=>24,14=>30,15=>24) as $row=>$height) $sheet->getRowDimension($row)->setRowHeight($height);
    $sheet->setShowGridlines(false);$sheet->freezePane('A8');
    $sheet->getPageSetup()->setOrientation('landscape')->setPaperSize(\PhpOffice\PhpSpreadsheet\Worksheet\PageSetup::PAPERSIZE_A4)->setFitToWidth(1)->setFitToHeight(1)->setPrintArea('A1:'.$last.'16');
    $sheet->getPageMargins()->setTop(.3)->setBottom(.3)->setLeft(.25)->setRight(.25);
    return $book;
}
