<?php

final class EnrollmentWorkflow
{
    public const REGULAR = 'regular';
    public const TRANSFEREE = 'transferee';

    public static function normalizeStudentType($value): string
    {
        if (!is_scalar($value)) return '';
        $value = strtolower(trim((string)$value));
        return in_array($value, array(self::REGULAR, self::TRANSFEREE), true) ? $value : '';
    }

    public static function initialStatus(string $studentType): string
    {
        return $studentType === self::TRANSFEREE ? 'Pending Evaluation' : 'Pending Review';
    }

    public static function canEvaluate(int $role, string $studentType, string $status): bool
    {
        return $role === 3 && $studentType === self::TRANSFEREE
            && in_array($status, array('Pending Evaluation', 'Evaluation in Progress', 'Returned to Evaluator'), true);
    }

    public static function canApprove(int $role, string $studentType, string $status): bool
    {
        if (!in_array($role, array(1, 2), true)) return false;
        if ($studentType === self::TRANSFEREE) {
            return $role === 2 && in_array($status, array('Forwarded to Enrollment Coordinator', 'Pending Approval'), true);
        }
        return in_array($status, array('Pending Review', 'Submitted', 'Under Review'), true);
    }

    public static function canReturnToEvaluator(int $role, string $studentType, string $status): bool
    {
        return $role === 2 && $studentType === self::TRANSFEREE
            && in_array($status, array('Forwarded to Enrollment Coordinator', 'Pending Approval'), true);
    }

    public static function studentLabel(string $studentType, string $status): string
    {
        if ($status === 'Approved') return 'Approved / Enrolled';
        if ($studentType === self::REGULAR && in_array($status, array('Submitted', 'Under Review'), true)) {
            return $status === 'Submitted' ? 'Pending Review' : 'Under Review';
        }
        return $status;
    }

    public static function statusColor(string $status): string
    {
        $colors = array(
            'Draft' => 'secondary', 'Submitted' => 'warning', 'Pending Review' => 'warning',
            'Under Review' => 'info', 'Pending Evaluation' => 'warning',
            'Evaluation in Progress' => 'info', 'Evaluated' => 'success',
            'Forwarded to Enrollment Coordinator' => 'primary', 'Pending Approval' => 'primary',
            'Returned to Evaluator' => 'secondary', 'Approved' => 'success', 'Rejected' => 'danger',
        );
        return $colors[$status] ?? 'secondary';
    }

    public static function formatStudentId(string $academicYear, int $sequence): string
    {
        if ($sequence < 1 || !preg_match('/(\d{4})/', $academicYear, $match)) return '';
        return $match[1] . '-' . str_pad((string)$sequence, 5, '0', STR_PAD_LEFT);
    }
}
