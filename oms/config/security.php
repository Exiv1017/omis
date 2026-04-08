<?php
// ═══════════════════════════════════════════════════════════════
//  config/security.php — Full Security Layer
//  OM Title Trail System | LGU Siniloan, Laguna
// ═══════════════════════════════════════════════════════════════

// 1. HIDE ERRORS (never show to browser in production)
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);
ini_set('log_errors', 1);
$logDir = __DIR__ . '/../logs';
if (!is_dir($logDir)) mkdir($logDir, 0750, true);
ini_set('error_log', $logDir . '/php_errors.log');

// 2. SESSION HARDENING
if (session_status() === PHP_SESSION_NONE) {
    $secure = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $secure,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    ini_set('session.use_strict_mode', 1);
    ini_set('session.gc_maxlifetime', 7200);
    session_start();
}

// 3. SESSION TIMEOUT — 2 hours idle auto-logout
define('SESSION_TIMEOUT', 7200);
if (!empty($_SESSION['last_activity']) && (time() - $_SESSION['last_activity']) > SESSION_TIMEOUT) {
    session_unset();
    session_destroy();
    session_start();
    $_SESSION['login_error'] = 'Your session has expired. Please sign in again.';
    header('Location: ' . (defined('BASE_URL') ? BASE_URL : '') . '/login.php');
    exit;
}
if (!empty($_SESSION['user'])) {
    $_SESSION['last_activity'] = time();
}

// 4. SECURITY HEADERS
function sendSecurityHeaders(): void {
    if (headers_sent()) return;
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('X-XSS-Protection: 1; mode=block');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none';");
    if (isset($_SERVER['HTTPS'])) {
        header('Strict-Transport-Security: max-age=31536000; includeSubDomains; preload');
    }
    // Remove server fingerprinting headers
    header_remove('X-Powered-By');
    header_remove('Server');
}
sendSecurityHeaders();

// 5. CSRF TOKEN
function generateCsrfToken(): string {
    if (empty($_SESSION['csrf_token']) || empty($_SESSION['csrf_token_time']) ||
        (time() - $_SESSION['csrf_token_time']) > 3600) {
        $_SESSION['csrf_token']      = bin2hex(random_bytes(32));
        $_SESSION['csrf_token_time'] = time();
    }
    return $_SESSION['csrf_token'];
}

function verifyCsrfToken(string $token): bool {
    if (empty($_SESSION['csrf_token']) || !$token) return false;
    return hash_equals($_SESSION['csrf_token'], $token);
}

function csrfField(): string {
    return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(generateCsrfToken(), ENT_QUOTES, 'UTF-8') . '">';
}

// For AJAX calls — check header or JSON body
function verifyCsrfAjax(): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!$token) {
        $body  = json_decode(file_get_contents('php://input'), true);
        $token = $body['_csrf'] ?? '';
    }
    if (!verifyCsrfToken($token)) {
        http_response_code(403);
        header('Content-Type: application/json');
        echo json_encode(['success' => false, 'message' => 'Invalid security token. Please refresh the page and try again.']);
        exit;
    }
}

// 6. BRUTE FORCE PROTECTION
define('MAX_LOGIN_ATTEMPTS', 5);
define('LOCKOUT_MINUTES', 15);

function getClientIp(): string {
    foreach (['HTTP_CLIENT_IP', 'HTTP_X_FORWARDED_FOR', 'REMOTE_ADDR'] as $k) {
        if (!empty($_SERVER[$k])) {
            $ip = trim(explode(',', $_SERVER[$k])[0]);
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return $ip;
            }
        }
    }
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

function isIpLockedOut(PDO $db, string $ip): bool {
    $stmt = $db->prepare("
        SELECT COUNT(*) FROM login_attempts
        WHERE ip_address = ? AND success = 0
          AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)
    ");
    $stmt->execute([$ip, LOCKOUT_MINUTES]);
    return (int)$stmt->fetchColumn() >= MAX_LOGIN_ATTEMPTS;
}

function recordLoginAttempt(PDO $db, string $ip, string $username, bool $success): void {
    $db->prepare("INSERT INTO login_attempts (ip_address, username, success) VALUES (?,?,?)")
       ->execute([$ip, substr($username, 0, 50), $success ? 1 : 0]);
}

function getRemainingLockout(PDO $db, string $ip): int {
    $stmt = $db->prepare("
        SELECT CEIL(? - TIMESTAMPDIFF(MINUTE, MAX(attempted_at), NOW()))
        FROM login_attempts
        WHERE ip_address = ? AND success = 0
          AND attempted_at > DATE_SUB(NOW(), INTERVAL ? MINUTE)
    ");
    $stmt->execute([LOCKOUT_MINUTES, $ip, LOCKOUT_MINUTES]);
    return max(1, (int)$stmt->fetchColumn());
}

function clearLoginAttempts(PDO $db, string $ip): void {
    $db->prepare("DELETE FROM login_attempts WHERE ip_address = ?")
       ->execute([$ip]);
}

// 7. AUTH HELPERS
function requireAuth(int $maxLevel = 3): array {
    if (empty($_SESSION['user'])) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) || !empty($_SERVER['HTTP_X_CSRF_TOKEN'])) {
            http_response_code(401);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Session expired. Please sign in again.']);
            exit;
        }
        header('Location: ' . BASE_URL . '/login.php?reason=auth');
        exit;
    }
    $user = $_SESSION['user'];
    if ((int)$user['level'] > $maxLevel) {
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
            http_response_code(403);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'message' => 'Access denied. Insufficient privileges.']);
            exit;
        }
        header('Location: ' . BASE_URL . '/index.php?error=forbidden');
        exit;
    }
    return $user;
}

// 8. INPUT SANITIZERS
function cleanStr(string $val, int $max = 500): string {
    return substr(trim($val), 0, $max);
}

function cleanDate(?string $val): ?string {
    if (!$val) return null;
    $val = trim($val);
    $d   = DateTime::createFromFormat('Y-m-d', $val);
    return ($d && $d->format('Y-m-d') === $val) ? $val : null;
}

// 9. AUDIT LOG HELPER
function logAudit(PDO $db, string $action, string $desc, ?int $commId, int $userId): void {
    try {
        $db->prepare("INSERT INTO audit_logs (action, description, communication_id, performed_by) VALUES (?,?,?,?)")
           ->execute([$action, $desc, $commId, $userId]);
    } catch (PDOException $e) {
        error_log('Audit log error: ' . $e->getMessage());
    }
}

// 10. JSON RESPONSE HELPER
function jsonResponse(bool $success, string $message = '', mixed $data = null, int $code = 200): void {
    http_response_code($code);
    header('Content-Type: application/json');
    echo json_encode(['success' => $success, 'message' => $message, 'data' => $data]);
    exit;
}
