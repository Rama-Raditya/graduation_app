<?php
/**
 * ============================================
 * FILE: admin/dashboard.php
 * Deskripsi: Dashboard administrator
 * ============================================
 */

require_once '../config/config.php';

// Cek login admin
if (!isAdminLoggedIn()) {
    header('Location: ../login.php');
    exit;
}

// Ambil statistik
$statistik = fetchOne($pdo, "SELECT * FROM v_statistik_kelulusan");

// Ambil log akses terbaru
$logAkses = fetchAll($pdo, "SELECT l.*, s.nama as nama_siswa 
                           FROM log_akses l 
                           LEFT JOIN siswa s ON l.siswa_id = s.id 
                           ORDER BY l.waktu_akses DESC 
                           LIMIT 10");

// Ambil pengaturan
$pengaturan = getPengaturan($pdo);

// Cek status rilis
$isReleased = isPengumumanReleased($pdo);

$csrfToken = generateCSRFToken();
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Sistem Pengumuman Kelulusan</title>
    
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --sidebar-width: 260px;
            --primary-color: #0CB8F0;
            --secondary-color: #0990D0;
            --success-color: #10b981;
            --danger-color: #ef4444;
            --warning-color: #f59e0b;
            --gradient-start: #0CB8F0;
            --gradient-end: #0990D0;
        }
        
        * {
            font-family: 'Poppins', sans-serif;
        }
        
        body {
            background: #f3f4f6;
        }
        
        /* Sidebar */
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
            transition: all 0.3s ease;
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
        
        /* Main Content */
        .main-content {
            margin-left: var(--sidebar-width);
            padding: 20px;
            min-height: 100vh;
            transition: all 0.3s ease;
        }
        
        /* Header */
        .content-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            flex-wrap: wrap;
            gap: 15px;
        }
        
        .page-title h1 {
            font-size: 1.5rem;
            font-weight: 600;
            color: #1f2937;
            margin: 0;
        }
        
        .page-title p {
            color: #6b7280;
            margin: 0;
            font-size: 0.9rem;
        }
        
        /* Stat Cards */
        .stat-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.05);
            transition: all 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.1);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }
        
        .stat-icon.primary {
            background: rgba(12, 184, 240, 0.15);
            color: var(--primary-color);
        }
        
        .stat-icon.success {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }
        
        .stat-icon.danger {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }
        
        .stat-icon.warning {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning-color);
        }
        
        .stat-value {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1f2937;
        }
        
        .stat-label {
            color: #6b7280;
            font-size: 0.85rem;
        }
        
        /* Cards */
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
        }
        
        .card-header-custom h5 {
            margin: 0;
            font-weight: 600;
            color: #1f2937;
        }
        
        .card-body-custom {
            padding: 25px;
        }
        
        /* Table */
        .table-custom {
            margin-bottom: 0;
        }
        
        .table-custom th {
            background: #f8fafc;
            font-weight: 500;
            color: #6b7280;
            font-size: 0.85rem;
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
        
        /* Badge */
        .badge-status {
            padding: 5px 12px;
            border-radius: 20px;
            font-weight: 500;
            font-size: 0.75rem;
        }
        
        /* Status Alert */
        .status-alert {
            border-radius: 12px;
            padding: 15px 20px;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        
        .status-alert i {
            font-size: 1.5rem;
        }
        
        /* Responsive */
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
                <div class="sidebar-brand-icon">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <div class="sidebar-brand-text">
                    <h5>Admin Panel</h5>
                    <small>Pengumuman Kelulusan</small>
                </div>
            </a>
        </div>
        
        <ul class="sidebar-menu">
            <li>
                <a href="dashboard.php" class="active">
                    <i class="bi bi-speedometer2"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="siswa.php">
                    <i class="bi bi-people"></i>
                    <span>Data Siswa</span>
                </a>
            </li>
            <li>
                <a href="nilai.php">
                    <i class="bi bi-journal-text"></i>
                    <span>Data Nilai</span>
                </a>
            </li>
            <div class="sidebar-divider"></div>
            <li>
                <a href="pengaturan.php">
                    <i class="bi bi-gear"></i>
                    <span>Pengaturan</span>
                </a>
            </li>
            <li>
                <a href="password.php">
                    <i class="bi bi-key"></i>
                    <span>Ubah Password</span>
                </a>
            </li>
            <li>
                <a href="log.php">
                    <i class="bi bi-clock-history"></i>
                    <span>Log Akses</span>
                </a>
            </li>
            <div class="sidebar-divider"></div>
            <li>
                <a href="../logout.php">
                    <i class="bi bi-box-arrow-left"></i>
                    <span>Logout</span>
                </a>
            </li>
        </ul>
    </nav>
    
    <!-- Main Content -->
    <main class="main-content">
        <!-- Header -->
        <div class="content-header">
            <div class="d-flex align-items-center gap-3">
                <button class="mobile-toggle" onclick="toggleSidebar()">
                    <i class="bi bi-list"></i>
                </button>
                <div class="page-title">
                    <h1>Dashboard</h1>
                    <p>Selamat datang, <?= htmlspecialchars($_SESSION['admin_nama']) ?></p>
                </div>
            </div>
            <div class="d-flex gap-2">
                <a href="../index.php" class="btn btn-outline-primary btn-sm" target="_blank">
                    <i class="bi bi-eye me-1"></i>Lihat Website
                </a>
            </div>
        </div>
        
        <!-- Flash Message -->
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-<?= $flash['type'] === 'error' ? 'exclamation-triangle' : 'check-circle' ?>-fill me-2"></i>
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Status Pengumuman -->
        <?php if (!$isReleased): ?>
        <div class="status-alert alert-warning mb-4">
            <i class="bi bi-clock-history"></i>
            <div>
                <strong>Pengumuman Belum Dirilis</strong><br>
                <small>Rilis pada: <?= formatTanggalIndonesia($pengaturan['tgl_rilis'], true) ?></small>
            </div>
        </div>
        <?php else: ?>
        <div class="status-alert alert-success mb-4">
            <i class="bi bi-check-circle"></i>
            <div>
                <strong>Pengumuman Sudah Aktif</strong><br>
                <small>Pengumuman dapat diakses oleh siswa</small>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Statistik Cards -->
        <div class="row g-4 mb-4">
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-value"><?= number_format($statistik['total_siswa'] ?? 0) ?></div>
                            <div class="stat-label">Total Siswa</div>
                        </div>
                        <div class="stat-icon primary">
                            <i class="bi bi-people"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-value text-success"><?= number_format($statistik['total_lulus'] ?? 0) ?></div>
                            <div class="stat-label">Siswa Lulus</div>
                        </div>
                        <div class="stat-icon success">
                            <i class="bi bi-check-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-value text-danger"><?= number_format($statistik['total_tidak_lulus'] ?? 0) ?></div>
                            <div class="stat-label">Tidak Lulus</div>
                        </div>
                        <div class="stat-icon danger">
                            <i class="bi bi-x-circle"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 col-lg-3">
                <div class="stat-card">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <div class="stat-value text-warning"><?= number_format($statistik['rata_rata_nilai'] ?? 0, 1) ?></div>
                            <div class="stat-label">Rata-rata Nilai</div>
                        </div>
                        <div class="stat-icon warning">
                            <i class="bi bi-graph-up"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Quick Actions & Log -->
        <div class="row g-4">
            <div class="col-lg-4">
                <div class="content-card h-100">
                    <div class="card-header-custom">
                        <h5><i class="bi bi-lightning me-2"></i>Aksi Cepat</h5>
                    </div>
                    <div class="card-body-custom">
                        <div class="d-grid gap-2">
                            <a href="siswa.php?action=tambah" class="btn btn-outline-primary">
                                <i class="bi bi-person-plus me-2"></i>Tambah Siswa Baru
                            </a>
                            <a href="siswa.php" class="btn btn-outline-secondary">
                                <i class="bi bi-people me-2"></i>Kelola Data Siswa
                            </a>
                            <a href="pengaturan.php" class="btn btn-outline-secondary">
                                <i class="bi bi-gear me-2"></i>Pengaturan Sistem
                            </a>
                            <a href="log.php" class="btn btn-outline-secondary">
                                <i class="bi bi-clock-history me-2"></i>Lihat Log Akses
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-8">
                <div class="content-card">
                    <div class="card-header-custom">
                        <h5><i class="bi bi-clock-history me-2"></i>Log Akses Terbaru</h5>
                        <a href="log.php" class="btn btn-sm btn-outline-secondary">Lihat Semua</a>
                    </div>
                    <div class="card-body-custom p-0">
                        <div class="table-responsive">
                            <table class="table table-custom">
                                <thead>
                                    <tr>
                                        <th>Waktu</th>
                                        <th>NISN</th>
                                        <th>Nama</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (empty($logAkses)): ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            Belum ada aktivitas pencarian
                                        </td>
                                    </tr>
                                    <?php else: ?>
                                        <?php foreach ($logAkses as $log): ?>
                                        <tr>
                                            <td>
                                                <small><?= date('d/m/Y H:i', strtotime($log['waktu_akses'])) ?></small>
                                            </td>
                                            <td><?= htmlspecialchars($log['nisn_dicari']) ?></td>
                                            <td><?= htmlspecialchars($log['nama_siswa'] ?? '-') ?></td>
                                            <td>
                                                <?php
                                                $statusClass = [
                                                    'BERHASIL' => 'success',
                                                    'TIDAK_DITEMUKAN' => 'warning',
                                                    'TOKEN_SALAH' => 'danger',
                                                    'CAPTCHA_SALAH' => 'secondary'
                                                ];
                                                $class = $statusClass[$log['status_pencarian']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?= $class ?> badge-status">
                                                    <?= str_replace('_', ' ', $log['status_pencarian']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                        <?php endforeach; ?>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
        
        // Close sidebar when clicking outside on mobile
        document.addEventListener('click', function(e) {
            const sidebar = document.getElementById('sidebar');
            const toggle = document.querySelector('.mobile-toggle');
            
            if (window.innerWidth <= 991) {
                if (!sidebar.contains(e.target) && !toggle.contains(e.target)) {
                    sidebar.classList.remove('active');
                }
            }
        });
    </script>
</body>
</html>
