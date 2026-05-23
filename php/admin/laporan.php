<?php
require_once '../config.php';
requireAdmin();

// Define admin access untuk include files
define('ADMIN_ACCESS', true);

// Filter parameters
$tahun = isset($_GET['tahun']) ? $_GET['tahun'] : '';
$bulan = isset($_GET['bulan']) ? $_GET['bulan'] : '';
$nasabah_id = isset($_GET['nasabah_id']) ? $_GET['nasabah_id'] : '';
$jenis = isset($_GET['jenis']) ? $_GET['jenis'] : '';

// Build query conditions
$where_conditions = array("1=1");
$params = array();

if (!empty($tahun)) {
    $where_conditions[] = "YEAR(t.tanggal) = ?";
    $params[] = $tahun;
}

if (!empty($bulan)) {
    $where_conditions[] = "MONTH(t.tanggal) = ?";
    $params[] = $bulan;
}

if (!empty($nasabah_id)) {
    $where_conditions[] = "t.nasabah_id = ?";
    $params[] = $nasabah_id;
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
        u.nama_lengkap as nama_nasabah, 
        u.unit_kerja,
        SUM(td.berat) as total_berat_transaksi,
        SUM(CASE WHEN js.nama_jenis = 'Botol Plastik' THEN td.berat ELSE 0 END) as botol_plastik,
        SUM(CASE WHEN js.nama_jenis = 'Kardus' THEN td.berat ELSE 0 END) as kardus,
        SUM(CASE WHEN js.nama_jenis = 'Kertas' THEN td.berat ELSE 0 END) as kertas,
        SUM(CASE WHEN js.nama_jenis = 'Besi' THEN td.berat ELSE 0 END) as besi,
        SUM(CASE WHEN js.nama_jenis = 'Botol Infus' THEN td.berat ELSE 0 END) as botol_infus,
        SUM(CASE WHEN js.nama_jenis = 'Lain-lain' THEN td.berat ELSE 0 END) as lain_lain
    FROM transaksi t 
    JOIN users u ON t.nasabah_id = u.id
    JOIN transaksi_detail td ON t.id = td.transaksi_id
    JOIN jenis_sampah js ON td.jenis_sampah_id = js.id
    WHERE $where_clause
    GROUP BY t.id, t.tanggal, t.keterangan, t.total_nilai, u.nama_lengkap, u.unit_kerja
    ORDER BY t.tanggal DESC, t.created_at DESC
");
$stmt_transaksi->execute($params);
$transaksi_list = $stmt_transaksi->fetchAll();

// Get summary statistics dengan nilai uang
$stmt_summary = $pdo->prepare("
    SELECT 
        COUNT(DISTINCT t.id) as total_transaksi,
        SUM(td.berat) as total_berat,
        SUM(td.nilai_uang) as total_nilai_keseluruhan,
        COUNT(DISTINCT t.nasabah_id) as total_nasabah_aktif,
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

// Get summary by jenis sampah dengan nilai
$stmt_jenis_summary = $pdo->prepare("
    SELECT 
        js.nama_jenis,
        js.harga_per_kg,
        COUNT(td.id) as total_transaksi,
        SUM(td.berat) as total_berat,
        SUM(td.nilai_uang) as total_nilai
    FROM jenis_sampah js
    LEFT JOIN transaksi_detail td ON js.id = td.jenis_sampah_id
    LEFT JOIN transaksi t ON td.transaksi_id = t.id
    WHERE js.id IN (SELECT DISTINCT jenis_sampah_id FROM transaksi_detail) 
    " . (!empty($where_clause) && $where_clause != "1=1" ? " AND ($where_clause)" : "") . "
    GROUP BY js.id, js.nama_jenis, js.harga_per_kg
    ORDER BY total_nilai DESC
");

if (!empty($where_clause) && $where_clause != "1=1") {
    $stmt_jenis_summary->execute($params);
} else {
    $stmt_jenis_summary->execute();
}
$jenis_summary = $stmt_jenis_summary->fetchAll();

// Get summary by nasabah (top 10) dengan nilai
$stmt_nasabah_summary = $pdo->prepare("
    SELECT 
        u.nama_lengkap,
        u.unit_kerja,
        COUNT(DISTINCT t.id) as total_transaksi,
        SUM(td.berat) as total_berat,
        SUM(td.nilai_uang) as total_nilai
    FROM users u
    JOIN transaksi t ON u.id = t.nasabah_id
    JOIN transaksi_detail td ON t.id = td.transaksi_id
    WHERE $where_clause
    GROUP BY u.id, u.nama_lengkap, u.unit_kerja
    ORDER BY total_nilai DESC
    LIMIT 10
");
$stmt_nasabah_summary->execute($params);
$nasabah_summary = $stmt_nasabah_summary->fetchAll();

// Get available years
$stmt_years = $pdo->query("SELECT DISTINCT YEAR(tanggal) as tahun FROM transaksi ORDER BY tahun DESC");
$available_years = $stmt_years->fetchAll();

// Get list nasabah
$stmt_nasabah = $pdo->query("SELECT id, nama_lengkap, unit_kerja FROM users WHERE role = 'nasabah' ORDER BY nama_lengkap");
$list_nasabah = $stmt_nasabah->fetchAll();

// Get list jenis sampah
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
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Laporan - Bank Sampah Sadar Dosa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
    <style>
    /* Additional styles for layout compatibility */
    .main-content {
        margin-left: 250px;
        transition: margin-left 0.3s ease;
        min-height: 100vh;
        padding-top: 0;
        width: calc(100vw - 250px);
    }

    .main-content.sidebar-collapsed {
        margin-left: 70px;
        width: calc(100vw - 70px);
    }

    .sidebar {
        width: 250px !important;
    }

    .sidebar.collapsed {
        width: 70px !important;
    }

    @media (max-width: 768px) {
        .main-content {
            margin-left: 0;
            width: 100vw;
        }

        .main-content.sidebar-collapsed {
            margin-left: 0;
            width: 100vw;
        }
    }

    @media print {
        .no-print {
            display: none !important;
        }

        .main-content {
            margin-left: 0 !important;
        }

        .print-header {
            display: block !important;
        }
    }

    .print-header {
        display: none;
    }

    .stats-card {
        transition: transform 0.2s ease;
    }

    .stats-card:hover {
        transform: translateY(-2px);
    }

    .table-container {
        max-height: 600px;
        overflow-y: auto;
    }

    .sticky-top {
        position: sticky;
        top: 0;
        z-index: 10;
    }

    .sampah-column {
        min-width: 100px;
        text-align: center;
    }
    </style>
    <link rel="icon" type="image/x-icon" href="../assets/images/logo-nb.png">
</head>

<body>
    <!-- Include Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <div class="container-fluid">
        <div class="row">
            <!-- Include Sidebar -->
            <?php include 'includes/sidebar.php'; ?>

            <!-- Main Content -->
            <div class="main-content" id="mainContent">
                <div class="container-fluid p-4">
                    <!-- Header -->
                    <div class="d-flex justify-content-between align-items-center mb-4 no-print">
                        <div>
                            <h2 class="fw-bold">Laporan Bank Sampah</h2>
                            <p class="text-muted mb-0">Laporan lengkap transaksi dan statistik penyetoran sampah</p>
                        </div>
                        <div>
                            <button onclick="window.print()" class="btn btn-success me-2">
                                <i class="bi bi-printer me-1"></i>Cetak
                            </button>
                            <button onclick="exportToCSV()" class="btn btn-info text-white">
                                <i class="bi bi-file-earmark-csv me-1"></i>Export CSV
                            </button>
                        </div>
                    </div>

                    <!-- Filter Card -->
                    <div class="card border-0 shadow-sm mb-4 no-print">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0 fw-bold">
                                <i class="bi bi-funnel me-2"></i>Filter Laporan
                            </h5>
                        </div>
                        <div class="card-body">
                            <form method="GET" action="">
                                <div class="row g-3">
                                    <div class="col-md-2">
                                        <label for="tahun" class="form-label">Tahun</label>
                                        <select class="form-select" id="tahun" name="tahun">
                                            <option value="">Semua</option>
                                            <?php foreach ($available_years as $year): ?>
                                            <option value="<?php echo $year['tahun']; ?>"
                                                <?php echo ($tahun == $year['tahun']) ? 'selected' : ''; ?>>
                                                <?php echo $year['tahun']; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-2">
                                        <label for="bulan" class="form-label">Bulan</label>
                                        <select class="form-select" id="bulan" name="bulan">
                                            <option value="">Semua</option>
                                            <?php foreach ($bulan_nama as $num => $nama): ?>
                                            <option value="<?php echo $num; ?>"
                                                <?php echo ($bulan == $num) ? 'selected' : ''; ?>>
                                                <?php echo $nama; ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="nasabah_id" class="form-label">Nasabah</label>
                                        <select class="form-select" id="nasabah_id" name="nasabah_id">
                                            <option value="">Semua Nasabah</option>
                                            <?php foreach ($list_nasabah as $nasabah): ?>
                                            <option value="<?php echo $nasabah['id']; ?>"
                                                <?php echo ($nasabah_id == $nasabah['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($nasabah['nama_lengkap']); ?>
                                                (<?php echo htmlspecialchars($nasabah['unit_kerja']); ?>)
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label for="jenis" class="form-label">Jenis Sampah</label>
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
                                    <div class="col-md-2 d-flex align-items-end">
                                        <button type="submit" class="btn btn-primary w-100">
                                            <i class="bi bi-search me-1"></i>Filter
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Print Header -->
                    <div class="text-center mb-4 print-header">
                        <h3 class="fw-bold">LAPORAN BANK SAMPAH SADAR DOSA</h3>
                        <h5>RSUD Mohammad Natsir Solok</h5>
                        <p>Periode:
                            <?php if ($bulan): ?>
                            <?php echo $bulan_nama[$bulan]; ?> <?php echo $tahun; ?>
                            <?php elseif ($tahun): ?>
                            Tahun <?php echo $tahun; ?>
                            <?php else: ?>
                            Semua Periode
                            <?php endif; ?>
                        </p>
                        <hr>
                    </div>

                    <!-- Summary Statistics dengan nilai uang -->
                    <div class="row g-4 mb-4">
                        <div class="col-lg-3 col-md-6">
                            <div class="card stats-card primary border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h3 class="fw-bold text-primary mb-1">
                                                <?php echo number_format(isset($summary['total_transaksi']) ? $summary['total_transaksi'] : 0); ?>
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
                        <div class="col-lg-3 col-md-6">
                            <div class="card stats-card success border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h3 class="fw-bold text-success mb-1">
                                                <?php echo number_format(isset($summary['total_nasabah_aktif']) ? $summary['total_nasabah_aktif'] : 0); ?>
                                            </h3>
                                            <p class="text-muted mb-0">Nasabah Aktif</p>
                                        </div>
                                        <div class="bg-success bg-gradient rounded-circle p-3">
                                            <i class="bi bi-people-fill text-white fs-4"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <div class="card stats-card warning border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h3 class="fw-bold text-warning mb-1">
                                                <?php echo number_format(isset($summary['total_berat']) ? $summary['total_berat'] : 0, 1); ?>
                                                kg</h3>
                                            <p class="text-muted mb-0">Total Sampah Terkumpul</p>
                                        </div>
                                        <div class="bg-warning bg-gradient rounded-circle p-3">
                                            <i class="bi bi-speedometer2 text-white fs-4"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-3 col-md-6">
                            <div class="card stats-card info border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <div class="d-flex align-items-center">
                                        <div class="flex-grow-1">
                                            <h3 class="fw-bold text-info mb-1">
                                                <?php echo formatRupiah(isset($summary['total_nilai_keseluruhan']) ? $summary['total_nilai_keseluruhan'] : 0); ?>
                                            </h3>
                                            <p class="text-muted mb-0">Total Nilai Uang</p>
                                        </div>
                                        <div class="bg-info bg-gradient rounded-circle p-3">
                                            <i class="bi bi-currency-dollar text-white fs-4"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-4">
                        <!-- Summary by Jenis Sampah dengan harga -->
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-success">
                                    <h5 class="mb-0 fw-bold">Ringkasan per Jenis Sampah</h5>
                                </div>
                                <div class="card-body p-0">
                                    <?php if (empty($jenis_summary)): ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="bi bi-recycle fs-2 d-block mb-2"></i>
                                        <p class="mb-0">Tidak ada data</p>
                                    </div>
                                    <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Jenis Sampah</th>
                                                    <th>Harga/kg</th>
                                                    <th>Berat (kg)</th>
                                                    <th>Nilai</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($jenis_summary as $jenis): ?>
                                                <tr>
                                                    <td><?php echo htmlspecialchars($jenis['nama_jenis']); ?></td>
                                                    <td class="text-muted small">
                                                        <?php echo formatRupiah($jenis['harga_per_kg']); ?></td>
                                                    <td class="fw-bold text-warning">
                                                        <?php echo number_format($jenis['total_berat'], 1); ?></td>
                                                    <td class="fw-bold text-success">
                                                        <?php echo formatRupiah($jenis['total_nilai']); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Top Nasabah dengan nilai -->
                        <div class="col-lg-6">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-success">
                                    <h5 class="mb-0 fw-bold">Top 10 Nasabah Aktif</h5>
                                </div>
                                <div class="card-body p-0">
                                    <?php if (empty($nasabah_summary)): ?>
                                    <div class="text-center py-4 text-muted">
                                        <i class="bi bi-people fs-2 d-block mb-2"></i>
                                        <p class="mb-0">Tidak ada data</p>
                                    </div>
                                    <?php else: ?>
                                    <div class="table-responsive">
                                        <table class="table table-hover mb-0">
                                            <thead class="table-light">
                                                <tr>
                                                    <th>Nasabah</th>
                                                    <th>Unit</th>
                                                    <th>Berat (kg)</th>
                                                    <th>Nilai</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php $index = 1; foreach ($nasabah_summary as $nasabah): ?>
                                                <tr>
                                                    <td>
                                                        <div class="d-flex align-items-center">
                                                            <span
                                                                class="badge bg-primary me-2"><?php echo $index++; ?></span>
                                                            <div>
                                                                <div class="fw-bold">
                                                                    <?php echo htmlspecialchars($nasabah['nama_lengkap']); ?>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    </td>
                                                    <td><small><?php echo htmlspecialchars($nasabah['unit_kerja']); ?></small>
                                                    </td>
                                                    <td class="fw-bold text-warning">
                                                        <?php echo number_format($nasabah['total_berat'], 1); ?></td>
                                                    <td class="fw-bold text-success">
                                                        <?php echo formatRupiah($nasabah['total_nilai']); ?></td>
                                                </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>

                        <!-- Detailed Transactions dengan nilai -->
                        <div class="col-12">
                            <div class="card border-0 shadow-sm">
                                <div class="card-header bg-success">
                                    <h5 class="mb-0 fw-bold">Detail Transaksi</h5>
                                </div>
                                <div class="card-body p-0">
                                    <?php if (empty($transaksi_list)): ?>
                                    <div class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-3"></i>
                                        <h6>Tidak Ada Data</h6>
                                        <p class="mb-0">Tidak ada transaksi sesuai filter yang dipilih</p>
                                    </div>
                                    <?php else: ?>
                                    <div class="table-responsive table-container">
                                        <table class="table table-hover mb-0" id="transactionsTable">
                                            <thead class="table-success sticky-top">
                                                <tr>
                                                    <th rowspan="2" class="align-middle">No.</th>
                                                    <th rowspan="2" class="align-middle">Tanggal</th>
                                                    <th rowspan="2" class="align-middle">Nasabah</th>
                                                    <th rowspan="2" class="align-middle">Unit Kerja</th>
                                                    <th colspan="6" class="text-center">Jenis Sampah (kg)</th>
                                                    <th rowspan="2" class="align-middle text-center">Total (kg)</th>
                                                    <th rowspan="2" class="align-middle text-center">Total Nilai</th>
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
                                                <?php $index = 1; foreach ($transaksi_list as $transaksi): ?>
                                                <tr>
                                                    <td><?php echo $index++; ?></td>
                                                    <td><?php echo formatTanggal($transaksi['tanggal']); ?></td>
                                                    <td>
                                                        <div>
                                                            <strong><?php echo htmlspecialchars($transaksi['nama_nasabah']); ?></strong>
                                                        </div>
                                                    </td>
                                                    <td><small><?php echo htmlspecialchars($transaksi['unit_kerja']); ?></small>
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
                                                    <td colspan="4" class="text-center">TOTAL</td>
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
                                                        <?php echo formatRupiah($summary['total_nilai_keseluruhan']); ?>
                                                    </td>
                                                </tr>
                                            </tfoot>
                                        </table>
                                    </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/script.js"></script>
    <script>
    // Update page title in navbar
    document.addEventListener('DOMContentLoaded', function() {
        const pageTitle = document.getElementById('pageTitle');
        if (pageTitle) {
            pageTitle.textContent = 'Laporan';
        }
    });

    // Export to CSV function
    function exportToCSV() {
        // Implementation for CSV export
        alert('Fitur export CSV akan segera ditambahkan');
    }
    </script>
</body>

</html>