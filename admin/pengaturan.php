<?php
/**
 * ============================================
 * FILE: admin/pengaturan.php
 * Deskripsi: Pengaturan sistem (tanggal rilis, pesan, logo sekolah)
 * Versi: 2.0 - Dengan upload logo
 * ============================================
 */

require_once '../config/config.php';

// Cek login admin
if (!isAdminLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

$csrfToken = generateCSRFToken();
$flash = getFlashMessage();

// Proses update pengaturan
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        redirectWithMessage('pengaturan.php', 'error', 'Sesi tidak valid.');
    }
    
    // Sanitize input
    $nama_sekolah = sanitize($_POST['nama_sekolah'] ?? '');
    $npsn = sanitize($_POST['npsn'] ?? '');
    $nss = sanitize($_POST['nss'] ?? '');
    $alamat = sanitize($_POST['alamat'] ?? '');
    $kode_pos = sanitize($_POST['kode_pos'] ?? '');
    $telepon = sanitize($_POST['telepon'] ?? '');
    $email = sanitize($_POST['email'] ?? '');
    $website = sanitize($_POST['website'] ?? '');
    $tgl_rilis = sanitize($_POST['tgl_rilis'] ?? '');
    $pesan_lulus = $_POST['pesan_lulus'] ?? '';
    $pesan_tidak_lulus = $_POST['pesan_tidak_lulus'] ?? '';
    $kepala_sekolah = sanitize($_POST['kepala_sekolah'] ?? '');
    $nip_kepala_sekolah = sanitize($_POST['nip_kepala_sekolah'] ?? '');
    
    // Validasi
    if (empty($nama_sekolah) || empty($tgl_rilis)) {
        redirectWithMessage('pengaturan.php', 'error', 'Nama sekolah dan tanggal rilis wajib diisi.');
    }
    
    // Handle logo upload
    $logo_sekolah = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['image/jpeg', 'image/png', 'image/gif'];
        $maxSize = 2 * 1024 * 1024; // 2MB
        
        $fileTmp = $_FILES['logo']['tmp_name'];
        $fileName = $_FILES['logo']['name'];
        $fileSize = $_FILES['logo']['size'];
        $fileType = $_FILES['logo']['type'];
        
        // Validasi tipe file
        if (!in_array($fileType, $allowedTypes)) {
            redirectWithMessage('pengaturan.php', 'error', 'Format file tidak didukung. Gunakan JPG, PNG, atau GIF.');
        }
        
        // Validasi ukuran
        if ($fileSize > $maxSize) {
            redirectWithMessage('pengaturan.php', 'error', 'Ukuran file terlalu besar. Maksimal 2MB.');
        }
        
        // Generate nama file unik
        $ext = pathinfo($fileName, PATHINFO_EXTENSION);
        $newFileName = 'logo_' . time() . '.' . $ext;
        $uploadPath = '../uploads/logo/' . $newFileName;
        
        // Pastikan folder ada
        if (!is_dir('../uploads/logo/')) {
            mkdir('../uploads/logo/', 0755, true);
        }
        
        // Upload file
        if (move_uploaded_file($fileTmp, $uploadPath)) {
            $logo_sekolah = 'uploads/logo/' . $newFileName;
            
            // Hapus logo lama jika ada
            $pengaturanLama = getPengaturan($pdo);
            if (!empty($pengaturanLama['logo_sekolah']) && file_exists('../' . $pengaturanLama['logo_sekolah'])) {
                $oldLogoPath = '../' . $pengaturanLama['logo_sekolah'];
                if (strpos($oldLogoPath, 'logo_') !== false) { // Hanya hapus jika bukan default
                    unlink($oldLogoPath);
                }
            }
        } else {
            redirectWithMessage('pengaturan.php', 'error', 'Gagal mengupload logo.');
        }
    }
    
    // Build SQL update
    $sql = "UPDATE pengaturan SET 
            nama_sekolah = ?, 
            npsn = ?, 
            nss = ?, 
            alamat = ?, 
            kode_pos = ?,
            telepon = ?,
            email = ?,
            website = ?,
            tgl_rilis = ?, 
            pesan_lulus = ?, 
            pesan_tidak_lulus = ?, 
            kepala_sekolah = ?, 
            nip_kepala_sekolah = ?";
    
    $params = [
        $nama_sekolah, $npsn, $nss, $alamat, $kode_pos, $telepon, $email, $website,
        $tgl_rilis, $pesan_lulus, $pesan_tidak_lulus, $kepala_sekolah, $nip_kepala_sekolah
    ];
    
    // Tambahkan logo jika ada upload baru
    if ($logo_sekolah !== null) {
        $sql .= ", logo_sekolah = ?";
        $params[] = $logo_sekolah;
    }
    
    $sql .= " WHERE id = 1";
    
    $result = executeDML($pdo, $sql, $params);
    
    if ($result !== false) {
        redirectWithMessage('pengaturan.php', 'success', 'Pengaturan berhasil disimpan.');
    } else {
        redirectWithMessage('pengaturan.php', 'error', 'Gagal menyimpan pengaturan.');
    }
}

