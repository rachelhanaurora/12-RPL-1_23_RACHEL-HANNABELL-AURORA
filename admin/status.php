<?php
require_once '../includes/init.php';
$pageTitle = 'Kelola Tiket';
requireAdmin();
require_once '../includes/header_start.php';

$success = '';
$error = '';

$filter_difficulty = $_GET['filter_difficulty'] ?? '';
$filter_status = $_GET['filter_status'] ?? '';
$filter_device = $_GET['filter_device'] ?? '';
$filter_search = $_GET['search'] ?? '';

$where = ["1=1"];
$params = [];
if ($filter_difficulty) {
    $where[] = "t.difficulty = ?";
    $params[] = $filter_difficulty;
}
if ($filter_status) {
    $where[] = "t.status = ?";
    $params[] = $filter_status;
}
if ($filter_device) {
    $where[] = "t.jenis_device = ?";
    $params[] = $filter_device;
}
if ($filter_search) {
    $where[] = "(t.keluhan LIKE ? OR u.nama_lengkap LIKE ?)";
    $params[] = "%$filter_search%";
    $params[] = "%$filter_search%";
}
$whereClause = implode(' AND ', $where);

$sql = "SELECT t.*, u.nama_lengkap, u.divisi FROM tickets t JOIN users u ON t.user_id = u.id WHERE $whereClause AND t.status = 'Pending' ORDER BY t.created_at ASC";
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$tickets = $stmt->fetchAll();

$staffStmt = $pdo->prepare("SELECT * FROM users WHERE role = 'it_support' AND id NOT IN (SELECT assigned_to FROM tickets WHERE status = 'On Progress - handle by IT Support')");
$staffStmt->execute();
$itSupportStaff = $staffStmt->fetchAll();

if ($_POST && isset($_POST['ticket_id'])) {
    $ticketId = (int)$_POST['ticket_id'];
    $difficulty = $_POST['difficulty'] ?? '';
    $action = $_POST['action'] ?? '';
    $adminNotif = trim($_POST['admin_notif'] ?? '');
    $assignStaff = (int)($_POST['assign_staff'] ?? 0);
    try {
        if ($difficulty === 'low' && $action === 'done') {
            $stmt = $pdo->prepare("UPDATE tickets SET status = ?, admin_notif = ?, done_by = 'admin', done_at = NOW() WHERE id = ?");
            $stmt->execute(['Done - handle by admin', $adminNotif, $ticketId]);
            $success = 'Tiket berhasil diselesaikan oleh admin.';
        } elseif ($difficulty === 'high' && $action === 'assign' && $assignStaff) {
            $stmt = $pdo->prepare("UPDATE tickets SET status = ?, assigned_to = ?, done_by = 'it_support', done_at = NULL WHERE id = ?");
            $staffNameStmt = $pdo->prepare("SELECT nama_lengkap FROM users WHERE id = ?");
            $staffNameStmt->execute([$assignStaff]);
            $staffName = $staffNameStmt->fetchColumn();
            $stmt->execute(["On Progress - handle by IT Support ($staffName)", $assignStaff, $ticketId]);
            $success = 'Tiket berhasil ditugaskan ke IT Support.';
        }
    } catch (PDOException $e) {
        $error = 'Gagal update tiket: ' . $e->getMessage();
    }
}
?>

<div class="page-header">
    <h1>Kelola Tiket</h1>
</div>
<div class="content-area">
    <?php if ($success): ?>
        <div class="alert alert-success"><?= $success ?></div>
    <?php endif; ?>
    <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
    <?php endif; ?>
    <form method="get" class="form-inline mb-3">
        <select name="filter_difficulty" class="form-control">
            <option value="">Tingkat Kesulitan</option>
            <option value="low" <?= $filter_difficulty == 'low' ? 'selected' : '' ?>>Low</option>
            <option value="high" <?= $filter_difficulty == 'high' ? 'selected' : '' ?>>High</option>
        </select>
        <select name="filter_status" class="form-control">
            <option value="">Status</option>
            <option value="Pending" <?= $filter_status == 'Pending' ? 'selected' : '' ?>>Pending</option>
            <option value="On Progress - handle by IT Support" <?= $filter_status == 'On Progress - handle by IT Support' ? 'selected' : '' ?>>On Progress IT Support</option>
            <option value="Done - handle by admin" <?= $filter_status == 'Done - handle by admin' ? 'selected' : '' ?>>Done by Admin</option>
        </select>
        <select name="filter_device" class="form-control">
            <option value="">Jenis Device</option>
            <option value="Monitor">Monitor</option>
            <option value="Mini PC">Mini PC</option>
            <option value="Laptop">Laptop</option>
            <option value="Printer">Printer</option>
            <option value="PC">PC</option>
        </select>
        <input type="text" name="search" class="form-control" placeholder="Cari keluhan/user" value="<?= htmlspecialchars($filter_search) ?>">
        <button type="submit" class="btn btn-primary">Filter</button>
    </form>
    <table class="table">
        <thead>
            <tr>
                <th>No</th>
                <th>User</th>
                <th>Device</th>
                <th>Keluhan</th>
                <th>Lokasi</th>
                <th>Tingkat Kesulitan</th>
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
                    <td>
                        <?php if ($t['difficulty'] == 'low'): ?>
                            <form method="post" style="display:inline-block;">
                                <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                                <input type="hidden" name="difficulty" value="low">
                                <input type="hidden" name="action" value="done">
                                <textarea name="admin_notif" class="form-control" placeholder="Penanganan untuk user" required></textarea>
                                <button type="submit" class="btn btn-success">Done</button>
                            </form>
                        <?php elseif ($t['difficulty'] == 'high'): ?>
                            <form method="post" style="display:inline-block;">
                                <input type="hidden" name="ticket_id" value="<?= $t['id'] ?>">
                                <input type="hidden" name="difficulty" value="high">
                                <input type="hidden" name="action" value="assign">
                                <select name="assign_staff" class="form-control" required>
                                    <option value="">Pilih IT Support</option>
                                    <?php foreach ($itSupportStaff as $staff): ?>
                                        <option value="<?= $staff['id'] ?>"><?= $staff['nama_lengkap'] ?></option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit" class="btn btn-primary">Assign ke IT Support</button>
                            </form>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require_once '../includes/footer_end.php'; ?>