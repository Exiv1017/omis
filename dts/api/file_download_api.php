<?php
/**
 * ═══════════════════════════════════════════════════════════════
 * FILE DOWNLOAD/VIEW API
 * Save as: dts/api/file_download_api.php
 * Handles both VIEW (in browser) and DOWNLOAD (save to computer)
 * ═══════════════════════════════════════════════════════════════
 */

require_once '../config/db.php';
require_once '../config/security.php';

try {
    $user = requireAuth();
    $db = Database::connect();
    
    $fileId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
    $action = isset($_GET['action']) ? $_GET['action'] : 'download'; // download or view
    
    if (!$fileId) {
        throw new Exception('File ID is required');
    }
    
    // Get file info from database
    $stmt = $db->prepare("
        SELECT f.*, c.title as comm_title, u.full_name as uploaded_by_name
        FROM comm_files f
        LEFT JOIN communications c ON f.comm_id = c.id
        LEFT JOIN users u ON f.uploaded_by = u.id
        WHERE f.id = ?
    ");
    $stmt->execute([$fileId]);
    $file = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$file) {
        throw new Exception('File not found in database');
    }
    
    // Build file path - try multiple locations
    $possiblePaths = [
        __DIR__ . '/../' . $file['filepath'],
        '../' . $file['filepath'],
        $file['filepath']
    ];
    
    $filepath = null;
    foreach ($possiblePaths as $path) {
        if (file_exists($path)) {
            $filepath = $path;
            break;
        }
    }
    
    if (!$filepath || !file_exists($filepath)) {
        throw new Exception('File does not exist on server: ' . $file['filename']);
    }
    
    // Get MIME type
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mimeType = finfo_file($finfo, $filepath);
    finfo_close($finfo);
    
    // Override MIME type for common files
    $ext = strtolower(pathinfo($file['filename'], PATHINFO_EXTENSION));
    if ($ext === 'pdf') $mimeType = 'application/pdf';
    if (in_array($ext, ['jpg', 'jpeg'])) $mimeType = 'image/jpeg';
    if ($ext === 'png') $mimeType = 'image/png';
    if ($ext === 'doc') $mimeType = 'application/msword';
    if ($ext === 'docx') $mimeType = 'application/vnd.openxmlformats-officedocument.wordprocessingml.document';
    
    // Clear any previous output
    if (ob_get_level()) ob_end_clean();
    
    // Set headers based on action
    if ($action === 'view') {
        // For viewing in browser (inline)
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: inline; filename="' . basename($file['filename']) . '"');
    } else {
        // For downloading (attachment)
        header('Content-Type: application/octet-stream');
        header('Content-Disposition: attachment; filename="' . basename($file['filename']) . '"');
    }
    
    header('Content-Length: ' . filesize($filepath));
    header('Cache-Control: must-revalidate');
    header('Pragma: public');
    header('Expires: 0');
    
    // Output file content
    readfile($filepath);
    
    // Log the download
    logAudit($db, 'FILE_' . strtoupper($action), 
        ucfirst($action) . " file: {$file['filename']}", 
        (int)$file['comm_id'], 
        $user['id']
    );
    
    exit;
    
} catch (Exception $e) {
    error_log('File access error: ' . $e->getMessage());
    http_response_code(404);
    echo '<html><body style="font-family:system-ui;padding:40px;text-align:center">';
    echo '<h2 style="color:#dc2626">⚠️ File Not Found</h2>';
    echo '<p style="color:#6b7280">' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<button onclick="window.close()" style="background:#3b82f6;color:white;padding:10px 20px;border:none;border-radius:6px;cursor:pointer">Close</button>';
    echo '</body></html>';
    exit;
}