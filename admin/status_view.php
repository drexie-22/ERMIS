<?php
function getStatusBadge(string $status): string {
    switch ($status) {
        case '0':
            return '<span class="rounded-pill badge badge-primary px-3">New</span>';
        case '1':
            return '<span class="rounded-pill badge badge-success px-3">Regular</span>';
        case '2':
            return '<span class="rounded-pill badge badge-warning px-3">Irregular</span>';
        case '3':
            return '<span class="rounded-pill badge badge-warning px-3">Returnee</span>';
        case '4':
            return '<span class="rounded-pill badge badge-default border px-3 bg-custom-orange">Transferred-in</span>';
        case '5':
            return '<span class="rounded-pill badge badge-secondary px-3">Failed</span>';
        case '6':
            return '<span class="rounded-pill badge badgedefault bg-maroon px-3">Transferred-out</span>';
        case '7':
            return '<span class="rounded-pill badge badge-default border px-3">Drop out</span>';
        case '8':
            return '<span class="rounded-pill badge badge-default bg-gradient-teal text-light px-3">Graduated</span>';
        default:
            return '<span class="rounded-pill badge badge-secondary px-3">Unknown</span>';
    }
}

function getVerificationBadge(string $status): string {
    switch ($status) {
        case 'pending':
            return '<span class="rounded-pill badge badge-secondary px-3">Pending</span>';
        case 'verified':
            return '<span class="rounded-pill badge badge-info px-3">Verified</span>';
        case 'approved':
            return '<span class="rounded-pill badge badge-success px-3">Approved</span>';
        default:
            return '<span class="rounded-pill badge badge-secondary px-3">Unknown</span>';
    }
}
?>
