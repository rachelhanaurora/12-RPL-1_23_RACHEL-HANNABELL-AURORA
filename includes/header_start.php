<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'Ticketing Helpdesk' ?></title>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .container {
            display: flex;
            min-height: 100vh;
        }

        .sidebar {
            width: 250px;
            background: linear-gradient(180deg, #ff6b6b 0%, #ffffff 100%);
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
        }

        .sidebar-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .logo {
            width: 60px;
            height: 60px;
            background: transparent;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto;
            color: white;
            font-size: 1.5rem;
            font-weight: bold;
        }

        .logo img {
            width: 100px;
            height: auto;
            object-fit: cover;
        }

        .nav-menu {
            list-style: none;
            padding: 0 20px;
        }

        .nav-item {
            margin-bottom: 10px;
        }

        .nav-link {
            display: block;
            padding: 12px 15px;
            color: #333;
            text-decoration: none;
            border-radius: 8px;
            transition: all 0.3s;
            font-weight: 500;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.3);
        }

        .nav-link.active {
            background: white;
            color: #333;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .logout-btn {
            position: absolute;
            bottom: 20px;
            left: 20px;
            right: 20px;
        }

        .logout-btn a {
            display: block;
            padding: 10px;
            background: #ff6b6b;
            color: white;
            text-decoration: none;
            border-radius: 8px;
            text-align: center;
            font-weight: bold;
            transition: background-color 0.3s;
        }

        .logout-btn a:hover {
            background: #ff5252;
        }

        .main-content {
            flex: 1;
            margin-left: 250px;
            padding: 20px;
        }

        .page-header {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            margin-bottom: 20px;
        }

        .page-title {
            font-size: 1.8rem;
            color: #333;
            margin-bottom: 10px;
        }

        .breadcrumb {
            color: #666;
            font-size: 14px;
        }

        .content-area {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            font-weight: 500;
            transition: all 0.3s;
        }

        .btn-primary {
            background: #ff6b6b;
            color: white;
        }

        .btn-primary:hover {
            background: #ff5252;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .btn-warning {
            background: #ffc107;
            color: #212529;
        }

        .btn-warning:hover {
            background: #e0a800;
        }

        .alert {
            padding: 15px;
            border-radius: 5px;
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

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 500;
        }

        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 10px;
            border: 2px solid #e0e0e0;
            border-radius: 5px;
            font-size: 16px;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: #ff6b6b;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .table th,
        .table td {
            padding: 12px;
            text-align: left;
            border-bottom: 1px solid #ddd;
        }

        .table th {
            background: #f8f9fa;
            font-weight: 600;
        }

        .table tr:hover {
            background: #f8f9fa;
        }

        .status-badge {
            padding: 4px 8px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 500;
        }

        .status-waiting {
            background: #fff3cd;
            color: #856404;
        }

        .status-approved {
            background: #d1ecf1;
            color: #0c5460;
        }

        .status-progress {
            background: #d4edda;
            color: #155724;
        }

        .status-done {
            background: #d1ecf1;
            color: #0c5460;
        }

        .stats-card {
            background: white;
            padding: 20px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            text-align: center;
            margin-bottom: 20px;
        }

        .stats-number {
            font-size: 2rem;
            font-weight: bold;
            color: #ff6b6b;
            margin-bottom: 10px;
        }

        .stats-label {
            color: #666;
            font-size: 14px;
        }

        @media (max-width: 768px) {
            .sidebar {
                transform: translateX(-100%);
                transition: transform 0.3s;
            }

            .sidebar.open {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="sidebar">
            <div class="sidebar-header">
                <div class="logo">
                    <img src="../assets/img/lg.png" alt="">
                </div>
            </div>

            <?php if (!isAdminOrSupport()): ?>
                <!-- Menu untuk User biasa -->
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="profile.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'profile.php' ? 'active' : '' ?>">
                            <i class="fas fa-user-alt"></i> Profile
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="ticket.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'ticket.php' ? 'active' : '' ?>">
                            <i class="fas fa-ticket-alt"></i> Ticket
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="status.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'status.php' ? 'active' : '' ?>">
                            <i class="fas fa-search"></i> Tracking
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="data.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'data.php' ? 'active' : '' ?>">
                            <i class="fas fa-database"></i> Data
                        </a>
                    </li>
                </ul>
            <?php elseif (isAdmin()): ?>
                <!-- Menu untuk Admin -->
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="approval.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'approval.php' ? 'active' : '' ?>">
                            <i class="fas fa-tasks"></i> Kelola Tiket
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="data.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'data.php' ? 'active' : '' ?>">
                            <i class="fas fa-database"></i> Data
                        </a>
                    </li>
                </ul>
            <?php elseif (isSupport()): ?>
                <!-- Menu untuk IT Support -->
                <ul class="nav-menu">
                    <li class="nav-item">
                        <a href="index.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'index.php' ? 'active' : '' ?>">
                            <i class="fas fa-tachometer-alt"></i> Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="tickets.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'tickets.php' ? 'active' : '' ?>">
                            <i class="fas fa-inbox"></i> Kelola Tiket
                        </a>
                    </li>
                    <li class="nav-item">
                        <a href="data.php" class="nav-link <?= basename($_SERVER['PHP_SELF']) === 'data.php' ? 'active' : '' ?>">
                            <i class="fas fa-database"></i> Data
                        </a>
                    </li>
                </ul>
            <?php endif; ?>

            <div class="logout-btn">
                <a href="logout.php">
                    <i class="fas fa-sign-out-alt"></i> Log out
                </a>
            </div>
        </div>
        <div class="main-content">