<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';

// Query untuk mendapatkan statistik dengan nilai uang
$stmt_total_nasabah = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'nasabah'");
$result_nasabah = $stmt_total_nasabah->fetch();
$total_nasabah = $result_nasabah['total'];

$stmt_total_transaksi = $pdo->query("SELECT COUNT(*) as total FROM transaksi");
$result_transaksi = $stmt_total_transaksi->fetch();
$total_transaksi = $result_transaksi['total'];

$stmt_total_berat = $pdo->query("SELECT COALESCE(SUM(td.berat), 0) as total FROM transaksi_detail td");
$result_berat = $stmt_total_berat->fetch();
$total_berat = isset($result_berat['total']) ? $result_berat['total'] : 0;

$stmt_total_nilai = $pdo->query("SELECT COALESCE(SUM(td.nilai_uang), 0) as total FROM transaksi_detail td");
$result_nilai = $stmt_total_nilai->fetch();
$total_nilai = isset($result_nilai['total']) ? $result_nilai['total'] : 0;

// Query untuk statistik per jenis sampah dengan nilai (real-time from DB)
$stmt_jenis = $pdo->query("
    SELECT js.nama_jenis, 
           COALESCE(js.harga_per_kg, 0) as harga_per_kg, 
           COALESCE(SUM(td.berat), 0) as total_berat, 
           COALESCE(SUM(td.nilai_uang), 0) as total_nilai, 
           COUNT(td.id) as total_transaksi
    FROM jenis_sampah js 
    LEFT JOIN transaksi_detail td ON js.id = td.jenis_sampah_id 
    GROUP BY js.id, js.nama_jenis, js.harga_per_kg
    ORDER BY js.urutan ASC
");
$statistik_jenis = $stmt_jenis->fetchAll();

// Query untuk statistik unit kerja paling aktif (top 5)
$stmt_unit_aktif = $pdo->query("
    SELECT uk.nama_unit, ku.nama_kategori,
           COUNT(DISTINCT u.id) as total_nasabah,
           COUNT(DISTINCT t.id) as total_transaksi,
           COALESCE(SUM(td.berat), 0) as total_berat
    FROM unit_kerja uk
    JOIN kategori_user ku ON uk.kategori_id = ku.id
    LEFT JOIN users u ON uk.id = u.unit_kerja_id AND u.role = 'nasabah'
    LEFT JOIN transaksi t ON u.id = t.nasabah_id
    LEFT JOIN transaksi_detail td ON t.id = td.transaksi_id
    WHERE uk.aktif = 1
    GROUP BY uk.id, uk.nama_unit, ku.nama_kategori
    HAVING total_nasabah > 0 OR total_transaksi > 0
    ORDER BY total_transaksi DESC, total_berat DESC
    LIMIT 5
");
$unit_aktif = $stmt_unit_aktif->fetchAll();

// Query untuk distribusi nasabah per kategori
$stmt_kategori_stats = $pdo->query("
    SELECT ku.nama_kategori,
           COUNT(u.id) as total_nasabah,
           COUNT(DISTINCT t.id) as total_transaksi
    FROM kategori_user ku
    LEFT JOIN users u ON ku.id = u.kategori_id AND u.role = 'nasabah'
    LEFT JOIN transaksi t ON u.id = t.nasabah_id
    GROUP BY ku.id, ku.nama_kategori
    ORDER BY ku.id
");
$kategori_stats = $stmt_kategori_stats->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bank Sampah Sadar Dosa - RSUD M. Natsir Solok</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="assets/images/logo-nb.png">
</head>

<body>
    <!-- Navbar -->
    <nav class="navbar navbar-expand-lg navbar-dark bg-success sticky-top">
        <div class="container">
            <a class="navbar-brand fw-bold d-flex align-items-center" href="index.php">
                <img src="assets/images/logo.JPG" alt="Logo" class="me-2 rounded-circle" width="40" height="40"
                    style="object-fit: cover;">
                <span class="d-none d-sm-inline">Bank Sampah Sadar Dosa</span>
                <span class="d-sm-none">Bank Sampah</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav me-auto">
                    <!-- Navigation items dapat ditambahkan di sini jika diperlukan -->
                </ul>
                <ul class="navbar-nav">
                    <?php if (isLoggedIn()): ?>
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown">
                            <i
                                class="bi bi-person-circle me-1"></i><?php echo htmlspecialchars($_SESSION['nama_lengkap']); ?>
                        </a>
                        <ul class="dropdown-menu">
                            <?php if (isAdmin()): ?>
                            <li><a class="dropdown-item" href="admin/dashboard.php">Dashboard Admin</a></li>
                            <?php else: ?>
                            <li><a class="dropdown-item" href="nasabah/buku_tabungan.php">Dashboard Nasabah</a></li>
                            <?php endif; ?>
                            <li>
                                <hr class="dropdown-divider">
                            </li>
                            <li><a class="dropdown-item" href="logout.php">Logout</a></li>
                        </ul>
                    </li>
                    <?php else: ?>
                    <li class="nav-item">
                        <a class="nav-link" href="register.php">
                            <i class="bi bi-person-plus me-1"></i>Daftar
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link btn btn-light text-white px-3 ms-2" href="login.php">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </a>
                    </li>
                    <?php endif; ?>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Hero Section with Hospital Background -->
    <section class="hero-section-hospital" id="home">
        <div class="hero-overlay">
            <div class="container">
                <div class="row align-items-center">
                    <div class="col-lg-8 mx-auto text-center">
                        <div class="hero-content">
                            <h1 class="display-4 fw-bold mb-4 text-white">Bank Sampah Sadar Dosa</h1>
                            <p class="lead mb-4 text-white">Sistem Pengelolaan Sampah Berkelanjutan<br>RSUD Mohammad
                                Natsir Solok</p>
                            <p class="fs-5 mb-5 text-white"><em>"Sampah Kini Berkah Menanti"</em></p>
                            <?php if (!isLoggedIn()): ?>
                            <div class="d-flex gap-3 justify-content-center flex-wrap">
                                <a href="register.php" class="btn btn-outline-light btn-lg px-5 py-3">
                                    <i class="bi bi-person-plus me-2"></i>Daftar Nasabah
                                </a>
                                <a href="login.php" class="btn btn-light btn-lg px-5 py-3 text-success">
                                    <i class="bi bi-box-arrow-in-right me-2"></i>Login
                                </a>
                            </div>
                            <?php else: ?>
                            <div class="text-center">
                                <?php if (isAdmin()): ?>
                                <a href="admin/dashboard.php" class="btn btn-light btn-lg px-5 py-3">
                                    <i class="bi bi-speedometer2 me-2"></i>Dashboard Admin
                                </a>
                                <?php else: ?>
                                <a href="nasabah/buku_tabungan.php" class="btn btn-light btn-lg px-5 py-3">
                                    <i class="bi bi-book me-2"></i>Buku Tabungan Saya
                                </a>
                                <?php endif; ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Statistik Section dengan nilai uang -->
    <section class="py-5 bg-light" id="statistik">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Statistik Bank Sampah</h2>
                <p class="text-muted">Data terkini dari aktivitas bank sampah</p>
            </div>
            <div class="row g-4">
                <div class="col-lg-3 col-md-6">
                    <div class="card stats-card primary border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-primary bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 60px; height: 60px;">
                                <i class="bi bi-people-fill text-white fs-4"></i>
                            </div>
                            <h3 class="fw-bold text-primary"><?php echo number_format($total_nasabah); ?></h3>
                            <p class="text-muted mb-0">Total Nasabah</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card stats-card success border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-success bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 60px; height: 60px;">
                                <i class="bi bi-arrow-repeat text-white fs-4"></i>
                            </div>
                            <h3 class="fw-bold text-success"><?php echo number_format($total_transaksi); ?></h3>
                            <p class="text-muted mb-0">Total Transaksi</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card stats-card warning border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-warning bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 60px; height: 60px;">
                                <i class="bi bi-speedometer2 text-white fs-4"></i>
                            </div>
                            <h3 class="fw-bold text-warning"><?php echo number_format($total_berat, 1); ?> kg</h3>
                            <p class="text-muted mb-0">Total Sampah Terkumpul</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card stats-card info border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-info bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 60px; height: 60px;">
                                <i class="bi bi-currency-dollar text-white fs-4"></i>
                            </div>
                            <h3 class="fw-bold text-info"><?php echo formatRupiah($total_nilai); ?></h3>
                            <p class="text-muted mb-0">Total Nilai Sampah</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Unit Kerja Aktif Section - NEW -->
    <?php if (!empty($unit_aktif)): ?>
    <section class="py-5" id="unit-aktif">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Unit Kerja Paling Aktif</h2>
                <p class="text-muted">Unit kerja dengan kontribusi terbesar dalam bank sampah</p>
            </div>
            <div class="row g-4">
                <?php foreach ($unit_aktif as $index => $unit): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body">
                            <div class="d-flex align-items-start">
                                <div class="bg-<?php echo $index == 0 ? 'warning' : ($index == 1 ? 'success' : 'info'); ?> bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center me-3"
                                    style="width: 50px; height: 50px; flex-shrink: 0;">
                                    <i
                                        class="bi bi-<?php echo $index == 0 ? 'trophy' : 'building'; ?> text-white fs-5"></i>
                                </div>
                                <div class="flex-grow-1">
                                    <h6 class="fw-bold mb-1"><?php echo htmlspecialchars($unit['nama_unit']); ?></h6>
                                    <span
                                        class="badge bg-<?php echo $unit['nama_kategori'] == 'Pegawai/Perawat' ? 'primary' : 'secondary'; ?> mb-2">
                                        <?php echo htmlspecialchars($unit['nama_kategori']); ?>
                                    </span>
                                    <div class="row text-center mt-2">
                                        <div class="col-4">
                                            <strong
                                                class="text-primary d-block"><?php echo number_format($unit['total_nasabah']); ?></strong>
                                            <small class="text-muted">Nasabah</small>
                                        </div>
                                        <div class="col-4">
                                            <strong
                                                class="text-success d-block"><?php echo number_format($unit['total_transaksi']); ?></strong>
                                            <small class="text-muted">Transaksi</small>
                                        </div>
                                        <div class="col-4">
                                            <strong
                                                class="text-warning d-block"><?php echo number_format($unit['total_berat'], 1); ?>
                                                kg</strong>
                                            <small class="text-muted">Sampah</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Distribusi Nasabah per Kategori -->
    <?php if (!empty($kategori_stats)): ?>
    <section class="py-5 bg-light" id="kategori-stats">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Distribusi Nasabah</h2>
                <p class="text-muted">Sebaran nasabah berdasarkan kategori</p>
            </div>
            <div class="row justify-content-center">
                <?php foreach ($kategori_stats as $kategori): ?>
                <div class="col-lg-4 col-md-6 mb-4">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-<?php echo $kategori['nama_kategori'] == 'Pegawai/Perawat' ? 'primary' : 'secondary'; ?> bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 60px; height: 60px;">
                                <i
                                    class="bi bi-<?php echo $kategori['nama_kategori'] == 'Pegawai/Perawat' ? 'person-badge' : 'people'; ?> text-white fs-4"></i>
                            </div>
                            <h5 class="fw-bold"><?php echo htmlspecialchars($kategori['nama_kategori']); ?></h5>
                            <div class="row text-center mt-3">
                                <div class="col-6">
                                    <div class="border-end">
                                        <strong
                                            class="text-primary d-block fs-4"><?php echo number_format($kategori['total_nasabah']); ?></strong>
                                        <small class="text-muted">Nasabah</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <strong
                                        class="text-success d-block fs-4"><?php echo number_format($kategori['total_transaksi']); ?></strong>
                                    <small class="text-muted">Transaksi</small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- Tentang Section with Team Image -->
    <section class="py-5" id="tentang">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="fw-bold mb-4">Tentang Bank Sampah Sadar Dosa</h2>
                    <p class="lead">Bank Sampah Sadar Dosa adalah inovasi pengelolaan sampah berkelanjutan di RSUD
                        Mohammad Natsir Solok yang menerapkan prinsip 3R (Reuse, Reduce, Recycle).</p>
                    <div class="row g-3 mt-4">
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-check-circle-fill text-success me-3 fs-4"></i>
                                <div>
                                    <h6 class="mb-1">Ramah Lingkungan</h6>
                                    <small class="text-muted">Mengurangi limbah rumah sakit</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-check-circle-fill text-success me-3 fs-4"></i>
                                <div>
                                    <h6 class="mb-1">Berkelanjutan</h6>
                                    <small class="text-muted">Sistem yang dapat dipertahankan</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-check-circle-fill text-success me-3 fs-4"></i>
                                <div>
                                    <h6 class="mb-1">Menguntungkan</h6>
                                    <small class="text-muted">Memberikan nilai ekonomi</small>
                                </div>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <div class="d-flex align-items-center">
                                <i class="bi bi-check-circle-fill text-success me-3 fs-4"></i>
                                <div>
                                    <h6 class="mb-1">Inklusif</h6>
                                    <small class="text-muted">Terbuka untuk semua kategori</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <?php if (!isLoggedIn()): ?>
                    <div class="mt-4">
                        <a href="register.php" class="btn btn-success me-2">
                            <i class="bi bi-person-plus me-2"></i>Bergabung Sekarang
                        </a>
                        <a href="#jenis-sampah" class="btn btn-outline-success">
                            <i class="bi bi-info-circle me-2"></i>Pelajari Lebih Lanjut
                        </a>
                    </div>
                    <?php endif; ?>
                </div>
                <div class="col-lg-6">
                    <div class="text-center">
                        <div class="team-image-container">
                            <img src="assets/images/team-nb.png" alt="Tim Bank Sampah Sadar Dosa"
                                class="img-fluid team-image rounded-3 shadow-lg">
                            <div class="team-overlay">
                                <h5 class="text-white fw-bold">Tim Bank Sampah Sadar Dosa</h5>
                                <p class="text-white-50 mb-0">RSUD Mohammad Natsir Solok</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Jenis Sampah Section dengan harga -->
    <section class="py-5 bg-light" id="jenis-sampah">
        <div class="container">
            <div class="text-center mb-5">
                <h2 class="fw-bold">Jenis Sampah yang Diterima</h2>
                <p class="text-muted">Berbagai jenis sampah yang dapat ditabung dengan nilai ekonomis</p>
            </div>
            <div class="row g-4">
                <?php foreach ($statistik_jenis as $jenis): ?>
                <div class="col-lg-4 col-md-6">
                    <div class="card border-0 shadow-sm h-100">
                        <div class="card-body text-center">
                            <div class="bg-success bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 50px; height: 50px;">
                                <i class="bi bi-recycle text-white"></i>
                            </div>
                            <h5 class="fw-bold"><?php echo htmlspecialchars($jenis['nama_jenis']); ?></h5>
                            <div class="mb-2">
                                <span
                                    class="badge bg-success fs-6 px-3 py-2"><?php echo formatRupiah($jenis['harga_per_kg']); ?>/kg</span>
                            </div>
                            <div class="row text-center">
                                <div class="col-6">
                                    <div class="border-end">
                                        <strong
                                            class="text-warning d-block"><?php echo number_format($jenis['total_berat'], 1); ?>
                                            kg</strong>
                                        <small class="text-muted">Terkumpul</small>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <strong
                                        class="text-info d-block"><?php echo formatRupiah($jenis['total_nilai']); ?></strong>
                                    <small class="text-muted">Total Nilai</small>
                                </div>
                            </div>
                            <div class="mt-2">
                                <small class="text-muted"><?php echo number_format($jenis['total_transaksi']); ?>
                                    transaksi</small>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (!isLoggedIn()): ?>
            <div class="text-center mt-5">
                <div class="card border-success">
                    <div class="card-body">
                        <h5 class="card-title text-success">Ingin Menjadi Nasabah?</h5>
                        <p class="card-text">Bergabunglah dengan Bank Sampah Sadar Dosa dan mulai berkontribusi untuk
                            lingkungan yang lebih bersih sambil mendapatkan nilai ekonomis!</p>
                        <p class="card-text"><small class="text-muted">Terbuka untuk <strong>Pegawai/Perawat</strong>
                                dan <strong>Masyarakat Umum</strong></small></p>
                        <a href="register.php" class="btn btn-success me-2">
                            <i class="bi bi-person-plus me-2"></i>Daftar Sekarang
                        </a>
                        <a href="login.php" class="btn btn-outline-success">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Sudah Punya Akun?
                        </a>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Footer -->
    <footer class="bg-success text-white py-4">
        <div class="container">
            <div class="row">
                <div class="col-lg-6">
                    <h5 class="fw-bold">Bank Sampah Sadar Dosa</h5>
                    <p class="mb-0">RSUD Mohammad Natsir Solok<br>
                        Jl. Dr. Mohammad Hatta No. 11, Solok, Sumatera Barat</p>
                </div>
                <div class="col-lg-6 text-lg-end">
                    <p class="mb-0">&copy; <?php echo date('Y'); ?> Bank Sampah Sadar Dosa. All rights reserved.</p>
                    <p class="mb-0"><small>Sistem Informasi Bank Sampah v2.0 - Unit Kerja Dinamis</small></p>
                </div>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/script.js"></script>
</body>

</html>