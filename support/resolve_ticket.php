<?php
require_once '../includes/init.php';

if (!isSupport()) {
    header('HTTP/1.1 403 Forbidden');
    die('Akses ditolak.');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('HTTP/1.1 405 Method Not Allowed');
    die('Metode tidak diizinkan.');
}

$ticketId = (int)($_POST['ticket_id'] ?? 0);
$resolutionNotes = trim($_POST['resolution_notes'] ?? '');

if (empty($ticketId) || empty($resolutionNotes)) {
    $_SESSION['error'] = 'Catatan penyelesaian harus diisi';
    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit();
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT t.*, u.nama_lengkap 
        FROM tickets t
        LEFT JOIN users u ON t.assigned_to = u.id
        WHERE t.id = ? AND t.assigned_to = ? AND t.status = 'On Progress'
    ");
    $stmt->execute([$ticketId, $_SESSION['user_id']]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        throw new Exception('Tiket tidak ditemukan atau tidak dapat diselesaikan');
    }

    $stmt = $pdo->prepare("
        UPDATE tickets 
        SET status = 'Done',
            resolution_notes = ?,
            updated_at = NOW(),
            resolved_at = NOW()
        WHERE id = ?
    ");

    if (!$stmt->execute([$resolutionNotes, $ticketId])) {
        throw new Exception('Gagal memperbarui tiket');
    }

    $stmt = $pdo->prepare("UPDATE users SET is_available = 1 WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);

    $statusMessage = 'Done - handle by IT Support (' . $_SESSION['nama_lengkap'] . ')';
    $stmt = $pdo->prepare("
        INSERT INTO logs (ticket_id, user_id, action, message, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([
        $ticketId,
        $_SESSION['user_id'],
        'status_update',
        'Tiket diselesaikan oleh IT Support: ' . $resolutionNotes
    ]);

    $pdo->commit();

    $_SESSION['success'] = 'Tiket berhasil diselesaikan';
} catch (Exception $e) {
    $pdo->rollBack();

    error_log('Error resolving ticket: ' . $e->getMessage());

    $_SESSION['error'] = 'Terjadi kesalahan: ' . $e->getMessage();
}

header('Location: ' . $_SERVER['HTTP_REFERER']);
exit();