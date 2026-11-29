<?php
require __DIR__.'/profile_context.php';
require_once __DIR__.'/../../vendor/autoload.php';
if (!$course || $academicYear==='') { http_response_code(400); exit('Select a course and academic year.'); }

// Read the original XLSX directly: Phar supports ZIP even when Apache lacks ZipArchive.
// Retain its styles, widths, merges, title arrangement, print settings and other assets.
$template=new PharData(__DIR__.'/Format-of-Student-Profile.xlsx',0,null,Phar::ZIP);
$xml=new DOMDocument(); $xml->loadXML($template['xl/worksheets/sheet1.xml']->getContent());
$ns='http://schemas.openxmlformats.org/spreadsheetml/2006/main';
$xpath=new DOMXPath($xml); $xpath->registerNamespace('s',$ns);
$setText=static function(DOMElement $cell,string $text)use($xml,$ns):void {
    while ($cell->firstChild) $cell->removeChild($cell->firstChild);
    $cell->setAttribute('t','inlineStr');
    $inline=$xml->createElementNS($ns,'is'); $value=$xml->createElementNS($ns,'t');
    $value->setAttributeNS('http://www.w3.org/XML/1998/namespace','xml:space','preserve');
    $value->appendChild($xml->createTextNode($text)); $inline->appendChild($value); $cell->appendChild($inline);
};
$levels=['1st Year'=>'FIRST YEAR','2nd Year'=>'SECOND YEAR','3rd Year'=>'THIRD YEAR','4th Year'=>'FOURTH YEAR'];
foreach (['A1'=>strtoupper($school['school_name'] ?? ''),'A3'=>strtoupper($course['name']),'A4'=>strtoupper($semester.', ACADEMIC YEAR '.$academicYear),'A5'=>$levels[$yearLevel] ?? strtoupper($yearLevel)] as $coordinate=>$value) {
    $setText($xpath->query('//s:c[@r="'.$coordinate.'"]')->item(0),$value);
}
$data=$xpath->query('//s:sheetData')->item(0);
$prototype=$xpath->query('//s:row[@r="9"]')->item(0)->cloneNode(true);
foreach (iterator_to_array($xpath->query('//s:row[number(@r)>=9]')) as $old) $data->removeChild($old);
for ($i=0;$i<max(10,count($rows));$i++) {
    $number=$i+9; $row=$prototype->cloneNode(true); $row->setAttribute('r',(string)$number);
    $values=isset($rows[$i]) ? array_merge([$i+1],StudentAcademicProfile::cells($rows[$i])) : [];
    $j=0;
    foreach ($row->childNodes as $cell) {
        if (!$cell instanceof DOMElement) continue;
        $column=\PhpOffice\PhpSpreadsheet\Cell\Coordinate::stringFromColumnIndex($j+1);
        $cell->setAttribute('r',$column.$number); $setText($cell,(string)($values[$j] ?? ''));
        $j++;
    }
    $data->appendChild($row);
}
$end=max(18,count($rows)+8);
$xpath->query('//s:dimension')->item(0)->setAttribute('ref','A1:M'.$end);
$workbook=new DOMDocument(); $workbook->loadXML($template['xl/workbook.xml']->getContent());
foreach ($workbook->getElementsByTagNameNS($ns,'definedName') as $name) {
    if ($name->getAttribute('name')==='_xlnm.Print_Area') $name->nodeValue=preg_replace_callback('/\\$M\\$\\d+/',static function()use($end){return '$M$'.$end;},$name->nodeValue);
}
if (ob_get_length()) ob_end_clean();
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="student_profile_'.$academicYear.'.xlsx"');
header('Cache-Control: private, no-store');
$output=fopen('php://output','wb');
$zip=\PhpOffice\PhpSpreadsheet\Writer\ZipStream0::newZipStream($output);
foreach (new RecursiveIteratorIterator($template) as $entry) {
    $prefix='phar://'.str_replace('\\','/',$template->getPath()).'/';
    $path=substr(str_replace('\\','/',$entry->getPathname()),strlen($prefix));
    $zip->addFile($path,$path==='xl/worksheets/sheet1.xml' ? $xml->saveXML() : ($path==='xl/workbook.xml' ? $workbook->saveXML() : $entry->getContent()));
}
$zip->finish(); fclose($output); exit;
