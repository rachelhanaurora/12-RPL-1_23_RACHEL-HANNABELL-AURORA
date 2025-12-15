<?php
$pageTitle = 'Tracking Tiket';
require_once '../includes/init.php';
require_once '../includes/header_start.php';

requireLogin();
if (isAdmin()) {
    header('Location: ../admin/index.php');
    exit();
}

$userId = $_SESSION['user_id'];
$ticketId = $_GET['id'] ?? null;

if ($ticketId) {
    try {
        $stmt = $pdo->prepare("
            SELECT t.*, u.nama_lengkap, u.email, u.divisi
            FROM tickets t 
            JOIN users u ON t.user_id = u.id 
            WHERE t.id = ? AND t.user_id = ?
        ");
        $stmt->execute([$ticketId, $userId]);
        $ticket = $stmt->fetch();
        
        if (!$ticket) {
            header('Location: status.php');
            exit();
        }
        
        $stmt = $pdo->prepare("
            SELECT l.*, u.nama_lengkap as user_name
            FROM logs l 
            LEFT JOIN users u ON l.user_id = u.id 
            WHERE l.ticket_id = ? 
            ORDER BY l.created_at DESC
        ");
        $stmt->execute([$ticketId]);
        $logs = $stmt->fetchAll();
        
    } catch (PDOException $e) {
        $error = 'Terjadi kesalahan saat mengambil data tiket.';
    }
}

try {
    $stmt = $pdo->prepare("
        SELECT t.*, 
               CASE 
                   WHEN t.status = 'Pending' THEN 'warning'
                   WHEN t.status IN ('OnProgressAdmin', 'OnProgressIT') THEN 'primary'
                   WHEN t.status IN ('DoneAdmin', 'DoneIT') THEN 'success'
                   ELSE 'secondary'
               END as badge_class
        FROM tickets t 
        WHERE t.user_id = ? 
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$userId]);
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Terjadi kesalahan saat mengambil data tiket.';
}
?>

<div class="page-header">
    <h1 class="page-title">Tracking Data Ticket</h1>
    <div class="breadcrumb">Pantau status tiket Anda secara real-time</div>
</div>

<div class="content-area">
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if ($ticketId && isset($ticket)): ?>
        <!-- Ticket Detail View -->
        <div style="margin-bottom: 20px;">
            <a href="status.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali ke Daftar Tiket
            </a>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 20px;">
            <!-- Ticket Information -->
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <h3 style="margin-bottom: 15px; color: #333;">
                    <i class="fas fa-ticket-alt"></i> Informasi Tiket #<?= $ticket['id'] ?>
                </h3>
                
                <div style="margin-bottom: 15px;">
                    <strong>Status:</strong>
                    <span class="status-badge <?= $ticket['status'] === 'Menunggu Approval' ? 'status-waiting' : 
                                                 ($ticket['status'] === 'Approved' ? 'status-approved' : 
                                                 ($ticket['status'] === 'On Progress' ? 'status-progress' : 
                                                 ($ticket['status'] === 'Done' ? 'status-done' : 
                                                 ($ticket['status'] === 'Rejected' ? 'status-rejected' : 'status-waiting')))) ?>">
                        <?= htmlspecialchars($ticket['status']) ?>
                    </span>
                </div>
                
                <div style="margin-bottom: 10px;">
                    <strong>Jenis Device:</strong> <?= htmlspecialchars($ticket['jenis_device']) ?>
                </div>
                
                <div style="margin-bottom: 10px;">
                    <strong>Lokasi:</strong> <?= htmlspecialchars($ticket['lokasi']) ?>
                </div>
                
                <div style="margin-bottom: 10px;">
                    <strong>Tanggal Dibuat:</strong> <?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?>
                </div>
                
                <?php if ($ticket['updated_at']): ?>
                <div style="margin-bottom: 15px;">
                    <strong>Terakhir Diupdate:</strong> <?= date('d/m/Y H:i', strtotime($ticket['updated_at'])) ?>
                </div>
                <?php endif; ?>
                
                <div>
                    <strong>Keluhan:</strong>
                    <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 5px;">
                        <?= nl2br(htmlspecialchars($ticket['keluhan'])) ?>
                    </div>
                </div>
                
                <?php if ($ticket['admin_notif']): ?>
                <div style="margin-top: 15px;">
                    <strong>Notifikasi Admin:</strong>
                    <div style="background: #e3f2fd; padding: 15px; border-radius: 5px; margin-top: 5px; border-left: 4px solid #2196f3;">
                        <?= nl2br(htmlspecialchars($ticket['admin_notif'])) ?>
                    </div>
                </div>
                <?php endif; ?>
            </div>

            <!-- Activity Log -->
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                <h3 style="margin-bottom: 15px; color: #333;">
                    <i class="fas fa-history"></i> Riwayat Aktivitas
                </h3>
                
                <?php if (empty($logs)): ?>
                    <p style="color: #666; text-align: center; padding: 20px;">Belum ada aktivitas</p>
                <?php else: ?>
                    <div style="max-height: 400px; overflow-y: auto;">
                        <?php foreach ($logs as $log): ?>
                        <div style="border-left: 3px solid #ff6b6b; padding-left: 15px; margin-bottom: 15px;">
                            <div style="font-weight: 500; color: #333;">
                                <?= htmlspecialchars($log['action']) ?>
                            </div>
                            <?php if ($log['message']): ?>
                            <div style="color: #666; font-size: 14px; margin-top: 5px;">
                                <?= htmlspecialchars($log['message']) ?>
                            </div>
                            <?php endif; ?>
                            <div style="color: #999; font-size: 12px; margin-top: 5px;">
                                <?= date('d/m/Y H:i', strtotime($log['created_at'])) ?>
                                <?php if ($log['user_name']): ?>
                                    - <?= htmlspecialchars($log['user_name']) ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

    <?php else: ?>
        <!-- Tickets List View -->
        <?php if (empty($tickets)): ?>
            <div style="text-align: center; padding: 40px; color: #666;">
                <i class="fas fa-ticket-alt" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.3;"></i>
                <p>Belum ada tiket yang dibuat</p>
                <a href="ticket.php" class="btn btn-primary" style="margin-top: 15px;">Buat Tiket Pertama</a>
            </div>
        <?php else: ?>
            <div style="display: grid; gap: 15px;">
                <?php foreach ($tickets as $ticket): ?>
                <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); display: flex; justify-content: space-between; align-items: center;">
                    <div style="flex: 1;">
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 10px;">
                            <h4 style="margin: 0; color: #333;">
                                Tiket #<?= $ticket['id'] ?> - <?= htmlspecialchars($ticket['jenis_device']) ?>
                            </h4>
                            <span class="status-badge <?= $ticket['badge_class'] ?>">
                                <?= htmlspecialchars($ticket['status']) ?>
                            </span>
                        </div>
                        
                        <div style="color: #666; font-size: 14px; margin-bottom: 5px;">
                            <i class="fas fa-map-marker-alt"></i> <?= htmlspecialchars($ticket['lokasi']) ?>
                            <span style="margin-left: 15px;">
                                <i class="fas fa-calendar"></i> <?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?>
                            </span>
                        </div>
                        
                        <div style="color: #666; font-size: 14px;">
                            <?= htmlspecialchars(substr($ticket['keluhan'], 0, 100)) ?><?= strlen($ticket['keluhan']) > 100 ? '...' : '' ?>
                        </div>
                    </div>
                    
                    <div>
                        <a href="status.php?id=<?= $ticket['id'] ?>" class="btn btn-primary">
                            <i class="fas fa-eye"></i> Detail
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="data.php" class="btn btn-secondary">Lihat Semua Tiket</a>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<script>
setInterval(function() {
    if (window.location.search.includes('id=')) {
        window.location.reload();
    }
}, 30000);
</script>
<?php require_once '../includes/footer_end.php'; ?>