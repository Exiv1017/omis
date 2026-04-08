<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/security.php';
$user = requireAuth();
$db   = Database::connect();

$outStats = $db->query("
  SELECT COUNT(*) as total,
    SUM(CASE WHEN status='Pending'       THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status='Drafted'       THEN 1 ELSE 0 END) as drafted,
    SUM(CASE WHEN status='For Signature' THEN 1 ELSE 0 END) as for_signature,
    SUM(CASE WHEN status='Signed'        THEN 1 ELSE 0 END) as signed,
    SUM(CASE WHEN status='Forwarded'     THEN 1 ELSE 0 END) as forwarded,
    SUM(CASE WHEN status='Received'      THEN 1 ELSE 0 END) as received,
    SUM(CASE WHEN status='On-going'      THEN 1 ELSE 0 END) as ongoing,
    SUM(CASE WHEN status='Success'       THEN 1 ELSE 0 END) as success
  FROM communications WHERE is_deleted = 0
")->fetch();

$inStats = $db->query("
  SELECT COUNT(*) as total,
    SUM(CASE WHEN status='Pending'    THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status='Processing' THEN 1 ELSE 0 END) as processing,
    SUM(CASE WHEN status='Forwarded'  THEN 1 ELSE 0 END) as forwarded,
    SUM(CASE WHEN status='Completed'  THEN 1 ELSE 0 END) as completed,
    SUM(CASE WHEN status='Archived'   THEN 1 ELSE 0 END) as archived
  FROM incoming_communications
")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>Dashboard — DTS</title>
  <link rel="stylesheet" href="assets/style.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    /* ── Live badge ── */
    .live-badge {
      display:inline-flex;align-items:center;gap:5px;
      font-size:11px;font-weight:500;color:#059669;
      background:#ecfdf5;padding:3px 10px;border-radius:20px;
      margin-left:8px;vertical-align:middle;
    }
    .live-badge .dot {
      width:7px;height:7px;border-radius:50%;
      background:#10b981;animation:livepulse 1.6s ease-in-out infinite;
    }
    @keyframes livepulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.35;transform:scale(.75)} }

    /* ── Clock ── */
    .ph-clock-widget { display:flex;flex-direction:column;align-items:flex-end;gap:2px; }
    .ph-clock-time   { font-size:20px;font-weight:800;color:#065f46;letter-spacing:.03em;font-variant-numeric:tabular-nums;line-height:1.1; }
    .ph-clock-date   { font-size:12px;font-weight:500;color:#6b7280;letter-spacing:.01em; }

    /* ── Notification banner — clean, professional ── */
    .notif-banner {
      display:flex;align-items:center;gap:14px;
      background:#fff;
      border:1px solid #e5e7eb;
      border-left:4px solid #f59e0b;
      border-radius:8px;
      padding:14px 18px;
      margin-bottom:24px;
      box-shadow:0 1px 3px rgba(0,0,0,.06);
    }
    .notif-banner-icon {
      width:32px;height:32px;border-radius:6px;
      background:#fef3c7;
      display:flex;align-items:center;justify-content:center;
      flex-shrink:0;
    }
    .notif-banner-text { flex:1; }
    .notif-banner-title { font-size:13px;font-weight:700;color:#1f2937;margin-bottom:2px; }
    .notif-banner-sub   { font-size:12px;color:#6b7280; }
    .notif-banner-count {
      font-size:22px;font-weight:800;color:#d97706;
      font-variant-numeric:tabular-nums;
    }

    /* ── Section panels ── */
    .stat-panel {
      background:#fff;
      border:1px solid #e5e7eb;
      border-radius:12px;
      margin-bottom:24px;
      overflow:hidden;
      box-shadow:0 1px 4px rgba(0,0,0,.05);
    }
    .stat-panel-header {
      display:flex;align-items:center;justify-content:space-between;
      padding:16px 20px;
      border-bottom:1px solid #f3f4f6;
      background:#fafafa;
    }
    .stat-panel-header-left { display:flex;align-items:center;gap:10px; }
    .stat-panel-icon {
      width:34px;height:34px;border-radius:8px;
      display:flex;align-items:center;justify-content:center;flex-shrink:0;
    }
    .stat-panel-icon.green  { background:#dcfce7; }
    .stat-panel-icon.blue   { background:#dbeafe; }
    .stat-panel-title { font-size:14px;font-weight:700;color:#111827;letter-spacing:.01em; }
    .stat-panel-link {
      font-size:12px;font-weight:600;color:#374151;
      text-decoration:none;
      padding:5px 14px;border:1px solid #d1d5db;
      border-radius:6px;background:#fff;
      transition:background .15s,border-color .15s;
    }
    .stat-panel-link:hover { background:#f3f4f6;border-color:#9ca3af; }
    .stat-panel-body { padding:16px 20px 20px; }

    /* ── Stat grid ── */
    .stat-grid-pro {
      display:grid;
      grid-template-columns:repeat(auto-fill,minmax(130px,1fr));
      gap:12px;
    }
    .stat-card-pro {
      border-radius:10px;
      padding:14px 16px;
      border:1px solid transparent;
      transition:transform .15s,box-shadow .15s;
      cursor:default;
    }
    .stat-card-pro:hover { transform:translateY(-2px);box-shadow:0 4px 12px rgba(0,0,0,.08); }
    .stat-card-pro .scp-num {
      font-size:28px;font-weight:800;line-height:1;
      font-variant-numeric:tabular-nums;letter-spacing:-.02em;margin-bottom:4px;
    }
    .stat-card-pro .scp-label {
      font-size:11px;font-weight:600;letter-spacing:.06em;text-transform:uppercase;opacity:.75;
    }

    /* colour variants */
    .scp-gray    { background:#f9fafb;border-color:#e5e7eb; }
    .scp-gray    .scp-num { color:#1f2937; }
    .scp-gray    .scp-label { color:#6b7280; }

    .scp-orange  { background:#fff7ed;border-color:#fed7aa; }
    .scp-orange  .scp-num { color:#c2410c; }
    .scp-orange  .scp-label { color:#c2410c; }

    .scp-amber   { background:#fffbeb;border-color:#fde68a; }
    .scp-amber   .scp-num { color:#92400e; }
    .scp-amber   .scp-label { color:#92400e; }

    .scp-blue    { background:#eff6ff;border-color:#bfdbfe; }
    .scp-blue    .scp-num { color:#1e40af; }
    .scp-blue    .scp-label { color:#1e40af; }

    .scp-green   { background:#f0fdf4;border-color:#bbf7d0; }
    .scp-green   .scp-num { color:#15803d; }
    .scp-green   .scp-label { color:#15803d; }

    .scp-emerald { background:#ecfdf5;border-color:#6ee7b7; }
    .scp-emerald .scp-num { color:#065f46; }
    .scp-emerald .scp-label { color:#065f46; }

    .scp-slate   { background:#f8fafc;border-color:#cbd5e1; }
    .scp-slate   .scp-num { color:#475569; }
    .scp-slate   .scp-label { color:#475569; }

    .scp-indigo  { background:#eef2ff;border-color:#c7d2fe; }
    .scp-indigo  .scp-num { color:#3730a3; }
    .scp-indigo  .scp-label { color:#3730a3; }

    .scp-total {
      background:linear-gradient(135deg,#065f46 0%,#059669 100%);
      border-color:transparent;
    }
    .scp-total .scp-num   { color:#fff; }
    .scp-total .scp-label { color:rgba(255,255,255,.8); }

    .stat-num.flash { color:#059669; }
  </style>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
  <div class="topbar-brand">
    <div class="topbar-icon">
      <svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H4V8l8 5 8-5v10zm-8-7L4 6h16l-8 5z"/></svg>
    </div>
    <div>
      <div class="topbar-name">OM Title Trail System</div>
      <div class="topbar-loc">Office of the Mayor &mdash; LGU Siniloan, Laguna</div>
    </div>
  </div>
  <div class="topbar-right">
    <div class="topbar-user">
      <div class="user-avatar" style="background:<?= htmlspecialchars($user['color']) ?>"><?= htmlspecialchars($user['initials']) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
      </div>
    </div>
    <a href="auth/logout.php" class="btn-logout">
      <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
      Logout
    </a>
  </div>
</div>

<div class="layout">
  <div class="sidebar">
    <div class="sidebar-label">Navigation</div>
    <a href="dashboard.php" class="sidebar-btn active">
      <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
      <span>Dashboard</span>
    </a>
    <a href="communications.php" class="sidebar-btn">
      <svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H4V8l8 5 8-5v10zm-8-7L4 6h16l-8 5z"/></svg>
      <span>Communications</span>
    </a>
    <div class="sidebar-label" style="margin-top:12px">System</div>
    <a href="<?= htmlspecialchars(IMS_BASE_URL, ENT_QUOTES, 'UTF-8') ?>/dashboard.php" class="sidebar-btn">
      <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
      <span>Module List</span>
    </a>
  </div>

  <div class="main">
    <div class="page-header" style="display:flex;align-items:flex-start;justify-content:space-between;margin-bottom:24px;">
      <div>
        <div class="page-title">Dashboard</div>
        <div class="page-subtitle">Overview of Communication Tracking System</div>
      </div>
      <div class="ph-clock-widget">
        <div id="dashboardClock" class="ph-clock-time">--:--:-- --</div>
        <div id="dashboardDate"  class="ph-clock-date">Loading...</div>
      </div>
    </div>

    <!-- Unread notification banner — rendered by per_user_badge.js into #unreadBannerMount -->
    <div id="unreadBannerMount"></div>

    <!-- INCOMING -->
    <div class="stat-panel">
      <div class="stat-panel-header">
        <div class="stat-panel-header-left">
          <div class="stat-panel-icon green">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="#16a34a">
              <path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H4V8l8 5 8-5v10zm-8-7L4 6h16l-8 5z"/>
            </svg>
          </div>
          <div class="stat-panel-title">Incoming Communications</div>
          <span class="live-badge"><span class="dot"></span> Live</span>
        </div>
        <a href="communications.php?tab=incoming" class="stat-panel-link">View All</a>
      </div>
      <div class="stat-panel-body">
        <div class="stat-grid-pro">
          <div class="stat-card-pro scp-total">
            <div class="scp-num" id="in-total"><?= (int)($inStats['total'] ?? 0) ?></div>
            <div class="scp-label">Total</div>
          </div>
          <div class="stat-card-pro scp-orange">
            <div class="scp-num" id="in-pending"><?= (int)($inStats['pending'] ?? 0) ?></div>
            <div class="scp-label">Pending</div>
          </div>
          <div class="stat-card-pro scp-amber">
            <div class="scp-num" id="in-processing"><?= (int)($inStats['processing'] ?? 0) ?></div>
            <div class="scp-label">Processing</div>
          </div>
          <div class="stat-card-pro scp-blue">
            <div class="scp-num" id="in-forwarded"><?= (int)($inStats['forwarded'] ?? 0) ?></div>
            <div class="scp-label">Forwarded</div>
          </div>
          <div class="stat-card-pro scp-emerald">
            <div class="scp-num" id="in-completed"><?= (int)($inStats['completed'] ?? 0) ?></div>
            <div class="scp-label">Completed</div>
          </div>
          <div class="stat-card-pro scp-slate">
            <div class="scp-num" id="in-archived"><?= (int)($inStats['archived'] ?? 0) ?></div>
            <div class="scp-label">Archived</div>
          </div>
        </div>
      </div>
    </div>

    <!-- OUTGOING -->
    <div class="stat-panel">
      <div class="stat-panel-header">
        <div class="stat-panel-header-left">
          <div class="stat-panel-icon blue">
            <svg viewBox="0 0 24 24" width="18" height="18" fill="#1d4ed8">
              <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
            </svg>
          </div>
          <div class="stat-panel-title">Outgoing Communications</div>
          <span class="live-badge"><span class="dot"></span> Live</span>
        </div>
        <a href="communications.php?tab=outgoing" class="stat-panel-link">View All</a>
      </div>
      <div class="stat-panel-body">
        <div class="stat-grid-pro">
          <div class="stat-card-pro scp-total">
            <div class="scp-num" id="out-total"><?= (int)($outStats['total'] ?? 0) ?></div>
            <div class="scp-label">Total</div>
          </div>
          <div class="stat-card-pro scp-gray">
            <div class="scp-num" id="out-pending"><?= (int)($outStats['pending'] ?? 0) ?></div>
            <div class="scp-label">Pending</div>
          </div>
          <div class="stat-card-pro scp-gray">
            <div class="scp-num" id="out-drafted"><?= (int)($outStats['drafted'] ?? 0) ?></div>
            <div class="scp-label">Drafted</div>
          </div>
          <div class="stat-card-pro scp-amber">
            <div class="scp-num" id="out-forsignature"><?= (int)($outStats['for_signature'] ?? 0) ?></div>
            <div class="scp-label">For Signature</div>
          </div>
          <div class="stat-card-pro scp-green">
            <div class="scp-num" id="out-signed"><?= (int)($outStats['signed'] ?? 0) ?></div>
            <div class="scp-label">Signed</div>
          </div>
          <div class="stat-card-pro scp-blue">
            <div class="scp-num" id="out-forwarded"><?= (int)($outStats['forwarded'] ?? 0) ?></div>
            <div class="scp-label">Forwarded</div>
          </div>
          <div class="stat-card-pro scp-indigo">
            <div class="scp-num" id="out-received"><?= (int)($outStats['received'] ?? 0) ?></div>
            <div class="scp-label">Received</div>
          </div>
          <div class="stat-card-pro scp-amber">
            <div class="scp-num" id="out-ongoing"><?= (int)($outStats['ongoing'] ?? 0) ?></div>
            <div class="scp-label">On-going</div>
          </div>
          <div class="stat-card-pro scp-emerald">
            <div class="scp-num" id="out-success"><?= (int)($outStats['success'] ?? 0) ?></div>
            <div class="scp-label">Success</div>
          </div>
        </div>
      </div>
    </div>

  </div>
</div>

<script>
window.CURRENT_USER = <?= json_encode($user, JSON_HEX_TAG|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;

// Override the unread banner render from per_user_badge.js
// Intercept after it loads and re-render into our styled mount
window._renderUnreadBanner = function(count) {
  const mount = document.getElementById('unreadBannerMount');
  if (!mount) return;
  if (!count || count < 1) { mount.innerHTML = ''; return; }
  mount.innerHTML = `
    <div class="notif-banner">
      <div class="notif-banner-icon">
        <svg viewBox="0 0 24 24" width="16" height="16" fill="#d97706">
          <path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/>
        </svg>
      </div>
      <div class="notif-banner-text">
        <div class="notif-banner-title">Unread Communication${count !== 1 ? 's' : ''}</div>
        <div class="notif-banner-sub">${count} unread item${count !== 1 ? 's' : ''} waiting for your attention.</div>
      </div>
      <div class="notif-banner-count">${count}</div>
    </div>`;
};
</script>
<script src="assets/per_user_badge.js"></script>
<script>
// Override updateDashboardCard to use clean styling instead of yellow gradient
PerUserBadge._origUpdateDashboardCard = PerUserBadge.updateDashboardCard;
PerUserBadge.updateDashboardCard = function() {
  const dashboard = document.querySelector('.main');
  if (!dashboard) return;
  let card = document.getElementById('perUserNotifCard');
  if (this.myCount > 0) {
    if (!card) {
      card = document.createElement('div');
      card.id = 'perUserNotifCard';
      // Insert after page-header
      const pageHeader = dashboard.querySelector('.page-header');
      if (pageHeader && pageHeader.nextSibling) {
        pageHeader.parentNode.insertBefore(card, pageHeader.nextSibling);
      } else {
        dashboard.insertBefore(card, dashboard.firstChild);
      }
    }
    const s = this.myCount !== 1 ? 's' : '';
    card.style.cssText = '';
    card.className = '';
    card.innerHTML = `
      <div style="display:flex;align-items:center;gap:16px;background:#fffbeb;border:1.5px solid #f59e0b;border-left:5px solid #d97706;border-radius:8px;padding:14px 20px;margin-bottom:24px;box-shadow:0 2px 8px rgba(245,158,11,.15);">
        <div style="width:38px;height:38px;border-radius:8px;background:#f59e0b;display:flex;align-items:center;justify-content:center;flex-shrink:0;">
          <svg viewBox="0 0 24 24" width="18" height="18" fill="#fff"><path d="M12 22c1.1 0 2-.9 2-2h-4c0 1.1.9 2 2 2zm6-6v-5c0-3.07-1.63-5.64-4.5-6.32V4c0-.83-.67-1.5-1.5-1.5s-1.5.67-1.5 1.5v.68C7.64 5.36 6 7.92 6 11v5l-2 2v1h16v-1l-2-2z"/></svg>
        </div>
        <div style="flex:1;">
          <div style="font-size:13px;font-weight:700;color:#92400e;margin-bottom:2px;">Unread Communication${s}</div>
          <div style="font-size:12px;color:#b45309;">${this.myCount} unread item${s} waiting for your attention.</div>
        </div>
        <div style="font-size:24px;font-weight:800;color:#d97706;font-variant-numeric:tabular-nums;background:#fff;border:1.5px solid #fcd34d;border-radius:8px;padding:4px 14px;">${this.myCount}</div>
      </div>`;
  } else if (card) {
    card.remove();
  }
};
</script>
<script src="assets/realtime_system.js"></script>

<script>
// PH Clock
(function(){
  const c = document.getElementById('dashboardClock');
  const d = document.getElementById('dashboardDate');
  function tick(){
    const n = new Date();
    if(c) c.textContent = n.toLocaleTimeString('en-PH',{hour:'2-digit',minute:'2-digit',second:'2-digit',hour12:true});
    if(d) d.textContent = n.toLocaleDateString('en-PH',{weekday:'long'}) + ' / ' +
                          n.toLocaleDateString('en-PH',{month:'long',day:'numeric',year:'numeric'});
  }
  tick(); setInterval(tick,1000);
})();

// Real-time Analytics — silent (no toast)
const DashboardAnalytics = (() => {
  let lastTs = null, timer = null;
  const POLL = 8000;
  const FIELDS = {
    'in-total'        : d => d.incoming?.total,
    'in-pending'      : d => d.incoming?.pending,
    'in-processing'   : d => d.incoming?.processing,
    'in-forwarded'    : d => d.incoming?.forwarded,
    'in-completed'    : d => d.incoming?.completed,
    'in-archived'     : d => d.incoming?.archived,
    'out-total'       : d => d.outgoing?.total,
    'out-pending'     : d => d.outgoing?.pending,
    'out-drafted'     : d => d.outgoing?.drafted,
    'out-forsignature': d => d.outgoing?.for_signature,
    'out-signed'      : d => d.outgoing?.signed,
    'out-forwarded'   : d => d.outgoing?.forwarded,
    'out-received'    : d => d.outgoing?.received,
    'out-ongoing'     : d => d.outgoing?.ongoing,
    'out-success'     : d => d.outgoing?.success,
  };
  async function poll(){
    try{
      const r = await fetch('api/realtime_api.php?action=get_analytics',{cache:'no-store'});
      const j = await r.json();
      if(!j.success) return;
      const data = j.data;
      if(data.latest_timestamp === lastTs && lastTs !== null) return;
      const first = lastTs === null;
      lastTs = data.latest_timestamp;
      Object.entries(FIELDS).forEach(([id,getter])=>{
        const el = document.getElementById(id);
        if(!el) return;
        const to   = getter(data) ?? 0;
        const from = parseInt(el.textContent)||0;
        if(first){ el.textContent=to; return; }
        if(from!==to){ anim(el,from,to); flash(el); }
      });
      // No toast — silent update
    }catch(e){ console.warn(e); }
  }
  function anim(el,from,to){
    const dur=650,s=performance.now(),diff=to-from;
    (function step(n){
      const p=Math.min((n-s)/dur,1);
      el.textContent=Math.round(from+diff*(1-Math.pow(1-p,3)));
      if(p<1) requestAnimationFrame(step);
    })(performance.now());
  }
  function flash(el){ el.classList.add('flash'); setTimeout(()=>el.classList.remove('flash'),1400); }
  function startTimer(){ clearInterval(timer); timer=setInterval(poll,POLL); }
  return {
    start(){
      poll(); startTimer();
      document.addEventListener('visibilitychange',()=>{
        if(document.hidden) clearInterval(timer);
        else{ poll(); startTimer(); }
      });
    }
  };
})();
document.addEventListener('DOMContentLoaded',()=>DashboardAnalytics.start());
</script>
</body>
</html>