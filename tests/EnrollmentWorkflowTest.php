<?php
require_once __DIR__ . '/../classes/EnrollmentWorkflow.php';

$checks = array(
    EnrollmentWorkflow::normalizeStudentType('TRANSFEREE') === 'transferee',
    EnrollmentWorkflow::normalizeStudentType('invalid') === '',
    EnrollmentWorkflow::initialStatus('regular') === 'Pending Review',
    EnrollmentWorkflow::initialStatus('transferee') === 'Pending Evaluation',
    EnrollmentWorkflow::canEvaluate(3, 'transferee', 'Pending Evaluation'),
    !EnrollmentWorkflow::canEvaluate(2, 'transferee', 'Pending Evaluation'),
    !EnrollmentWorkflow::canApprove(2, 'transferee', 'Pending Evaluation'),
    EnrollmentWorkflow::canApprove(2, 'transferee', 'Forwarded to Enrollment Coordinator'),
    !EnrollmentWorkflow::canApprove(1, 'transferee', 'Forwarded to Enrollment Coordinator'),
    EnrollmentWorkflow::canApprove(1, 'regular', 'Pending Review'),
    EnrollmentWorkflow::canApprove(2, 'regular', 'Submitted'),
    EnrollmentWorkflow::canReturnToEvaluator(2, 'transferee', 'Pending Approval'),
    !EnrollmentWorkflow::canReturnToEvaluator(1, 'transferee', 'Pending Approval'),
    EnrollmentWorkflow::studentLabel('regular', 'Submitted') === 'Pending Review',
    EnrollmentWorkflow::studentLabel('transferee', 'Approved') === 'Approved / Enrolled',
    EnrollmentWorkflow::statusColor('Pending Evaluation') === 'warning',
    EnrollmentWorkflow::statusColor('Forwarded to Enrollment Coordinator') === 'primary',
    EnrollmentWorkflow::statusColor('Returned to Evaluator') === 'secondary',
    EnrollmentWorkflow::formatStudentId('2026-2027', 8) === '2026-00008',
    EnrollmentWorkflow::formatStudentId('invalid', 8) === '',
);

foreach ($checks as $index => $passed) {
    if (!$passed) {
        fwrite(STDERR, 'Enrollment workflow assertion failed at index ' . $index . PHP_EOL);
        exit(1);
    }
}

echo 'PASS enrollment workflow role and stage guards' . PHP_EOL;
