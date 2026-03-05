<?php
/**
 * File: functions.php
 * Deskripsi: Fungsi-fungsi helper untuk aplikasi
 */

require_once __DIR__ . '/../config/koneksi.php';

/**
 * ============================================
 * FUNGSI AUTENTIKASI ADMIN
 * ============================================
 */

/**
 * Cek apakah admin sudah login
 * @return bool
 */
function isAdminLoggedIn() {
    return isset($_SESSION['admin_id']) && !empty($_SESSION['admin_id']);
}

/**
 * Login admin
 * @param string $username
 * @param string $password
 * @return array
 */
function loginAdmin($username, $password) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ?");
    $stmt->execute([$username]);
    $admin = $stmt->fetch();
    
    if ($admin && password_verify($password, $admin['password'])) {
        // Regenerate session ID untuk mencegah session fixation
        session_regenerate_id(true);
        
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_username'] = $admin['username'];
        $_SESSION['admin_nama'] = $admin['nama_lengkap'];
        $_SESSION['admin_login_time'] = time();
        
        return ['success' => true, 'message' => 'Login berhasil'];
    }
    
    return ['success' => false, 'message' => 'Username atau password salah'];
}

/**
 * Logout admin
 */
function logoutAdmin() {
    $_SESSION = array();
    
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    session_destroy();
}

/**
 * Get current admin data
 * @return array|null
 */
function getCurrentAdmin() {
    if (!isAdminLoggedIn()) {
        return null;
    }
    
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM admin WHERE id = ?");
    $stmt->execute([$_SESSION['admin_id']]);
    return $stmt->fetch();
}

/**
 * Update password admin
 * @param int $adminId
 * @param string $newPassword
 * @return bool
 */
function updatePasswordAdmin($adminId, $newPassword) {
    $pdo = getDB();
    $hashedPassword = password_hash($newPassword, PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("UPDATE admin SET password = ? WHERE id = ?");
    return $stmt->execute([$hashedPassword, $adminId]);
}

/**
 * ============================================
 * FUNGSI CAPTCHA
 * ============================================
 */

/**
 * Generate captcha matematika sederhana
 * @return array
 */
function generateCaptcha() {
    $operators = ['+', '-', '*'];
    $operator = $operators[array_rand($operators)];
    
    switch ($operator) {
        case '+':
            $num1 = random_int(1, 20);
            $num2 = random_int(1, 20);
            $answer = $num1 + $num2;
            break;
        case '-':
            $num1 = random_int(10, 30);
            $num2 = random_int(1, $num1);
            $answer = $num1 - $num2;
            break;
        case '*':
            $num1 = random_int(1, 10);
            $num2 = random_int(1, 10);
            $answer = $num1 * $num2;
            break;
    }
    
    $_SESSION['captcha_answer'] = $answer;
    $_SESSION['captcha_time'] = time();
    
    return [
        'num1' => $num1,
        'operator' => $operator,
        'num2' => $num2,
        'question' => "$num1 $operator $num2 = ?"
    ];
}

/**
 * Verify captcha answer
 * @param mixed $answer
 * @return bool
 */
function verifyCaptcha($answer) {
    if (!isset($_SESSION['captcha_answer'])) {
        return false;
    }
    
    // Captcha expired after 5 minutes
    if (time() - $_SESSION['captcha_time'] > 300) {
        unset($_SESSION['captcha_answer']);
        return false;
    }
    
    $result = (int)$answer === (int)$_SESSION['captcha_answer'];
    
    // Clear captcha setelah verifikasi
    unset($_SESSION['captcha_answer']);
    unset($_SESSION['captcha_time']);
    
    return $result;
}

/**
 * ============================================
 * FUNGSI CRUD SISWA
 * ============================================
 */

/**
 * Get all siswa dengan pagination
 * @param int $page
 * @param int $perPage
 * @param string $search
 * @return array
 */
function getAllSiswa($page = 1, $perPage = 10, $search = '') {
    $pdo = getDB();
    $offset = ($page - 1) * $perPage;
    
    $whereClause = '';
    $params = [];
    
    if (!empty($search)) {
        $whereClause = "WHERE nisn LIKE ? OR nama LIKE ? OR jurusan LIKE ?";
        $searchParam = "%$search%";
        $params = [$searchParam, $searchParam, $searchParam];
    }
    
    // Count total
    $countQuery = "SELECT COUNT(*) as total FROM siswa $whereClause";
    $stmt = $pdo->prepare($countQuery);
    $stmt->execute($params);
    $total = $stmt->fetch()['total'];
    
    // Get data
    $query = "SELECT * FROM siswa $whereClause ORDER BY nama ASC LIMIT $perPage OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $data = $stmt->fetchAll();
    
    return [
        'data' => $data,
        'total' => $total,
        'total_pages' => ceil($total / $perPage),
        'current_page' => $page
    ];
}

/**
 * Get siswa by ID
 * @param int $id
 * @return array|false
 */
function getSiswaById($id) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM siswa WHERE id = ?");
    $stmt->execute([$id]);
    return $stmt->fetch();
}

