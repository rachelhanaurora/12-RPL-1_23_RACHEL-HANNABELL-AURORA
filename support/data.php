<?php
require_once '../includes/init.php';
requireSupport();

$pageTitle = 'Data Tiket IT Support';
$itSupportId = $_SESSION['user_id'];
$filter_device = $_GET['filter_device'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
$filter_bulan = $_GET['filter_bulan'] ?? '';
$filter_tahun = $_GET['filter_tahun'] ?? '';
$search = $_GET['search'] ?? '';

$where = ["t.assigned_to = ?"];
$params = [$itSupportId];
if ($filter_device) {
    $where[] = "t.jenis_device = ?";
    $params[] = $filter_device;
}
if ($filter_status) {
    $where[] = "t.status = ?";  
    $params[] = $filter_status;
}
if ($filter_bulan) {
    $where[] = "MONTH(t.created_at) = ?";
    $params[] = $filter_bulan;
}
if ($filter_tahun) {
    $where[] = "YEAR(t.created_at) = ?";
    $params[] = $filter_tahun;
}
if ($search) {
    $where[] = "(t.keluhan LIKE ? OR u.nama_lengkap LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}
$whereClause = implode(' AND ', $where);

$sql = "SELECT t.*, u.nama_lengkap, u.divisi FROM tickets t JOIN users u ON t.user_id = u.id WHERE $whereClause ORDER BY t.created_at DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();
?>
<?php require_once '../includes/header_start.php'; ?>

<div class="page-header">
    <h1 class="page-title">Data Tiket IT Support</h1>
    <div class="breadcrumb">
        Riwayat semua tiket yang pernah ditangani
    </div>
</div>

<div class="content-area">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <form method="get" style="flex: 1; margin-right: 15px;">
            <div style="display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 10px; align-items: end;">
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_device">Jenis Device</label>
                    <select id="filter_device" name="filter_device" class="form-control">
                        <option value="">Semua Device</option>
                        <option value="Monitor" <?= $filter_device === 'Monitor' ? 'selected' : '' ?>>Monitor</option>
                        <option value="Mini PC" <?= $filter_device === 'Mini PC' ? 'selected' : '' ?>>Mini PC</option>
                        <option value="Laptop" <?= $filter_device === 'Laptop' ? 'selected' : '' ?>>Laptop</option>
                        <option value="Printer" <?= $filter_device === 'Printer' ? 'selected' : '' ?>>Printer</option>
                        <option value="PC" <?= $filter_device === 'PC' ? 'selected' : '' ?>>PC</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_status">Status</label>
                    <select id="filter_status" name="filter_status" class="form-control">
                        <option value="">Semua Status</option>
                        <option value="Pending" <?= $filter_status === 'Pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="On Progress - handle by IT Support" <?= $filter_status === 'On Progress - handle by IT Support' ? 'selected' : '' ?>>On Progress IT Support</option>
                        <option value="Done - handle by IT Support" <?= $filter_status === 'Done - handle by IT Support' ? 'selected' : '' ?>>Done IT Support</option>
                        <option value="Done - handle by admin" <?= $filter_status === 'Done - handle by admin' ? 'selected' : '' ?>>Done Admin</option>
                    </select>
                </div>
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_bulan">Bulan</label>
                    <select id="filter_bulan" name="filter_bulan" class="form-control">
                        <option value="">Semua Bulan</option>
                        <?php for ($m = 1; $m <= 12; $m++): ?>
                            <option value="<?= $m ?>" <?= $filter_bulan == $m ? 'selected' : '' ?>><?= date('F', mktime(0, 0, 0, $m, 1)) ?></option>
                        <?php endfor; ?>
                    </select>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button class="btn btn-primary" type="submit" style="flex: 1;"></i> Cari</button>
                    <a href="data.php" class="btn btn-secondary" style="flex: 1; text-align: center;">Hapus</a>
                </div>
            </div>
        </form>
        <a href="report.php" class="btn btn-success" target="_blank" style="margin-left: 15px;">
            <i class="fas fa-file-pdf"></i> Generate PDF
        </a>
    </div>

    <div style="overflow-x:auto;">
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Device</th>
                    <th>Keluhan</th>
                    <th>Lokasi</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Completed</th>
                </tr>
            </thead>
            <tbody>
                <?php if (count($tickets) > 0): ?>
                    <?php $no = 1;
                    foreach ($tickets as $t): ?>
                        <tr>
                            <td><?= $no++ ?></td>
                            <td><?= htmlspecialchars($t['nama_lengkap']) ?> (<?= htmlspecialchars($t['divisi']) ?>)</td>
                            <td><?= htmlspecialchars($t['jenis_device']) ?></td>
                            <td><?= htmlspecialchars($t['keluhan']) ?></td>
                            <td><?= htmlspecialchars($t['lokasi']) ?></td>
                            <td>
                                <span class="status-badge <?php
                                                            if (strpos($t['status'], 'On Progress') === 0) {
                                                                echo 'status-progress';
                                                            } elseif (strpos($t['status'], 'Done') === 0) {
                                                                echo 'status-done';
                                                            } else {
                                                                echo 'status-waiting';
                                                            }
                                                            ?>">
                                    <?= htmlspecialchars($t['status']) ?>
                                </span>
                            </td>
                            <td><?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($ticket['done_at'])) ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 20px; color: #666;">
                            Tidak ada data tiket yang ditemukan.
                        </td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require_once '../includes/footer_end.php'; ?>