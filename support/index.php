<?php
require_once '../includes/init.php';
$pageTitle = 'Dashboard IT Support';
require_once '../includes/header_start.php';

if (!isSupport()) {
    header('Location: ../login.php');
    exit();
}

$itSupportId = $_SESSION['user_id'];
$itSupportName = $_SESSION['nama_lengkap'];

$error = '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['success']);

try {
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ?");
    $stmt->execute([$itSupportId]);
    $totalAssigned = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status LIKE 'Done - handle by IT Support%'");
    $stmt->execute([$itSupportId]);
    $totalDone = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status LIKE 'On Progress - handle by IT Support%'");
    $stmt->execute([$itSupportId]);
    $totalProgress = $stmt->fetchColumn();

    $stmt = $pdo->prepare("SELECT COUNT(*) FROM tickets WHERE assigned_to = ? AND status = 'Pending'");
    $stmt->execute([$itSupportId]);
    $totalPending = $stmt->fetchColumn();

    $stmt = $pdo->prepare("
        SELECT t.*, u.nama_lengkap, u.divisi,
               CASE 
                   WHEN t.status LIKE 'On Progress - handle by IT Support%' THEN 'status-progress'
                   WHEN t.status LIKE 'Done - handle by IT Support%' THEN 'status-done'
                   WHEN t.status = 'Pending' THEN 'status-waiting'
                   ELSE 'status-waiting'
               END as badge_class
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.assigned_to = ?
        ORDER BY t.created_at DESC 
        LIMIT 10
    ");
    $stmt->execute([$itSupportId]);
    $recentTickets = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT jenis_device, COUNT(*) as count 
        FROM tickets 
        WHERE assigned_to = ?
        GROUP BY jenis_device 
        ORDER BY count DESC
    ");
    $stmt->execute([$itSupportId]);
    $deviceStats = $stmt->fetchAll();

    $stmt = $pdo->prepare("
        SELECT lokasi, COUNT(*) as count 
        FROM tickets 
        WHERE assigned_to = ?
        GROUP BY lokasi 
        ORDER BY count DESC
    ");
    $stmt->execute([$itSupportId]);
    $locationStats = $stmt->fetchAll();

    $completionRate = $totalAssigned > 0 ? round(($totalDone / $totalAssigned) * 100, 1) : 0;

    $pendingRate = $totalAssigned > 0 ? round(($totalPending / $totalAssigned) * 100, 1) : 0;
} catch (PDOException $e) {
    $error = 'Gagal mengambil statistik: ' . $e->getMessage();
}
?>

<div class="page-header">
    <h1 class="page-title">Dashboard IT Support (<?= htmlspecialchars($_SESSION['nama_lengkap']) ?>)</h1>
</div>

<div class="content-area">
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Main Statistics -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div class="stats-card" style="border-top-color: #ff6b6b;">
            <div class="stats-number"><?= $totalAssigned ?></div>
            <div class="stats-label">Total Tiket Ditugaskan</div>
        </div>
        <div class="stats-card" style="border-top-color: #17a2b8;">
            <div class="stats-number"><?= $totalProgress ?></div>
            <div class="stats-label">On Progress</div>
        </div>
        <div class="stats-card" style="border-top-color: #28a745;">
            <div class="stats-number"><?= $totalDone ?></div>
            <div class="stats-label">Selesai</div>
        </div>
        <div class="stats-card" style="border-top-color: #ffc107;">
            <div class="stats-number"><?= $totalPending ?></div>
            <div class="stats-label">Pending</div>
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
                <?= $totalDone ?> dari <?= $totalAssigned ?> tiket telah diselesaikan
            </p>
        </div>

        <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 15px; color: #333;">Tiket On Progress</h3>
            <div style="background: #f0f0f0; border-radius: 10px; padding: 3px;">
                <div style="background: #17a2b8; height: 20px; border-radius: 7px; width: <?= $totalAssigned > 0 ? round(($totalProgress / $totalAssigned) * 100, 1) : 0 ?>%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                    <?= $totalAssigned > 0 ? round(($totalProgress / $totalAssigned) * 100, 1) : 0 ?>%
                </div>
            </div>
            <p style="margin-top: 10px; color: #666; font-size: 14px;">
                <?= $totalProgress ?> tiket sedang dalam proses
            </p>
        </div>
    </div>

    <!-- Quick Actions -->
    <div style="margin-bottom: 30px;">
        <h3 style="margin-bottom: 15px;">Aksi Cepat</h3>
        <div style="display: flex; gap: 15px; flex-wrap: wrap;">
            <a href="tickets.php" class="btn btn-primary">
                <i class="fas fa-inbox"></i>
                Kelola Tiket (<?= $totalProgress ?>)
            </a>
            <a href="data.php" class="btn btn-secondary">
                <i class="fas fa-database"></i> Data
            </a>
        </div>
    </div>

    <!-- Statistics Grid -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 30px;">
        <!-- Device Statistics -->
        <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 15px; color: #333;">Tiket per jenis device</h3>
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
            <h3 style="margin-bottom: 15px; color: #333;">Tiket per lokasi</h3>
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
                <p>Belum ada tiket yang ditugaskan</p>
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
                            <th>Status</th>
                            <th>Created</th>
                            <th>Completed</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $no = 1;
                        foreach ($recentTickets as $ticket): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($ticket['nama_lengkap']) ?></td>
                                <td><?= htmlspecialchars($ticket['divisi']) ?></td>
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
                                <td><?= date('d/m/Y H:i', strtotime($ticket['done_at'])) ?></td>
                                <td>
                                    <a href="view_ticket.php?id=<?= $ticket['id'] ?>" class="btn btn-secondary" style="padding: 5px 10px; font-size: 12px;">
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