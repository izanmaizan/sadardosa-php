<?php
// admin/includes/sidebar.php - Updated Sidebar with Jenis Sampah Menu (Compatible with PHP 5.2.6)
if (!defined('ADMIN_ACCESS')) {
    die('Direct access not permitted');
}

// Tentukan halaman aktif
$current_page = basename($_SERVER['PHP_SELF']);

// Menu items configuration
$menu_items = array(
    array(
        'page' => 'dashboard.php',
        'icon' => 'bi-speedometer2',
        'title' => 'Dashboard',
        'url' => 'dashboard.php'
    ),
    array(
        'page' => 'input_transaksi.php',
        'icon' => 'bi-plus-circle',
        'title' => 'Input Transaksi',
        'url' => 'input_transaksi.php'
    ),
    array(
        'page' => 'laporan.php',
        'icon' => 'bi-file-earmark-text',
        'title' => 'Laporan',
        'url' => 'laporan.php'
    ),
    array(
        'page' => 'manage_nasabah.php',
        'icon' => 'bi-people',
        'title' => 'Kelola Nasabah',
        'url' => 'manage_nasabah.php'
    ),
    array(
        'page' => 'manage_unit_kerja.php',
        'icon' => 'bi-building',
        'title' => 'Kelola Unit Kerja',
        'url' => 'manage_unit_kerja.php'
    ),
    array(
        'page' => 'manage_jenis_sampah.php',
        'icon' => 'bi-recycle',
        'title' => 'Kelola Jenis Sampah',
        'url' => 'manage_jenis_sampah.php'
    )
);

$secondary_items = array(
    array(
        'page' => '',
        'icon' => 'bi-house',
        'title' => 'Beranda',
        'url' => '../index.php'
    )
);
?>

<!-- Sidebar -->
<aside class="sidebar bg-white border-end shadow-sm" id="sidebar" role="navigation" aria-label="Main navigation">
    <!-- Sidebar Header -->
    <div class="sidebar-header p-3 border-bottom bg-light">
        <h6 class="fw-bold mb-0 text-success d-flex align-items-center">
            <i class="bi bi-recycle me-2 fs-5" aria-hidden="true"></i>
            <span class="sidebar-text">Admin Panel</span>
        </h6>
    </div>

    <!-- Sidebar Navigation -->
    <nav class="sidebar-nav py-3" role="menu">
        <ul class="nav flex-column px-2">
            <?php foreach ($menu_items as $item): ?>
            <li class="nav-item mb-1" role="none">
                <a class="nav-link d-flex align-items-center px-3 py-2 rounded <?php echo ($current_page == $item['page']) ? 'active bg-success text-white' : 'text-dark'; ?>"
                    href="<?php echo htmlspecialchars($item['url']); ?>" role="menuitem"
                    <?php if ($current_page == $item['page']): ?>aria-current="page" <?php endif; ?>>
                    <i class="bi <?php echo htmlspecialchars($item['icon']); ?> me-3 fs-6" aria-hidden="true"></i>
                    <span class="sidebar-text fw-medium"><?php echo htmlspecialchars($item['title']); ?></span>
                </a>
            </li>
            <?php endforeach; ?>

            <!-- Divider -->
            <li class="nav-item my-3" role="none">
                <hr class="mx-2 opacity-25">
            </li>

            <?php foreach ($secondary_items as $item): ?>
            <li class="nav-item mb-1" role="none">
                <a class="nav-link d-flex align-items-center px-3 py-2 rounded text-dark"
                    href="<?php echo htmlspecialchars($item['url']); ?>" role="menuitem">
                    <i class="bi <?php echo htmlspecialchars($item['icon']); ?> me-3 fs-6" aria-hidden="true"></i>
                    <span class="sidebar-text fw-medium"><?php echo htmlspecialchars($item['title']); ?></span>
                </a>
            </li>
            <?php endforeach; ?>
        </ul>
    </nav>
</aside>