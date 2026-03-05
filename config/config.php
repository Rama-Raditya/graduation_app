<?php
/**
 * ============================================
 * FILE: config.php
 * Deskripsi: Konfigurasi aplikasi dan fungsi helper
 * ============================================
 */

// Mencegah akses langsung
define('APP_STARTED', true);

// Mode debug (ubah ke false di production)
define('DEBUG_MODE', false);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Start session dengan pengaturan aman
if (session_status() === PHP_SESSION_NONE) {
    // Konfigurasi session yang aman
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_secure', isset($_SERVER['HTTPS']));
    ini_set('session.use_strict_mode', 1);
    
    session_start();
}

// Regenerasi session ID secara berkala untuk mencegah session fixation
if (!isset($_SESSION['last_regeneration'])) {
    $_SESSION['last_regeneration'] = time();
} elseif (time() - $_SESSION['last_regeneration'] > 300) { // Regenerate setiap 5 menit
    session_regenerate_id(true);
    $_SESSION['last_regeneration'] = time();
}

// Include koneksi database
require_once __DIR__ . '/koneksi.php';

// ============================================
// KONSTANTA APLIKASI
// ============================================
define('APP_NAME', 'Sistem Pengumuman Kelulusan SMK');
define('APP_VERSION', '1.0.0');
define('BASE_URL', 'http://localhost/pengumuman-kelulusan');

// ============================================
// FUNGSI KEAMANAN
// ============================================

/**
 * Sanitize input untuk mencegah XSS
 * 
 * @param string $data
 * @return string
 */
function sanitize($data) {
    if (is_string($data)) {
        $data = trim($data);
        $data = stripslashes($data);
        $data = htmlspecialchars($data, ENT_QUOTES, 'UTF-8');
    }
    return $data;
}

/**
 * Generate token CSRF
 * 
 * @return string
 */
function generateCSRFToken() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Validasi token CSRF
 * 
 * @param string $token
 * @return bool
 */
