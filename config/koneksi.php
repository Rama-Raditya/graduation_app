<?php
/**
 * ============================================
 * FILE: koneksi.php
 * Deskripsi: Koneksi database menggunakan PDO dengan prepared statements
 * Keamanan: Menggunakan PDO untuk mencegah SQL Injection
 * ============================================
 */

// Mencegah akses langsung
if (!defined('APP_STARTED')) {
    die('Akses langsung tidak diizinkan');
}

// Konfigurasi database
define('DB_HOST', 'localhost');
define('DB_NAME', 'db_kelulusan');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_CHARSET', 'utf8mb4');

// Opsi PDO untuk koneksi yang aman
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false, // Wajib false untuk prepared statements asli
    PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci"
];

// Data Source Name (DSN)
$dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;

try {
    // Membuat koneksi PDO
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    
    // Set timezone MySQL
    $pdo->exec("SET time_zone = '+07:00'");
    
} catch (PDOException $e) {
    // Log error (jangan tampilkan detail ke user)
    error_log("Database Connection Error: " . $e->getMessage());
    
    // Tampilkan pesan error yang aman
    if (defined('DEBUG_MODE') && DEBUG_MODE) {
        die("Koneksi database gagal: " . htmlspecialchars($e->getMessage()));
    } else {
        die("Terjadi kesalahan sistem. Silakan hubungi administrator.");
    }
}

/**
 * Fungsi helper untuk menjalankan query dengan prepared statement
 * Mencegah SQL Injection secara otomatis
 * 
 * @param PDO $pdo Koneksi database
 * @param string $sql Query SQL dengan placeholder
 * @param array $params Parameter untuk binding
 * @return PDOStatement|false
 */
function executeQuery($pdo, $sql, $params = []) {
    try {
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    } catch (PDOException $e) {
        error_log("Query Error: " . $e->getMessage() . " | SQL: " . $sql);
        return false;
    }
}

/**
 * Fungsi untuk mendapatkan satu baris data
 * 
 * @param PDO $pdo
 * @param string $sql
 * @param array $params
 * @return array|false
 */
function fetchOne($pdo, $sql, $params = []) {
    $stmt = executeQuery($pdo, $sql, $params);
    return $stmt ? $stmt->fetch() : false;
}

/**
 * Fungsi untuk mendapatkan semua baris data
 * 
 * @param PDO $pdo
 * @param string $sql
 * @param array $params
 * @return array
 */
function fetchAll($pdo, $sql, $params = []) {
    $stmt = executeQuery($pdo, $sql, $params);
    return $stmt ? $stmt->fetchAll() : [];
}

/**
 * Fungsi untuk insert data dan mendapatkan last insert ID
 * 
 * @param PDO $pdo
 * @param string $sql
 * @param array $params
 * @return int|false
 */
function insertData($pdo, $sql, $params = []) {
    $stmt = executeQuery($pdo, $sql, $params);
    return $stmt ? $pdo->lastInsertId() : false;
}

/**
 * Fungsi untuk update/delete data dan mendapatkan jumlah baris terpengaruh
 * 
 * @param PDO $pdo
 * @param string $sql
 * @param array $params
 * @return int|false
 */
function executeDML($pdo, $sql, $params = []) {
    $stmt = executeQuery($pdo, $sql, $params);
    return $stmt ? $stmt->rowCount() : false;
}
