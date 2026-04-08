/**
 * REAL-TIME SYSTEM — Simple Polling
 * File: dts/assets/realtime_system.js
 *
 * Polls every 3s for changes.
 * Only reloads the ACTIVE tab.
 * Skips reload if YOU just did the action.
 */

const RealtimeSystem = (() => {
    let lastTimestamp   = null;
    let pollTimer       = null;
    let selfAction      = false;
    let selfActionTimer = null;
    const POLL_MS       = 3000;

    function getBase() {
        return window.location.pathname.replace(/\/[^/]+$/, '');
    }

    // ── Poll DB for latest timestamp ──────────────────────────
    async function poll() {
        try {
            const res  = await fetch(getBase() + '/api/realtime_api.php?action=get_analytics', { cache: 'no-store' });
            const json = await res.json();
            if (!json.success) return;

            const data = json.data;

            // Always update analytics cards
            applyAnalytics(data);

            // First load — just set timestamp, no reload
            if (lastTimestamp === null) {
                lastTimestamp = data.latest_timestamp;
                return;
            }

            // Nothing changed — skip
            if (data.latest_timestamp === lastTimestamp) return;

            // Something changed!
            lastTimestamp = data.latest_timestamp;

            if (selfAction) {
                // We did this ourselves — skip table reload (already reloaded)
                console.log('[RT] Self action — skip reload');
                return;
            }

            // Someone else changed something — reload active tab only
            reloadActiveTab();

        } catch (e) {
            // Silent fail — just try again next poll
        }
    }

    // ── Analytics cards ───────────────────────────────────────
    const FIELDS = {
        'in-total'         : d => d.incoming.total,
        'in-pending'       : d => d.incoming.pending,
        'in-processing'    : d => d.incoming.processing,
        'in-completed'     : d => d.incoming.completed,
        'in-archived'      : d => d.incoming.archived,
        'out-total'        : d => d.outgoing.total,
        'out-pending'      : d => d.outgoing.pending,
        'out-drafted'      : d => d.outgoing.drafted,
        'out-approved'     : d => d.outgoing.approved,
        'out-disapproved'  : d => d.outgoing.disapproved,
        'out-accomplished' : d => d.outgoing.accomplished,
    };

    function applyAnalytics(data) {
        Object.entries(FIELDS).forEach(([id, getter]) => {
            const el = document.getElementById(id);
            if (!el) return;
            const to   = getter(data) ?? 0;
            const from = parseInt(el.textContent) || 0;
            if (from === to) return;
            animateCount(el, from, to);
            flashEl(el);
        });
    }

    function animateCount(el, from, to) {
        const dur = 400, start = performance.now(), diff = to - from;
        (function step(now) {
            const p = Math.min((now - start) / dur, 1);
            el.textContent = Math.round(from + diff * (1 - Math.pow(1 - p, 3)));
            if (p < 1) requestAnimationFrame(step);
        })(performance.now());
    }

    function flashEl(el) {
        el.classList.add('flash');
        setTimeout(() => el.classList.remove('flash'), 1000);
    }

    // ── Reload ACTIVE tab table when timestamp changes ────────
    function reloadActiveTab() {
        const inActive  = document.getElementById('tabIncoming')?.classList.contains('active');
        const outActive = document.getElementById('tabOutgoing')?.classList.contains('active');

        if (inActive && typeof IncomingApp !== 'undefined' && IncomingApp.loadData) {
            IncomingApp.loadData().then(() => IncomingApp.render());
        }
        if (outActive && typeof OutgoingApp !== 'undefined' && OutgoingApp.applyFilters) {
            OutgoingApp.applyFilters();
        }
        if (typeof PerUserBadge !== 'undefined' && PerUserBadge.updateMyBadge) {
            PerUserBadge.updateMyBadge();
        }
    }

    // ── Toast ─────────────────────────────────────────────────
    let toastTimer = null;
    function showNotif(msg) {
        if (typeof toast !== 'undefined') { toast.info(msg); return; }
        const el = document.getElementById('rt-toast');
        if (el) {
            el.textContent = msg;
            el.classList.add('show');
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => el.classList.remove('show'), 3000);
        }
    }

    // ── Pause when tab hidden ─────────────────────────────────
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            clearInterval(pollTimer);
        } else {
            poll();
            pollTimer = setInterval(poll, POLL_MS);
        }
    });

    return {
        init() {
            poll();
            pollTimer = setInterval(poll, POLL_MS);
        },

        markSelfAction() {
            selfAction = true;
            clearTimeout(selfActionTimer);
            selfActionTimer = setTimeout(() => { selfAction = false; }, 5000);
        },

        clearSelfAction() {
            selfAction = false;
        }
    };
})();

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => RealtimeSystem.init());
} else {
    RealtimeSystem.init();
}

window.RealtimeSystem = RealtimeSystem;