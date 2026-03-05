<?php
/**
 * ============================================
 * FILE: login.php
 * Deskripsi: Halaman login administrator
 * Keamanan: password_verify, rate limiting, session security
 * ============================================
 */

require_once 'config/config.php';

// Jika sudah login, redirect ke dashboard
if (isAdminLoggedIn()) {
    header('Location: admin/dashboard.php');
    exit;
}

$error = '';
$csrfToken = generateCSRFToken();

// Rate limiting - maksimal 5 percobaan per 15 menit
$ipAddress = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
$rateLimitKey = 'login_attempts_' . md5($ipAddress);
$maxAttempts = 5;
$lockoutTime = 900; // 15 menit dalam detik

// Inisialisasi atau cek rate limit
if (!isset($_SESSION[$rateLimitKey])) {
    $_SESSION[$rateLimitKey] = ['count' => 0, 'first_attempt' => time()];
}

// Reset counter jika sudah melewati waktu lockout
if (time() - $_SESSION[$rateLimitKey]['first_attempt'] > $lockoutTime) {
    $_SESSION[$rateLimitKey] = ['count' => 0, 'first_attempt' => time()];
}

// Proses login
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Cek rate limit
    if ($_SESSION[$rateLimitKey]['count'] >= $maxAttempts) {
        $remainingTime = $lockoutTime - (time() - $_SESSION[$rateLimitKey]['first_attempt']);
        $error = "Terlalu banyak percobaan login. Silakan coba lagi dalam " . ceil($remainingTime / 60) . " menit.";
    } else {
        // Validasi CSRF
        if (!isset($_POST['csrf_token']) || !validateCSRFToken($_POST['csrf_token'])) {
            $error = 'Sesi tidak valid. Silakan refresh halaman.';
        } else {
            // Sanitize input
            $username = sanitize($_POST['username'] ?? '');
            $password = $_POST['password'] ?? ''; // Password tidak di-sanitize

            // Validasi input tidak kosong
            if (empty($username) || empty($password)) {
                $error = 'Username dan password harus diisi.';
                $_SESSION[$rateLimitKey]['count']++;
            } else {
                // Cari admin di database
                $sql = "SELECT * FROM admin WHERE username = ?";
                $admin = fetchOne($pdo, $sql, [$username]);

                if ($admin && password_verify($password, $admin['password'])) {
                    // Login berhasil
                    session_regenerate_id(true); // Mencegah session fixation

                    // Set session admin
                    $_SESSION['admin_id'] = $admin['id'];
                    $_SESSION['admin_username'] = $admin['username'];
                    $_SESSION['admin_nama'] = $admin['nama_lengkap'];
                    $_SESSION['admin_logged_in'] = true;
                    $_SESSION['admin_login_time'] = time();

                    // Update last login
                    $updateSql = "UPDATE admin SET last_login = NOW() WHERE id = ?";
                    executeDML($pdo, $updateSql, [$admin['id']]);

                    // Reset rate limit
                    unset($_SESSION[$rateLimitKey]);

                    // Redirect ke dashboard
                    header('Location: admin/dashboard.php');
                    exit;
                } else {
                    // Login gagal
                    $_SESSION[$rateLimitKey]['count']++;
                    $remainingAttempts = $maxAttempts - $_SESSION[$rateLimitKey]['count'];
                    $error = "Username atau password salah. Sisa percobaan: {$remainingAttempts}";

                    // Log failed attempt (bisa dikirim ke sistem logging)
                    error_log("Failed login attempt for username: {$username} from IP: {$ipAddress}");
                }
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
    <meta name="robots" content="noindex, nofollow">
    <title>Login Admin - Sistem Pengumuman Kelulusan</title>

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
            --gradient-start: #0CB8F0;
            --gradient-end: #0990D0;
        }

        * {
            font-family: 'Poppins', sans-serif;
        }

        body {
            min-height: 100vh;
            background: var(--primary-color);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .login-container {
            width: 100%;
            max-width: 420px;
        }

        .login-card {
            background: white;
            border-radius: 25px;
            padding: 40px;
            box-shadow: 0 25px 80px rgba(0, 0, 0, 0.25);
        }

        .login-header {
            text-align: center;
            margin-bottom: 35px;
        }

        .login-icon {
            width: 80px;
            height: 80px;
            background: var(--primary-color);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
        }

        .login-icon i {
            font-size: 35px;
            color: white;
        }

        .login-header h4 {
            color: #1f2937;
            font-weight: 600;
            margin-bottom: 5px;
        }

        .login-header p {
            color: #6b7280;
            font-size: 0.9rem;
        }

        .form-control {
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 12px 18px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }

        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 4px rgba(12, 184, 240, 0.15);
        }

        .input-group-text {
            background: #f3f4f6;
            border: 2px solid #e5e7eb;
            border-right: none;
            color: #6b7280;
            border-radius: 12px 0 0 12px;
        }

        .input-group .form-control {
            border-left: none;
            border-radius: 0 12px 12px 0;
        }

        .btn-login {
            background: var(--primary-color);
            border: none;
            border-radius: 12px;
            padding: 14px;
            font-size: 1rem;
            font-weight: 600;
            color: white;
            width: 100%;
            transition: all 0.3s ease;
            box-shadow: 0 5px 20px rgba(12, 184, 240, 0.4);
        }

        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 30px rgba(12, 184, 240, 0.5);
            color: white;
        }

        .alert {
            border-radius: 12px;
            border: none;
        }

        .alert-danger {
            background: #fef2f2;
            color: #dc2626;
        }

        .password-toggle {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            z-index: 10;
        }

        .password-toggle:hover {
            color: var(--primary-color);
        }

        .back-link {
            text-align: center;
            margin-top: 25px;
        }

        .back-link a {
            color: #6b7280;
            text-decoration: none;
            font-size: 0.9rem;
        }

        .back-link a:hover {
            color: var(--primary-color);
        }

        @media (max-width: 576px) {
            .login-card {
                padding: 30px 25px;
            }

            .login-icon {
                width: 65px;
                height: 65px;
            }

            .login-icon i {
                font-size: 28px;
            }
        }
    </style>
</head>

<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="login-icon">
                    <i class="bi bi-shield-lock"></i>
                </div>
                <h4>Login Administrator</h4>
                <p>Sistem Pengumuman Kelulusan</p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i>
                    <?= $error ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <form method="POST" action="" autocomplete="off">
                <input type="hidden" name="csrf_token" value="<?= $csrfToken ?>">

                <div class="mb-3">
                    <label for="username" class="form-label">Username</label>
                    <div class="input-group">
                        <span class="input-group-text">
                            <i class="bi bi-person"></i>
                        </span>
                        <input type="text" class="form-control" id="username" name="username"
                            placeholder="Masukkan username" required autocomplete="off"
                            value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                    </div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">Password</label>
                    <div class="input-group position-relative">
                        <span class="input-group-text">
                            <i class="bi bi-lock"></i>
                        </span>
                        <input type="password" class="form-control" id="password" name="password"
                            placeholder="Masukkan password" required autocomplete="off" style="padding-right: 45px;">
                        <button type="button" class="password-toggle" onclick="togglePassword()">
                            <i class="bi bi-eye" id="toggleIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn btn-login">
                    <i class="bi bi-box-arrow-in-right me-2"></i>Masuk
                </button>
            </form>

            <div class="back-link">
                <a href="index.php">
                    <i class="bi bi-arrow-left me-1"></i>Kembali ke Halaman Utama
                </a>
            </div>
        </div>

        <p class="text-center text-white-50 mt-3 small">
            &copy; <?= date('Y') ?> <?= htmlspecialchars($pengaturan['nama_sekolah'] ?? 'SMK') ?>
        </p>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

    <script>
        function togglePassword() {
            const passwordInput = document.getElementById('password');
            const toggleIcon = document.getElementById('toggleIcon');

            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                toggleIcon.classList.remove('bi-eye');
                toggleIcon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                toggleIcon.classList.remove('bi-eye-slash');
                toggleIcon.classList.add('bi-eye');
            }
        }
    </script>
</body>

</html>