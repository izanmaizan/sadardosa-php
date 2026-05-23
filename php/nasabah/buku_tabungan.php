<?php
require_once '../config.php';
requireNasabah();
define('NASABAH_ACCESS', true);

// Get user info
$stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute(array($_SESSION['user_id']));
$user_info = $stmt_user->fetch();

// Filter parameters
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : date('Y');
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';

// Build query conditions
$where_conditions = array("t.nasabah_id = ?");
$params = array($_SESSION['user_id']);

if (!empty($tahun)) {
    $where_conditions[] = "YEAR(t.tanggal) = ?";
    $params[] = $tahun;
}

if (!empty($bulan)) {
    $where_conditions[] = "MONTH(t.tanggal) = ?";
    $params[] = $bulan;
}

if (!empty($jenis)) {
    $where_conditions[] = "EXISTS (SELECT 1 FROM transaksi_detail td2 WHERE td2.transaksi_id = t.id AND td2.jenis_sampah_id = ? AND td2.berat > 0)";
    $params[] = $jenis;
}

$where_clause = implode(' AND ', $where_conditions);

// Get transactions with filters in Excel format dengan nilai uang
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
        SUM(CASE WHEN js.nama_jenis = 'Lain-lain' THEN td.berat ELSE 0 END) as lain_lain,
        SUM(CASE WHEN js.nama_jenis = 'Botol Plastik' THEN td.nilai_uang ELSE 0 END) as nilai_botol_plastik,
        SUM(CASE WHEN js.nama_jenis = 'Kardus' THEN td.nilai_uang ELSE 0 END) as nilai_kardus,
        SUM(CASE WHEN js.nama_jenis = 'Kertas' THEN td.nilai_uang ELSE 0 END) as nilai_kertas,
        SUM(CASE WHEN js.nama_jenis = 'Besi' THEN td.nilai_uang ELSE 0 END) as nilai_besi,
        SUM(CASE WHEN js.nama_jenis = 'Botol Infus' THEN td.nilai_uang ELSE 0 END) as nilai_botol_infus,
        SUM(CASE WHEN js.nama_jenis = 'Lain-lain' THEN td.nilai_uang ELSE 0 END) as nilai_lain_lain
    FROM transaksi t 
    JOIN transaksi_detail td ON t.id = td.transaksi_id
    JOIN jenis_sampah js ON td.jenis_sampah_id = js.id
    WHERE $where_clause
    GROUP BY t.id, t.tanggal, t.keterangan, t.total_nilai
    ORDER BY t.tanggal DESC, t.created_at DESC
");
$stmt_transaksi->execute($params);
$transaksi_list = $stmt_transaksi->fetchAll();

// Get summary statistics for filtered data dengan total nilai
$stmt_summary = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT t.id) as total_transaksi,
        SUM(td.berat) as total_berat,
        SUM(td.nilai_uang) as total_nilai_keseluruhan,
        SUM(CASE WHEN js.nama_jenis = 'Botol Plastik' THEN td.berat ELSE 0 END) as total_botol_plastik,
        SUM(CASE WHEN js.nama_jenis = 'Kardus' THEN td.berat ELSE 0 END) as total_kardus,
        SUM(CASE WHEN js.nama_jenis = 'Kertas' THEN td.berat ELSE 0 END) as total_kertas,
        SUM(CASE WHEN js.nama_jenis = 'Besi' THEN td.berat ELSE 0 END) as total_besi,
        SUM(CASE WHEN js.nama_jenis = 'Botol Infus' THEN td.berat ELSE 0 END) as total_botol_infus,
        SUM(CASE WHEN js.nama_jenis = 'Lain-lain' THEN td.berat ELSE 0 END) as total_lain_lain
    FROM transaksi t
    JOIN transaksi_detail td ON t.id = td.transaksi_id
    JOIN jenis_sampah js ON td.jenis_sampah_id = js.id
    WHERE $where_clause
");
$stmt_summary->execute($params);
$summary = $stmt_summary->fetch();

