<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/config/security.php';

if (!empty($_SESSION['user'])) {
    header('Location: ' . BASE_URL . '/dashboard.php');
    exit;
}
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8"/>
  <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
  <title>OMIS — Sign In</title>
  <link rel="stylesheet" href="<?= BASE_URL ?>/assets/style.css"/>
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet"/>
</head>
<body class="login-body">
  <div class="login-wrapper">
    <div class="login-card">
      <div class="login-left">
        <div class="login-left-icon">
          <svg viewBox="0 0 24 24"><path d="M12 3L2 12h3v9h6v-6h2v6h6v-9h3L12 3zm0 2.7L19 12v8h-4v-6H9v6H5v-8l7-6.3z"/></svg>
        </div>
        <br>
        <h1 class="login-left-title" style="text-align:center">OFFICE OF THE MAYOR<hr>INFORMATION SYSTEM</h1>
        <p class="login-left-subtitle">OMIS — Track, monitor, and serves as the official information platform of the office of the mayor.</p>
        <ul class="login-features">
          <li><span class="feat-check"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span> Official Communication Tracking</li>
          <li><span class="feat-check"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span> Response Trail Management</li>
          <li><span class="feat-check"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span> Role-Based Access Control</li>
          <li><span class="feat-check"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span> User & Module Management</li>
          <li><span class="feat-check"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span> Complete Audit Log System</li>
        </ul>
      </div>
      <div class="login-right">
        <div class="login-right-inner">
          <h2 class="login-welcome">Welcome back!</h2>
          <p class="login-sub">Sign in to your account to continue.</p>
          <?php if ($error): ?>
            <div class="login-alert"><?= htmlspecialchars($error) ?></div>
          <?php endif; ?>
          <form method="POST" action="<?= BASE_URL ?>/auth/login.php">
            <?= csrfField() ?>
            <div class="lf-group">
              <label class="lf-label">Username</label>
              <input type="text" name="username" class="lf-input" placeholder="Enter your username" required autocomplete="username"/>
            </div>
            <div class="lf-group">
              <label class="lf-label">Password</label>
              <div class="lf-pass-wrap">
                <input type="password" name="password" class="lf-input" id="passInput" placeholder="Enter your password" required autocomplete="current-password"/>
                <button type="button" class="lf-eye" onclick="togglePass()" id="eyeBtn">
                  <svg viewBox="0 0 24 24" style="width:18px;height:18px;fill:currentColor"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>
                </button>
              </div>
            </div>
            <button type="submit" class="lf-submit">
              <svg viewBox="0 0 24 24" style="width:16px;height:16px;fill:white"><path d="M11 7L9.6 8.4l2.6 2.6H2v2h10.2l-2.6 2.6L11 17l5-5-5-5zm9 12h-8v2h8c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-8v2h8v14z"/></svg>
              Sign In
            </button>
          </form>
          <p class="login-footer-note">OMIS &copy; <?= date('Y') ?> Office of the Mayor, Siniloan Laguna</p>
        </div>
      </div>
    </div>
  </div>
  <script>
    function togglePass() {
      const i = document.getElementById('passInput');
      i.type = i.type === 'password' ? 'text' : 'password';
    }
  </script>
</body>
</html>
