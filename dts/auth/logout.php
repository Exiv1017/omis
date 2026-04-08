<?php
// auth/logout.php — DTS Logout → Redirect to OMIS
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/security.php';

if (!empty($_SESSION['user'])) {
    $db = Database::connect();
    logAudit($db, 'LOGOUT', "Logged out: {$_SESSION['user']['full_name']}", null, $_SESSION['user']['id']);
}

$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $p['path'], $p['domain'], $p['secure'], $p['httponly']
    );
}
session_destroy();

// Redirect to OMIS login instead of DTS login
header('Location: ' . IMS_BASE_URL . '/login.php?logout=1');
exit;