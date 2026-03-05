<?php
/**
 * File: admin/ganti-password.php
 * Deskripsi: Halaman ganti password admin
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';

// Cek login
if (!isAdminLoggedIn()) {
    redirect('login.php');
}

// Get current admin
$admin = getCurrentAdmin();

// Handle form submission
$errors = [];
$success = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $password_lama = $_POST['password_lama'] ?? '';
    $password_baru = $_POST['password_baru'] ?? '';
    $konfirmasi_password = $_POST['konfirmasi_password'] ?? '';
    
    // Validasi
    if (empty($password_lama)) {
        $errors[] = 'Password lama harus diisi';
    } elseif (!password_verify($password_lama, $admin['password'])) {
        $errors[] = 'Password lama tidak valid';
    }
    
    if (empty($password_baru)) {
        $errors[] = 'Password baru harus diisi';
    } elseif (strlen($password_baru) < 6) {
        $errors[] = 'Password baru minimal 6 karakter';
    }
    
    if ($password_baru !== $konfirmasi_password) {
        $errors[] = 'Konfirmasi password tidak sesuai';
    }
    
    if (empty($errors)) {
        if (updatePasswordAdmin($admin['id'], $password_baru)) {
            setFlash('success', 'Password berhasil diperbarui');
            redirect('ganti-password.php');
        } else {
            $errors[] = 'Terjadi kesalahan saat memperbarui password';
        }
    }
}

// Flash message
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ganti Password - Admin</title>
    
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #0CB8F0;
            --secondary-color: #0990D0;
            --sidebar-width: 260px;
        }
        
        * { font-family: 'Poppins', sans-serif; }
        body { background: #f1f5f9; min-height: 100vh; }
        
        .sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--primary-color);
            padding: 1.5rem;
            z-index: 1000;
            overflow-y: auto;
        }
        
        .sidebar-brand {
            color: white;
            text-align: center;
            padding-bottom: 1.5rem;
            border-bottom: 1px solid rgba(255,255,255,0.2);
            margin-bottom: 1.5rem;
        }
        
        .sidebar-brand .icon {
            width: 60px;
            height: 60px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .sidebar-brand .icon i { font-size: 1.8rem; }
        .sidebar-brand h5 { margin: 0; font-weight: 600; }
        
        .sidebar-nav { list-style: none; padding: 0; margin: 0; }
        .sidebar-nav li { margin-bottom: 0.5rem; }
        .sidebar-nav a {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.75rem 1rem;
            color: rgba(255,255,255,0.8);
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s;
        }
        .sidebar-nav a:hover, .sidebar-nav a.active {
            background: rgba(255,255,255,0.2);
            color: white;
        }
        
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 2rem;
            min-height: 100vh;
        }
        
        .page-header {
            background: white;
            border-radius: 15px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .content-card {
            background: white;
            border-radius: 15px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            max-width: 500px;
        }
        
        .content-card .card-body { padding: 2rem; }
        
        .form-control {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(12, 184, 240, 0.15);
        }
        
        .btn-primary {
            background: var(--primary-color);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
        }
        
        .password-strength {
            height: 5px;
            border-radius: 5px;
            margin-top: 0.5rem;
            transition: all 0.3s;
        }
        
        @media (max-width: 992px) {
            .sidebar { transform: translateX(-100%); }
            .sidebar.show { transform: translateX(0); }
            .main-content { margin-left: 0; }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="icon"><i class="bi bi-mortarboard-fill"></i></div>
            <h5>Admin Panel</h5>
            <small>Sistem Pengumuman</small>
        </div>
        
        <ul class="sidebar-nav">
            <li><a href="dashboard.php"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
            <li><a href="siswa/index.php"><i class="bi bi-people"></i><span>Data Siswa</span></a></li>
            <li><a href="pengaturan.php"><i class="bi bi-gear"></i><span>Pengaturan</span></a></li>
            <li><a href="ganti-password.php" class="active"><i class="bi bi-key"></i><span>Ganti Password</span></a></li>
            <li class="mt-4 pt-4" style="border-top: 1px solid rgba(255,255,255,0.2);">
                <a href="logout.php"><i class="bi bi-box-arrow-left"></i><span>Logout</span></a>
            </li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h4 class="mb-1"><i class="bi bi-key me-2"></i>Ganti Password</h4>
            <p class="text-muted mb-0">Ubah password akun administrator</p>
        </div>
        
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
            <?= htmlspecialchars($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if (!empty($errors)): ?>
        <div class="alert alert-danger">
            <i class="bi bi-exclamation-triangle me-2"></i>
            <ul class="mb-0 ps-3">
                <?php foreach ($errors as $error): ?>
                <li><?= htmlspecialchars($error) ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
        <?php endif; ?>
        
        <div class="content-card">
            <div class="card-body">
                <form method="POST" action="">
                    <div class="mb-3">
                        <label for="password_lama" class="form-label">Password Lama <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password_lama" name="password_lama" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password_lama">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="password_baru" class="form-label">Password Baru <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="password_baru" name="password_baru" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="password_baru">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        <div class="password-strength bg-light" id="passwordStrength"></div>
                        <small class="text-muted">Minimal 6 karakter</small>
                    </div>
                    
                    <div class="mb-4">
                        <label for="konfirmasi_password" class="form-label">Konfirmasi Password Baru <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="password" class="form-control" id="konfirmasi_password" name="konfirmasi_password" required>
                            <button class="btn btn-outline-secondary toggle-password" type="button" data-target="konfirmasi_password">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Simpan Password Baru
                        </button>
                    </div>
                </form>
            </div>
        </div>
        
        <div class="alert alert-warning mt-4" style="max-width: 500px; border-radius: 15px;">
            <h6 class="alert-heading"><i class="bi bi-shield-exclamation me-2"></i>Keamanan Password</h6>
            <hr>
            <ul class="mb-0 small">
                <li>Gunakan kombinasi huruf besar, huruf kecil, angka, dan simbol</li>
                <li>Hindari menggunakan informasi pribadi yang mudah ditebak</li>
                <li>Jangan gunakan password yang sama dengan akun lain</li>
                <li>Ganti password secara berkala untuk keamanan</li>
            </ul>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Toggle password visibility
        document.querySelectorAll('.toggle-password').forEach(btn => {
            btn.addEventListener('click', function() {
                const targetId = this.dataset.target;
                const input = document.getElementById(targetId);
                const icon = this.querySelector('i');
                
                if (input.type === 'password') {
                    input.type = 'text';
                    icon.classList.remove('bi-eye');
                    icon.classList.add('bi-eye-slash');
                } else {
                    input.type = 'password';
                    icon.classList.remove('bi-eye-slash');
                    icon.classList.add('bi-eye');
                }
            });
        });
        
        // Password strength indicator
        document.getElementById('password_baru').addEventListener('input', function() {
            const strength = document.getElementById('passwordStrength');
            const value = this.value;
            let score = 0;
            
            if (value.length >= 6) score++;
            if (value.length >= 10) score++;
            if (/[a-z]/.test(value) && /[A-Z]/.test(value)) score++;
            if (/[0-9]/.test(value)) score++;
            if (/[^a-zA-Z0-9]/.test(value)) score++;
            
            strength.className = 'password-strength';
            if (score <= 2) {
                strength.classList.add('bg-danger');
            } else if (score <= 3) {
                strength.classList.add('bg-warning');
            } else {
                strength.classList.add('bg-success');
            }
        });
        
        document.getElementById('toggleSidebar')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
    </script>
</body>
</html>
