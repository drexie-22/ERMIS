<?php
function getVerificationBadge(string $status): string {
    switch ($status) {
        case 'pending':
            return '<span class="rounded-pill badge badge-secondary px-3">Pending</span>';
        case 'verified':
            return '<span class="rounded-pill badge badge-info px-3">Under Verification</span>';
        case 'approved':
            return '<span class="rounded-pill badge badge-success px-3">Approved</span>';
        default:
            return '<span class="rounded-pill badge badge-secondary px-3">Unknown</span>';
    }
}

function getPeriodVerificationBadge(string $status): string {
    switch ($status) {
        case 'submitted':
            return '<span class="rounded-pill badge badge-info px-3">Pending Approval</span>';
        case 'verified':
            return '<span class="rounded-pill badge badge-success px-3">Approved</span>';
        default:
            return '<span class="rounded-pill badge badge-secondary px-3">Pending</span>';
    }
}

function getFinalApprovalBadge(string $status): string {
    return $status === 'approved'
        ? '<span class="rounded-pill badge badge-success px-3">Approved</span>'
        : '<span class="rounded-pill badge badge-warning px-3">Final Approval Pending</span>';
}
?>
