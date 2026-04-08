<?php
/**
 * SERVER-SENT EVENTS STREAM
 * File: dts/api/stream.php
 */

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../config/security.php';

header('Content-Type: text/event-stream');
header('Cache-Control: no-cache, no-store');
header('X-Accel-Buffering: no');
header('Connection: keep-alive');

while (ob_get_level()) ob_end_clean();
ini_set('output_buffering', 'off');
ini_set('zlib.output_compression', false);
set_time_limit(300);
ignore_user_abort(false);

try {
    $user    = requireAuth(3);
    $user_id = $user['id'];
} catch (Exception $e) {
    echo "event: error\ndata: {\"message\":\"Unauthorized\"}\n\n";
    flush();
    exit;
}

$db = Database::connect();

function sendEvent(string $event, array $data): void {
    echo "event: {$event}\n";
    echo 'data: ' . json_encode($data) . "\n\n";
    flush();
}

function getSnapshot(PDO $db): array {
    // Incoming counts
    $inc = $db->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status='Pending'    THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status='Processing' THEN 1 ELSE 0 END) AS processing,
            SUM(CASE WHEN status='Completed'  THEN 1 ELSE 0 END) AS completed,
            SUM(CASE WHEN status='Archived'   THEN 1 ELSE 0 END) AS archived,
            MAX(GREATEST(
                COALESCE(updated_at, '2000-01-01'),
                COALESCE(created_at, '2000-01-01')
            )) AS latest_ts
        FROM incoming_communications
    ")->fetch(PDO::FETCH_ASSOC);

    // Outgoing counts — active records
    $out = $db->query("
        SELECT
            COUNT(*) AS total,
            SUM(CASE WHEN status='Pending'      THEN 1 ELSE 0 END) AS pending,
            SUM(CASE WHEN status='Drafted'      THEN 1 ELSE 0 END) AS drafted,
            SUM(CASE WHEN status='Approved'     THEN 1 ELSE 0 END) AS approved,
            SUM(CASE WHEN status='Disapproved'  THEN 1 ELSE 0 END) AS disapproved,
            SUM(CASE WHEN status='Accomplished' THEN 1 ELSE 0 END) AS accomplished,
            MAX(GREATEST(
                COALESCE(updated_at, '2000-01-01'),
                COALESCE(created_at, '2000-01-01')
            )) AS latest_ts
        FROM communications
        WHERE is_deleted = 0
    ")->fetch(PDO::FETCH_ASSOC);

    // IMPORTANT: Also track deleted records timestamp
    // so soft-deletes trigger an update event
    $del = $db->query("
        SELECT MAX(GREATEST(
            COALESCE(updated_at, '2000-01-01'),
            COALESCE(created_at, '2000-01-01')
        )) AS latest_ts
        FROM communications
        WHERE is_deleted = 1
    ")->fetch(PDO::FETCH_ASSOC);

    // Also track deleted incoming
    $incDel = $db->query("
        SELECT MAX(GREATEST(
            COALESCE(updated_at, '2000-01-01'),
            COALESCE(created_at, '2000-01-01')
        )) AS latest_ts
        FROM incoming_communications
        WHERE is_deleted = 1
    ")->fetch(PDO::FETCH_ASSOC);

    // Pick the very latest timestamp across ALL tables including deletes
    $latest = max(
        $inc['latest_ts']    ?? '2000-01-01',
        $out['latest_ts']    ?? '2000-01-01',
        $del['latest_ts']    ?? '2000-01-01',
        $incDel['latest_ts'] ?? '2000-01-01'
    );

    return [
        'latest_timestamp' => $latest,
        'incoming' => [
            'total'      => (int)($inc['total']      ?? 0),
            'pending'    => (int)($inc['pending']    ?? 0),
            'processing' => (int)($inc['processing'] ?? 0),
            'completed'  => (int)($inc['completed']  ?? 0),
            'archived'   => (int)($inc['archived']   ?? 0),
        ],
        'outgoing' => [
            'total'        => (int)($out['total']        ?? 0),
            'pending'      => (int)($out['pending']      ?? 0),
            'drafted'      => (int)($out['drafted']      ?? 0),
            'approved'     => (int)($out['approved']     ?? 0),
            'disapproved'  => (int)($out['disapproved']  ?? 0),
            'accomplished' => (int)($out['accomplished'] ?? 0),
        ],
    ];
}

// Send initial state on connect
$last = getSnapshot($db);
sendEvent('init', $last);

// Push loop
while (true) {
    if (connection_aborted()) break;
    sleep(2);
    if (connection_aborted()) break;

    try {
        $current = getSnapshot($db);

        if ($current['latest_timestamp'] !== $last['latest_timestamp']) {
            $last = $current;
            sendEvent('update', $current);
        } else {
            // Heartbeat keeps connection alive
            echo ": heartbeat\n\n";
            flush();
        }
    } catch (PDOException $e) {
        sendEvent('error', ['message' => 'DB error']);
        break;
    }
}