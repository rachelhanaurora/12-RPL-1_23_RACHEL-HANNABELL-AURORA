<?php
require_once '../includes/init.php';
requireSupport();

$ticketId = (int)($_GET['id'] ?? 0);

if ($ticketId <= 0) {
    header('Location: tickets.php');
    exit();
}

$stmt = $pdo->prepare("
    SELECT t.*, u.nama_lengkap as user_name, u.email, u.divisi, u.nik
    FROM tickets t
    JOIN users u ON t.user_id = u.id
    WHERE t.id = ?
");
$stmt->execute([$ticketId]);
$ticket = $stmt->fetch();

if (!$ticket) {
    $_SESSION['error'] = 'Tiket tidak ditemukan';
    header('Location: tickets.php');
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

$pageTitle = 'Detail Tiket #' . $ticket['id'];
require_once '../includes/header_start.php';
?>

<div class="page-header">
    <div style="display: flex; justify-content: space-between; align-items: center; gap: 10px; flex-wrap: wrap;">
        <h1 class="page-title">Detail Tiket #<?php echo $ticket['id']; ?></h1>
        <div>
            <a href="tickets.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali
            </a>
        </div>
    </div>
</div>

<div class="content-area">

    <?php if (isset($_SESSION['success'])): ?>
        <div class="alert alert-success">
            <?php
            echo $_SESSION['success'];
            unset($_SESSION['success']);
            ?>
        </div>
    <?php endif; ?>

    <?php if (isset($_SESSION['error'])): ?>
        <div class="alert alert-error">
            <?php
            echo $_SESSION['error'];
            unset($_SESSION['error']);
            ?>
        </div>
    <?php endif; ?>

    <div style="display: flex; flex-wrap: wrap; gap: 20px; align-items: flex-start;">
        <div style="flex: 2 1 380px;">
            <div style="background: #fff; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); margin-bottom: 20px;">
                <div style="padding: 15px 20px; border-bottom: 1px solid #eee; display:flex; justify-content:space-between; align-items:center;">
                    <h3 style="margin:0;">Informasi Tiket</h3>
                    <span class="status-badge <?php
                                                if (strpos($ticket['status'], 'Pending') === 0) {
                                                    echo 'status-waiting';
                                                } elseif (strpos($ticket['status'], 'On Progress - handle by IT Support') === 0) {
                                                    echo 'status-progress';
                                                } elseif (strpos($ticket['status'], 'Done - handle by IT Support') === 0 || strpos($ticket['status'], 'Done - handle by admin') === 0) {
                                                    echo 'status-done';
                                                } else {
                                                    echo 'status-approved';
                                                }
                                                ?>">
                        <?php echo $ticket['status']; ?>
                    </span>
                </div>
                <div style="padding: 20px;">
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Jenis Device</div>
                        <div class="col-md-8"><?php echo htmlspecialchars($ticket['jenis_device']); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Lokasi</div>
                        <div class="col-md-8"><?php echo htmlspecialchars($ticket['lokasi']); ?></div>
                    </div>
                    <div class="row mb-3">
                        <div class="col-md-4 fw-bold">Keluhan</div>
                        <div class="col-md-8"><?php echo nl2br(htmlspecialchars($ticket['keluhan'])); ?></div>
                    </div>
                    <?php if (!empty($ticket['admin_notif'])): ?>
                        <div class="row mb-3">
                            <div class="col-md-4 fw-bold">Catatan Admin</div>
                            <div class="col-md-8"><?php echo nl2br(htmlspecialchars($ticket['admin_notif'])); ?></div>
                        </div>
                    <?php endif; ?>
                    <div class="row">
                        <div class="col-md-4 fw-bold">Dibuat Pada</div>
                        <div class="col-md-8">
                            <?php echo date('d M Y H:i', strtotime($ticket['created_at'])); ?>
                            <small class="text-muted">(<?php echo time_elapsed_string($ticket['created_at']); ?>)</small>
                        </div>
                    </div>
                    <?php if ($ticket['updated_at'] !== $ticket['created_at']): ?>
                        <div class="row mt-2">
                            <div class="col-md-4 fw-bold">Diperbarui</div>
                            <div class="col-md-8">
                                <?php echo date('d M Y H:i', strtotime($ticket['updated_at'])); ?>
                                <small class="text-muted">(<?php echo time_elapsed_string($ticket['updated_at']); ?>)</small>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div style="background: #fff; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05);">
            <div style="padding: 15px 20px; border-bottom: 1px solid #eee;">
                <h3 style="margin:0;">Riwayat Aktivitas</h3>
            </div>
            <div style="max-height: 320px; overflow-y: auto;">
                <?php if (count($logs) > 0): ?>
                    <?php foreach ($logs as $log): ?>
                        <div style="padding: 12px 20px; border-bottom: 1px solid #f1f1f1;">
                            <div style="display:flex; justify-content:space-between; align-items:center;">
                                <strong><?php echo htmlspecialchars($log['action']); ?></strong>
                                <small style="color:#888;">
                                    <?php echo time_elapsed_string($log['created_at']); ?>
                                </small>
                            </div>
                            <?php if (!empty($log['message'])): ?>
                                <p style="margin:6px 0; color:#555;"><?php echo nl2br(htmlspecialchars($log['message'])); ?></p>
                            <?php endif; ?>
                            <small style="color:#888;">
                                Oleh: <?php echo $log['user_name'] ?? 'Sistem'; ?>
                            </small>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div style="text-align:center; padding:20px; color:#777;">
                        Belum ada aktivitas.
                    </div>
                <?php endif; ?>
            </div>

            <div style="flex: 1 1 260px;">
                <div style="background:#fff; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05); margin-bottom:20px;">
                    <div style="padding:15px 20px; border-bottom:1px solid #eee;">
                        <h3 style="margin:0;">Informasi Pemohon</h3>
                    </div>
                    <div style="padding:20px;">
                        <div style="display:flex; align-items:center; margin-bottom:15px;">
                            <div style="width:46px; height:46px; border-radius:50%; background:#ff6b6b; color:#fff; display:flex; align-items:center; justify-content:center; font-weight:bold; margin-right:10px;">
                                <?php echo strtoupper(substr($ticket['user_name'], 0, 1)); ?>
                            </div>
                            <div>
                                <div style="font-weight:600;"><?php echo htmlspecialchars($ticket['user_name']); ?></div>
                                <div style="color:#777; font-size:14px;"><?php echo htmlspecialchars($ticket['divisi']); ?></div>
                            </div>
                        </div>
                        <div style="font-size:14px; color:#555; margin-bottom:6px;">
                            <i class="fas fa-id-card" style="margin-right:6px; color:#888;"></i><?php echo $ticket['nik']; ?>
                        </div>
                        <div style="font-size:14px; color:#555;">
                            <i class="fas fa-envelope" style="margin-right:6px; color:#888;"></i>
                            <a href="mailto:<?php echo htmlspecialchars($ticket['email']); ?>">
                                <?php echo htmlspecialchars($ticket['email']); ?>
                            </a>
                        </div>
                    </div>
                </div>

                <div style="background:#fff; border-radius:10px; box-shadow:0 2px 10px rgba(0,0,0,0.05);">
                    <div style="padding:15px 20px; border-bottom:1px solid #eee;">
                        <h3 style="margin:0;">Status Tiket</h3>
                    </div>
                    <div style="padding:15px 20px; font-size:14px; color:#555;">
                        <ul style="list-style:none; padding:0; margin:0;">
                            <li style="margin-bottom:10px;">
                                <strong>Dibuat:</strong><br>
                                <?php echo date('d M Y, H:i', strtotime($ticket['created_at'])); ?>
                            </li>
                            <li style="margin-bottom:10px;">
                                <strong>Diperbarui:</strong><br>
                                <?php echo date('d M Y, H:i', strtotime($ticket['updated_at'])); ?>
                            </li>
                            <li>
                                <strong>Status Saat Ini:</strong><br>
                                <?php echo $ticket['status']; ?>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal sederhana tanpa Bootstrap JS -->
    <div id="updateStatusModal" style="display:none; position:fixed; inset:0; background:rgba(0,0,0,0.5); z-index:1000;">
        <div style="max-width:480px; margin:60px auto; background:#fff; border-radius:10px; padding:20px; box-shadow:0 10px 30px rgba(0,0,0,0.3);">
            <form id="updateStatusForm" method="post" action="update_ticket_status.php">
                <h3 style="margin-top:0; margin-bottom:15px;">
                    <?php echo $ticket['status'] === 'Approved' ? 'Proses Tiket' : 'Tandai Tiket Selesai'; ?>
                </h3>
                <input type="hidden" name="ticket_id" value="<?php echo $ticket['id']; ?>">
                <input type="hidden" name="current_status" value="<?php echo $ticket['status']; ?>">

                <div class="form-group">
                    <label for="status">Status Baru</label>
                    <select id="status" name="new_status" required>
                        <option value="">Pilih Status</option>
                        <?php if (strpos($ticket['status'], 'On Progress - handle by IT Support') === 0): ?>
                            <option value="Done">Selesai</option>
                        <?php endif; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="adminNotes">Catatan</label>
                    <textarea id="adminNotes" name="admin_notes" rows="3" required></textarea>
                    <small style="color:#777;">Berikan catatan atau keterangan tentang pembaruan status ini.</small>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:15px;">
                    <button type="button" class="btn btn-secondary" onclick="document.getElementById('updateStatusModal').style.display='none'">Batal</button>
                    <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>

    <?php require_once '../includes/footer_end.php'; ?>

    <?php
    function time_elapsed_string($datetime, $full = false)
    {
        $now = new DateTime;
        $ago = new DateTime($datetime);
        $diff = $now->diff($ago);

        $w = floor($diff->d / 7);
        $d = $diff->d - ($w * 7);

        $string = array(
            'y' => 'tahun',
            'm' => 'bulan',
            'w' => 'minggu',
            'd' => 'hari',
            'h' => 'jam',
            'i' => 'menit',
            's' => 'detik',
        );
        $result = array();
        foreach ($string as $k => $v) {
            if ($k == 'w' && $w) {
                $result[] = $w . ' ' . $v;
            } elseif ($k == 'd' && $d) {
                $result[] = $d . ' ' . $v;
            } elseif ($k != 'w' && $k != 'd' && $diff->$k) {
                $result[] = $diff->$k . ' ' . $v;
            }
        }
        if (!$full) $result = array_slice($result, 0, 1);
        return $result ? implode(', ', $result) . ' yang lalu' : 'baru saja';
    }