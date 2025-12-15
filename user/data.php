<?php
$pageTitle = 'Data Tiket';
require_once '../includes/init.php';
require_once '../includes/header_start.php';

requireLogin();
if (isAdmin()) {
    header('Location: ../admin/index.php');
    exit();
}

$userId = $_SESSION['user_id'];

$search = $_GET['search'] ?? '';
$filter_device = $_GET['filter_device'] ?? '';
$filter_lokasi = $_GET['filter_lokasi'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
$filter_bulan = $_GET['filter_bulan'] ?? '';
$filter_tahun = $_GET['filter_tahun'] ?? '';

$whereConditions = ["t.user_id = ?"];
$params = [$userId];

if (!empty($search)) {
    $whereConditions[] = "(t.keluhan LIKE ? OR t.id LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (!empty($filter_device)) {
    $whereConditions[] = "t.jenis_device = ?";
    $params[] = $filter_device;
}

if (!empty($filter_lokasi)) {
    $whereConditions[] = "t.lokasi = ?";
    $params[] = $filter_lokasi;
}

if (!empty($filter_status)) {
    $whereConditions[] = "t.status = ?";
    $params[] = $filter_status;
}

if (!empty($filter_bulan)) {
    $whereConditions[] = "MONTH(t.created_at) = ?";
    $params[] = $filter_bulan;
}

if (!empty($filter_tahun)) {
    $whereConditions[] = "YEAR(t.created_at) = ?";
    $params[] = $filter_tahun;
}

$whereClause = implode(' AND ', $whereConditions);

try {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status LIKE 'Done%' THEN 1 ELSE 0 END) as selesai,
            SUM(CASE WHEN status NOT LIKE 'Done%' THEN 1 ELSE 0 END) as belum_selesai,
            SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
            SUM(CASE WHEN status = 'Rejected' THEN 1 ELSE 0 END) as rejected
        FROM tickets 
        WHERE user_id = ?
    ");
    $stmt->execute([$userId]);
    $stats = $stmt->fetch();

    if (!isset($stats['menunggu_approval'])) {
        $stats['menunggu_approval'] = $stats['pending'] ?? 0;
    }
    if (!isset($stats['rejected'])) {
        $stats['rejected'] = 0;
    }

    $stmt = $pdo->prepare("
        SELECT t.*, 
               CASE 
                   WHEN t.status = 'Pending' THEN 'warning'
                   WHEN t.status IN ('OnProgressAdmin', 'OnProgressIT') THEN 'primary'
                   WHEN t.status IN ('DoneAdmin', 'DoneIT') THEN 'success'
                   ELSE 'secondary'
               END as badge_class
        FROM tickets t 
        WHERE $whereClause
        ORDER BY t.created_at DESC
    ");
    $stmt->execute($params);
    $tickets = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Terjadi kesalahan saat mengambil data tiket.';
}
?>

<div class="page-header">
    <h1 class="page-title">Data Ticket (<?= htmlspecialchars($_SESSION['nama_lengkap']) ?>)</h1>
    <div class="breadcrumb">Riwayat dan data lengkap tiket Anda</div>
</div>

<div class="content-area">
    <?php if (isset($error)): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Statistics Cards -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; margin-bottom: 30px;">
        <div class="stats-card" style="border-top-color: #ff6b6b;">
            <div class="stats-number"><?= $stats['total'] ?></div>
            <div class="stats-label">Total Tiket</div>
        </div>
        <div class="stats-card" style="border-top-color: #28a745;">
            <div class="stats-number"><?= $stats['selesai'] ?></div>
            <div class="stats-label">Done</div>
        </div>
        <div class="stats-card" style="border-top-color: #ffc107;">
            <div class="stats-number"><?= $stats['belum_selesai'] ?></div>
            <div class="stats-label">Belum Selesai</div>
        </div>
        <div class="stats-card" style="border-top-color: #17a2b8;">
            <div class="stats-number"><?= $stats['menunggu_approval'] ?></div>
            <div class="stats-label">Pending</div>
        </div>
    </div>

    <!-- Search and Filter Form -->
    <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px;">
        <form method="GET" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 15px; align-items: end;">
            <div class="form-group" style="margin-bottom: 0;">
                <label>Jenis Device</label>
                <select name="filter_device">
                    <option value="">Semua Device</option>
                    <option value="PC" <?= $filter_device === 'PC' ? 'selected' : '' ?>>PC</option>
                    <option value="Mini PC" <?= $filter_device === 'Mini PC' ? 'selected' : '' ?>>Mini PC</option>
                    <option value="Laptop" <?= $filter_device === 'Laptop' ? 'selected' : '' ?>>Laptop</option>
                    <option value="Monitor" <?= $filter_device === 'Monitor' ? 'selected' : '' ?>>Monitor</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label>Lokasi</label>
                <select name="filter_lokasi">
                    <option value="">Semua Lokasi</option>
                    <option value="Office" <?= $filter_lokasi === 'Office' ? 'selected' : '' ?>>Office</option>
                    <option value="Gudang" <?= $filter_lokasi === 'Gudang' ? 'selected' : '' ?>>Gudang</option>
                    <option value="Workshop" <?= $filter_lokasi === 'Workshop' ? 'selected' : '' ?>>Workshop</option>
                    <option value="Lainnya" <?= $filter_lokasi === 'Lainnya' ? 'selected' : '' ?>>Lainnya</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label>Status</label>
                <select name="filter_status">
                    <option value="">Semua Status</option>
                    <option value="Menunggu Approval" <?= $filter_status === 'Menunggu Approval' ? 'selected' : '' ?>>Menunggu Approval</option>
                    <option value="Approved" <?= $filter_status === 'Approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="On Progress" <?= $filter_status === 'On Progress' ? 'selected' : '' ?>>On Progress</option>
                    <option value="Done" <?= $filter_status === 'Done' ? 'selected' : '' ?>>Done</option>
                    <option value="Rejected" <?= $filter_status === 'Rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label>Bulan</label>
                <select name="filter_bulan">
                    <option value="">Semua Bulan</option>
                    <?php for ($i = 1; $i <= 12; $i++): ?>
                        <option value="<?= $i ?>" <?= $filter_bulan == $i ? 'selected' : '' ?>>
                            <?= date('F', mktime(0, 0, 0, $i, 1)) ?>
                        </option>
                    <?php endfor; ?>
                </select>
            </div>

            <div class="form-group" style="margin-bottom: 0;">
                <label>Tahun</label>
                <select name="filter_tahun">
                    <option value="">Semua Tahun</option>
                    <?php for ($year = date('Y'); $year >= 2020; $year--): ?>
                        <option value="<?= $year ?>" <?= $filter_tahun == $year ? 'selected' : '' ?>><?= $year ?></option>
                    <?php endfor; ?>
                </select>
            </div>

            <div>
                <button type="submit" class="btn btn-primary">Cari</button>
                <a href="data.php" class="btn btn-secondary">Hapus</a>
            </div>
        </form>
    </div>

    <!-- Tickets Table -->
    <?php if (empty($tickets)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <i class="fas fa-search" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.3;"></i>
            <p>Tidak ada tiket yang ditemukan</p>
            <a href="ticket.php" class="btn btn-primary" style="margin-top: 15px;">Buat Tiket Baru</a>
        </div>
    <?php else: ?>
        <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h3 style="margin: 0;">Daftar Tiket</h3>
            </div>

            <div style="overflow-x: auto;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>No</th>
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
                        <?php $no = 1; foreach ($tickets as $ticket): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><?= htmlspecialchars($ticket['jenis_device']) ?></td>
                                <td style="max-width: 250px;">
                                    <div style="overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?= htmlspecialchars($ticket['keluhan']) ?>
                                    </div>
                                    <?php if (strlen($ticket['keluhan']) > 50): ?>
                                        <button onclick="showFullText(this)" class="btn btn-secondary" style="padding: 2px 8px; font-size: 12px; margin-top: 5px;">
                                            Lihat Selengkapnya
                                        </button>
                                        <div style="display: none; background: #f8f9fa; padding: 10px; border-radius: 5px; margin-top: 5px;">
                                            <?= nl2br(htmlspecialchars($ticket['keluhan'])) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><?= htmlspecialchars($ticket['lokasi']) ?></td>
                                <td><?= htmlspecialchars($ticket['difficulty']) ?></td>
                                <td>
                                    <span class="status-badge <?= $ticket['badge_class'] ?>">
                                        <?= htmlspecialchars($ticket['status']) ?>
                                    </span>
                                </td>
                                <td><?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></td>
                                <td>
                                    <?= $ticket['updated_at'] ? date('d/m/Y H:i', strtotime($ticket['updated_at'])) : '-' ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
    function showFullText(button) {
        const fullTextDiv = button.nextElementSibling;
        if (fullTextDiv.style.display === 'none' || fullTextDiv.style.display === '') {
            fullTextDiv.style.display = 'block';
            button.textContent = 'Sembunyikan';
        } else {
            fullTextDiv.style.display = 'none';
            button.textContent = 'Lihat Selengkapnya';
        }
    }
</script>
<?php require_once '../includes/footer_end.php'; ?>
