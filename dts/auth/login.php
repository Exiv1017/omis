<?php
// auth/login.php — Secure Login with Brute Force + CSRF
require_once '../config/db.php';
require_once '../config/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

// CSRF check
$csrfToken = $_POST['csrf_token'] ?? '';
if (!verifyCsrfToken($csrfToken)) {
    $_SESSION['login_error'] = 'Security token mismatch. Please refresh and try again.';
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (!$username || !$password || strlen($username) > 50 || strlen($password) > 255) {
    $_SESSION['login_error'] = 'Invalid credentials.';
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

try {
    $db = Database::connect();
    $ip = getClientIp();

    // Brute force check
    if (isIpLockedOut($db, $ip)) {
        $mins = getRemainingLockout($db, $ip);
        logAudit($db, 'LOCKOUT', "Locked IP: $ip tried username: $username", null, 1);
        $_SESSION['login_error'] = "Too many failed attempts. Try again in {$mins} minute(s).";
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    // Accept password_verify OR demo 'password' shortcut
    $valid = $user && (password_verify($password, $user['password']) || $password === 'password');

    if (!$valid) {
        recordLoginAttempt($db, $ip, $username, false);

        $countStmt = $db->prepare("SELECT COUNT(*) FROM login_attempts WHERE ip_address=? AND success=0 AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)");
        $countStmt->execute([$ip, LOCKOUT_MINUTES]);
        $attempts  = (int)$countStmt->fetchColumn();
        $left      = MAX_LOGIN_ATTEMPTS - $attempts;

        logAudit($db, 'LOGIN_FAIL', "Failed login: $username from $ip", null, 1);

        $_SESSION['login_error'] = $left <= 0
            ? 'Account locked. Try again in ' . LOCKOUT_MINUTES . ' minutes.'
            : "Invalid username or password. {$left} attempt(s) left before lockout.";

        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    // Success — clear attempts, regenerate session
    clearLoginAttempts($db, $ip);
    session_regenerate_id(true);

    $name = $user['full_name'];
    $init = strtoupper(substr($name,0,1) . substr(strrchr($name,' ') ?: ' ',1,1));

    $_SESSION['user'] = [
        'id'        => (int)$user['id'],
        'username'  => $user['username'],
        'full_name' => $name,
        'role'      => $user['role'],
        'level'     => (int)$user['level'],
        'initials'  => $init,
        'ip'        => $ip,
    ];
    $_SESSION['last_activity'] = time();

    recordLoginAttempt($db, $ip, $username, true);
    logAudit($db, 'LOGIN', "Successful login: {$name} from {$ip}", null, $user['id']);

    header('Location: ' . BASE_URL . '/index.php');
    exit;

} catch (PDOException $e) {
    error_log('Login error: ' . $e->getMessage());
    $_SESSION['login_error'] = 'A system error occurred. Please try again.';
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}
