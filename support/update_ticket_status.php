<?php
require_once '../includes/init.php';
requireSupport();

header('Content-Type: application/json');

$response = [
    'success' => false,
    'message' => '',
    'redirect' => ''
];

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Invalid request method');
    }

    $ticketId = (int)($_POST['ticket_id'] ?? 0);
    $currentStatus = $_POST['current_status'] ?? '';
    $newStatus = $_POST['new_status'] ?? '';
    $adminNotes = trim($_POST['admin_notes'] ?? '');

    if ($ticketId <= 0) {
        throw new Exception('Invalid ticket ID');
    }

    if ($newStatus !== 'Done') {
        throw new Exception('Status baru tidak valid untuk IT Support. Hanya bisa menandai tiket selesai.');
    }

    if (empty($adminNotes)) {
        throw new Exception('Catatan harus diisi');
    }

    $pdo->beginTransaction();

    $stmt = $pdo->prepare("SELECT status, assigned_it_support_id FROM tickets WHERE id = ? FOR UPDATE");
    $stmt->execute([$ticketId]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        throw new Exception('Tiket tidak ditemukan');
    }

    if ($ticket['assigned_it_support_id'] != $_SESSION['user_id']) {
        throw new Exception('Tiket ini tidak di-assign kepada Anda.');
    }

    if ($ticket['status'] !== 'OnProgressIT') {
        throw new Exception('Tiket tidak dalam status OnProgressIT atau sudah diproses sebelumnya.');
    }

    $stmt = $pdo->prepare("
        UPDATE tickets 
        SET status = 'DoneIT', 
            admin_notif = ?,
            completed_at = NOW(),
            updated_at = NOW() 
        WHERE id = ? AND status = 'OnProgressIT'
    ");
    
    $stmt->execute([$adminNotes, $ticketId]);

    if ($stmt->rowCount() === 0) {
        throw new Exception('Gagal memperbarui status tiket');
    }

    $action = 'Done by IT Support';
    $logMessage = "Status tiket diubah menjadi DoneIT oleh IT Support. Catatan: $adminNotes";
    
    $stmt = $pdo->prepare("
        INSERT INTO logs (ticket_id, user_id, action, message, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    
    $stmt->execute([$ticketId, $_SESSION['user_id'], $action, $logMessage]);

    $pdo->commit();

    $response['success'] = true;
    $response['message'] = 'Status tiket berhasil diperbarui';
    $response['redirect'] = 'view_ticket.php?id=' . $ticketId;

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $response['message'] = $e->getMessage();
}
echo json_encode($response);