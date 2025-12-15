<?php
session_start();
date_default_timezone_set('Asia/Jakarta');

if (!isset($_SESSION['user_id'])) {
    echo "<h1>❌ Not Logged In</h1>";
    echo "<p>Please <a href='../login.php'>login first</a></p>";
    exit();
}

if ($_SESSION['role'] === 'admin') {
    echo "<h1>❌ Wrong Access</h1>";
    echo "<p>This page is for users only</p>";
    echo "<p><a href='../admin/index.php'>Go to Admin Dashboard</a></p>";
    exit();
}

try {
    require_once '../config/db.php';

    $userId = $_SESSION['user_id'];

    $stmt = $pdo->prepare("
        SELECT t.* 
        FROM tickets t 
        WHERE t.user_id = ? 
        ORDER BY t.created_at DESC
    ");
    $stmt->execute([$userId]);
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
            color: #ff6b6b;
            margin: 0;
        }

        .user-info {
            background: #e3f2fd;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 30px;
        }

        .user-info h3 {
            margin: 0 0 15px 0;
            color: #1976d2;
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
            <h1>📊 My Tickets Report</h1>
            <p>This is your personal ticket report. Click the button below to generate PDF:</p>
            <button onclick="window.print()" class="print-btn">🖨️ Print / Save as PDF</button>
            <a href="index.php" class="back-btn">← Back to Dashboard</a>
            <hr style="margin: 30px 0;">
        </div>

        <div class="header">
            <h1>TICKETING HELPDESK</h1>
            <h2>Tickets Report</h2>
            <p>Generated on: <?= date('d F Y H:i') ?></p>
        </div>

        <div class="stats">
            <h2>Total Tickets</h2>
            <div class="number"><?= $totalTickets ?></div>
        </div>

        <h3>Tickets Details</h3>
        <table class="table">
            <thead>
                <tr>
                    <th>No</th>
                    <th>Device</th>
                    <th>Keluhan</th>
                    <th>Lokasi</th>
                    <th>Status</th>
                    <th>Created</th>
                </tr>
            </thead>
            <tbody>
                <?php $no = 1;
                foreach ($tickets as $ticket): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td><?= htmlspecialchars($ticket['jenis_device']) ?></td>
                        <td><?= htmlspecialchars(substr($ticket['keluhan'], 0, 50)) ?><?= strlen($ticket['keluhan']) > 50 ? '...' : '' ?></td>
                        <td><?= htmlspecialchars($ticket['lokasi']) ?></td>
                        <td><?= htmlspecialchars($ticket['status']) ?></td>
                        <td><?= date('d/m/Y', strtotime($ticket['created_at'])) ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div style="margin-top: 30px; padding-top: 20px; border-top: 1px solid #ddd; text-align: center; color: #666;">
            <p>Report generated by Ticketing Helpdesk System</p>
            <p>© <?= date('Y') ?> All Rights Reserved</p>
        </div>
    </div>
</body>

</html>