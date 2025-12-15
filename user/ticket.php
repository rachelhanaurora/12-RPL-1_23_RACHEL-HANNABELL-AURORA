<?php
$pageTitle = 'Buat Tiket Baru';
require_once '../includes/init.php';
require_once '../includes/header_start.php';

requireLogin();
if (isAdmin()) {
    header('Location: ../admin/index.php');
    exit();
}

$success = '';
$error = '';
$latestTicket = null;
$canCreateTicket = true;

try {
    $stmt = $pdo->prepare("
        SELECT id, status, created_at 
        FROM tickets 
        WHERE user_id = ? 
        ORDER BY created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $latestTicket = $stmt->fetch();

    if ($latestTicket && !str_starts_with($latestTicket['status'], 'Done')) {
        $canCreateTicket = false;
    }
} catch (PDOException $e) {
    $error = 'Terjadi kesalahan saat memeriksa status tiket terakhir.';
    $canCreateTicket = false;
}

if ($_POST) {
    if (!$canCreateTicket) {
        $error = 'Anda masih memiliki tiket #' . ($latestTicket['id'] ?? '-') . ' dengan status '
            . ($latestTicket['status'] ?? '-') . '. Mohon tunggu hingga tiket tersebut selesai (Done) sebelum membuat tiket baru.';
    } else {
        $jenis_device = trim($_POST['jenis_device'] ?? '');
        $keluhan = trim($_POST['keluhan'] ?? '');
        $lokasi = trim($_POST['lokasi'] ?? '');

        if (empty($jenis_device) || empty($keluhan) || empty($lokasi)) {
            $error = 'Semua field harus diisi!';
        } else {
            try {
                $stmt = $pdo->prepare("
                    INSERT INTO tickets (user_id, jenis_device, keluhan, lokasi, status, created_at) 
                    VALUES (?, ?, ?, ?, 'Pending', NOW())
                ");
                $stmt->execute([$_SESSION['user_id'], $jenis_device, $keluhan, $lokasi]);

                $ticketId = $pdo->lastInsertId();

                $stmt = $pdo->prepare("
                    INSERT INTO logs (ticket_id, user_id, action, message, created_at) 
                    VALUES (?, ?, 'Ticket Created', 'User created new ticket', NOW())
                ");
                $stmt->execute([$ticketId, $_SESSION['user_id']]);

                $success = 'Tiket berhasil dibuat! ID Tiket: #' . $ticketId;

                $_POST = [];

                $latestTicket = [
                    'id' => $ticketId,
                    'status' => 'Pending'
                ];
                $canCreateTicket = false;
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan saat membuat tiket: ' . $e->getMessage();
            }
        }
    }
}
?>

<div class="page-header">
    <h1 class="page-title">Buat Tiket Perbaikan</h1>
    <div class="breadcrumb">Ajukan permintaan perbaikan</div>
</div>

<div class="content-area">
    <?php if ($success): ?>
        <div class="alert alert-success">
            <?= htmlspecialchars($success) ?>
            <div style="margin-top: 10px;">
                <a href="status.php" class="btn btn-primary" style="padding: 5px 15px; font-size: 14px;">
                    <i class="fas fa-search"></i> Cek Status Tiket
                </a>
                <a href="data.php" class="btn btn-secondary" style="padding: 5px 15px; font-size: 14px;">
                    <i class="fas fa-list"></i> Data
                </a>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <?php if (!$canCreateTicket && !$error): ?>
        <div class="alert alert-warning" style="background: #fff3cd; color: #856404; border-color: #ffeeba;">
            <strong>Perhatian!</strong> Anda masih memiliki tiket aktif
            <?php if ($latestTicket): ?>
                #<?= htmlspecialchars($latestTicket['id']) ?> dengan status <strong><?= htmlspecialchars($latestTicket['status']) ?></strong>.
            <?php else: ?>
                yang belum selesai.
            <?php endif; ?>
            Mohon tunggu hingga tiket tersebut berstatus <strong>Done</strong> sebelum membuat tiket baru.
            <div style="margin-top: 10px;">
                <a href="status.php<?= $latestTicket ? '?id=' . urlencode($latestTicket['id']) : '' ?>" class="btn btn-secondary" style="padding: 5px 15px; font-size: 13px;">
                    <i class="fas fa-eye"></i> Lihat Status Tiket
                </a>
            </div>
        </div>
    <?php endif; ?>

    <div style="max-width: 600px; margin: 0 auto;">
        <form method="POST" style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 20px; color: #333;">Form Permintaan Perbaikan</h3>
            <fieldset <?= !$canCreateTicket ? 'disabled' : '' ?>>
                <div class="form-group">
                    <label for="jenis_device">Jenis Device</label>
                    <select id="jenis_device" name="jenis_device" required>
                        <option value="">Pilih jenis device</option>
                        <option value="Monitor" <?= ($_POST['jenis_device'] ?? '') === 'Monitor' ? 'selected' : '' ?>>Monitor</option>
                        <option value="Mini PC" <?= ($_POST['jenis_device'] ?? '') === 'Mini PC' ? 'selected' : '' ?>>Mini PC</option>
                        <option value="Laptop" <?= ($_POST['jenis_device'] ?? '') === 'Laptop' ? 'selected' : '' ?>>Laptop</option>
                        <option value="Printer" <?= ($_POST['jenis_device'] ?? '') === 'Printer' ? 'selected' : '' ?>>Printer</option>
                        <option value="PC" <?= ($_POST['jenis_device'] ?? '') === 'PC' ? 'selected' : '' ?>>PC</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="keluhan">Keluhan</label>
                    <textarea id="keluhan" name="keluhan" rows="5" placeholder="Deskripsikan masalah yang Anda alami dengan detail..." required><?= htmlspecialchars($_POST['keluhan'] ?? '') ?></textarea>
                    <small style="color: #666; font-size: 12px;">Jelaskan masalah secara detail untuk membantu tindakan penyelesaian</small>
                </div>

                <div class="form-group">
                    <label for="lokasi">Lokasi</label>
                    <select id="lokasi" name="lokasi" required>
                        <option value="">Pilih lokasi</option>
                        <option value="Workshop" <?= ($_POST['lokasi'] ?? '') === 'Workshop' ? 'selected' : '' ?>>Workshop</option>
                        <option value="Warehouse" <?= ($_POST['lokasi'] ?? '') === 'Warehouse' ? 'selected' : '' ?>>Warehouse</option>
                        <option value="Office" <?= ($_POST['lokasi'] ?? '') === 'Office' ? 'selected' : '' ?>>Office</option>
                        <option value="Office" <?= ($_POST['lokasi'] ?? '') === 'Production' ? 'selected' : '' ?>>Production</option>
                    </select>
                </div>
            </fieldset>

            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" class="btn btn-primary" <?= !$canCreateTicket ? 'disabled style="opacity:0.6;cursor:not-allowed;"' : '' ?>>
                    <i class="fas fa-paper-plane"></i> Confirm
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <?php if (!$canCreateTicket): ?>
                    <p style="color:#dc3545;font-size:13px;margin-top:10px;">
                        Anda belum dapat membuat tiket baru sampai tiket aktif selesai.
                    </p>
                <?php endif; ?>
            </div>
        </form>

        <!-- Information Card -->
        <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin-top: 20px; border-left: 4px solid #ff6b6b;">
            <h4 style="color: #333; margin-bottom: 10px;">
                <i class="fas fa-info-circle"></i> Informasi Penting
            </h4>
            <ul style="color: #666; line-height: 1.6; padding-left: 20px;">
                <li>Tiket yang Anda buat akan masuk ke antrian untuk ditinjau oleh tim yang bertindak</li>
                <li>Gunakan fitur Tracking untuk memantau status tiket secara real-time</li>
            </ul>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const canCreate = <?= $canCreateTicket ? 'true' : 'false' ?>;
        const form = document.querySelector('form');
        const submitBtn = form.querySelector('button[type="submit"]');

        if (!canCreate) {
            submitBtn.disabled = true;
            return;
        }

        form.addEventListener('submit', function(e) {
            const jenisDevice = document.getElementById('jenis_device').value;
            const keluhan = document.getElementById('keluhan').value.trim();
            const lokasi = document.getElementById('lokasi').value;

            if (!jenisDevice || !keluhan || !lokasi) {
                e.preventDefault();
                alert('Semua field harus diisi!');
                return false;
            }

            if (keluhan.length < 10) {
                e.preventDefault();
                alert('Keluhan harus diisi minimal 10 karakter untuk deskripsi yang jelas.');
                return false;
            }

            submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Mengirim...';
            submitBtn.disabled = true;
        });
    });
</script>
<?php require_once '../includes/footer_end.php'; ?>
