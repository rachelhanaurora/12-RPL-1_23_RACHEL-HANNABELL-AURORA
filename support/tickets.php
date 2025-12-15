<?php
require_once '../includes/init.php';
requireSupport();

$pageTitle = 'Kelola Tiket IT Support';
$itSupportId = $_SESSION['user_id'];

$where = ["t.assigned_to = ?", "t.status LIKE 'On Progress - handle by IT Support%'"];
$params = [$itSupportId];

$countSql = "SELECT COUNT(*) as total FROM tickets t JOIN users u ON t.user_id = u.id WHERE " . implode(' AND ', $where);
$stmt = $pdo->prepare($countSql);
$stmt->execute($params);
$totalTickets = $stmt->fetch()['total'];

$sql = "SELECT t.*, u.nama_lengkap, u.email, u.divisi, u.nik 
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        WHERE " . implode(' AND ', $where) . " 
        ORDER BY t.updated_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$success = '';
$error = '';
if ($_POST && isset($_POST['ticket_id'])) {
    $ticketId = (int)$_POST['ticket_id'];
    $itSupportNotes = trim($_POST['it_support_notes'] ?? '');
    try {
        $stmt = $pdo->prepare("
            UPDATE tickets 
            SET status = ?, 
                admin_notif = ?, 
                done_by = 'it_support', 
                done_at = NOW() 
            WHERE id = ?
        ");
        $stmt->execute([
            "Done - handle by IT Support ({$_SESSION['nama_lengkap']})",
            $itSupportNotes,
            $ticketId
        ]);
        $success = 'Tiket berhasil diselesaikan oleh IT Support.';
    } catch (PDOException $e) {
        $error = 'Gagal update tiket: ' . $e->getMessage();
    }
}
?>
<?php require_once '../includes/header_start.php'; ?>

<div class="page-header">
    <h1 class="page-title">Kelola Tiket</h1>
    <div class="breadcrumb">
        Lihat dan selesaikan tiket yang akan ditangani
    </div>
</div>

<div class="content-area">
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; color: #333;">
                    Tiket yang akan ditindak lanjuti
                </h3>
                <p style="margin: 5px 0 0 0; color: #666;">Total: <strong><?= $totalTickets ?></strong> tiket</p>
            </div>
            <?php if ($totalTickets > 0): ?>
                <div style="background: #fff3cd; color: #856404; padding: 10px 15px; border-radius: 5px; border-left: 4px solid #ffc107;">
                    <i class="fas fa-exclamation-triangle"></i>
                    Ada <?= $totalTickets ?> tiket yang memerlukan perhatian Anda
                </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($tickets)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <i class="fas fa-check-circle" style="font-size: 3rem; margin-bottom: 15px; color: #28a745; opacity: 0.5;"></i>
            <p>Tidak ada tiket yang sedang ditangani</p>
            <p style="font-size: 14px; margin-top: 10px;">Semua tiket telah diproses</p>
        </div>
    <?php else: ?>
        <div style="display: grid; gap: 20px;">
            <?php foreach ($tickets as $ticket): ?>
                <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-left: 4px solid #17a2b8;">
                    <div style="display: grid; grid-template-columns: 1fr auto; gap: 20px; align-items: start;">
                        <!-- Ticket Information -->
                        <div>
                            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                                <h3 style="margin: 0; color: #333;">Tiket #<?= $ticket['id'] ?></h3>
                                <span class="status-badge status-progress">
                                    On Progress - handle by IT Support
                                </span>
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                                <div>
                                    <strong>User:</strong> <?= htmlspecialchars($ticket['nama_lengkap']) ?><br>
                                    <strong>Email:</strong> <?= htmlspecialchars($ticket['email']) ?><br>
                                    <strong>Divisi:</strong> <?= htmlspecialchars($ticket['divisi']) ?><br>
                                    <strong>NIK:</strong> <?= htmlspecialchars($ticket['nik']) ?>
                                </div>
                                <div>
                                    <strong>Jenis Device:</strong> <?= htmlspecialchars($ticket['jenis_device']) ?><br>
                                    <strong>Lokasi:</strong> <?= htmlspecialchars($ticket['lokasi']) ?><br>
                                    <strong>Tanggal Dibuat:</strong> <?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?>
                                </div>
                            </div>

                            <div>
                                <strong>Keluhan:</strong>
                                <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 5px;">
                                    <?= nl2br(htmlspecialchars($ticket['keluhan'])) ?>
                                </div>
                            </div>
                        </div>

                        <!-- Action Form -->
                        <div style="min-width: 320px;">
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
                                <form method="POST" id="ticketForm<?= $ticket['id'] ?>">
                                    <input type="hidden" name="ticket_id" value="<?= $ticket['id'] ?>">

                                    <div class="form-group" style="margin-bottom: 10px;">
                                        <label>Tindakan IT Support</label>
                                        <textarea class="form-control mb-2" name="it_support_notes" rows="3"
                                            placeholder="Tuliskan tindakan yang telah dilakukan untuk menyelesaikan tiket" required></textarea>
                                    </div>

                                    <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 10px;">
                                        <button type="submit" class="btn btn-success">
                                            <i class="fas fa-check-circle"></i> Tandai Selesai
                                        </button>
                                        <a href="view_ticket.php?id=<?= $ticket['id'] ?>" class="btn btn-secondary" style="text-align: center;">
                                            <i class="fas fa-eye"></i> Lihat Detail
                                        </a>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<?php require_once '../includes/footer_end.php'; ?>