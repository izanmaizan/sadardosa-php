<?php
// error.php - Error Handler untuk Bank Sampah Sadar Dosa (Compatible with PHP 5.2.6)

$error_code = isset($_GET['code']) ? $_GET['code'] : '404';
$error_message = '';
$error_description = '';

switch ($error_code) {
    case '403':
        $error_message = 'Akses Ditolak';
        $error_description = 'Anda tidak memiliki izin untuk mengakses halaman ini.';
        break;
    case '404':
        $error_message = 'Halaman Tidak Ditemukan';
        $error_description = 'Halaman yang Anda cari tidak dapat ditemukan.';
        break;
    case '500':
        $error_message = 'Kesalahan Server';
        $error_description = 'Terjadi kesalahan pada server. Silakan coba lagi nanti.';
        break;
    default:
        $error_message = 'Terjadi Kesalahan';
        $error_description = 'Terjadi kesalahan yang tidak terduga.';
}

if (function_exists('http_response_code')) {
    http_response_code($error_code);
} else {
    // For PHP < 5.4.0
    header('HTTP/1.1 ' . $error_code . ' ' . $error_message);
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Error <?php echo $error_code; ?> - Bank Sampah Sadar Dosa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css" rel="stylesheet">
    <link href="assets/style.css" rel="stylesheet">
</head>

<body class="gradient-bg-primary min-vh-100 d-flex align-items-center">
    <div class="container">
        <div class="error-container">
            <div class="card error-card">
                <div class="card-body text-center p-5">
                    <div class="mb-4">
                        <i class="bi bi-exclamation-triangle error-icon"></i>
                    </div>

                    <div class="error-code mb-3"><?php echo $error_code; ?></div>

                    <h2 class="h4 fw-bold mb-3"><?php echo htmlspecialchars($error_message); ?></h2>

                    <p class="text-muted mb-4"><?php echo htmlspecialchars($error_description); ?></p>

                    <div class="d-grid gap-2 d-md-flex justify-content-md-center">
                        <a href="javascript:history.back()" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-2"></i>Kembali
                        </a>
                        <a href="index.php" class="btn btn-success">
                            <i class="bi bi-house me-2"></i>Beranda
                        </a>
                    </div>

                    <hr class="my-4">

                    <div class="text-center">
                        <small class="text-muted">
                            <i class="bi bi-recycle me-1"></i>
                            Bank Sampah Sadar Dosa<br>
                            RSUD Mohammad Natsir Solok
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="assets/script.js"></script>
</body>

</html>