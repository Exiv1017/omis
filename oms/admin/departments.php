<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/security.php';
$user = requireAuth(0); // System Admin only
$db   = Database::connect();

$departments = $db->query("SELECT d.*, u.full_name as created_by_name FROM departments d LEFT JOIN users u ON d.created_by = u.id ORDER BY d.type ASC, d.name ASC")->fetchAll();
$csrf = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>OMIS — Department Management</title>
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
    <a href="users.php" class="sidebar-btn">
      <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      <span>User Management</span>
    </a>
    <a href="departments.php" class="sidebar-btn active">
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
        <div class="page-title">Department Management</div>
        <div class="page-subtitle">Manage departments and offices for forwarding communications</div>
      </div>
      <button class="btn btn-primary" onclick="openAddDept()">
        <svg viewBox="0 0 24 24" style="width:14px;height:14px;fill:white"><path d="M19 13h-6v6h-2v-6H5v-2h6V5h2v6h6v2z"/></svg>
        Add Department
      </button>
    </div>

    <div class="table-wrap">
      <table>
        <thead>
          <tr>
            <th>Department / Office</th>
            <th style="width:120px">Type</th>
            <th style="width:100px">Status</th>
            <th style="width:180px">Created By</th>
            <th style="width:180px">Actions</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($departments as $d): ?>
          <tr>
            <td style="font-weight:600;font-size:13px;color:#1f2937"><?= htmlspecialchars($d['name']) ?></td>
            <td>
              <span class="badge" style="background:<?= $d['type']==='Internal'?'#dcfce7':'#dbeafe' ?>;color:<?= $d['type']==='Internal'?'#166534':'#1e40af' ?>">
                <?= htmlspecialchars($d['type']) ?>
              </span>
            </td>
            <td>
              <span class="badge <?= $d['is_active'] ? 'badge-approved' : 'badge-disapproved' ?>">
                <?= $d['is_active'] ? 'Active' : 'Inactive' ?>
              </span>
            </td>
            <td style="font-size:12px;color:#6b7280"><?= htmlspecialchars($d['created_by_name'] ?? 'System') ?></td>
            <td>
              <div class="action-group">
                <button class="btn btn-ghost btn-sm" onclick="editDept(<?= htmlspecialchars(json_encode($d)) ?>)">Edit</button>
                <button class="btn btn-<?= $d['is_active'] ? 'danger' : 'accent' ?> btn-sm"
                  onclick="toggleDept(<?= $d['id'] ?>, <?= $d['is_active'] ?>, <?= htmlspecialchars(json_encode($d['name'])) ?>)">
                  <?= $d['is_active'] ? 'Deactivate' : 'Activate' ?>
                </button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- DEPT FORM MODAL -->
<div class="overlay hidden" id="deptFormOverlay">
  <div class="modal">
    <div class="modal-header">
      <h3 class="modal-title" id="deptFormTitle">Add Department</h3>
      <button class="modal-close" onclick="closeDeptForm()">&times;</button>
    </div>
    <div class="modal-body">
      <input type="hidden" id="dId"/>
      <div class="form-group">
        <label class="form-label">Department / Office Name <span class="req">*</span></label>
        <input type="text" class="form-control" id="dName" placeholder="e.g. Treasury Office"/>
      </div>
      <div class="form-group">
        <label class="form-label">Type <span class="req">*</span></label>
        <select class="form-control" id="dType">
          <option value="Internal">Internal (within LGU)</option>
          <option value="External">External (other agencies)</option>
        </select>
      </div>
    </div>
    <div class="modal-footer">
      <button class="btn btn-ghost" onclick="closeDeptForm()">Cancel</button>
      <button class="btn btn-primary" onclick="saveDept()">Save</button>
    </div>
  </div>
</div>

<div class="toast-container" id="toastContainer"></div>

<script>
const CSRF_TOKEN = '<?= htmlspecialchars($csrf) ?>';

function openOverlay(id) { document.getElementById(id).classList.remove('hidden'); }
function closeOverlay(id) { document.getElementById(id).classList.add('hidden'); }

function toast(msg, type='success') {
  const c = document.getElementById('toastContainer');
  const t = document.createElement('div');
  t.className = `toast ${type}`;
  t.textContent = msg;
  c.appendChild(t);
  setTimeout(() => { t.classList.add('out'); setTimeout(() => t.remove(), 300); }, 3000);
}

function openAddDept() {
  document.getElementById('deptFormTitle').textContent = 'Add Department';
  document.getElementById('dId').value = '';
  document.getElementById('dName').value = '';
  document.getElementById('dType').value = 'External';
  openOverlay('deptFormOverlay');
}

function editDept(d) {
  document.getElementById('deptFormTitle').textContent = 'Edit Department';
  document.getElementById('dId').value = d.id;
  document.getElementById('dName').value = d.name;
  document.getElementById('dType').value = d.type;
  openOverlay('deptFormOverlay');
}

function closeDeptForm() { closeOverlay('deptFormOverlay'); }

async function saveDept() {
  const id   = document.getElementById('dId').value;
  const name = document.getElementById('dName').value.trim();
  const type = document.getElementById('dType').value;
  if (!name) { toast('Department name is required.', 'danger'); return; }

  try {
    const res = await fetch('api/department_api.php?action=' + (id ? 'update' : 'create'), {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
      body: JSON.stringify({ id: id || null, name, type })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message);
    toast(id ? 'Department updated.' : 'Department added.');
    closeDeptForm();
    setTimeout(() => location.reload(), 800);
  } catch(e) { toast(e.message, 'danger'); }
}

async function toggleDept(id, active, name) {
  const action = active ? 'deactivate' : 'activate';
  if (!confirm(`${action.charAt(0).toUpperCase()+action.slice(1)} "${name}"?`)) return;
  try {
    const res = await fetch('api/department_api.php?action=toggle', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF_TOKEN },
      body: JSON.stringify({ id, active: active ? 0 : 1 })
    });
    const data = await res.json();
    if (!data.success) throw new Error(data.message);
    toast(`Department ${action}d.`);
    setTimeout(() => location.reload(), 800);
  } catch(e) { toast(e.message, 'danger'); }
}
</script>
</body>
</html>