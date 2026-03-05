<?php
/**
 * File: admin/siswa/index.php
 * Deskripsi: Halaman kelola data siswa (CRUD)
 */

require_once __DIR__ . '/../../config/koneksi.php';
require_once __DIR__ . '/../../includes/functions.php';

// Cek login
if (!isAdminLoggedIn()) {
    redirect('../login.php');
}

// Get current admin
$admin = getCurrentAdmin();

// Handle delete
if (isset($_GET['hapus']) && is_numeric($_GET['hapus'])) {
    $result = hapusSiswa((int)$_GET['hapus']);
    setFlash($result['success'] ? 'success' : 'danger', $result['message']);
    redirect('index.php');
}

// Handle regenerate token
if (isset($_GET['regenerate']) && is_numeric($_GET['regenerate'])) {
    $result = regenerateToken((int)$_GET['regenerate']);
    setFlash($result['success'] ? 'success' : 'danger', $result['message'] . ($result['success'] ? ' - Token baru: ' . $result['token'] : ''));
    redirect('index.php');
}

// Get search and pagination params
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 10;

// Get siswa data
$siswaData = getAllSiswa($page, $perPage, $search);

// Flash message
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Siswa - Admin</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary-color: #0CB8F0;
            --secondary-color: #0990D0;
            --sidebar-width: 260px;
        }
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: #f1f5f9;
            min-height: 100vh;
        }
        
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
        
        .sidebar-brand .icon i {
            font-size: 1.8rem;
        }
        
        .sidebar-brand h5 {
            margin: 0;
            font-weight: 600;
        }
        
        .sidebar-nav {
            list-style: none;
            padding: 0;
            margin: 0;
        }
        
        .sidebar-nav li {
            margin-bottom: 0.5rem;
        }
        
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
        
        .sidebar-nav a:hover,
        .sidebar-nav a.active {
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
        
        .content-card .card-header {
            background: transparent;
            border-bottom: 1px solid #e5e7eb;
            padding: 1.25rem 1.5rem;
        }
        
        .content-card .card-body {
            padding: 1.5rem;
        }
        
        .table th {
            background: #f8fafc;
            font-weight: 500;
            color: #64748b;
        }
        
        .badge-status {
            padding: 0.4rem 0.75rem;
            border-radius: 8px;
            font-weight: 500;
        }
        
        .btn-action {
            width: 32px;
            height: 32px;
            padding: 0;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            border-radius: 8px;
        }
        
        .search-box {
            border-radius: 10px;
            border: 2px solid #e5e7eb;
            padding: 0.5rem 1rem;
        }
        
        .search-box:focus {
            border-color: var(--primary-color);
            box-shadow: none;
        }
        
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
            }
            
            .sidebar.show {
                transform: translateX(0);
            }
            
            .main-content {
                margin-left: 0;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <aside class="sidebar" id="sidebar">
        <div class="sidebar-brand">
            <div class="icon">
                <i class="bi bi-mortarboard-fill"></i>
            </div>
            <h5>Admin Panel</h5>
            <small>Sistem Pengumuman</small>
        </div>
        
        <ul class="sidebar-nav">
            <li>
                <a href="../dashboard.php">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="index.php" class="active">
                    <i class="bi bi-people"></i>
                    <span>Data Siswa</span>
                </a>
            </li>
            <li>
                <a href="../pengaturan.php">
                    <i class="bi bi-gear"></i>
                    <span>Pengaturan</span>
                </a>
            </li>
            <li>
                <a href="../ganti-password.php">
                    <i class="bi bi-key"></i>
                    <span>Ganti Password</span>
                </a>
            </li>
            <li class="mt-4 pt-4" style="border-top: 1px solid rgba(255,255,255,0.2);">
                <a href="../logout.php">
                    <i class="bi bi-box-arrow-left"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </aside>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <div class="page-header d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h4 class="mb-1"><i class="bi bi-people me-2"></i>Data Siswa</h4>
                <p class="text-muted mb-0">Kelola data siswa dan status kelulusan</p>
            </div>
            <div class="d-flex gap-2">
                <button class="btn btn-outline-primary d-lg-none" id="toggleSidebar">
                    <i class="bi bi-list"></i>
                </button>
                <a href="tambah.php" class="btn btn-primary">
                    <i class="bi bi-plus-lg me-1"></i>Tambah Siswa
                </a>
            </div>
        </div>
        
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-<?= $flash['type'] === 'success' ? 'check-circle' : 'exclamation-triangle' ?> me-2"></i>
            <?= htmlspecialchars($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Content Card -->
        <div class="content-card">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-3">
                <h5 class="mb-0">Daftar Siswa (<?= number_format($siswaData['total']) ?> data)</h5>
                <form method="GET" class="d-flex gap-2">
                    <input type="text" name="search" class="form-control search-box" 
                           placeholder="Cari NISN, nama, atau jurusan..." 
                           value="<?= htmlspecialchars($search) ?>">
                    <button type="submit" class="btn btn-outline-primary">
                        <i class="bi bi-search"></i>
                    </button>
                    <?php if ($search): ?>
                    <a href="index.php" class="btn btn-outline-secondary">
                        <i class="bi bi-x-lg"></i>
                    </a>
                    <?php endif; ?>
                </form>
            </div>
            <div class="card-body">
                <?php if (empty($siswaData['data'])): ?>
                <div class="text-center py-5">
                    <i class="bi bi-inbox text-muted" style="font-size: 3rem;"></i>
                    <p class="text-muted mt-3">Tidak ada data siswa</p>
                    <a href="tambah.php" class="btn btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>Tambah Siswa
                    </a>
                </div>
                <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NISN</th>
                                <th>Nama</th>
                                <th>Jurusan</th>
                                <th>Nilai</th>
                                <th>Token</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = ($page - 1) * $perPage + 1; foreach ($siswaData['data'] as $siswa): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td><code><?= htmlspecialchars($siswa['nisn']) ?></code></td>
                                <td><strong><?= htmlspecialchars($siswa['nama']) ?></strong></td>
                                <td><?= htmlspecialchars($siswa['jurusan']) ?></td>
                                <td><?= number_format($siswa['nilai_akhir'], 2) ?></td>
                                <td>
                                    <code class="bg-light px-2 py-1 rounded"><?= htmlspecialchars($siswa['token']) ?></code>
                                </td>
                                <td>
                                    <?php if ($siswa['status'] === 'LULUS'): ?>
                                    <span class="badge bg-success badge-status">LULUS</span>
                                    <?php else: ?>
                                    <span class="badge bg-danger badge-status">TIDAK LULUS</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="d-flex gap-1">
                                        <a href="edit.php?id=<?= $siswa['id'] ?>" class="btn btn-sm btn-outline-primary btn-action" title="Edit">
                                            <i class="bi bi-pencil"></i>
                                        </a>
                                        <a href="?regenerate=<?= $siswa['id'] ?>" class="btn btn-sm btn-outline-warning btn-action" 
                                           title="Regenerate Token"
                                           onclick="return confirm('Yakin ingin generate token baru untuk siswa ini?')">
                                            <i class="bi bi-key"></i>
                                        </a>
                                        <a href="?hapus=<?= $siswa['id'] ?>" class="btn btn-sm btn-outline-danger btn-action" 
                                           title="Hapus"
                                           onclick="return confirm('Yakin ingin menghapus data siswa ini?')">
                                            <i class="bi bi-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($siswaData['total_pages'] > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php if ($page > 1): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">
                                <i class="bi bi-chevron-left"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                        
                        <?php for ($i = 1; $i <= $siswaData['total_pages']; $i++): ?>
                        <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                            <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                        </li>
                        <?php endfor; ?>
                        
                        <?php if ($page < $siswaData['total_pages']): ?>
                        <li class="page-item">
                            <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">
                                <i class="bi bi-chevron-right"></i>
                            </a>
                        </li>
                        <?php endif; ?>
                    </ul>
                </nav>
                <?php endif; ?>
                <?php endif; ?>
            </div>
        </div>
    </main>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        document.getElementById('toggleSidebar')?.addEventListener('click', function() {
            document.getElementById('sidebar').classList.toggle('show');
        });
    </script>
</body>
</html>
