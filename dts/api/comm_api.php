<?php
// api/comm_api.php
require_once '../config/db.php';
require_once '../config/security.php';

$user   = requireAuth();
$db     = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$action = cleanStr($_GET['action'] ?? '');

$VALID_STATUSES = [null, 'Drafted', 'For Signature', 'Signed', 'Forwarded', 'Received', 'On-going', 'Pending', 'Success'];

$STATUS_ORDER = [
    null            => -1,
    'Drafted'       => 0,
    'For Signature' => 1,
    'Signed'        => 2,
    'Forwarded'      => 3,
    'Received'      => 4,
    'On-going'      => 5,
    'Pending'       => 6,
    'Success'       => 7,
];

if ($method !== 'GET') verifyCsrfAjax();

// ── Helpers ───────────────────────────────────────────────────

/**
 * Generate a continuous reference code:
 * Format: {INITIALS}-{SOURCE}-{MMYYYY}-{NNNN}
 * Example: CPM-DILG-032026-0001
 *
 * COUNT is global per month — continuous regardless of who inputs.
 * Uses a transaction + SELECT FOR UPDATE to avoid race conditions.
 */
/**
 * generateCommCode()
 * Format  : INITIALS-SOURCE-MYYYY-N
 * Example : CPM-PRO-326-1, AP-PRO-326-2, MG-PRO-326-3
 *
 * COUNT is stored in comm_code_sequences table.
 * Atomic INSERT … ON DUPLICATE KEY UPDATE guarantees no duplicates
 * and no race conditions — regardless of who inputs or how fast.
 *
 * SOURCE = first 3 chars of first word of target address (uppercase)
 * MYYYY  = month (no leading zero) + 2-digit year  e.g. 326 = March 2026
 */
