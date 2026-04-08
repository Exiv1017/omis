<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/security.php';
$user = requireAuth(0); // System Admin only
$db   = Database::connect();

$users   = $db->query("SELECT u.*, COUNT(uma.module_id) as module_count FROM users u LEFT JOIN user_module_access uma ON uma.user_id = u.id GROUP BY u.id ORDER BY u.level ASC, u.full_name ASC")->fetchAll();
$modules = $db->query("SELECT * FROM modules WHERE is_active = 1 ORDER BY sort_order")->fetchAll();
$csrf    = generateCsrfToken();

$levelNames = [0 => 'System Admin', 1 => 'LCE / Mayor', 2 => 'Admin Officer', 3 => 'Encoder / Staff'];
$levelColors = [0 => '#7c3aed', 1 => '#166534', 2 => '#1d4ed8', 3 => '#b45309'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>OMIS — User Management</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
  <div class="topbar-brand">
    <div class="topbar-icon">
      <svg viewBox="0 0 24 24"><path d="M12 3L2 12h3v9h6v-6h2v6h6v-9h3L12 3z"/></svg>
    </div>
    <div>
      <div class="topbar-name">OMIS</div>
      <div class="topbar-loc">Office of the Mayor &mdash; LGU Siniloan, Laguna</div>
    </div>
  </div>
  <div class="topbar-right">
    <div class="topbar-user">
      <div class="user-avatar" style="background:#7c3aed"><?= htmlspecialchars($user['initials']) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
        <div class="user-role">System Administrator</div>
      </div>
    </div>
    <a href="../auth/logout.php" class="btn-logout">
      <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
      Logout
    </a>
  </div>
</div>

<div class="layout">
  <!-- SIDEBAR -->
  <div class="sidebar">
    <div class="sidebar-label">Navigation</div>
    <a href="../dashboard.php" class="sidebar-btn">
      <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
      <span>Dashboard</span>
    </a>
    <div class="sidebar-label" style="margin-top:10px">Administration</div>
    <a href="users.php" class="sidebar-btn active">
      <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      <span>User Management</span>
    </a>
    <a href="departments.php" class="sidebar-btn">
      <svg viewBox="0 0 24 24"><path d="M12 7V3H2v18h20V7H12zM6 19H4v-2h2v2zm0-4H4v-2h2v2zm0-4H4V9h2v2zm0-4H4V5h2v2zm4 12H8v-2h2v2zm0-4H8v-2h2v2zm0-4H8V9h2v2zm0-4H8V5h2v2zm10 12h-8v-2h2v-2h-2v-2h2v-2h-2V9h8v10zm-2-8h-2v2h2v-2zm0 4h-2v2h2v-2z"/></svg>
      <span>Departments</span>
    </a>
    <div class="sidebar-label" style="margin-top:10px">Account</div>
    <a href="../auth/logout.php" class="sidebar-btn">
      <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
      <span>Logout</span>
    </a>
  </div>

  <!-- MAIN -->
  <div class="main">
    <div class="page-header">
      <div>
        <div class="page-title">User Management</div>
        <div class="page-subtitle">Manage user accounts and module access permissions</div>
      </div>
      <button class="btn btn-primary" onclick="openAddUser()">
        <svg viewBox="0 0 24 24" style="width:14px;height:14px;fill:white"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
        Add User
      </button>
    </div>

    <!-- Users Table -->
    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Full Name</th>
            <th>Username</th>
            <th>Position</th>
            <th>Level</th>
            <th style="width:100px">Modules</th>
            <th style="width:80px">Status</th>
            <th style="width:160px">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($users as $u): ?>
          <tr>
            <td>
              <div style="display:flex;align-items:center;gap:10px">
                <div class="user-avatar-sm" style="background:<?= $levelColors[$u['level']] ?? '#6b7280' ?>">
                  <?= htmlspecialchars(strtoupper(substr($u['full_name'],0,1).substr(strrchr($u['full_name'],' ')??' ',1,1))) ?>
                </div>
                <div>
                  <div style="font-weight:600;font-size:13px;color:#1f2937"><?= htmlspecialchars($u['full_name']) ?></div>
                  <div style="font-size:11px;color:#9ca3af"><?= $u['last_login'] ? 'Last login: '.date('M d, Y', strtotime($u['last_login'])) : 'Never logged in' ?></div>
                </div>
              </div>
            </td>
            <td style="font-size:12px;font-family:monospace;color:#374151"><?= htmlspecialchars($u['username']) ?></td>
            <td style="font-size:12px;color:#6b7280"><?= htmlspecialchars($u['position']) ?></td>
            <td>
              <span class="level-badge" style="background:<?= $levelColors[$u['level']] ?? '#6b7280' ?>20;color:<?= $levelColors[$u['level']] ?? '#6b7280' ?>">
                <?= htmlspecialchars($levelNames[$u['level']] ?? 'Unknown') ?>
              </span>
            </td>
            <td style="font-size:12px;text-align:center;font-weight:600;color:#166534">
              <?= (int)$u['level'] === 0 ? 'All' : (int)$u['module_count'] ?>
            </td>
            <td>
              <span class="badge <?= $u['is_active'] ? 'badge-approved' : 'badge-disapproved' ?>">
                <?= $u['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td>
              <div class="action-group">
                <?php if ($u['level'] !== 0): ?>
                <button class="btn btn-ghost btn-sm" onclick="openAccess(<?= $u['id'] ?>, <?= htmlspecialchars(json_encode($u['full_name'])) ?>)">Access</button>
                <?php endif; ?>
                <button class="btn btn-ghost btn-sm" onclick="openEditUser(<?= htmlspecialchars(json_encode($u)) ?>)">Edit</button>
                <?php if ($u['id'] !== $user['id']): ?>
                <button class="btn btn-<?= $u['is_active'] ? 'danger' : 'accent' ?> btn-sm"
                  onclick="toggleUser(<?= $u['id'] ?>, <?= $u['is_active'] ?>, <?= htmlspecialchars(json_encode($u['full_name'])) ?>)">
                  <?= $u['is_active'] ? 'Deactivate' : 'Activate' ?>
                </button>
                <?php if ($u['level'] !== 0): ?>
                <button class="btn btn-danger btn-sm"
                  onclick="deleteUser(<?= $u['id'] ?>, <?= htmlspecialchars(json_encode($u['full_name'])) ?>)">
                  Delete
                </button>
                <?php endif; ?>
                <?php endif; ?>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- ADD/EDIT USER MODAL -->
<div class="overlay hidden" id="userFormOverlay">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="userFormTitle">Add User</h3>
      <button class="modal-close" onclick="closeUserForm()">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="uId"/>
      <div class="form-group">
        <label class="form-label">Full Name <span class="req">*</span></label>
        <input type="text" class="form-control" id="uName" placeholder="e.g. Juan dela Cruz"/>
      </div>
      <div class="form-group">
        <label class="form-label">Username <span class="req">*</span></label>
        <input type="text" class="form-control" id="uUsername" placeholder="e.g. jdelacruz" autocomplete="off"/>
      </div>
      <div class="form-group">
        <label class="form-label">Position / Role <span class="req">*</span></label>
        <input type="text" class="form-control" id="uPosition" placeholder="e.g. Administrative Aide"/>
      </div>
      <div class="form-group">
        <label class="form-label">Access Level <span class="req">*</span></label>
        <select class="form-control" id="uLevel">
          <option value="1">Level 1 — LCE / Mayor</option>
          <option value="2">Level 2 — Admin Officer / Supervisor</option>
          <option value="3" selected>Level 3 — Encoder / Staff</option>
        </select>
      </div>
      <div class="form-group" id="uPassGroup">
        <label class="form-label">Password <span class="req" id="uPassReq">*</span> <span id="uPassHint" class="form-hint" style="display:inline;margin-left:6px"></span></label>
        <input type="password" class="form-control" id="uPassword" placeholder="Enter password" autocomplete="new-password"/>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeUserForm()">Cancel</button>
      <button class="btn btn-primary" onclick="saveUser()">Save User</button>
    </div>
  </div>
</div>

<!-- MODULE ACCESS MODAL -->
<div class="overlay hidden" id="accessOverlay">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title">Module Access — <span id="accessUserName"></span></h3>
      <button class="modal-close" onclick="closeAccess()">&times;</button>
    </div>
    <div class="modal-body" id="accessBody">
      <div class="loading-box"><div class="spinner"></div> Loading...</div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeAccess()">Cancel</button>
      <button class="btn btn-primary" onclick="saveAccess()">Save Access</button>
    </div>
  </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script>
const CSRF_TOKEN = '<?= htmlspecialchars($csrf) ?>';
const MODULES = <?= json_encode($modules) ?>;
let currentAccessUserId = null;

// ── Overlay helpers ──────────────────────────────────────────
function openOverlay(id) { document.getElementById(id).classList.remove('hidden'); }
function closeOverlay(id) { document.getElementById(id).classList.add('hidden'); }

// ── Toast ────────────────────────────────────────────────────
function toast(msg, type='success') {
  const c = document.getElementById('toastContainer');
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.textContent = msg;
  c.appendChild(t);
  setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 300); }, 3000);
}

