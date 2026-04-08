<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/security.php';

if (!empty($_SESSION['user'])) {
    $db = Database::connect();
    $db->prepare("INSERT INTO audit_logs (action, description, performed_by) VALUES (?,?,?)")
       ->execute(['LOGOUT', "Logged out: {$_SESSION['user']['full_name']}", $_SESSION['user']['id']]);
}
$_SESSION = [];
if (ini_get('session.use_cookies')) {
    $p = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
}
session_destroy();
header('Location: ' . BASE_URL . '/login.php?logout=1');
exit;