/**
 * Get siswa by NISN
 * @param string $nisn
 * @return array|false
 */
function getSiswaByNisn($nisn) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM siswa WHERE nisn = ?");
    $stmt->execute([$nisn]);
    return $stmt->fetch();
}

/**
 * Tambah siswa baru
 * @param array $data
 * @return array
 */
function tambahSiswa($data) {
    $pdo = getDB();
    
    // Cek NISN sudah ada
    $existing = getSiswaByNisn($data['nisn']);
    if ($existing) {
        return ['success' => false, 'message' => 'NISN sudah terdaftar'];
    }
    
    $token = generateToken(6);
    
    try {
        $stmt = $pdo->prepare("INSERT INTO siswa (nisn, nama, tgl_lahir, token, status, nilai_akhir, jurusan) 
                               VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([
            $data['nisn'],
            $data['nama'],
            $data['tgl_lahir'],
            $token,
            $data['status'],
            $data['nilai_akhir'],
            $data['jurusan']
        ]);
        
        return ['success' => true, 'message' => 'Data siswa berhasil ditambahkan', 'token' => $token];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()];
    }
}

/**
 * Update siswa
 * @param int $id
 * @param array $data
 * @return array
 */
function updateSiswa($id, $data) {
    $pdo = getDB();
    
    // Cek NISN duplikat
    $stmt = $pdo->prepare("SELECT id FROM siswa WHERE nisn = ? AND id != ?");
    $stmt->execute([$data['nisn'], $id]);
    if ($stmt->fetch()) {
        return ['success' => false, 'message' => 'NISN sudah digunakan siswa lain'];
    }
    
    try {
        $stmt = $pdo->prepare("UPDATE siswa SET nisn = ?, nama = ?, tgl_lahir = ?, status = ?, nilai_akhir = ?, jurusan = ? 
                               WHERE id = ?");
        $stmt->execute([
            $data['nisn'],
            $data['nama'],
            $data['tgl_lahir'],
            $data['status'],
            $data['nilai_akhir'],
            $data['jurusan'],
            $id
        ]);
        
        return ['success' => true, 'message' => 'Data siswa berhasil diperbarui'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()];
    }
}

/**
 * Hapus siswa
 * @param int $id
 * @return array
 */
function hapusSiswa($id) {
    $pdo = getDB();
    
    try {
        // Hapus nilai detail terlebih dahulu
        $stmt = $pdo->prepare("DELETE FROM nilai_detail WHERE siswa_id = ?");
        $stmt->execute([$id]);
        
        // Hapus siswa
        $stmt = $pdo->prepare("DELETE FROM siswa WHERE id = ?");
        $stmt->execute([$id]);
        
        return ['success' => true, 'message' => 'Data siswa berhasil dihapus'];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()];
    }
}

/**
 * Regenerate token siswa
 * @param int $id
 * @return array
 */
function regenerateToken($id) {
    $pdo = getDB();
    $token = generateToken(6);
    
    try {
        $stmt = $pdo->prepare("UPDATE siswa SET token = ? WHERE id = ?");
        $stmt->execute([$token, $id]);
        
        return ['success' => true, 'message' => 'Token berhasil diperbarui', 'token' => $token];
    } catch (PDOException $e) {
        return ['success' => false, 'message' => 'Terjadi kesalahan: ' . $e->getMessage()];
    }
}

/**
 * ============================================
 * FUNGSI PENGATURAN
 * ============================================
 */

/**
 * Update pengaturan
 * @param array $data
 * @return bool
 */