// ── User Form ────────────────────────────────────────────────
function openAddUser() {
  document.getElementById('userFormTitle').textContent = 'Add New User';
  document.getElementById('uId').value = '';
  document.getElementById('uName').value = '';
  document.getElementById('uUsername').value = '';
  document.getElementById('uPosition').value = '';
  document.getElementById('uLevel').value = '3';
  document.getElementById('uPassword').value = '';
  document.getElementById('uPassReq').style.display = 'inline';
  document.getElementById('uPassHint').textContent = '';
  document.getElementById('uUsername').readOnly = false;
  openOverlay('userFormOverlay');
}

function openEditUser(u) {
  document.getElementById('userFormTitle').textContent = 'Edit User';
  document.getElementById('uId').value       = u.id;
  document.getElementById('uName').value     = u.full_name;
  document.getElementById('uUsername').value = u.username;
  document.getElementById('uUsername').readOnly = true;
  document.getElementById('uPosition').value = u.position;
  document.getElementById('uLevel').value    = u.level;
  document.getElementById('uPassword').value = '';
  document.getElementById('uPassReq').style.display = 'none';
  document.getElementById('uPassHint').textContent = '(Leave blank to keep current password)';
  openOverlay('userFormOverlay');
}

function closeUserForm() { closeOverlay('userFormOverlay'); }

