<?php
require_once '../config.php';
requireNasabah();

// Get user info
$stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute(array($_SESSION['user_id']));
$user_info = $stmt_user->fetch();

// Get statistik nasabah dengan nilai uang
$stmt_stats = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT t.id) as total_transaksi,
        SUM(td.berat) as total_berat,
        SUM(td.nilai_uang) as total_nilai,
        MAX(t.tanggal) as transaksi_terakhir
    FROM transaksi t
    JOIN transaksi_detail td ON t.id = td.transaksi_id
    WHERE t.nasabah_id = ?
");
$stmt_stats->execute(array($_SESSION['user_id']));
$stats = $stmt_stats->fetch();

// Get transaksi terbaru dengan format seperti tabel excel dan nilai uang
$stmt_transaksi = $pdo->prepare("
    SELECT 
        t.id,
        t.tanggal,
        t.keterangan,
        t.total_nilai,
        SUM(td.berat) as total_berat_transaksi,
        SUM(CASE WHEN js.nama_jenis = 'Botol Plastik' THEN td.berat ELSE 0 END) as botol_plastik,
        SUM(CASE WHEN js.nama_jenis = 'Kardus' THEN td.berat ELSE 0 END) as kardus,
        SUM(CASE WHEN js.nama_jenis = 'Kertas' THEN td.berat ELSE 0 END) as kertas,
        SUM(CASE WHEN js.nama_jenis = 'Besi' THEN td.berat ELSE 0 END) as besi,
        SUM(CASE WHEN js.nama_jenis = 'Botol Infus' THEN td.berat ELSE 0 END) as botol_infus,
        SUM(CASE WHEN js.nama_jenis = 'Lain-lain' THEN td.berat ELSE 0 END) as lain_lain
    FROM transaksi t 
    JOIN transaksi_detail td ON t.id = td.transaksi_id
    JOIN jenis_sampah js ON td.jenis_sampah_id = js.id
    WHERE t.nasabah_id = ? 
    GROUP BY t.id, t.tanggal, t.keterangan, t.total_nilai
    ORDER BY t.tanggal DESC, t.created_at DESC
    LIMIT 10
");
$stmt_transaksi->execute(array($_SESSION['user_id']));
$transaksi_terbaru = $stmt_transaksi->fetchAll();

// Get statistik per jenis sampah dengan nilai
$stmt_jenis_stats = $pdo->prepare("
    SELECT 
        js.nama_jenis,
        js.harga_per_kg,
        COUNT(td.id) as total_transaksi,
        SUM(td.berat) as total_berat,
        SUM(td.nilai_uang) as total_nilai
    FROM jenis_sampah js
    JOIN transaksi_detail td ON js.id = td.jenis_sampah_id
    JOIN transaksi t ON td.transaksi_id = t.id
    WHERE t.nasabah_id = ? 
    GROUP BY js.id, js.nama_jenis, js.harga_per_kg
    ORDER BY total_nilai DESC
");
$stmt_jenis_stats->execute(array($_SESSION['user_id']));
$jenis_stats = $stmt_jenis_stats->fetchAll();

// Get data untuk chart (6 bulan terakhir) dengan nilai
$stmt_chart = $pdo->prepare("
    SELECT 
        DATE_FORMAT(t.tanggal, '%Y-%m') as bulan,
        SUM(td.berat) as total_berat,
        SUM(td.nilai_uang) as total_nilai,
        COUNT(DISTINCT t.id) as total_transaksi
    FROM transaksi t
    JOIN transaksi_detail td ON t.id = td.transaksi_id
    WHERE t.nasabah_id = ? AND t.tanggal >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY DATE_FORMAT(t.tanggal, '%Y-%m')
    ORDER BY bulan ASC
");
$stmt_chart->execute(array($_SESSION['user_id']));
$chart_data = $stmt_chart->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Nasabah - Bank Sampah Sadar Dosa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    <link rel="icon" type="image/x-icon" href="../assets/images/logo-nb.png">
</head>

<body class="bg-light">
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand" href="../index.php">
                <i class="bi bi-recycle me-2"></i>Bank Sampah Sadar Dosa
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="../index.php">Beranda</a>
                    </li>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i
                                class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($user_info['nama_lengkap']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <li><a class="dropdown-item" href="dashboard.php">Dashboard</a></li>
                            <li><a class="dropdown-item" href="buku_tabungan.php">Buku Tabungan Lengkap</a></li>
                            <li><a class="dropdown-item" href="profile.php">Profil Saya</a></li>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item" href="../logout.php">Logout</a></li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <div class="container my-4">
        <!-- Header -->
        <div class="row mb-4">
            <div class="col-12">
                <h2 class="fw-bold">Dashboard Nasabah</h2>
                <p class="text-muted">Selamat datang di sistem bank sampah</p>
            </div>
        </div>

        <div class="row g-4">
            <!-- Profile Card -->
            <div class="col-lg-4">
                <div class="card profile-card border-0 shadow-sm">
                    <div class="card-body text-center p-4">
                        <div class="bg-white bg-opacity-20 rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                            style="width: 80px; height: 80px;">
                            <i class="bi bi-person-fill text-white" style="font-size: 2rem;"></i>
                        </div>
                        <h5 class="fw-bold"><?php echo htmlspecialchars($user_info['nama_lengkap']); ?></h5>
                        <p class="mb-2">Username: @<?php echo htmlspecialchars($user_info['username']); ?></p>
                        <p class="mb-0"><i
                                class="bi bi-building me-1"></i><?php echo htmlspecialchars($user_info['unit_kerja']); ?>
                        </p>
                    </div>
                </div>
            </div>

            <!-- Statistics Cards dengan nilai uang -->
            <div class="col-lg-8">
                <div class="row g-3">
                    <div class="col-md-4">
                        <div class="card stats-card primary border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <h3 class="fw-bold text-primary mb-1">
                                            <?php echo number_format($stats['total_transaksi'] ? $stats['total_transaksi'] : 0); ?>
                                        </h3>
                                        <p class="text-muted mb-0">Total Transaksi</p>
                                    </div>
                                    <div class="bg-primary bg-gradient rounded-circle p-3">
                                        <i class="bi bi-arrow-repeat text-white fs-4"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stats-card warning border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <h3 class="fw-bold text-warning mb-1">
                                            <?php echo number_format($stats['total_berat'] ? $stats['total_berat'] : 0, 1); ?>
                                            kg</h3>
                                        <p class="text-muted mb-0">Total Sampah</p>
                                    </div>
                                    <div class="bg-warning bg-gradient rounded-circle p-3">
                                        <i class="bi bi-speedometer2 text-white fs-4"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="card stats-card success border-0 shadow-sm h-100">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <h3 class="fw-bold text-success mb-1">
                                            <?php echo formatRupiah($stats['total_nilai'] ? $stats['total_nilai'] : 0); ?>
                                        </h3>
                                        <p class="text-muted mb-0">Total Nilai</p>
                                    </div>
                                    <div class="bg-success bg-gradient rounded-circle p-3">
                                        <i class="bi bi-currency-dollar text-white fs-4"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transaksi Terakhir Info -->
                <div class="row g-3 mt-2">
                    <div class="col-12">
                        <div class="card stats-card info border-0 shadow-sm">
                            <div class="card-body">
                                <div class="d-flex align-items-center">
                                    <div class="flex-grow-1">
                                        <p class="fw-bold text-info mb-1">
                                            <?php echo $stats['transaksi_terakhir'] ? formatTanggal($stats['transaksi_terakhir']) : 'Belum ada'; ?>
                                        </p>
                                        <p class="text-muted mb-0">Transaksi Terakhir</p>
                                    </div>
                                    <div class="bg-info bg-gradient rounded-circle p-3">
                                        <i class="bi bi-calendar-check text-white fs-4"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-4 mt-2">
            <!-- Chart Bulanan dengan nilai -->
            <div class="col-lg-8">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-bold">Grafik Penyetoran Sampah (6 Bulan Terakhir)</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($chart_data)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-graph-up fs-1 d-block mb-3"></i>
                            <p>Belum ada data untuk ditampilkan</p>
                        </div>
                        <?php else: ?>
                        <canvas id="tabunganChart" height="300"></canvas>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Statistik per Jenis dengan harga -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-bold">Sampah per Jenis</h5>
                    </div>
                    <div class="card-body">
                        <?php if (empty($jenis_stats)): ?>
                        <div class="text-center py-4 text-muted">
                            <i class="bi bi-recycle fs-2 d-block mb-2"></i>
                            <p class="mb-0">Belum ada data</p>
                        </div>
                        <?php else: ?>
                        <?php foreach ($jenis_stats as $jenis): ?>
                        <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                            <div>
                                <h6 class="mb-0"><?php echo htmlspecialchars($jenis['nama_jenis']); ?></h6>
                                <small class="text-muted"><?php echo number_format($jenis['total_berat'], 1); ?> kg ×
                                    <?php echo formatRupiah($jenis['harga_per_kg']); ?></small>
                            </div>
                            <div class="text-end">
                                <span class="badge bg-success"><?php echo formatRupiah($jenis['total_nilai']); ?></span>
                                <div><small
                                        class="text-muted"><?php echo number_format($jenis['total_transaksi']); ?>x</small>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Buku Tabungan Terbaru (Format Excel) dengan nilai -->
            <div class="col-12">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <h5 class="mb-0 fw-bold">Buku Tabungan Terbaru</h5>
                        <a href="buku_tabungan.php" class="btn btn-outline-success btn-sm">
                            <i class="bi bi-book me-1"></i>Lihat Semua
                        </a>
                    </div>
                    <div class="card-body p-0">
                        <?php if (empty($transaksi_terbaru)): ?>
                        <div class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                            <h6>Belum Ada Transaksi</h6>
                            <p class="mb-0">Anda belum memiliki transaksi penyetoran sampah</p>
                        </div>
                        <?php else: ?>
                        <div class="table-responsive table-container">
                            <table class="table table-hover mb-0">
                                <thead class="table-success sticky-top">
                                    <tr>
                                        <th rowspan="2" class="align-middle">No.</th>
                                        <th rowspan="2" class="align-middle">Tanggal</th>
                                        <th colspan="6" class="text-center">Jenis Sampah (kg)</th>
                                        <th rowspan="2" class="align-middle">Berat (Kg)</th>
                                        <th rowspan="2" class="align-middle">Nilai</th>
                                    </tr>
                                    <tr>
                                        <th class="sampah-column">Botol Plastik</th>
                                        <th class="sampah-column">Kardus</th>
                                        <th class="sampah-column">Kertas</th>
                                        <th class="sampah-column">Besi</th>
                                        <th class="sampah-column">Botol Infus</th>
                                        <th class="sampah-column">Lain-lain</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($transaksi_terbaru as $index => $transaksi): ?>
                                    <tr>
                                        <td><?php echo $index + 1; ?></td>
                                        <td><?php echo formatTanggal($transaksi['tanggal']); ?></td>
                                        <td class="text-center">
                                            <?php echo $transaksi['botol_plastik'] > 0 ? number_format($transaksi['botol_plastik'], 1) : '-'; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php echo $transaksi['kardus'] > 0 ? number_format($transaksi['kardus'], 1) : '-'; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php echo $transaksi['kertas'] > 0 ? number_format($transaksi['kertas'], 1) : '-'; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php echo $transaksi['besi'] > 0 ? number_format($transaksi['besi'], 1) : '-'; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php echo $transaksi['botol_infus'] > 0 ? number_format($transaksi['botol_infus'], 1) : '-'; ?>
                                        </td>
                                        <td class="text-center">
                                            <?php echo $transaksi['lain_lain'] > 0 ? number_format($transaksi['lain_lain'], 1) : '-'; ?>
                                        </td>
                                        <td class="fw-bold text-warning text-center">
                                            <?php echo number_format($transaksi['total_berat_transaksi'], 1); ?>
                                        </td>
                                        <td class="fw-bold text-success text-center">
                                            <?php echo formatRupiah($transaksi['total_nilai']); ?>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/script.js"></script>

    <?php if (!empty($chart_data)): ?>
    <script>
    // Data untuk chart dari PHP
    const chartData = <?php echo json_encode($chart_data); ?>;

    // Dual axis chart untuk berat dan nilai
    if (chartData && chartData.length > 0) {
        const ctx = document.getElementById('tabunganChart').getContext('2d');

        const labels = chartData.map(item => {
            const date = new Date(item.bulan + '-01');
            return date.toLocaleDateString('id-ID', {
                month: 'short',
                year: 'numeric'
            });
        });

        const beratData = chartData.map(item => parseFloat(item.total_berat) || 0);
        const nilaiData = chartData.map(item => parseFloat(item.total_nilai) || 0);

        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Berat Sampah (kg)',
                    data: beratData,
                    borderColor: '#f39c12',
                    backgroundColor: 'rgba(243, 156, 18, 0.1)',
                    yAxisID: 'y',
                    tension: 0.4,
                    fill: true
                }, {
                    label: 'Nilai (Rp)',
                    data: nilaiData,
                    borderColor: '#28a745',
                    backgroundColor: 'rgba(40, 167, 69, 0.1)',
                    yAxisID: 'y1',
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                plugins: {
                    title: {
                        display: false
                    },
                    legend: {
                        display: true,
                        position: 'top'
                    }
                },
                scales: {
                    x: {
                        display: true,
                        title: {
                            display: true,
                            text: 'Bulan'
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Berat (kg)',
                            color: '#f39c12'
                        },
                        ticks: {
                            color: '#f39c12'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Nilai (Rp)',
                            color: '#28a745'
                        },
                        ticks: {
                            color: '#28a745',
                            callback: function(value) {
                                return 'Rp ' + new Intl.NumberFormat('id-ID').format(value);
                            }
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    },
                }
            }
        });
    }
    </script>
    <?php endif; ?>
</body>

</html>