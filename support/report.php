<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['user_id'])) {
    echo "<h1>❌ Not Logged In</h1>";
    echo "<p>Please <a href='../login.php'>login first</a></p>";
    exit();
}

if ($_SESSION['role'] !== 'it_support') {
    echo "<h1>❌ Wrong Access</h1>";
    echo "<p>This page is for IT Support only</p>";
    echo "<p><a href='../admin/index.php'>Go to Admin Dashboard</a></p>";
    exit();
}

try {
    require_once '../config/db.php';

    $supportId = $_SESSION['user_id'];

    $stmtSupport = $pdo->prepare("SELECT nama_lengkap FROM users WHERE id = ?");
    $stmtSupport->execute([$supportId]);
    $supportData = $stmtSupport->fetch();
    $supportName = $supportData['nama_lengkap'];

    $stmt = $pdo->prepare("
        SELECT t.*, u.nama_lengkap as user_name, u.divisi 
        FROM tickets t 
        JOIN users u ON t.user_id = u.id 
        WHERE t.assigned_to = ? 
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$supportId]);
    $tickets = $stmt->fetchAll();

    $totalTickets = count($tickets);
} catch (Exception $e) {
    echo "<h1>❌ Database Error</h1>";
    echo "<p>Error: " . $e->getMessage() . "</p>";
    exit();
}
?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 20px;
            background: #f5f5f5;
        }

        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
        }

        .header {
            text-align: center;
            border-bottom: 3px solid #ff6b6b;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }

        .header h1 {
            color: #000000ff;
            margin: 0;
        }

        .stats {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
        }

        .stats h2 {
            margin: 0 0 10px 0;
            color: #333;
        }

        .stats .number {
            font-size: 48px;
            font-weight: bold;
            color: #ff6b6b;
            margin: 10px 0;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .table th,
        .table td {
            border: 1px solid #ddd;
            padding: 12px;
            text-align: left;
        }

        .table th {
            background: #f8f9fa;
            font-weight: bold;
        }

        .table tr:nth-child(even) {
            background: #f8f9fa;
        }

        .print-btn {
            background: #ff6b6b;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            margin: 20px 0;
        }

        .print-btn:hover {
            background: #ff5252;
        }

        .back-btn {
            background: #6c757d;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            display: inline-block;
            margin: 10px 0;
        }

        .back-btn:hover {
            background: #5a6268;
        }

        @media print {
            .no-print {
                display: none;
            }

            body {
                margin: 0;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="no-print">
            <h1>📊 Laporan Data Tiket oleh IT Support</h1>
            <p>This is your IT Support ticket report. Click the button below to generate PDF:</p>
            <button onclick="window.print()" class="print-btn">🖨️ Print / Save as PDF</button>
            <a href="index.php" class="back-btn">← Back to Dashboard</a>
            <hr style="margin: 30px 0;">
        </div>

        <div class="header">
            <table style="width: 100%; border: none; table-layout: fixed;">
                <tr>
                    <td style="width: 80px; border: none; vertical-align: top; text-align: left;">
                        <img src="../assets/img/lg.png" alt="Logo" style="height: 40px;">
                    </td>
                    <td style="border: none; text-align: center; padding: 0 20px;">
                        <h1 style="margin: 0; text-align: center; width: 100%;">Laporan Data Tiket oleh IT Support</h1>
                    </td>
                </tr>
            </table>
        </div>
        <h3>Tickets Details</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Nama</th>
                    <th>Divisi</th>
                    <th>Device</th>
                    <th>Keluhan</th>
                    <th>Lokasi</th>
                    <th>Kesulitan</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th>Completed</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1;
                foreach ($tickets as $ticket): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($ticket['user_name']) ?></td>
                        <td><?= htmlspecialchars($ticket['divisi']) ?></td>
                        <td><?= htmlspecialchars($ticket['jenis_device']) ?></td>
                        <td><?= htmlspecialchars(substr($ticket['keluhan'], 0, 50)) ?><?= strlen($ticket['keluhan']) > 50 ? '...' : '' ?></td>
                        <td><?= htmlspecialchars($ticket['lokasi']) ?></td>
                        <td><?= htmlspecialchars($ticket['difficulty']) ?></td>
                        <td><?= htmlspecialchars($ticket['status']) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($ticket['created_at'])) ?></td>
                        <td><?= date('d/m/Y H:i', strtotime($ticket['done_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #666;">
            <table style="width: 100%; border: none;">
                <tr>
                    <td style="width: 50%; border: none; text-align: right;">
                        <div>
                            <p style="margin-right: 15px;">Bekasi, <?= date('d F Y') ?></p>
                            <br><br>
                            <p>_________________________</p>
                            <p style="margin-right: 25px;"><?= htmlspecialchars($supportName) ?></p>
                        </div>
                    </td>
                </tr>
            </table>
        </div>
    </div>
</body>
</html>