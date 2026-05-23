<?php
require_once '../config.php';
requireAdmin();
define('ADMIN_ACCESS', true);

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nasabah_id = $_POST['nasabah_id'];
    $tanggal = $_POST['tanggal'];
    
    // Get all jenis sampah with berat
    $jenis_sampah_data = array();
    $total_berat = 0;
    $total_nilai = 0;
    
    foreach ($_POST as $key => $value) {
        if (strpos($key, 'berat_') === 0 && !empty($value) && floatval($value) > 0) {
            $jenis_id = str_replace('berat_', '', $key);
            $berat = floatval($value);
            
            // Get harga per kg untuk jenis sampah ini
            $stmt_harga = $pdo->prepare("SELECT harga_per_kg FROM jenis_sampah WHERE id = ?");
            $stmt_harga->execute(array($jenis_id));
            $harga_per_kg = $stmt_harga->fetchColumn();
            
            $nilai_uang = $berat * $harga_per_kg;
            
            $jenis_sampah_data[$jenis_id] = array(
                'berat' => $berat,
                'harga_per_kg' => $harga_per_kg,
                'nilai_uang' => $nilai_uang
            );
            
            $total_berat += $berat;
            $total_nilai += $nilai_uang;
        }
    }
    
    if (empty($nasabah_id) || empty($tanggal)) {
        $error = 'Nasabah dan tanggal harus diisi';
    } elseif (empty($jenis_sampah_data)) {
        $error = 'Minimal harus ada satu jenis sampah dengan berat > 0';
    } else {
        try {
            $pdo->beginTransaction();
            
            // Insert transaksi header dengan total nilai
            $stmt_transaksi = $pdo->prepare("
                INSERT INTO transaksi (nasabah_id, admin_id, tanggal, total_nilai) 
                VALUES (?, ?, ?, ?)
            ");
            $stmt_transaksi->execute(array($nasabah_id, $_SESSION['user_id'], $tanggal, $total_nilai));
            $transaksi_id = $pdo->lastInsertId();
            
            // Insert transaksi detail dengan nilai uang
            $stmt_detail = $pdo->prepare("
                INSERT INTO transaksi_detail (transaksi_id, jenis_sampah_id, berat, nilai_uang) 
                VALUES (?, ?, ?, ?)
            ");
            
            foreach ($jenis_sampah_data as $jenis_id => $data) {
                $stmt_detail->execute(array($transaksi_id, $jenis_id, $data['berat'], $data['nilai_uang']));
            }
            
            $pdo->commit();
            $success = 'Transaksi berhasil ditambahkan! Total berat: ' . number_format($total_berat, 1) . ' kg, Total nilai: ' . formatRupiah($total_nilai);
            
            // Reset form
            $_POST = array();
            
        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage();
        }
    }
}

// Get list nasabah
$stmt_nasabah = $pdo->query("SELECT id, nama_lengkap, unit_kerja, username FROM users WHERE role = 'nasabah' ORDER BY nama_lengkap");
$list_nasabah = $stmt_nasabah->fetchAll();

// Get list jenis sampah dengan harga (updated data)
$stmt_jenis = $pdo->query("SELECT id, nama_jenis, harga_per_kg FROM jenis_sampah ORDER BY urutan ASC");
$list_jenis = $stmt_jenis->fetchAll();

// Pastikan ada data jenis sampah
if (empty($list_jenis)) {
    $error = 'Belum ada jenis sampah yang tersedia. Silakan tambah jenis sampah terlebih dahulu.';
}

// Get recent transactions for reference dengan total nilai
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
    LIMIT 5
");
$transaksi_terbaru = $stmt_recent->fetchAll();
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Transaksi - Bank Sampah Sadar Dosa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo-nb.png">
</head>

<body class="bg-light">
    <?php include 'includes/sidebar.php'; ?>
    <?php include 'includes/navbar.php'; ?>

    <div class="main-content">
        <div class="container-fluid p-4">
            <!-- Alerts -->
            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                <?php if (empty($list_jenis)): ?>
                <div class="mt-2">
                    <a href="manage_jenis_sampah.php" class="btn btn-sm btn-outline-danger">
                        <i class="bi bi-gear me-1"></i>Kelola Jenis Sampah
                    </a>
                </div>
                <?php endif; ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="row g-4">
                <!-- Form Input -->
                <div class="col-lg-8">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-success text-white">
                            <h5 class="mb-0 fw-bold">
                                <i class="bi bi-plus-circle me-2"></i>Form Input Transaksi
                            </h5>
                        </div>
                        <div class="card-body p-4">
                            <form method="POST" action="" id="transaksiForm">
                                <div class="row g-3 mb-4">
                                    <div class="col-md-8">
                                        <label for="nasabah_id" class="form-label">Nasabah <span
                                                class="text-danger">*</span></label>
                                        <select class="form-select" id="nasabah_id" name="nasabah_id" required>
                                            <option value="">Pilih Nasabah...</option>
                                            <?php foreach ($list_nasabah as $nasabah): ?>
                                            <option value="<?php echo $nasabah['id']; ?>"
                                                data-nama="<?php echo htmlspecialchars($nasabah['nama_lengkap']); ?>"
                                                data-unit="<?php echo htmlspecialchars($nasabah['unit_kerja']); ?>"
                                                data-username="<?php echo htmlspecialchars($nasabah['username']); ?>"
                                                <?php echo (isset($_POST['nasabah_id']) && $_POST['nasabah_id'] == $nasabah['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($nasabah['nama_lengkap']); ?>
                                                (@<?php echo $nasabah['username']; ?>)
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="form-text" id="unitKerjaInfo"></div>
                                    </div>

                                    <div class="col-md-4">
                                        <label for="tanggal" class="form-label">Tanggal Transaksi <span
                                                class="text-danger">*</span></label>
                                        <input type="date" class="form-control" id="tanggal" name="tanggal"
                                            value="<?php echo isset($_POST['tanggal']) ? $_POST['tanggal'] : date('Y-m-d'); ?>"
                                            required>
                                    </div>
                                </div>

                                <!-- Jenis Sampah Input -->
                                <div class="mb-4">
                                    <label class="form-label fw-bold">Berat Sampah per Jenis (kg) <span
                                            class="text-danger">*</span></label>

                                    <?php if (empty($list_jenis)): ?>
                                    <div class="alert alert-warning">
                                        <i class="bi bi-exclamation-triangle me-2"></i>
                                        <strong>Belum ada jenis sampah yang tersedia!</strong><br>
                                        Silakan tambah jenis sampah terlebih dahulu sebelum melakukan input transaksi.
                                        <div class="mt-2">
                                            <a href="manage_jenis_sampah.php" class="btn btn-sm btn-outline-warning">
                                                <i class="bi bi-gear me-1"></i>Kelola Jenis Sampah
                                            </a>
                                        </div>
                                    </div>
                                    <?php else: ?>
                                    <div class="row g-3">
                                        <?php foreach ($list_jenis as $jenis): ?>
                                        <div class="col-md-6">
                                            <div class="border rounded p-3">
                                                <label for="berat_<?php echo $jenis['id']; ?>"
                                                    class="form-label fw-bold mb-2">
                                                    <i
                                                        class="bi bi-recycle text-success me-2"></i><?php echo htmlspecialchars($jenis['nama_jenis']); ?>
                                                </label>
                                                <div class="text-muted small mb-2">
                                                    <i class="bi bi-currency-dollar me-1"></i>Harga:
                                                    <?php echo formatRupiah($jenis['harga_per_kg']); ?>/kg
                                                </div>
                                                <input type="number" class="form-control berat-sampah"
                                                    id="berat_<?php echo $jenis['id']; ?>"
                                                    name="berat_<?php echo $jenis['id']; ?>"
                                                    data-jenis-nama="<?php echo htmlspecialchars($jenis['nama_jenis']); ?>"
                                                    data-harga="<?php echo $jenis['harga_per_kg']; ?>" step="0.1"
                                                    min="0" placeholder="0.0 kg"
                                                    value="<?php echo isset($_POST['berat_'.$jenis['id']]) ? $_POST['berat_'.$jenis['id']] : ''; ?>">
                                                <div class="text-success small mt-1 fw-bold nilai-uang"
                                                    id="nilai_<?php echo $jenis['id']; ?>">
                                                    Nilai: Rp 0
                                                </div>
                                            </div>
                                        </div>
                                        <?php endforeach; ?>
                                    </div>
                                    <div class="alert alert-info mt-3">
                                        <i class="bi bi-info-circle me-2"></i>
                                        Kosongkan atau isi 0 untuk jenis sampah yang tidak disetor. Nilai akan dihitung
                                        otomatis berdasarkan berat x harga per kg.
                                    </div>
                                    <?php endif; ?>
                                </div>

                                <div class="row g-3">
                                    <div class="col-12">
                                        <button type="submit" class="btn btn-success btn-lg"
                                            <?php echo empty($list_jenis) ? 'disabled' : ''; ?>>
                                            <i class="bi bi-save me-2"></i>Simpan Transaksi
                                        </button>
                                        <button type="reset" class="btn btn-outline-secondary btn-lg ms-2"
                                            onclick="resetPreview()"
                                            <?php echo empty($list_jenis) ? 'disabled' : ''; ?>>
                                            <i class="bi bi-arrow-clockwise me-2"></i>Reset
                                        </button>
                                        <?php if (empty($list_jenis)): ?>
                                        <div class="text-muted small mt-2">
                                            <i class="bi bi-info-circle me-1"></i>Tambah jenis sampah terlebih dahulu
                                            untuk melakukan transaksi
                                        </div>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Preview & Info -->
                <div class="col-lg-4">
                    <!-- Preview Transaksi -->
                    <div class="card border-0 shadow-sm mb-4">
                        <div class="card-header bg-success text-white">
                            <h6 class="fw-bold mb-0">
                                <i class="bi bi-eye me-2"></i>Preview Transaksi
                            </h6>
                        </div>
                        <div class="card-body">
                            <div id="previewContent">
                                <div class="text-center text-muted py-4">
                                    <i class="bi bi-clipboard-data fs-1 d-block mb-3" style="opacity: 0.6;"></i>
                                    <h6 class="fw-medium">Preview Transaksi</h6>
                                    <p class="mb-0 small">Pilih nasabah dan isi berat sampah untuk melihat preview</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Transaksi Terbaru -->
                <?php if (!empty($transaksi_terbaru)): ?>
                <div class="col-12">
                    <div class="card border-0 shadow-sm">
                        <div class="card-header bg-success">
                            <div class="d-flex justify-content-between align-items-center">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-clock-history me-2 text-white"></i>Transaksi Terbaru
                                </h5>
                                <span class="badge bg-primary">
                                    <?php echo count($transaksi_terbaru); ?> Transaksi
                                </span>
                            </div>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead class="table-light">
                                        <tr>
                                            <th class="fw-bold">
                                                <i class="bi bi-calendar3 me-1 text-primary"></i>Tanggal
                                            </th>
                                            <th class="fw-bold">
                                                <i class="bi bi-person me-1 text-success"></i>Nasabah
                                            </th>
                                            <th class="fw-bold">
                                                <i class="bi bi-list-ul me-1 text-info"></i>Detail Sampah
                                            </th>
                                            <th class="fw-bold text-end">
                                                <i class="bi bi-speedometer2 me-1 text-warning"></i>Total Berat
                                            </th>
                                            <th class="fw-bold text-end">
                                                <i class="bi bi-currency-dollar me-1 text-success"></i>Total Nilai
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($transaksi_terbaru as $transaksi): ?>
                                        <tr>
                                            <td>
                                                <div class="fw-medium">
                                                    <?php echo formatTanggal($transaksi['tanggal']); ?></div>
                                                <small
                                                    class="text-muted"><?php echo date('H:i', strtotime($transaksi['created_at'])); ?></small>
                                            </td>
                                            <td>
                                                <div class="fw-medium">
                                                    <?php echo htmlspecialchars($transaksi['nama_nasabah']); ?></div>
                                                <small class="text-muted">Nasabah Bank Sampah</small>
                                            </td>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo htmlspecialchars($transaksi['detail_sampah']); ?>
                                                </small>
                                            </td>
                                            <td class="text-end">
                                                <span class="badge bg-warning fs-6 px-3 py-2">
                                                    <?php echo number_format($transaksi['total_berat_transaksi'], 1); ?>
                                                    kg
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <span class="badge bg-success fs-6 px-3 py-2">
                                                    <?php echo formatRupiah($transaksi['total_nilai']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="card-footer bg-light text-center">
                            <small class="text-muted">
                                <i class="bi bi-info-circle me-1"></i>
                                Menampilkan <?php echo count($transaksi_terbaru); ?> transaksi terbaru untuk referensi
                            </small>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/script.js"></script>

    <!-- Preview Transaksi Script dengan hitung nilai uang -->
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Elements
        const nasabahSelect = document.getElementById('nasabah_id');
        const tanggalInput = document.getElementById('tanggal');
        const beratInputs = document.querySelectorAll('.berat-sampah');
        const previewContent = document.getElementById('previewContent');
        const unitKerjaInfo = document.getElementById('unitKerjaInfo');

        // Update unit kerja info when nasabah changes
        nasabahSelect.addEventListener('change', function() {
            const selectedOption = this.options[this.selectedIndex];
            if (selectedOption.value) {
                const unit = selectedOption.getAttribute('data-unit');
                unitKerjaInfo.innerHTML = '<i class="bi bi-building text-muted me-1"></i>Unit Kerja: ' +
                    unit;
            } else {
                unitKerjaInfo.innerHTML = '';
            }
            updatePreview();
        });

        // Update preview when inputs change
        tanggalInput.addEventListener('change', updatePreview);
        beratInputs.forEach(function(input) {
            input.addEventListener('input', function() {
                updateNilaiUang(this);
                updatePreview();
            });
        });

        function updateNilaiUang(input) {
            const berat = parseFloat(input.value) || 0;
            const harga = parseFloat(input.getAttribute('data-harga')) || 0;
            const jenisId = input.id.replace('berat_', '');
            const nilaiElement = document.getElementById('nilai_' + jenisId);

            if (nilaiElement) {
                const nilaiUang = berat * harga;
                nilaiElement.textContent = 'Nilai: ' + formatRupiah(nilaiUang);
            }
        }

        function updatePreview() {
            const nasabahOption = nasabahSelect.options[nasabahSelect.selectedIndex];
            const tanggal = tanggalInput.value;

            if (!nasabahOption.value) {
                showEmptyPreview();
                return;
            }

            // Get selected nasabah data
            const nasabahNama = nasabahOption.getAttribute('data-nama');
            const nasabahUsername = nasabahOption.getAttribute('data-username');
            const nasabahUnit = nasabahOption.getAttribute('data-unit');

            // Calculate total and get sampah details
            let totalBerat = 0;
            let totalNilai = 0;
            let sampahDetails = [];

            beratInputs.forEach(function(input) {
                const berat = parseFloat(input.value) || 0;
                const harga = parseFloat(input.getAttribute('data-harga')) || 0;
                if (berat > 0) {
                    const jenisNama = input.getAttribute('data-jenis-nama');
                    const nilaiUang = berat * harga;
                    totalBerat += berat;
                    totalNilai += nilaiUang;
                    sampahDetails.push({
                        jenis: jenisNama,
                        berat: berat,
                        harga: harga,
                        nilai: nilaiUang
                    });
                }
            });

            // Format tanggal untuk display
            const tanggalFormatted = tanggal ? formatTanggal(tanggal) : 'Belum dipilih';

            // Build preview HTML
            let previewHTML = '<div class="border rounded p-3 mb-3">' +
                '<h6 class="fw-bold text-success mb-3">' +
                '<i class="bi bi-person-circle me-2"></i>' + nasabahNama +
                '</h6>' +
                '<div class="row text-muted small mb-2">' +
                '<div class="col-sm-6">' +
                '<i class="bi bi-at me-1"></i>' + nasabahUsername +
                '</div>' +
                '<div class="col-sm-6">' +
                '<i class="bi bi-calendar me-1"></i>' + tanggalFormatted +
                '</div>' +
                '</div>' +
                '<div class="text-muted small">' +
                '<i class="bi bi-building me-1"></i>' + nasabahUnit +
                '</div>' +
                '</div>';

            if (sampahDetails.length > 0) {
                previewHTML += '<h6 class="fw-bold text-primary mb-2">' +
                    '<i class="bi bi-recycle me-2"></i>Detail Sampah:' +
                    '</h6>' +
                    '<div class="list-group list-group-flush mb-3">';

                sampahDetails.forEach(function(item) {
                    previewHTML +=
                        '<div class="list-group-item d-flex justify-content-between align-items-center px-0 py-2">' +
                        '<div>' +
                        '<span class="small">' + item.jenis + '</span><br>' +
                        '<small class="text-muted">' + item.berat.toFixed(1) + ' kg × ' + formatRupiah(
                            item.harga) + '</small>' +
                        '</div>' +
                        '<span class="badge bg-success">' + formatRupiah(item.nilai) + '</span>' +
                        '</div>';
                });

                previewHTML += '</div>' +
                    '<div class="alert alert-success mb-0">' +
                    '<div class="d-flex justify-content-between align-items-center mb-2">' +
                    '<span class="fw-bold">' +
                    '<i class="bi bi-speedometer2 me-2"></i>Total Berat:' +
                    '</span>' +
                    '<span class="fw-bold">' + totalBerat.toFixed(1) + ' kg</span>' +
                    '</div>' +
                    '<div class="d-flex justify-content-between align-items-center">' +
                    '<span class="fw-bold">' +
                    '<i class="bi bi-currency-dollar me-2"></i>Total Nilai:' +
                    '</span>' +
                    '<span class="fw-bold fs-5 text-success">' + formatRupiah(totalNilai) + '</span>' +
                    '</div>' +
                    '</div>';
            } else {
                previewHTML += '<div class="alert alert-warning mb-0">' +
                    '<div class="text-center">' +
                    '<i class="bi bi-exclamation-triangle me-2"></i>' +
                    '<small>Belum ada sampah yang diinput</small>' +
                    '</div>' +
                    '</div>';
            }

            previewContent.innerHTML = previewHTML;
        }

        function showEmptyPreview() {
            previewContent.innerHTML = '<div class="text-center text-muted py-4">' +
                '<i class="bi bi-clipboard-data fs-1 d-block mb-3" style="opacity: 0.6;"></i>' +
                '<h6 class="fw-medium">Preview Transaksi</h6>' +
                '<p class="mb-0 small">Pilih nasabah dan isi berat sampah untuk melihat preview</p>' +
                '</div>';
        }

        function formatTanggal(dateString) {
            const date = new Date(dateString);
            const options = {
                year: 'numeric',
                month: 'long',
                day: 'numeric'
            };
            return date.toLocaleDateString('id-ID', options);
        }

        function formatRupiah(angka) {
            return 'Rp ' + new Intl.NumberFormat('id-ID').format(angka);
        }

        // Reset preview function
        window.resetPreview = function() {
            setTimeout(function() {
                showEmptyPreview();
                unitKerjaInfo.innerHTML = '';
                // Reset nilai uang displays
                document.querySelectorAll('.nilai-uang').forEach(function(el) {
                    el.textContent = 'Nilai: Rp 0';
                });
            }, 100);
        };

        // Initialize preview
        updatePreview();
    });
    </script>
</body>

</html>