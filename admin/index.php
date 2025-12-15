<?php
require_once '../includes/init.php';
$isSupport = isSupport();
$pageTitle = $isSupport ? 'Dashboard IT Support' : 'Dashboard Admin';
require_once '../includes/header_start.php';

requireAdminOrSupport();

$error = '';

try {
    $stmt = $pdo->query("
        SELECT 
            COUNT(*) as total_tickets,
            COUNT(DISTINCT user_id) as total_users,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status LIKE 'On Progress - handle by IT Support%' THEN 1 ELSE 0 END) as on_progress,
            SUM(CASE WHEN status = 'Done - handle by admin' THEN 1 ELSE 0 END) as done_admin,
            SUM(CASE WHEN status LIKE 'Done - handle by IT Support%' THEN 1 ELSE 0 END) as done_it
        FROM tickets
    ");
    $stats = $stmt->fetch();

    $stmt = $pdo->query("
        SELECT t.*, u.nama_lengkap, u.divisi,
               CASE 
                   WHEN t.status = 'Menunggu Approval' THEN 'warning'
                   WHEN t.status = 'Approved' THEN 'info'
                   WHEN t.status = 'On Progress' THEN 'primary'
                   WHEN t.status = 'Done' THEN 'success'
                   WHEN t.status = 'Rejected' THEN 'danger'
                   ELSE 'secondary'
               END as badge_class
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        ORDER BY t.created_at DESC 
        LIMIT 10
    ");
    $recentTickets = $stmt->fetchAll();

    $stmt = $pdo->query("
        SELECT jenis_device, COUNT(*) as count 
        FROM tickets 
        GROUP BY jenis_device 
        ORDER BY count DESC
    ");
    $deviceStats = $stmt->fetchAll();

    $stmt = $pdo->query("
        SELECT lokasi, COUNT(*) as count 
        FROM tickets 
        GROUP BY lokasi 
        ORDER BY count DESC
    ");
    $locationStats = $stmt->fetchAll();

    $stmt = $pdo->query("
        SELECT 
            MONTH(created_at) as month,
            COUNT(*) as count
        FROM tickets 
        WHERE YEAR(created_at) = YEAR(NOW())
        GROUP BY MONTH(created_at)
        ORDER BY month
    ");
    $monthlyStats = $stmt->fetchAll();

    if (!isset($stats['waiting_approval'])) {
        $stats['waiting_approval'] = $stats['pending'] ?? 0;
    }
    if (!isset($stats['waiting_support'])) {
        $stats['waiting_support'] = $stats['pending'] ?? 0;
    }
    if (!isset($stats['rejected'])) {
        $stats['rejected'] = 0;
    }

    $doneTotal = ($stats['done_admin'] ?? 0) + ($stats['done_it'] ?? 0);
    $completionRate = $stats['total_tickets'] > 0 ? round(($doneTotal / $stats['total_tickets']) * 100, 1) : 0;

    $pendingBase = $stats['pending'];
    $pendingRate = $stats['total_tickets'] > 0 ? round(($pendingBase / $stats['total_tickets']) * 100, 1) : 0;
} catch (PDOException $e) {
    $error = 'Terjadi kesalahan saat mengambil data dashboard.';
}
?>

<div class="page-header">
    <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
</div>

<div class="content-area">
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Main Statistics -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div class="stats-card" style="border-top-color: #ff6b6b;">
            <div class="stats-number"><?= $stats['total_tickets'] ?></div>
            <div class="stats-label">Total Tiket</div>
        </div>
        <?php if (!$isSupport): ?>
            <div class="stats-card" style="border-top-color: #6c757d;">
                <div class="stats-number"><?= $stats['total_users'] ?></div>
                <div class="stats-label">Total User</div>
            </div>
        <?php endif; ?>
        <div class="stats-card" style="border-top-color: #17a2b8;">
            <div class="stats-number">
                <?= $isSupport ? $stats['waiting_support'] : $stats['waiting_approval'] ?>
            </div>
            <div class="stats-label"><?= $isSupport ? 'Menunggu IT Support' : 'Pending' ?></div>
        </div>
        <div class="stats-card" style="border-top-color: #00b894;">
            <div class="stats-number"><?= $stats['on_progress'] ?></div>
            <div class="stats-label">On Progress</div>
        </div>
        <div class="stats-card" style="border-top-color: #28a745;">
            <div class="stats-number"><?= $stats['done_admin'] ?></div>
            <div class="stats-label">Handle by Admin</div>
        </div>
        <div class="stats-card" style="border-top-color: #dc3545;">
            <div class="stats-number"><?= $stats['done_it'] ?? 0 ?></div>
            <div class="stats-label">Handle by IT Support</div>
        </div>
    </div>

    <!-- Progress Indicators -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
        <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 15px; color: #333;">Tingkat Penyelesaian</h3>
            <div style="background: #f0f0f0; border-radius: 10px; padding: 3px;">
                <div style="background: #28a745; height: 20px; border-radius: 7px; width: <?= $completionRate ?>%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                    <?= $completionRate ?>%
                </div>
            </div>
            <p style="margin-top: 10px; color: #666; font-size: 14px;">
                <?= $stats['done_admin'] + $stats['done_it'] ?> dari <?= $stats['total_tickets'] ?> tiket telah diselesaikan
            </p>
        </div>

        <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 15px; color: #333;">
                <?= $isSupport ? 'Tiket Menunggu IT Support' : 'Tingkat Pending Tiket' ?>
            </h3>
            <div style="background: #f0f0f0; border-radius: 10px; padding: 3px;">
                <div style="background: #ffc107; height: 20px; border-radius: 7px; width: <?= $pendingRate ?>%; display: flex; align-items: center; justify-content: center; color: #212529; font-weight: bold;">
                    <?= $pendingRate ?>%
                </div>
            </div>
            <p style="margin-top: 10px; color: #666; font-size: 14px;">
                <?= $isSupport ? $stats['waiting_support'] . ' tiket menunggu penanganan IT Support' : $stats['waiting_approval'] . ' tiket menunggu approval' ?>
            </p>
        </div>
    </div>

    <!-- Quick Actions -->
    <div style="margin-bottom: 30px;">
        <h3 style="margin-bottom: 15px;">Aksi Cepat</h3>
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <a href="approval.php" class="btn btn-primary">
                <i class="fas fa-check-circle"></i>
                <?= $isSupport ? 'Tiket Menunggu IT Support (' . $stats['waiting_support'] . ')' : 'Kelola Tiket (' . $stats['waiting_approval'] . ')' ?>
            </a>
            <a href="data.php" class="btn btn-secondary">
                <i class="fas fa-database"></i> Kelola Data
            </a>
        </div>
    </div>

    <!-- Statistics Grid -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
        <!-- Device Statistics -->
        <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 15px; color: #333;">Tiket per Jenis Device</h3>
            <?php if (empty($deviceStats)): ?>
                <p style="color: #666; text-align: center;">Belum ada data</p>
            <?php else: ?>
                <?php foreach ($deviceStats as $device): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f0f0f0;">
                        <span><?= htmlspecialchars($device['jenis_device']) ?></span>
                        <span style="font-weight: bold; color: #ff6b6b;"><?= $device['count'] ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- Location Statistics -->
        <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 15px; color: #333;">Tiket per Lokasi</h3>
            <?php if (empty($locationStats)): ?>
                <p style="color: #666; text-align: center;">Belum ada data</p>
            <?php else: ?>
                <?php foreach ($locationStats as $location): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 8px 0; border-bottom: 1px solid #f0f0f0;">
                        <span><?= htmlspecialchars($location['lokasi']) ?></span>
                        <span style="font-weight: bold; color: #ff6b6b;"><?= $location['count'] ?></span>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Tickets -->
    <div>
        <h3 style="margin-bottom: 15px;">Tiket Terbaru</h3>
        <?php if (empty($recentTickets)): ?>
            <div style="text-align: center; padding: 40px; color: #666;">
                <i class="fas fa-ticket-alt" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.3;"></i>
                <p>Belum ada tiket yang dibuat</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama</th>
                            <th>Divisi</th>
                            <th>Jenis Device</th>
                            <th>Keluhan</th>
                            <th>Lokasi</th>
                            <th>Kesulitan</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th>Completed</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1; foreach ($recentTickets as $ticket): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($ticket['nama_lengkap']) ?></td>
                                <td><?= htmlspecialchars($ticket['divisi']) ?></td>
                                <td><?= htmlspecialchars($ticket['jenis_device']) ?></td>
                                <td style="max-width: 200px; overflow: hidden; text-overflow: ellipsis;">
                                    <?= htmlspecialchars(substr($ticket['keluhan'], 0, 50)) ?><?= strlen($ticket['keluhan']) > 50 ? '...' : '' ?>
                                </td>
                                <td><?= htmlspecialchars($ticket['lokasi']) ?></td>
                                <td><?= htmlspecialchars($ticket['difficulty']) ?></td>
                                <td>
                                    <span class="status-badge <?= $ticket['badge_class'] ?>">
                                        <?= htmlspecialchars($ticket['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></td>
                                <td><?= date('d/m/Y H:i', strtotime($ticket['done_at'])) ?></td>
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
