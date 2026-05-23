<?php
require_once '../config.php';
requireAdmin();
define('ADMIN_ACCESS', true);

$success = '';
$error = '';
$action = isset($_GET['action']) ? $_GET['action'] : '';
$edit_id = isset($_GET['edit']) ? $_GET['edit'] : '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    if ($action === 'add' || $action === 'edit') {
        $nama_unit = trim($_POST['nama_unit']);
        $kategori_id = $_POST['kategori_id'];
        $urutan = isset($_POST['urutan']) ? (int)$_POST['urutan'] : 0;
        $id = isset($_POST['id']) ? $_POST['id'] : '';
        
        // Validation
        if (empty($nama_unit) || empty($kategori_id)) {
            $error = 'Nama unit dan kategori harus diisi';
        } else {
            try {
                if ($action === 'add') {
                    // Check if unit already exists in same category
                    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM unit_kerja WHERE nama_unit = ? AND kategori_id = ?");
                    $stmt_check->execute(array($nama_unit, $kategori_id));
                    if ($stmt_check->fetchColumn() > 0) {
                        $error = 'Unit kerja sudah ada dalam kategori ini';
                    } else {
                        // Insert new unit
                        $stmt = $pdo->prepare("INSERT INTO unit_kerja (nama_unit, kategori_id, urutan) VALUES (?, ?, ?)");
                        $stmt->execute(array($nama_unit, $kategori_id, $urutan));
                        $success = 'Unit kerja berhasil ditambahkan';
                    }
                } else {
                    // Check if unit already exists (exclude current)
                    $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM unit_kerja WHERE nama_unit = ? AND kategori_id = ? AND id != ?");
                    $stmt_check->execute(array($nama_unit, $kategori_id, $id));
                    if ($stmt_check->fetchColumn() > 0) {
                        $error = 'Unit kerja sudah ada dalam kategori ini';
                    } else {
                        // Update unit
                        $stmt = $pdo->prepare("UPDATE unit_kerja SET nama_unit = ?, kategori_id = ?, urutan = ? WHERE id = ?");
                        $stmt->execute(array($nama_unit, $kategori_id, $urutan, $id));
                        $success = 'Unit kerja berhasil diperbarui';
                    }
                }
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan saat menyimpan data';
            }
        }
    } elseif ($action === 'delete') {
        $id = $_POST['id'];
        try {
            // Check if unit is used by users
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE unit_kerja_id = ?");
            $stmt_check->execute(array($id));
            if ($stmt_check->fetchColumn() > 0) {
                $error = 'Tidak dapat menghapus unit kerja yang sedang digunakan';
            } else {
                $stmt = $pdo->prepare("DELETE FROM unit_kerja WHERE id = ?");
                $stmt->execute(array($id));
                $success = 'Unit kerja berhasil dihapus';
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan saat menghapus data';
        }
    } elseif ($action === 'toggle_status') {
        $id = $_POST['id'];
        $status = $_POST['status'];
        try {
            $stmt = $pdo->prepare("UPDATE unit_kerja SET aktif = ? WHERE id = ?");
            $stmt->execute(array($status, $id));
            $success = 'Status unit kerja berhasil diperbarui';
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan saat mengubah status';
        }
    }
}

// Get unit for edit
$edit_unit = null;
if ($edit_id) {
    $stmt_edit = $pdo->prepare("SELECT * FROM unit_kerja WHERE id = ?");
    $stmt_edit->execute(array($edit_id));
    $edit_unit = $stmt_edit->fetch();
    if (!$edit_unit) {
        $error = 'Unit kerja tidak ditemukan';
        $edit_id = '';
    }
}

// Get categories
$stmt_kategori = $pdo->query("SELECT * FROM kategori_user ORDER BY id");
$kategori_list = $stmt_kategori->fetchAll();

