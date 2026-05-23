<?php
require_once '../config.php';
requireAdmin();
define('ADMIN_ACCESS', true);

$success = '';
$error = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    if ($action === 'add') {
        $nama_jenis = trim($_POST['nama_jenis']);
        $harga_per_kg = floatval($_POST['harga_per_kg']);
        $urutan = intval($_POST['urutan']);
        
        if (empty($nama_jenis)) {
            $error = 'Nama jenis sampah harus diisi';
        } elseif ($harga_per_kg < 0) {
            $error = 'Harga harus bernilai positif';
        } else {
            try {
                // Check if nama_jenis already exists
                $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM jenis_sampah WHERE nama_jenis = ?");
                $stmt_check->execute(array($nama_jenis));
                if ($stmt_check->fetchColumn() > 0) {
                    $error = 'Jenis sampah dengan nama tersebut sudah ada';
                } else {
                    // Get max urutan if not specified
                    if ($urutan <= 0) {
                        $stmt_max = $pdo->query("SELECT COALESCE(MAX(urutan), 0) + 1 as max_urutan FROM jenis_sampah");
                        $urutan = $stmt_max->fetchColumn();
                    }
                    
                    $stmt = $pdo->prepare("
                        INSERT INTO jenis_sampah (nama_jenis, harga_per_kg, urutan) 
                        VALUES (?, ?, ?)
                    ");
                    $stmt->execute(array($nama_jenis, $harga_per_kg, $urutan));
                    $success = 'Jenis sampah berhasil ditambahkan dengan harga ' . formatRupiah($harga_per_kg) . '/kg';
                }
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan saat menyimpan data';
            }
        }
    } elseif ($action === 'edit') {
        $id = intval($_POST['id']);
        $nama_jenis = trim($_POST['nama_jenis']);
        $harga_per_kg = floatval($_POST['harga_per_kg']);
        $urutan = intval($_POST['urutan']);
        
        if (empty($nama_jenis)) {
            $error = 'Nama jenis sampah harus diisi';
        } elseif ($harga_per_kg < 0) {
            $error = 'Harga harus bernilai positif';
        } else {
            try {
                // Check if nama_jenis already exists (exclude current record)
                $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM jenis_sampah WHERE nama_jenis = ? AND id != ?");
                $stmt_check->execute(array($nama_jenis, $id));
                if ($stmt_check->fetchColumn() > 0) {
                    $error = 'Jenis sampah dengan nama tersebut sudah ada';
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE jenis_sampah 
                        SET nama_jenis = ?, harga_per_kg = ?, urutan = ? 
                        WHERE id = ?
                    ");
                    $stmt->execute(array($nama_jenis, $harga_per_kg, $urutan, $id));
                    
                    // Update nilai_uang untuk semua transaksi detail yang menggunakan jenis sampah ini
                    $stmt_update_nilai = $pdo->prepare("
                        UPDATE transaksi_detail td
                        SET td.nilai_uang = td.berat * ?
                        WHERE td.jenis_sampah_id = ?
                    ");
                    $stmt_update_nilai->execute(array($harga_per_kg, $id));
                    
                    // Update total_nilai di tabel transaksi
                    $stmt_update_total = $pdo->query("
                        UPDATE transaksi t 
                        SET t.total_nilai = (
                            SELECT SUM(td.nilai_uang) 
                            FROM transaksi_detail td 
                            WHERE td.transaksi_id = t.id
                        )
                    ");
                    
                    $success = 'Jenis sampah berhasil diperbarui dengan harga ' . formatRupiah($harga_per_kg) . '/kg';
                }
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan saat memperbarui data';
            }
        }
    } elseif ($action === 'delete') {
        $id = intval($_POST['id']);
        try {
            // Check if jenis sampah is being used in transactions
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM transaksi_detail WHERE jenis_sampah_id = ?");
            $stmt_check->execute(array($id));
            if ($stmt_check->fetchColumn() > 0) {
                $error = 'Tidak dapat menghapus jenis sampah yang sudah digunakan dalam transaksi';
            } else {
                $stmt = $pdo->prepare("DELETE FROM jenis_sampah WHERE id = ?");
                $stmt->execute(array($id));
                $success = 'Jenis sampah berhasil dihapus';
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan saat menghapus data';
        }
    }
}

// Get all jenis sampah with usage statistics
$stmt_jenis = $pdo->query("
    SELECT js.*, 
           COUNT(td.id) as total_transaksi,
           SUM(td.berat) as total_berat,
           SUM(td.nilai_uang) as total_nilai
    FROM jenis_sampah js
    LEFT JOIN transaksi_detail td ON js.id = td.jenis_sampah_id
    GROUP BY js.id
    ORDER BY js.urutan ASC
");
$jenis_list = $stmt_jenis->fetchAll();

// Calculate totals
$total_jenis = count($jenis_list);
$total_semua_berat = 0;
$total_semua_nilai = 0;
foreach ($jenis_list as $jenis) {
    $total_semua_berat += isset($jenis['total_berat']) ? $jenis['total_berat'] : 0;
    $total_semua_nilai += isset($jenis['total_nilai']) ? $jenis['total_nilai'] : 0;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Jenis Sampah - Bank Sampah Sadar Dosa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo-nb.png">

    <style>
    .table-container {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .harga-input {
        text-align: right;
    }

    .drag-handle {
        cursor: move;
        color: #6c757d;
    }

    .drag-handle:hover {
        color: #495057;
    }
    </style>
</head>

<body>
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <!-- Sidebar -->
    <?php include 'includes/sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content">
        <div class="container-fluid p-4">
            <!-- Header -->
            <div class="d-flex justify-content-between align-items-center mb-4">
                <div>
                    <h2 class="fw-bold mb-1">Kelola Jenis Sampah</h2>
                    <p class="text-muted mb-0">Manajemen jenis sampah dan penetapan harga per kilogram</p>
                </div>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addJenisModal">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Jenis Sampah
                </button>
            </div>

            <?php if ($success): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-2"></i><?php echo htmlspecialchars($success); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-2"></i><?php echo htmlspecialchars($error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <!-- Statistics -->
            <div class="row g-4 mb-4">
                <div class="col-lg-4 col-md-6">
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center">
                            <div class="bg-primary bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 60px; height: 60px;">
                                <i class="bi bi-list-ul text-white fs-4"></i>
                            </div>
                            <h3 class="fw-bold text-primary mb-2"><?php echo $total_jenis; ?></h3>
                            <p class="text-muted mb-0">Total Jenis Sampah</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center">
                            <div class="bg-warning bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 60px; height: 60px;">
                                <i class="bi bi-speedometer2 text-white fs-4"></i>
                            </div>
                            <h3 class="fw-bold text-warning mb-2"><?php echo number_format($total_semua_berat, 1); ?> kg
                            </h3>
                            <p class="text-muted mb-0">Total Berat Terkumpul</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-6">
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center">
                            <div class="bg-success bg-gradient rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 60px; height: 60px;">
                                <i class="bi bi-currency-dollar text-white fs-4"></i>
                            </div>
                            <h3 class="fw-bold text-success mb-2"><?php echo formatRupiah($total_semua_nilai); ?></h3>
                            <p class="text-muted mb-0">Total Nilai Sampah</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Jenis Sampah List -->
            <div class="card shadow-sm">
                <div class="card-header bg-success d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-bold">Daftar Jenis Sampah</h5>
                    <small class="text-muted">Drag untuk mengubah urutan</small>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($jenis_list)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-recycle fs-1 d-block mb-3"></i>
                        <h6>Belum Ada Jenis Sampah</h6>
                        <p class="mb-3">Mulai dengan menambahkan jenis sampah pertama untuk sistem bank sampah Anda</p>
                        <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addJenisModal">
                            <i class="bi bi-plus-circle me-2"></i>Tambah Jenis Sampah Pertama
                        </button>
                    </div>
                    <?php else: ?>
                    <div class="table-container">
                        <table class="table table-hover mb-0" id="jenisTable">
                            <thead class="table-light">
                                <tr>
                                    <th width="50px">Urutan</th>
                                    <th>Jenis Sampah</th>
                                    <th width="150px">Harga per Kg</th>
                                    <th width="120px">Total Berat</th>
                                    <th width="120px">Total Nilai</th>
                                    <th width="100px">Transaksi</th>
                                    <th width="120px" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($jenis_list as $jenis): ?>
                                <tr data-id="<?php echo $jenis['id']; ?>">
                                    <td class="text-center">
                                        <span class="drag-handle me-2">
                                            <i class="bi bi-grip-vertical"></i>
                                        </span>
                                        <span class="badge bg-secondary"><?php echo $jenis['urutan']; ?></span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="bg-success rounded-circle d-inline-flex align-items-center justify-content-center me-3"
                                                style="width: 40px; height: 40px;">
                                                <i class="bi bi-recycle text-white"></i>
                                            </div>
                                            <div>
                                                <div class="fw-bold">
                                                    <?php echo htmlspecialchars($jenis['nama_jenis']); ?></div>
                                                <small class="text-muted">ID: <?php echo $jenis['id']; ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="fw-bold text-success fs-6">
                                            <?php echo formatRupiah($jenis['harga_per_kg']); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold text-warning">
                                            <?php echo number_format(isset($jenis['total_berat']) ? $jenis['total_berat'] : 0, 1); ?>
                                            kg
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="fw-bold text-info">
                                            <?php echo formatRupiah(isset($jenis['total_nilai']) ? $jenis['total_nilai'] : 0); ?>
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-primary">
                                            <?php echo number_format(isset($jenis['total_transaksi']) ? $jenis['total_transaksi'] : 0); ?>x
                                        </span>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary"
                                                onclick="editJenis(<?php echo $jenis['id']; ?>, '<?php echo htmlspecialchars($jenis['nama_jenis']); ?>', <?php echo $jenis['harga_per_kg']; ?>, <?php echo $jenis['urutan']; ?>)"
                                                data-bs-toggle="modal" data-bs-target="#editJenisModal"
                                                title="Edit Jenis Sampah">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <?php if (!isset($jenis['total_transaksi']) || $jenis['total_transaksi'] == 0): ?>
                                            <button class="btn btn-outline-danger"
                                                onclick="deleteJenis(<?php echo $jenis['id']; ?>, '<?php echo htmlspecialchars($jenis['nama_jenis']); ?>')"
                                                data-bs-toggle="modal" data-bs-target="#deleteModal"
                                                title="Hapus Jenis Sampah">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                            <?php else: ?>
                                            <button class="btn btn-outline-secondary" disabled
                                                title="Tidak dapat dihapus karena sudah digunakan">
                                                <i class="bi bi-lock"></i>
                                            </button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Info Card -->
            <div class="row g-4 mt-4">
                <div class="col-12">
                    <div class="card border-info">
                        <div class="card-header bg-info text-white">
                            <h6 class="mb-0 fw-bold">
                                <i class="bi bi-info-circle me-2"></i>Informasi Penting
                            </h6>
                        </div>
                        <div class="card-body">
                            <ul class="mb-0">
                                <li><strong>Harga per Kg:</strong> Tentukan harga yang wajar sesuai kondisi pasar lokal
                                </li>
                                <li><strong>Urutan:</strong> Menentukan urutan tampilan di form input transaksi</li>
                                <li><strong>Hapus Jenis:</strong> Hanya jenis sampah yang belum digunakan yang dapat
                                    dihapus</li>
                                <li><strong>Update Harga:</strong> Mengubah harga akan memperbarui nilai semua transaksi
                                    yang sudah ada</li>
                                <li><strong>Drag & Drop:</strong> Seret untuk mengubah urutan tampilan jenis sampah</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Add Jenis Modal -->
    <div class="modal fade" id="addJenisModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle me-2"></i>Tambah Jenis Sampah
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="nama_jenis" class="form-label">Nama Jenis Sampah <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama_jenis" name="nama_jenis"
                                    placeholder="Contoh: Plastik, Kertas, Kardus..." required>
                            </div>
                            <div class="col-md-8">
                                <label for="harga_per_kg" class="form-label">Harga per Kg <span
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control harga-input" id="harga_per_kg"
                                        name="harga_per_kg" step="100" min="0" placeholder="0" required>
                                </div>
                                <div class="form-text">Harga dalam rupiah per kilogram</div>
                            </div>
                            <div class="col-md-4">
                                <label for="urutan" class="form-label">Urutan</label>
                                <input type="number" class="form-control" id="urutan" name="urutan" min="1"
                                    placeholder="Auto">
                                <div class="form-text">Kosongkan untuk otomatis</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-success">
                            <i class="bi bi-save me-1"></i>Simpan
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Edit Jenis Modal -->
    <div class="modal fade" id="editJenisModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil me-2"></i>Edit Jenis Sampah
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="row g-3">
                            <div class="col-12">
                                <label for="edit_nama_jenis" class="form-label">Nama Jenis Sampah <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_nama_jenis" name="nama_jenis" required>
                            </div>
                            <div class="col-md-8">
                                <label for="edit_harga_per_kg" class="form-label">Harga per Kg <span
                                        class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text">Rp</span>
                                    <input type="number" class="form-control harga-input" id="edit_harga_per_kg"
                                        name="harga_per_kg" step="100" min="0" required>
                                </div>
                                <div class="form-text text-warning">
                                    <i class="bi bi-exclamation-triangle me-1"></i>
                                    Mengubah harga akan memperbarui nilai semua transaksi yang sudah ada
                                </div>
                            </div>
                            <div class="col-md-4">
                                <label for="edit_urutan" class="form-label">Urutan <span
                                        class="text-danger">*</span></label>
                                <input type="number" class="form-control" id="edit_urutan" name="urutan" min="1"
                                    required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Update
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Delete Confirmation Modal -->
    <div class="modal fade" id="deleteModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-exclamation-triangle me-2"></i>Konfirmasi Hapus
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" id="delete_id">
                        <p>Apakah Anda yakin ingin menghapus jenis sampah <strong id="delete_name"></strong>?</p>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Tindakan ini tidak dapat dibatalkan! Pastikan jenis sampah ini belum digunakan dalam
                            transaksi.
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-danger">
                            <i class="bi bi-trash me-1"></i>Hapus
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/script.js"></script>

    <script>
    // Function to edit jenis sampah
    function editJenis(id, nama, harga, urutan) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nama_jenis').value = nama;
        document.getElementById('edit_harga_per_kg').value = harga;
        document.getElementById('edit_urutan').value = urutan;
    }

    // Function to delete jenis sampah
    function deleteJenis(id, nama) {
        document.getElementById('delete_id').value = id;
        document.getElementById('delete_name').textContent = nama;
    }

    // Format rupiah on input
    document.addEventListener('DOMContentLoaded', function() {
        const hargaInputs = document.querySelectorAll('.harga-input');
        hargaInputs.forEach(function(input) {
            input.addEventListener('input', function() {
                // Remove non-digits
                let value = this.value.replace(/\D/g, '');
                this.value = value;
            });
        });

        // Update page title in navbar
        const pageTitle = document.getElementById('pageTitle');
        if (pageTitle) {
            pageTitle.textContent = 'Kelola Jenis Sampah';
        }
    });
    </script>
</body>

</html>