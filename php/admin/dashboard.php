<?php
require_once '../config.php';
requireAdmin();
define('ADMIN_ACCESS', true);

// Handle AJAX request for chart data
if (isset($_GET['ajax']) && $_GET['ajax'] === 'chart_data') {
    $filter = isset($_GET['filter']) ? $_GET['filter'] : '7days';
    
    // Set date range based on filter
    switch ($filter) {
        case '7days':
            $date_condition = "t.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            $date_format = '%Y-%m-%d';
            break;
        case '6months':
            $date_condition = "t.tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)";
            $date_format = '%Y-%m-%d';
            break;
        case '1year':
            $date_condition = "t.tanggal >= DATE_SUB(CURDATE(), INTERVAL 1 YEAR)";
            $date_format = '%Y-%m-%d';
            break;
        default:
            $date_condition = "t.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)";
            $date_format = '%Y-%m-%d';
    }
    
    // Query untuk stacked area chart data (per hari)
    $stmt_stacked_data = $pdo->query("
        SELECT 
            DATE_FORMAT(t.tanggal, '$date_format') as tanggal,
            js.nama_jenis,
            SUM(td.berat) as total_berat,
            SUM(td.nilai_uang) as total_nilai
        FROM transaksi t
        JOIN transaksi_detail td ON t.id = td.transaksi_id 
        JOIN jenis_sampah js ON td.jenis_sampah_id = js.id
        WHERE $date_condition
        GROUP BY DATE_FORMAT(t.tanggal, '$date_format'), js.id, js.nama_jenis
        ORDER BY tanggal ASC, js.urutan ASC
    ");
    $data_stacked = $stmt_stacked_data->fetchAll();
    
    header('Content-Type: application/json');
    echo json_encode($data_stacked);
    exit;
}

// Query untuk statistik dashboard dengan nilai uang
$stmt_total_nasabah = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'nasabah'");
$result_nasabah = $stmt_total_nasabah->fetch();
$total_nasabah = $result_nasabah['total'];

$stmt_total_transaksi = $pdo->query("SELECT COUNT(*) as total FROM transaksi");
$result_transaksi = $stmt_total_transaksi->fetch();
$total_transaksi = $result_transaksi['total'];

$stmt_total_berat = $pdo->query("SELECT SUM(td.berat) as total FROM transaksi_detail td");
$result_berat = $stmt_total_berat->fetch();
$total_berat = isset($result_berat['total']) ? $result_berat['total'] : 0;

$stmt_total_nilai = $pdo->query("SELECT SUM(td.nilai_uang) as total FROM transaksi_detail td");
$result_nilai = $stmt_total_nilai->fetch();
$total_nilai = isset($result_nilai['total']) ? $result_nilai['total'] : 0;

// Query transaksi terbaru dengan nilai uang
$stmt_recent = $pdo->query("
    SELECT t.*, u.nama_lengkap as nama_nasabah, 
           GROUP_CONCAT(CONCAT(js.nama_jenis, ': ', td.berat, 'kg') SEPARATOR ', ') as detail_sampah,
           SUM(td.berat) as total_berat_transaksi,
           t.total_nilai
    FROM transaksi t 
    JOIN users u ON t.nasabah_id = u.id 
    JOIN transaksi_detail td ON t.id = td.transaksi_id
    JOIN jenis_sampah js ON td.jenis_sampah_id = js.id
    GROUP BY t.id
    ORDER BY t.created_at DESC 
    LIMIT 10
");
$transaksi_terbaru = $stmt_recent->fetchAll();

// Query untuk stacked area chart data (7 hari terakhir per hari - default)
$stmt_stacked_data = $pdo->query("
    SELECT 
        DATE_FORMAT(t.tanggal, '%Y-%m-%d') as tanggal,
        js.nama_jenis,
        SUM(td.berat) as total_berat,
        SUM(td.nilai_uang) as total_nilai
    FROM transaksi t
    JOIN transaksi_detail td ON t.id = td.transaksi_id 
    JOIN jenis_sampah js ON td.jenis_sampah_id = js.id
    WHERE t.tanggal >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    GROUP BY DATE_FORMAT(t.tanggal, '%Y-%m-%d'), js.id, js.nama_jenis
    ORDER BY tanggal ASC, js.urutan ASC
");
$data_stacked = $stmt_stacked_data->fetchAll();

// Query untuk pie chart jenis sampah dengan nilai (real-time from DB)
$stmt_jenis_sampah = $pdo->query("
    SELECT 
        js.nama_jenis,
        js.harga_per_kg,
        SUM(td.berat) as total_berat,
        SUM(td.nilai_uang) as total_nilai,
        COUNT(td.id) as jumlah_transaksi
    FROM jenis_sampah js
    LEFT JOIN transaksi_detail td ON js.id = td.jenis_sampah_id
    WHERE td.id IS NOT NULL
    GROUP BY js.id, js.nama_jenis, js.harga_per_kg
    ORDER BY total_nilai DESC
");
$data_jenis_sampah = $stmt_jenis_sampah->fetchAll();

// Query untuk top nasabah aktif dengan nilai
$stmt_top_nasabah = $pdo->query("
    SELECT 
        u.nama_lengkap,
        u.unit_kerja,
        COUNT(DISTINCT t.id) as total_transaksi,
        SUM(td.berat) as total_berat,
        SUM(td.nilai_uang) as total_nilai
    FROM users u
    JOIN transaksi t ON u.id = t.nasabah_id
    JOIN transaksi_detail td ON t.id = td.transaksi_id
    WHERE u.role = 'nasabah'
    GROUP BY u.id
    ORDER BY total_nilai DESC
    LIMIT 5
");
$top_nasabah = $stmt_top_nasabah->fetchAll();

// Hitung nasabah aktif bulan ini
$stmt_active_this_month = $pdo->query("
    SELECT COUNT(DISTINCT t.nasabah_id) as total 
    FROM transaksi t 
    WHERE MONTH(t.tanggal) = MONTH(CURDATE()) 
    AND YEAR(t.tanggal) = YEAR(CURDATE())
");
$result_active = $stmt_active_this_month->fetch();
$nasabah_aktif_bulan_ini = $result_active['total'];
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Dashboard Admin - Bank Sampah Sadar Dosa</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/style.css" rel="stylesheet">
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>

    <!-- Meta tags -->
    <meta name="theme-color" content="#28a745">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo-nb.png">
</head>

<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <main class="main-content" id="main-content" role="main">
        <div class="container-fluid">
            <!-- Header -->
            <header
                class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center mb-4">
                <div class="mb-3 mb-md-0">
                    <h1 class="h2 fw-bold mb-1 text-primary">Dashboard Admin</h1>
                    <p class="text-muted mb-0">Selamat datang,
                        <?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?></p>
                </div>
                <div class="text-end">
                    <small class="text-muted">Terakhir update: <?php echo date('d M Y, H:i'); ?></small>
                </div>
            </header>

            <!-- Statistics Cards dengan nilai uang -->
            <section class="row g-3 g-md-4 mb-4" aria-label="Statistics">
                <div class="col-6 col-xl-3">
                    <div class="card stats-card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <h2 class="h4 fw-bold text-primary mb-1">
                                        <?php echo number_format($total_nasabah); ?></h2>
                                    <p class="text-muted mb-0 small">Total Nasabah</p>
                                </div>
                                <div class="bg-primary bg-opacity-10 rounded-circle p-3 d-flex align-items-center justify-content-center"
                                    style="width: 60px; height: 60px;">
                                    <i class="bi bi-people-fill text-primary fs-4" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="card stats-card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <h2 class="h4 fw-bold text-success mb-1">
                                        <?php echo number_format($total_transaksi); ?></h2>
                                    <p class="text-muted mb-0 small">Total Transaksi</p>
                                </div>
                                <div class="bg-success bg-opacity-10 rounded-circle p-3 d-flex align-items-center justify-content-center"
                                    style="width: 60px; height: 60px;">
                                    <i class="bi bi-arrow-repeat text-success fs-4" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="card stats-card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <h2 class="h4 fw-bold text-warning mb-1">
                                        <?php echo number_format($total_berat, 1); ?> kg</h2>
                                    <p class="text-muted mb-0 small">Total Sampah</p>
                                </div>
                                <div class="bg-warning bg-opacity-10 rounded-circle p-3 d-flex align-items-center justify-content-center"
                                    style="width: 60px; height: 60px;">
                                    <i class="bi bi-speedometer2 text-warning fs-4" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="col-6 col-xl-3">
                    <div class="card stats-card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="flex-grow-1">
                                    <h2 class="h5 fw-bold text-info mb-1"><?php echo formatRupiah($total_nilai); ?></h2>
                                    <p class="text-muted mb-0 small">Total Nilai Uang</p>
                                </div>
                                <div class="bg-info bg-opacity-10 rounded-circle p-3 d-flex align-items-center justify-content-center"
                                    style="width: 60px; height: 60px;">
                                    <i class="bi bi-currency-dollar text-info fs-4" aria-hidden="true"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <div class="row g-3 g-md-4">
                <!-- Stacked Area Chart - Tren Harian -->
                <div class="col-12 col-xl-8">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-success d-flex justify-content-between align-items-center">
                            <h2 class="h5 mb-0 fw-bold text-white">
                                <i class="bi bi-graph-up me-2"></i>Tren Pengumpulan Sampah Harian
                            </h2>
                            <div class="dropdown">
                                <button class="btn btn-light btn-sm dropdown-toggle" type="button"
                                    id="timeFilterDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                    <i class="bi bi-calendar-range me-1"></i><span id="currentFilter">7 Hari</span>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="timeFilterDropdown">
                                    <li><a class="dropdown-item time-filter" href="#" data-filter="7days">7 Hari</a>
                                    </li>
                                    <li><a class="dropdown-item time-filter" href="#" data-filter="6months">6 Bulan</a>
                                    </li>
                                    <li><a class="dropdown-item time-filter" href="#" data-filter="1year">1 Tahun</a>
                                    </li>
                                </ul>
                            </div>
                        </div>
                        <div class="card-body">
                            <div style="position: relative; height: 300px;">
                                <canvas id="stackedAreaChart" style="max-height: 300px;"></canvas>
                            </div>
                            <div class="text-center mt-2">
                                <div id="chartLoading" class="d-none">
                                    <div class="spinner-border spinner-border-sm text-success me-2" role="status"
                                        aria-hidden="true"></div>
                                    <small class="text-muted">Memuat data...</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pie Chart - Jenis Sampah dengan nilai -->
                <div class="col-12 col-xl-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-success">
                            <h2 class="h5 mb-0 fw-bold text-white">
                                <i class="bi bi-pie-chart me-2"></i>Distribusi Nilai per Jenis
                            </h2>
                        </div>
                        <div class="card-body">
                            <div style="position: relative; height: 300px;">
                                <canvas id="pieChart" style="max-height: 300px;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Top Nasabah dengan nilai -->
                <div class="col-12 col-xl-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-success">
                            <h2 class="h5 mb-0 fw-bold text-white">
                                <i class="bi bi-trophy me-2"></i>Top 5 Nasabah Aktif
                            </h2>
                        </div>
                        <div class="card-body">
                            <?php if (empty($top_nasabah)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-people fs-2 d-block mb-2"></i>
                                <p class="mb-0">Belum ada data</p>
                            </div>
                            <?php else: ?>
                            <?php $index = 1; foreach ($top_nasabah as $nasabah): ?>
                            <div
                                class="d-flex justify-content-between align-items-center py-2 <?php echo $index < count($top_nasabah) ? 'border-bottom' : ''; ?>">
                                <div class="d-flex align-items-center">
                                    <span
                                        class="badge bg-<?php echo $index == 1 ? 'warning' : ($index == 2 ? 'secondary' : ($index == 3 ? 'info' : 'success')); ?> me-3"><?php echo $index; ?></span>
                                    <div>
                                        <h6 class="mb-0"><?php echo htmlspecialchars($nasabah['nama_lengkap']); ?></h6>
                                        <small
                                            class="text-muted"><?php echo htmlspecialchars($nasabah['unit_kerja']); ?></small>
                                    </div>
                                </div>
                                <div class="text-end">
                                    <div class="fw-bold text-success">
                                        <?php echo formatRupiah($nasabah['total_nilai']); ?></div>
                                    <small class="text-muted"><?php echo number_format($nasabah['total_berat'], 1); ?>
                                        kg</small>
                                </div>
                            </div>
                            <?php $index++; endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Transaksi Terbaru dengan nilai -->
                <div class="col-12 col-xl-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-header bg-success">
                            <h2 class="h5 mb-0 fw-bold text-white">
                                <i class="bi bi-clock-history me-2"></i>Transaksi Terbaru
                            </h2>
                        </div>
                        <div class="card-body">
                            <?php if (empty($transaksi_terbaru)): ?>
                            <div class="text-center py-4 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2"></i>
                                <p class="mb-0">Belum ada transaksi</p>
                            </div>
                            <?php else: ?>
                            <div class="list-group list-group-flush">
                                <?php foreach (array_slice($transaksi_terbaru, 0, 5) as $transaksi): ?>
                                <div class="list-group-item px-0 py-3">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div class="flex-grow-1">
                                            <h6 class="mb-1"><?php echo htmlspecialchars($transaksi['nama_nasabah']); ?>
                                            </h6>
                                            <small
                                                class="text-muted d-block"><?php echo formatTanggal($transaksi['tanggal']); ?></small>
                                            <small
                                                class="text-muted"><?php echo number_format($transaksi['total_berat_transaksi'], 1); ?>
                                                kg</small>
                                        </div>
                                        <div class="text-end">
                                            <span
                                                class="badge bg-success fs-6"><?php echo formatRupiah($transaksi['total_nilai']); ?></span>
                                        </div>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/script.js"></script>

    <!-- Chart Data -->
    <script>
    // Data untuk charts dari PHP
    var stackedData = <?php echo json_encode($data_stacked); ?>;
    var jenisData = <?php echo json_encode($data_jenis_sampah); ?>;
    var currentFilter = '7days';

    // Initialize charts when DOM is loaded
    document.addEventListener('DOMContentLoaded', function() {
        initializeDashboardCharts();
        initializeTimeFilter();
    });
    </script>
</body>

</html>