<?php
// api/response_api.php
require_once '../config/db.php';
require_once '../config/security.php';

$user   = requireAuth();
$db     = Database::connect();
$method = $_SERVER['REQUEST_METHOD'];
$action = cleanStr($_GET['action'] ?? '');

if ($method !== 'GET') verifyCsrfAjax();

// ── GET: Trail ────────────────────────────────────────────────
if ($method === 'GET' && $action === 'trail') {
    $id = (int)($_GET['id'] ?? 0);
    if (!$id) jsonResponse(false, 'Invalid ID.', null, 422);

    $comm = $db->prepare("
        SELECT c.*, u.full_name AS created_by_name,
            d.name AS concerned_dept_name
        FROM communications c
        LEFT JOIN users u ON c.created_by = u.id
        LEFT JOIN (
            SELECT f.incoming_id, dep.name
            FROM incoming_forwards f
            LEFT JOIN departments dep ON f.forwarded_to_dept = dep.id
            WHERE f.forwarded_to_dept IS NOT NULL AND f.forwarded_to_dept > 0
            ORDER BY f.forwarded_at DESC
        ) AS latest_fwd ON latest_fwd.incoming_id = c.incoming_ref_id
        LEFT JOIN departments d ON d.name = latest_fwd.name
        WHERE c.id = ? AND c.is_deleted = 0
    ");
    $comm->execute([$id]);
    $commRow = $comm->fetch();
    if (!$commRow) jsonResponse(false, 'Communication not found.', null, 404);

    // Responses — try responses table first, fallback to comm_responses
    $responses = [];
    try {
        $rStmt = $db->prepare("
            SELECT r.*,
                   u.full_name AS responded_by_name
            FROM responses r
            LEFT JOIN users u ON r.responded_by = u.id
            WHERE r.communication_id = ?
            ORDER BY r.responded_at ASC
        ");
        $rStmt->execute([$id]);
        $responses = $rStmt->fetchAll();
    } catch (Exception $e) {
        try {
            $rStmt = $db->prepare("
                SELECT r.*,
                       u.full_name AS responded_by_name
                FROM comm_responses r
                LEFT JOIN users u ON r.responded_by = u.id
                WHERE r.communication_id = ?
                ORDER BY r.responded_at ASC
            ");
            $rStmt->execute([$id]);
            $responses = $rStmt->fetchAll();
        } catch (Exception $e2) {}
    }

    // Files — include uploaded_at and uploaded_by_name
    $files = [];
    try {
        $fStmt = $db->prepare("
            SELECT f.*,
                   u.full_name AS uploaded_by_name
            FROM comm_files f
            LEFT JOIN users u ON f.uploaded_by = u.id
            WHERE f.comm_id = ?
            ORDER BY f.uploaded_at ASC, f.id ASC
        ");
        $fStmt->execute([$id]);
        $files = $fStmt->fetchAll();
    } catch (Exception $e) {}

    jsonResponse(true, '', [
        'comm'      => $commRow,
        'responses' => $responses,
        'files'     => $files,
    ]);
}

// ── POST: Add Response ────────────────────────────────────────
if ($method === 'POST' && $action === 'add') {
    $data = json_decode(file_get_contents('php://input'), true) ?? [];

    $commId  = (int)($data['communication_id'] ?? 0);
    $note    = cleanStr($data['note']   ?? '', 2000);
    $status  = $data['status'] ?? null;
    $dateSent = isset($data['date_sent']) && $data['date_sent'] ? cleanDate($data['date_sent']) : null;

    $deliveryMethod = cleanStr($data['delivery_method'] ?? '', 100);
    $deliveryBy     = cleanStr($data['delivery_by']     ?? '', 255);
    $messengerName  = cleanStr($data['messenger_name']  ?? '', 150);

    $recOffice  = cleanStr($data['received_office']  ?? '', 150);
    $recName    = cleanStr($data['received_name']    ?? '', 150);
    $recContact = cleanStr($data['received_contact'] ?? '', 50);
    $recEmail   = cleanStr($data['received_email']   ?? '', 150);
    $receivedBy = cleanStr($data['received_by']      ?? '', 500);

    if (!$commId) jsonResponse(false, 'Invalid communication ID.', null, 422);

    $commCheck = $db->prepare("SELECT id, status, title, incoming_ref_id FROM communications WHERE id = ? AND is_deleted = 0");
    $commCheck->execute([$commId]);
    $commRow = $commCheck->fetch();
    if (!$commRow) jsonResponse(false, 'Communication not found.', null, 404);

    $VALID_STATUSES = [null, 'Drafted', 'For Signature', 'Signed', 'Forwarded', 'Received', 'On-going', 'Pending', 'Success'];
    if (!in_array($status, $VALID_STATUSES, true)) $status = null;

    // Auto-generate note if blank
    if (!$note) {
        $AUTO_NOTES = [
            null            => 'Status initialized.',
            'Drafted'       => 'Communication drafted and logged.',
            'For Signature' => 'Document ready for signature.',
            'Signed'        => 'Document signed and filed.',
            'Forwarded'      => 'Communication forwarded.',
            'Received'      => 'Communication received.',
            'On-going'      => 'Status set to On-going.',
            'Pending'       => 'Status set to Pending.',
            'Success'       => 'Communication completed successfully.',
        ];
        $note = $AUTO_NOTES[$status] ?? 'Status updated.';
    }

    $statusAfter = $status ?? 'No Status'; // prevents NOT NULL constraint error
    $db->beginTransaction();
    try {
        // Try full INSERT with all columns first
        try {
            $insertSql = "
                INSERT INTO responses
                    (communication_id, note, status_after,
                     delivery_method, delivery_by, messenger_name,
                     received_by, received_office, received_name, received_contact, received_email,
                     responded_by, responded_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ";
            $db->prepare($insertSql)->execute([
                $commId, $note, $statusAfter,
                $deliveryMethod ?: null, $deliveryBy ?: null, $messengerName ?: null,
                $receivedBy ?: null, $recOffice ?: null, $recName ?: null,
                $recContact ?: null, $recEmail ?: null,
                $user['id'],
            ]);
        } catch (PDOException $colErr) {
            // Fallback: table missing delivery/receipt columns — use minimal INSERT
            // Run migration_responses_columns.sql to fix permanently
            $insertSql = "
                INSERT INTO responses
                    (communication_id, note, status_after, responded_by, responded_at)
                VALUES (?, ?, ?, ?, NOW())
            ";
            $db->prepare($insertSql)->execute([
                $commId, $note, $statusAfter, $user['id'],
            ]);
        }

        // Update communication status and date_sent if applicable
        $updateFields = "status = ?, updated_by = ?";
        $updateParams = [$status, $user['id']];

        if ($status === 'Forwarded' && $dateSent) {
            $updateFields .= ", date_sent = ?";
            $updateParams[] = $dateSent;
        }

        $updateParams[] = $commId;
        $db->prepare("UPDATE communications SET {$updateFields} WHERE id = ?")->execute($updateParams);

        // Auto-link incoming record logic
        $incomingAutoCompleted = false;
        $incomingAutoReverted  = false;
        $incomingRefId = (int)($commRow['incoming_ref_id'] ?? 0);

        if ($incomingRefId) {
            if ($status === 'Success') {
                $db->prepare("UPDATE incoming_communications SET status = 'Completed', updated_at = NOW() WHERE id = ?")
                   ->execute([$incomingRefId]);
                $incomingAutoCompleted = true;
            } elseif ($commRow['status'] === 'Success' && $status !== 'Success') {
                $db->prepare("UPDATE incoming_communications SET status = 'Pending', updated_at = NOW() WHERE id = ?")
                   ->execute([$incomingRefId]);
                $incomingAutoReverted = true;
            }
        }

        $db->commit();

        logAudit($db, 'UPDATE', "Trail update for comm #{$commId}: " . ($status ?? 'No Status'), $commId, $user['id']);

        jsonResponse(true, 'Trail update saved.', [
            'incoming_auto_completed' => $incomingAutoCompleted,
            'incoming_auto_reverted'  => $incomingAutoReverted,
        ]);

    } catch (Exception $e) {
        $db->rollBack();
        jsonResponse(false, 'Failed to save: ' . $e->getMessage(), null, 500);
    }
}

jsonResponse(false, 'Invalid request.', null, 400);