<?php
require_once '../config.php';
requireAdmin();

// Define admin access constant for includes
define('ADMIN_ACCESS', true);

$success = '';
$error = '';
$action = isset($_GET['action']) ? $_GET['action'] : '';
$edit_id = isset($_GET['edit']) ? $_GET['edit'] : '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    if ($action === 'add' || $action === 'edit') {
        $username = trim($_POST['username']);
        $nama_lengkap = trim($_POST['nama_lengkap']);
        $kategori_id = $_POST['kategori_id'];
        $unit_kerja_id = $_POST['unit_kerja_id'];
        $password = $_POST['password'];
        $id = isset($_POST['id']) ? $_POST['id'] : '';
        
        // Validation
        if (empty($username) || empty($nama_lengkap) || empty($kategori_id) || empty($unit_kerja_id)) {
            $error = 'Username, nama lengkap, kategori, dan unit kerja harus diisi';
        } elseif ($action === 'add' && empty($password)) {
            $error = 'Password harus diisi untuk nasabah baru';
        } else {
            try {
                // Get unit kerja name for backward compatibility
                $stmt_unit = $pdo->prepare("SELECT nama_unit FROM unit_kerja WHERE id = ?");
                $stmt_unit->execute(array($unit_kerja_id));
                $unit_kerja_nama = $stmt_unit->fetchColumn();
                
                if ($action === 'add') {
                    // Check if username already exists
                    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
                    $stmt_check->execute(array($username));
                    if ($stmt_check->fetchColumn() > 0) {
                        $error = 'Username sudah digunakan';
                    } else {
                        // Insert new nasabah
                        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                        $stmt = $pdo->prepare("
                            INSERT INTO users (username, password, nama_lengkap, role, unit_kerja, kategori_id, unit_kerja_id) 
                            VALUES (?, ?, ?, 'nasabah', ?, ?, ?)
                        ");
                        $stmt->execute(array($username, $hashed_password, $nama_lengkap, $unit_kerja_nama, $kategori_id, $unit_kerja_id));
                        $success = 'Nasabah berhasil ditambahkan';
                    }
                } else {
                    // Check if username already exists (exclude current user)
                    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
                    $stmt_check->execute(array($username, $id));
                    if ($stmt_check->fetchColumn() > 0) {
                        $error = 'Username sudah digunakan';
                    } else {
                        // Update nasabah
                        if (!empty($password)) {
                            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                            $stmt = $pdo->prepare("
                                UPDATE users 
                                SET username = ?, password = ?, nama_lengkap = ?, unit_kerja = ?, kategori_id = ?, unit_kerja_id = ?
                                WHERE id = ?
                            ");
                            $stmt->execute(array($username, $hashed_password, $nama_lengkap, $unit_kerja_nama, $kategori_id, $unit_kerja_id, $id));
                        } else {
                            $stmt = $pdo->prepare("
                                UPDATE users 
                                SET username = ?, nama_lengkap = ?, unit_kerja = ?, kategori_id = ?, unit_kerja_id = ?
                                WHERE id = ?
                            ");
                            $stmt->execute(array($username, $nama_lengkap, $unit_kerja_nama, $kategori_id, $unit_kerja_id, $id));
                        }
                        $success = 'Data nasabah berhasil diperbarui';
                    }
                }
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan saat menyimpan data';
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        try {
            // Check if nasabah has transactions
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM transaksi WHERE nasabah_id = ?");
            $stmt_check->execute(array($id));
            if ($stmt_check->fetchColumn() > 0) {
                $error = 'Tidak dapat menghapus nasabah yang sudah memiliki transaksi';
            } else {
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'nasabah'");
                $stmt->execute(array($id));
                $success = 'Nasabah berhasil dihapus';
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan saat menghapus data';
        }
    }
}

// Get nasabah for edit
$edit_nasabah = null;
if ($edit_id) {
    $stmt_edit = $pdo->prepare("SELECT * FROM users WHERE id = ? AND role = 'nasabah'");
    $stmt_edit->execute(array($edit_id));
    $edit_nasabah = $stmt_edit->fetch();
    if (!$edit_nasabah) {
        $error = 'Nasabah tidak ditemukan';
        $edit_id = '';
    }
}

// Get categories for form
$stmt_kategori = $pdo->query("SELECT * FROM kategori_user ORDER BY id");
$kategori_list = $stmt_kategori->fetchAll();

// Get all units grouped by category
$stmt_units = $pdo->query("
    SELECT uk.*, ku.nama_kategori 
    FROM unit_kerja uk 
    JOIN kategori_user ku ON uk.kategori_id = ku.id 
    WHERE uk.aktif = 1
    ORDER BY ku.id, uk.urutan, uk.nama_unit
");
$units_list = $stmt_units->fetchAll();

// Group units by category
$units_by_category = array();
foreach ($units_list as $unit) {
    $units_by_category[$unit['kategori_id']][] = $unit;
}

// Get list of nasabah with statistics termasuk nilai uang dan kategori
$stmt_nasabah = $pdo->query("
    SELECT u.*, ku.nama_kategori, uk.nama_unit as unit_kerja_nama,
           COUNT(DISTINCT t.id) as total_transaksi,
           SUM(td.berat) as total_berat,
           SUM(td.nilai_uang) as total_nilai,
           MAX(t.tanggal) as transaksi_terakhir
    FROM users u 
    LEFT JOIN kategori_user ku ON u.kategori_id = ku.id
    LEFT JOIN unit_kerja uk ON u.unit_kerja_id = uk.id
    LEFT JOIN transaksi t ON u.id = t.nasabah_id
    LEFT JOIN transaksi_detail td ON t.id = td.transaksi_id
    WHERE u.role = 'nasabah'
    GROUP BY u.id
    ORDER BY u.nama_lengkap
");
$nasabah_list = $stmt_nasabah->fetchAll();

// Calculate total active nasabah and total values
$total_active = 0;
$total_weight = 0;
$total_value = 0;
foreach ($nasabah_list as $nasabah) {
    if ($nasabah['total_transaksi'] > 0) {
        $total_active++;
    }
    $total_weight += isset($nasabah['total_berat']) ? $nasabah['total_berat'] : 0;
    $total_value += isset($nasabah['total_nilai']) ? $nasabah['total_nilai'] : 0;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Nasabah - Bank Sampah Sadar Dosa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo-nb.png">

    <style>
    /* Perbaikan untuk tabel responsive */
    .table-container {
        width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }

    .table-fixed {
        table-layout: fixed;
        width: 100%;
        min-width: 1200px;
    }

    .table-fixed th,
    .table-fixed td {
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }

    .table-fixed th:first-child,
    .table-fixed td:first-child {
        width: 60px;
    }

    .table-fixed th:nth-child(2),
    .table-fixed td:nth-child(2) {
        width: 200px;
    }

    .table-fixed th:nth-child(3),
    .table-fixed td:nth-child(3) {
        width: 150px;
    }

    .table-fixed th:nth-child(4),
    .table-fixed td:nth-child(4) {
        width: 200px;
    }

    .table-fixed th:nth-child(5),
    .table-fixed td:nth-child(5) {
        width: 140px;
    }

    .table-fixed th:last-child,
    .table-fixed td:last-child {
        width: 110px;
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
                    <h2 class="fw-bold mb-1">Kelola Nasabah</h2>
                    <p class="text-muted mb-0">Manajemen data nasabah bank sampah</p>
                </div>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addNasabahModal">
                    <i class="bi bi-person-plus me-2"></i>Tambah Nasabah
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

            <!-- Statistics dengan nilai uang -->
            <div class="row g-4 mb-4">
                <div class="col-lg-3 col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <h3 class="fw-bold text-primary mb-2"><?php echo count($nasabah_list); ?></h3>
                            <p class="text-muted mb-0">Total Nasabah</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <h3 class="fw-bold text-success mb-2"><?php echo $total_active; ?></h3>
                            <p class="text-muted mb-0">Nasabah Aktif</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <h3 class="fw-bold text-warning mb-2"><?php echo number_format($total_weight, 1); ?> kg</h3>
                            <p class="text-muted mb-0">Total Sampah Terkumpul</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <h3 class="fw-bold text-info mb-2"><?php echo formatRupiah($total_value); ?></h3>
                            <p class="text-muted mb-0">Total Nilai Tabungan</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Nasabah List -->
            <div class="card shadow-sm">
                <div class="card-header bg-success">
                    <h5 class="mb-0 fw-bold">Daftar Nasabah</h5>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($nasabah_list)): ?>
                    <div class="text-center py-5 text-muted">
                        <i class="bi bi-people fs-1 d-block mb-3"></i>
                        <h6>Belum Ada Nasabah</h6>
                        <p class="mb-0">Belum ada nasabah yang terdaftar</p>
                    </div>
                    <?php else: ?>
                    <div class="table-container">
                        <table class="table table-hover table-fixed mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>No.</th>
                                    <th>Nasabah</th>
                                    <th>Kategori</th>
                                    <th>Unit Kerja</th>
                                    <th>Statistik</th>
                                    <th>Transaksi Terakhir</th>
                                    <th class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $index = 1; foreach ($nasabah_list as $nasabah): ?>
                                <tr>
                                    <td><?php echo $index++; ?></td>
                                    <td>
                                        <div>
                                            <div class="fw-bold">
                                                <?php echo htmlspecialchars($nasabah['nama_lengkap']); ?></div>
                                            <small
                                                class="text-muted">@<?php echo htmlspecialchars($nasabah['username']); ?></small>
                                        </div>
                                    </td>
                                    <td>
                                        <span
                                            class="badge bg-<?php echo $nasabah['kategori_id'] == 1 ? 'primary' : 'secondary'; ?>">
                                            <?php echo htmlspecialchars($nasabah['nama_kategori']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($nasabah['unit_kerja_nama'] ?: $nasabah['unit_kerja']); ?>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-wrap gap-1">
                                            <span class="badge bg-info">
                                                <?php echo number_format($nasabah['total_transaksi']); ?> transaksi
                                            </span>
                                            <span class="badge bg-warning">
                                                <?php echo number_format(isset($nasabah['total_berat']) ? $nasabah['total_berat'] : 0, 1); ?>
                                                kg
                                            </span>
                                            <span class="badge bg-success">
                                                <?php echo formatRupiah(isset($nasabah['total_nilai']) ? $nasabah['total_nilai'] : 0); ?>
                                            </span>
                                        </div>
                                    </td>
                                    <td>
                                        <?php if ($nasabah['transaksi_terakhir']): ?>
                                        <?php echo formatTanggal($nasabah['transaksi_terakhir']); ?>
                                        <?php else: ?>
                                        <span class="text-muted">Belum ada</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary"
                                                onclick="editNasabah(<?php echo $nasabah['id']; ?>, '<?php echo htmlspecialchars($nasabah['username']); ?>', '<?php echo htmlspecialchars($nasabah['nama_lengkap']); ?>', <?php echo $nasabah['kategori_id']; ?>, <?php echo $nasabah['unit_kerja_id']; ?>)"
                                                data-bs-toggle="modal" data-bs-target="#editNasabahModal">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <?php if ($nasabah['total_transaksi'] == 0): ?>
                                            <button class="btn btn-outline-danger"
                                                onclick="deleteNasabah(<?php echo $nasabah['id']; ?>, '<?php echo htmlspecialchars($nasabah['nama_lengkap']); ?>')"
                                                data-bs-toggle="modal" data-bs-target="#deleteModal">
                                                <i class="bi bi-trash"></i>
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
        </div>
    </div>

    <!-- Add Nasabah Modal -->
    <div class="modal fade" id="addNasabahModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-person-plus me-2"></i>Tambah Nasabah Baru
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="username" class="form-label">Username <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="username" name="username" required>
                            </div>
                            <div class="col-md-6">
                                <label for="password" class="form-label">Password <span
                                        class="text-danger">*</span></label>
                                <input type="password" class="form-control" id="password" name="password" required>
                            </div>
                            <div class="col-12">
                                <label for="nama_lengkap" class="form-label">Nama Lengkap <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap" required>
                            </div>
                            <div class="col-12">
                                <label for="kategori_id" class="form-label">Kategori <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" id="kategori_id" name="kategori_id" required
                                    onchange="updateUnitKerjaAdd()">
                                    <option value="">Pilih Kategori...</option>
                                    <?php foreach ($kategori_list as $kategori): ?>
                                    <option value="<?php echo $kategori['id']; ?>">
                                        <?php echo htmlspecialchars($kategori['nama_kategori']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="unit_kerja_id" class="form-label">Unit Kerja <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" id="unit_kerja_id" name="unit_kerja_id" required>
                                    <option value="">Pilih kategori terlebih dahulu...</option>
                                </select>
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

    <!-- Edit Nasabah Modal -->
    <div class="modal fade" id="editNasabahModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil me-2"></i>Edit Nasabah
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="edit_username" class="form-label">Username <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_username" name="username" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_password" class="form-label">Password Baru</label>
                                <input type="password" class="form-control" id="edit_password" name="password">
                                <div class="form-text">Kosongkan jika tidak ingin mengubah password</div>
                            </div>
                            <div class="col-12">
                                <label for="edit_nama_lengkap" class="form-label">Nama Lengkap <span
                                        class="text-danger">*</span></label>
                                <input type="text" class="form-control" id="edit_nama_lengkap" name="nama_lengkap"
                                    required>
                            </div>
                            <div class="col-12">
                                <label for="edit_kategori_id" class="form-label">Kategori <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" id="edit_kategori_id" name="kategori_id" required
                                    onchange="updateUnitKerjaEdit()">
                                    <option value="">Pilih Kategori...</option>
                                    <?php foreach ($kategori_list as $kategori): ?>
                                    <option value="<?php echo $kategori['id']; ?>">
                                        <?php echo htmlspecialchars($kategori['nama_kategori']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="edit_unit_kerja_id" class="form-label">Unit Kerja <span
                                        class="text-danger">*</span></label>
                                <select class="form-select" id="edit_unit_kerja_id" name="unit_kerja_id" required>
                                    <option value="">Pilih kategori terlebih dahulu...</option>
                                </select>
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
                        <p>Apakah Anda yakin ingin menghapus nasabah <strong id="delete_name"></strong>?</p>
                        <div class="alert alert-warning">
                            <i class="bi bi-exclamation-triangle me-2"></i>
                            Tindakan ini tidak dapat dibatalkan!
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
    // Units data from PHP
    const unitsData = <?php echo json_encode($units_by_category); ?>;

    // Update unit kerja options for add modal
    function updateUnitKerjaAdd() {
        const kategoriSelect = document.getElementById('kategori_id');
        const unitSelect = document.getElementById('unit_kerja_id');
        const selectedKategori = kategoriSelect.value;

        updateUnitOptions(unitSelect, selectedKategori);
    }

    // Update unit kerja options for edit modal
    function updateUnitKerjaEdit() {
        const kategoriSelect = document.getElementById('edit_kategori_id');
        const unitSelect = document.getElementById('edit_unit_kerja_id');
        const selectedKategori = kategoriSelect.value;

        updateUnitOptions(unitSelect, selectedKategori);
    }

    // Generic function to update unit options
    function updateUnitOptions(unitSelect, selectedKategori) {
        // Clear existing options
        unitSelect.innerHTML = '<option value="">Pilih unit kerja...</option>';

        if (selectedKategori && unitsData[selectedKategori]) {
            unitsData[selectedKategori].forEach(function(unit) {
                const option = document.createElement('option');
                option.value = unit.id;
                option.textContent = unit.nama_unit;
                unitSelect.appendChild(option);
            });
        }
    }

    function editNasabah(id, username, nama_lengkap, kategori_id, unit_kerja_id) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_username').value = username;
        document.getElementById('edit_nama_lengkap').value = nama_lengkap;
        document.getElementById('edit_kategori_id').value = kategori_id;

        // Update unit kerja options first
        updateUnitKerjaEdit();

        // Then set the selected unit kerja
        setTimeout(() => {
            document.getElementById('edit_unit_kerja_id').value = unit_kerja_id;
        }, 100);
    }

    function deleteNasabah(id, nama) {
        document.getElementById('delete_id').value = id;
        document.getElementById('delete_name').textContent = nama;
    }
    </script>
</body>

</html>