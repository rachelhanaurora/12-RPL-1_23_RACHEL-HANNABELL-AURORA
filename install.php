<?php
// Installation script for Ticketing Helpdesk

$step = $_GET['step'] ?? 1;
$error = '';
$success = '';

// Database configuration form
if ($_POST && $step == 2) {
    $host = trim($_POST['host'] ?? '');
    $dbname = trim($_POST['dbname'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');
    
    if (empty($host) || empty($dbname) || empty($username)) {
        $error = 'Host, Database Name, dan Username harus diisi!';
    } else {
        try {
            // Test database connection
            $pdo = new PDO("mysql:host=$host;charset=utf8mb4", $username, $password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // Create database if not exists
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci");
            $pdo->exec("USE `$dbname`");
            
            // Read and execute SQL file
            $sqlFile = 'helpdesk_ticketing.sql';
            if (file_exists($sqlFile)) {
                $sql = file_get_contents($sqlFile);
                $statements = explode(';', $sql);
                
                foreach ($statements as $statement) {
                    $statement = trim($statement);
                    if (!empty($statement)) {
                        $pdo->exec($statement);
                    }
                }
            }
            
            // Update config file
            $configContent = "<?php
// Database configuration
\$host = '$host';
\$dbname = '$dbname';
\$username = '$username';
\$password = '$password';

try {
    \$pdo = new PDO(\"mysql:host=\$host;dbname=\$dbname;charset=utf8mb4\", \$username, \$password);
    \$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    \$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
} catch(PDOException \$e) {
    die(\"Connection failed: \" . \$e->getMessage());
}

// Session configuration
session_start();

// Function to check if user is logged in
function isLoggedIn() {
    return isset(\$_SESSION['user_id']) && !empty(\$_SESSION['user_id']);
}

// Function to redirect if not logged in
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit();
    }
}

// Function to check user role
function getUserRole() {
    return \$_SESSION['role'] ?? null;
}

// Function to check if user is admin
function isAdmin() {
    return getUserRole() === 'admin';
}

// Function to redirect if not admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ../user/index.php');
        exit();
    }
}
?>";
            
            file_put_contents('config/db.php', $configContent);
            
            $success = 'Database berhasil dikonfigurasi! Silakan lanjutkan ke langkah berikutnya.';
            $step = 3;
            
        } catch (PDOException $e) {
            $error = 'Koneksi database gagal: ' . $e->getMessage();
        }
    }
}

// Create admin user
if ($_POST && $step == 3) {
    $adminName = trim($_POST['admin_name'] ?? '');
    $adminEmail = trim($_POST['admin_email'] ?? '');
    $adminUsername = trim($_POST['admin_username'] ?? '');
    $adminPassword = trim($_POST['admin_password'] ?? '');
    $adminNIK = trim($_POST['admin_nik'] ?? '');
    $adminDivisi = trim($_POST['admin_divisi'] ?? '');
    
    if (empty($adminName) || empty($adminEmail) || empty($adminUsername) || empty($adminPassword)) {
        $error = 'Semua field harus diisi!';
    } else {
        try {
            require_once 'config/db.php';
            
            $hashedPassword = password_hash($adminPassword, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("
                INSERT INTO users (nama_lengkap, email, nik, divisi, username, password, role) 
                VALUES (?, ?, ?, ?, ?, ?, 'admin')
            ");
            $stmt->execute([$adminName, $adminEmail, $adminNIK, $adminDivisi, $adminUsername, $hashedPassword]);
            
            $success = 'Admin user berhasil dibuat! Instalasi selesai.';
            $step = 4;
            
        } catch (PDOException $e) {
            $error = 'Gagal membuat admin user: ' . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Install - Ticketing Helpdesk</title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #ff6b6b 0%, #ffffff 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .install-container {
            background: white;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.1);
            width: 100%;
            max-width: 600px;
        }

        .install-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo {
            width: 80px;
            height: 80px;
            background: #ff6b6b;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            color: white;
            font-size: 2rem;
            font-weight: bold;
        }

        .install-title {
            color: #ff6b6b;
            font-size: 2rem;
            font-weight: bold;
            margin-bottom: 10px;
        }

        .install-subtitle {
            color: #666;
            font-size: 1rem;
        }

        .progress-bar {
            background: #e9ecef;
            border-radius: 10px;
            padding: 3px;
            margin-bottom: 30px;
        }

        .progress-fill {
            height: 20px;
            border-radius: 7px;
            background: linear-gradient(135deg, #ff6b6b, #ff5252);
            transition: width 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: bold;
            font-size: 12px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
            color: #333;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e9ecef;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #ff6b6b;
        }

        .btn {
            padding: 12px 24px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            font-weight: 600;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #ff6b6b;
            color: white;
        }

        .btn-primary:hover {
            background: #ff5252;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }

        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }

        .step-content {
            min-height: 300px;
        }

        .step-title {
            font-size: 1.5rem;
            color: #333;
            margin-bottom: 20px;
            text-align: center;
        }

        .requirements {
            list-style: none;
            padding: 0;
        }

        .requirements li {
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .requirements li:last-child {
            border-bottom: none;
        }

        .check {
            color: #28a745;
            font-size: 18px;
        }

        .cross {
            color: #dc3545;
            font-size: 18px;
        }
    </style>
</head>
<body>
    <div class="install-container">
        <div class="install-header">
            <div class="logo">LG</div>
            <h1 class="install-title">Ticketing Helpdesk</h1>
            <p class="install-subtitle">Installation Wizard</p>
        </div>

        <div class="progress-bar">
            <div class="progress-fill" style="width: <?= ($step / 4) * 100 ?>%;">
                Step <?= $step ?> of 4
            </div>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <div class="step-content">
            <?php if ($step == 1): ?>
                <h2 class="step-title">Sistem Requirements</h2>
                <p style="margin-bottom: 20px; color: #666;">Pastikan server Anda memenuhi requirements berikut:</p>
                
                <ul class="requirements">
                    <li>
                        <i class="fas fa-check check"></i>
                        PHP 7.4 atau lebih tinggi
                        <small style="color: #666; margin-left: 10px;">(Current: <?= PHP_VERSION ?>)</small>
                    </li>
                    <li>
                        <i class="fas fa-check check"></i>
                        MySQL 5.7 atau lebih tinggi
                    </li>
                    <li>
                        <i class="fas fa-<?= extension_loaded('pdo') ? 'check check' : 'times cross' ?>"></i>
                        PDO Extension
                    </li>
                    <li>
                        <i class="fas fa-<?= extension_loaded('pdo_mysql') ? 'check check' : 'times cross' ?>"></i>
                        PDO MySQL Extension
                    </li>
                    <li>
                        <i class="fas fa-<?= is_writable('.') ? 'check check' : 'times cross' ?>"></i>
                        Write Permission
                    </li>
                </ul>

                <div style="text-align: center; margin-top: 30px;">
                    <a href="?step=2" class="btn btn-primary">
                        <i class="fas fa-arrow-right"></i> Lanjutkan
                    </a>
                </div>

            <?php elseif ($step == 2): ?>
                <h2 class="step-title">Database Configuration</h2>
                <p style="margin-bottom: 20px; color: #666;">Masukkan informasi database Anda:</p>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="host">Database Host</label>
                        <input type="text" id="host" name="host" value="localhost" required>
                    </div>

                    <div class="form-group">
                        <label for="dbname">Database Name</label>
                        <input type="text" id="dbname" name="dbname" value="helpdesk_ticketing" required>
                    </div>

                    <div class="form-group">
                        <label for="username">Username</label>
                        <input type="text" id="username" name="username" value="root" required>
                    </div>

                    <div class="form-group">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password">
                    </div>

                    <div style="text-align: center;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-database"></i> Test Connection & Install
                        </button>
                    </div>
                </form>

            <?php elseif ($step == 3): ?>
                <h2 class="step-title">Create Admin User</h2>
                <p style="margin-bottom: 20px; color: #666;">Buat akun admin untuk mengelola sistem:</p>
                
                <form method="POST">
                    <div class="form-group">
                        <label for="admin_name">Nama Lengkap</label>
                        <input type="text" id="admin_name" name="admin_name" required>
                    </div>

                    <div class="form-group">
                        <label for="admin_email">Email</label>
                        <input type="email" id="admin_email" name="admin_email" required>
                    </div>

                    <div class="form-group">
                        <label for="admin_nik">NIK</label>
                        <input type="text" id="admin_nik" name="admin_nik" required>
                    </div>

                    <div class="form-group">
                        <label for="admin_divisi">Divisi</label>
                        <input type="text" id="admin_divisi" name="admin_divisi" value="IT Support" required>
                    </div>

                    <div class="form-group">
                        <label for="admin_username">Username</label>
                        <input type="text" id="admin_username" name="admin_username" required>
                    </div>

                    <div class="form-group">
                        <label for="admin_password">Password</label>
                        <input type="password" id="admin_password" name="admin_password" required>
                    </div>

                    <div style="text-align: center;">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-user-plus"></i> Create Admin
                        </button>
                    </div>
                </form>

            <?php elseif ($step == 4): ?>
                <h2 class="step-title">Installation Complete!</h2>
                <div style="text-align: center; padding: 40px;">
                    <i class="fas fa-check-circle" style="font-size: 4rem; color: #28a745; margin-bottom: 20px;"></i>
                    <p style="font-size: 1.2rem; color: #333; margin-bottom: 30px;">
                        Ticketing Helpdesk berhasil diinstall!
                    </p>
                    <p style="color: #666; margin-bottom: 30px;">
                        Anda sekarang dapat login menggunakan akun admin yang telah dibuat.
                    </p>
                    
                    <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; margin: 20px 0;">
                        <h4 style="color: #333; margin-bottom: 10px;">Next Steps:</h4>
                        <ul style="text-align: left; color: #666;">
                            <li>Hapus file install.php untuk keamanan</li>
                            <li>Login dengan akun admin</li>
                            <li>Buat user karyawan melalui sistem</li>
                            <li>Konfigurasi pengaturan tambahan jika diperlukan</li>
                        </ul>
                    </div>
                    
                    <a href="login.php" class="btn btn-primary">
                        <i class="fas fa-sign-in-alt"></i> Go to Login
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
