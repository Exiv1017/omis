<?php
// admin/api/user_api.php — User Management API (System Admin only)
require_once '../../config/db.php';
require_once '../../config/security.php';

$user   = requireAuth(0); // System Admin only
$db     = Database::connect();
$action = cleanStr($_GET['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') verifyCsrfAjax();

// ── GET: Module access for a user ─────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'get_access') {
    $userId = (int)($_GET['user_id'] ?? 0);
    if (!$userId) jsonResponse(false, 'Invalid user.', null, 422);
    $stmt = $db->prepare("SELECT * FROM user_module_access WHERE user_id = ?");
    $stmt->execute([$userId]);
    jsonResponse(true, '', $stmt->fetchAll());
}

// ── POST: Create user ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $data     = json_decode(file_get_contents('php://input'), true) ?? [];
    $name     = cleanStr($data['full_name'] ?? '', 100);
    $username = cleanStr($data['username']  ?? '', 50);
    $position = cleanStr($data['position']  ?? '', 100);
    $level    = (int)($data['level'] ?? 3);
    $password = $data['password'] ?? '';

    if (!$name || !$username || !$position || !$password) jsonResponse(false, 'All fields are required.', null, 422);
    if (!in_array($level, [1,2,3])) jsonResponse(false, 'Invalid access level.', null, 422);
    if (strlen($password) < 6) jsonResponse(false, 'Password must be at least 6 characters.', null, 422);

    // Check username uniqueness
    $check = $db->prepare("SELECT id FROM users WHERE username = ?");
    $check->execute([$username]);
    if ($check->fetch()) jsonResponse(false, 'Username already exists.', null, 422);

    $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    $stmt = $db->prepare("INSERT INTO users (username, password, full_name, position, level, created_by) VALUES (?,?,?,?,?,?)");
    $stmt->execute([$username, $hash, $name, $position, $level, $user['id']]);
    $newId = (int)$db->lastInsertId();

    $db->prepare("INSERT INTO audit_logs (action, description, performed_by) VALUES (?,?,?)")
       ->execute(['USER_ADD', "Created user: $username ($name)", $user['id']]);

    jsonResponse(true, 'User created successfully.', ['id' => $newId]);
}

// ── POST: Update user ─────────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update') {
    $data     = json_decode(file_get_contents('php://input'), true) ?? [];
    $id       = (int)($data['id'] ?? 0);
    $name     = cleanStr($data['full_name'] ?? '', 100);
    $position = cleanStr($data['position']  ?? '', 100);
    $level    = (int)($data['level'] ?? 3);
    $password = $data['password'] ?? '';

    if (!$id || !$name || !$position) jsonResponse(false, 'Required fields missing.', null, 422);
    if (!in_array($level, [1,2,3])) jsonResponse(false, 'Invalid access level.', null, 422);

    if ($password) {
        if (strlen($password) < 6) jsonResponse(false, 'Password must be at least 6 characters.', null, 422);
        $hash = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
        $db->prepare("UPDATE users SET full_name=?, position=?, level=?, password=? WHERE id=?")
           ->execute([$name, $position, $level, $hash, $id]);
    } else {
        $db->prepare("UPDATE users SET full_name=?, position=?, level=? WHERE id=?")
           ->execute([$name, $position, $level, $id]);
    }

    $db->prepare("INSERT INTO audit_logs (action, description, performed_by) VALUES (?,?,?)")
       ->execute(['USER_EDIT', "Updated user ID: $id ($name)", $user['id']]);

    jsonResponse(true, 'User updated successfully.');
}

// ── POST: Toggle active/inactive ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'toggle') {
    $data   = json_decode(file_get_contents('php://input'), true) ?? [];
    $id     = (int)($data['id'] ?? 0);
    $active = (int)($data['active'] ?? 0);
    if (!$id) jsonResponse(false, 'Invalid user.', null, 422);

    $db->prepare("UPDATE users SET is_active = ? WHERE id = ? AND level != 0")
       ->execute([$active, $id]);

    $status = $active ? 'activated' : 'deactivated';
    $db->prepare("INSERT INTO audit_logs (action, description, performed_by) VALUES (?,?,?)")
       ->execute(['USER_TOGGLE', "User ID $id $status", $user['id']]);

    jsonResponse(true, "User $status successfully.");
}

// ── POST: Save module access ──────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'save_access') {
    $data    = json_decode(file_get_contents('php://input'), true) ?? [];
    $userId  = (int)($data['user_id'] ?? 0);
    $perms   = $data['permissions'] ?? [];

    if (!$userId) jsonResponse(false, 'Invalid user.', null, 422);

    // Remove all existing access then re-insert
    $db->prepare("DELETE FROM user_module_access WHERE user_id = ?")->execute([$userId]);

    $stmt = $db->prepare("INSERT INTO user_module_access (user_id, module_id, can_view, can_encode, can_approve, granted_by) VALUES (?,?,?,?,?,?)");
    foreach ($perms as $p) {
        $moduleId = (int)($p['module_id'] ?? 0);
        if (!$moduleId) continue;
        // Only insert if at least view is checked
        if (!empty($p['can_view']) || !empty($p['can_encode']) || !empty($p['can_approve'])) {
            $stmt->execute([$userId, $moduleId, (int)!empty($p['can_view']), (int)!empty($p['can_encode']), (int)!empty($p['can_approve']), $user['id']]);
        }
    }

    $db->prepare("INSERT INTO audit_logs (action, description, performed_by) VALUES (?,?,?)")
       ->execute(['ACCESS_UPDATE', "Updated module access for user ID: $userId", $user['id']]);

    jsonResponse(true, 'Module access saved successfully.');
}

// ── POST: Permanent Delete ────────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'delete') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($data['id'] ?? 0);
    if (!$id) jsonResponse(false, 'Invalid user.', null, 422);

    // Cannot delete self or other sysadmins
    $check = $db->prepare("SELECT level, full_name FROM users WHERE id = ?");
    $check->execute([$id]);
    $target = $check->fetch();
    if (!$target) jsonResponse(false, 'User not found.', null, 404);
    if ($target['level'] == 0) jsonResponse(false, 'Cannot delete a System Admin account.', null, 403);
    if ($id === $user['id']) jsonResponse(false, 'Cannot delete your own account.', null, 403);

    // Remove access records first
    $db->prepare("DELETE FROM user_module_access WHERE user_id = ?")->execute([$id]);
    $db->prepare("DELETE FROM users WHERE id = ?")->execute([$id]);

    $db->prepare("INSERT INTO audit_logs (action, description, performed_by) VALUES (?,?,?)")
       ->execute(['USER_DELETE', "Permanently deleted user: {$target['full_name']} (ID: $id)", $user['id']]);

    jsonResponse(true, 'User permanently deleted.');
}