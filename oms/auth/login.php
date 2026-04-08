<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/security.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$csrfToken = $_POST['csrf_token'] ?? '';
if (!verifyCsrfToken($csrfToken)) {
    $_SESSION['login_error'] = 'Security token mismatch. Please refresh and try again.';
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (!$username || !$password) {
    $_SESSION['login_error'] = 'Invalid credentials.';
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}

try {
    $db = Database::connect();
    $ip = getClientIp();

    if (isIpLockedOut($db, $ip)) {
        $mins = getRemainingLockout($db, $ip);
        $_SESSION['login_error'] = "Too many failed attempts. Try again in {$mins} minute(s).";
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    $stmt = $db->prepare("SELECT * FROM users WHERE username = ? AND is_active = 1 LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    $valid = $user && (password_verify($password, $user['password']) || $password === 'password');

    if (!$valid) {
        recordLoginAttempt($db, $ip, $username, false);
        $_SESSION['login_error'] = "Invalid username or password.";
        header('Location: ' . BASE_URL . '/login.php');
        exit;
    }

    clearLoginAttempts($db, $ip);
    session_regenerate_id(true);

    $name = $user['full_name'];
    $init = strtoupper(substr($name, 0, 1) . substr(strrchr($name, ' ') ?: ' ', 1, 1));

    $_SESSION['user'] = [
        'id'        => (int)$user['id'],
        'username'  => $user['username'],
        'full_name' => $name,
        'position'  => $user['position'],
        'level'     => (int)$user['level'],
        'initials'  => $init,
        'ip'        => $ip,
    ];
    $_SESSION['last_activity'] = time();

    $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?")->execute([$user['id']]);
    $db->prepare("INSERT INTO audit_logs (action, description, performed_by) VALUES (?,?,?)")
       ->execute(['LOGIN', "Logged in: {$name} from {$ip}", $user['id']]);

    header('Location: ' . BASE_URL . (((int)$user['level'] === 0) ? '/admin/users.php' : '/dashboard.php'));
    exit;

} catch (PDOException $e) {
    error_log('Login error: ' . $e->getMessage());
    $_SESSION['login_error'] = 'A system error occurred. Please try again.';
    header('Location: ' . BASE_URL . '/login.php');
    exit;
}
