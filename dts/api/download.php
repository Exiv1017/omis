<?php
// api/download.php — Secure file download
require_once '../config/db.php';
require_once '../config/security.php';

$user = requireAuth();
$db   = Database::connect();

$fileId = (int)($_GET['file_id'] ?? 0);
if (!$fileId) { http_response_code(400); echo 'Invalid file ID'; exit; }

$f = $db->prepare("SELECT cf.id, cf.filepath, cf.filename, c.id as comm_id
    FROM communication_files cf
    JOIN communications c ON cf.communication_id = c.id
    WHERE cf.id=? AND cf.is_deleted=0");
$f->execute([$fileId]);
$file = $f->fetch();

if (!$file) { http_response_code(404); echo 'File not found'; exit; }

// Verify file exists
if (!file_exists($file['filepath'])) { http_response_code(404); echo 'File not found on disk'; exit; }

// Log download
logAudit($db, 'DOWNLOAD', "Downloaded file: {$file['filename']}", $file['comm_id'], $user['id']);

// Send file
header('Content-Type: application/octet-stream');
header('Content-Disposition: attachment; filename="' . basename($file['filename']) . '"');
header('Content-Length: ' . filesize($file['filepath']));
readfile($file['filepath']);
exit;