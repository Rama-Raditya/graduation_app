<?php
/**
 * ============================================
 * FILE: admin/siswa.php
 * Deskripsi: Manajemen data siswa (CRUD)
 * Versi: 2.0 - Dengan tempat lahir & jurusan select
 * ============================================
 */

require_once '../config/config.php';

// Cek login admin
if (!isAdminLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// Load SimpleXLSX
require_once '../vendor/SimpleXLSX.php';

$csrfToken = generateCSRFToken();
$flash = getFlashMessage();

// Daftar Jurusan (Enum dari database)
$daftarJurusan = [
    'Teknik Komputer dan Jaringan',
    'Teknik Kendaraan Ringan',
    'Teknik Audio Video',
    'Akuntansi dan Keuangan Lembaga',
    'Otomatisasi dan Tata Kelola Perkantoran',
    'Teknik Mesin',
    'Teknik Elektro',
    'Tata Boga',
    'Tata Busana',
    'Multimedia',
    'Rekayasa Perangkat Lunak',
    'Teknik Geologi Pertambangan',
    'Agribisnis Tanaman Pangan dan Hortikultura',
    'Lainnya'
];

// Parameter aksi
$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// ============================================
// PROSES CRUD
// ============================================

// Proses Tambah/Edit
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        redirectWithMessage('siswa.php', 'error', 'Sesi tidak valid.');
    }

    $postAction = $_POST['action'] ?? '';

    if ($postAction === 'tambah' || $postAction === 'edit') {
        // Sanitize input
        $nisn = sanitize($_POST['nisn'] ?? '');
        $nama = sanitize($_POST['nama'] ?? '');
        $tempat_lahir = sanitize($_POST['tempat_lahir'] ?? '');
        $tgl_lahir = sanitize($_POST['tgl_lahir'] ?? '');
        $token = strtoupper(sanitize($_POST['token'] ?? ''));
        $status = sanitize($_POST['status'] ?? 'BELUM DITENTUKAN');
        $nilai_akhir = (float) ($_POST['nilai_akhir'] ?? 0);
        $jurusan = sanitize($_POST['jurusan'] ?? '');
        $kelas = sanitize($_POST['kelas'] ?? '');
        $no_ijazah = sanitize($_POST['no_ijazah'] ?? '');

        // Validasi input
        if (empty($nisn) || empty($nama) || empty($tgl_lahir)) {
            redirectWithMessage('siswa.php?action=' . $postAction . '&id=' . ($_POST['id'] ?? ''), 'error', 'NISN, Nama, dan Tanggal Lahir wajib diisi.');
        }

        if (!preg_match('/^\d{10}$/', $nisn)) {
            redirectWithMessage('siswa.php?action=' . $postAction . '&id=' . ($_POST['id'] ?? ''), 'error', 'NISN harus 10 digit angka.');
        }

        if ($postAction === 'tambah') {
            // Generate token jika kosong
            if (empty($token)) {
                $token = generateToken(6);
            }

            // Cek NISN duplikat
            $cekNisn = fetchOne($pdo, "SELECT id FROM siswa WHERE nisn = ?", [$nisn]);
            if ($cekNisn) {
                redirectWithMessage('siswa.php?action=tambah', 'error', 'NISN sudah terdaftar.');
            }

            // Insert data
            $sql = "INSERT INTO siswa (nisn, nama, tempat_lahir, tgl_lahir, token, status, nilai_akhir, jurusan, kelas, no_ijazah) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";

            $result = insertData($pdo, $sql, [$nisn, $nama, $tempat_lahir, $tgl_lahir, $token, $status, $nilai_akhir, $jurusan, $kelas, $no_ijazah]);

            if ($result) {
                redirectWithMessage('siswa.php', 'success', 'Data siswa berhasil ditambahkan. Token: ' . $token);
            } else {
                redirectWithMessage('siswa.php?action=tambah', 'error', 'Gagal menambahkan data siswa.');
            }

        } elseif ($postAction === 'edit' && $id > 0) {
            // Cek data ada
            $siswa = fetchOne($pdo, "SELECT * FROM siswa WHERE id = ?", [$id]);
            if (!$siswa) {
                redirectWithMessage('siswa.php', 'error', 'Data siswa tidak ditemukan.');
            }

            // Cek NISN duplikat (kecuali dirinya sendiri)
            $cekNisn = fetchOne($pdo, "SELECT id FROM siswa WHERE nisn = ? AND id != ?", [$nisn, $id]);
            if ($cekNisn) {
                redirectWithMessage('siswa.php?action=edit&id=' . $id, 'error', 'NISN sudah digunakan oleh siswa lain.');
            }

            // Update data
            $sql = "UPDATE siswa SET nisn = ?, nama = ?, tempat_lahir = ?, tgl_lahir = ?, token = ?, status = ?, nilai_akhir = ?, jurusan = ?, kelas = ?, no_ijazah = ? WHERE id = ?";

            $result = executeDML($pdo, $sql, [$nisn, $nama, $tempat_lahir, $tgl_lahir, $token, $status, $nilai_akhir, $jurusan, $kelas, $no_ijazah, $id]);

            if ($result !== false) {
                redirectWithMessage('siswa.php', 'success', 'Data siswa berhasil diperbarui.');
            } else {
                redirectWithMessage('siswa.php?action=edit&id=' . $id, 'error', 'Gagal memperbarui data siswa.');
            }
        }
    }
}

