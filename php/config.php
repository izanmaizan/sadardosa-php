<?php
// Database configuration - Compatible dengan PHP versi lama
$host = 'db';
$dbname = 'sadardosa';
$username = 'root';
$password = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Test connection
    $pdo->query("SELECT 1");
} catch(PDOException $e) {
    die("Database Connection Failed: " . $e->getMessage() . "\n<br>Please check your database configuration.");
}

// Start session if not already started - Compatible dengan PHP versi lama
if (session_id() == '') {
    session_start();
}

// Authentication functions
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['role']);
}

function isAdmin() {
    return isLoggedIn() && $_SESSION['role'] === 'admin';
}

function isNasabah() {
    return isLoggedIn() && $_SESSION['role'] === 'nasabah';
}

function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: ../login.php');
        exit();
    }
}

function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        header('Location: ../access_denied.php');
        exit();
    }
}

function requireNasabah() {
    requireLogin();
    if (!isNasabah()) {
        header('Location: ../access_denied.php');
        exit();
    }
}

// Safe database helper functions
function tableExists($pdo, $tableName) {
    try {
        $stmt = $pdo->prepare("SHOW TABLES LIKE ?");
        $stmt->execute(array($tableName));
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("Error checking table existence: " . $e->getMessage());
        return false;
    }
}

function columnExists($pdo, $tableName, $columnName) {
    try {
        $stmt = $pdo->prepare("SHOW COLUMNS FROM `$tableName` LIKE ?");
        $stmt->execute(array($columnName));
        return $stmt->rowCount() > 0;
    } catch (PDOException $e) {
        error_log("Error checking column existence: " . $e->getMessage());
        return false;
    }
}

// Unit Kerja Helper Functions - dengan error handling
function getKategoriList($pdo) {
    try {
        if (!tableExists($pdo, 'kategori_user')) {
            return array();
        }
        $stmt = $pdo->query("SELECT * FROM kategori_user ORDER BY id");
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting kategori list: " . $e->getMessage());
        return array();
    }
}

function getUnitKerjaByKategori($pdo, $kategori_id = null, $aktif_only = true) {
    try {
        if (!tableExists($pdo, 'unit_kerja') || !tableExists($pdo, 'kategori_user')) {
            return array();
        }
        
        $where_clause = $aktif_only ? "WHERE uk.aktif = 1" : "";
        if ($kategori_id) {
            $where_clause .= $aktif_only ? " AND uk.kategori_id = ?" : "WHERE uk.kategori_id = ?";
        }
        
        $sql = "
            SELECT uk.*, ku.nama_kategori 
            FROM unit_kerja uk 
            JOIN kategori_user ku ON uk.kategori_id = ku.id 
            $where_clause
            ORDER BY ku.id, uk.urutan, uk.nama_unit
        ";
        
        $stmt = $pdo->prepare($sql);
        if ($kategori_id) {
            $stmt->execute(array($kategori_id));
        } else {
            $stmt->execute();
        }
        
        return $stmt->fetchAll();
    } catch(PDOException $e) {
        error_log("Error getting unit kerja: " . $e->getMessage());
        return array();
    }
}

function getUnitKerjaGroupedByKategori($pdo, $aktif_only = true) {
    $units = getUnitKerjaByKategori($pdo, null, $aktif_only);
    $grouped = array();
    
    foreach ($units as $unit) {
        if (isset($unit['kategori_id'])) {
            $grouped[$unit['kategori_id']][] = $unit;
        }
    }
    
    return $grouped;
}

