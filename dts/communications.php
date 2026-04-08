<?php
// communications.php — fully fixed
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/security.php';
$user = requireAuth();
$db   = Database::connect();
$csrf = generateCsrfToken();

$users       = $db->query("SELECT id, full_name, position FROM users WHERE is_active = 1 ORDER BY full_name ASC")->fetchAll();
$departments = $db->query("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name ASC")->fetchAll();

$allowedTabs = ['incoming', 'outgoing'];
$activeTab   = in_array($_GET['tab'] ?? '', $allowedTabs) ? $_GET['tab'] : 'incoming';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>OM Title Trail System – Communications</title>
  <link rel="stylesheet" href="assets/style.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
  <style>
    .filter-row { display:flex; gap:12px; margin-bottom:20px; align-items:center; flex-wrap:wrap; }
    .filter-group { display:flex; flex-direction:column; gap:4px; }
    .filter-select { padding:8px 12px; border:1px solid #d1d5db; border-radius:6px; background:white; font-size:14px; color:#1f2937; cursor:pointer; min-width:160px; transition:border-color .2s,box-shadow .2s; }
    .filter-select:hover  { border-color:#059669; }
    .filter-select:focus  { outline:none; border-color:#059669; box-shadow:0 0 0 3px rgba(5,150,105,.1); }
  </style>
</head>
<body>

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
      <div class="user-avatar" style="background:<?= htmlspecialchars($user['color']) ?>">
        <?= htmlspecialchars($user['initials']) ?>
      </div>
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
    <a href="dashboard.php" class="sidebar-btn">
      <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
      <span>Dashboard</span>
    </a>
    <a href="communications.php" class="sidebar-btn active" data-page="communications">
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

    <?php if ($user['level'] >= 3): ?>
    <div class="encoder-notice">
      <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
      <div>
        <strong>Reminder:</strong> Once a record is set to <em>Sent</em> or beyond, you may need an
        <strong>Admin Officer</strong> to make certain changes.
      </div>
    </div>
    <?php endif; ?>

    <div class="tabs-container">
      <div class="tabs-nav">
        <button class="tab-btn <?= $activeTab === 'incoming' ? 'active' : '' ?>"
                data-tab="incoming" onclick="switchTab('incoming')">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor">
            <path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/>
          </svg>
          Incoming
        </button>
        <button class="tab-btn <?= $activeTab === 'outgoing' ? 'active' : '' ?>"
                data-tab="outgoing" onclick="switchTab('outgoing')">
          <svg viewBox="0 0 24 24" width="15" height="15" fill="currentColor">
            <path d="M2.01 21L23 12 2.01 3 2 10l15 2-15 2z"/>
          </svg>
          Outgoing
        </button>
      </div>

      <!-- INCOMING TAB -->
      <div class="tab-content <?= $activeTab === 'incoming' ? 'active' : '' ?>" id="tabIncoming">
        <div class="page-header">
          <div>
            <div class="page-title">Incoming Communications</div>
            <div class="page-subtitle">Track and forward all incoming documents and letters</div>
          </div>
          <button class="btn btn-primary" onclick="IncomingApp.openForm()">New Incoming</button>
        </div>

        <div class="filter-row">
          <div style="flex:1;position:relative;min-width:300px">
            <input type="text" id="incomingSearch" class="form-control"
                   placeholder="Search by code, title, from where, category..."
                   style="padding-left:36px"/>
            <svg viewBox="0 0 24 24" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;fill:#9ca3af;pointer-events:none">
              <path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/>
            </svg>
          </div>
          <div class="filter-group">
            <select id="filterSourceLevel" class="filter-select">
              <option value="">All Levels</option>
              <option value="National">National</option>
              <option value="Regional">Regional</option>
              <option value="Provincial">Provincial</option>
              <option value="Local">Local</option>
              <option value="Company">Company</option>
              <option value="Organization">Organization</option>
              <option value="Individual">Individual</option>
              <option value="LGU/Department">LGU/Department</option>
            </select>
          </div>
          <div class="filter-group">
            <select id="filterCareOf" class="filter-select">
              <option value="">All Assignments</option>
              <option value="me">Assigned to Me</option>
              <option value="unassigned">Unassigned</option>
            </select>
          </div>
          <div class="filter-group">
            <select id="incomingSort" class="filter-select">
              <option value="date-desc">Date (Newest)</option>
              <option value="date-asc">Date (Oldest)</option>
              <option value="category-asc">Category (A-Z)</option>
              <option value="category-desc">Category (Z-A)</option>
              <option value="source-asc">Source (A-Z)</option>
              <option value="source-desc">Source (Z-A)</option>
              <option value="status-asc">Status (A-Z)</option>
              <option value="status-desc">Status (Z-A)</option>
            </select>
          </div>
        </div>

        <div id="incomingTableWrap">
          <div class="loading-box"><div class="spinner"></div> Loading...</div>
        </div>
      </div><!-- /tabIncoming -->

      <!-- OUTGOING TAB -->
      <div class="tab-content <?= $activeTab === 'outgoing' ? 'active' : '' ?>" id="tabOutgoing">
        <div class="page-header">
          <div>
            <div class="page-title">Outgoing Communications</div>
            <div class="page-subtitle">Official Communication Trail Overview</div>
          </div>
        </div>

        <div class="filter-row">
          <div style="flex:1;position:relative;min-width:300px">
            <input type="text" id="outgoingSearch" class="form-control"
                   placeholder="Search by title, address, status..."
                   style="padding-left:36px"
                   oninput="OutgoingApp && OutgoingApp.applyFilters()"/>
            <svg viewBox="0 0 24 24" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:16px;height:16px;fill:#9ca3af;pointer-events:none">
              <path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/>
            </svg>
          </div>
          <div class="filter-group">
            <select id="outgoingMonth" class="filter-select" onchange="OutgoingApp && OutgoingApp.applyFilters()">
              <option value="">All Months</option>
              <option value="January">January</option><option value="February">February</option>
              <option value="March">March</option><option value="April">April</option>
              <option value="May">May</option><option value="June">June</option>
              <option value="July">July</option><option value="August">August</option>
              <option value="September">September</option><option value="October">October</option>
              <option value="November">November</option><option value="December">December</option>
            </select>
          </div>
          <div class="filter-group">
            <select id="outgoingYear" class="filter-select" onchange="OutgoingApp && OutgoingApp.applyFilters()">
              <option value="">All Years</option>
              <?php for ($y = (int)date('Y'); $y >= (int)date('Y') - 5; $y--): ?>
              <option value="<?= $y ?>"><?= $y ?></option>
              <?php endfor; ?>
            </select>
          </div>
          <div class="filter-group">
            <select id="outgoingStatus" class="filter-select" onchange="OutgoingApp && OutgoingApp.applyFilters()">
              <option value="">All Statuses</option>
              <option value="Drafted">Drafted</option>
              <option value="For Signature">For Signature</option>
              <option value="Signed">Signed</option>
              <option value="Sent">Sent</option>
              <option value="Received">Received</option>
              <option value="On-going">On-going</option>
              <option value="Pending">Pending</option>
              <option value="Success">Success</option>
            </select>
          </div>
          <button class="btn btn-ghost btn-sm" onclick="OutgoingApp && OutgoingApp.clearFilters()">Clear</button>
          <button class="btn btn-ghost btn-sm" onclick="OutgoingApp && OutgoingApp.showLogs()">Logs</button>
        </div>

        <div id="outgoingTableWrap">
          <div class="loading-box"><div class="spinner"></div> Loading outgoing...</div>
        </div>
      </div><!-- /tabOutgoing -->

    </div><!-- /tabs-container -->
  </div><!-- /main -->
</div><!-- /layout -->

<?php include 'modals/incoming_modals.php'; ?>
<?php include 'modals/outgoing_modals.php'; ?>

<div class="toast-container" id="toastContainer"></div>

<script>
window.CSRF_TOKEN   = '<?= htmlspecialchars($csrf, ENT_QUOTES) ?>';
window.CURRENT_USER = <?= json_encode($user, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
window.USERS_LIST   = <?= json_encode($users,       JSON_HEX_TAG) ?>;
window.DEPTS_LIST   = <?= json_encode($departments, JSON_HEX_TAG) ?>;

function switchTab(tab) {
    history.pushState(null, '', 'communications.php?tab=' + tab);
    document.querySelectorAll('.tab-btn').forEach(btn => {
        btn.classList.toggle('active', btn.dataset.tab === tab);
    });
    document.getElementById('tabIncoming').classList.toggle('active', tab === 'incoming');
    document.getElementById('tabOutgoing').classList.toggle('active', tab === 'outgoing');

    if (tab === 'incoming') {
        if (typeof IncomingApp !== 'undefined') IncomingApp.init();
    } else if (tab === 'outgoing') {
        if (typeof OutgoingApp !== 'undefined' && OutgoingApp) {
            OutgoingApp.init();
        } else {
            setTimeout(() => { if (typeof OutgoingApp !== 'undefined') OutgoingApp.init(); }, 50);
        }
    }
}

const toast = {
    show(msg, type = 'success') {
        const c = document.getElementById('toastContainer');
        if (!c) return;
        const t = document.createElement('div');
        t.className   = `toast ${type}`;
        t.textContent = msg;
        c.appendChild(t);
        setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 300); }, 3000);
    },
    success(msg) { this.show(msg, 'success'); },
    error(msg)   { this.show(msg, 'danger');  },
    info(msg)    { this.show(msg, 'info');    }
};

document.addEventListener('DOMContentLoaded', () => {
    const activeTab = '<?= $activeTab ?>';
    document.getElementById('filterSourceLevel')?.addEventListener('change', () => {
        if (typeof IncomingApp !== 'undefined') IncomingApp.render();
    });
    document.getElementById('filterCareOf')?.addEventListener('change', () => {
        if (typeof IncomingApp !== 'undefined') IncomingApp.render();
    });
    if (activeTab === 'incoming') {
        if (typeof IncomingApp !== 'undefined') IncomingApp.init();
    } else if (activeTab === 'outgoing') {
        if (typeof OutgoingApp !== 'undefined') OutgoingApp.init();
    }
});
</script>

<script src="assets/incoming.js"></script>
<script src="assets/app.js"></script>
<script>
window.CURRENT_USER = <?= json_encode($user, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
</script>
<script src="assets/per_user_badge.js"></script>
<script src="assets/realtime_system.js"></script>
</body>
</html>