// Ambil pengaturan saat ini
$pengaturan = getPengaturan($pdo);
$isReleased = isPengumumanReleased($pdo);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Admin Panel</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --sidebar-width: 260px;
            --primary-color: #0CB8F0;
            --gradient-start: #0CB8F0;
            --gradient-end: #0990D0;
        }
        
        * { font-family: 'Poppins', sans-serif; }
        body { background: #f3f4f6; }
        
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
        
        .sidebar-header { padding: 0 20px 20px; border-bottom: 1px solid rgba(255,255,255,0.1); margin-bottom: 20px; }
        .sidebar-brand { display: flex; align-items: center; gap: 12px; text-decoration: none; color: white; }
        .sidebar-brand-icon { width: 45px; height: 45px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; }
        .sidebar-brand-icon i { font-size: 22px; }
        .sidebar-brand-text h5 { margin: 0; font-size: 1rem; font-weight: 600; }
        .sidebar-brand-text small { opacity: 0.8; font-size: 0.75rem; }
        
        .sidebar-menu { list-style: none; padding: 0 15px; margin: 0; }
        .sidebar-menu li { margin-bottom: 5px; }
        .sidebar-menu a { display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: rgba(255,255,255,0.8); text-decoration: none; border-radius: 10px; transition: all 0.3s ease; }
        .sidebar-menu a:hover, .sidebar-menu a.active { background: rgba(255,255,255,0.15); color: white; }
        .sidebar-menu a i { font-size: 1.2rem; width: 24px; text-align: center; }
        .sidebar-divider { height: 1px; background: rgba(255,255,255,0.1); margin: 15px; }
        
        .main-content { margin-left: var(--sidebar-width); padding: 20px; min-height: 100vh; }
        
        .content-card { background: white; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .card-header-custom { padding: 20px 25px; border-bottom: 1px solid #e5e7eb; }
        .card-header-custom h5 { margin: 0; font-weight: 600; color: #1f2937; }
        .card-body-custom { padding: 25px; }
        
        .form-control, .form-select { border: 2px solid #e5e7eb; border-radius: 10px; padding: 10px 15px; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        textarea.form-control { min-height: 100px; }
        
        .status-badge { padding: 8px 16px; border-radius: 20px; font-weight: 500; }
        
        .info-box { background: #f8fafc; border-radius: 10px; padding: 15px; margin-top: 10px; }
        
        .logo-preview {
            width: 120px;
            height: 120px;
            border: 2px dashed #d1d5db;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            background: #f9fafb;
            overflow: hidden;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        
        .logo-preview:hover {
            border-color: var(--primary-color);
            background: #f3f4f6;
        }
        
        .logo-preview img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }
        
        .logo-preview i {
            font-size: 2.5rem;
            color: #9ca3af;
        }
        
        @media (max-width: 991px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.active { transform: translateX(0); }
            .main-content { margin-left: 0; }
            .mobile-toggle { display: block !important; }
        }
        
        .mobile-toggle { display: none; background: var(--primary-color); border: none; color: white; padding: 10px 12px; border-radius: 10px; }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <nav class="sidebar" id="sidebar">
        <div class="sidebar-header">
            <a href="dashboard.php" class="sidebar-brand">
                <div class="sidebar-brand-icon"><i class="bi bi-mortarboard-fill"></i></div>
                <div class="sidebar-brand-text"><h5>Admin Panel</h5><small>Pengumuman Kelulusan</small></div>
            </a>
        </div>
        <ul class="sidebar-menu">
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
            <li><a href="siswa.php"><i class="bi bi-people"></i><span>Data Siswa</span></a></li>
            <li><a href="nilai.php"><i class="bi bi-journal-text"></i><span>Data Nilai</span></a></li>
            <div class="sidebar-divider"></div>
            <li><a href="pengaturan.php" class="active"><i class="bi bi-gear"></i><span>Pengaturan</span></a></li>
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
            <h4 class="mb-0 fw-semibold">Pengaturan Sistem</h4>
        </div>
        
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-<?= $flash['type'] === 'error' ? 'exclamation-triangle' : 'check-circle' ?>-fill me-2"></i>
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Status Pengumuman -->
        <div class="alert alert-<?= $isReleased ? 'success' : 'warning' ?> mb-4">
            <div class="d-flex align-items-center gap-3">
                <i class="bi bi-<?= $isReleased ? 'check-circle' : 'clock-history' ?> fs-4"></i>
                <div>
                    <strong><?= $isReleased ? 'Pengumuman Sudah Aktif' : 'Pengumuman Belum Dirilis' ?></strong><br>
                    <small>Tanggal Rilis: <?= formatTanggalIndonesia($pengaturan['tgl_rilis'], true) ?></small>
                </div>
            </div>
        </div>
        
        <form method="POST" action="" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
            
            <div class="row g-4">
                <!-- Logo Sekolah -->
                <div class="col-12">
                    <div class="content-card">
                        <div class="card-header-custom">
                            <h5><i class="bi bi-image me-2"></i>Logo Sekolah</h5>
                        </div>
                        <div class="card-body-custom">
                            <div class="d-flex align-items-center gap-4 flex-wrap">
                                <div class="logo-preview" onclick="document.getElementById('logo').click()">
                                    <?php 
                                    // Cek beberapa kemungkinan lokasi logo
                                    $logoFound = false;
                                    $logoDisplayPath = '';
                                    
                                    if (!empty($pengaturan['logo_sekolah'])) {
                                        $possiblePaths = [
                                            '../' . $pengaturan['logo_sekolah'],
                                            $pengaturan['logo_sekolah']
                                        ];
                                        foreach ($possiblePaths as $path) {
                                            if (file_exists($path) && @getimagesize($path)) {
                                                $logoFound = true;
                                                $logoDisplayPath = $path;
                                                break;
                                            }
                                        }
                                    }
                                    
                                    // Jika tidak ada logo kustom, gunakan default
                                    if (!$logoFound) {
                                        $defaultLogos = [
                                            '../assets/img/logo_default.jpg',
                                            '../assets/img/logo_default.png',
                                            '../assets/img/logo.jpg',
                                            '../assets/img/logo.png'
                                        ];
                                        foreach ($defaultLogos as $defaultLogo) {
                                            if (file_exists($defaultLogo) && @getimagesize($defaultLogo)) {
                                                $logoFound = true;
                                                $logoDisplayPath = $defaultLogo;
                                                break;
                                            }
                                        }
                                    }
                                    
                                    if ($logoFound): 
                                    ?>
                                    <img src="<?= $logoDisplayPath ?>?v=<?= time() ?>" alt="Logo Sekolah">
                                    <?php else: ?>
                                    <i class="bi bi-image"></i>
                                    <?php endif; ?>
                                </div>
                                <div>
                                    <input type="file" id="logo" name="logo" accept="image/*" style="display: none;" onchange="previewLogo(this)">
                                    <button type="button" class="btn btn-outline-primary btn-sm" onclick="document.getElementById('logo').click()">
                                        <i class="bi bi-upload me-1"></i>Upload Logo
                                    </button>
                                    <p class="text-muted small mt-2 mb-0">
                                        Format: JPG, PNG, GIF<br>
                                        Maksimal: 2MB<br>
                                        Ukuran ideal: 200x200 pixel
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Pengaturan Sekolah -->
                <div class="col-lg-6">
                    <div class="content-card h-100">
                        <div class="card-header-custom">
                            <h5><i class="bi bi-building me-2"></i>Informasi Sekolah</h5>
                        </div>
                        <div class="card-body-custom">
                            <div class="mb-3">
                                <label class="form-label">Nama Sekolah <span class="text-danger">*</span></label>
                                <input type="text" class="form-control" name="nama_sekolah" 
                                       value="<?= htmlspecialchars($pengaturan['nama_sekolah'] ?? '') ?>" required>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">NPSN</label>
                                    <input type="text" class="form-control" name="npsn" maxlength="10"
                                           value="<?= htmlspecialchars($pengaturan['npsn'] ?? '') ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">NSS</label>
                                    <input type="text" class="form-control" name="nss" maxlength="15"
                                           value="<?= htmlspecialchars($pengaturan['nss'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="mb-3">
                                <label class="form-label">Alamat Sekolah</label>
                                <textarea class="form-control" name="alamat" rows="2"><?= htmlspecialchars($pengaturan['alamat'] ?? '') ?></textarea>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Kode Pos</label>
                                    <input type="text" class="form-control" name="kode_pos" maxlength="10"
                                           value="<?= htmlspecialchars($pengaturan['kode_pos'] ?? '') ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Telepon</label>
                                    <input type="text" class="form-control" name="telepon"
                                           value="<?= htmlspecialchars($pengaturan['telepon'] ?? '') ?>">
                                </div>
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" class="form-control" name="email"
                                           value="<?= htmlspecialchars($pengaturan['email'] ?? '') ?>">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Website</label>
                                    <input type="text" class="form-control" name="website"
                                           value="<?= htmlspecialchars($pengaturan['website'] ?? '') ?>">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Pengaturan Waktu Rilis & Kepala Sekolah -->
                <div class="col-lg-6">
                    <div class="content-card h-100">
                        <div class="card-header-custom">
                            <h5><i class="bi bi-calendar-event me-2"></i>Waktu Rilis & Kepala Sekolah</h5>
                        </div>
                        <div class="card-body-custom">
                            <div class="mb-3">
                                <label class="form-label">Tanggal & Waktu Rilis <span class="text-danger">*</span></label>
                                <input type="datetime-local" class="form-control" name="tgl_rilis" 
                                       value="<?= date('Y-m-d\TH:i', strtotime($pengaturan['tgl_rilis'] ?? 'now')) ?>" required>
                            </div>
                            <div class="info-box mb-3">
                                <small class="text-muted">
                                    <i class="bi bi-info-circle me-1"></i>
                                    <strong>Catatan:</strong> Pengumuman hanya dapat diakses setelah waktu yang ditentukan.
                                </small>
                            </div>
                            <hr>
                            <div class="mb-3">
                                <label class="form-label">Nama Kepala Sekolah</label>
                                <input type="text" class="form-control" name="kepala_sekolah" 
                                       value="<?= htmlspecialchars($pengaturan['kepala_sekolah'] ?? '') ?>">
                            </div>
                            <div class="mb-3">
                                <label class="form-label">NIP Kepala Sekolah</label>
                                <input type="text" class="form-control" name="nip_kepala_sekolah" 
                                       value="<?= htmlspecialchars($pengaturan['nip_kepala_sekolah'] ?? '') ?>">
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Pesan Kelulusan -->
                <div class="col-12">
                    <div class="content-card">
                        <div class="card-header-custom">
                            <h5><i class="bi bi-chat-left-text me-2"></i>Pesan Kelulusan</h5>
                        </div>
                        <div class="card-body-custom">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <label class="form-label">Pesan untuk Siswa LULUS</label>
                                    <textarea class="form-control" name="pesan_lulus" rows="5"><?= htmlspecialchars($pengaturan['pesan_lulus'] ?? '') ?></textarea>
                                    <small class="text-muted">
                                        Variabel: {nama_sekolah}, {tahun_pelajaran}, {nama_siswa}
                                    </small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Pesan untuk Siswa TIDAK LULUS</label>
                                    <textarea class="form-control" name="pesan_tidak_lulus" rows="5"><?= htmlspecialchars($pengaturan['pesan_tidak_lulus'] ?? '') ?></textarea>
                                    <small class="text-muted">
                                        Variabel: {nama_sekolah}, {tahun_pelajaran}, {nama_siswa}
                                    </small>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1"></i>Simpan Pengaturan
                </button>
            </div>
        </form>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
        
        function previewLogo(input) {
            if (input.files && input.files[0]) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var preview = document.querySelector('.logo-preview');
                    preview.innerHTML = '<img src="' + e.target.result + '" alt="Preview">';
                }
                reader.readAsDataURL(input.files[0]);
            }
        }
    </script>
</body>
</html>
