<?php
// api/log_api.php — Audit Logs (Level 1-2 only)
require_once '../config/db.php';
require_once '../config/security.php';

$user = requireAuth(2); // max level 2
$db   = Database::connect();

$logs = $db->query("
    SELECT al.*, u.full_name AS performed_by_name
    FROM audit_logs al
    LEFT JOIN users u ON al.performed_by = u.id
    ORDER BY al.performed_at DESC
    LIMIT 500
")->fetchAll();

jsonResponse(true, '', $logs);
