<?php
// admin/includes/navbar.php - Responsive Navbar (Compatible with PHP 5.2.6)
if (!defined('ADMIN_ACCESS')) {
    die('Direct access not permitted');
}

// Get user info untuk navbar
$stmt_user = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt_user->execute(array($_SESSION['user_id']));
$user_navbar = $stmt_user->fetch();

// Gunakan path absolut yang konsisten dengan profile.php
$foto_profil_navbar = '';
if ($user_navbar['foto_profil']) {
    $foto_profil_navbar = '/sadardosa/uploads/profile/' . $user_navbar['foto_profil'];
}
?>

<!-- Top Navbar -->
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom fixed-top shadow-sm">
    <div class="container-fluid">
        <!-- Sidebar Toggle Button -->
        <button class="btn btn-outline-success me-2 me-md-3" type="button" id="sidebarToggle" aria-label="Toggle sidebar">
            <i class="bi bi-list"></i>
        </button>

        <!-- Brand with Logo -->
        <div class="navbar-brand mb-0 h1 flex-grow-1 flex-md-grow-0 fw-bold text-dark d-flex align-items-center">
            <img src="/sadardosa/assets/images/logo.JPG" alt="Logo Bank Sampah" class="me-2 rounded-circle" width="40" height="40" style="object-fit: cover;">
            <span id="pageTitle">Dashboard</span>
        </div>

        <!-- Spacer for larger screens -->
        <div class="d-none d-md-block flex-grow-1"></div>

        <!-- User Profile Dropdown -->
        <div class="dropdown">
            <button class="btn btn-light text-decoration-none dropdown-toggle d-flex align-items-center px-3 py-2 rounded-pill border-0" 
                    type="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false"
                    aria-label="User menu">
                
                <!-- Foto Profil - Tampilkan jika ada, fallback ke default icon -->
                <?php if (!empty($foto_profil_navbar)): ?>
                <img src="<?php echo htmlspecialchars($foto_profil_navbar); ?>" 
                     alt="Profile" 
                     class="rounded-circle me-2" 
                     width="32" 
                     height="32"
                     style="object-fit: cover; border: 1px solid #dee2e6;"
                     onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                <!-- <div class="bg-success rounded-circle d-flex align-items-center justify-content-center me-2"
                     style="width: 32px; height: 32px; display: none;">
                    <i class="bi bi-person-fill text-white"></i>
                </div> -->
                <?php else: ?>
                <div class="bg-success rounded-circle d-flex align-items-center justify-content-center me-2"
                     style="width: 32px; height: 32px;">
                    <i class="bi bi-person-fill text-white"></i>
                </div>
                <?php endif; ?>
                
                <span class="text-dark fw-medium d-none d-sm-inline">
                    <?php echo htmlspecialchars($user_navbar['nama_lengkap']); ?>
                </span>
                <i class="bi bi-chevron-down ms-2 d-none d-sm-inline" style="font-size: 0.8rem;"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow border-0" style="min-width: 250px;">
                <li>
                    <div class="dropdown-header py-3">
                        <div class="d-flex align-items-center">
                            
                            <!-- Foto Profil di Dropdown - Tampilkan jika ada, fallback ke default -->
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
                                <div><span class="badge bg-success">Administrator</span></div>
                            </div>
                        </div>
                    </div>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item d-flex align-items-center py-2" href="profile.php">
                        <i class="bi bi-person-circle me-3 text-primary"></i>
                        <div>
                            <div>Profil Saya</div>
                            <small class="text-muted">Kelola akun dan preferensi</small>
                        </div>
                    </a>
                </li>
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a class="dropdown-item d-flex align-items-center py-2 text-danger" href="/sadardosa/logout.php">
                        <i class="bi bi-box-arrow-right me-3"></i>
                        <div>
                            <div>Keluar</div>
                            <small class="text-muted">Logout dari sistem</small>
                        </div>
                    </a>
                </li>
            </ul>
        </div>
    </div>
</nav>