<?php
/**
 * ═══════════════════════════════════════════════════════════════
 * REAL-TIME SYSTEM API - Detect changes in communications
 * File: dts/api/realtime_api.php
 * ═══════════════════════════════════════════════════════════════
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/security.php';

header('Content-Type: application/json');

$db = Database::connect();

try {
    $user    = requireAuth(3);
    $user_id = $user['id'];
} catch (Exception $e) {
    exit;
}

$action = $_GET['action'] ?? '';

/**
 * ───────────────────────────────────────────────
 * GET ANALYTICS
 * All stat counts for dashboard float cards.
 * Used by DashboardAnalytics poller (dashboard.php).
 * ───────────────────────────────────────────────
 */
if ($action === 'get_analytics') {
    try {
        // ── Incoming — includes Forwarded ─────────
        $inc = $db->query("
            SELECT
                COUNT(*)                                                    AS total,
                SUM(CASE WHEN status = 'Pending'    THEN 1 ELSE 0 END)     AS pending,
                SUM(CASE WHEN status = 'Processing' THEN 1 ELSE 0 END)     AS processing,
                SUM(CASE WHEN status = 'Forwarded'  THEN 1 ELSE 0 END)     AS forwarded,
                SUM(CASE WHEN status = 'Completed'  THEN 1 ELSE 0 END)     AS completed,
                SUM(CASE WHEN status = 'Archived'   THEN 1 ELSE 0 END)     AS archived,
                MAX(updated_at)                                             AS latest_ts
            FROM incoming_communications
        ")->fetch(PDO::FETCH_ASSOC);

        // ── Outgoing — all statuses ────────────────
        $out = $db->query("
            SELECT
                COUNT(*)                                                            AS total,
                SUM(CASE WHEN status IS NULL OR status = '' THEN 1 ELSE 0 END)     AS no_status,
                SUM(CASE WHEN status = 'Drafted'        THEN 1 ELSE 0 END)         AS drafted,
                SUM(CASE WHEN status = 'For Signature'  THEN 1 ELSE 0 END)         AS for_signature,
                SUM(CASE WHEN status = 'Signed'         THEN 1 ELSE 0 END)         AS signed,
                SUM(CASE WHEN status = 'Sent'           THEN 1 ELSE 0 END)         AS sent,
                SUM(CASE WHEN status = 'Received'       THEN 1 ELSE 0 END)         AS received,
                SUM(CASE WHEN status = 'On-going'       THEN 1 ELSE 0 END)         AS ongoing,
                SUM(CASE WHEN status = 'Pending'        THEN 1 ELSE 0 END)         AS pending,
                SUM(CASE WHEN status = 'Success'        THEN 1 ELSE 0 END)         AS success,
                MAX(GREATEST(
                    COALESCE(created_at, '2000-01-01'),
                    COALESCE(updated_at, '2000-01-01')
                ))                                                                  AS latest_ts
            FROM communications
            WHERE is_deleted = 0
        ")->fetch(PDO::FETCH_ASSOC);

        // Latest timestamp across both tables
        $latest = max(
            $inc['latest_ts'] ?? '2000-01-01',
            $out['latest_ts'] ?? '2000-01-01'
        );

        echo json_encode([
            'success' => true,
            'data'    => [
                'latest_timestamp' => $latest,
                'incoming'         => [
                    'total'      => (int)($inc['total']      ?? 0),
                    'pending'    => (int)($inc['pending']    ?? 0),
                    'processing' => (int)($inc['processing'] ?? 0),
                    'forwarded'  => (int)($inc['forwarded']  ?? 0),
                    'completed'  => (int)($inc['completed']  ?? 0),
                    'archived'   => (int)($inc['archived']   ?? 0),
                ],
                'outgoing'         => [
                    'total'         => (int)($out['total']         ?? 0),
                    'no_status'     => (int)($out['no_status']     ?? 0),
                    'drafted'       => (int)($out['drafted']       ?? 0),
                    'for_signature' => (int)($out['for_signature'] ?? 0),
                    'signed'        => (int)($out['signed']        ?? 0),
                    'sent'          => (int)($out['sent']          ?? 0),
                    'received'      => (int)($out['received']      ?? 0),
                    'ongoing'       => (int)($out['ongoing']       ?? 0),
                    'pending'       => (int)($out['pending']       ?? 0),
                    'success'       => (int)($out['success']       ?? 0),
                ],
            ]
        ]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'DB error: ' . $e->getMessage()]);
    }
    exit;
}

/**
 * ───────────────────────────────────────────────
 * CHECK FOR UPDATES
 * Returns has_updates + new items since last_check.
 * Used by RealtimeSystem (communications.php table).
 * ───────────────────────────────────────────────
 */
if ($action === 'check_updates') {
    try {
        $lastCheck = $_GET['last_check'] ?? null;

        $stmt = $db->prepare("
            SELECT
                MAX(ic.created_at)                                                                          AS latest_timestamp,
                COUNT(*)                                                                                    AS total_count,
                SUM(CASE WHEN ic.status IN ('Pending','Processing','Forwarded') THEN 1 ELSE 0 END)         AS active_count
            FROM incoming_communications ic
            WHERE ic.created_at > COALESCE(:last_check, '2000-01-01')
        ");
        $stmt->execute(['last_check' => $lastCheck]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        $hasUpdates = false;
        $newItems   = [];

        if ($result['latest_timestamp'] && $lastCheck) {
            $stmt = $db->prepare("
                SELECT
                    ic.id,
                    ic.code,
                    ic.title,
                    ic.from_where,
                    ic.status,
                    ic.created_at,
                    u.full_name AS created_by_name
                FROM incoming_communications ic
                LEFT JOIN users u ON ic.created_by = u.id
                WHERE ic.created_at > :last_check
                ORDER BY ic.created_at DESC
                LIMIT 10
            ");
            $stmt->execute(['last_check' => $lastCheck]);
            $newItems = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if (count($newItems) > 0) $hasUpdates = true;
        }

        echo json_encode([
            'success' => true,
            'data'    => [
                'has_updates'      => $hasUpdates,
                'latest_timestamp' => $result['latest_timestamp'],
                'total_count'      => (int)$result['total_count'],
                'active_count'     => (int)$result['active_count'],
                'new_items'        => $newItems,
                'new_count'        => count($newItems),
            ]
        ]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

/**
 * ───────────────────────────────────────────────
 * GET LATEST TIMESTAMP
 * Lightweight check — just the latest created_at.
 * ───────────────────────────────────────────────
 */
if ($action === 'get_timestamp') {
    try {
        $stmt = $db->query("
            SELECT MAX(created_at) AS latest_timestamp
            FROM incoming_communications
        ");
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        echo json_encode([
            'success' => true,
            'data'    => ['timestamp' => $result['latest_timestamp']]
        ]);

    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid action']);