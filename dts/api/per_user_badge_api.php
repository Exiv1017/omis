<?php
/**
 * ═══════════════════════════════════════════════════════════════
 * PER-USER BADGE API - MINIMAL VERSION (NO EXTRA COLUMNS)
 * File: dts/api/per_user_badge_api.php
 * 
 * Works with basic table:
 * - user_id
 * - communication_id
 * - viewed_at
 * ═══════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/security.php';

header('Content-Type: application/json');

$db = Database::connect();

try {
    $user = requireAuth(3);
    $user_id = $user['id'];
} catch (Exception $e) {
    exit;
}

$action = $_GET['action'] ?? '';

/**
 * GET UNREAD COUNT - SIMPLIFIED
 */
if ($action === 'my_unread_count') {
    try {
        $stmt = $db->prepare("
            SELECT COUNT(*) as count
            FROM incoming_communications ic
            LEFT JOIN user_communication_views ucv 
                ON ic.id = ucv.communication_id 
                AND ucv.user_id = :user_id
            WHERE ic.status IN ('Pending', 'Processing')
                AND ucv.user_id IS NULL
        ");
        
        $stmt->execute(['user_id' => $user_id]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => [
                'count' => (int)$result['count'],
                'user_id' => (int)$user_id
            ]
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * MARK AS VIEWED - SIMPLIFIED
 */
if ($action === 'mark_viewed') {
    $comm_id = (int)($_POST['id'] ?? 0);
    
    if (!$comm_id) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Invalid communication ID'
        ]);
        exit;
    }
    
    try {
        // Simple insert - only 3 columns
        $stmt = $db->prepare("
            INSERT INTO user_communication_views 
                (user_id, communication_id, viewed_at)
            VALUES 
                (:user_id, :comm_id, NOW())
            ON DUPLICATE KEY UPDATE 
                viewed_at = NOW()
        ");
        
        $stmt->execute([
            'user_id' => $user_id,
            'comm_id' => $comm_id
        ]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Marked as viewed'
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
    exit;
}

/**
 * GET UNREAD LIST - SIMPLIFIED
 */
if ($action === 'my_unread_list') {
    try {
        $stmt = $db->prepare("
            SELECT 
                ic.id,
                ic.code,
                ic.title,
                ic.date_received,
                ic.status,
                ic.from_where,
                ic.category
            FROM incoming_communications ic
            LEFT JOIN user_communication_views ucv 
                ON ic.id = ucv.communication_id 
                AND ucv.user_id = :user_id
            WHERE ic.status IN ('Pending', 'Processing')
                AND ucv.user_id IS NULL
            ORDER BY ic.date_received DESC
            LIMIT 20
        ");
        
        $stmt->execute(['user_id' => $user_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode([
            'success' => true,
            'data' => $items,
            'count' => count($items)
        ]);
        
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'message' => 'Database error: ' . $e->getMessage()
        ]);
    }
    exit;
}

http_response_code(400);
echo json_encode([
    'success' => false,
    'message' => 'Invalid action'
]);