<?php
require_once __DIR__ . '/../classes/AcademicGwa.php';

function gwaFromRows($rows)
{
    $accumulator = AcademicGwa::emptyAccumulator();
    foreach ($rows as $row) {
        AcademicGwa::add($accumulator, $row[1], $row[0], isset($row[2]) ? $row[2] : 'approved');
    }
    return AcademicGwa::format($accumulator);
}

function assertSameValue($expected, $actual, $label)
{
    if ($expected !== $actual) {
        fwrite(STDERR, $label . ': expected ' . var_export($expected, true) . ', got ' . var_export($actual, true) . PHP_EOL);
        exit(1);
    }
    echo 'PASS ' . $label . PHP_EOL;
}

assertSameValue('87.63', gwaFromRows(array(array(3, 85), array(3, 90), array(2, 88))), 'semester weighted GWA');
assertSameValue('83.33', gwaFromRows(array(array(1, 100), array(5, 80))), 'different subject units');
assertSameValue('88.28', gwaFromRows(array(array(21, 87.50), array(24, 89.00), array(22, 88.25))), 'overall weighted GWA');
assertSameValue('85.00', gwaFromRows(array(array(10, 100), array(30, 80))), 'different semester units');
assertSameValue('88.00', gwaFromRows(array(array(3, ''), array(3, 90, 'pending'), array(2, 88))), 'missing and pending grades excluded');
assertSameValue('90.00', gwaFromRows(array(array(1.5, 90), array(0, 100))), 'decimal and zero units');
assertSameValue('', gwaFromRows(array(array(3, ''), array(3, 90, 'pending'))), 'no applicable grades');
