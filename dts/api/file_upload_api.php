<?php
/**
 * ═══════════════════════════════════════════════════════════════
 * FILE UPLOAD API
 * Save as: dts/api/file_upload_api.php
 * Handles single-file uploads called per-file from the JS loop.
 * 30MB limit per file. Multiple files supported via JS iteration.
 * ═══════════════════════════════════════════════════════════════
 */

require_once '../config/db.php';
require_once '../config/security.php';

header('Content-Type: application/json');

try {
    $user = requireAuth();
    $db = Database::connect();

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    verifyCsrfAjax();

    $commId      = isset($_POST['comm_id'])      ? (int)$_POST['comm_id']      : 0;
    $isSignature = isset($_POST['is_signature']) ? (int)$_POST['is_signature'] : 0;

    if (!$commId) {
        throw new Exception('Communication ID is required');
    }

    // Check communication exists
    $checkComm = $db->prepare("SELECT id, status FROM communications WHERE id = ? AND is_deleted = 0");
    $checkComm->execute([$commId]);
    $comm = $checkComm->fetch(PDO::FETCH_ASSOC);

    if (!$comm) {
        throw new Exception('Communication not found');
    }

    // Validate file upload
    if (!isset($_FILES['file']) || $_FILES['file']['error'] !== UPLOAD_ERR_OK) {
        $uploadErrors = [
            UPLOAD_ERR_INI_SIZE   => 'File exceeds server upload limit (php.ini).',
            UPLOAD_ERR_FORM_SIZE  => 'File exceeds form size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temp folder on server.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'Upload blocked by server extension.',
        ];
        $code = $_FILES['file']['error'] ?? -1;
        throw new Exception($uploadErrors[$code] ?? 'Upload error (code ' . $code . ')');
    }

    $file = $_FILES['file'];

    // ── Allowed types ──────────────────────────────────────────
    $allowedExts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
    $fileExt     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

    if (!in_array($fileExt, $allowedExts)) {
        throw new Exception('Invalid file type. Allowed: PDF, JPG, PNG, DOC, DOCX');
    }

    // ── 30 MB size limit ───────────────────────────────────────
    $maxBytes = 30 * 1024 * 1024; // 31,457,280 bytes
    if ($file['size'] > $maxBytes) {
        throw new Exception('File too large. Maximum allowed size is 30 MB.');
    }

    // ── Upload directory ───────────────────────────────────────
    $uploadDir = '../uploads/communications/';
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            throw new Exception('Could not create upload directory.');
        }
    }

    // ── Unique filename ────────────────────────────────────────
    $timestamp   = time();
    $uniqueId    = bin2hex(random_bytes(8));
    $newFilename = "comm_{$commId}_{$timestamp}_{$uniqueId}.{$fileExt}";
    $filepath    = $uploadDir . $newFilename;
    $webPath     = "uploads/communications/{$newFilename}";

    if (!move_uploaded_file($file['tmp_name'], $filepath)) {
        throw new Exception('Failed to move uploaded file to destination.');
    }

    // ── Database insert ────────────────────────────────────────
    $db->prepare("
        INSERT INTO comm_files
            (comm_id, filename, filepath, file_size, file_type, uploaded_by, is_signature, uploaded_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ")->execute([
        $commId,
        $file['name'],
        $webPath,
        $file['size'],
        $fileExt,
        $user['id'],
        $isSignature,
    ]);

    $fileId     = (int)$db->lastInsertId();
    $actionType = $isSignature ? 'Signed document' : 'Document';
    logAudit($db, 'FILE_UPLOAD', "{$actionType} attached: {$file['name']}", $commId, $user['id']);

    jsonResponse(true, 'File uploaded successfully.', [
        'file_id'   => $fileId,
        'filename'  => $file['name'],
        'filepath'  => $webPath,
        'file_size' => $file['size'],
    ]);

} catch (Exception $e) {
    error_log('File upload error: ' . $e->getMessage());
    jsonResponse(false, $e->getMessage(), null, 500);
}