function validateCSRFToken($token) {
    if (!isset($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Generate token acak untuk siswa
 * 
 * @param int $length Panjang token (default 6)
 * @return string
 */
function generateToken($length = 6) {
    $characters = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
    $token = '';
    for ($i = 0; $i < $length; $i++) {
        $token .= $characters[random_int(0, strlen($characters) - 1)];
    }
    return $token;
}

/**
 * Generate Captcha sederhana (penjumlahan)
 * 
 * @return array ['question' => string, 'answer' => int]
 */
function generateCaptcha() {
    $num1 = random_int(1, 20);
    $num2 = random_int(1, 20);
    $operators = ['+', '-', 'x'];
    $operator = $operators[random_int(0, 2)];
    
    switch ($operator) {
        case '+':
            $answer = $num1 + $num2;
            break;
        case '-':
            // Pastikan hasil positif
            if ($num1 < $num2) {
                $temp = $num1;
                $num1 = $num2;
                $num2 = $temp;
            }
            $answer = $num1 - $num2;
            break;
        case 'x':
            $num1 = random_int(1, 10);
            $num2 = random_int(1, 10);
            $answer = $num1 * $num2;
            break;
    }
    
    $_SESSION['captcha_answer'] = $answer;
    $_SESSION['captcha_time'] = time();
    
    return [
        'question' => "Berapa hasil dari {$num1} {$operator} {$num2}?",
        'answer' => $answer
    ];
}

/**
 * Validasi Captcha
 * 
 * @param mixed $userAnswer
 * @return bool
 */
function validateCaptcha($userAnswer) {
    if (!isset($_SESSION['captcha_answer']) || !isset($_SESSION['captcha_time'])) {
        return false;
    }
    
    // Captcha kadaluarsa setelah 5 menit
    if (time() - $_SESSION['captcha_time'] > 300) {
        unset($_SESSION['captcha_answer'], $_SESSION['captcha_time']);
        return false;
    }
    
    $isValid = (int)$userAnswer === (int)$_SESSION['captcha_answer'];
    
    // Hapus captcha setelah validasi (one-time use)
    unset($_SESSION['captcha_answer'], $_SESSION['captcha_time']);
    
    return $isValid;
}

/**
 * Log akses pengumuman
 * 
 * @param PDO $pdo
 * @param int|null $siswaId
 * @param string $nisn
 * @param string $status
 */
function logAkses($pdo, $siswaId, $nisn, $status) {
    $sql = "INSERT INTO log_akses (siswa_id, nisn_dicari, ip_address, user_agent, status_pencarian) 
            VALUES (?, ?, ?, ?, ?)";
    
    $params = [
        $siswaId,
        $nisn,
        $_SERVER['REMOTE_ADDR'] ?? 'unknown',
        $_SERVER['HTTP_USER_AGENT'] ?? 'unknown',
        $status
    ];
    
    insertData($pdo, $sql, $params);
}

/**
 * Cek apakah admin sudah login
 * 
 * @return bool
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && isset($_SESSION['admin_logged_in']) && $_SESSION['admin_logged_in'] === true;
}

/**
 * Redirect dengan pesan
 * 
 * @param string $url
 * @param string $type
 * @param string $message
 */
function redirectWithMessage($url, $type, $message) {
    $_SESSION['flash_message'] = [
        'type' => $type,
        'message' => $message
    ];
    header("Location: $url");
    exit;
}

/**
 * Tampilkan flash message
 * 
 * @return string|null
 */
function getFlashMessage() {
    if (isset($_SESSION['flash_message'])) {
        $flash = $_SESSION['flash_message'];
        unset($_SESSION['flash_message']);
        return $flash;
    }
    return null;
}

/**
 * Format tanggal Indonesia
 * 
 * @param string $date
 * @param bool $withTime
 * @return string
 */
function formatTanggalIndonesia($date, $withTime = false) {
    $bulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];
    
    $timestamp = strtotime($date);
    $hari = date('d', $timestamp);
    $bulanNum = date('n', $timestamp);
    $tahun = date('Y', $timestamp);
    
    $result = $hari . ' ' . $bulan[$bulanNum] . ' ' . $tahun;
    
    if ($withTime) {
        $result .= ' pukul ' . date('H:i', $timestamp) . ' WIB';
    }
    
    return $result;
}

/**
 * Terapkan template pesan dengan variabel
 * 
 * @param string $template
 * @param array $variables
 * @return string
 */
function applyMessageTemplate($template, $variables) {
    foreach ($variables as $key => $value) {
        $template = str_replace('{' . $key . '}', $value, $template);
    }
    return $template;
}

// ============================================
// PENGATURAN SISTEM
// ============================================

/**
 * Ambil pengaturan sistem
 * 
 * @param PDO $pdo
 * @return array|false
 */
function getPengaturan($pdo) {
    return fetchOne($pdo, "SELECT * FROM pengaturan WHERE id = 1");
}

/**
 * Cek apakah pengumuman sudah dirilis
 * 
 * @param PDO $pdo
 * @return bool
 */
function isPengumumanReleased($pdo) {
    $pengaturan = getPengaturan($pdo);
    if (!$pengaturan) {
        return false;
    }
    
    $tglRilis = strtotime($pengaturan['tgl_rilis']);
    $now = time();
    
    return $now >= $tglRilis;
}

/**
 * Hitung waktu countdown ke rilis
 * 
 * @param PDO $pdo
 * @return array|false ['days' => int, 'hours' => int, 'minutes' => int, 'seconds' => int]
 */
function getCountdown($pdo) {
    $pengaturan = getPengaturan($pdo);
    if (!$pengaturan) {
        return false;
    }
    
    $tglRilis = strtotime($pengaturan['tgl_rilis']);
    $now = time();
    $diff = $tglRilis - $now;
    
    if ($diff <= 0) {
        return ['days' => 0, 'hours' => 0, 'minutes' => 0, 'seconds' => 0];
    }
    
    return [
        'days' => floor($diff / 86400),
        'hours' => floor(($diff % 86400) / 3600),
        'minutes' => floor(($diff % 3600) / 60),
        'seconds' => $diff % 60,
        'target_date' => $pengaturan['tgl_rilis']
    ];
}
