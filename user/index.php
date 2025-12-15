<?php
$pageTitle = 'Dashboard User';
require_once '../includes/init.php';
require_once '../includes/header_start.php';

requireLogin();
if (isAdmin()) {
    header('Location: ../admin/index.php');
    exit();
}

$userId = $_SESSION['user_id'];

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) as total FROM tickets WHERE user_id = ?");
    $stmt->execute([$userId]);
    $totalTickets = $stmt->fetch()['total'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as pending FROM tickets WHERE user_id = ? AND status = 'Pending'");
    $stmt->execute([$userId]);
    $pendingTickets = $stmt->fetch()['pending'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as progress FROM tickets WHERE user_id = ? AND status IN ('OnProgressAdmin', 'OnProgressIT')");
    $stmt->execute([$userId]);
    $progressTickets = $stmt->fetch()['progress'];

    $stmt = $pdo->prepare("SELECT COUNT(*) as done FROM tickets WHERE user_id = ? AND status LIKE 'Done%'");
    $stmt->execute([$userId]);
    $doneTickets = $stmt->fetch()['done'];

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
        LIMIT 5
    ");
    $stmt->execute([$userId]);
    $recentTickets = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Terjadi kesalahan saat mengambil data.';
}
?>

<div class="page-header">
    <h1 class="page-title">Dashboard (<?= htmlspecialchars($_SESSION['nama_lengkap']) ?>)</h1>
</div>

<div class="content-area">
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Quick Actions -->
    <div style="margin-bottom: 30px;">
        <h3 style="margin-bottom: 15px;">Aksi Cepat</h3>
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <a href="ticket.php" class="btn btn-primary">
                <i class="fas fa-plus"></i> Buat Tiket Baru
            </a>
            <a href="status.php" class="btn btn-secondary">
                <i class="fas fa-search"></i> Cek Status Tiket
            </a>
            <a href="data.php" class="btn btn-secondary">
                <i class="fas fa-list"></i> Data
            </a>
            <a href="profile.php" class="btn btn-secondary">
                <i class="fas fa-user"></i> Profile
            </a>
        </div>
    </div>

    <!-- Recent Tickets -->
    <div>
        <h3 style="margin-bottom: 15px;">Tiket Terbaru</h3>
        <?php if (empty($recentTickets)): ?>
            <div style="text-align: center; padding: 40px; color: #666;">
                <i class="fas fa-ticket-alt" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.3;"></i>
                <p>Belum ada tiket yang dibuat</p>
                <a href="ticket.php" class="btn btn-primary" style="margin-top: 15px;">Buat Tiket Pertama</a>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Jenis Device</th>
                            <th>Keluhan</th>
                            <th>Lokasi</th>
                            <th>Status</th>
                            <th>Tanggal Dibuat</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($recentTickets as $ticket): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($ticket['jenis_device']) ?></td>
                                <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                    <?= htmlspecialchars(substr($ticket['keluhan'], 0, 50)) ?><?= strlen($ticket['keluhan']) > 50 ? '...' : '' ?>
                                </td>
                                <td><?= htmlspecialchars($ticket['lokasi']) ?></td>
                                <td>
                                    <span class="status-badge <?= $ticket['badge_class'] ?>">
                                        <?= htmlspecialchars($ticket['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></td>
                                <td>
                                    <a href="status.php?id=<?= $ticket['id'] ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">
                                        <i class="fas fa-eye"></i> Detail
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div style="text-align: center; margin-top: 15px;">
                <a href="data.php" class="btn btn-secondary">Lihat Semua Tiket</a>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require_once '../includes/footer_end.php'; ?>