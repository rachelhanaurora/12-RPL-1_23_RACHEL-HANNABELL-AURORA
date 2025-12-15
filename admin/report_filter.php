<?php
$pageTitle = 'Filter Report';
require_once '../includes/init.php';
require_once '../includes/header_start.php';

requireAdminOrSupport();

$error = '';
$success = '';

if ($_POST) {
    $startDate = $_POST['start_date'] ?? '';
    $endDate = $_POST['end_date'] ?? '';
    $status = $_POST['status'] ?? 'all';
    
    if (empty($startDate) || empty($endDate)) {
        $error = 'Tanggal mulai dan tanggal akhir harus diisi!';
    } else {
        $params = http_build_query([
            'start_date' => $startDate,
            'end_date' => $endDate,
            'status' => $status
        ]);
        header("Location: generate_report_filtered.php?$params");
        exit();
    }
}
?>

<div class="page-header">
    <h1 class="page-title">Filter Report</h1>
    <div class="breadcrumb">Pilih filter untuk generate laporan PDF</div>
</div>

<div class="content-area">
    <?php if ($error): ?>
        <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>
    
    <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
        <h3 style="margin-bottom: 20px; color: #333;">Filter Laporan</h3>
        
        <form method="POST">
            <div class="form-group">
                <label for="start_date">Tanggal Mulai</label>
                <input type="date" id="start_date" name="start_date" value="<?= date('Y-m-01') ?>" required>
            </div>
            
            <div class="form-group">
                <label for="end_date">Tanggal Akhir</label>
                <input type="date" id="end_date" name="end_date" value="<?= date('Y-m-d') ?>" required>
            </div>
            
            <div class="form-group">
                <label for="status">Status Tiket</label>
                <select id="status" name="status">
                    <option value="all">Semua Status</option>
                    <option value="Menunggu Approval">Menunggu Approval</option>
                    <option value="Approved">Approved</option>
                    <option value="On Progress">On Progress</option>
                    <option value="Done">Done</option>
                </select>
            </div>
            
            <div style="text-align: center; margin-top: 30px;">
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-file-pdf"></i> Generate Report PDF
                </button>
                <a href="generate_report.php" class="btn btn-secondary">
                    <i class="fas fa-file-alt"></i> Report Semua Data
                </a>
            </div>
        </form>
    </div>
    
    <div style="margin-top: 30px;">
        <h3>Pilihan Report</h3>
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; border-left: 4px solid #ff6b6b;">
                <h4>📊 Report Semua Data</h4>
                <p>Generate laporan PDF untuk semua tiket tanpa filter</p>
                <a href="generate_report.php" class="btn btn-primary">
                    <i class="fas fa-file-pdf"></i> Generate
                </a>
            </div>
            
            <div style="background: #f8f9fa; padding: 20px; border-radius: 10px; border-left: 4px solid #28a745;">
                <h4>🔍 Report dengan Filter</h4>
                <p>Generate laporan PDF dengan filter tanggal dan status</p>
                <p><small>Gunakan form di atas untuk mengatur filter</small></p>
            </div>
        </div>
    </div>
</div>
<?php require_once '../includes/footer_end.php'; ?>
