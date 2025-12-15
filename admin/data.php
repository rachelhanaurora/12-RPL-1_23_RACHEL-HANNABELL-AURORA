<?php
$pageTitle = 'Kelola Data Tiket';
require_once '../includes/init.php';
require_once '../includes/header_start.php';

requireAdminOrSupport();

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    try {
        if ($action === 'delete' && isset($_POST['ticket_id'])) {
            $ticketId = (int)$_POST['ticket_id'];

            $pdo->beginTransaction();

            try {
                $stmt = $pdo->prepare("DELETE FROM logs WHERE ticket_id = ?");
                $stmt->execute([$ticketId]);

                $stmt = $pdo->prepare("DELETE FROM tickets WHERE id = ?");
                $stmt->execute([$ticketId]);

                if ($stmt->rowCount() > 0) {
                    $pdo->commit();
                    $success = 'Tiket berhasil dihapus!';

                    if (!headers_sent()) {
                        header('Location: ' . $_SERVER['PHP_SELF'] . '?success=' . urlencode($success));
                        exit();
                    }
                } else {
                    throw new Exception('Tiket tidak ditemukan');
                }
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
        }
    } catch (PDOException $e) {
        error_log('Database Error: ' . $e->getMessage());
        $error = 'Terjadi kesalahan saat memproses data tiket. Silakan coba lagi.';
    } catch (Exception $e) {
        error_log('Error: ' . $e->getMessage());
        $error = $e->getMessage();
    }
}

if (isset($_GET['success'])) {
    $success = $_GET['success'];
}

$filter_user = $_GET['filter_user'] ?? '';
$filter_divisi = $_GET['filter_divisi'] ?? '';
$filter_device = $_GET['filter_device'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
$filter_bulan = $_GET['filter_bulan'] ?? '';
$filter_tahun = $_GET['filter_tahun'] ?? '';
$search = $_GET['search'] ?? '';

$where = ["1=1"];
$params = [];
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

<div class="page-header">
    <h1 class="page-title">Kelola Data Tiket</h1>
    <div class="breadcrumb">
        Kelola dan monitor semua tiket
    </div>
</div>
<div class="content-area">
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
        <form method="get" style="flex: 1; margin-right: 15px;">
            <div style="display: grid; grid-template-columns: repeat(6, minmax(0, 1fr)); gap: 10px; align-items: end;">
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
                <div class="form-group" style="margin-bottom: 0;">
                    <label for="filter_tahun">Tahun</label>
                    <select id="filter_tahun" name="filter_tahun" class="form-control">
                        <option value="">Semua Tahun</option>
            <?php for ($y = date('Y'); $y >= date('Y') - 5; $y--): ?>
                            <option value="<?= $y ?>" <?= $filter_tahun == $y ? 'selected' : '' ?>><?= $y ?></option>
            <?php endfor; ?>
        </select>
                </div>
                <div style="display: flex; gap: 8px;">
                    <button class="btn btn-primary" type="submit" style="flex: 1;">Filter</button>
                    <a href="data.php" class="btn btn-secondary" style="flex: 1; text-align: center;">Reset</a>
                </div>
            </div>
    </form>
        <a href="report.php" class="btn btn-success" target="_blank" style="margin-left: 15px;">
            <i class="fas fa-file-pdf"></i> Generate PDF
        </a>
    </div>
    <table class="table">
        <thead>
            <tr>
                <th>No</th>
                <th>Nama</th>
                <th>Device</th>
                <th>Keluhan</th>
                <th>Lokasi</th>
                <th>Kesulitan</th>
                <th>Status</th>
                <th>Created</th>
                <th>Completed</th>
                <th>Aksi</th>
            </tr>
        </thead>
        <tbody>
            <?php $no = 1; foreach ($tickets as $t): ?>
                <tr>
                    <td><?= $no++ ?></td>
                    <td><?= $t['nama_lengkap'] ?> (<?= $t['divisi'] ?>)</td>
                    <td><?= $t['jenis_device'] ?></td>
                    <td><?= $t['keluhan'] ?></td>
                    <td><?= $t['lokasi'] ?></td>
                    <td><?= $t['difficulty'] ?></td>
                    <td><?= $t['status'] ?></td>
                    <td><?= $t['created_at'] ?></td>
                    <td><?= isset($t['done_at']) ? $t['done_at'] : '-' ?></td>
                    <td>
                        <form method="post" style="display:inline-block;">
                            <input type="hidden" name="action" value="delete">
                            <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Hapus tiket ini?')">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once '../includes/footer_end.php'; ?>
