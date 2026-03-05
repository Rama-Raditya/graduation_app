<?php
/**
 * ============================================
 * FILE: admin/nilai.php
 * Deskripsi: Manajemen nilai siswa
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

$action = $_GET['action'] ?? 'list';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Proses CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        redirectWithMessage('nilai.php', 'error', 'Sesi tidak valid.');
    }
    
    $postAction = $_POST['action'] ?? '';
    
    $siswa_id = (int)($_POST['siswa_id'] ?? 0);
    $mata_pelajaran = sanitize($_POST['mata_pelajaran'] ?? '');
    $nilai = (float)($_POST['nilai'] ?? 0);
    $semester = sanitize($_POST['semester'] ?? '');
    
    if ($siswa_id <= 0 || empty($mata_pelajaran) || empty($semester)) {
        redirectWithMessage('nilai.php?action=' . $postAction . '&id=' . ($_POST['id'] ?? ''), 'error', 'Data tidak lengkap.');
    }
    
    if ($nilai < 0 || $nilai > 100) {
        redirectWithMessage('nilai.php?action=' . $postAction . '&id=' . ($_POST['id'] ?? ''), 'error', 'Nilai harus antara 0-100.');
    }
    
    if ($postAction === 'tambah') {
        $sql = "INSERT INTO nilai_siswa (siswa_id, mata_pelajaran, nilai, semester) VALUES (?, ?, ?, ?)";
        $result = insertData($pdo, $sql, [$siswa_id, $mata_pelajaran, $nilai, $semester]);
        
        if ($result) {
            redirectWithMessage('nilai.php', 'success', 'Nilai berhasil ditambahkan.');
        } else {
            redirectWithMessage('nilai.php?action=tambah', 'error', 'Gagal menambahkan nilai.');
        }
    } elseif ($postAction === 'edit' && $id > 0) {
        $sql = "UPDATE nilai_siswa SET siswa_id = ?, mata_pelajaran = ?, nilai = ?, semester = ? WHERE id = ?";
        $result = executeDML($pdo, $sql, [$siswa_id, $mata_pelajaran, $nilai, $semester, $id]);
        
        if ($result !== false) {
            redirectWithMessage('nilai.php', 'success', 'Nilai berhasil diperbarui.');
        } else {
            redirectWithMessage('nilai.php?action=edit&id=' . $id, 'error', 'Gagal memperbarui nilai.');
        }
    }
}

// Proses hapus
if ($action === 'hapus' && $id > 0) {
    $tokenGet = $_GET['token_csrf'] ?? '';
    if (!validateCSRFToken($tokenGet)) {
        redirectWithMessage('nilai.php', 'error', 'Sesi tidak valid.');
    }
    
    $result = executeDML($pdo, "DELETE FROM nilai_siswa WHERE id = ?", [$id]);
    
    if ($result > 0) {
        redirectWithMessage('nilai.php', 'success', 'Nilai berhasil dihapus.');
    } else {
        redirectWithMessage('nilai.php', 'error', 'Gagal menghapus nilai.');
    }
}

// Data untuk edit
$nilaiEdit = null;
if ($id > 0 && ($action === 'edit' || $action === 'tambah')) {
    $nilaiEdit = fetchOne($pdo, "SELECT n.*, s.nama, s.nisn FROM nilai_siswa n JOIN siswa s ON n.siswa_id = s.id WHERE n.id = ?", [$id]);
}

// List nilai
$search = sanitize($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 20;
$offset = ($page - 1) * $perPage;

$whereClause = "";
$params = [];

if (!empty($search)) {
    $whereClause = "WHERE s.nisn LIKE ? OR s.nama LIKE ? OR n.mata_pelajaran LIKE ?";
    $searchParam = "%$search%";
    $params = [$searchParam, $searchParam, $searchParam];
}

$totalQuery = "SELECT COUNT(*) as total FROM nilai_siswa n JOIN siswa s ON n.siswa_id = s.id $whereClause";
$totalResult = fetchOne($pdo, $totalQuery, $params);
$totalData = $totalResult['total'] ?? 0;
$totalPages = ceil($totalData / $perPage);

$sqlNilai = "SELECT n.*, s.nama, s.nisn, s.jurusan 
             FROM nilai_siswa n 
             JOIN siswa s ON n.siswa_id = s.id 
             $whereClause 
             ORDER BY s.nama, n.semester, n.mata_pelajaran 
             LIMIT $perPage OFFSET $offset";
$nilaiList = fetchAll($pdo, $sqlNilai, $params);

// Daftar siswa untuk dropdown
$siswaList = fetchAll($pdo, "SELECT id, nisn, nama, jurusan FROM siswa ORDER BY nama");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Nilai - Admin Panel</title>
    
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
        .table-custom td { padding: 12px 15px; vertical-align: middle; border-color: #f3f4f6; }
        
        .form-control, .form-select { border: 2px solid #e5e7eb; border-radius: 10px; padding: 10px 15px; }
        .form-control:focus, .form-select:focus { border-color: var(--primary-color); box-shadow: 0 0 0 3px rgba(37,99,235,0.1); }
        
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
            <li><a href="nilai.php" class="active"><i class="bi bi-journal-text"></i><span>Data Nilai</span></a></li>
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
            <h4 class="mb-0 fw-semibold"><?= $action === 'tambah' ? 'Tambah Nilai' : ($action === 'edit' ? 'Edit Nilai' : 'Data Nilai Siswa') ?></h4>
        </div>
        
        <?php if ($flash): ?>
        <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : 'success' ?> alert-dismissible fade show" role="alert">
            <i class="bi bi-<?= $flash['type'] === 'error' ? 'exclamation-triangle' : 'check-circle' ?>-fill me-2"></i>
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>
        
        <?php if ($action === 'tambah' || $action === 'edit'): ?>
        <!-- Form -->
        <div class="content-card">
            <div class="card-header-custom">
                <h5><i class="bi bi-<?= $action === 'tambah' ? 'plus-circle' : 'pencil' ?> me-2"></i><?= $action === 'tambah' ? 'Form Tambah Nilai' : 'Form Edit Nilai' ?></h5>
                <a href="nilai.php" class="btn btn-sm btn-outline-secondary"><i class="bi bi-arrow-left me-1"></i>Kembali</a>
            </div>
            <div class="card-body-custom">
                <form method="POST" action="">
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    <input type="hidden" name="action" value="<?= $action ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Siswa <span class="text-danger">*</span></label>
                            <select class="form-select" name="siswa_id" required>
                                <option value="">-- Pilih Siswa --</option>
                                <?php foreach ($siswaList as $s): ?>
                                <option value="<?= $s['id'] ?>" <?= ($nilaiEdit['siswa_id'] ?? '') == $s['id'] ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($s['nama']) ?> (<?= $s['nisn'] ?>) - <?= htmlspecialchars($s['jurusan'] ?? '-') ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Mata Pelajaran <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" name="mata_pelajaran" 
                                   value="<?= htmlspecialchars($nilaiEdit['mata_pelajaran'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Nilai <span class="text-danger">*</span></label>
                            <input type="number" class="form-control" name="nilai" min="0" max="100" step="0.01" 
                                   value="<?= htmlspecialchars($nilaiEdit['nilai'] ?? '') ?>" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Semester <span class="text-danger">*</span></label>
                            <select class="form-select" name="semester" required>
                                <option value="">-- Pilih Semester --</option>
                                <option value="Ganjil" <?= ($nilaiEdit['semester'] ?? '') === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                                <option value="Genap" <?= ($nilaiEdit['semester'] ?? '') === 'Genap' ? 'selected' : '' ?>>Genap</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="mt-4 d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-save me-1"></i>Simpan
                        </button>
                        <a href="nilai.php" class="btn btn-outline-secondary">Batal</a>
                    </div>
                </form>
            </div>
        </div>
        
        <?php else: ?>
        <!-- List -->
        <div class="content-card">
            <div class="card-header-custom">
                <h5><i class="bi bi-journal-text me-2"></i>Daftar Nilai Siswa</h5>
                <div class="d-flex gap-2 flex-wrap">
                    <form method="GET" class="d-flex gap-2">
                        <input type="text" class="form-control form-control-sm" name="search" placeholder="Cari..." value="<?= htmlspecialchars($search) ?>" style="width: 150px;">
                        <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="bi bi-search"></i></button>
                    </form>
                    <a href="nilai.php?action=tambah" class="btn btn-sm btn-primary">
                        <i class="bi bi-plus-lg me-1"></i>Tambah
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
                                <th>Nama Siswa</th>
                                <th>Mata Pelajaran</th>
                                <th>Nilai</th>
                                <th>Semester</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($nilaiList)): ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <?php if (!empty($search)): ?>
                                    Tidak ada hasil
                                    <?php else: ?>
                                    Belum ada data nilai. <a href="nilai.php?action=tambah">Tambah nilai</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php else: ?>
                                <?php $no = $offset + 1; foreach ($nilaiList as $n): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><code><?= htmlspecialchars($n['nisn']) ?></code></td>
                                    <td><?= htmlspecialchars($n['nama']) ?></td>
                                    <td><?= htmlspecialchars($n['mata_pelajaran']) ?></td>
                                    <td><strong><?= number_format($n['nilai'], 0) ?></strong></td>
                                    <td><?= htmlspecialchars($n['semester']) ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="nilai.php?action=edit&id=<?= $n['id'] ?>" class="btn btn-outline-primary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <a href="nilai.php?action=hapus&id=<?= $n['id'] ?>&token_csrf=<?= $csrfToken ?>" 
                                               class="btn btn-outline-danger" title="Hapus"
                                               onclick="return confirm('Yakin hapus nilai ini?')">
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
                                    <a class="page-link" href="?page=<?= $page - 1 ?>&search=<?= urlencode($search) ?>">Prev</a>
                                </li>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                <li class="page-item <?= $i === $page ? 'active' : '' ?>">
                                    <a class="page-link" href="?page=<?= $i ?>&search=<?= urlencode($search) ?>"><?= $i ?></a>
                                </li>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?= $page + 1 ?>&search=<?= urlencode($search) ?>">Next</a>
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
    </main>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleSidebar() {
            document.getElementById('sidebar').classList.toggle('active');
        }
    </script>
</body>
</html>