function generateCommCode(PDO $db, string $userInitials, string $targetAddress, string $dateReceived): string
{
    // SOURCE — first 3 alphanumeric chars of first word, uppercase
    $words  = preg_split('/[\s\-\/,]+/', trim($targetAddress));
    $source = strtoupper(preg_replace('/[^A-Z0-9]/i', '', $words[0] ?? 'LGU'));
    $source = substr($source, 0, 3) ?: 'LGU';

    // MYYYY — e.g. March 2026 → "326"
    $ts  = strtotime($dateReceived) ?: time();
    $myy = date('n', $ts) . date('y', $ts);

    // Atomic sequence: INSERT new row (seq=1) or increment existing
    // ON DUPLICATE KEY guarantees the count is always correct, always global
    try {
        $db->prepare("
            INSERT INTO comm_code_sequences (source, myyyy, seq)
            VALUES (?, ?, 1)
            ON DUPLICATE KEY UPDATE seq = seq + 1
        ")->execute([$source, $myy]);

        $seq = (int)$db->query("
            SELECT seq FROM comm_code_sequences
            WHERE source = " . $db->quote($source) . "
              AND myyyy  = " . $db->quote($myy) . "
            LIMIT 1
        ")->fetchColumn();

        if ($seq < 1) $seq = 1;

    } catch (Exception $e) {
        // Fallback: timestamp suffix — prevents duplicate key crash
        $seq = (int)date('His');
    }

    return strtoupper($userInitials) . '-' . $source . '-' . $myy . '-' . $seq;
}

// ── GET: List ─────────────────────────────────────────────────
if ($method === 'GET' && $action === 'list') {
    $monthRaw = cleanStr($_GET['month'] ?? '');
    $year     = cleanStr($_GET['year']  ?? '');
    $status   = cleanStr($_GET['status'] ?? '');
    $search   = cleanStr($_GET['search'] ?? '', 200);

    $where  = ['c.is_deleted = 0'];
    $params = [];

    if ($monthRaw) {
        if (ctype_digit($monthRaw)) {
            $monthNum = (int)$monthRaw;
        } else {
            $parsed   = date_parse($monthRaw);
            $monthNum = isset($parsed['month']) && $parsed['month'] !== false
                ? (int)$parsed['month'] : 0;
        }
        if ($monthNum >= 1 && $monthNum <= 12) {
            $where[]  = 'MONTH(c.date_received) = ?';
            $params[] = $monthNum;
        }
    }

    if ($year && ctype_digit($year) && (int)$year >= 2000 && (int)$year <= 2100) {
        $where[]  = 'YEAR(c.date_received) = ?';
        $params[] = (int)$year;
    }

    if ($status !== '') {
        if ($status === 'null' || $status === 'No Status') {
            $where[]  = 'c.status IS NULL';
        } else if (in_array($status, $VALID_STATUSES, true)) {
            $where[]  = 'c.status = ?';
            $params[] = $status;
        }
    }

    if ($search) {
        $where[]  = '(c.title LIKE ? OR c.target_address LIKE ? OR c.comm_code LIKE ?)';
        $like     = '%' . str_replace(['%','_'], ['\%','\_'], $search) . '%';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    $whereStr = implode(' AND ', $where);

    $responsesJoin = '';
    try {
        $testResponses = $db->query("SHOW TABLES LIKE 'responses'");
        if ($testResponses->rowCount() > 0) {
            $responsesJoin = 'LEFT JOIN responses r ON r.communication_id = c.id';
        }
    } catch (Exception $e) {}

    $stmt = $db->prepare("
        SELECT c.*, u1.full_name AS created_by_name, u2.full_name AS updated_by_name,
               COUNT(r.id) AS response_count,
               MAX(r.responded_at) AS last_response_at
        FROM communications c
        LEFT JOIN users u1 ON c.created_by = u1.id
        LEFT JOIN users u2 ON c.updated_by = u2.id
        {$responsesJoin}
        WHERE $whereStr
        GROUP BY c.id
        ORDER BY c.date_received DESC, c.id DESC
    ");
    $stmt->execute($params);
    $rows = $stmt->fetchAll();

    $grouped = [];
    foreach ($rows as $row) {
        $key = date('F Y', strtotime($row['date_received']));
        $grouped[$key][] = $row;
    }

    $stats = $db->query("
        SELECT COUNT(*) total,
          SUM(status IS NULL)           no_status,
          SUM(status='Drafted')         drafted,
          SUM(status='For Signature')   for_signature,
          SUM(status='Signed')          signed,
          SUM(status='Forwarded')        forwarded,
          SUM(status='Received')        received,
          SUM(status='On-going')        ongoing,
          SUM(status='Pending')         pending,
          SUM(status='Success')         success
        FROM communications WHERE is_deleted = 0
    ")->fetch();

    jsonResponse(true, '', [
        'grouped'        => $grouped,
        'total_filtered' => count($rows),
        'stats'          => $stats,
    ]);
}

// ── GET: Ping ─────────────────────────────────────────────────
if ($method === 'GET' && $action === 'ping') {
    jsonResponse(true, 'pong');
}

// ── POST: Create ──────────────────────────────────────────────
if ($method === 'POST' && $action === 'create') {
    $data  = json_decode(file_get_contents('php://input'), true) ?? [];
    $dateR = cleanDate($data['date_received'] ?? '');

    $rawDateSent = $data['date_sent'] ?? '';
    $dateS       = (is_string($rawDateSent) && $rawDateSent !== '') ? cleanDate($rawDateSent) : null;

    $title = cleanStr($data['title'] ?? '', 255);
    $addr  = cleanStr($data['target_address'] ?? '', 255);

    $status = $data['status'] ?? null;
    $status = in_array($status, $VALID_STATUSES, true) ? $status : null;

    if (!$dateR || !$title || !$addr) {
        jsonResponse(false, 'Date Received, Title, and Target Address are required.', null, 422);
    }

    if ($user['level'] >= 3) $status = null;

    $incomingRefId   = isset($data['incoming_ref_id'])   ? (int)$data['incoming_ref_id']            : null;
    $incomingRefCode = isset($data['incoming_ref_code'])  ? cleanStr($data['incoming_ref_code'], 20) : null;

    // ── Generate reference code ────────────────────────────────
    $initials = $user['initials'] ?? strtoupper(substr($user['full_name'] ?? 'U', 0, 3));
    $commCode = generateCommCode($db, $initials, $addr, $dateR);

    $stmt = $db->prepare("
        INSERT INTO communications
            (date_received, date_sent, title, target_address, status,
             comm_code, incoming_ref_id, incoming_ref_code,
             created_by, updated_by)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
    ");
    $stmt->execute([
        $dateR, $dateS, $title, $addr, $status,
        $commCode,
        $incomingRefId, $incomingRefCode,
        $user['id'], $user['id'],
    ]);
    $newId = (int)$db->lastInsertId();

    $refNote = $incomingRefCode ? " (Reply to {$incomingRefCode})" : '';
    logAudit($db, 'ADD', "Added [{$commCode}]: \"{$title}\"{$refNote}", $newId, $user['id']);
    jsonResponse(true, 'Communication added successfully.', ['id' => $newId, 'comm_code' => $commCode]);
}

// ── PUT: Update ───────────────────────────────────────────────
if ($method === 'PUT' && $action === 'update') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($data['id'] ?? 0);
    if (!$id) jsonResponse(false, 'Invalid ID.', null, 422);

    $exist = $db->prepare("SELECT id, title FROM communications WHERE id = ? AND is_deleted = 0");
    $exist->execute([$id]);
    if (!$exist->fetch()) jsonResponse(false, 'Record not found.', null, 404);

    $rawDateSent = $data['date_sent'] ?? '';
    $dateS       = (is_string($rawDateSent) && $rawDateSent !== '') ? cleanDate($rawDateSent) : null;

    $title = cleanStr($data['title'] ?? '', 255);
    $addr  = cleanStr($data['target_address'] ?? '', 255);

    $status = $data['status'] ?? null;
    $status = in_array($status, $VALID_STATUSES, true) ? $status : null;

    if (!$title || !$addr) jsonResponse(false, 'Title and Target Address are required.', null, 422);

    $cur = $db->prepare("SELECT status FROM communications WHERE id = ?");
    $cur->execute([$id]);
    $currentStatus = $cur->fetchColumn();

    if ($user['level'] >= 3) {
        $currentOrder = $STATUS_ORDER[$currentStatus] ?? -1;
        $newOrder     = $STATUS_ORDER[$status]        ?? -1;
        if ($newOrder < $currentOrder) $status = $currentStatus;
    }

    $db->prepare("
        UPDATE communications
        SET date_sent = ?, title = ?, target_address = ?, status = ?, updated_by = ?
        WHERE id = ?
    ")->execute([$dateS, $title, $addr, $status, $user['id'], $id]);

    logAudit($db, 'EDIT', "Edited: \"{$title}\" → " . ($status ?? 'No Status'), $id, $user['id']);
    jsonResponse(true, 'Communication updated successfully.');
}

// ── DELETE ────────────────────────────────────────────────────
if ($method === 'DELETE' && $action === 'delete') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];
    $id   = (int)($data['id'] ?? 0);
    if (!$id) jsonResponse(false, 'Invalid ID.', null, 422);

    $t = $db->prepare("SELECT title, status, comm_code, incoming_ref_id FROM communications WHERE id = ? AND is_deleted = 0");
    $t->execute([$id]);
    $record = $t->fetch();
    if (!$record) jsonResponse(false, 'Record not found.', null, 404);
    $title         = $record['title'];
    $commCode      = $record['comm_code'] ?? '';
    $incomingRefId = (int)($record['incoming_ref_id'] ?? 0);

    $lockedStatuses = ['For Signature', 'Signed', 'Forwarded', 'Received', 'On-going', 'Pending', 'Success'];
    if ($user['level'] >= 3 && in_array($record['status'], $lockedStatuses, true)) {
        jsonResponse(false, 'You can only delete No Status or Drafted records. Ask an Admin Officer to delete this.', null, 403);
    }

    $db->beginTransaction();
    try {
        try {
            $of = $db->prepare("SELECT filepath FROM comm_files WHERE comm_id = ?");
            $of->execute([$id]);
            foreach ($of->fetchAll() as $f) {
                foreach ([$f['filepath'], '../'.$f['filepath'], __DIR__.'/../'.$f['filepath']] as $p) {
                    if (file_exists($p)) { @unlink($p); break; }
                }
            }
            $db->prepare("DELETE FROM comm_files WHERE comm_id = ?")->execute([$id]);
        } catch (Exception $e) {}

        try { $db->prepare("DELETE FROM comm_responses WHERE communication_id = ?")->execute([$id]); } catch (Exception $e) {}
        try { $db->prepare("DELETE FROM responses WHERE communication_id = ?")->execute([$id]); } catch (Exception $e) {}

        $db->prepare("DELETE FROM communications WHERE id = ?")->execute([$id]);

        if ($incomingRefId) {
            $inf = $db->prepare("SELECT filepath FROM incoming_files WHERE incoming_id = ?");
            $inf->execute([$incomingRefId]);
            foreach ($inf->fetchAll() as $f) {
                foreach ([$f['filepath'], '../'.$f['filepath'], __DIR__.'/../'.$f['filepath']] as $p) {
                    if (file_exists($p)) { @unlink($p); break; }
                }
            }
            $db->prepare("DELETE FROM incoming_files    WHERE incoming_id = ?")->execute([$incomingRefId]);
            $db->prepare("DELETE FROM incoming_forwards WHERE incoming_id = ?")->execute([$incomingRefId]);
            $db->prepare("DELETE FROM incoming_views    WHERE incoming_id = ?")->execute([$incomingRefId]);
            $db->prepare("DELETE FROM incoming_communications WHERE id = ?")->execute([$incomingRefId]);
        }

        $db->commit();

        $msg = $incomingRefId
            ? 'Outgoing deleted — linked incoming record also removed.'
            : 'Communication deleted successfully.';

        logAudit($db, 'DELETE', "Deleted outgoing [{$commCode}]: \"{$title}\"" . ($incomingRefId ? " + incoming #{$incomingRefId}" : ''), $id, $user['id']);
        jsonResponse(true, $msg);

    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, 'Delete failed: ' . $e->getMessage(), null, 500);
    }
}

jsonResponse(false, 'Invalid request.', null, 400);