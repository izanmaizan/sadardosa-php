<?php
// nasabah/includes/navbar.php - Responsive Navbar Nasabah (Compatible with PHP 5.2.6)
if (!defined('NASABAH_ACCESS')) {
    die('Direct access not permitted');
}

// Get user info untuk navbar
$stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute(array($_SESSION['user_id']));
$user_navbar = $stmt_user->fetch();

// Gunakan path absolut yang konsisten seperti admin
$foto_profil_navbar = '';
if ($user_navbar['foto_profil']) {
    $foto_profil_navbar = '/sadardosa/uploads/profile/' . $user_navbar['foto_profil'];
}
?>

<!-- Navbar Nasabah -->
<nav class="navbar navbar-expand-lg navbar-dark shadow-sm fixed-top" style="background-color: var(--primary-color) !important;">
    <div class="container">
        <!-- Brand with Logo -->
        <a class="navbar-brand fw-bold d-flex align-items-center" href="../index.php">
            <img src="../assets/images/logo.JPG" alt="Logo Bank Sampah" class="me-2 rounded-circle" width="40" height="40" style="object-fit: cover;">
            <span class="d-none d-sm-inline">Bank Sampah Sadar Dosa</span>
            <span class="d-sm-none">Bank Sampah</span>
        </a>

        <!-- Mobile Toggle -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Navbar Content -->
        <div class="collapse navbar-collapse" id="navbarNav">
            <!-- Navigation Links -->
            <ul class="navbar-nav me-auto">
                <!-- <li class="nav-item">
                    <a class="nav-link" href="buku_tabungan.php">
                        <i class="bi bi-book me-1" aria-hidden="true"></i>
                        <span>Buku Tabungan</span>
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="../index.php">
                        <i class="bi bi-house me-1" aria-hidden="true"></i>
                        <span>Beranda</span>
                    </a>
                </li> -->
            </ul>

            <!-- User Profile Dropdown -->
            <ul class="navbar-nav">
                <li class="nav-item dropdown">
                    <a class="nav-link dropdown-toggle d-flex align-items-center px-3 py-2 rounded-pill bg-white bg-opacity-10 border-0" 
                       href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false" id="userDropdown" aria-label="User menu">
                        <!-- Profile Image/Icon -->
                        <?php if (!empty($foto_profil_navbar)): ?>
                        <img src="<?php echo htmlspecialchars($foto_profil_navbar); ?>" 
                             alt="Profile" 
                             class="rounded-circle me-2" 
                             width="32" 
                             height="32" 
                             style="object-fit: cover; border: 1px solid rgba(255, 255, 255, 0.3);"
                             onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                        <!-- <div class="bg-white bg-opacity-20 rounded-circle d-flex align-items-center justify-content-center me-2"
                             style="width: 32px; height: 32px; display: none;">
                            <i class="bi bi-person-fill text-white"></i>
                        </div> -->
                        <?php else: ?>
                        <div class="bg-white bg-opacity-20 rounded-circle d-flex align-items-center justify-content-center me-2"
                             style="width: 32px; height: 32px;">
                            <i class="bi bi-person-fill text-white"></i>
                        </div>
                        <?php endif; ?>
                        
                        <!-- User Name - Tampil di semua ukuran layar kecuali extra small -->
                        <span class="d-none d-sm-inline fw-medium">
                            <?php echo htmlspecialchars($user_navbar['nama_lengkap']); ?>
                        </span>
                        <i class="bi bi-chevron-down ms-2 d-none d-sm-inline" style="font-size: 0.8rem;"></i>
                    </a>
                    
                    <!-- Dropdown Menu -->
                    <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="min-width: 280px;">
                        <!-- User Info Header -->
                        <li>
                            <div class="dropdown-header py-3">
                                <div class="d-flex align-items-center">
                                    <?php if (!empty($foto_profil_navbar)): ?>
                                    <img src="<?php echo htmlspecialchars($foto_profil_navbar); ?>" 
                                         alt="Profile" 
                                         class="rounded-circle me-3" 
                                         width="48" 
                                         height="48" 
                                         style="object-fit: cover; border: 2px solid #28a745;"
                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                    <!-- <div class="bg-success rounded-circle d-flex align-items-center justify-content-center me-3"
                                         style="width: 48px; height: 48px; display: none;">
                                        <i class="bi bi-person-fill text-white fs-5"></i>
                                    </div> -->
                                    <?php else: ?>
                                    <div class="bg-success rounded-circle d-flex align-items-center justify-content-center me-3"
                                         style="width: 48px; height: 48px;">
                                        <i class="bi bi-person-fill text-white fs-5"></i>
                                    </div>
                                    <?php endif; ?>
                                    <div>
                                        <div class="fw-bold"><?php echo htmlspecialchars($user_navbar['nama_lengkap']); ?></div>
                                        <small class="text-muted">@<?php echo htmlspecialchars($user_navbar['username']); ?></small>
                                        <div><small class="text-muted"><?php echo htmlspecialchars($user_navbar['unit_kerja']); ?></small></div>
                                        <div><span class="badge bg-success">Nasabah</span></div>
                                    </div>
                                </div>
                            </div>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        
                        <!-- Menu Items -->
                        <li>
                            <a class="dropdown-item d-flex align-items-center py-2" href="profile.php">
                                <i class="bi bi-person-circle me-3 text-primary"></i>
                                <div>
                                    <div>Profil Saya</div>
                                    <small class="text-muted">Kelola akun dan preferensi</small>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center py-2" href="buku_tabungan.php">
                                <i class="bi bi-book me-3 text-success"></i>
                                <div>
                                    <div>Buku Tabungan</div>
                                    <small class="text-muted">Lihat riwayat transaksi</small>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center py-2" href="../index.php">
                                <i class="bi bi-house me-3 text-info"></i>
                                <div>
                                    <div>Halaman Utama</div>
                                    <small class="text-muted">Kembali ke beranda</small>
                                </div>
                            </a>
                        </li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center py-2 text-danger" href="../logout.php">
                                <i class="bi bi-box-arrow-right me-3"></i>
                                <div>
                                    <div>Keluar</div>
                                    <small class="text-muted">Logout dari sistem</small>
                                </div>
                            </a>
                        </li>
                    </ul>
                </li>
            </ul>
        </div>
    </div>
</nav>