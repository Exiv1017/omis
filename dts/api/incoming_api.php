<?php
error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

require_once '../config/db.php';
require_once '../config/security.php';

header('Content-Type: application/json');
define('BYPASS_CSRF_FOR_TESTING', true);

// ══════════════════════════════════════════════════════════════
// generateIncomingCode()
// Format  : INITIALS-SOURCE-MYYYY-N
// Example : MG-NAT-326-1, AP-NAT-326-2, CM-NAT-326-3
//
// Uses comm_code_sequences table (same as outgoing) —
// atomic INSERT…ON DUPLICATE KEY UPDATE.
// COUNT is GLOBAL per SOURCE+MONTH, regardless of who inputs.
// ══════════════════════════════════════════════════════════════
function generateIncomingCode(PDO $db, string $fullName, string $sourceLevel, string $dateReceived): string
{
    // INITIALS: first letter of first name + first letter of last name
    $parts     = preg_split('/\s+/', trim($fullName));
    $firstName = $parts[0] ?? 'U';
    $lastName  = count($parts) > 1 ? end($parts) : $firstName;
    $initials  = strtoupper(substr($firstName, 0, 1) . substr($lastName, 0, 1));

    // SOURCE: first 3 alphanumeric chars of source_level, uppercase
    // e.g. National → NAT, Regional → REG, LGU/Department → LGU
    $source = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $sourceLevel), 0, 3)) ?: 'LGU';

    // MYYYY: month (no leading zero) + 2-digit year  e.g. March 2026 → 326
    $ts  = strtotime($dateReceived) ?: time();
    $myy = date('n', $ts) . date('y', $ts);

    // Atomic sequence — shared with outgoing via same table
    // Key = source + myyyy, so NAT-326 counter is global across all users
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
        // Fallback: timestamp — prevents crash but avoids dupe
        $seq = (int)date('His');
    }

    return $initials . '-' . $source . '-' . $myy . '-' . $seq;
}