// Get available years
$stmt_years = $pdo->prepare("
    SELECT DISTINCT YEAR(t.tanggal) as tahun 
    FROM transaksi t
    WHERE t.nasabah_id = ? 
    ORDER BY tahun DESC
");
$stmt_years->execute(array($_SESSION['user_id']));
$available_years = $stmt_years->fetchAll();

// Get available jenis sampah
$stmt_jenis = $pdo->query("SELECT id, nama_jenis FROM jenis_sampah ORDER BY urutan");
$jenis_sampah_list = $stmt_jenis->fetchAll();

$bulan_nama = array(
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
);
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=5.0, user-scalable=yes">
    <title>Buku Tabungan - Bank Sampah Sadar Dosa</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/style.css" rel="stylesheet">

    <!-- Meta tags -->
    <meta name="theme-color" content="#2e7d32">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo-nb.png">

    <style>
    /* Perbaikan untuk navbar fixed positioning */
    body {
        padding-top: 80px;
        /* Sesuaikan dengan tinggi navbar */
    }

    /* Main content spacing */
    .main-content-wrapper {
        margin-top: 1rem;
        margin-bottom: 2rem;
    }

    /* Perbaikan untuk tabel responsive */
    .table-container {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        border-radius: 0.75rem;
        box-shadow: 0 0.125rem 0.25rem rgba(46, 125, 50, 0.075);
        border: 1px solid var(--border-color);
    }

    .table-responsive-custom {
        min-width: 1100px;
        width: 100%;
    }

    .table-responsive-custom th,
    .table-responsive-custom td {
        white-space: nowrap;
        vertical-align: middle;
        padding: 0.75rem 0.5rem;
    }

    /* Kolom widths untuk desktop */
    .table-responsive-custom th:first-child,
    .table-responsive-custom td:first-child {
        min-width: 50px;
        width: 50px;
    }

    .table-responsive-custom th:nth-child(2),
    .table-responsive-custom td:nth-child(2) {
        min-width: 120px;
        width: 120px;
    }

    .table-responsive-custom th:nth-child(3),
    .table-responsive-custom td:nth-child(3),
    .table-responsive-custom th:nth-child(4),
    .table-responsive-custom td:nth-child(4),
    .table-responsive-custom th:nth-child(5),
    .table-responsive-custom td:nth-child(5),
    .table-responsive-custom th:nth-child(6),
    .table-responsive-custom td:nth-child(6),
    .table-responsive-custom th:nth-child(7),
    .table-responsive-custom td:nth-child(7),
    .table-responsive-custom th:nth-child(8),
    .table-responsive-custom td:nth-child(8) {
        min-width: 85px;
        width: 85px;
        text-align: center;
    }

    .table-responsive-custom th:nth-child(9),
    .table-responsive-custom td:nth-child(9),
    .table-responsive-custom th:nth-child(10),
    .table-responsive-custom td:nth-child(10) {
        min-width: 100px;
        width: 100px;
        text-align: center;
    }

    /* Perbaikan font subtitle - diperbesar */
    .subtitle-improved {
        font-size: 1.1rem;
        color: #6c757d;
        font-weight: 400;
        line-height: 1.4;
        margin-bottom: 0 !important;
    }

    @media (max-width: 768px) {
        .subtitle-improved {
            font-size: 1rem;
            line-height: 1.3;
        }

        .table-responsive-custom {
            min-width: 1000px;
        }

        .table-responsive-custom th,
        .table-responsive-custom td {
            padding: 0.5rem 0.25rem;
            font-size: 0.875rem;
        }
    }

    @media (max-width: 575px) {
        .subtitle-improved {
            font-size: 0.95rem;
        }

        .table-responsive-custom {
            min-width: 950px;
        }

        .table-responsive-custom th,
        .table-responsive-custom td {
            padding: 0.375rem 0.125rem;
            font-size: 0.8rem;
        }
    }

    /* Print styles */
    @media print {
        body {
            padding-top: 0 !important;
            /* Hilangkan padding saat print */
        }

        .table-container {
            overflow: visible !important;
        }

        .table-responsive-custom {
            min-width: auto !important;
            width: 100% !important;
        }

        .table-responsive-custom th,
        .table-responsive-custom td {
            padding: 0.25rem !important;
            font-size: 10px !important;
        }

        .subtitle-improved {
            font-size: 14px !important;
        }
    }
    </style>
</head>

<body class="bg-light">
    <!-- Skip to main content link -->
    <a class="skip-link visually-hidden-focusable btn btn-success position-absolute" href="#main-content"
        style="top: 10px; left: 10px; z-index: 9999;">
        Skip to main content
    </a>

    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Print Header (Hidden by default, shown when printing) -->
    <div class="print-header text-center py-4 d-none">
        <h3 class="fw-bold">BUKU TABUNGAN NASABAH BANK SAMPAH "SADAR DOSA"</h3>
        <h5>RSUD Mohammad Natsir Solok</h5>
        <hr>
        <div class="row">
            <div class="col-6 text-start">
                <p><strong>Nama:</strong> <?php echo htmlspecialchars($user_info['nama_lengkap']); ?></p>
                <p><strong>Unit Kerja:</strong> <?php echo htmlspecialchars($user_info['unit_kerja']); ?></p>
            </div>
            <div class="col-6 text-end">
                <p><strong>Username:</strong> <?php echo htmlspecialchars($user_info['username']); ?></p>
                <p><strong>Periode:</strong>
                    <?php if ($bulan): ?>
                    <?php echo $bulan_nama[$bulan]; ?> <?php echo $tahun; ?>
                    <?php else: ?>
                    <?php echo $tahun; ?>
                    <?php endif; ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Main Content -->
    <main class="container main-content-wrapper" id="main-content" role="main">
        <!-- Header -->
        <header class="row mb-4 no-print">
            <div class="col-12 col-lg-8 mb-3 mb-lg-0">
                <h1 class="h2 fw-bold text-primary mb-2">
                    <i class="bi bi-book me-2" aria-hidden="true"></i>
                    Buku Tabungan Bank Sampah
                </h1>
                <p class="subtitle-improved">Riwayat lengkap transaksi penyetoran sampah Anda</p>
            </div>
            <div class="col-12 col-lg-4">
                <div class="d-flex flex-column flex-sm-row gap-2">
                    <button onclick="window.print()" class="btn btn-success flex-fill">
                        <i class="bi bi-printer me-1" aria-hidden="true"></i>
                        <span class="d-none d-sm-inline">Cetak</span>
                        <span class="d-sm-none">Print</span>
                    </button>
                    <button onclick="exportToCSV()" class="btn btn-info text-white flex-fill">
                        <i class="bi bi-file-earmark-csv me-1" aria-hidden="true"></i>
                        <span class="d-none d-sm-inline">Export CSV</span>
                        <span class="d-sm-none">CSV</span>
                    </button>
                </div>
            </div>
        </header>

        <!-- Filter Card -->
        <section class="card border-0 shadow-sm mb-4 no-print" aria-label="Filter Data">
            <div class="card-header bg-success">
                <h2 class="h5 fw-bold mb-0">
                    <i class="bi bi-funnel me-2 text-primary" aria-hidden="true"></i>Filter Data
                </h2>
            </div>
            <div class="card-body">
                <form method="GET" action="" class="row g-3">
                    <div class="col-6 col-md-3">
                        <label for="tahun" class="form-label fw-medium">Tahun</label>
                        <select class="form-select" id="tahun" name="tahun">
                            <option value="">Semua Tahun</option>
                            <?php foreach ($available_years as $year): ?>
                            <option value="<?php echo $year['tahun']; ?>"
                                <?php echo ($tahun == $year['tahun']) ? 'selected' : ''; ?>>
                                <?php echo $year['tahun']; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6 col-md-3">
                        <label for="bulan" class="form-label fw-medium">Bulan</label>
                        <select class="form-select" id="bulan" name="bulan">
                            <option value="">Semua Bulan</option>
                            <?php foreach ($bulan_nama as $num => $nama): ?>
                            <option value="<?php echo $num; ?>" <?php echo ($bulan == $num) ? 'selected' : ''; ?>>
                                <?php echo $nama; ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-8 col-md-4">
                        <label for="jenis" class="form-label fw-medium">Jenis Sampah</label>
                        <select class="form-select" id="jenis" name="jenis">
                            <option value="">Semua Jenis</option>
                            <?php foreach ($jenis_sampah_list as $js): ?>
                            <option value="<?php echo $js['id']; ?>"
                                <?php echo ($jenis == $js['id']) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($js['nama_jenis']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-4 col-md-2 d-flex align-items-end">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-search me-1 d-none d-md-inline" aria-hidden="true"></i>
                            <span class="d-none d-md-inline">Filter</span>
                            <span class="d-md-none">Go</span>
                        </button>
                    </div>
                </form>
            </div>
        </section>

        <!-- Summary Cards -->
        <section class="row g-3 g-md-4 mb-4" aria-label="Summary Statistics">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <h3 class="h4 fw-bold text-primary mb-1">
                            <?php echo number_format(isset($summary['total_transaksi']) ? $summary['total_transaksi'] : 0); ?>
                        </h3>
                        <p class="text-muted mb-0 small">Total Transaksi</p>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <h3 class="h4 fw-bold text-warning mb-1">
                            <?php echo number_format(isset($summary['total_berat']) ? $summary['total_berat'] : 0, 1); ?>
                            kg
                        </h3>
                        <p class="text-muted mb-0 small">Total Berat Sampah</p>
                    </div>
                </div>
            </div>
            <div class="col-12 col-md-6">
                <div class="card border-0 shadow-sm h-100">
                    <div class="card-body text-center">
                        <h3 class="h4 fw-bold text-success mb-1">
                            <?php echo formatRupiah(isset($summary['total_nilai_keseluruhan']) ? $summary['total_nilai_keseluruhan'] : 0); ?>
                        </h3>
                        <p class="text-muted mb-0 small">Total Nilai Tabungan</p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Transactions Table -->
        <section class="card border-0 shadow-sm" aria-label="Transaction Data">
            <div
                class="card-header bg-success d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center">
                <h2 class="h5 mb-2 mb-sm-0 fw-bold">
                    <i class="bi bi-book me-2 text-success" aria-hidden="true"></i>
                    Buku Tabungan Nasabah Bank Sampah "Sadar Dosa"
                    <?php if (!empty($tahun) || !empty($bulan) || !empty($jenis)): ?>
                    <small class="text-muted">(Terfilter)</small>
                    <?php endif; ?>
                </h2>
                <?php if (!empty($transaksi_list)): ?>
                <small class="text-muted">
                    <?php echo count($transaksi_list); ?> transaksi ditemukan
                </small>
                <?php endif; ?>
            </div>
            <div class="card-body p-0">
                <?php if (empty($transaksi_list)): ?>
                <div class="text-center py-5 text-muted">
                    <i class="bi bi-inbox fs-1 d-block mb-3" aria-hidden="true"></i>
                    <h3 class="h6">Tidak Ada Data</h3>
                    <p class="mb-0">
                        <?php if (!empty($tahun) || !empty($bulan) || !empty($jenis)): ?>
                        Tidak ada transaksi sesuai filter yang dipilih
                        <?php else: ?>
                        Anda belum memiliki transaksi penyetoran sampah
                        <?php endif; ?>
                    </p>
                </div>
                <?php else: ?>
                <div class="table-container">
                    <table class="table table-hover table-responsive-custom mb-0" id="tabunganTable"
                        data-user-name="<?php echo htmlspecialchars($user_info['nama_lengkap']); ?>"
                        data-user-username="<?php echo htmlspecialchars($user_info['username']); ?>"
                        data-user-unit="<?php echo htmlspecialchars($user_info['unit_kerja']); ?>" role="table">
                        <thead class="table-success">
                            <tr>
                                <th rowspan="2" class="align-middle text-center">#</th>
                                <th rowspan="2" class="align-middle">Tanggal</th>
                                <th colspan="6" class="text-center">Jenis Sampah (kg)</th>
                                <th rowspan="2" class="align-middle text-center">Total<br>(kg)</th>
                                <th rowspan="2" class="align-middle text-center">Total<br>Nilai</th>
                            </tr>
                            <tr>
                                <th class="text-center small">
                                    Botol<br>Plastik
                                </th>
                                <th class="text-center small">Kardus</th>
                                <th class="text-center small">Kertas</th>
                                <th class="text-center small">Besi</th>
                                <th class="text-center small">
                                    Botol<br>Infus
                                </th>
                                <th class="text-center small">Lainnya</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $index = 1; foreach ($transaksi_list as $transaksi): ?>
                            <tr>
                                <td class="text-center"><?php echo $index++; ?></td>
                                <td>
                                    <div class="fw-medium"><?php echo formatTanggal($transaksi['tanggal']); ?></div>
                                </td>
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
                        <tfoot class="table-success">
                            <tr class="fw-bold">
                                <td colspan="2" class="text-center">TOTAL</td>
                                <td class="text-center">
                                    <?php echo isset($summary['total_botol_plastik']) && $summary['total_botol_plastik'] > 0 ? number_format($summary['total_botol_plastik'], 1) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo isset($summary['total_kardus']) && $summary['total_kardus'] > 0 ? number_format($summary['total_kardus'], 1) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo isset($summary['total_kertas']) && $summary['total_kertas'] > 0 ? number_format($summary['total_kertas'], 1) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo isset($summary['total_besi']) && $summary['total_besi'] > 0 ? number_format($summary['total_besi'], 1) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo isset($summary['total_botol_infus']) && $summary['total_botol_infus'] > 0 ? number_format($summary['total_botol_infus'], 1) : '-'; ?>
                                </td>
                                <td class="text-center">
                                    <?php echo isset($summary['total_lain_lain']) && $summary['total_lain_lain'] > 0 ? number_format($summary['total_lain_lain'], 1) : '-'; ?>
                                </td>
                                <td class="text-warning text-center">
                                    <?php echo number_format($summary['total_berat'], 1); ?></td>
                                <td class="text-success text-center">
                                    <?php echo formatRupiah($summary['total_nilai_keseluruhan']); ?></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
                <?php endif; ?>
            </div>
        </section>

        <!-- Summary Info for Print -->
        <div class="mt-4 d-none print-summary">
            <div class="row">
                <div class="col-6">
                    <p><strong>Total Transaksi:</strong>
                        <?php echo number_format(isset($summary['total_transaksi']) ? $summary['total_transaksi'] : 0); ?>
                    </p>
                    <p><strong>Total Berat:</strong>
                        <?php echo number_format(isset($summary['total_berat']) ? $summary['total_berat'] : 0, 1); ?> kg
                    </p>
                    <p><strong>Total Nilai:</strong>
                        <?php echo formatRupiah(isset($summary['total_nilai_keseluruhan']) ? $summary['total_nilai_keseluruhan'] : 0); ?>
                    </p>
                </div>
                <div class="col-6 text-end">
                    <p><strong>Periode:</strong>
                        <?php if ($bulan): ?>
                        <?php echo $bulan_nama[$bulan]; ?> <?php echo $tahun; ?>
                        <?php elseif ($tahun): ?>
                        Tahun <?php echo $tahun; ?>
                        <?php else: ?>
                        Semua Periode
                        <?php endif; ?>
                    </p>
                    <p><strong>Dicetak pada:</strong> <?php echo formatTanggal(date('Y-m-d')); ?></p>
                </div>
            </div>
            <div class="text-center mt-5">
                <p>Bank Sampah Sadar Dosa<br>RSUD Mohammad Natsir Solok</p>
            </div>
        </div>
    </main>

    <!-- Scripts -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/script.js"></script>

    <!-- Navbar height adjustment script -->
    <script>
    // Adjust body padding based on actual navbar height
    function adjustBodyPadding() {
        const navbar = document.querySelector('.navbar');
        if (navbar) {
            const navbarHeight = navbar.offsetHeight;
            document.body.style.paddingTop = (navbarHeight + 10) + 'px';
        }
    }

    // Run on load and resize
    window.addEventListener('load', adjustBodyPadding);
    window.addEventListener('resize', adjustBodyPadding);
    </script>

    <!-- Print Optimization -->
    <script>
    // Enhanced print functionality
    window.addEventListener('beforeprint', function() {
        document.querySelector('.print-header').classList.remove('d-none');
        document.querySelector('.print-summary').classList.remove('d-none');
        document.querySelectorAll('.no-print').forEach(function(el) {
            el.style.display = 'none';
        });

        // Optimize table for printing
        const table = document.querySelector('.table-responsive-custom');
        if (table) {
            table.style.fontSize = '10px';
            table.style.width = '100%';
        }
    });

    window.addEventListener('afterprint', function() {
        document.querySelector('.print-header').classList.add('d-none');
        document.querySelector('.print-summary').classList.add('d-none');
        document.querySelectorAll('.no-print').forEach(function(el) {
            el.style.display = '';
        });

        // Restore table styles
        const table = document.querySelector('.table-responsive-custom');
        if (table) {
            table.style.fontSize = '';
            table.style.width = '';
        }
    });
    </script>
</body>

</html>