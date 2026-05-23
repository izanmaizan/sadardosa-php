<?php
require_once '../config.php';
requireNasabah();
define('NASABAH_ACCESS', true);

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    if ($action === 'update_profile') {
        $nama_lengkap = trim($_POST['nama_lengkap']);
        $username = trim($_POST['username']);
        $kategori_id = $_POST['kategori_id'];
        $unit_kerja_id = $_POST['unit_kerja_id'];
        
        if (empty($nama_lengkap) || empty($username) || empty($kategori_id) || empty($unit_kerja_id)) {
            $error = 'Semua field harus diisi';
        } else {
            try {
                // Check if username already exists (exclude current user)
                $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
                $stmt_check->execute(array($username, $_SESSION['user_id']));
                if ($stmt_check->fetchColumn() > 0) {
                    $error = 'Username sudah digunakan';
                } else {
                    // Get unit kerja name for backward compatibility
                    $stmt_unit = $pdo->prepare("SELECT nama_unit FROM unit_kerja WHERE id = ?");
                    $stmt_unit->execute(array($unit_kerja_id));
                    $unit_kerja_nama = $stmt_unit->fetchColumn();
                    
                    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, username = ?, unit_kerja = ?, kategori_id = ?, unit_kerja_id = ? WHERE id = ?");
                    $stmt->execute(array($nama_lengkap, $username, $unit_kerja_nama, $kategori_id, $unit_kerja_id, $_SESSION['user_id']));
                    $_SESSION['nama_lengkap'] = $nama_lengkap;
                    $_SESSION['username'] = $username;
                    $success = 'Profil berhasil diperbarui';
                }
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan saat memperbarui profil';
            }
        }
    } elseif ($action === 'change_password') {
        $current_password = $_POST['current_password'];
        $new_password = $_POST['new_password'];
        $confirm_password = $_POST['confirm_password'];
        
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            $error = 'Semua field password harus diisi';
        } elseif ($new_password !== $confirm_password) {
            $error = 'Konfirmasi password tidak cocok';
        } elseif (strlen($new_password) < 6) {
            $error = 'Password baru minimal 6 karakter';
        } else {
            try {
                // Verify current password
                $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
                $stmt->execute(array($_SESSION['user_id']));
                $current_hash = $stmt->fetchColumn();
                
                if (!password_verify($current_password, $current_hash)) {
                    $error = 'Password saat ini salah';
                } else {
                    $new_hash = password_hash($new_password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                    $stmt->execute(array($new_hash, $_SESSION['user_id']));
                    $success = 'Password berhasil diubah';
                }
            } catch (PDOException $e) {
                $error = 'Terjadi kesalahan saat mengubah password';
            }
        }
    } elseif ($action === 'upload_photo') {
        if (isset($_FILES['foto_profil']) && $_FILES['foto_profil']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../uploads/profile/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0755, true);
            }
            
            $file_tmp = $_FILES['foto_profil']['tmp_name'];
            $file_name = $_FILES['foto_profil']['name'];
            $file_size = $_FILES['foto_profil']['size'];
            $file_ext = strtolower(pathinfo($file_name, PATHINFO_EXTENSION));
            
            $allowed_ext = array('jpg', 'jpeg', 'png', 'gif');
            $max_size = 2 * 1024 * 1024; // 2MB
            
            if (!in_array($file_ext, $allowed_ext)) {
                $error = 'Format file tidak diizinkan. Gunakan JPG, JPEG, PNG, atau GIF';
            } elseif ($file_size > $max_size) {
                $error = 'Ukuran file terlalu besar. Maksimal 2MB';
            } else {
                $new_filename = 'nasabah_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_ext;
                $upload_path = $upload_dir . $new_filename;
                
                if (move_uploaded_file($file_tmp, $upload_path)) {
                    // Delete old photo if exists
                    $stmt = $pdo->prepare("SELECT foto_profil FROM users WHERE id = ?");
                    $stmt->execute(array($_SESSION['user_id']));
                    $old_photo = $stmt->fetchColumn();
                    if ($old_photo && file_exists($upload_dir . $old_photo)) {
                        unlink($upload_dir . $old_photo);
                    }
                    
                    // Update database
                    $stmt = $pdo->prepare("UPDATE users SET foto_profil = ? WHERE id = ?");
                    $stmt->execute(array($new_filename, $_SESSION['user_id']));
                    $success = 'Foto profil berhasil diperbarui';
                } else {
                    $error = 'Gagal mengupload foto';
                }
            }
        } else {
            $error = 'Silakan pilih file foto';
        }
    } elseif ($action === 'delete_photo') {
        try {
            $stmt = $pdo->prepare("SELECT foto_profil FROM users WHERE id = ?");
            $stmt->execute(array($_SESSION['user_id']));
            $foto_profil = $stmt->fetchColumn();
            
            if ($foto_profil && file_exists('../uploads/profile/' . $foto_profil)) {
                unlink('../uploads/profile/' . $foto_profil);
            }
            
            $stmt = $pdo->prepare("UPDATE users SET foto_profil = NULL WHERE id = ?");
            $stmt->execute(array($_SESSION['user_id']));
            $success = 'Foto profil berhasil dihapus';
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan saat menghapus foto';
        }
    }
}

