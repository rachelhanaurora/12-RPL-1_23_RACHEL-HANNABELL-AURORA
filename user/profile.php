<?php
$pageTitle = 'Profile User';
require_once '../includes/init.php';
require_once '../includes/header_start.php';

requireLogin();
if (isAdmin()) {
    header('Location: ../admin/index.php');
    exit();
}

$userId = $_SESSION['user_id'];
$success = '';
$error = '';

if ($_POST && isset($_POST['password'])) {
    $password = trim($_POST['password'] ?? '');
    
    if (empty($password)) {
        $error = 'Password baru harus diisi!';
    } else {
        if (strlen($password) < 6) {
            $error = 'Password minimal 6 karakter!';
        } else {
            try {
                $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$hashedPassword, $userId]);
                
                $success = 'Password berhasil diperbarui!';
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan saat memperbarui password.';
            }
        }
    }
}

try {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    $error = 'Terjadi kesalahan saat mengambil data profile.';
}
?>

<div class="page-header">
    <h1 class="page-title">Profile User</h1>
    <div class="breadcrumb">Kelola informasi profile Anda</div>
</div>

<div class="content-area">
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div style="max-width: 600px; margin: 0 auto;">
        <!-- Profile Card -->
        <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; margin-bottom: 30px;">
            <div style="width: 100px; height: 100px; background: #f0f0f0; border-radius: 50%; margin: 0 auto 20px; display: flex; align-items: center; justify-content: center;">
                <i class="fas fa-user" style="font-size: 2.5rem; color: #666;"></i>
            </div>
            <h2 style="margin-bottom: 10px; color: #333;"><?= htmlspecialchars($user['nama_lengkap']) ?></h2>
            <p style="color: #666; margin-bottom: 5px;">
                <i class="fas fa-envelope"></i> <?= htmlspecialchars($user['email']) ?>
            </p>
            <p style="color: #666;">
                <i class="fas fa-building"></i> <?= htmlspecialchars($user['divisi']) ?>
            </p>
        </div>

        <!-- Profile Information (Read-Only) -->
        <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1); margin-bottom: 30px;">
            <h3 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;">
                <i class="fas fa-info-circle"></i> Informasi Profile
            </h3>
            <div class="form-group">
                <label for="nama_lengkap">Nama Lengkap</label>
                <input type="text" id="nama_lengkap" value="<?= htmlspecialchars($user['nama_lengkap']) ?>" disabled style="background: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" value="<?= htmlspecialchars($user['email']) ?>" disabled style="background: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label for="nik">NIK</label>
                <input type="text" id="nik" value="<?= htmlspecialchars($user['nik']) ?>" disabled style="background: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label for="divisi">Divisi</label>
                <input type="text" id="divisi" value="<?= htmlspecialchars($user['divisi']) ?>" disabled style="background: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label for="username">Username</label>
                <input type="text" id="username" value="<?= htmlspecialchars($user['username']) ?>" disabled style="background: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label for="role">Role</label>
                <input type="text" id="role" value="<?= ucfirst($user['role']) ?>" disabled style="background: #f8f9fa; cursor: not-allowed;">
            </div>

            <div class="form-group">
                <label>Tanggal Bergabung</label>
                <input type="text" value="<?= date('d/m/Y H:i', strtotime($user['created_at'])) ?>" disabled style="background: #f8f9fa; cursor: not-allowed;">
            </div>
        </div>

        <!-- Change Password Form -->
        <form method="POST" style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
            <h3 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #f0f0f0; padding-bottom: 10px;">
                <i class="fas fa-key"></i> Ubah Password
            </h3>
            
            <div class="form-group">
                <label for="password">Password Baru <span style="color: #dc3545;">*</span></label>
                <input type="password" id="password" name="password" placeholder="Masukkan password baru (minimal 6 karakter)" required minlength="6" style="background: white;">
                <small style="color: #666; font-size: 12px; display: block; margin-top: 5px;">
                    <i class="fas fa-info-circle"></i> Password minimal 6 karakter
                </small>
            </div>

            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> Ubah Password
                </button>
                <a href="index.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </form>
    </div>
</div>
<?php require_once '../includes/footer_end.php'; ?>