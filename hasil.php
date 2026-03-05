<?php
/**
 * ============================================
 * FILE: hasil.php
 * Deskripsi: Halaman hasil pencarian kelulusan
 * Fitur: PRG Pattern, Conditional UI, Anti-Refresh
 * ============================================
 */

require_once 'config/config.php';

// Variabel untuk menyimpan data hasil
$hasil = null;
$error = null;
$siswa = null;
$pengaturan = getPengaturan($pdo);

// ============================================
// POST-REDIRECT-GET PATTERN
// ============================================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validasi CSRF Token
    if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
        $_SESSION['flash_message'] = [
            'type' => 'error',
            'message' => 'Sesi tidak valid. Silakan refresh halaman dan coba lagi.'
        ];
        header('Location: index.php');
        exit;
    }

    // Sanitize input
    $nisn = sanitize($_POST['nisn'] ?? '');
    $tgl_lahir = sanitize($_POST['tgl_lahir'] ?? '');
    $token = strtoupper(sanitize($_POST['token'] ?? ''));
    $captcha_answer = $_POST['captcha'] ?? '';

    // Validasi Captcha
    if (!validateCaptcha($captcha_answer)) {
        logAkses($pdo, null, $nisn, 'CAPTCHA_SALAH');
        $_SESSION['flash_message'] = [
            'type' => 'error',
            'message' => 'Jawaban captcha salah. Silakan coba lagi.'
        ];
        header('Location: index.php');
        exit;
    }

    // Validasi input
    if (!preg_match('/^\d{10}$/', $nisn)) {
        $_SESSION['flash_message'] = [
            'type' => 'error',
            'message' => 'Format NISN tidak valid. NISN harus 10 digit angka.'
        ];
        header('Location: index.php');
        exit;
    }

    if (empty($tgl_lahir)) {
        $_SESSION['flash_message'] = [
            'type' => 'error',
            'message' => 'Tanggal lahir harus diisi.'
        ];
        header('Location: index.php');
        exit;
    }

    if (!preg_match('/^[A-Z0-9]{6}$/i', $token)) {
        $_SESSION['flash_message'] = [
            'type' => 'error',
            'message' => 'Format token tidak valid. Token harus 6 karakter.'
        ];
        header('Location: index.php');
        exit;
    }

    // Cek apakah pengumuman sudah dirilis
    if (!isPengumumanReleased($pdo)) {
        $_SESSION['flash_message'] = [
            'type' => 'error',
            'message' => 'Pengumuman belum dirilis. Silakan tunggu hingga waktu yang ditentukan.'
        ];
        header('Location: index.php');
        exit;
    }

    // Cari siswa di database dengan prepared statement
    $sql = "SELECT * FROM siswa WHERE nisn = ? AND tgl_lahir = ?";
    $siswa = fetchOne($pdo, $sql, [$nisn, $tgl_lahir]);

    if (!$siswa) {
        // Siswa tidak ditemukan
        logAkses($pdo, null, $nisn, 'TIDAK_DITEMUKAN');
        $_SESSION['search_result'] = [
            'status' => 'not_found',
            'message' => 'Data siswa tidak ditemukan. Pastikan NISN dan tanggal lahir sesuai dengan data yang terdaftar.'
        ];
        header('Location: hasil.php');
        exit;
    }

    // Validasi token
    if (strtoupper($siswa['token']) !== $token) {
        // Token salah
        logAkses($pdo, $siswa['id'], $nisn, 'TOKEN_SALAH');
        $_SESSION['search_result'] = [
            'status' => 'invalid_token',
            'message' => 'Token yang Anda masukkan salah. Silakan periksa kembali token Anda.'
        ];
        header('Location: hasil.php');
        exit;
    }

    // Sukses - siswa ditemukan dengan token yang benar
    logAkses($pdo, $siswa['id'], $nisn, 'BERHASIL');

    // Simpan hasil ke session untuk PRG
    $_SESSION['search_result'] = [
        'status' => 'found',
        'siswa' => $siswa
    ];

    // Redirect ke GET
    header('Location: hasil.php');
    exit;
}

