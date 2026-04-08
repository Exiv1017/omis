<?php
// admin/api/department_api.php — Department Management API (System Admin only)
require_once '../../config/db.php';
require_once '../../config/security.php';

$user   = requireAuth(0); // System Admin only
$db     = Database::connect();
$action = cleanStr($_GET['action'] ?? '');

if ($_SERVER['REQUEST_METHOD'] !== 'GET') verifyCsrfAjax();

// ── POST: Create department ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'create') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $name = cleanStr($data['name'] ?? '', 100);
    $type = in_array($data['type'] ?? '', ['Internal','External']) ? $data['type'] : 'External';

    if (!$name) jsonResponse(false, 'Department name is required.', null, 422);

    // Check uniqueness
    $check = $db->prepare("SELECT id FROM departments WHERE name = ?");
    $check->execute([$name]);
    if ($check->fetch()) jsonResponse(false, 'Department already exists.', null, 422);

    $stmt = $db->prepare("INSERT INTO departments (name, type, created_by) VALUES (?,?,?)");
    $stmt->execute([$name, $type, $user['id']]);
    $newId = (int)$db->lastInsertId();

    $db->prepare("INSERT INTO audit_logs (action, description, performed_by) VALUES (?,?,?)")
       ->execute(['DEPT_ADD', "Created department: $name ($type)", $user['id']]);

    jsonResponse(true, 'Department created successfully.', ['id' => $newId]);
}

// ── POST: Update department ───────────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'update') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($data['id'] ?? 0);
    $name = cleanStr($data['name'] ?? '', 100);
    $type = in_array($data['type'] ?? '', ['Internal','External']) ? $data['type'] : 'External';

    if (!$id || !$name) jsonResponse(false, 'Required fields missing.', null, 422);

    // Check uniqueness (exclude current)
    $check = $db->prepare("SELECT id FROM departments WHERE name = ? AND id != ?");
    $check->execute([$name, $id]);
    if ($check->fetch()) jsonResponse(false, 'Department name already exists.', null, 422);

    $db->prepare("UPDATE departments SET name=?, type=? WHERE id=?")
       ->execute([$name, $type, $id]);

    $db->prepare("INSERT INTO audit_logs (action, description, performed_by) VALUES (?,?,?)")
       ->execute(['DEPT_EDIT', "Updated department ID: $id ($name)", $user['id']]);

    jsonResponse(true, 'Department updated successfully.');
}

// ── POST: Toggle active/inactive ──────────────────────────────
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $action === 'toggle') {
    $data   = json_decode(file_get_contents('php://input'), true) ?? [];
    $id     = (int)($data['id'] ?? 0);
    $active = (int)($data['active'] ?? 0);
    if (!$id) jsonResponse(false, 'Invalid department.', null, 422);

    $db->prepare("UPDATE departments SET is_active = ? WHERE id = ?")
       ->execute([$active, $id]);

    $status = $active ? 'activated' : 'deactivated';
    $db->prepare("INSERT INTO audit_logs (action, description, performed_by) VALUES (?,?,?)")
       ->execute(['DEPT_TOGGLE', "Department ID $id $status", $user['id']]);

    jsonResponse(true, "Department $status successfully.");
}

jsonResponse(false, 'Invalid request.', null, 400);