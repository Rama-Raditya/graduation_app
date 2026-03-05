<?php
/**
 * ============================================
 * FILE: index.php
 * Deskripsi: Halaman utama - Form pencarian kelulusan
 * Fitur: Countdown, Captcha, Validasi input
 * ============================================
 */

require_once 'config/config.php';

// Ambil pengaturan
$pengaturan = getPengaturan($pdo);
$countdown = getCountdown($pdo);
$isReleased = isPengumumanReleased($pdo);

// Generate captcha baru
$captcha = generateCaptcha();
$csrfToken = generateCSRFToken();

// Flash message
$flash = getFlashMessage();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Sistem Pengumuman Kelulusan <?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMK') ?>">
    <meta name="robots" content="noindex, nofollow">
    <title>Pengumuman Kelulusan - <?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMK') ?></title>
    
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
            --success-color: #10b981;
            --danger-color: #ef4444;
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
        
        .hero-section {
            padding: 60px 0 40px;
        }
        
        .school-logo {
            width: 120px;
            height: 120px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            box-shadow: 0 10px 40px rgba(0, 0, 0, 0.2);
        }
        
        .school-logo i {
            font-size: 60px;
            color: var(--primary-color);
        }
        
        .title-section h1 {
            color: white;
            font-weight: 700;
            text-shadow: 2px 2px 4px rgba(0, 0, 0, 0.3);
            margin-bottom: 10px;
        }
        
        .title-section h2 {
            color: rgba(255, 255, 255, 0.9);
            font-weight: 500;
            font-size: 1.5rem;
        }
        
        .countdown-container {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            margin: 30px auto;
            max-width: 600px;
        }
        
        .countdown-title {
            color: white;
            font-size: 1.2rem;
            margin-bottom: 20px;
        }
        
        .countdown-box {
            display: flex;
            justify-content: center;
            gap: 15px;
            flex-wrap: wrap;
        }
        
        .countdown-item {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 15px 25px;
            min-width: 80px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.15);
        }
        
        .countdown-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            line-height: 1;
        }
        
        .countdown-label {
            font-size: 0.75rem;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 5px;
        }
        
        .search-card {
            background: rgba(255, 255, 255, 0.98);
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.25);
            max-width: 550px;
            margin: 0 auto;
        }
        
        .search-card h3 {
            color: #1f2937;
            font-weight: 600;
            margin-bottom: 25px;
            position: relative;
            padding-bottom: 15px;
        }
        
        .search-card h3::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 50%;
            transform: translateX(-50%);
            width: 60px;
            height: 4px;
            background: var(--primary-color);
            border-radius: 2px;
        }
        
        .form-control, .form-select {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 12px 18px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-control:focus, .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(12, 184, 240, 0.15);
        }
        
        .form-label {
            font-weight: 500;
            color: #374151;
            margin-bottom: 8px;
        }
        
        .input-group-text {
            background: var(--primary-color);
            border: none;
            color: white;
            border-radius: 12px 0 0 12px;
        }
        
        .input-group .form-control {
            border-radius: 0 12px 12px 0;
        }
        
        .captcha-box {
            background: #f8fafc;
            border-radius: 15px;
            padding: 20px;
            margin-bottom: 20px;
        }
        
        .captcha-question {
            font-size: 1.1rem;
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .captcha-question i {
            color: var(--primary-color);
            font-size: 1.3rem;
        }
        
        .btn-search {
            background: var(--primary-color);
            border: none;
            border-radius: 12px;
            padding: 14px 40px;
            font-size: 1.1rem;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(12, 184, 240, 0.4);
        }
        
        .btn-search:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(12, 184, 240, 0.5);
            color: white;
        }
        
        .btn-search:active {
            transform: translateY(0);
        }
        
        .btn-search:disabled {
            background: #9ca3af;
            box-shadow: none;
            cursor: not-allowed;
        }
        
        .info-box {
            background: #fef3c7;
            border-radius: 12px;
            padding: 15px 20px;
            margin-top: 25px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
        }
        
        .info-box i {
            color: #d97706;
            font-size: 1.3rem;
            margin-top: 2px;
        }
        
        .info-box p {
            color: #92400e;
            margin: 0;
            font-size: 0.9rem;
            line-height: 1.5;
        }
        
        .footer {
            text-align: center;
            padding: 40px 20px;
            color: rgba(255, 255, 255, 0.8);
        }
        
        .footer a {
            color: white;
            text-decoration: none;
            font-weight: 500;
        }
        
        .footer a:hover {
            text-decoration: underline;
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
        
        .animate-fadeInUp {
            animation: fadeInUp 0.6s ease-out forwards;
        }
        
        .delay-1 { animation-delay: 0.1s; }
        .delay-2 { animation-delay: 0.2s; }
        .delay-3 { animation-delay: 0.3s; }
        
        /* Responsive */
        @media (max-width: 576px) {
            .hero-section {
                padding: 30px 0;
            }
            
            .school-logo {
                width: 100px;
                height: 100px;
            }
            
            .school-logo i {
                font-size: 45px;
            }
            
            .title-section h1 {
                font-size: 1.5rem;
            }
            
            .title-section h2 {
                font-size: 1.1rem;
            }
            
            .countdown-item {
                padding: 10px 18px;
                min-width: 65px;
            }
            
            .countdown-number {
                font-size: 1.8rem;
            }
            
            .search-card {
                padding: 25px;
                border-radius: 20px;
                margin: 0 15px;
            }
        }
    </style>
</head>
<body>
    <!-- Hero Section -->
    <section class="hero-section">
        <div class="container">
            <div class="text-center title-section animate-fadeInUp">
                <div class="school-logo">
                    <i class="bi bi-mortarboard-fill"></i>
                </div>
                <h1>PENGUMUMAN KELULUSAN</h1>
                <h2><?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMK') ?></h2>
                <p class="text-white-50 mt-2">Tahun Pelajaran <?= date('Y') ?>/<?= date('Y') + 1 ?></p>
            </div>
            
            <?php if (!$isReleased): ?>
            <!-- Countdown Section -->
            <div class="countdown-container animate-fadeInUp delay-1">
                <h4 class="countdown-title text-center">
                    <i class="bi bi-clock-history me-2"></i>
                    Pengumuman akan dirilis dalam:
                </h4>
                <div class="countdown-box" id="countdown">
                    <div class="countdown-item">
                        <div class="countdown-number" id="days"><?= $countdown['days'] ?? 0 ?></div>
                        <div class="countdown-label">Hari</div>
                    </div>
                    <div class="countdown-item">
                        <div class="countdown-number" id="hours"><?= $countdown['hours'] ?? 0 ?></div>
                        <div class="countdown-label">Jam</div>
                    </div>
                    <div class="countdown-item">
                        <div class="countdown-number" id="minutes"><?= $countdown['minutes'] ?? 0 ?></div>
                        <div class="countdown-label">Menit</div>
                    </div>
                    <div class="countdown-item">
                        <div class="countdown-number" id="seconds"><?= $countdown['seconds'] ?? 0 ?></div>
                        <div class="countdown-label">Detik</div>
                    </div>
                </div>
                <p class="text-center text-white-50 mt-3 mb-0">
                    <i class="bi bi-calendar-event me-1"></i>
                    <?= formatTanggalIndonesia($countdown['target_date'] ?? 'now', true) ?>
                </p>
            </div>
            <?php endif; ?>
            
            <!-- Search Form -->
            <div class="search-card animate-fadeInUp delay-2">
                <h3 class="text-center">Cek Kelulusan</h3>
                
                <?php if ($flash): ?>
                <div class="alert alert-<?= $flash['type'] === 'error' ? 'danger' : $flash['type'] ?> alert-dismissible fade show" role="alert">
                    <i class="bi bi-<?= $flash['type'] === 'error' ? 'exclamation-triangle' : 'info-circle' ?>-fill me-2"></i>
                    <?= $flash['message'] ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
                <?php endif; ?>
                
                <form action="hasil.php" method="POST" id="searchForm">
                    <!-- CSRF Token -->
                    <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">
                    
                    <!-- NISN -->
                    <div class="mb-3">
                        <label for="nisn" class="form-label">NISN (Nomor Induk Siswa Nasional)</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-person-badge"></i>
                            </span>
                            <input type="text" class="form-control" id="nisn" name="nisn" 
                                   placeholder="Masukkan 10 digit NISN" 
                                   maxlength="10" pattern="[0-9]{10}" 
                                   required
                                   autocomplete="off"
                                   <?= !$isReleased ? 'disabled' : '' ?>>
                        </div>
                        <small class="text-muted">NISN terdiri dari 10 digit angka</small>
                    </div>
                    
                    <!-- Tanggal Lahir -->
                    <div class="mb-3">
                        <label for="tgl_lahir" class="form-label">Tanggal Lahir</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-calendar3"></i>
                            </span>
                            <input type="date" class="form-control" id="tgl_lahir" name="tgl_lahir" 
                                   required
                                   <?= !$isReleased ? 'disabled' : '' ?>>
                        </div>
                    </div>
                    
                    <!-- Token -->
                    <div class="mb-3">
                        <label for="token" class="form-label">Token Pencarian</label>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-key"></i>
                            </span>
                            <input type="text" class="form-control text-uppercase" id="token" name="token" 
                                   placeholder="Masukkan 6 karakter token" 
                                   maxlength="6" 
                                   style="text-transform: uppercase;"
                                   required
                                   autocomplete="off"
                                   <?= !$isReleased ? 'disabled' : '' ?>>
                        </div>
                        <small class="text-muted">Token 6 karakter (huruf kapital/angka) - Diberikan oleh sekolah</small>
                    </div>
                    
                    <!-- Captcha -->
                    <div class="captcha-box">
                        <div class="captcha-question">
                            <i class="bi bi-shield-check"></i>
                            <span>Verifikasi: <?= $captcha['question'] ?></span>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text">
                                <i class="bi bi-calculator"></i>
                            </span>
                            <input type="number" class="form-control" id="captcha" name="captcha" 
                                   placeholder="Masukkan jawaban" 
                                   required
                                   autocomplete="off"
                                   <?= !$isReleased ? 'disabled' : '' ?>>
                            <button type="button" class="btn btn-outline-secondary" id="refreshCaptcha" title="Refresh Captcha" <?= !$isReleased ? 'disabled' : '' ?>>
                                <i class="bi bi-arrow-clockwise"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Submit Button -->
                    <button type="submit" class="btn btn-search" id="btnSubmit" <?= !$isReleased ? 'disabled' : '' ?>>
                        <i class="bi bi-search me-2"></i>
                        Cek Kelulusan
                    </button>
                </form>
                
                <div class="info-box">
                    <i class="bi bi-lightbulb"></i>
                    <p>
                        <strong>Petunjuk:</strong> Pastikan data yang Anda masukkan sesuai dengan data yang terdaftar di sekolah. 
                        Jika mengalami kendala, silakan hubungi pihak sekolah.
                    </p>
                </div>
            </div>
        </div>
    </section>
    
    <!-- Footer -->
    <footer class="footer">
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMK') ?></p>
        <p class="small">
            <a href="login.php">Login Admin</a>
        </p>
    </footer>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Countdown Timer
        <?php if (!$isReleased && $countdown): ?>
        const targetDate = new Date('<?= $countdown['target_date'] ?>').getTime();
        
        function updateCountdown() {
            const now = new Date().getTime();
            const diff = targetDate - now;
            
            if (diff <= 0) {
                location.reload();
                return;
            }
            
            const days = Math.floor(diff / 86400000);
            const hours = Math.floor((diff % 86400000) / 3600000);
            const minutes = Math.floor((diff % 3600000) / 60000);
            const seconds = Math.floor((diff % 60000) / 1000);
            
            document.getElementById('days').textContent = days.toString().padStart(2, '0');
            document.getElementById('hours').textContent = hours.toString().padStart(2, '0');
            document.getElementById('minutes').textContent = minutes.toString().padStart(2, '0');
            document.getElementById('seconds').textContent = seconds.toString().padStart(2, '0');
        }
        
        updateCountdown();
        setInterval(updateCountdown, 1000);
        <?php endif; ?>
        
        // Refresh Captcha via AJAX
        document.getElementById('refreshCaptcha')?.addEventListener('click', function() {
            location.reload();
        });
        
        // Form validation
        document.getElementById('searchForm')?.addEventListener('submit', function(e) {
            const nisn = document.getElementById('nisn').value;
            const token = document.getElementById('token').value.toUpperCase();
            
            // Validate NISN
            if (!/^\d{10}$/.test(nisn)) {
                e.preventDefault();
                alert('NISN harus terdiri dari 10 digit angka!');
                return false;
            }
            
            // Validate Token
            if (!/^[A-Z0-9]{6}$/i.test(token)) {
                e.preventDefault();
                alert('Token harus terdiri dari 6 karakter (huruf/angka)!');
                return false;
            }
            
            // Disable button to prevent double submit
            const btn = document.getElementById('btnSubmit');
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Memproses...';
        });
        
        // Auto uppercase for token
        document.getElementById('token')?.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
        });
    </script>
</body>
</html>
