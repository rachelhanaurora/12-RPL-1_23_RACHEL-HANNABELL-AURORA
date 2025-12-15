<?php
require_once '../includes/init.php';
requireAdminOrSupport();

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => '',
    'redirect' => ''
];

function ensureRejectedStatusExists($pdo) {
    try {
        $stmt = $pdo->query("SHOW COLUMNS FROM tickets WHERE Field = 'status'");
        $column = $stmt->fetch();
        
        if (!$column) {
            return false;
        }
        
        preg_match("/enum\((.*)\)/", $column['Type'], $matches);
        $enumValues = array_map(function($value) {
            return trim($value, "'\"");
        }, explode(',', $matches[1]));
        
        if (!in_array('Rejected', $enumValues)) {
            $enumValues[] = 'Rejected';
            $enumString = "'" . implode("','", $enumValues) . "'";
            $newEnum = "ENUM($enumString)";
            
            $sql = "ALTER TABLE `tickets` MODIFY COLUMN `status` $newEnum NOT NULL DEFAULT 'Menunggu Approval'";
            $pdo->exec($sql);
            return true;
        }
        return false;
    } catch (PDOException $e) {
        error_log("Error ensuring Rejected status: " . $e->getMessage());
        return false;
    }
}

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $ticketId = (int)($_POST['ticket_id'] ?? 0);
    $action = $_POST['action'] ?? '';
    $adminNotif = trim($_POST['admin_notif'] ?? '');

    if ($ticketId <= 0) {
        throw new Exception('ID tiket tidak valid');
    }

    $isSupport = isSupport();
    $isAdmin = isAdmin();

    $allowedActions = [];
    if ($isAdmin) {
        $allowedActions[] = 'approve';
    }
    if ($isSupport) {
        $allowedActions = array_merge($allowedActions, ['start', 'reject']);
    }

    if (!in_array($action, $allowedActions, true)) {
        throw new Exception('Anda tidak memiliki akses untuk aksi ini.');
    }

    if ($action === 'reject' && empty($adminNotif)) {
        throw new Exception('Alasan penolakan harus diisi');
    }

    if ($action === 'reject') {
        ensureRejectedStatusExists($pdo);
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ? FOR UPDATE");
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        throw new Exception('Tiket tidak ditemukan');
    }

    $currentStatus = $ticket['status'];
    $newStatus = null;
    $statusCondition = '';

    if ($action === 'approve') {
        if ($currentStatus !== 'Menunggu Approval') {
            throw new Exception('Tiket sudah diproses sebelumnya');
        }
        $newStatus = 'Approved';
        $statusCondition = "status = 'Menunggu Approval'";
    } elseif ($action === 'start') {
        if ($currentStatus !== 'Approved') {
            throw new Exception('Tiket belum siap untuk diproses IT Support');
        }
        $newStatus = 'On Progress';
        $statusCondition = "status = 'Approved'";
    } elseif ($action === 'reject') {
        if (!in_array($currentStatus, ['Approved', 'On Progress'], true)) {
            throw new Exception('Tiket tidak dapat ditolak pada status saat ini');
        }
        $newStatus = 'Rejected';
        $statusCondition = "status IN ('Approved','On Progress')";
    }
    
    if (!$newStatus) {
        throw new Exception('Status baru tidak valid');
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE tickets 
            SET status = ?, admin_notif = ?, updated_at = NOW() 
            WHERE id = ? AND $statusCondition");
        
        $stmt->execute([$newStatus, $adminNotif, $ticketId]);

        if ($stmt->rowCount() === 0) {
            throw new Exception('Gagal memperbarui status tiket. Mungkin sudah diproses oleh admin lain.');
        }
    } catch (PDOException $e) {
        if (strpos($e->getMessage(), 'status') !== false || strpos($e->getMessage(), '1265') !== false) {
            ensureRejectedStatusExists($pdo);
            $stmt = $pdo->prepare("
                UPDATE tickets 
                SET status = ?, admin_notif = ?, updated_at = NOW() 
                WHERE id = ? AND $statusCondition");
            $stmt->execute([$newStatus, $adminNotif, $ticketId]);
            
            if ($stmt->rowCount() === 0) {
                throw new Exception('Gagal memperbarui status tiket. Mungkin sudah diproses oleh admin lain.');
            }
        } else {
            throw $e;
        }
    }

    switch ($action) {
        case 'approve':
            $logMessage = "Tiket disetujui admin. Catatan: $adminNotif";
            $actionText = 'Ticket Approved by Admin';
            break;
        case 'start':
            $logMessage = "IT Support memulai pengerjaan. Catatan: $adminNotif";
            $actionText = 'Ticket Started by Support';
            break;
        case 'reject':
            $logMessage = "IT Support menolak tiket. Alasan: $adminNotif";
            $actionText = 'Ticket Rejected by Support';
            break;
        default:
            $logMessage = '';
            $actionText = '';
    }
    
    $stmt = $pdo->prepare("
        INSERT INTO logs (ticket_id, user_id, action, message, created_at) 
        VALUES (?, ?, ?, ?, NOW())");
    
    $stmt->execute([$ticketId, $_SESSION['user_id'], $actionText, $logMessage]);

    $pdo->commit();

    $response['success'] = true;
    $response['message'] = match ($action) {
        'approve' => 'Tiket berhasil diteruskan ke IT Support!',
        'start' => 'Status tiket diperbarui menjadi On Progress.',
        'reject' => 'Tiket berhasil ditolak oleh IT Support.',
        default => 'Aksi berhasil diproses.'
    };
    $response['redirect'] = 'approval.php';

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $response['message'] = $e->getMessage();
}
echo json_encode($response, JSON_UNESCAPED_UNICODE);