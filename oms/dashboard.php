<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/security.php';
$user = requireAuth();
$db   = Database::connect();

// Get modules assigned to this user
$stmt = $db->prepare("
    SELECT m.*, uma.can_view, uma.can_encode, uma.can_approve
    FROM modules m
    INNER JOIN user_module_access uma ON uma.module_id = m.id
    WHERE uma.user_id = ? AND m.is_active = 1
    ORDER BY m.sort_order ASC
");
$stmt->execute([$user['id']]);
$modules = $stmt->fetchAll();

function resolveModuleUrl(string $rawUrl): string {
  $rawUrl = trim($rawUrl);
  if ($rawUrl === '' || $rawUrl === '#') {
    return '#';
  }

  // Already absolute URL
  if (preg_match('#^https?://#i', $rawUrl)) {
    return $rawUrl;
  }

  // DTS module path should follow DTS_BASE_URL (works in nested deployments)
  if (stripos($rawUrl, '/dts') === 0) {
    $suffix = substr($rawUrl, 4);
    $suffix = ($suffix === false) ? '' : $suffix;
    return rtrim(DTS_BASE_URL, '/') . $suffix;
  }

  if ($rawUrl[0] === '/') {
    $parts = parse_url(BASE_URL);
    $origin = ($parts['scheme'] ?? 'http') . '://' . ($parts['host'] ?? ($_SERVER['HTTP_HOST'] ?? 'localhost'));
    if (!empty($parts['port'])) {
      $origin .= ':' . $parts['port'];
    }
    return $origin . $rawUrl;
  }

  return rtrim(BASE_URL, '/') . '/' . ltrim($rawUrl, '/');
}

// Stats for admin sidebar
$totalUsers   = $db->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
$totalModules = $db->query("SELECT COUNT(*) FROM modules WHERE is_active = 1")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>OMIS — Dashboard</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet"/>
</head>
<body>

<!-- TOPBAR -->
<div class="topbar">
  <div class="topbar-brand">
    <div class="topbar-icon">
      <svg viewBox="0 0 24 24"><path d="M12 3L2 12h3v9h6v-6h2v6h6v-9h3L12 3zm0 2.7L19 12v8h-4v-6H9v6H5v-8l7-6.3z"/></svg>
    </div>
    <div>
      <div class="topbar-name">OMIS</div>
      <div class="topbar-loc">Office of the Mayor &mdash; LGU Siniloan, Laguna</div>
    </div>
  </div>
  <div class="topbar-right">
    <div class="topbar-user">
      <div class="user-avatar"><?= htmlspecialchars($user['initials']) ?></div>
      <div>
        <div class="user-name"><?= htmlspecialchars($user['full_name']) ?></div>
        <div class="user-role"><?= htmlspecialchars($user['position']) ?></div>
      </div>
    </div>
    <a href="auth/logout.php" class="btn-logout">
      <svg viewBox="0 0 24 24"><path d="M17 7l-1.41 1.41L18.17 11H8v2h10.17l-2.58 2.58L17 17l5-5-5-5zM4 5h8V3H4c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h8v-2H4V5z"/></svg>
      Logout
    </a>
  </div>
</div>

<!-- LAYOUT -->
<div class="layout">

  <!-- SIDEBAR -->
  <div class="sidebar">
    <div class="sidebar-label">Navigation</div>
    <a href="dashboard.php" class="sidebar-btn active">
      <svg viewBox="0 0 24 24"><path d="M3 13h8V3H3v10zm0 8h8v-6H3v6zm10 0h8V11h-8v10zm0-18v6h8V3h-8z"/></svg>
      <span>Dashboard</span>
    </a>
    <?php if ($user['level'] === 0): ?>
    <div class="sidebar-label" style="margin-top:10px">Administration</div>
    <a href="admin/users.php" class="sidebar-btn">
      <svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>
      <span>User Management</span>
    </a>
    <?php endif; ?>
  </div>

  <!-- MAIN -->
  <div class="main">

    <div class="page-header">
      <div>
        <div class="page-title">Welcome, <?= htmlspecialchars(explode(' ', $user['full_name'])[0]) ?>!</div>
        <div class="page-subtitle">Select a module below to get started.</div>
      </div>
    </div>

    <!-- Module Cards -->
    <?php if (empty($modules)): ?>
    <div class="empty-modules">
      <svg viewBox="0 0 24 24"><path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm1 15h-2v-2h2v2zm0-4h-2V7h2v6z"/></svg>
      <div class="empty-modules-title">No modules assigned yet</div>
      <div class="empty-modules-sub">Please contact the System Administrator to request access.</div>
    </div>
    <?php else: ?>
    <div class="module-grid" id="modules">
      <?php foreach ($modules as $mod): ?>
      <?php
        $moduleUrl = resolveModuleUrl((string)$mod['url']);
        $isLive    = $moduleUrl !== '#';
        $perms    = [];
        if ($mod['can_view'])    $perms[] = 'View';
        if ($mod['can_encode'])  $perms[] = 'Encode';
        if ($mod['can_approve']) $perms[] = 'Approve';
        $permStr  = implode(' · ', $perms);
      ?>
      <div class="module-card <?= $isLive ? '' : 'module-card--soon' ?>"
           <?= $isLive ? "onclick=\"window.location='" . htmlspecialchars($moduleUrl, ENT_QUOTES, 'UTF-8') . "'\"" : '' ?>>
        <div class="module-card-icon" style="background:<?= htmlspecialchars($mod['color']) ?>20; color:<?= htmlspecialchars($mod['color']) ?>">
          <?= getModuleIcon($mod['icon']) ?>
        </div>
        <div class="module-card-body">
          <div class="module-card-name"><?= htmlspecialchars($mod['name']) ?></div>
          <div class="module-card-desc"><?= htmlspecialchars($mod['description']) ?></div>
          <div class="module-card-perms"><?= htmlspecialchars($permStr) ?></div>
        </div>
        <?php if ($isLive): ?>
        <div class="module-card-arrow">
          <svg viewBox="0 0 24 24"><path d="M10 6L8.59 7.41 13.17 12l-4.58 4.59L10 18l6-6-6-6z"/></svg>
        </div>
        <?php else: ?>
        <div class="module-card-soon-badge">Coming Soon</div>
        <?php endif; ?>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div>
</div>

</body>
</html>
<?php
function getModuleIcon(string $icon): string {
    $icons = [
        'mail'   => '<svg viewBox="0 0 24 24"><path d="M20 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V6c0-1.1-.9-2-2-2zm0 4l-8 5-8-5V6l8 5 8-5v2z"/></svg>',
        'folder' => '<svg viewBox="0 0 24 24"><path d="M10 4H4c-1.1 0-2 .9-2 2v12c0 1.1.9 2 2 2h16c1.1 0 2-.9 2-2V8c0-1.1-.9-2-2-2h-8l-2-2z"/></svg>',
        'users'  => '<svg viewBox="0 0 24 24"><path d="M16 11c1.66 0 2.99-1.34 2.99-3S17.66 5 16 5c-1.66 0-3 1.34-3 3s1.34 3 3 3zm-8 0c1.66 0 2.99-1.34 2.99-3S9.66 5 8 5C6.34 5 5 6.34 5 8s1.34 3 3 3zm0 2c-2.33 0-7 1.17-7 3.5V19h14v-2.5c0-2.33-4.67-3.5-7-3.5zm8 0c-.29 0-.62.02-.97.05 1.16.84 1.97 1.97 1.97 3.45V19h6v-2.5c0-2.33-4.67-3.5-7-3.5z"/></svg>',
        'chart'  => '<svg viewBox="0 0 24 24"><path d="M19 3H5c-1.1 0-2 .9-2 2v14c0 1.1.9 2 2 2h14c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2zM9 17H7v-7h2v7zm4 0h-2V7h2v10zm4 0h-2v-4h2v4z"/></svg>',
    ];
    return $icons[$icon] ?? $icons['folder'];
}
?>