// Proses Import Excel
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'import') {
    // Validasi CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        redirectWithMessage('siswa.php', 'error', 'Sesi tidak valid.');
    }
    
    if (isset($_FILES['file_excel']) && $_FILES['file_excel']['error'] === UPLOAD_ERR_OK) {
        $fileTemp = $_FILES['file_excel']['tmp_name'];
        $fileName = strtolower($_FILES['file_excel']['name']);
        
        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
        if (!in_array($ext, ['xlsx', 'csv'])) {
            redirectWithMessage('siswa.php', 'error', 'Format file tidak didukung. Harap unggah file .xlsx atau .csv');
        }
        
        $rows = [];
        $parseError = '';
        
        // Parse CSV atau XLSX
        if ($ext === 'csv') {
            if (($handle = fopen($fileTemp, 'r')) !== false) {
                while (($data = fgetcsv($handle, 1000, ",")) !== false) {
                    $rows[] = $data;
                }
                fclose($handle);
            } else {
                $parseError = 'Gagal membaca file CSV.';
            }
        } else {
            // Parsing XLSX
            if ($xlsx = Shuchkin\SimpleXLSX::parse($fileTemp)) {
                $rows = $xlsx->rows();
            } else {
                $parseError = Shuchkin\SimpleXLSX::parseError();
            }
        }
        
        if (empty($parseError) && !empty($rows)) {
            // Kolom yg diharapkan: NISN, Nama Lengkap, Tempat Lahir, Tanggal Lahir, Jurusan, Kelas, Nilai Akhir
            $successCount = 0;
            $failCount = 0;
            $skippedCount = 0;
            
            foreach ($rows as $index => $row) {
                if ($index === 0) continue; // Skip header
                
                $nisn = trim(sanitize($row[0] ?? ''));
                $nama = trim(sanitize($row[1] ?? ''));
                $tempat_lahir = trim(sanitize($row[2] ?? ''));
                $tgl_lahir_raw = trim($row[3] ?? '');
                $jurusan = trim(sanitize($row[4] ?? ''));
                $kelas = trim(sanitize($row[5] ?? ''));
                $nilai_akhir = (float)($row[6] ?? 0);
                
                // Skip if essential row data is missing
                if (empty($nisn) || empty($nama)) {
                    $skippedCount++;
                    continue;
                }
                
                // Convert excel date if it's numeric/datetime
                $tgl_lahir = null;
                if (!empty($tgl_lahir_raw)) {
                    if (is_numeric($tgl_lahir_raw) && $ext === 'xlsx') {
                        // Excel date to Unix timestamp (hanya XLSX)
                        $unix_date = ($tgl_lahir_raw - 25569) * 86400;
                        $tgl_lahir = gmdate("Y-m-d", $unix_date);
                    } else {
                        // Try parsing standard string formats
                        $time = strtotime(str_replace('/', '-', $tgl_lahir_raw)); // Handle format 31/12/2000
                        if ($time !== false) {
                            $tgl_lahir = date('Y-m-d', $time);
                        }
                    }
                }
                if (empty($tgl_lahir)) {
                    $tgl_lahir = '2000-01-01'; // Default fallback
                }
                
                // Default status
                $status = 'BELUM DITENTUKAN';
                $token = generateToken(6);
                
                // Cek apakah NISN sudah ada
                $cekNisn = fetchOne($pdo, "SELECT id FROM siswa WHERE nisn = ?", [$nisn]);
                if ($cekNisn) {
                    $failCount++; // Duplicate
                    continue;
                }
                
                $sql = "INSERT INTO siswa (nisn, nama, tempat_lahir, tgl_lahir, token, status, nilai_akhir, jurusan, kelas) 
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)";
                        
                $result = insertData($pdo, $sql, [$nisn, $nama, $tempat_lahir, $tgl_lahir, $token, $status, $nilai_akhir, $jurusan, $kelas]);
                
                if ($result) {
                    $successCount++;
                } else {
                    $failCount++;
                }
            }
            redirectWithMessage('siswa.php', 'success', "Upload Berhasil. $successCount siswa diimpor, $failCount gagal/duplikat, $skippedCount baris dilewati.");
        } else {
            redirectWithMessage('siswa.php', 'error', 'Gagal memparsing file data: ' . $parseError);
        }
    } else {
        redirectWithMessage('siswa.php', 'error', 'Tidak ada file diunggah atau terjadi kesalahan upload.');
    }
}