// ============================================
// GET REQUEST - Ambil hasil dari session
// ============================================

if (isset($_SESSION['search_result'])) {
    $hasil = $_SESSION['search_result'];

    // Hapus dari session setelah diambil (untuk mencegah refresh berulang)
    // Tapi simpan untuk keperluan cetak PDF
    if ($hasil['status'] === 'found' && isset($hasil['siswa'])) {
        $_SESSION['last_search_id'] = $hasil['siswa']['id'];
        $siswa = $hasil['siswa'];

        // Ambil nilai siswa
        $sqlNilai = "SELECT * FROM nilai_siswa WHERE siswa_id = ? ORDER BY semester, mata_pelajaran";
        $nilaiSiswa = fetchAll($pdo, $sqlNilai, [$siswa['id']]);
        $siswa['nilai'] = $nilaiSiswa;
    }

    // Clear search result untuk mencegah akses berulang tanpa submit
    unset($_SESSION['search_result']);
}

// Generate CSRF token baru untuk form selanjutnya
$csrfToken = generateCSRFToken();
?>
<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Hasil Pengumuman - <?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMK') ?></title>

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap"
        rel="stylesheet">

    <style>
        :root {
            --primary-color: #0CB8F0;
            --success-color: #10b981;
            --success-bg: #ecfdf5;
            --danger-color: #ef4444;
            --danger-bg: #fef2f2;
            --warning-color: #f59e0b;
            --gradient-start: #0CB8F0;
            --gradient-end: #0990D0;
        }

        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            background: var(--primary-color);
            background-attachment: fixed;
        }

        .result-container {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 20px;
        }

        .result-card {
            background: white;
            border-radius: 25px;
            padding: 40px;
            max-width: 700px;
            width: 100%;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.25);
            position: relative;
            overflow: hidden;
        }

        .result-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 5px;
        }

        .result-card.success::before {
            background: var(--success-color);
        }

        .result-card.danger::before {
            background: var(--danger-color);
        }

        .result-card.warning::before {
            background: var(--warning-color);
        }

        .status-icon {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 25px;
        }

        .status-icon.success {
            background: var(--success-bg);
            color: var(--success-color);
        }

        .status-icon.danger {
            background: var(--danger-bg);
            color: var(--danger-color);
        }

        .status-icon.warning {
            background: #fef3c7;
            color: var(--warning-color);
        }

        .status-icon i {
            font-size: 50px;
        }

        .status-badge {
            display: inline-block;
            padding: 8px 25px;
            border-radius: 50px;
            font-weight: 600;
            font-size: 1.1rem;
            margin-bottom: 20px;
        }

        .status-badge.success {
            background: var(--success-bg);
            color: var(--success-color);
        }

        .status-badge.danger {
            background: var(--danger-bg);
            color: var(--danger-color);
        }

        .student-name {
            font-size: 1.8rem;
            font-weight: 700;
            color: #1f2937;
            margin-bottom: 5px;
        }

        .student-info {
            color: #6b7280;
            font-size: 0.95rem;
        }

        .info-table {
            background: #f8fafc;
            border-radius: 15px;
            padding: 20px;
            margin: 25px 0;
        }

        .info-table table {
            margin-bottom: 0;
        }

        .info-table td {
            padding: 10px 15px;
            border: none;
        }

        .info-table td:first-child {
            font-weight: 500;
            color: #6b7280;
            width: 40%;
        }

        .info-table td:last-child {
            color: #1f2937;
            font-weight: 500;
        }

        .nilai-table {
            margin: 25px 0;
        }

        .nilai-table th {
            background: var(--primary-color);
            color: white;
            font-weight: 500;
            border: none;
            padding: 12px 15px;
        }

        .nilai-table th:first-child {
            border-radius: 10px 0 0 0;
        }

        .nilai-table th:last-child {
            border-radius: 0 10px 0 0;
        }

        .nilai-table td {
            padding: 12px 15px;
            vertical-align: middle;
        }

        .nilai-table tbody tr:hover {
            background: #f8fafc;
        }

        .message-box {
            border-radius: 15px;
            padding: 25px;
            margin: 25px 0;
            line-height: 1.8;
        }

        .message-box.success {
            background: var(--success-bg);
            border-left: 4px solid var(--success-color);
        }

        .message-box.danger {
            background: var(--danger-bg);
            border-left: 4px solid var(--danger-color);
        }

        .btn-action {
            padding: 12px 30px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .btn-pdf {
            background: var(--danger-color);
            border: none;
            color: white;
        }

        .btn-pdf:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(239, 68, 68, 0.4);
            color: white;
        }

        .btn-back {
            background: #e5e7eb;
            border: none;
            color: #374151;
        }

        .btn-back:hover {
            background: #d1d5db;
            color: #374151;
        }

        .footer-text {
            text-align: center;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid #e5e7eb;
            color: #9ca3af;
            font-size: 0.85rem;
        }

        /* Animasi */
        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(30px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        @keyframes pulse {

            0%,
            100% {
                transform: scale(1);
            }

            50% {
                transform: scale(1.05);
            }
        }

        .animate-fadeInUp {
            animation: fadeInUp 0.6s ease-out forwards;
        }

        .animate-pulse {
            animation: pulse 2s ease-in-out infinite;
        }

        /* Responsive */
        @media (max-width: 576px) {
            .result-card {
                padding: 25px;
                border-radius: 20px;
            }

            .student-name {
                font-size: 1.4rem;
            }

            .status-icon {
                width: 80px;
                height: 80px;
            }

            .status-icon i {
                font-size: 40px;
            }
        }
    </style>
</head>

<body>
    <div class="result-container">
        <?php if (!$hasil): ?>
            <!-- Tidak ada hasil - Redirect ke index -->
            <div class="result-card warning animate-fadeInUp">
                <div class="text-center">
                    <div class="status-icon warning">
                        <i class="bi bi-question-circle"></i>
                    </div>
                    <h4 class="mb-3">Tidak Ada Data Hasil</h4>
                    <p class="text-muted mb-4">
                        Silakan lakukan pencarian terlebih dahulu untuk melihat hasil kelulusan.
                    </p>
                    <a href="index.php" class="btn btn-action btn-back">
                        <i class="bi bi-arrow-left me-2"></i>Kembali ke Pencarian
                    </a>
                </div>
            </div>

        <?php elseif ($hasil['status'] === 'not_found' || $hasil['status'] === 'invalid_token'): ?>
            <!-- Error - Tidak ditemukan atau token salah -->
            <div class="result-card danger animate-fadeInUp">
                <div class="text-center">
                    <div class="status-icon danger">
                        <i class="bi bi-x-circle"></i>
                    </div>
                    <h4 class="mb-3">Data Tidak Valid</h4>
                    <p class="text-muted mb-4">
                        <?= htmlspecialchars($hasil['message']) ?>
                    </p>
                    <a href="index.php" class="btn btn-action btn-back">
                        <i class="bi bi-arrow-left me-2"></i>Coba Lagi
                    </a>
                </div>
            </div>

        <?php elseif ($hasil['status'] === 'found' && $siswa): ?>
            <!-- Hasil ditemukan -->
            <div class="result-card <?= $siswa['status'] === 'LULUS' ? 'success' : 'danger' ?> animate-fadeInUp">
                <div class="text-center">
                    <!-- Status Icon -->
                    <div class="status-icon <?= $siswa['status'] === 'LULUS' ? 'success' : 'danger' ?>">
                        <?php if ($siswa['status'] === 'LULUS'): ?>
                            <i class="bi bi-check-circle-fill"></i>
                        <?php else: ?>
                            <i class="bi bi-x-circle-fill"></i>
                        <?php endif; ?>
                    </div>

                    <!-- Status Badge -->
                    <span class="status-badge <?= $siswa['status'] === 'LULUS' ? 'success' : 'danger' ?>">
                        <?= $siswa['status'] === 'LULUS' ? 'SELAMAT! ANDA DINYATAKAN LULUS' : 'MOHON MAAF, ANDA TIDAK LULUS' ?>
                    </span>

                    <!-- Nama Siswa -->
                    <h2 class="student-name"><?= htmlspecialchars($siswa['nama']) ?></h2>
                    <p class="student-info">NISN: <?= htmlspecialchars($siswa['nisn']) ?></p>
                </div>

                <!-- Info Siswa -->
                <div class="info-table">
                    <table class="table table-borderless">
                        <tr>
                            <td><i class="bi bi-geo-alt me-2"></i>Tempat, Tanggal Lahir</td>
                            <td><?= htmlspecialchars($siswa['tempat_lahir'] ?? '-') ?>,
                                <?= formatTanggalIndonesia($siswa['tgl_lahir']) ?></td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-building me-2"></i>Program Keahlian</td>
                            <td><?= htmlspecialchars($siswa['jurusan'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-people me-2"></i>Kelas</td>
                            <td><?= htmlspecialchars($siswa['kelas'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td><i class="bi bi-star me-2"></i>Nilai Akhir</td>
                            <td><strong><?= number_format($siswa['nilai_akhir'], 2) ?></strong></td>
                        </tr>
                        <?php if ($siswa['status'] === 'LULUS' && !empty($siswa['no_ijazah'])): ?>
                            <tr>
                                <td><i class="bi bi-award me-2"></i>No. Ijazah</td>
                                <td><?= htmlspecialchars($siswa['no_ijazah']) ?></td>
                            </tr>
                        <?php endif; ?>
                    </table>
                </div>

                <!-- Tabel Nilai (jika ada) -->
                <?php if (!empty($siswa['nilai'])): ?>
                    <h5 class="text-center mb-3"><i class="bi bi-journal-text me-2"></i>Daftar Nilai</h5>
                    <div class="table-responsive">
                        <table class="table nilai-table">
                            <thead>
                                <tr>
                                    <th>No</th>
                                    <th>Mata Pelajaran</th>
                                    <th>Semester</th>
                                    <th class="text-center">Nilai</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php $no = 1;
                                foreach ($siswa['nilai'] as $nilai): ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td><?= htmlspecialchars($nilai['mata_pelajaran']) ?></td>
                                        <td><?= htmlspecialchars($nilai['semester']) ?></td>
                                        <td class="text-center">
                                            <strong><?= number_format($nilai['nilai'], 0) ?></strong>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>

                <!-- Pesan -->
                <div class="message-box <?= $siswa['status'] === 'LULUS' ? 'success' : 'danger' ?>">
                    <?php
                    $templateVars = [
                        'nama_sekolah' => $pengaturan['nama_sekolah'] ?? 'SMK',
                        'tahun_pelajaran' => date('Y') . '/' . (date('Y') + 1),
                        'nama_siswa' => $siswa['nama']
                    ];

                    if ($siswa['status'] === 'LULUS') {
                        echo applyMessageTemplate($pengaturan['pesan_lulus'] ?? 'Selamat Anda Lulus!', $templateVars);
                    } else {
                        echo applyMessageTemplate($pengaturan['pesan_tidak_lulus'] ?? 'Mohon maaf Anda tidak lulus.', $templateVars);
                    }
                    ?>
                </div>

                <!-- Action Buttons -->
                <div class="d-flex justify-content-center gap-3 flex-wrap">
                    <?php if ($siswa['status'] === 'LULUS'): ?>
                        <a href="cetak_pdf.php?id=<?= $siswa['id'] ?>&token=<?= urlencode($siswa['token']) ?>"
                            class="btn btn-action btn-pdf" target="_blank">
                            <i class="bi bi-file-earmark-pdf me-2"></i>Unduh SKL (PDF)
                        </a>
                    <?php endif; ?>

                    <a href="index.php" class="btn btn-action btn-back">
                        <i class="bi bi-arrow-left me-2"></i>Kembali
                    </a>
                </div>

                <!-- Footer -->
                <div class="footer-text">
                    <p class="mb-1">
                        <strong><?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMK') ?></strong>
                    </p>
                    <p class="mb-0">
                        <?= htmlspecialchars($pengaturan['alamat'] ?? '') ?>
                    </p>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>