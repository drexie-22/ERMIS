/**
 * Real-time Dashboard Updates for ERMIS
 * Automatically refreshes dashboard data without page reload
 */

// Configuration
const UPDATE_INTERVAL = 30000; // 30 seconds
let updateTimer = null;
let deadlineTimer = null;
const DEADLINE_POLL_INTERVAL = 10000; // 10 seconds for deadline updates

/**
 * Initialize dashboard auto-updates
 */
function initDashboardUpdates() {
    // Check if we're on a dashboard page
    if (!isDashboardPage()) {
        return;
    }
    
    // Initial update
    updateDashboardStats();
    updateDeadlineStatus();
    
    // Set up periodic updates
    updateTimer = setInterval(updateDashboardStats, UPDATE_INTERVAL);
    deadlineTimer = setInterval(updateDeadlineStatus, DEADLINE_POLL_INTERVAL);
    
    // Update when page becomes visible (user switches back to tab)
    document.addEventListener('visibilitychange', function() {
        if (document.visibilityState === 'visible') {
            updateDashboardStats();
            updateDeadlineStatus();
        }
    });
}

/**
 * Check if current page is a dashboard
 */
function isDashboardPage() {
    const path = window.location.pathname;
    return $('.grading-restriction-prelim, .active-deadlines-list').length > 0 || path.includes('/admin/home.php') || 
           path.includes('/user/index.php');
}

/**
 * Update dashboard statistics via AJAX
 */
function updateDashboardStats() {
    // Only update admin dashboard stats
    if (!window.location.pathname.includes('/admin/home.php')) {
        return;
    }
    
    $.ajax({
        url: _base_url_ + 'classes/Ajax.php?f=get_dashboard_stats',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                updateStatCards(response.data);
            }
        },
        error: function(err) {
            console.log('Dashboard update error:', err);
        }
    });
    
    // Also fetch enrollment counts
    $.ajax({
        url: _base_url_ + 'classes/Ajax.php?f=get_enrollment_requests',
        method: 'GET',
        data: {status: 'all'},
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success' && response.counts) {
                updateEnrollmentCounts(response.counts);
            }
        },
        error: function(err) {
            console.log('Enrollment count update error:', err);
        }
    });
}

/**
 * Update enrollment counts on dashboard
 */
function updateEnrollmentCounts(counts) {
    // Update enrollment stat card if it exists
    var enrollmentCard = $('.pending-enrollment-count');
    if (enrollmentCard.length > 0 && counts) {
        var pendingCount = (counts['Submitted'] || 0) + (counts['Under Review'] || 0);
        enrollmentCard.text(pendingCount);
    }
}

/**
 * Update deadline status in real-time
 */
function updateDeadlineStatus() {
    if (!$('.grading-restriction-prelim, .active-deadlines-list').length) {
        return;
    }
    
    $.ajax({
        url: _base_url_ + 'classes/Ajax.php?f=get_deadlines',
        method: 'GET',
        dataType: 'json',
        success: function(response) {
            if (response.status === 'success') {
                updateDeadlineCards(response.data);
                updateGradingRestrictions(response.grading_restriction);
            }
        },
        error: function(err) {
            console.log('Deadline update error:', err);
        }
    });
}

/**
 * Update deadline cards with new values
 */
function updateDeadlineCards(deadlines) {
    const container = $('.active-deadlines-list');
    if (container.length === 0 || !deadlines) return;
    
    const openDeadlines = deadlines.filter(d => d.computed_status === 'Open' || d.status === 'Open');
    
    if (openDeadlines.length === 0) {
        container.html('<p class="m-0 text-muted"><small>No active deadlines</small></p>');
        return;
    }
    
    let html = '';
    openDeadlines.forEach(dl => {
        const deadlineTs = dl.deadline_ts ? dl.deadline_ts * 1000 : new Date(dl.deadline).getTime();
        const now = Date.now();
        const distance = deadlineTs - now;
        let timeRemaining = '';
        
        if (distance > 0) {
            const days = Math.floor(distance / (1000 * 60 * 60 * 24));
            const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
            const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
            timeRemaining = ` (${days}d ${hours}h ${minutes}m remaining)`;
        } else {
            timeRemaining = ' - Deadline passed';
        }
        
        html += `<p class="m-0 truncate-1"><small>${dl.grading_period} - ${formatDate(dl.deadline)}${timeRemaining}</small></p>`;
    });
    container.html(html);
    
    // Update active deadlines count
    const countEl = $('.active-deadlines-count');
    if (countEl.length) {
        countEl.text(openDeadlines.length);
    }
}

/**
 * Update grading restriction toggles
 */
function updateGradingRestrictions(gr) {
    if (!gr) return;
    
    const periods = ['prelim', 'midterm', 'final'];
    periods.forEach(period => {
        const el = $(`.grading-restriction-${period}`);
        if (el.length) {
            const open = gr[period] == 1;
            el.text(open ? 'Open' : 'Closed').toggleClass('open',open).toggleClass('closed',!open);
        }
    });
}

/**
 * Update stat cards with new values
 */
function updateStatCards(data) {
    // Update each stat card if it exists
    if (data.pending_grades !== undefined) {
        $('.pending-grades-count').text(data.pending_grades);
    }
    if (data.pending_enrollment !== undefined) {
        $('.pending-enrollment-count').text(data.pending_enrollment);
    }
    if (data.active_deadlines !== undefined) {
        $('.active-deadlines-count').text(data.active_deadlines);
    }
    if (data.total_faculty !== undefined) {
        $('.total-faculty-count').text(data.total_faculty);
    }
    if (data.total_students !== undefined) {
        $('.total-students-count').text(data.total_students);
    }
}

/**
 * Format date for display (input is Asia/Manila local datetime string)
 */
function formatDate(dateString) {
    if (!dateString) return '';
    var parts = dateString.split(/[- :]/);
    if (parts.length >= 6) {
        var months = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
        var month = months[parseInt(parts[1]) - 1];
        var day = parseInt(parts[2]);
        var hour = parseInt(parts[3]);
        var minute = parseInt(parts[4]);
        var ampm = hour >= 12 ? 'PM' : 'AM';
        hour = hour % 12;
        if (hour === 0) hour = 12;
        return month + ' ' + day + ', ' + parts[0] + ' - ' + hour + ':' + (minute < 10 ? '0' : '') + minute + ' ' + ampm;
    }
    return dateString;
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}

/**
 * Stop updates (call when leaving dashboard)
 */
function stopDashboardUpdates() {
    if (updateTimer) {
        clearInterval(updateTimer);
        updateTimer = null;
    }
    if (deadlineTimer) {
        clearInterval(deadlineTimer);
        deadlineTimer = null;
    }
}

// Initialize when DOM is ready
$(document).ready(function() {
    initDashboardUpdates();
});

// Clean up when leaving page
$(window).on('beforeunload', function() {
    stopDashboardUpdates();
});

// Export functions for use in other scripts
window.DashboardUpdates = {
    update: updateDashboardStats,
    stop: stopDashboardUpdates,
    refresh: updateDashboardStats,
    updateDeadlines: updateDeadlineStatus
};
