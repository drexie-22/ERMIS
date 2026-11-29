/**
 * Automatic Data Rendering for RMIS
 * ---------------------------------
 * Detects backend data changes via a lightweight version endpoint and
 * refreshes ONLY the page content area (no full page reload), so the user
 * never needs to press F5 to see newly added/updated data.
 *
 * - Preserves: current URL (filters/selections), scroll position, sidebar,
 *   topbar, and skips refresh while a modal is open or the user is typing.
 * - Authorization: the content refetch goes through the same authenticated
 *   page render, so all backend authorization/faculty-isolation rules apply.
 * - Polling: lightweight version check every 15 seconds; the heavier content
 *   refetch happens ONLY when a relevant data version actually changes.
 */
(function () {
    if (typeof _base_url_ === 'undefined') return;

    var POLL_INTERVAL = 15000; // 15s — lightweight version check only
    var lastVersions = null;
    var refreshing = false;
    var refreshPending = false;

    function isUserBusy() {
        // Skip refresh while a modal is open or the user is typing/selecting,
        // so form state and interactions are never interrupted.
        if ($('#uni_modal').hasClass('show') || $('#confirm_modal').hasClass('show') || $('#viewer_modal').hasClass('show')) return true;
        var ae = document.activeElement;
        if (ae && (ae.tagName === 'INPUT' || ae.tagName === 'TEXTAREA' || ae.tagName === 'SELECT')) return true;
        if ($('.select2-container--open').length > 0) return true;
        if (document.hidden) return true; // don't refresh hidden tabs
        return false;
    }

    function fetchVersions() {
        return $.ajax({
            url: _base_url_ + 'classes/Ajax.php?f=get_data_versions',
            method: 'GET',
            dataType: 'json'
        });
    }

    /**
     * Refetch the current page and swap only the content container.
     * The URL is unchanged, so filters/selections encoded in the URL persist.
     */
    function refreshContent() {
        if (refreshing || isUserBusy()) return;
        refreshing = true;
        var scrollPos = $(window).scrollTop();

        $.ajax({
            url: window.location.href,
            method: 'GET',
            dataType: 'html',
            error: function () {
                // On failure keep existing data on screen; retry on next poll.
                refreshing = false;
            },
            success: function (html) {
                try {
                    var parsed = new DOMParser().parseFromString(html, 'text/html');
                    var newContent = parsed.querySelector('.content-wrapper section.content > .container-fluid');
                    var curContent = document.querySelector('.content-wrapper section.content > .container-fluid');
                    if (newContent && curContent) {
                        // Replace content
                        curContent.innerHTML = newContent.innerHTML;

                        // Re-execute inline scripts from the fetched content so
                        // page handlers (dataTables, click handlers, etc.) rebind.
                        var scripts = curContent.querySelectorAll('script');
                        scripts.forEach(function (oldScript) {
                            var s = document.createElement('script');
                            if (oldScript.src) {
                                s.src = oldScript.src;
                            } else {
                                s.textContent = oldScript.textContent;
                            }
                            oldScript.parentNode.replaceChild(s, oldScript);
                        });

                        // Restore scroll position so the user stays where they were
                        $(window).scrollTop(scrollPos);
                    }
                } catch (e) {
                    console.log('Auto-refresh parse error:', e);
                }
                refreshing = false;
            }
        });
    }

    function checkForUpdates() {
        if (document.hidden) return; // pause polling on hidden tabs
        fetchVersions().done(function (resp) {
            if (!resp || resp.status !== 'success' || !resp.versions) return;
            if (lastVersions === null) {
                lastVersions = resp.versions;
                return;
            }
            var changed = false;
            for (var key in resp.versions) {
                if (lastVersions[key] !== resp.versions[key]) {
                    changed = true;
                    break;
                }
            }
            if (changed) {
                lastVersions = resp.versions;
                if (!isUserBusy()) {
					refreshPending = false;
                    refreshContent();
				} else {
					refreshPending = true;
                }
			} else if (refreshPending && !isUserBusy()) {
				refreshPending = false;
				refreshContent();
            }
        }).fail(function () {
            // Silent failure — keep current data on screen, retry next cycle.
        });
    }

    $(document).ready(function () {
        // Only run inside the authenticated admin layout
        if ($('.content-wrapper').length === 0) return;
        // Initial baseline
        fetchVersions().done(function (resp) {
            if (resp && resp.status === 'success') lastVersions = resp.versions;
        });
        setInterval(checkForUpdates, POLL_INTERVAL);
        // Check immediately when the user returns to the tab
        document.addEventListener('visibilitychange', function () {
            if (document.visibilityState === 'visible') checkForUpdates();
        });
    });
})();
