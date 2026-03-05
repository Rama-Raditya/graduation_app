<?php
/**
 * ============================================
 * FILE: admin/password.php
 * Deskripsi: Ubah password administrator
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
$error = '';

// Proses ubah password
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        redirectWithMessage('password.php', 'error', 'Sesi tidak valid.');
    }
    
    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';
    
    // Validasi
    if (empty($password_lama) || empty($password_baru) || empty($konfirmasi_password)) {
        $error = 'Semua field harus diisi.';
    } elseif (strlen($password_baru) < 6) {
        $error = 'Password baru minimal 6 karakter.';
    } elseif ($password_baru !== $konfirmasi_password) {
        $error = 'Konfirmasi password tidak cocok.';
    } else {
        // Ambil data admin
        $admin = fetchOne($pdo, "SELECT * FROM admin WHERE id = ?", [$_SESSION['admin_id']]);
        
        if (!$admin) {
            $error = 'Data admin tidak ditemukan.';
        } elseif (!password_verify($password_lama, $admin['password'])) {
            $error = 'Password lama salah.';
        } else {
            // Update password
            $newPasswordHash = password_hash($password_baru, PASSWORD_DEFAULT);
            $result = executeDML($pdo, "UPDATE admin SET password = ? WHERE id = ?", [$newPasswordHash, $_SESSION['admin_id']]);
            
            if ($result !== false) {
                redirectWithMessage('password.php', 'success', 'Password berhasil diubah.');
            } else {
                $error = 'Gagal mengubah password.';
            }
        }
    }
}

$pengaturan = getPengaturan($pdo);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ubah Password - Admin Panel</title>
    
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
        
        .content-card { background: white; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); max-width: 500px; }
        .card-header-custom { padding: 20px 25px; border-bottom: 1px solid #e5e7eb; }
        .card-header-custom h5 { margin: 0; font-weight: 600; color: #1f2937; }
        .card-body-custom { padding: 25px; }
        
        .form-control { border: 2px solid #e5e7eb; border-radius: 10px; padding: 10px 15px; }
        .form-control:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        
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
            <li><a href="pengaturan.php"><i class="bi bi-gear"></i><span>Pengaturan</span></a></li>
            <li><a href="password.php" class="active"><i class="bi bi-key"></i><span>Ubah Password</span></a></li>
            <li><a href="log.php"><i class="bi bi-clock-history"></i><span>Log Akses</span></a></li>
            <div class="sidebar-divider"></div>
            <li><a href="../logout.php"><i class="bi bi-box-arrow-left"></i><span>Logout</span></a></li>
        </ul>
    </nav>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="d-flex align-items-center gap-3 mb-4">
            <button class="mobile-toggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
            <h4 class="mb-0 fw-semibold">Ubah Password</h4>
        </div>
        
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-<?= $flash['type'] === 'error' ? 'exclamation-triangle' : 'check-circle' ?>-fill me-2"></i>
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>
            <?= $error ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <div class="content-card">
            <div class="card-header-custom">
                <h5><i class="bi bi-key me-2"></i>Form Ubah Password</h5>
            </div>
            <div class="card-body-custom">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    
                    <div class="mb-3">
                        <label class="form-label">Password Lama</label>
                        <input type="password" class="form-control" name="password_lama" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Password Baru</label>
                        <input type="password" class="form-control" name="password_baru" required minlength="6">
                        <small class="text-muted">Minimal 6 karakter</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Konfirmasi Password Baru</label>
                        <input type="password" class="form-control" name="konfirmasi_password" required>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">
                        <i class="bi bi-save me-1"></i>Simpan Password
                    </button>
                </form>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
    </script>
</body>
</html>