async function saveUser() {
  const id       = document.getElementById('uId').value;
  const name     = document.getElementById('uName').value.trim();
  const username = document.getElementById('uUsername').value.trim();
  const position = document.getElementById('uPosition').value.trim();
  const level    = document.getElementById('uLevel').value;
  const password = document.getElementById('uPassword').value;

  if (!name || !username || !position) { toast('Please fill in all required fields.', 'danger'); return; }
  if (!id && !password) { toast('Password is required for new users.', 'danger'); return; }

  const payload = { id: id || null, full_name: name, username, position, level: parseInt(level), password };

  try {
    const res = await fetch('api/user_api.php?action=' + (id ? 'update' : 'create'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
      body: JSON.stringify(payload)
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message);
    toast(id ? 'User updated successfully.' : 'User created successfully.');
    closeUserForm();
    setTimeout(() => location.reload(), 800);
  } catch(e) { toast(e.message, 'danger'); }
}

// ── Module Access ─────────────────────────────────────────────
async function openAccess(userId, userName) {
  currentAccessUserId = userId;
  document.getElementById('accessUserName').textContent = userName;
  document.getElementById('accessBody').innerHTML = '<div class="loading-box"><div class="spinner"></div> Loading...</div>';
  openOverlay('accessOverlay');

  const res  = await fetch(`api/user_api.php?action=get_access&user_id=${userId}`, {
    headers: { 'X-CSRF-TOKEN': CSRF_TOKEN }
  });
  const data = await res.json();
  const access = data.data || [];

  const accessMap = {};
  access.forEach(a => accessMap[a.module_id] = a);

  let html = '<div class="access-module-list">';
  MODULES.forEach(m => {
    const a = accessMap[m.id] || {};
    html += `
    <div class="access-module-item">
      <div class="access-module-name">${m.name}</div>
      <div class="access-module-desc">${m.description}</div>
      <div class="access-perms">
        <label class="perm-check">
          <input type="checkbox" data-module="${m.id}" data-perm="view" ${a.can_view ? 'checked' : ''}> View
        </label>
        <label class="perm-check">
          <input type="checkbox" data-module="${m.id}" data-perm="encode" ${a.can_encode ? 'checked' : ''}> Encode
        </label>
        <label class="perm-check">
          <input type="checkbox" data-module="${m.id}" data-perm="approve" ${a.can_approve ? 'checked' : ''}> Approve
        </label>
      </div>
    </div>`;
  });
  html += '</div>';
  document.getElementById('accessBody').innerHTML = html;
}

function closeAccess() { closeOverlay('accessOverlay'); currentAccessUserId = null; }

async function saveAccess() {
  if (!currentAccessUserId) return;
  const perms = [];
  document.querySelectorAll('[data-module]').forEach(cb => {
    const mId  = cb.dataset.module;
    const perm = cb.dataset.perm;
    let entry  = perms.find(p => p.module_id == mId);
    if (!entry) { entry = { module_id: mId, can_view:0, can_encode:0, can_approve:0 }; perms.push(entry); }
    if (cb.checked) entry['can_' + perm] = 1;
  });

  try {
    const res = await fetch('api/user_api.php?action=save_access', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
      body: JSON.stringify({ user_id: currentAccessUserId, permissions: perms })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message);
    toast('Module access updated successfully.');
    closeAccess();
    setTimeout(() => location.reload(), 800);
  } catch(e) { toast(e.message, 'danger'); }
}

// ── Delete User ──────────────────────────────────────────────
async function deleteUser(id, name) {
  if (!confirm(`⚠️ PERMANENT DELETE\n\nAre you sure you want to permanently delete "${name}"?\n\nThis cannot be undone!`)) return;
  try {
    const res = await fetch('api/user_api.php?action=delete', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
      body: JSON.stringify({ id })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message);
    toast('User permanently deleted.');
    setTimeout(() => location.reload(), 800);
  } catch(e) { toast(e.message, 'danger'); }
}

// ── Toggle User ──────────────────────────────────────────────
async function toggleUser(id, currentStatus, name) {
  const action = currentStatus ? 'deactivate' : 'activate';
  if (!confirm(`${action.charAt(0).toUpperCase()+action.slice(1)} user "${name}"?`)) return;
  try {
    const res = await fetch(`api/user_api.php?action=toggle`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
      body: JSON.stringify({ id, active: currentStatus ? 0 : 1 })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message);
    toast(`User ${action}d successfully.`);
    setTimeout(() => location.reload(), 800);
  } catch(e) { toast(e.message, 'danger'); }
}
</script>
</body>
</html>