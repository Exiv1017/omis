<?php
// login.php
require_once 'config/db.php';
require_once 'config/security.php';
if (!empty($_SESSION['user'])) {
    header('Location: index.php');
    exit;
}
$error = $_SESSION['login_error'] ?? '';
unset($_SESSION['login_error']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>OMIS– Sign In</title>
  <link rel="stylesheet" href="assets/style.css" />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
</head>
<body class="login-body">

  <div class="login-wrapper">
    <div class="login-card">

      <!-- LEFT PANEL -->
      <div class="login-left">
        <div class="login-left-icon">
          <span>🏛️</span>
        </div>
        <h1 class="login-left-title">OFFICE OF THE MAYOR <HR>INFORMATION SYSTEM</h1>
        <p class="login-left-subtitle">
          OMIS — Track, monitor, and serves as the official information platform of the office of the mayor.
        </p>
        <ul class="login-features">
          <li><span class="feat-check"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span> Official Communication Tracking</li>
          <li><span class="feat-check"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span> Response Trail Management</li>
          <li><span class="feat-check"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span> Monthly Communication Reports</li>
          <li><span class="feat-check"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span> Role-Based Access Control</li>
          <li><span class="feat-check"><svg viewBox="0 0 24 24"><path d="M9 16.17L4.83 12l-1.42 1.41L9 19 21 7l-1.41-1.41L9 16.17z"/></svg></span> Complete Audit Log System</li>
        </ul>
      </div>

      <!-- RIGHT PANEL -->
      <div class="login-right">
        <div class="login-right-inner">
          <h2 class="login-welcome">Welcome back!</h2>
          <p class="login-sub">Sign in to your account to continue.</p>

          <?php if ($error): ?>
            <div class="login-alert">⚠️ <?= htmlspecialchars($error) ?></div>
          <?php endif; ?>

          <form method="POST" action="auth/login.php" id="loginForm">
            <?= csrfField() ?>
            <div class="lf-group">
              <label class="lf-label">Username</label>
              <input type="text" name="username" class="lf-input" placeholder="Enter your username" required autocomplete="username" />
            </div>
            <div class="lf-group">
              <label class="lf-label">Password</label>
              <div class="lf-pass-wrap">
                <input type="password" name="password" class="lf-input" id="passInput" placeholder="Enter your password" required autocomplete="current-password" />
                <button type="button" class="lf-eye" onclick="togglePass()" id="eyeBtn" title="Show/Hide">👁</button>
              </div>
            </div>
            <button type="submit" class="lf-submit">
              <svg viewBox="0 0 24 24" style="width:16px;height:16px;fill:white"><path d="M11 7L9.6 8.4l2.6 2.6H2v2h10.2l-2.6 2.6L11 17l5-5-5-5zm9 12h-8v2h8c1.1 0 2-.9 2-2V5c0-1.1-.9-2-2-2h-8v2h8v14z"/></svg> Sign In
            </button>
          </form>

          <p class="login-footer-note">
            OMIS &copy; <?= date('Y') ?> Office of the Mayor, Siniloan Laguna
          </p>
        </div>
      </div>

    </div>
  </div>

  <script>
    function togglePass() {
      const i = document.getElementById('passInput');
      const b = document.getElementById('eyeBtn');
      if (i.type === 'password') { i.type = 'text'; b.innerHTML = '<svg viewBox="0 0 24 24" style="width:18px;height:18px;fill:currentColor"><path d="M12 7c2.76 0 5 2.24 5 5 0 .65-.13 1.26-.36 1.83l2.92 2.92c1.51-1.26 2.7-2.89 3.43-4.75-1.73-4.39-6-7.5-11-7.5-1.4 0-2.74.25-3.98.7l2.16 2.16C10.74 7.13 11.35 7 12 7zM2 4.27l2.28 2.28.46.46C3.08 8.3 1.78 10.02 1 12c1.73 4.39 6 7.5 11 7.5 1.55 0 3.03-.3 4.38-.84l.42.42L19.73 22 21 20.73 3.27 3 2 4.27zM7.53 9.8l1.55 1.55c-.05.21-.08.43-.08.65 0 1.66 1.34 3 3 3 .22 0 .44-.03.65-.08l1.55 1.55c-.67.33-1.41.53-2.2.53-2.76 0-5-2.24-5-5 0-.79.2-1.53.53-2.2zm4.31-.78l3.15 3.15.02-.16c0-1.66-1.34-3-3-3l-.17.01z"/></svg>'; }
      else { i.type = 'password'; b.innerHTML = '<svg viewBox="0 0 24 24" style="width:18px;height:18px;fill:currentColor"><path d="M12 4.5C7 4.5 2.73 7.61 1 12c1.73 4.39 6 7.5 11 7.5s9.27-3.11 11-7.5c-1.73-4.39-6-7.5-11-7.5zM12 17c-2.76 0-5-2.24-5-5s2.24-5 5-5 5 2.24 5 5-2.24 5-5 5zm0-8c-1.66 0-3 1.34-3 3s1.34 3 3 3 3-1.34 3-3-1.34-3-3-3z"/></svg>'; }
    }
  </script>
</body>
</html>