// Get current user data with kategori info
$stmt_user = $pdo->prepare("
    SELECT u.*, ku.nama_kategori, uk.nama_unit as unit_kerja_nama
    FROM users u 
    LEFT JOIN kategori_user ku ON u.kategori_id = ku.id
    LEFT JOIN unit_kerja uk ON u.unit_kerja_id = uk.id
    WHERE u.id = ?
");
$stmt_user->execute(array($_SESSION['user_id']));
$user = $stmt_user->fetch();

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

// Gunakan path yang sama dengan path upload
$foto_profil_path = '';
if ($user['foto_profil']) {
    $foto_profil_path = '../uploads/profile/' . $user['foto_profil'];
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Bank Sampah Sadar Dosa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="../assets/style.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="../assets/images/logo-nb.png">

    <style>
    /* Perbaikan untuk navbar fixed positioning */
    body {
        padding-top: 80px;
        /* Sesuaikan dengan tinggi navbar */
    }

    /* Perbaikan font subtitle untuk konsistensi */
    .subtitle-profile {
        font-size: 0.95rem;
        color: #6c757d;
        font-weight: 400;
        line-height: 1.4;
        margin-bottom: 0 !important;
    }

    @media (max-width: 768px) {
        body {
            padding-top: 70px;
            /* Navbar lebih pendek di mobile */
        }

        .subtitle-profile {
            font-size: 0.875rem;
            line-height: 1.3;
        }
    }

    @media (max-width: 575px) {
        body {
            padding-top: 65px;
            /* Navbar paling pendek di small mobile */
        }
    }

    /* Perbaikan spacing header */
    .profile-header {
        margin-bottom: 1.5rem;
        margin-top: 1rem;
    }

    .profile-header h2 {
        margin-bottom: 0.25rem;
    }
    </style>
</head>

<body class="bg-light">
    <!-- Navbar -->
    <?php include 'includes/navbar.php'; ?>

    <div class="container my-4">
        <!-- Header -->
        <div class="profile-header">
            <h2 class="fw-bold">Profil Saya</h2>
            <p class="subtitle-profile">Kelola informasi profil dan pengaturan akun Anda</p>
        </div>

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
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <div class="row g-4">
            <!-- Profile Photo -->
            <div class="col-lg-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-success text-white">
                        <h5 class="mb-0 fw-bold">
                            <i class="bi bi-person-circle me-2"></i>Foto Profil
                        </h5>
                    </div>
                    <div class="card-body text-center p-4">
                        <div class="mb-4">
                            <?php if ($foto_profil_path && file_exists($foto_profil_path)): ?>
                            <img src="<?php echo $foto_profil_path; ?>" alt="Profile" class="rounded-circle mb-3"
                                style="width: 150px; height: 150px; object-fit: cover;">
                            <?php else: ?>
                            <div class="bg-success rounded-circle d-inline-flex align-items-center justify-content-center mb-3"
                                style="width: 150px; height: 150px;">
                                <i class="bi bi-person-fill text-white" style="font-size: 4rem;"></i>
                            </div>
                            <?php endif; ?>
                        </div>

                        <h5 class="fw-bold"><?php echo htmlspecialchars($user['nama_lengkap']); ?></h5>
                        <div class="mb-2">
                            <span
                                class="badge bg-<?php echo $user['kategori_id'] == 1 ? 'primary' : 'secondary'; ?> mb-1">
                                <?php echo htmlspecialchars($user['nama_kategori']); ?>
                            </span>
                        </div>
                        <p class="text-muted mb-3">
                            <?php echo htmlspecialchars($user['unit_kerja_nama'] ?: $user['unit_kerja']); ?></p>

                        <!-- Upload Photo Form -->
                        <form method="POST" enctype="multipart/form-data" class="mb-3">
                            <input type="hidden" name="action" value="upload_photo">
                            <div class="mb-3">
                                <input type="file" class="form-control" name="foto_profil" accept="image/*" required>
                                <div class="form-text">Format: JPG, JPEG, PNG, GIF. Maksimal 2MB</div>
                            </div>
                            <button type="submit" class="btn btn-success">
                                <i class="bi bi-upload me-1"></i>Upload Foto
                            </button>
                        </form>

                        <?php if ($foto_profil_path && file_exists($foto_profil_path)): ?>
                        <form method="POST" class="d-inline">
                            <input type="hidden" name="action" value="delete_photo">
                            <button type="submit" class="btn btn-outline-danger btn-sm"
                                onclick="return confirm('Yakin ingin menghapus foto profil?')">
                                <i class="bi bi-trash me-1"></i>Hapus Foto
                            </button>
                        </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Profile Information -->
            <div class="col-lg-8">
                <div class="row g-4">
                    <!-- Update Profile -->
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-primary text-white">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-person-gear me-2"></i>Informasi Profil
                                </h5>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST">
                                    <input type="hidden" name="action" value="update_profile">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label for="nama_lengkap" class="form-label">Nama Lengkap</label>
                                            <input type="text" class="form-control" id="nama_lengkap"
                                                name="nama_lengkap"
                                                value="<?php echo htmlspecialchars($user['nama_lengkap']); ?>" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="username" class="form-label">Username</label>
                                            <input type="text" class="form-control" id="username" name="username"
                                                value="<?php echo htmlspecialchars($user['username']); ?>" required>
                                        </div>
                                        <div class="col-12">
                                            <label for="kategori_id" class="form-label">Kategori</label>
                                            <select class="form-select" id="kategori_id" name="kategori_id" required
                                                onchange="updateUnitKerja()">
                                                <option value="">Pilih Kategori...</option>
                                                <?php foreach ($kategori_list as $kategori): ?>
                                                <option value="<?php echo $kategori['id']; ?>"
                                                    <?php echo ($user['kategori_id'] == $kategori['id']) ? 'selected' : ''; ?>>
                                                    <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                                </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <label for="unit_kerja_id" class="form-label">Unit Kerja</label>
                                            <select class="form-select" id="unit_kerja_id" name="unit_kerja_id"
                                                required>
                                                <option value="">Pilih unit kerja...</option>
                                            </select>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-success">
                                                <i class="bi bi-save me-1"></i>Simpan Perubahan
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Change Password -->
                    <div class="col-12">
                        <div class="card border-0 shadow-sm">
                            <div class="card-header bg-success text-dark">
                                <h5 class="mb-0 fw-bold">
                                    <i class="bi bi-shield-lock me-2"></i>Ubah Password
                                </h5>
                            </div>
                            <div class="card-body p-4">
                                <form method="POST">
                                    <input type="hidden" name="action" value="change_password">
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label for="current_password" class="form-label">Password Saat Ini</label>
                                            <input type="password" class="form-control" id="current_password"
                                                name="current_password" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="new_password" class="form-label">Password Baru</label>
                                            <input type="password" class="form-control" id="new_password"
                                                name="new_password" minlength="6" required>
                                        </div>
                                        <div class="col-md-6">
                                            <label for="confirm_password" class="form-label">Konfirmasi Password
                                                Baru</label>
                                            <input type="password" class="form-control" id="confirm_password"
                                                name="confirm_password" minlength="6" required>
                                        </div>
                                        <div class="col-12">
                                            <button type="submit" class="btn btn-success">
                                                <i class="bi bi-key me-1"></i>Ubah Password
                                            </button>
                                        </div>
                                    </div>
                                </form>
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
    // Units data from PHP
    const unitsData = <?php echo json_encode($units_by_category); ?>;

    // Update unit kerja options based on selected category
    function updateUnitKerja() {
        const kategoriSelect = document.getElementById('kategori_id');
        const unitSelect = document.getElementById('unit_kerja_id');
        const selectedKategori = kategoriSelect.value;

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

    document.addEventListener('DOMContentLoaded', function() {
        // Initialize unit kerja options on page load
        updateUnitKerja();

        // Set current unit kerja value
        <?php if ($user['unit_kerja_id']): ?>
        setTimeout(() => {
            document.getElementById('unit_kerja_id').value = '<?php echo $user['unit_kerja_id']; ?>';
        }, 100);
        <?php endif; ?>
    });
    </script>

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
</body>

</html>