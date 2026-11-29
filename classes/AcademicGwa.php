<?php
/**
 * Side-effect-free helpers for official unit-weighted GWA calculations.
 */
class AcademicGwa
{
    public static function emptyAccumulator()
    {
        return array('weighted' => 0.0, 'units' => 0.0);
    }

    public static function isApplicable($finalGrade, $units, $approvalStatus = 'approved')
    {
        return $approvalStatus === 'approved'
            && is_numeric($finalGrade)
            && is_numeric($units)
            && (float)$finalGrade > 0
            && (float)$units > 0;
    }

    public static function add(&$accumulator, $finalGrade, $units, $approvalStatus = 'approved')
    {
        if (!self::isApplicable($finalGrade, $units, $approvalStatus)) {
            return false;
        }

        $unitValue = (float)$units;
        $accumulator['weighted'] += (float)$finalGrade * $unitValue;
        $accumulator['units'] += $unitValue;
        return true;
    }

    public static function merge(&$target, $source)
    {
        if (!isset($source['units'], $source['weighted']) || (float)$source['units'] <= 0) {
            return false;
        }

        $target['weighted'] += (float)$source['weighted'];
        $target['units'] += (float)$source['units'];
        return true;
    }

    public static function value($accumulator)
    {
        if (!isset($accumulator['units'], $accumulator['weighted']) || (float)$accumulator['units'] <= 0) {
            return null;
        }

        return (float)$accumulator['weighted'] / (float)$accumulator['units'];
    }

    public static function format($accumulator, $decimals = 2)
    {
        $value = self::value($accumulator);
        return $value === null ? '' : number_format($value, $decimals, '.', '');
    }
}
