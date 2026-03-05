<?php
/**
 * File: admin/siswa/edit.php
 * Deskripsi: Halaman edit data siswa
 */

require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/functions.php';

// Cek login
if (!isAdminLoggedIn()) {
    redirect('../login.php');
}

// Get current admin
$admin = getCurrentAdmin();

// Get siswa ID
$id = (int)($_GET['id'] ?? 0);

// Get siswa data
$siswa = getSiswaById($id);

if (!$siswa) {
    setFlash('danger', 'Data siswa tidak ditemukan');
    redirect('index.php');
}

// Handle form submission
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = [
        'nisn' => sanitize($_POST['nisn'] ?? ''),
        'nama' => sanitize($_POST['nama'] ?? ''),
        'tgl_lahir' => sanitize($_POST['tgl_lahir'] ?? ''),
        'jurusan' => sanitize($_POST['jurusan'] ?? ''),
        'status' => sanitize($_POST['status'] ?? 'LULUS'),
        'nilai_akhir' => sanitize($_POST['nilai_akhir'] ?? '0'),
    ];
    
    // Validasi
    if (empty($input['nisn']) || !preg_match('/^[0-9]{10}$/', $input['nisn'])) {
        $errors[] = 'NISN harus 10 digit angka';
    }
    
    if (empty($input['nama'])) {
        $errors[] = 'Nama harus diisi';
    }
    
    if (empty($input['tgl_lahir'])) {
        $errors[] = 'Tanggal lahir harus diisi';
    }
    
    if (!is_numeric($input['nilai_akhir']) || $input['nilai_akhir'] < 0 || $input['nilai_akhir'] > 100) {
        $errors[] = 'Nilai akhir harus antara 0-100';
    }
    
    if (empty($errors)) {
        $result = updateSiswa($id, $input);
        
        if ($result['success']) {
            setFlash('success', $result['message']);
            redirect('index.php');
        } else {
            $errors[] = $result['message'];
        }
    }
    
    // Update siswa variable for form display
    $siswa = array_merge($siswa, $input);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Siswa - Admin</title>
    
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
        }
        
        .content-card .card-body { padding: 2rem; }
        
        .form-control, .form-select {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(12, 184, 240, 0.15);
        }
        
        .token-display {
            background: #f8fafc;
            border: 2px dashed #e5e7eb;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
        }
        
        .token-display code {
            font-size: 1.5rem;
            letter-spacing: 3px;
            color: var(--primary-color);
        }
        
        .btn-primary {
            background: var(--primary-color);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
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
            <li><a href="../dashboard.php"><i class="bi bi-speedometer2"></i><span>Dashboard</span></a></li>
            <li><a href="index.php" class="active"><i class="bi bi-people"></i><span>Data Siswa</span></a></li>
            <li><a href="../pengaturan.php"><i class="bi bi-gear"></i><span>Pengaturan</span></a></li>
            <li><a href="../ganti-password.php"><i class="bi bi-key"></i><span>Ganti Password</span></a></li>
            <li class="mt-4 pt-4" style="border-top: 1px solid rgba(255,255,255,0.2);">
                <a href="../logout.php"><i class="bi bi-box-arrow-left"></i><span>Logout</span></a>
            </li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="page-header">
            <h4 class="mb-1"><i class="bi bi-pencil me-2"></i>Edit Data Siswa</h4>
            <p class="text-muted mb-0">Edit data siswa: <strong><?= htmlspecialchars($siswa['nama']) ?></strong></p>
        </div>
        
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
                <!-- Token Info -->
                <div class="token-display mb-4">
                    <label class="form-label text-muted">Token Siswa</label>
                    <div><code><?= htmlspecialchars($siswa['token']) ?></code></div>
                    <small class="text-muted">Token ini digunakan siswa untuk mengecek kelulusan</small>
                </div>
                
                <form method="POST" action="">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="nisn" class="form-label">NISN <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nisn" name="nisn" 
                                   placeholder="Masukkan 10 digit NISN"
                                   maxlength="10" pattern="[0-9]{10}"
                                   value="<?= htmlspecialchars($siswa['nisn']) ?>" required>
                            <small class="text-muted">NISN terdiri dari 10 digit angka</small>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="nama" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nama" name="nama" 
                                   placeholder="Masukkan nama lengkap"
                                   value="<?= htmlspecialchars($siswa['nama']) ?>" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="tgl_lahir" class="form-label">Tanggal Lahir <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="tgl_lahir" name="tgl_lahir"
                                   value="<?= htmlspecialchars($siswa['tgl_lahir']) ?>" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="jurusan" class="form-label">Jurusan/Program Keahlian</label>
                            <input type="text" class="form-control" id="jurusan" name="jurusan" 
                                   placeholder="Contoh: Teknik Komputer Jaringan"
                                   value="<?= htmlspecialchars($siswa['jurusan']) ?>">
                        </div>
                        
                        <div class="col-md-6">
                            <label for="nilai_akhir" class="form-label">Nilai Akhir <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" id="nilai_akhir" name="nilai_akhir" 
                                   step="0.01" min="0" max="100"
                                   placeholder="Masukkan nilai akhir (0-100)"
                                   value="<?= htmlspecialchars($siswa['nilai_akhir']) ?>" required>
                        </div>
                        
                        <div class="col-md-6">
                            <label for="status" class="form-label">Status Kelulusan <span class="text-danger">*</span></label>
                            <select class="form-select" id="status" name="status" required>
                                <option value="LULUS" <?= $siswa['status'] === 'LULUS' ? 'selected' : '' ?>>LULUS</option>
                                <option value="TIDAK LULUS" <?= $siswa['status'] === 'TIDAK LULUS' ? 'selected' : '' ?>>TIDAK LULUS</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="d-flex gap-2 mt-4">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Simpan Perubahan
                        </button>
                        <a href="index.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i>Kembali
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.getElementById('nisn').addEventListener('input', function() {
            this.value = this.value.replace(/[^0-9]/g, '');
        });
        
        document.getElementById('toggleSidebar')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
    </script>
</body>
</html>