try {
    $user = requireAuth();
    $db = Database::connect();
    $action = cleanStr($_GET['action'] ?? '');

    switch ($action) {

        case 'describe':
            $stmt = $db->query("DESCRIBE incoming_communications");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'raw':
            $stmt = $db->query("SELECT * FROM incoming_communications ORDER BY id DESC LIMIT 10");
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'list':
            $search      = cleanStr($_GET['search']       ?? '');
            $sourceLevel = cleanStr($_GET['source_level'] ?? '');
            $where  = ["1=1"];
            $params = [];
            if ($search) {
                $where[]    = "(ic.code LIKE ? OR ic.title LIKE ? OR ic.from_where LIKE ? OR ic.category_type LIKE ?)";
                $searchTerm = "%$search%";
                array_push($params, $searchTerm, $searchTerm, $searchTerm, $searchTerm);
            }
            if ($sourceLevel) { $where[] = "ic.source_level = ?"; $params[] = $sourceLevel; }
            $whereClause = "WHERE " . implode(' AND ', $where);
            $sql = "SELECT ic.id, ic.code, ic.title, ic.from_where, ic.date_received,
                        ic.received_via, ic.category_type, ic.source_level, ic.comm_type,
                        ic.contact_details, ic.email, ic.remarks, ic.status,
                        ic.care_of, ic.received_by, ic.created_at, ic.updated_at,
                        CASE WHEN iv.id IS NOT NULL THEN 1 ELSE 0 END AS is_viewed_by_current_user,
                        CASE WHEN co.id IS NOT NULL THEN 1 ELSE 0 END AS has_outgoing,
                        u_care.full_name AS care_of_name, u_received.full_name AS received_by_name,
                        ic.updated_at AS last_updated_at
                    FROM incoming_communications ic
                    LEFT JOIN incoming_views iv ON ic.id = iv.incoming_id AND iv.user_id = ?
                    LEFT JOIN users u_care ON ic.care_of = u_care.id
                    LEFT JOIN users u_received ON ic.received_by = u_received.id
                    LEFT JOIN communications co ON co.incoming_ref_id = ic.id
                    $whereClause ORDER BY ic.date_received DESC, ic.id DESC";
            array_unshift($params, $user['id']);
            $stmt = $db->prepare($sql);
            $stmt->execute($params);
            echo json_encode(['success' => true, 'data' => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'view':
            $id = (int)($_GET['id'] ?? 0);
            if (!$id) throw new Exception('Invalid ID');
            try {
                $db->prepare("INSERT INTO incoming_views (incoming_id, user_id, viewed_at) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE viewed_at = NOW()")->execute([$id, $user['id']]);
            } catch (Exception $e) {}
            $stmt = $db->prepare("SELECT ic.*,
                u_received.full_name AS received_by_name,
                u_care.full_name AS care_of_name,
                u_archived.full_name AS archived_by_name,
                CASE WHEN co.id IS NOT NULL THEN 1 ELSE 0 END AS has_outgoing
                FROM incoming_communications ic
                LEFT JOIN users u_received ON ic.received_by = u_received.id
                LEFT JOIN users u_care ON ic.care_of = u_care.id
                LEFT JOIN users u_archived ON ic.archived_by = u_archived.id
                LEFT JOIN communications co ON co.incoming_ref_id = ic.id
                WHERE ic.id = ?");
            $stmt->execute([$id]);
            $comm = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$comm) throw new Exception('Communication not found');
            $comm['focal_person'] = $comm['received_by_name'] ?: 'System';
            $comm['files'] = []; $comm['forwards'] = [];
            try { $s = $db->prepare("SELECT * FROM incoming_files WHERE incoming_id = ?"); $s->execute([$id]); $comm['files'] = $s->fetchAll(PDO::FETCH_ASSOC); } catch (Exception $e) {}
            try {
                $s = $db->prepare("SELECT f.*, u_to.full_name AS forwarded_to_user_name, u_by.full_name AS forwarded_by_name,
                    d.name AS forwarded_to_dept_name
                    FROM incoming_forwards f
                    LEFT JOIN users u_to ON f.forwarded_to_user = u_to.id
                    LEFT JOIN users u_by ON f.forwarded_by = u_by.id
                    LEFT JOIN departments d ON f.forwarded_to_dept = d.id
                    WHERE f.incoming_id = ? ORDER BY f.forwarded_at ASC");
                $s->execute([$id]); $comm['forwards'] = $s->fetchAll(PDO::FETCH_ASSOC);
            } catch (Exception $e) {}
            echo json_encode(['success' => true, 'data' => $comm]);
            break;

        case 'update':
            if (!BYPASS_CSRF_FOR_TESTING) { verifyCsrfToken(); }
            $input = json_decode(file_get_contents('php://input'), true);
            $id    = (int)($input['id'] ?? 0);
            if (!$id) throw new Exception('Invalid ID');
            $title=$input['title']??''; $dateReceived=$input['date_received']??''; $receivedVia=$input['received_via']??'';
            $fromWhere=$input['from_where']??''; $categoryType=$input['category_type']??''; $sourceLevel=$input['source_level']??'';
            $commType=$input['comm_type']??''; $contactDet=$input['contact_details']??''; $email=$input['email']??''; $remarks=$input['remarks']??'';
            $allowedReceivedVia = ['Hand Carry','Email'];
            if ($receivedVia && !in_array($receivedVia,$allowedReceivedVia)) throw new Exception('Invalid received_via value');
            $allowedCommType = ['Internal','External'];
            if ($commType && !in_array($commType,$allowedCommType)) throw new Exception('Invalid comm_type value');
            if (!$title||!$dateReceived||!$receivedVia||!$fromWhere||!$categoryType||!$sourceLevel||!$commType) throw new Exception('All required fields must be filled');
            $db->prepare("UPDATE incoming_communications SET title=?,date_received=?,received_via=?,from_where=?,category_type=?,source_level=?,comm_type=?,contact_details=?,email=?,remarks=?,updated_by=?,updated_at=NOW() WHERE id=?")
               ->execute([$title,$dateReceived,$receivedVia,$fromWhere,$categoryType,$sourceLevel,$commType,$contactDet,$email,$remarks,$user['id'],$id]);
            echo json_encode(['success'=>true,'message'=>'Updated successfully']);
            break;

        case 'create':
            if (!BYPASS_CSRF_FOR_TESTING) { verifyCsrfToken($_POST['csrf_token'] ?? ''); }

            $dateReceived = cleanStr($_POST['date_received'] ?? '');
            $receivedVia  = cleanStr($_POST['received_via']  ?? '');
            $title        = cleanStr($_POST['title']         ?? '');
            $fromWhere    = cleanStr($_POST['from_where']    ?? '');
            $categoryType = cleanStr($_POST['category_type'] ?? '');
            $sourceLevel  = cleanStr($_POST['source_level']  ?? '');
            $commType     = cleanStr($_POST['comm_type']     ?? '');

            if (!in_array($receivedVia, ['Hand Carry','Email']))    throw new Exception('Received Via must be Hand Carry or Email');
            if (!in_array($commType,   ['Internal','External']))    throw new Exception('Communication Type must be Internal or External');
            if (!$dateReceived||!$receivedVia||!$title||!$fromWhere||!$categoryType||!$sourceLevel||!$commType)
                throw new Exception('All required fields must be filled');

            $db->beginTransaction();
            try {
                // ── Generate code via sequence table (atomic, global) ──
                $code = generateIncomingCode($db, $user['full_name'], $sourceLevel, $dateReceived);

                $stmt = $db->prepare("
                    INSERT INTO incoming_communications
                        (code, date_received, received_via, title, from_where,
                         category_type, source_level, comm_type,
                         contact_details, email, remarks,
                         received_by, created_by, updated_by,
                         status, created_at, updated_at)
                    VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,'Pending',NOW(),NOW())
                ");
                $stmt->execute([
                    $code, $dateReceived, $receivedVia, $title, $fromWhere,
                    $categoryType, $sourceLevel, $commType,
                    cleanStr($_POST['contact_details'] ?? ''),
                    cleanStr($_POST['email']           ?? ''),
                    cleanStr($_POST['remarks']         ?? ''),
                    $user['id'], $user['id'], $user['id'],
                ]);
                $incomingId = $db->lastInsertId();

                // File upload (optional)
                if (isset($_FILES['file']) && $_FILES['file']['error'] === UPLOAD_ERR_OK) {
                    $uploadDir = '../uploads/incoming/';
                    if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
                    $fileExt = strtolower(pathinfo($_FILES['file']['name'], PATHINFO_EXTENSION));
                    if (!in_array($fileExt, ['pdf','jpg','jpeg','png'])) throw new Exception('Invalid file type.');
                    if ($_FILES['file']['size'] > 10485760) throw new Exception('File too large. Max 10MB.');
                    $filename = $code . '_' . time() . '.' . $fileExt;
                    $webPath  = 'uploads/incoming/' . $filename;
                    if (move_uploaded_file($_FILES['file']['tmp_name'], $uploadDir . $filename)) {
                        try {
                            $db->prepare("INSERT INTO incoming_files (incoming_id, filename, filepath, uploaded_at) VALUES (?,?,?,NOW())")
                               ->execute([$incomingId, $_FILES['file']['name'], $webPath]);
                        } catch (Exception $e) {}
                    }
                }

                $db->commit();
                echo json_encode(['success' => true, 'message' => 'Created successfully', 'data' => ['id' => $incomingId, 'code' => $code]]);

            } catch (Exception $e) { $db->rollBack(); throw $e; }
            break;

        case 'forward':
            if (!BYPASS_CSRF_FOR_TESTING) { verifyCsrfToken(); }
            if ($user['level'] != 1 && $user['level'] != 2) throw new Exception('Only Mayor/Officer can forward');

            $input  = json_decode(file_get_contents('php://input'), true);
            $id     = (int)($input['id']      ?? 0);
            $toUser = (int)($input['to_user'] ?? 0);
            $toDept = (int)($input['to_dept'] ?? 0);
            $notes  = cleanStr($input['notes'] ?? '');
            if (!$id || !$toUser) throw new Exception('ID and user required');

            $dupCheck = $db->prepare("SELECT id FROM communications WHERE incoming_ref_id = ?");
            $dupCheck->execute([$id]);
            if ($dupCheck->fetch()) {
                throw new Exception('An outgoing reply has already been created for this communication. Forwarding is no longer allowed.');
            }

            $incomingStmt = $db->prepare("SELECT * FROM incoming_communications WHERE id = ?");
            $incomingStmt->execute([$id]);
            $incoming = $incomingStmt->fetch(PDO::FETCH_ASSOC);
            if (!$incoming) throw new Exception('Incoming record not found');

            $userStmt = $db->prepare("SELECT id, full_name, level FROM users WHERE id = ? AND is_active = 1");
            $userStmt->execute([$toUser]);
            $targetUser = $userStmt->fetch(PDO::FETCH_ASSOC);
            if (!$targetUser) throw new Exception('Selected user not found');

            $db->beginTransaction();
            try {
                $db->prepare("INSERT INTO incoming_forwards (incoming_id, forwarded_to_user, forwarded_to_dept, notes, forwarded_by, forwarded_at) VALUES (?, ?, ?, ?, ?, NOW())")
                   ->execute([$id, $toUser, $toDept ?: null, $notes, $user['id']]);

                $db->prepare("UPDATE incoming_communications SET status='Processing', care_of=?, updated_at=NOW(), updated_by=? WHERE id=?")
                   ->execute([$toUser, $user['id'], $id]);

                $outgoingId  = null;
                $autoCreated = false;

                if ((int)$targetUser['level'] === 2) {
                    $db->prepare("
                        INSERT INTO communications
                            (date_received, date_sent, title, target_address, status,
                             incoming_ref_id, incoming_ref_code, created_by, updated_by)
                        VALUES (?, NULL, ?, ?, NULL, ?, ?, ?, ?)
                    ")->execute([
                        $incoming['date_received'],
                        'RE: ' . $incoming['title'],
                        $incoming['from_where'],
                        $id,
                        $incoming['code'],
                        $toUser,
                        $toUser,
                    ]);
                    $outgoingId  = $db->lastInsertId();
                    $autoCreated = true;
                }

                $db->commit();
                echo json_encode([
                    'success'          => true,
                    'message'          => 'Forwarded successfully' . ($autoCreated ? ' and outgoing reply auto-created.' : '.'),
                    'auto_created'     => $autoCreated,
                    'outgoing_id'      => $outgoingId,
                    'target_user_name' => $targetUser['full_name'],
                    'target_level'     => (int)$targetUser['level'],
                ]);
            } catch (Exception $e) { $db->rollBack(); throw $e; }
            break;

        case 'complete':
            if (!BYPASS_CSRF_FOR_TESTING) { verifyCsrfToken(); }
            $input = json_decode(file_get_contents('php://input'), true);
            $id    = (int)($input['id'] ?? 0);
            if (!$id) throw new Exception('Invalid ID');
            $db->prepare("UPDATE incoming_communications SET status='Completed', completed_at=NOW(), updated_at=NOW(), updated_by=? WHERE id=?")->execute([$user['id'], $id]);
            echo json_encode(['success'=>true,'message'=>'Marked as completed']);
            break;

        case 'archive':
            if (!BYPASS_CSRF_FOR_TESTING) { verifyCsrfToken(); }
            $input = json_decode(file_get_contents('php://input'), true);
            $id    = (int)($input['id'] ?? 0);
            if (!$id) throw new Exception('Invalid ID');
            $check = $db->prepare("SELECT status FROM incoming_communications WHERE id=?"); $check->execute([$id]);
            $cur   = $check->fetch(PDO::FETCH_ASSOC);
            if (!$cur) throw new Exception('Not found');
            if ($cur['status'] !== 'Completed') throw new Exception('Only completed records can be archived');
            $db->prepare("UPDATE incoming_communications SET status='Archived', archived_at=NOW(), archived_by=?, updated_at=NOW(), updated_by=? WHERE id=?")->execute([$user['id'], $user['id'], $id]);
            echo json_encode(['success'=>true,'message'=>'Archived successfully']);
            break;

        case 'revert':
            if (!BYPASS_CSRF_FOR_TESTING) { verifyCsrfToken(); }
            $input = json_decode(file_get_contents('php://input'), true);
            $id    = (int)($input['id'] ?? 0);
            if (!$id) throw new Exception('Invalid ID');
            $stmt  = $db->prepare("UPDATE incoming_communications SET status='Completed', archived_at=NULL, archived_by=NULL, updated_at=NOW(), updated_by=? WHERE id=? AND status='Archived'");
            $stmt->execute([$user['id'], $id]);
            if ($stmt->rowCount() === 0) throw new Exception('Not found or not archived');
            echo json_encode(['success'=>true,'message'=>'Reverted to completed']);
            break;

        case 'delete':
            if (!BYPASS_CSRF_FOR_TESTING) { verifyCsrfToken(); }
            $input = json_decode(file_get_contents('php://input'), true);
            $id    = (int)($input['id'] ?? 0);
            if (!$id) throw new Exception('Invalid ID');
            $db->beginTransaction();
            try {
                try {
                    $linkedOut = $db->prepare("SELECT id FROM communications WHERE incoming_ref_id = ?");
                    $linkedOut->execute([$id]);
                    $outgoingIds = $linkedOut->fetchAll(PDO::FETCH_COLUMN);
                    foreach ($outgoingIds as $oid) {
                        try {
                            $of = $db->prepare("SELECT filepath FROM comm_files WHERE comm_id = ?"); $of->execute([$oid]);
                            foreach ($of->fetchAll() as $f) { foreach ([$f['filepath'],'../'.$f['filepath'],__DIR__.'/../'.$f['filepath']] as $p) { if (file_exists($p)) { @unlink($p); break; } } }
                            $db->prepare("DELETE FROM comm_files WHERE comm_id = ?")->execute([$oid]);
                        } catch (Exception $e) {}
                        try { $db->prepare("DELETE FROM comm_responses WHERE communication_id = ?")->execute([$oid]); } catch (Exception $e) {}
                        $db->prepare("DELETE FROM communications WHERE id = ?")->execute([$oid]);
                    }
                } catch (Exception $e) {}

                try {
                    $s = $db->prepare("SELECT filepath FROM incoming_files WHERE incoming_id=?"); $s->execute([$id]);
                    foreach ($s->fetchAll() as $f) { foreach ([$f['filepath'],'../'.$f['filepath'],__DIR__.'/../'.$f['filepath']] as $p) { if (file_exists($p)) { @unlink($p); break; } } }
                } catch (Exception $e) {}
                $db->prepare("DELETE FROM incoming_files WHERE incoming_id=?")->execute([$id]);
                $db->prepare("DELETE FROM incoming_forwards WHERE incoming_id=?")->execute([$id]);
                $db->prepare("DELETE FROM incoming_views WHERE incoming_id=?")->execute([$id]);
                try { $db->prepare("DELETE FROM incoming_comments WHERE incoming_id=?")->execute([$id]); } catch (Exception $e) {}
                $db->prepare("DELETE FROM incoming_communications WHERE id=?")->execute([$id]);
                $db->commit();
                echo json_encode(['success'=>true,'message'=>'Deleted successfully']);
            } catch (Exception $e) { $db->rollBack(); throw $e; }
            break;


        case 'add_department':
            if (!BYPASS_CSRF_FOR_TESTING) { verifyCsrfToken(); }
            $data = json_decode(file_get_contents('php://input'), true);
            $name = trim(cleanStr($data['name'] ?? '', 150));
            if (!$name) throw new Exception('Department name is required.');

            // Check duplicate
            $dup = $db->prepare("SELECT id FROM departments WHERE name = ? LIMIT 1");
            $dup->execute([$name]);
            if ($row = $dup->fetch(PDO::FETCH_ASSOC)) {
                // Already exists — return it as success so UI can select it
                echo json_encode(['success' => true, 'message' => 'Department already exists.', 'data' => ['id' => $row['id'], 'name' => $name]]);
                break;
            }

            $db->prepare("INSERT INTO departments (name, is_active, created_by, created_at) VALUES (?, 1, ?, NOW())")
               ->execute([$name, $user['id']]);
            $newId = (int)$db->lastInsertId();
            echo json_encode(['success' => true, 'message' => 'Department added.', 'data' => ['id' => $newId, 'name' => $name]]);
            break;

        case 'users':
            $stmt = $db->query("SELECT id, full_name, position FROM users WHERE is_active=1 ORDER BY full_name");
            echo json_encode(['success'=>true,'data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'departments':
            $stmt = $db->query("SELECT id, name FROM departments ORDER BY name");
            echo json_encode(['success'=>true,'data'=>$stmt->fetchAll(PDO::FETCH_ASSOC)]);
            break;

        case 'get_comments':
            $incoming_id = isset($_GET['incoming_id']) ? (int)$_GET['incoming_id'] : 0;
            if (!$incoming_id) throw new Exception('Invalid incoming ID');
            try {
                $stmt = $db->prepare("
                    SELECT c.id, c.incoming_id, c.user_id, c.comment, c.created_at,
                           u.full_name as user_name, u.position as user_position
                    FROM incoming_comments c
                    LEFT JOIN users u ON c.user_id = u.id
                    WHERE c.incoming_id = ?
                    ORDER BY c.created_at ASC
                ");
                $stmt->execute([$incoming_id]);
                $comments = $stmt->fetchAll(PDO::FETCH_ASSOC);
                foreach ($comments as &$comment) {
                    $nameHash = md5($comment['user_name'] ?? 'User');
                    $hue = hexdec(substr($nameHash, 0, 2)) % 360;
                    $comment['user_color'] = "hsl($hue, 65%, 45%)";
                    $nameParts = explode(' ', trim($comment['user_name'] ?? 'U'));
                    $comment['user_initials'] = count($nameParts) >= 2
                        ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[count($nameParts)-1], 0, 1))
                        : strtoupper(substr($nameParts[0] ?? 'U', 0, 2));
                }
                echo json_encode(['success' => true, 'data' => $comments]);
            } catch (Exception $e) { throw new Exception('Failed to load comments: ' . $e->getMessage()); }
            break;

        case 'add_comment':
            if (!BYPASS_CSRF_FOR_TESTING) { verifyCsrfToken(); }
            $data        = json_decode(file_get_contents('php://input'), true);
            $incoming_id = isset($data['incoming_id']) ? (int)$data['incoming_id'] : 0;
            $comment     = isset($data['comment'])     ? trim($data['comment'])     : '';
            if (!$incoming_id || !$comment) throw new Exception('Incoming ID and comment are required');
            try {
                $checkStmt = $db->prepare("SELECT status FROM incoming_communications WHERE id = ?");
                $checkStmt->execute([$incoming_id]);
                $incoming = $checkStmt->fetch(PDO::FETCH_ASSOC);
                if (!$incoming) throw new Exception('Communication not found');
                if (in_array($incoming['status'], ['Completed','Archived'])) throw new Exception('Cannot add comments to completed or archived communications');
                $db->prepare("INSERT INTO incoming_comments (incoming_id, user_id, comment, created_at) VALUES (?, ?, ?, NOW())")
                   ->execute([$incoming_id, $user['id'], $comment]);
                $comment_id = $db->lastInsertId();
                $getStmt = $db->prepare("SELECT c.id, c.incoming_id, c.user_id, c.comment, c.created_at, u.full_name as user_name, u.position as user_position FROM incoming_comments c LEFT JOIN users u ON c.user_id = u.id WHERE c.id = ?");
                $getStmt->execute([$comment_id]);
                $newComment = $getStmt->fetch(PDO::FETCH_ASSOC);
                $nameHash = md5($newComment['user_name'] ?? 'User');
                $hue = hexdec(substr($nameHash, 0, 2)) % 360;
                $newComment['user_color'] = "hsl($hue, 65%, 45%)";
                $nameParts = explode(' ', trim($newComment['user_name'] ?? 'U'));
                $newComment['user_initials'] = count($nameParts) >= 2
                    ? strtoupper(substr($nameParts[0], 0, 1) . substr($nameParts[count($nameParts)-1], 0, 1))
                    : strtoupper(substr($nameParts[0] ?? 'U', 0, 2));
                echo json_encode(['success' => true, 'message' => 'Comment added successfully', 'data' => $newComment]);
            } catch (Exception $e) { throw new Exception('Failed to add comment: ' . $e->getMessage()); }
            break;

        case 'delete_comment':
            if (!BYPASS_CSRF_FOR_TESTING) { verifyCsrfToken(); }
            $data       = json_decode(file_get_contents('php://input'), true);
            $comment_id = isset($data['comment_id']) ? (int)$data['comment_id'] : 0;
            if (!$comment_id) throw new Exception('Comment ID is required');
            try {
                $checkStmt = $db->prepare("SELECT user_id FROM incoming_comments WHERE id = ?");
                $checkStmt->execute([$comment_id]);
                $comment = $checkStmt->fetch(PDO::FETCH_ASSOC);
                if (!$comment) throw new Exception('Comment not found');
                if ($comment['user_id'] != $user['id'] && $user['level'] > 2) throw new Exception('No permission to delete this comment');
                $db->prepare("DELETE FROM incoming_comments WHERE id = ?")->execute([$comment_id]);
                echo json_encode(['success' => true, 'message' => 'Comment deleted successfully']);
            } catch (Exception $e) { throw new Exception('Failed to delete comment: ' . $e->getMessage()); }
            break;

        default:
            throw new Exception('Invalid action');
    }

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) $db->rollBack();
    error_log('Incoming API Error: ' . $e->getMessage());
    http_response_code(400);
    echo json_encode(['success'=>false,'message'=>$e->getMessage()]);
}