// Proses Hapus
if ($action === 'hapus' && $id > 0) {
    // Validasi token CSRF via GET
    $tokenGet = $_GET['token_csrf'] ?? '';
    if (!validateCSRFToken($tokenGet)) {
        redirectWithMessage('siswa.php', 'error', 'Sesi tidak valid.');
    }

    // Hapus data (nilai akan terhapus otomatis karena foreign key cascade)
    $result = executeDML($pdo, "DELETE FROM siswa WHERE id = ?", [$id]);

    if ($result > 0) {
        redirectWithMessage('siswa.php', 'success', 'Data siswa berhasil dihapus.');
    } else {
        redirectWithMessage('siswa.php', 'error', 'Gagal menghapus data siswa.');
    }
}

// Proses Generate Token Baru
if ($action === 'regenerate_token' && $id > 0) {
    $tokenGet = $_GET['token_csrf'] ?? '';
    if (!validateCSRFToken($tokenGet)) {
        redirectWithMessage('siswa.php', 'error', 'Sesi tidak valid.');
    }

    $newToken = generateToken(6);
    $result = executeDML($pdo, "UPDATE siswa SET token = ? WHERE id = ?", [$newToken, $id]);

    if ($result !== false) {
        redirectWithMessage('siswa.php', 'success', 'Token baru berhasil dibuat: ' . $newToken);
    } else {
        redirectWithMessage('siswa.php', 'error', 'Gagal membuat token baru.');
    }
}

// ============================================
// TAMPILAN
// ============================================

// Data untuk form edit
$siswaEdit = null;
if (($action === 'edit' || $action === 'tambah') && $id > 0) {
    $siswaEdit = fetchOne($pdo, "SELECT * FROM siswa WHERE id = ?", [$id]);
}

// Data untuk list
$search = sanitize($_GET['search'] ?? '');
$filterJurusan = sanitize($_GET['jurusan'] ?? '');
$page = max(1, (int) ($_GET['page'] ?? 1));
$perPage = 15;
$offset = ($page - 1) * $perPage;

$whereClause = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $whereClause .= " AND (nisn LIKE ? OR nama LIKE ? OR tempat_lahir LIKE ? OR kelas LIKE ?)";
    $searchParam = "%$search%";
    $params = array_merge($params, [$searchParam, $searchParam, $searchParam, $searchParam]);
}

if (!empty($filterJurusan)) {
    $whereClause .= " AND jurusan = ?";
    $params[] = $filterJurusan;
}

// Hitung total data
$totalQuery = "SELECT COUNT(*) as total FROM siswa $whereClause";
$totalResult = fetchOne($pdo, $totalQuery, $params);
$totalData = $totalResult['total'] ?? 0;
$totalPages = ceil($totalData / $perPage);

// Ambil data siswa
$sqlSiswa = "SELECT * FROM siswa $whereClause ORDER BY nama ASC LIMIT $perPage OFFSET $offset";
$siswaList = fetchAll($pdo, $sqlSiswa, $params);

