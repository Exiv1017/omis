<?php
// incoming.php with SEARCH BAR
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/security.php';
$user = requireAuth();
$db = Database::connect();
$csrf = generateCsrfToken();

// Get users for forward dropdown
$users = $db->query("SELECT id, full_name, position FROM users WHERE is_active = 1 ORDER BY full_name ASC")->fetchAll();

// Get departments for forward dropdown
$departments = $db->query("SELECT id, name FROM departments WHERE is_active = 1 ORDER BY name ASC")->fetchAll();

// Get unread count for current user
$unreadCount = $db->query("
    SELECT COUNT(DISTINCT ic.id) as unread
    FROM incoming_communications ic
    INNER JOIN incoming_forwards f ON ic.id = f.incoming_id
    LEFT JOIN incoming_views v ON ic.id = v.incoming_id AND v.user_id = {$user['id']}
    WHERE f.forwarded_to_user = {$user['id']}
    AND v.id IS NULL
")->fetch()['unread'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>OM Title Trail System – Incoming Communications</title>
  <link rel="stylesheet" href="assets/style.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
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
        <div class="user-role">Level <?= htmlspecialchars($user['level']) ?></div>
      </div>
    </div>
    <?php if ($unreadCount > 0): ?>
    <div style="background:#dc2626;color:white;padding:6px 12px;border-radius:6px;font-weight:700;font-size:12px;margin-right:12px">
      🔔 <?= $unreadCount ?> New
    </div>
    <?php endif; ?>
    <a href="auth/logout.php" class="btn-logout">
      <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
      Logout
    </a>
  </div>
</div>

<div class="layout">
  <!-- SIDEBAR -->
  <div class="sidebar">
    <div class="sidebar-label">Navigation</div>
    <a href="dashboard.php" class="sidebar-btn">
      <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
      <span>Dashboard</span>
    </a>
    <a href="communications.php" class="sidebar-btn active">
      <svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 14H4V8l8 5 8-5v10zm-8-7L4 6h16l-8 5z"/></svg>
      <span>Communications</span>
    </a>

    <div class="sidebar-label" style="margin-top:12px">System</div>
    <a href="<?= htmlspecialchars(IMS_BASE_URL, ENT_QUOTES, 'UTF-8') ?>/dashboard.php" class="sidebar-btn">
      <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
      <span>Module List</span>
    </a>
  </div>

  <!-- MAIN -->
  <div class="main">
    <div class="page-header">
      <div>
        <div class="page-title">Incoming Communications</div>
        <div class="page-subtitle">Track and forward all incoming documents and letters</div>
      </div>
      <button class="btn btn-primary" onclick="IncomingApp.openForm()">+ New Incoming</button>
    </div>

    <!-- SEARCH + SORT BAR -->
    <div style="display:flex;gap:12px;margin-bottom:20px;align-items:center">
      <div style="flex:1;position:relative">
        <input 
          type="text" 
          id="incomingSearch" 
          class="form-control" 
          placeholder="🔍 Search by code, title, from where, category..."
          style="padding-left:40px"
        />
        <svg viewBox="0 0 24 24" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);width:20px;height:20px;fill:#9ca3af;pointer-events:none">
          <path d="M15.5 14h-.79l-.28-.27C15.41 12.59 16 11.11 16 9.5 16 5.91 13.09 3 9.5 3S3 5.91 3 9.5 5.91 16 9.5 16c1.61 0 3.09-.59 4.23-1.57l.27.28v.79l5 4.99L20.49 19l-4.99-5zm-6 0C7.01 14 5 11.99 5 9.5S7.01 5 9.5 5 14 7.01 14 9.5 11.99 14 9.5 14z"/>
        </svg>
      </div>
      <select id="incomingSort" class="form-control" style="width:200px">
        <option value="date-desc">📅 Date (Newest)</option>
        <option value="date-asc">📅 Date (Oldest)</option>
        <option value="category-asc">📂 Category (A-Z)</option>
        <option value="category-desc">📂 Category (Z-A)</option>
        <option value="source-asc">🏢 Source (A-Z)</option>
        <option value="source-desc">🏢 Source (Z-A)</option>
        <option value="status-asc">📊 Status (A-Z)</option>
        <option value="status-desc">📊 Status (Z-A)</option>
      </select>
    </div>

    <!-- TABLE -->
    <div id="incomingTableWrap"></div>
  </div>
</div>

<?php include 'modals/incoming_modals.php'; ?>
<hr>
<div class="toast-container" id="toastContainer"></div>

<script>
const CSRF_TOKEN = '<?= htmlspecialchars($csrf) ?>';
const CURRENT_USER = <?= json_encode($user) ?>;
const USERS_LIST = <?= json_encode($users) ?>;
const DEPTS_LIST = <?= json_encode($departments) ?>;
</script>
<script src="assets/incoming.js"></script>

</body>
</html>