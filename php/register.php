<?php
require_once 'config.php';

// Jika sudah login, redirect ke dashboard
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: nasabah/buku_tabungan.php');
    }
    exit();
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $nama_lengkap = trim($_POST['nama_lengkap']);
    $kategori_id = $_POST['kategori_id'];
    $unit_kerja_id = $_POST['unit_kerja_id'];
    
    // Validation
    if (empty($username) || empty($password) || empty($confirm_password) || empty($nama_lengkap) || empty($kategori_id) || empty($unit_kerja_id)) {
        $error = 'Semua field harus diisi';
    } elseif (strlen($username) < 3) {
        $error = 'Username minimal 3 karakter';
    } elseif (strlen($password) < 6) {
        $error = 'Password minimal 6 karakter';
    } elseif ($password !== $confirm_password) {
        $error = 'Konfirmasi password tidak cocok';
    } else {
        try {
            // Check if username already exists
            $stmt_check = $pdo->prepare("SELECT COUNT(*) FROM users WHERE username = ?");
            $stmt_check->execute(array($username));
            if ($stmt_check->fetchColumn() > 0) {
                $error = 'Username sudah digunakan, silakan pilih username lain';
            } else {
                // Get unit kerja name for backward compatibility
                $stmt_unit = $pdo->prepare("SELECT nama_unit FROM unit_kerja WHERE id = ?");
                $stmt_unit->execute(array($unit_kerja_id));
                $unit_kerja_nama = $stmt_unit->fetchColumn();
                
                // Hash password using available method
                if (function_exists('password_hash')) {
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                } else {
                    // Fallback for older PHP - use md5 (not secure, but works)
                    $hashed_password = md5($password);
                }
                
                // Insert new nasabah
                $stmt = $pdo->prepare("
                    INSERT INTO users (username, password, nama_lengkap, role, unit_kerja, kategori_id, unit_kerja_id) 
                    VALUES (?, ?, ?, 'nasabah', ?, ?, ?)
                ");
                $stmt->execute(array($username, $hashed_password, $nama_lengkap, $unit_kerja_nama, $kategori_id, $unit_kerja_id));
                
                $success = 'Pendaftaran berhasil! Silakan login dengan username dan password yang telah dibuat.';
                
                // Reset form
                $_POST = array();
                
            }
        } catch (PDOException $e) {
            $error = 'Terjadi kesalahan saat menyimpan data: ' . $e->getMessage();
        }
    }
}

// Get categories for form
try {
    $stmt_kategori = $pdo->query("SELECT * FROM kategori_user ORDER BY id");
    $kategori_list = $stmt_kategori->fetchAll();
} catch (PDOException $e) {
    $kategori_list = array();
    $error = 'Tidak dapat memuat data kategori';
}