$pengaturan = getPengaturan($pdo);
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa - Admin Panel</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --sidebar-width: 260px;
            --primary-color: #0CB8F0;
            --gradient-start: #0CB8F0;
            --gradient-end: #0990D0;
        }

        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f3f4f6;
        }

        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--primary-color);
            padding: 20px 0;
            z-index: 1000;
            overflow-y: auto;
        }

        .sidebar-header {
            padding: 0 20px 20px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 20px;
        }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            text-decoration: none;
            color: white;
        }

        .sidebar-brand-icon {
            width: 45px;
            height: 45px;
            background: rgba(255, 255, 255, 0.2);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .sidebar-brand-icon i {
            font-size: 22px;
        }

        .sidebar-brand-text h5 {
            margin: 0;
            font-size: 1rem;
            font-weight: 600;
        }

        .sidebar-brand-text small {
            opacity: 0.8;
            font-size: 0.75rem;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0 15px;
            margin: 0;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px 15px;
            color: rgba(255, 255, 255, 0.8);
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: rgba(255, 255, 255, 0.15);
            color: white;
        }

        .sidebar-menu a i {
            font-size: 1.2rem;
            width: 24px;
            text-align: center;
        }

        .sidebar-divider {
            height: 1px;
            background: rgba(255, 255, 255, 0.1);
            margin: 15px;
        }

        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            min-height: 100vh;
        }

        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
        }

        .card-header-custom {
            padding: 20px 25px;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .card-header-custom h5 {
            margin: 0;
            font-weight: 600;
            color: #1f2937;
        }

        .card-body-custom {
            padding: 25px;
        }

        .table-custom th {
            background: #f8fafc;
            font-weight: 500;
            color: #6b7280;
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            border: none;
            padding: 12px 15px;
        }

        .table-custom td {
            padding: 12px 15px;
            vertical-align: middle;
            border-color: #f3f4f6;
        }

        .badge-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.75rem;
        }

        .form-control,
        .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 10px;
            padding: 10px 15px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.1);
        }

        .btn-action {
            border-radius: 8px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .token-display {
            background: #f8fafc;
            border: 2px dashed #d1d5db;
            border-radius: 10px;
            padding: 8px 12px;
            font-family: monospace;
            font-size: 1rem;
            letter-spacing: 2px;
        }

        .jurusan-badge {
            background: var(--primary-color);
            color: white;
            padding: 3px 8px;
            border-radius: 6px;
            font-size: 0.7rem;
            display: inline-block;
            max-width: 150px;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: nowrap;
        }

        @media (max-width: 991px) {
            .sidebar {
                transform: translateX(-100%);
            }

            .sidebar.active {
                transform: translateX(0);
            }

            .main-content {
                margin-left: 0;
            }

            .mobile-toggle {
                display: block !important;
            }
        }

        .mobile-toggle {
            display: none;
            background: var(--primary-color);
            border: none;
            color: white;
            padding: 10px 12px;
            border-radius: 10px;
        }
    </style>
</head>

<body>
    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-brand">
                <div class="sidebar-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <div class="sidebar-brand-text">
                    <h5>Admin Panel</h5><small>Pengumuman Kelulusan</small>
                </div>
            </a>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
            <li><a href="siswa.php" class="active"><i class="bi bi-people"></i><span>Data Siswa</span></a></li>
            <li><a href="nilai.php"><i class="bi bi-journal-text"></i><span>Data Nilai</span></a></li>
            <div class="sidebar-divider"></div>
            <li><a href="pengaturan.php"><i class="bi bi-gear"></i><span>Pengaturan</span></a></li>
            <li><a href="password.php"><i class="bi bi-key"></i><span>Ubah Password</span></a></li>
            <li><a href="log.php"><i class="bi bi-clock-history"></i><span>Log Akses</span></a></li>
            <div class="sidebar-divider"></div>
            <li><a href="../logout.php"><i class="bi bi-box-arrow-left"></i><span>Logout</span></a></li>
        </ul>
    </nav>

    <!-- Main Content -->
    <main class="main-content">
        <div class="d-flex align-items-center gap-3 mb-4">
            <button class="mobile-toggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
            <h4 class="mb-0 fw-semibold">
                <?= $action === 'tambah' ? 'Tambah Siswa Baru' : ($action === 'edit' ? 'Edit Data Siswa' : 'Data Siswa') ?>
            </h4>
        </div>

        <?php if ($flash): ?>
            <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show"
                role="alert">
                <i class="bi bi-<?= $flash['type'] === 'error' ? 'exclamation-triangle' : 'check-circle' ?>-fill me-2"></i>
                <?= $flash['message'] ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        <?php endif; ?>

        <?php if ($action === 'tambah' || $action === 'edit'): ?>
            <!-- Form Tambah/Edit -->
            <div class="content-card">
                <div class="card-header-custom">
                    <h5><i
                            class="bi bi-<?= $action === 'tambah' ? 'person-plus' : 'pencil' ?> me-2"></i><?= $action === 'tambah' ? 'Form Tambah Siswa' : 'Form Edit Siswa' ?>
                    </h5>
                    <a href="siswa.php" class="btn btn-sm btn-outline-secondary"><i
                            class="bi bi-arrow-left me-1"></i>Kembali</a>
                </div>
                <div class="card-body-custom">
                    <form method="POST" action="">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <input type="hidden" name="action" value="<?= $action ?>">
                        <input type="hidden" name="id" value="<?= $id ?>">

                        <div class="row g-3">
                            <!-- NISN -->
                            <div class="col-md-6">
                                <label class="form-label">NISN <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nisn" maxlength="10" pattern="\d{10}"
                                    value="<?= htmlspecialchars($siswaEdit['nisn'] ?? '') ?>" required>
                                <small class="text-muted">10 digit angka</small>
                            </div>

                            <!-- Nama Lengkap -->
                            <div class="col-md-6">
                                <label class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama"
                                    value="<?= htmlspecialchars($siswaEdit['nama'] ?? '') ?>" required>
                            </div>

                            <!-- Tempat Lahir -->
                            <div class="col-md-4">
                                <label class="form-label">Tempat Lahir</label>
                                <input type="text" class="form-control" name="tempat_lahir"
                                    value="<?= htmlspecialchars($siswaEdit['tempat_lahir'] ?? '') ?>"
                                    placeholder="Contoh: Jakarta">
                            </div>

                            <!-- Tanggal Lahir -->
                            <div class="col-md-4">
                                <label class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                                <input type="date" class="form-control" name="tgl_lahir"
                                    value="<?= htmlspecialchars($siswaEdit['tgl_lahir'] ?? '') ?>" required>
                            </div>

                            <!-- Token -->
                            <div class="col-md-4">
                                <label class="form-label">Token</label>
                                <?php if ($action === 'tambah'): ?>
                                    <input type="text" class="form-control text-uppercase" name="token" maxlength="6"
                                        value="<?= htmlspecialchars(generateToken(6)) ?>">
                                    <small class="text-muted">Auto-generate 6 karakter</small>
                                <?php else: ?>
                                    <div class="d-flex gap-2 align-items-center">
                                        <input type="text" class="form-control text-uppercase flex-grow-1" name="token"
                                            maxlength="6" value="<?= htmlspecialchars($siswaEdit['token'] ?? '') ?>" required>
                                        <button type="button" class="btn btn-outline-secondary" onclick="generateNewToken()"
                                            title="Generate Token Baru">
                                            <i class="bi bi-arrow-clockwise"></i>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Jurusan - SELECT OPTION -->
                            <div class="col-md-6">
                                <label class="form-label">Program Keahlian / Jurusan</label>
                                <select class="form-select" name="jurusan">
                                    <option value="">-- Pilih Jurusan --</option>
                                    <?php foreach ($daftarJurusan as $jur): ?>
                                        <option value="<?= $jur ?>" <?= ($siswaEdit['jurusan'] ?? '') === $jur ? 'selected' : '' ?>>
                                            <?= $jur ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <!-- Kelas -->
                            <div class="col-md-6">
                                <label class="form-label">Kelas</label>
                                <input type="text" class="form-control" name="kelas"
                                    value="<?= htmlspecialchars($siswaEdit['kelas'] ?? '') ?>"
                                    placeholder="Contoh: XII TKJ 1">
                            </div>

                            <!-- Nilai Akhir -->
                            <div class="col-md-4">
                                <label class="form-label">Nilai Akhir</label>
                                <input type="number" class="form-control" name="nilai_akhir" step="0.01" min="0" max="100"
                                    value="<?= htmlspecialchars($siswaEdit['nilai_akhir'] ?? '') ?>">
                            </div>

                            <!-- Status Kelulusan -->
                            <div class="col-md-4">
                                <label class="form-label">Status Kelulusan</label>
                                <select class="form-select" name="status">
                                    <option value="BELUM DITENTUKAN" <?= ($siswaEdit['status'] ?? '') === 'BELUM DITENTUKAN' ? 'selected' : '' ?>>Belum Ditentukan</option>
                                    <option value="LULUS" <?= ($siswaEdit['status'] ?? '') === 'LULUS' ? 'selected' : '' ?>>
                                        LULUS</option>
                                    <option value="TIDAK LULUS" <?= ($siswaEdit['status'] ?? '') === 'TIDAK LULUS' ? 'selected' : '' ?>>TIDAK LULUS</option>
                                </select>
                            </div>

                            <!-- No. Ijazah -->
                            <div class="col-md-4">
                                <label class="form-label">No. Ijazah/SKL</label>
                                <input type="text" class="form-control" name="no_ijazah"
                                    value="<?= htmlspecialchars($siswaEdit['no_ijazah'] ?? '') ?>"
                                    placeholder="Contoh: SKL/2024/001">
                            </div>
                        </div>

                        <div class="mt-4 d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>Simpan
                            </button>
                            <a href="siswa.php" class="btn btn-outline-secondary">Batal</a>
                        </div>
                    </form>
                </div>
            </div>

        <?php else: ?>
            <!-- List Siswa -->
            <div class="content-card">
                <div class="card-header-custom">
                    <h5><i class="bi bi-people me-2"></i>Daftar Siswa</h5>
                    <div class="d-flex gap-2 flex-wrap">
                        <form method="GET" class="d-flex gap-2">
                            <input type="text" class="form-control form-control-sm" name="search"
                                placeholder="Cari NISN/Nama..." value="<?= htmlspecialchars($search) ?>"
                                style="width: 150px;">
                            <select class="form-select form-select-sm" name="jurusan" style="width: 180px;">
                                <option value="">Semua Jurusan</option>
                                <?php foreach ($daftarJurusan as $jur): ?>
                                    <option value="<?= $jur ?>" <?= $filterJurusan === $jur ? 'selected' : '' ?>><?= $jur ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-secondary"><i
                                    class="bi bi-search"></i></button>
                        </form>
                        <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal"
                            data-bs-target="#importModal">
                            <i class="bi bi-file-earmark-excel me-1"></i>Import Excel
                        </button>
                        <a href="siswa.php?action=tambah" class="btn btn-sm btn-primary">
                            <i class="bi bi-person-plus me-1"></i>Tambah
                        </a>
                    </div>
                </div>
                <div class="card-body-custom p-0">
                    <div class="table-responsive">
                        <table class="table table-custom">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>NISN</th>
                                    <th>Nama</th>
                                    <th>TTL</th>
                                    <th>Jurusan</th>
                                    <th>Kelas</th>
                                    <th>Token</th>
                                    <th>Nilai</th>
                                    <th>Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($siswaList)): ?>
                                    <tr>
                                        <td colspan="10" class="text-center text-muted py-4">
                                            <?php if (!empty($search) || !empty($filterJurusan)): ?>
                                                Tidak ada hasil yang cocok
                                            <?php else: ?>
                                                Belum ada data siswa. <a href="siswa.php?action=tambah">Tambah siswa baru</a>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php $no = $offset + 1;
                                    foreach ($siswaList as $siswa): ?>
                                        <tr>
                                            <td><?= $no++ ?></td>
                                            <td><code><?= htmlspecialchars($siswa['nisn']) ?></code></td>
                                            <td><strong><?= htmlspecialchars($siswa['nama']) ?></strong></td>
                                            <td>
                                                <small>
                                                    <?= htmlspecialchars($siswa['tempat_lahir'] ?? '-') ?>,
                                                    <?= date('d/m/Y', strtotime($siswa['tgl_lahir'])) ?>
                                                </small>
                                            </td>
                                            <td>
                                                <?php if ($siswa['jurusan']): ?>
                                                    <span class="jurusan-badge" title="<?= htmlspecialchars($siswa['jurusan']) ?>">
                                                        <?= htmlspecialchars(substr($siswa['jurusan'], 0, 20)) ?>                <?= strlen($siswa['jurusan']) > 20 ? '...' : '' ?>
                                                    </span>
                                                <?php else: ?>
                                                    <span class="text-muted">-</span>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= htmlspecialchars($siswa['kelas'] ?? '-') ?></td>
                                            <td>
                                                <span class="token-display"><?= htmlspecialchars($siswa['token']) ?></span>
                                            </td>
                                            <td><strong><?= number_format($siswa['nilai_akhir'], 1) ?></strong></td>
                                            <td>
                                                <?php
                                                $statusClass = [
                                                    'LULUS' => 'success',
                                                    'TIDAK LULUS' => 'danger',
                                                    'BELUM DITENTUKAN' => 'secondary'
                                                ];
                                                ?>
                                                <span
                                                    class="badge bg-<?= $statusClass[$siswa['status']] ?? 'secondary' ?> badge-status">
                                                    <?= $siswa['status'] === 'BELUM DITENTUKAN' ? 'Pending' : $siswa['status'] ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm">
                                                    <a href="siswa.php?action=edit&id=<?= $siswa['id'] ?>"
                                                        class="btn btn-outline-primary" title="Edit">
                                                        <i class="bi bi-pencil"></i>
                                                    </a>
                                                    <a href="siswa.php?action=regenerate_token&id=<?= $siswa['id'] ?>&token_csrf=<?= $csrfToken ?>"
                                                        class="btn btn-outline-warning" title="Generate Token Baru"
                                                        onclick="return confirm('Generate token baru untuk siswa ini?')">
                                                        <i class="bi bi-key"></i>
                                                    </a>
                                                    <a href="siswa.php?action=hapus&id=<?= $siswa['id'] ?>&token_csrf=<?= $csrfToken ?>"
                                                        class="btn btn-outline-danger" title="Hapus"
                                                        onclick="return confirm('Yakin hapus data siswa ini?')">
                                                        <i class="bi bi-trash"></i>
                                                    </a>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                        <div class="p-3 border-top">
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">
                                    Menampilkan <?= $offset + 1 ?> - <?= min($offset + $perPage, $totalData) ?> dari
                                    <?= $totalData ?> data
                                </small>
                                <nav>
                                    <ul class="pagination pagination-sm mb-0">
                                        <?php if ($page > 1): ?>
                                            <li class="page-item">
                                                <a class="page-link"
                                                    href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&jurusan=<?= urlencode($filterJurusan) ?>">Prev</a>
                                            </li>
                                        <?php endif; ?>

                                        <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                            <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                                <a class="page-link"
                                                    href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&jurusan=<?= urlencode($filterJurusan) ?>"><?= $i ?></a>
                                            </li>
                                        <?php endfor; ?>

                                        <?php if ($page < $totalPages): ?>
                                            <li class="page-item">
                                                <a class="page-link"
                                                    href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&jurusan=<?= urlencode($filterJurusan) ?>">Next</a>
                                            </li>
                                        <?php endif; ?>
                                    </ul>
                                </nav>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Modal Import Excel -->
        <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form action="" method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                        <input type="hidden" name="action" value="import">

                        <div class="modal-header">
                            <h5 class="modal-title" id="importModalLabel"><i
                                    class="bi bi-file-earmark-excel me-2 text-success"></i>Import Data Siswa</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted small">Anda dapat mengimpor data siswa secara massal
                                menggunakan file Excel (.xlsx) atau CSV (.csv). Pastikan format kolom sesuai dengan template.</p>

                            <div class="mb-3">
                                <label for="file_excel" class="form-label fw-semibold">Upload File (.xlsx / .csv)</label>
                                <input class="form-control" type="file" id="file_excel" name="file_excel" accept=".xlsx, .csv"
                                    required>
                                <div class="form-text">Menerima format .xlsx atau .csv</div>
                            </div>

                            <div class="alert alert-info py-2" role="alert">
                                <i class="bi bi-info-circle me-2"></i>
                                <a href="../assets/template_import_siswa.xlsx" class="alert-link text-decoration-none"
                                    download>Download Template (.xlsx)</a>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary"
                                data-bs-dismiss="modal">Batal</button>
                            <button type="submit" class="btn btn-success"><i class="bi bi-upload me-2"></i>Mulai
                                Import</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

    </main>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }

        function generateNewToken() {
            const chars = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZ';
            let token = '';
            for (let i = 0; i < 6; i++) {
                token += chars.charAt(Math.floor(Math.random() * chars.length));
            }
            document.querySelector('input[name="token"]').value = token;
        }
    </script>
</body>

</html>