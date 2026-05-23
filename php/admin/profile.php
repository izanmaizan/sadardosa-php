<?php
require_once '../config.php';
requireAdmin();
define('ADMIN_ACCESS', true);

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    
    if ($action === 'update_profile') {
        $nama_lengkap = trim($_POST['nama_lengkap']);
        $username = trim($_POST['username']);
        $unit_kerja = trim($_POST['unit_kerja']);
        
        if (empty($nama_lengkap) || empty($username) || empty($unit_kerja)) {
            $error = 'Semua field harus diisi';
        } else {
            try {
                // Check if username already exists (exclude current user)
                $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ? AND id != ?");
                $stmt_check->execute(array($username, $_SESSION['user_id']));
                if ($stmt_check->fetchColumn() > 0) {
                    $error = 'Username sudah digunakan';
                } else {
                    $stmt = $pdo->prepare("UPDATE users SET nama_lengkap = ?, username = ?, unit_kerja = ? WHERE id = ?");
                    $stmt->execute(array($nama_lengkap, $username, $unit_kerja, $_SESSION['user_id']));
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
                $new_filename = 'admin_' . $_SESSION['user_id'] . '_' . time() . '.' . $file_ext;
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

// Get current user data
$stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute(array($_SESSION['user_id']));
$user = $stmt_user->fetch();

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
    <title>Profil Admin - Bank Sampah Sadar Dosa</title>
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
                            <p class="text-muted mb-3"><?php echo htmlspecialchars($user['unit_kerja']); ?></p>

                            <!-- Upload Photo Form -->
                            <form method="POST" enctype="multipart/form-data" class="mb-3">
                                <input type="hidden" name="action" value="upload_photo">
                                <div class="mb-3">
                                    <input type="file" class="form-control" name="foto_profil" accept="image/*"
                                        required>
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
                                                <label for="unit_kerja" class="form-label">Unit Kerja</label>
                                                <select class="form-select" id="unit_kerja" name="unit_kerja" required>
                                                    <option value="">Pilih Unit Kerja...</option>
                                                    <option value="Direktur" <?php echo ($user['unit_kerja'] == 'Direktur') ? 'selected' : ''; ?>>Direktur</option>
                                                    <option value="Wakil Direktur" <?php echo ($user['unit_kerja'] == 'Wakil Direktur') ? 'selected' : ''; ?>>Wakil Direktur</option>
                                                    <option value="IGD" <?php echo ($user['unit_kerja'] == 'IGD') ? 'selected' : ''; ?>>IGD (Instalasi Gawat Darurat)</option>
                                                    <option value="Rawat Inap" <?php echo ($user['unit_kerja'] == 'Rawat Inap') ? 'selected' : ''; ?>>Rawat Inap</option>
                                                    <option value="Rawat Jalan" <?php echo ($user['unit_kerja'] == 'Rawat Jalan') ? 'selected' : ''; ?>>Rawat Jalan</option>
                                                    <option value="Laboratorium" <?php echo ($user['unit_kerja'] == 'Laboratorium') ? 'selected' : ''; ?>>Laboratorium</option>
                                                    <option value="Radiologi" <?php echo ($user['unit_kerja'] == 'Radiologi') ? 'selected' : ''; ?>>Radiologi</option>
                                                    <option value="Farmasi" <?php echo ($user['unit_kerja'] == 'Farmasi') ? 'selected' : ''; ?>>Farmasi</option>
                                                    <option value="Kamar Bedah" <?php echo ($user['unit_kerja'] == 'Kamar Bedah') ? 'selected' : ''; ?>>Kamar Bedah</option>
                                                    <option value="ICU" <?php echo ($user['unit_kerja'] == 'ICU') ? 'selected' : ''; ?>>ICU</option>
                                                    <option value="Hemodialisa" <?php echo ($user['unit_kerja'] == 'Hemodialisa') ? 'selected' : ''; ?>>Hemodialisa</option>
                                                    <option value="Kebidanan" <?php echo ($user['unit_kerja'] == 'Kebidanan') ? 'selected' : ''; ?>>Kebidanan</option>
                                                    <option value="Anak" <?php echo ($user['unit_kerja'] == 'Anak') ? 'selected' : ''; ?>>Anak</option>
                                                    <option value="Bedah" <?php echo ($user['unit_kerja'] == 'Bedah') ? 'selected' : ''; ?>>Bedah</option>
                                                    <option value="Penyakit Dalam" <?php echo ($user['unit_kerja'] == 'Penyakit Dalam') ? 'selected' : ''; ?>>Penyakit Dalam</option>
                                                    <option value="Tata Usaha" <?php echo ($user['unit_kerja'] == 'Tata Usaha') ? 'selected' : ''; ?>>Tata Usaha</option>
                                                    <option value="Keuangan" <?php echo ($user['unit_kerja'] == 'Keuangan') ? 'selected' : ''; ?>>Keuangan</option>
                                                    <option value="SDM" <?php echo ($user['unit_kerja'] == 'SDM') ? 'selected' : ''; ?>>SDM</option>
                                                    <option value="IT" <?php echo ($user['unit_kerja'] == 'IT') ? 'selected' : ''; ?>>IT</option>
                                                    <option value="Maintenance" <?php echo ($user['unit_kerja'] == 'Maintenance') ? 'selected' : ''; ?>>Maintenance</option>
                                                    <option value="Keamanan" <?php echo ($user['unit_kerja'] == 'Keamanan') ? 'selected' : ''; ?>>Keamanan</option>
                                                    <option value="Cleaning Service" <?php echo ($user['unit_kerja'] == 'Cleaning Service') ? 'selected' : ''; ?>>Cleaning Service</option>
                                                    <option value="Gizi" <?php echo ($user['unit_kerja'] == 'Gizi') ? 'selected' : ''; ?>>Gizi</option>
                                                    <option value="Laundry" <?php echo ($user['unit_kerja'] == 'Laundry') ? 'selected' : ''; ?>>Laundry</option>
                                                    <option value="Lain-lain" <?php echo ($user['unit_kerja'] == 'Lain-lain') ? 'selected' : ''; ?>>Lain-lain</option>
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
                                <div class="card-header bg-success text-white">
                                    <h5 class="mb-0 fw-bold">
                                        <i class="bi bi-shield-lock me-2"></i>Ubah Password
                                    </h5>
                                </div>
                                <div class="card-body p-4">
                                    <form method="POST">
                                        <input type="hidden" name="action" value="change_password">
                                        <div class="row g-3">
                                            <div class="col-12">
                                                <label for="current_password" class="form-label">Password Saat
                                                    Ini</label>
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
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="../assets/script.js"></script>
</body>

</html>