// Get all units grouped by category
try {
    $stmt_units = $pdo->query("
        SELECT uk.*, ku.nama_kategori 
        FROM unit_kerja uk 
        JOIN kategori_user ku ON uk.kategori_id = ku.id 
        WHERE uk.aktif = 1
        ORDER BY ku.id, uk.urutan, uk.nama_unit
    ");
    $units_list = $stmt_units->fetchAll();
} catch (PDOException $e) {
    $units_list = array();
}

// Group units by category
$units_by_category = array();
foreach ($units_list as $unit) {
    $units_by_category[$unit['kategori_id']][] = $unit;
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Nasabah - Bank Sampah Sadar Dosa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
    <link rel="icon" type="image/x-icon" href="assets/images/logo-nb.png">
</head>

<body class="gradient-bg-primary min-vh-100 d-flex align-items-center">
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8 col-lg-6">
                <div class="card login-card">
                    <div class="card-header login-header text-center py-4">
                        <h4 class="mb-0 fw-bold">
                            <i class="bi bi-person-plus-fill me-2"></i>Daftar Nasabah
                        </h4>
                        <small>Bank Sampah Sadar Dosa - RSUD Mohammad Natsir Solok</small>
                    </div>
                    <div class="card-body p-4">
                        <h5 class="text-center mb-4 text-muted">Pendaftaran Nasabah Baru</h5>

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

                        <form method="POST" action="" class="needs-validation" novalidate>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label for="username" class="form-label">Username <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-person-fill"></i></span>
                                        <input type="text" class="form-control" id="username" name="username"
                                            value="<?php echo htmlspecialchars(isset($_POST['username']) ? $_POST['username'] : ''); ?>"
                                            placeholder="Minimal 3 karakter" minlength="3" required>
                                        <div class="invalid-feedback">
                                            Username minimal 3 karakter
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="nama_lengkap" class="form-label">Nama Lengkap <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-person-badge"></i></span>
                                        <input type="text" class="form-control" id="nama_lengkap" name="nama_lengkap"
                                            value="<?php echo htmlspecialchars(isset($_POST['nama_lengkap']) ? $_POST['nama_lengkap'] : ''); ?>"
                                            placeholder="Nama lengkap sesuai KTP" required>
                                        <div class="invalid-feedback">
                                            Nama lengkap harus diisi
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="kategori_id" class="form-label">Kategori <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-people"></i></span>
                                        <select class="form-select" id="kategori_id" name="kategori_id" required
                                            onchange="updateUnitKerja()">
                                            <option value="">Pilih Kategori...</option>
                                            <?php foreach ($kategori_list as $kategori): ?>
                                            <option value="<?php echo $kategori['id']; ?>"
                                                <?php echo (isset($_POST['kategori_id']) && $_POST['kategori_id'] == $kategori['id']) ? 'selected' : ''; ?>>
                                                <?php echo htmlspecialchars($kategori['nama_kategori']); ?>
                                            </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <div class="invalid-feedback">
                                            Pilih kategori Anda
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label for="unit_kerja_id" class="form-label">Unit Kerja <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-building"></i></span>
                                        <select class="form-select" id="unit_kerja_id" name="unit_kerja_id" required>
                                            <option value="">Pilih kategori terlebih dahulu...</option>
                                        </select>
                                        <div class="invalid-feedback">
                                            Pilih unit kerja Anda
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="password" class="form-label">Password <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                        <input type="password" class="form-control" id="password" name="password"
                                            placeholder="Minimal 6 karakter" minlength="6" required>
                                        <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <div class="invalid-feedback">
                                            Password minimal 6 karakter
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <label for="confirm_password" class="form-label">Konfirmasi Password <span
                                            class="text-danger">*</span></label>
                                    <div class="input-group">
                                        <span class="input-group-text"><i class="bi bi-lock-fill"></i></span>
                                        <input type="password" class="form-control" id="confirm_password"
                                            name="confirm_password" placeholder="Ulangi password" minlength="6"
                                            required>
                                        <button class="btn btn-outline-secondary" type="button"
                                            id="toggleConfirmPassword">
                                            <i class="bi bi-eye"></i>
                                        </button>
                                        <div class="invalid-feedback">
                                            Konfirmasi password harus sama
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- PHP Compatibility Info -->
                            <?php if (!function_exists('password_hash')): ?>
                            <div class="alert alert-warning mt-3">
                                <small>
                                    <i class="bi bi-info-circle me-1"></i>
                                    <strong>Info:</strong> Sistem menggunakan mode kompatibilitas untuk PHP versi lama.
                                </small>
                            </div>
                            <?php endif; ?>

                            <div class="d-grid gap-2 mt-4">
                                <button type="submit" class="btn btn-login btn-lg text-white fw-bold">
                                    <i class="bi bi-person-plus me-2"></i>Daftar Sekarang
                                </button>
                            </div>
                        </form>

                        <hr class="my-4">

                        <div class="text-center">
                            <p class="text-muted mb-2">Sudah punya akun?</p>
                            <a href="login.php" class="btn btn-outline-secondary me-2">
                                <i class="bi bi-box-arrow-in-right me-2"></i>Login
                            </a>
                            <a href="index.php" class="btn btn-outline-secondary">
                                <i class="bi bi-arrow-left me-2"></i>Beranda
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/script.js"></script>

    <script>
    // Units data from PHP - compatible with older browsers
    var unitsData = <?php echo json_encode($units_by_category); ?>;

    // Update unit kerja options based on selected category
    function updateUnitKerja() {
        var kategoriSelect = document.getElementById('kategori_id');
        var unitSelect = document.getElementById('unit_kerja_id');
        var selectedKategori = kategoriSelect.value;

        // Clear existing options
        unitSelect.innerHTML = '<option value="">Pilih unit kerja...</option>';

        if (selectedKategori && unitsData[selectedKategori]) {
            for (var i = 0; i < unitsData[selectedKategori].length; i++) {
                var unit = unitsData[selectedKategori][i];
                var option = document.createElement('option');
                option.value = unit.id;
                option.textContent = unit.nama_unit;
                unitSelect.appendChild(option);
            }
        }

        // Reset validation state
        unitSelect.classList.remove('is-valid', 'is-invalid');
    }

    document.addEventListener('DOMContentLoaded', function() {
        // Toggle password visibility for both password fields
        var togglePassword = document.getElementById('togglePassword');
        var passwordField = document.getElementById('password');
        var toggleConfirmPassword = document.getElementById('toggleConfirmPassword');
        var confirmPasswordField = document.getElementById('confirm_password');

        if (togglePassword && passwordField) {
            togglePassword.addEventListener('click', function() {
                var icon = this.querySelector('i');
                if (passwordField.type === 'password') {
                    passwordField.type = 'text';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                } else {
                    passwordField.type = 'password';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            });
        }

        if (toggleConfirmPassword && confirmPasswordField) {
            toggleConfirmPassword.addEventListener('click', function() {
                var icon = this.querySelector('i');
                if (confirmPasswordField.type === 'password') {
                    confirmPasswordField.type = 'text';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                } else {
                    confirmPasswordField.type = 'password';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            });
        }

        // Password confirmation validation
        if (confirmPasswordField && passwordField) {
            confirmPasswordField.addEventListener('input', function() {
                if (passwordField.value !== this.value) {
                    this.setCustomValidity('Password tidak cocok');
                } else {
                    this.setCustomValidity('');
                }
            });
        }

        // Form validation
        var form = document.querySelector('.needs-validation');
        if (form) {
            form.addEventListener('submit', function(event) {
                if (!form.checkValidity()) {
                    event.preventDefault();
                    event.stopPropagation();
                }
                form.classList.add('was-validated');
            });
        }

        // Restore unit kerja options if form has been submitted with errors
        <?php if (isset($_POST['kategori_id']) && !empty($_POST['kategori_id'])): ?>
        updateUnitKerja();
        <?php if (isset($_POST['unit_kerja_id'])): ?>
        document.getElementById('unit_kerja_id').value = '<?php echo $_POST['unit_kerja_id']; ?>';
        <?php endif; ?>
        <?php endif; ?>
    });
    </script>
</body>

</html>