function getUnitKerjaById($pdo, $unit_id) {
    try {
        if (!tableExists($pdo, 'unit_kerja') || !tableExists($pdo, 'kategori_user')) {
            return false;
        }
        
        $stmt = $pdo->prepare("
            SELECT uk.*, ku.nama_kategori 
            FROM unit_kerja uk 
            JOIN kategori_user ku ON uk.kategori_id = ku.id 
            WHERE uk.id = ?
        ");
        $stmt->execute(array($unit_id));
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error getting unit kerja by ID: " . $e->getMessage());
        return false;
    }
}

function getKategoriById($pdo, $kategori_id) {
    try {
        if (!tableExists($pdo, 'kategori_user')) {
            return false;
        }
        
        $stmt = $pdo->prepare("SELECT * FROM kategori_user WHERE id = ?");
        $stmt->execute(array($kategori_id));
        return $stmt->fetch();
    } catch(PDOException $e) {
        error_log("Error getting kategori by ID: " . $e->getMessage());
        return false;
    }
}

// Utility functions
function formatRupiah($angka) {
    return 'Rp ' . number_format($angka, 0, ',', '.');
}

function formatTanggal($tanggal) {
    $bulan = array(
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    );
    
    $split = explode('-', $tanggal);
    if (count($split) == 3) {
        $bulan_idx = (int)$split[1];
        return $split[2] . ' ' . (isset($bulan[$bulan_idx]) ? $bulan[$bulan_idx] : $split[1]) . ' ' . $split[0];
    }
    return $tanggal;
}

function formatTanggalWaktu($datetime) {
    $timestamp = strtotime($datetime);
    return date('d/m/Y H:i', $timestamp);
}

function generateNomorTransaksi() {
    return 'TRX' . date('Ymd') . rand(1000, 9999);
}

// Validation functions
function validateUnitKerja($pdo, $kategori_id, $unit_kerja_id) {
    try {
        if (!tableExists($pdo, 'unit_kerja')) {
            return false;
        }
        
        $stmt = $pdo->prepare("
            SELECT COUNT(*) FROM unit_kerja 
            WHERE id = ? AND kategori_id = ? AND aktif = 1
        ");
        $stmt->execute(array($unit_kerja_id, $kategori_id));
        return $stmt->fetchColumn() > 0;
    } catch(PDOException $e) {
        error_log("Error validating unit kerja: " . $e->getMessage());
        return false;
    }
}

function sanitizeInput($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Log functions - Compatible dengan PHP versi lama
function logActivity($pdo, $user_id, $activity, $details = null) {
    try {
        // Check if activity_log table exists
        if (!tableExists($pdo, 'activity_log')) {
            return false;
        }
        
        $stmt = $pdo->prepare("
            INSERT INTO activity_log (user_id, activity, details, created_at) 
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute(array($user_id, $activity, $details));
        return true;
    } catch (PDOException $e) {
        error_log("Failed to log activity: " . $e->getMessage());
        return false;
    }
}

// Password hashing functions for older PHP versions
function hashPassword($password) {
    // Try to use password_hash if available (PHP 5.5+)
    if (function_exists('password_hash')) {
        return password_hash($password, PASSWORD_DEFAULT);
    }
    
    // Fallback for older PHP versions - use md5 (not secure, but works)
    return md5($password);
}

function verifyPasswordHash($password, $hash, $username = '') {
    // Try password_verify if available
    if (function_exists('password_verify') && (substr($hash, 0, 4) === '$2y$' || substr($hash, 0, 4) === '$2a$')) {
        return password_verify($password, $hash);
    }
    
    // Fallback verification
    return $password === $hash || md5($password) === $hash;
}

// Database maintenance functions
function cleanupDuplicateCategories($pdo) {
    try {
        if (!tableExists($pdo, 'kategori_user')) {
            return "kategori_user table not found";
        }
        
        // Keep only IDs 1 and 2, remove duplicates
        $pdo->exec("DELETE FROM kategori_user WHERE id NOT IN (1, 2)");
        
        // Update users that reference deleted categories
        $pdo->exec("UPDATE users SET kategori_id = 1 WHERE kategori_id NOT IN (1, 2) AND kategori_id IS NOT NULL");
        
        return "Duplicate categories cleaned up";
    } catch (PDOException $e) {
        error_log("Error cleaning duplicate categories: " . $e->getMessage());
        return "Error: " . $e->getMessage();
    }
}

function updateMissingUnitKerjaIds($pdo) {
    try {
        if (!tableExists($pdo, 'unit_kerja') || !tableExists($pdo, 'users')) {
            return "Required tables not found";
        }
        
        $stmt = $pdo->exec("
            UPDATE users u 
            INNER JOIN unit_kerja uk ON u.unit_kerja = uk.nama_unit 
            SET u.unit_kerja_id = uk.id 
            WHERE u.unit_kerja_id IS NULL AND u.unit_kerja IS NOT NULL
        ");
        
        return "Updated $stmt users with missing unit_kerja_id";
    } catch (PDOException $e) {
        error_log("Error updating unit kerja IDs: " . $e->getMessage());
        return "Error: " . $e->getMessage();
    }
}

// Auto-run maintenance on first load (only once per session)
if (!isset($_SESSION['maintenance_done'])) {
    try {
        // Clean up duplicate categories
        cleanupDuplicateCategories($pdo);
        
        // Update missing unit_kerja_id
        updateMissingUnitKerjaIds($pdo);
        
        $_SESSION['maintenance_done'] = true;
    } catch (Exception $e) {
        error_log("Auto-maintenance error: " . $e->getMessage());
    }
}

// Compatibility functions for older PHP versions
if (!function_exists('array_column')) {
    function array_column($input, $columnKey, $indexKey = null) {
        $output = array();
        foreach ($input as $row) {
            if (isset($row[$columnKey])) {
                $key = $indexKey ? (isset($row[$indexKey]) ? $row[$indexKey] : null) : null;
                $value = $row[$columnKey];
                if ($indexKey && $key !== null) {
                    $output[$key] = $value;
                } else {
                    $output[] = $value;
                }
            }
        }
        return $output;
    }
}

// Debug function
function debugInfo($message, $data = null) {
    if (isset($_GET['debug']) && $_GET['debug'] == '1') {
        echo "<!-- DEBUG: $message";
        if ($data !== null) {
            echo " | Data: " . print_r($data, true);
        }
        echo " -->\n";
    }
}

// PHP version info (for debugging)
function getPhpInfo() {
    return array(
        'version' => phpversion(),
        'password_hash_available' => function_exists('password_hash'),
        'password_verify_available' => function_exists('password_verify'),
        'session_status_available' => function_exists('session_status')
    );
}
?>