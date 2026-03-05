<?php
/**
 * ============================================
 * FILE: admin/log.php
 * Deskripsi: Log akses pengumuman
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

// Filter dan pagination
$search = sanitize($_GET['search'] ?? '');
$filter_status = sanitize($_GET['status'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

// Build query
$whereClause = "WHERE 1=1";
$params = [];

if (!empty($search)) {
    $whereClause .= " AND (l.nisn_dicari LIKE ? OR s.nama LIKE ?)";
    $searchParam = "%$search%";
    $params[] = $searchParam;
    $params[] = $searchParam;
}

if (!empty($filter_status)) {
    $whereClause .= " AND l.status_pencarian = ?";
    $params[] = $filter_status;
}

// Hitung total
$totalQuery = "SELECT COUNT(*) as total FROM log_akses l LEFT JOIN siswa s ON l.siswa_id = s.id $whereClause";
$totalResult = fetchOne($pdo, $totalQuery, $params);
$totalData = $totalResult['total'] ?? 0;
$totalPages = ceil($totalData / $perPage);

// Ambil data
$sqlLog = "SELECT l.*, s.nama as nama_siswa 
           FROM log_akses l 
           LEFT JOIN siswa s ON l.siswa_id = s.id 
           $whereClause 
           ORDER BY l.waktu_akses DESC 
           LIMIT $perPage OFFSET $offset";
$logList = fetchAll($pdo, $sqlLog, $params);

// Statistik
$statistik = fetchOne($pdo, "SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status_pencarian = 'BERHASIL' THEN 1 ELSE 0 END) as berhasil,
    SUM(CASE WHEN status_pencarian = 'TIDAK_DITEMUKAN' THEN 1 ELSE 0 END) as tidak_ditemukan,
    SUM(CASE WHEN status_pencarian = 'TOKEN_SALAH' THEN 1 ELSE 0 END) as token_salah,
    SUM(CASE WHEN status_pencarian = 'CAPTCHA_SALAH' THEN 1 ELSE 0 END) as captcha_salah
    FROM log_akses");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Akses - Admin Panel</title>
    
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
        .card-header-custom { padding: 20px 25px; border-bottom: 1px solid #e5e7eb; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 15px; }
        .card-header-custom h5 { margin: 0; font-weight: 600; color: #1f2937; }
        .card-body-custom { padding: 25px; }
        
        .table-custom th { background: #f8fafc; font-weight: 500; color: #6b7280; font-size: 0.8rem; text-transform: uppercase; letter-spacing: 0.5px; border: none; padding: 12px 15px; }
        .table-custom td { padding: 12px 15px; vertical-align: middle; border-color: #f3f4f6; font-size: 0.9rem; }
        
        .badge-status { padding: 5px 12px; border-radius: 20px; font-weight: 500; font-size: 0.75rem; }
        
        .stat-mini { padding: 15px; background: #f8fafc; border-radius: 10px; text-align: center; }
        .stat-mini-value { font-size: 1.5rem; font-weight: 700; }
        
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
            <li><a href="password.php"><i class="bi bi-key"></i><span>Ubah Password</span></a></li>
            <li><a href="log.php" class="active"><i class="bi bi-clock-history"></i><span>Log Akses</span></a></li>
            <div class="sidebar-divider"></div>
            <li><a href="../logout.php"><i class="bi bi-box-arrow-left"></i><span>Logout</span></a></li>
        </ul>
    </nav>
    
    <!-- Main Content -->
    <main class="main-content">
        <div class="d-flex align-items-center gap-3 mb-4">
            <button class="mobile-toggle" onclick="toggleSidebar()"><i class="bi bi-list"></i></button>
            <h4 class="mb-0 fw-semibold">Log Akses</h4>
        </div>
        
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-<?= $flash['type'] === 'error' ? 'exclamation-triangle' : 'check-circle' ?>-fill me-2"></i>
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <!-- Statistik -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="stat-mini-value text-success"><?= number_format($statistik['berhasil'] ?? 0) ?></div>
                    <small class="text-muted">Berhasil</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="stat-mini-value text-warning"><?= number_format($statistik['tidak_ditemukan'] ?? 0) ?></div>
                    <small class="text-muted">Tidak Ditemukan</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="stat-mini-value text-danger"><?= number_format($statistik['token_salah'] ?? 0) ?></div>
                    <small class="text-muted">Token Salah</small>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="stat-mini">
                    <div class="stat-mini-value text-secondary"><?= number_format($statistik['captcha_salah'] ?? 0) ?></div>
                    <small class="text-muted">Captcha Salah</small>
                </div>
            </div>
        </div>
        
        <div class="content-card">
            <div class="card-header-custom">
                <h5><i class="bi bi-clock-history me-2"></i>Riwayat Akses</h5>
                <div class="d-flex gap-2 flex-wrap">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" class="form-control form-control-sm" name="search" placeholder="Cari NISN/Nama..." value="<?= htmlspecialchars($search) ?>" style="width: 150px;">
                        <select class="form-select form-select-sm" name="status" style="width: 150px;">
                            <option value="">Semua Status</option>
                            <option value="BERHASIL" <?= $filter_status === 'BERHASIL' ? 'selected' : '' ?>>Berhasil</option>
                            <option value="TIDAK_DITEMUKAN" <?= $filter_status === 'TIDAK_DITEMUKAN' ? 'selected' : '' ?>>Tidak Ditemukan</option>
                            <option value="TOKEN_SALAH" <?= $filter_status === 'TOKEN_SALAH' ? 'selected' : '' ?>>Token Salah</option>
                            <option value="CAPTCHA_SALAH" <?= $filter_status === 'CAPTCHA_SALAH' ? 'selected' : '' ?>>Captcha Salah</option>
                        </select>
                        <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
                    </form>
                </div>
            </div>
            <div class="card-body-custom p-0">
                <div class="table-responsive">
                    <table class="table table-custom">
                        <thead>
                            <tr>
                                <th>Waktu</th>
                                <th>NISN</th>
                                <th>Nama Siswa</th>
                                <th>IP Address</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($logList)): ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <?php if (!empty($search) || !empty($filter_status)): ?>
                                    Tidak ada hasil yang cocok
                                    <?php else: ?>
                                    Belum ada log akses
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php foreach ($logList as $log): ?>
                                <tr>
                                    <td>
                                        <small><?= date('d/m/Y H:i:s', strtotime($log['waktu_akses'])) ?></small>
                                    </td>
                                    <td><code><?= htmlspecialchars($log['nisn_dicari']) ?></code></td>
                                    <td><?= htmlspecialchars($log['nama_siswa'] ?? '-') ?></td>
                                    <td><small><?= htmlspecialchars($log['ip_address']) ?></small></td>
                                    <td>
                                        <?php
                                        $statusClass = [
                                            'BERHASIL' => 'success',
                                            'TIDAK_DITEMUKAN' => 'warning',
                                            'TOKEN_SALAH' => 'danger',
                                            'CAPTCHA_SALAH' => 'secondary'
                                        ];
                                        ?>
                                        <span class="badge bg-<?= $statusClass[$log['status_pencarian']] ?? 'secondary' ?> badge-status">
                                            <?= str_replace('_', ' ', $log['status_pencarian']) ?>
                                        </span>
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
                            Menampilkan <?= $offset + 1 ?> - <?= min($offset + $perPage, $totalData) ?> dari <?= $totalData ?> data
                        </small>
                        <nav>
                            <ul class="pagination pagination-sm mb-0">
                                <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($filter_status) ?>">Prev</a>
                                </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($filter_status) ?>"><?= $i ?></a>
                                </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($filter_status) ?>">Next</a>
                                </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    </div>
                </div>
                <?php endif; ?>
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