function updatePengaturan($data) {
    $pdo = getDB();
    
    $stmt = $pdo->prepare("UPDATE pengaturan SET 
        nama_sekolah = ?, npsn = ?, alamat = ?, telp = ?, email = ?, website = ?,
        kepala_sekolah = ?, nip_kepsek = ?, tgl_rilis = ?, pesan_lulus = ?, pesan_tidak_lulus = ?
        WHERE id = 1");
    
    return $stmt->execute([
        $data['nama_sekolah'],
        $data['npsn'],
        $data['alamat'],
        $data['telp'],
        $data['email'],
        $data['website'],
        $data['kepala_sekolah'],
        $data['nip_kepsek'],
        $data['tgl_rilis'],
        $data['pesan_lulus'],
        $data['pesan_tidak_lulus']
    ]);
}

/**
 * ============================================
 * FUNGSI STATISTIK
 * ============================================
 */

/**
 * Get statistik dashboard
 * @return array
 */
function getStatistik() {
    $pdo = getDB();
    
    // Total siswa
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM siswa");
    $totalSiswa = $stmt->fetch()['total'];
    
    // Siswa lulus
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM siswa WHERE status = 'LULUS'");
    $siswaLulus = $stmt->fetch()['total'];
    
    // Siswa tidak lulus
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM siswa WHERE status = 'TIDAK LULUS'");
    $siswaTidakLulus = $stmt->fetch()['total'];
    
    // Total akses hari ini
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM log_akses WHERE DATE(created_at) = CURDATE()");
    $aksesHariIni = $stmt->fetch()['total'];
    
    // Total akses
    $stmt = $pdo->query("SELECT COUNT(*) as total FROM log_akses");
    $totalAkses = $stmt->fetch()['total'];
    
    // Rata-rata nilai
    $stmt = $pdo->query("SELECT AVG(nilai_akhir) as rata_rata FROM siswa");
    $rataRataNilai = $stmt->fetch()['rata_rata'];
    
    return [
        'total_siswa' => $totalSiswa,
        'siswa_lulus' => $siswaLulus,
        'siswa_tidak_lulus' => $siswaTidakLulus,
        'persentase_lulus' => $totalSiswa > 0 ? round(($siswaLulus / $totalSiswa) * 100, 1) : 0,
        'akses_hari_ini' => $aksesHariIni,
        'total_akses' => $totalAkses,
        'rata_rata_nilai' => round($rataRataNilai, 2)
    ];
}

/**
 * Get log akses terbaru
 * @param int $limit
 * @return array
 */
function getLogAksesTerbaru($limit = 10) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM log_akses ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/**
 * ============================================
 * FUNGSI NILAI DETAIL
 * ============================================
 */

/**
 * Get nilai detail by siswa ID
 * @param int $siswaId
 * @return array
 */
function getNilaiBySiswaId($siswaId) {
    $pdo = getDB();
    $stmt = $pdo->prepare("SELECT * FROM nilai_detail WHERE siswa_id = ? ORDER BY mata_pelajaran");
    $stmt->execute([$siswaId]);
    return $stmt->fetchAll();
}

/**
 * Simpan nilai detail
 * @param int $siswaId
 * @param array $nilai
 * @return bool
 */
function simpanNilaiDetail($siswaId, $nilai) {
    $pdo = getDB();
    
    // Hapus nilai lama
    $stmt = $pdo->prepare("DELETE FROM nilai_detail WHERE siswa_id = ?");
    $stmt->execute([$siswaId]);
    
    // Insert nilai baru
    $stmt = $pdo->prepare("INSERT INTO nilai_detail (siswa_id, mata_pelajaran, nilai) VALUES (?, ?, ?)");
    
    foreach ($nilai as $item) {
        $stmt->execute([$siswaId, $item['mata_pelajaran'], $item['nilai']]);
    }
    
    return true;
}

/**
 * ============================================
 * FUNGSI IMPORT/EXPORT
 * ============================================
 */

/**
 * Generate template export
 * @return string CSV content
 */
function generateTemplateExport() {
    $header = "nisn,nama,tgl_lahir,jurusan,status,nilai_akhir\n";
    $sample = "0012345678,Ahmad Fauzi,2006-05-15,Teknik Komputer Jaringan,LULUS,85.50\n";
    $sample .= "0012345679,Siti Nurhaliza,2006-08-22,Akuntansi,LULUS,90.25\n";
    
    return $header . $sample;
}
?>