// Get units with category info and usage count
$stmt_units = $pdo->query("
    SELECT uk.*, ku.nama_kategori,
           COUNT(u.id) as total_digunakan
    FROM unit_kerja uk 
    LEFT JOIN kategori_user ku ON uk.kategori_id = ku.id
    LEFT JOIN users u ON uk.id = u.unit_kerja_id
    GROUP BY uk.id
    ORDER BY ku.nama_kategori, uk.urutan, uk.nama_unit
");
$units_list = $stmt_units->fetchAll();

// Group units by category
$units_by_category = array();
foreach ($units_list as $unit) {
    $units_by_category[$unit['nama_kategori']][] = $unit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Unit Kerja - Bank Sampah Sadar Dosa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo-nb.png">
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
                    <h2 class="fw-bold mb-1">Kelola Unit Kerja</h2>
                    <p class="text-muted mb-0">Manajemen unit kerja berdasarkan kategori pengguna</p>
                </div>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addUnitModal">
                    <i class="bi bi-plus-circle me-2"></i>Tambah Unit Kerja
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
                <div class="col-lg-3 col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <h3 class="fw-bold text-primary mb-2"><?php echo count($units_list); ?></h3>
                            <p class="text-muted mb-0">Total Unit Kerja</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <h3 class="fw-bold text-success mb-2">
                                <?php echo count(array_filter($units_list, function($u) { return $u['aktif'] == 1; })); ?>
                            </h3>
                            <p class="text-muted mb-0">Unit Aktif</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <h3 class="fw-bold text-info mb-2"><?php echo count($kategori_list); ?></h3>
                            <p class="text-muted mb-0">Kategori</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6">
                    <div class="card shadow-sm">
                        <div class="card-body text-center">
                            <h3 class="fw-bold text-warning mb-2">
                                <?php echo array_sum(array_column($units_list, 'total_digunakan')); ?>
                            </h3>
                            <p class="text-muted mb-0">Total Pengguna</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Units List by Category -->
            <?php foreach ($units_by_category as $kategori => $units): ?>
            <div class="card shadow-sm mb-4">
                <div class="card-header bg-success">
                    <h5 class="mb-0 fw-bold">
                        <i class="bi bi-building me-2"></i><?php echo htmlspecialchars($kategori); ?>
                        <span class="badge bg-secondary ms-2"><?php echo count($units); ?> unit</span>
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th width="50">No.</th>
                                    <th>Nama Unit Kerja</th>
                                    <th width="100" class="text-center">Urutan</th>
                                    <th width="100" class="text-center">Pengguna</th>
                                    <th width="100" class="text-center">Status</th>
                                    <th width="120" class="text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $index = 1; foreach ($units as $unit): ?>
                                <tr>
                                    <td><?php echo $index++; ?></td>
                                    <td>
                                        <div class="fw-bold"><?php echo htmlspecialchars($unit['nama_unit']); ?></div>
                                        <small class="text-muted">ID: <?php echo $unit['id']; ?></small>
                                    </td>
                                    <td class="text-center">
                                        <span class="badge bg-light text-dark"><?php echo $unit['urutan']; ?></span>
                                    </td>
                                    <td class="text-center">
                                        <?php if ($unit['total_digunakan'] > 0): ?>
                                        <span class="badge bg-info"><?php echo $unit['total_digunakan']; ?> orang</span>
                                        <?php else: ?>
                                        <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="text-center">
                                        <form method="POST" class="d-inline">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="id" value="<?php echo $unit['id']; ?>">
                                            <input type="hidden" name="status"
                                                value="<?php echo $unit['aktif'] ? 0 : 1; ?>">
                                            <button type="submit"
                                                class="btn btn-sm <?php echo $unit['aktif'] ? 'btn-success' : 'btn-secondary'; ?>">
                                                <?php echo $unit['aktif'] ? 'Aktif' : 'Nonaktif'; ?>
                                            </button>
                                        </form>
                                    </td>
                                    <td class="text-center">
                                        <div class="btn-group btn-group-sm">
                                            <button class="btn btn-outline-primary"
                                                onclick="editUnit(<?php echo $unit['id']; ?>, '<?php echo htmlspecialchars($unit['nama_unit']); ?>', <?php echo $unit['kategori_id']; ?>, <?php echo $unit['urutan']; ?>)"
                                                data-bs-toggle="modal" data-bs-target="#editUnitModal">
                                                <i class="bi bi-pencil"></i>
                                            </button>
                                            <?php if ($unit['total_digunakan'] == 0): ?>
                                            <button class="btn btn-outline-danger"
                                                onclick="deleteUnit(<?php echo $unit['id']; ?>, '<?php echo htmlspecialchars($unit['nama_unit']); ?>')"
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
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Add Unit Modal -->
    <div class="modal fade" id="addUnitModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-plus-circle me-2"></i>Tambah Unit Kerja
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="add">
                        <div class="mb-3">
                            <label for="nama_unit" class="form-label">Nama Unit Kerja <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama_unit" name="nama_unit" required>
                        </div>
                        <div class="mb-3">
                            <label for="kategori_id" class="form-label">Kategori <span
                                    class="text-danger">*</span></label>
                            <select class="form-select" id="kategori_id" name="kategori_id" required>
                                <option value="">Pilih Kategori...</option>
                                <?php foreach ($kategori_list as $kategori): ?>
                                <option value="<?php echo $kategori['id']; ?>">
                                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="urutan" class="form-label">Urutan</label>
                            <input type="number" class="form-control" id="urutan" name="urutan" value="0" min="0">
                            <div class="form-text">Urutan tampilan dalam dropdown (0 = paling atas)</div>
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

    <!-- Edit Unit Modal -->
    <div class="modal fade" id="editUnitModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title">
                        <i class="bi bi-pencil me-2"></i>Edit Unit Kerja
                    </h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <form method="POST" action="">
                    <div class="modal-body">
                        <input type="hidden" name="action" value="edit">
                        <input type="hidden" name="id" id="edit_id">
                        <div class="mb-3">
                            <label for="edit_nama_unit" class="form-label">Nama Unit Kerja <span
                                    class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="edit_nama_unit" name="nama_unit" required>
                        </div>
                        <div class="mb-3">
                            <label for="edit_kategori_id" class="form-label">Kategori <span
                                    class="text-danger">*</span></label>
                            <select class="form-select" id="edit_kategori_id" name="kategori_id" required>
                                <option value="">Pilih Kategori...</option>
                                <?php foreach ($kategori_list as $kategori): ?>
                                <option value="<?php echo $kategori['id']; ?>">
                                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="edit_urutan" class="form-label">Urutan</label>
                            <input type="number" class="form-control" id="edit_urutan" name="urutan" value="0" min="0">
                            <div class="form-text">Urutan tampilan dalam dropdown (0 = paling atas)</div>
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
                        <p>Apakah Anda yakin ingin menghapus unit kerja <strong id="delete_name"></strong>?</p>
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
    function editUnit(id, nama, kategori_id, urutan) {
        document.getElementById('edit_id').value = id;
        document.getElementById('edit_nama_unit').value = nama;
        document.getElementById('edit_kategori_id').value = kategori_id;
        document.getElementById('edit_urutan').value = urutan;
    }

    function deleteUnit(id, nama) {
        document.getElementById('delete_id').value = id;
        document.getElementById('delete_name').textContent = nama;
    }
    </script>
</body>

</html>