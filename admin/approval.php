<?php
require_once '../includes/init.php';
require_once '../includes/header_start.php';

if (!isAdmin()) {
    header('Location: ../index.php');
    exit();
}

$pageTitle = 'Kelola Tiket';

$success = '';
$error = '';

if (isset($_SESSION['success'])) {
    $success = $_SESSION['success'];
    unset($_SESSION['success']);
}

if (isset($_SESSION['error'])) {
    $error = $_SESSION['error'];
    unset($_SESSION['error']);
}

try {
    $statusFilter = 'Pending';

    $stmt = $pdo->prepare("
        SELECT t.*, u.nama_lengkap, u.email, u.divisi, u.nik
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.status = ?
        ORDER BY t.created_at ASC
    ");
    $stmt->execute([$statusFilter]);
    $pendingTickets = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT COUNT(*) as count FROM tickets WHERE status = ?");
    $stmt->execute([$statusFilter]);
    $pendingCount = $stmt->fetch()['count'];

    $stmt = $pdo->prepare("
        SELECT u.id, u.nama_lengkap 
        FROM users u 
        WHERE u.role = 'it_support' 
        AND u.id NOT IN (
            SELECT DISTINCT assigned_to 
            FROM tickets 
            WHERE status LIKE 'On Progress - handle by IT Support%' 
            AND assigned_to IS NOT NULL
        )
        ORDER BY u.nama_lengkap
    ");
    $stmt->execute();
    $itSupports = $stmt->fetchAll();
} catch (PDOException $e) {
    $error = 'Terjadi kesalahan saat mengambil data tiket.';
}
?>

<div class="page-header">
    <h1 class="page-title"><?= htmlspecialchars($pageTitle) ?></h1>
    <div class="breadcrumb">
        Tinjau tiket pending dan tentukan penanganan
    </div>
</div>

<div class="content-area">
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <!-- Statistics -->
    <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 20px;">
        <div style="display: flex; justify-content: space-between; align-items: center;">
            <div>
                <h3 style="margin: 0; color: #333;">
                    Tiket yang perlu ditindak lanjuti
                </h3>
                <p style="margin: 5px 0 0 0; color: #666;">Total: <strong><?= $pendingCount ?></strong> tiket</p>
            </div>
            <?php if ($pendingCount > 0): ?>
            <div style="background: #fff3cd; color: #856404; padding: 10px 15px; border-radius: 5px; border-left: 4px solid #ffc107;">
                <i class="fas fa-exclamation-triangle"></i> 
                Ada <?= $pendingCount ?> tiket yang memerlukan perhatian Anda
            </div>
            <?php endif; ?>
        </div>
    </div>

    <?php if (empty($pendingTickets)): ?>
        <div style="text-align: center; padding: 40px; color: #666;">
            <i class="fas fa-check-circle" style="font-size: 3rem; margin-bottom: 15px; color: #28a745; opacity: 0.5;"></i>
            <p>Tidak ada tiket yang menunggu approval</p>
            <p style="font-size: 14px; margin-top: 10px;">Semua tiket telah diproses</p>
        </div>
    <?php else: ?>
        <div style="display: grid; gap: 20px;">
            <?php foreach ($pendingTickets as $ticket): ?>
            <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); border-left: 4px solid #ffc107;">
                <div style="display: grid; grid-template-columns: 1fr auto; gap: 20px; align-items: start;">
                    <!-- Ticket Information -->
                    <div>
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                            <h3 style="margin: 0; color: #333;">Tiket #<?= $ticket['id'] ?></h3>
                            <span class="status-badge status-waiting">
                                Pending (Menunggu keputusan admin)
                            </span>
                        </div>
                        
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 15px;">
                            <div>
                                <strong>User:</strong> <?= htmlspecialchars($ticket['nama_lengkap']) ?><br>
                                <strong>Email:</strong> <?= htmlspecialchars($ticket['email']) ?><br>
                                <strong>Divisi:</strong> <?= htmlspecialchars($ticket['divisi']) ?><br>
                                <strong>NIK:</strong> <?= htmlspecialchars($ticket['nik']) ?>
                            </div>
                            <div>
                                <strong>Jenis Device:</strong> <?= htmlspecialchars($ticket['jenis_device']) ?><br>
                                <strong>Lokasi:</strong> <?= htmlspecialchars($ticket['lokasi']) ?><br>
                                <strong>Tanggal Dibuat:</strong> <?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?>
                            </div>
                        </div>
                        
                        <div>
                            <strong>Keluhan:</strong>
                            <div style="background: #f8f9fa; padding: 15px; border-radius: 5px; margin-top: 5px;">
                                <?= nl2br(htmlspecialchars($ticket['keluhan'])) ?>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Action Form -->
                    <div style="min-width: 320px;">
                        <div style="background: #f8f9fa; padding: 15px; border-radius: 5px;">
                            <form method="POST" id="ticketForm<?= $ticket['id'] ?>" class="ticket-form">
                                <input type="hidden" name="ticket_id" value="<?= $ticket['id'] ?>">
                                <input type="hidden" name="action" value="">
                                <input type="hidden" name="difficulty" value="">

                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label>Catatan Untuk User</label>
                                    <textarea class="form-control mb-2" name="admin_notif" rows="3" 
                                        placeholder="Tuliskan instruksi / penanganan untuk user" required></textarea>
                                </div>

                                <div class="form-group" style="margin-bottom: 10px;">
                                    <label for="support_<?= $ticket['id'] ?>">Pilih IT Support (untuk tiket high difficulty)</label>
                                    <select class="form-select" name="assigned_it_support_id" id="support_<?= $ticket['id'] ?>">
                                        <option value="">-- Pilih IT Support --</option>
                                            <?php if (empty($itSupports)): ?>
                                                <option value="" disabled>Tidak ada IT Support yang tersedia (semua sedang menangani tiket)</option>
                                            <?php else: ?>
                                        <?php foreach ($itSupports as $support): ?>
                                            <option value="<?= $support['id'] ?>"><?= htmlspecialchars($support['nama_lengkap']) ?></option>
                                        <?php endforeach; ?>
                                            <?php endif; ?>
                                    </select>
                                        <small class="form-text text-muted">Kosongkan jika tiket low difficulty dan diselesaikan oleh admin. Hanya IT Support yang tidak memiliki tiket On Progress yang dapat dipilih.</small>
                                </div>

                                <div style="display: flex; flex-direction: column; gap: 8px; margin-top: 10px;">
                                    <button type="button" class="btn btn-success" 
                                            onclick="window.processTicket(<?= $ticket['id'] ?>, 'low')">
                                        <i class="fas fa-check-circle"></i> Selesaikan (Low Difficulty)
                                    </button>
                                    <button type="button" class="btn btn-primary" 
                                            onclick="window.processTicket(<?= $ticket['id'] ?>, 'high')">
                                        <i class="fas fa-share"></i> Assign ke IT Support (High Difficulty)
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<!-- Add SweetAlert2 for better alerts -->
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<!-- Include our custom ticket handler -->
<script src="js/ticket-handler.js"></script>

<script>
function processTicket(ticketId, difficulty) {
    const form = document.getElementById('ticketForm' + ticketId);
    if (!form) {
        console.error('Form not found');
        return;
    }

    const adminNotif = form.querySelector('textarea[name="admin_notif"]');
    const actionInput = form.querySelector('input[name="action"]');
    const difficultyInput = form.querySelector('input[name="difficulty"]');
    const supportSelect = form.querySelector('select[name="assigned_it_support_id"]');
    
    if (!adminNotif || !adminNotif.value.trim()) {
        Swal.fire({
            icon: 'warning',
            title: 'Catatan Wajib Diisi',
            text: 'Silakan isi catatan untuk user terlebih dahulu.'
        });
        adminNotif.focus();
        return false;
    }
    
    if (difficulty === 'high' && (!supportSelect || !supportSelect.value)) {
        Swal.fire({
            icon: 'warning',
            title: 'IT Support Belum Dipilih',
            text: 'Silakan pilih IT Support untuk tiket high difficulty.'
        });
        supportSelect.focus();
        return false;
    }
    
    actionInput.value = 'process';
    difficultyInput.value = difficulty;
    
        const confirmText = difficulty === 'high' ?
            'Apakah Anda yakin ingin menugaskan tiket ini ke IT Support?' :
            'Apakah Anda yakin ingin menandai tiket ini sebagai selesai (Low Difficulty)?';
    
    Swal.fire({
        title: 'Konfirmasi',
        text: confirmText,
        icon: 'question',
        showCancelButton: true,
        confirmButtonText: 'Ya, Lanjutkan',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then((result) => {
        if (result.isConfirmed) {
            submitTicketForm(form);
        }
    });
}

function submitTicketForm(form) {
    const formData = new FormData(form);
    const buttons = form.querySelectorAll('button[type="button"]');
    const originalButtonTexts = [];
    
    buttons.forEach((btn, index) => {
        originalButtonTexts[index] = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Memproses...';
    });
    
    Swal.fire({
        title: 'Memproses...',
        text: 'Sedang memproses tiket, harap tunggu...',
        allowOutsideClick: false,
        didOpen: () => Swal.showLoading()
    });
    
    fetch('process_ticket.php', {
        method: 'POST',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                },
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data && data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: data.message || 'Tiket berhasil diproses',
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.reload();
            });
        } else {
            throw new Error(data?.message || 'Gagal memproses tiket');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: error.message || 'Terjadi kesalahan saat memproses tiket',
            confirmButtonText: 'OK'
        });
    })
    .finally(() => {
        buttons.forEach((btn, index) => {
            btn.disabled = false;
            btn.innerHTML = originalButtonTexts[index];
        });
    });
}

    const actionInput = document.getElementById('action_' + ticketId);
    const formData = new FormData(form);
    
    if (action === 'resolve_low') {
        actionInput.value = 'process';
        formData.append('difficulty', 'low');
    } else if (action === 'assign_high') {
        actionInput.value = 'process';
        formData.append('difficulty', 'high');
        
        const supportSelect = form.querySelector('select[name="assigned_it_support_id"]');
        if (!supportSelect || !supportSelect.value) {
            Swal.fire({
                icon: 'warning',
                title: 'IT Support Belum Dipilih',
                text: 'Silakan pilih IT Support untuk tiket high difficulty.'
            });
            return false;
        }
    } else {
        actionInput.value = action;
    }

    const adminNotif = (formData.get('admin_notif') || '').trim();
    if (!adminNotif) {
        Swal.fire({
            icon: 'warning',
            title: 'Catatan wajib diisi',
            text: 'Silakan isi catatan untuk user terlebih dahulu.'
        });
        return;
    }
    
    if (action === 'assign_high') {
        const supportSelect = document.querySelector(`#support_${ticketId}`);
        if (!supportSelect || !supportSelect.value) {
            Swal.fire({
                icon: 'warning',
                title: 'IT Support Belum Dipilih',
                text: 'Silakan pilih IT Support untuk tiket high difficulty.'
            });
            return;
        }
    }

    if (action === 'assign_high') {
        const supportId = formData.get('assigned_it_support_id');
        if (!supportId) {
            Swal.fire({
                icon: 'warning',
                title: 'Pilih IT Support',
                text: 'Untuk tiket high difficulty, Anda harus memilih staff IT Support.'
            });
            return;
    const buttons = form.querySelectorAll('button[type="button"]');
    buttons.forEach(btn => {
        btn.disabled = true;
    });

    Swal.fire({
        title: 'Memproses...',
        text: 'Sedang memproses tiket, harap tunggu...',
        allowOutsideClick: false,
        didOpen: () => {
            Swal.showLoading();
        }
    });

    fetch('process_ticket.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok');
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            Swal.fire({
                icon: 'success',
                title: 'Berhasil!',
                text: data.message || 'Tiket berhasil diproses',
                confirmButtonText: 'OK'
            }).then(() => {
                window.location.reload(); // Reload halaman untuk update data
            });
        } else {
            throw new Error(data.message || 'Gagal memproses tiket');
        }
    })
    .catch(error => {
        console.error('Error:', error);
        Swal.fire({
            icon: 'error',
            title: 'Error!',
            text: error.message || 'Terjadi kesalahan saat memproses tiket',
            confirmButtonText: 'OK'
        });
    })
    .finally(() => {
        submitButtons.forEach(btn => {
            btn.disabled = false;
            if (btn.getAttribute('onclick').includes('resolve_low')) {
                btn.innerHTML = '<i class="fas fa-check-circle"></i> Selesaikan (Low Difficulty)';
            } else {
                btn.innerHTML = '<i class="fas fa-share"></i> Assign ke IT Support (High Difficulty)';
            }
        });
    });
}
setInterval(function() {
    if (<?= (int)$pendingCount ?> > 0) {
        window.location.reload();
    }
}, 60000);
</script>
<?php require_once '../includes/footer_end.php'; ?>