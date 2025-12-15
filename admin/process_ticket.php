<?php
require_once '../includes/init.php';

error_reporting(E_ALL);
ini_set('display_errors', 1);

ob_start();

set_time_limit(30);

if (!isAdmin()) {
    header('HTTP/1.1 403 Forbidden');
    die('Akses ditolak.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    die('Metode tidak diizinkan.');
}

$ticketId = (int)($_POST['ticket_id'] ?? 0);
$action = $_POST['action'] ?? '';
$difficulty = $_POST['difficulty'] ?? '';
$adminNote = trim($_POST['admin_notif'] ?? '');
$assignedItSupportId = !empty($_POST['assigned_it_support_id']) ? (int)$_POST['assigned_it_support_id'] : null;

if (
    empty($ticketId) ||
    empty($action) ||
    empty($difficulty) ||
    ($difficulty === 'high' && empty($assignedItSupportId))
) {
    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'message' => 'Semua field wajib diisi'
        ]);
        exit();
    } else {
    $_SESSION['error'] = 'Semua field wajib diisi';
        header('Location: ' . ($_SERVER['HTTP_REFERER'] ?? 'approval.php'));
    exit();
    }
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT * FROM tickets WHERE id = ? AND status = 'Pending'");
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        throw new Exception('Tiket tidak ditemukan atau sudah diproses');
    }

    if ($difficulty === 'high' && $assignedItSupportId) {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'it_support' LIMIT 1");
        $stmt->execute([$assignedItSupportId]);
        $itSupport = $stmt->fetch();

        if (!$itSupport) {
            throw new Exception('IT Support tidak tersedia atau tidak valid');
        }
    }

    if ($action === 'process') {
        $action = 'approve';
    }

    if ($action === 'approve') {
        if ($difficulty === 'low') {
            $newStatus = 'Done - handle by admin';
            $statusMessage = 'Done - handle by admin';
            $updateSql = "
                UPDATE tickets 
                SET status = ?,
                    difficulty = ?,
                    admin_notif = ?,
                    updated_at = NOW(),
                    done_at = NOW()
                WHERE id = ?
            ";
            $stmt = $pdo->prepare($updateSql);
            $stmt->execute([$newStatus, $difficulty, $adminNote, $ticketId]);
            $updateSql = null;
        } else {
            $newStatus = 'On Progress - handle by IT Support (' . $itSupport['nama_lengkap'] . ')';
            $statusMessage = $newStatus;

            $updateSql = "
                UPDATE tickets 
                SET status = ?,
                    difficulty = ?,
                    admin_notif = ?,
                    assigned_to = ?,
                    updated_at = NOW()
                WHERE id = ?
            ";
            $params = [$newStatus, $difficulty, $adminNote, $assignedItSupportId, $ticketId];
        }
    } else if ($action === 'reject') {
        $newStatus = 'Rejected';
        $statusMessage = 'Ditolak oleh admin';
        $updateSql = "
            UPDATE tickets 
            SET status = ?,
                admin_notif = ?,
                updated_at = NOW()
            WHERE id = ?
        ";
        $params = [$newStatus, $adminNote, $ticketId];
    } else {
        throw new Exception('Aksi tidak valid');
    }

    if ($updateSql !== null) {
    $stmt = $pdo->prepare($updateSql);
    if (!$stmt->execute($params)) {
        throw new Exception('Gagal memperbarui tiket');
        }
    }

    $stmt = $pdo->prepare("
        INSERT INTO logs (ticket_id, user_id, action, message, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $ticketId,
        $_SESSION['user_id'],
        'status_update',
        'Status tiket diubah menjadi: ' . $statusMessage
    ]);

    $pdo->commit();

    $_SESSION['success'] = 'Tiket berhasil diproses';

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        echo json_encode([
            'success' => true,
            'message' => 'Tiket berhasil diproses',
            'new_status' => $newStatus,
            'ticket_id' => $ticketId
        ]);
        exit();
    }
} catch (Exception $e) {
    $pdo->rollBack();

    error_log('Error processing ticket: ' . $e->getMessage());

    $_SESSION['error'] = 'Terjadi kesalahan: ' . $e->getMessage();

    if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest') {
        header('Content-Type: application/json');
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => $e->getMessage()
        ]);
        exit();
    }
}
header('Location: ' . $_SERVER['HTTP_REFERER']);
exit();