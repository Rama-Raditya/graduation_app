<?php
/**
 * File: admin/login.php
 * Deskripsi: Halaman login administrator
 * Fitur: Authentication dengan password_verify, captcha, anti-brute force
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';

// Redirect jika sudah login
if (isAdminLoggedIn()) {
    redirect('dashboard.php');
}

// Handle login form submission
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = sanitize($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $captchaAnswer = sanitize($_POST['captcha'] ?? '');
    
    // Validasi captcha - verifikasi SEBELUM generate captcha baru
    if (!verifyCaptcha($captchaAnswer)) {
        $errors[] = 'Captcha tidak valid';
    }
    
    // Validasi input
    if (empty($username)) {
        $errors[] = 'Username harus diisi';
    }
    
    if (empty($password)) {
        $errors[] = 'Password harus diisi';
    }
    
    // Attempt login jika tidak ada error
    if (empty($errors)) {
        $result = loginAdmin($username, $password);
        
        if ($result['success']) {
            redirect('dashboard.php');
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Generate captcha baru SETELAH proses POST (untuk ditampilkan di form)
$captcha = generateCaptcha();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - Sistem Pengumuman Kelulusan</title>
    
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
            padding: 2rem;
        }
        
        .login-container {
            width: 100%;
            max-width: 420px;
        }
        
        .login-card {
            background: white;
            border-radius: 20px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
            overflow: hidden;
        }
        
        .login-header {
            background: var(--primary-color);
            color: white;
            padding: 2rem;
            text-align: center;
        }
        
        .login-header .icon {
            width: 80px;
            height: 80px;
            background: rgba(255,255,255,0.2);
            border-radius: 50%;
            margin: 0 auto 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        
        .login-header .icon i {
            font-size: 2.5rem;
        }
        
        .login-header h4 {
            margin: 0;
            font-weight: 600;
        }
        
        .login-header p {
            margin: 0.5rem 0 0;
            opacity: 0.9;
            font-size: 0.9rem;
        }
        
        .login-body {
            padding: 2rem;
        }
        
        .form-label {
            font-weight: 500;
            color: #374151;
        }
        
        .form-control {
            border-radius: 10px;
            padding: 0.75rem 1rem;
            border: 2px solid #e5e7eb;
            transition: all 0.3s;
        }
        
        .form-control:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 3px rgba(12, 184, 240, 0.15);
        }
        
        .input-group-text {
            border-radius: 10px 0 0 10px;
            border: 2px solid #e5e7eb;
            border-right: none;
            background: #f9fafb;
        }
        
        .input-group .form-control {
            border-radius: 0 10px 10px 0;
        }
        
        .btn-login {
            background: var(--primary-color);
            border: none;
            border-radius: 10px;
            padding: 0.75rem 2rem;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .btn-login:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 20px rgba(37, 99, 235, 0.4);
        }
        
        .captcha-box {
            background: #f3f4f6;
            border-radius: 10px;
            padding: 1rem;
            text-align: center;
        }
        
        .captcha-question {
            font-size: 1.5rem;
            font-weight: 700;
            color: var(--secondary-color);
            letter-spacing: 2px;
        }
        
        .captcha-refresh {
            cursor: pointer;
            color: var(--primary-color);
            transition: transform 0.3s;
        }
        
        .captcha-refresh:hover {
            transform: rotate(180deg);
        }
        
        .alert {
            border-radius: 10px;
        }
        
        .back-link {
            text-align: center;
            margin-top: 1.5rem;
        }
        
        .back-link a {
            color: #6b7280;
            text-decoration: none;
            font-size: 0.9rem;
        }
        
        .back-link a:hover {
            color: var(--primary-color);
        }
        
        .error-shake {
            animation: shake 0.5s ease-in-out;
        }
        
        @keyframes shake {
            0%, 100% { transform: translateX(0); }
            25% { transform: translateX(-5px); }
            75% { transform: translateX(5px); }
        }
    </style>
</head>
<body>
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <div class="icon">
                    <i class="bi bi-shield-lock"></i>
                </div>
                <h4>Admin Login</h4>
                <p>Sistem Pengumuman Kelulusan</p>
            </div>
            
            <div class="login-body">
                <?php if (!empty($errors)): ?>
                <div class="alert alert-danger error-shake">
                    <i class="bi bi-exclamation-triangle me-2"></i>
                    <ul class="mb-0 ps-3">
                        <?php foreach ($errors as $error): ?>
                        <li><?= htmlspecialchars($error) ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <?php endif; ?>
                
                <form method="POST" action="">
                    <!-- Username -->
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-person"></i></span>
                            <input type="text" class="form-control" id="username" name="username" 
                                   placeholder="Masukkan username" required
                                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
                        </div>
                    </div>
                    
                    <!-- Password -->
                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="bi bi-lock"></i></span>
                            <input type="password" class="form-control" id="password" name="password" 
                                   placeholder="Masukkan password" required>
                            <button class="btn btn-outline-secondary" type="button" id="togglePassword">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Captcha -->
                    <div class="mb-4">
                        <label class="form-label">Verifikasi Keamanan</label>
                        <div class="captcha-box">
                            <div class="d-flex justify-content-center align-items-center gap-3">
                                <span class="captcha-question" id="captchaQuestion"><?= $captcha['question'] ?></span>
                                <i class="bi bi-arrow-clockwise captcha-refresh" id="refreshCaptcha" title="Refresh Captcha"></i>
                            </div>
                        </div>
                        <input type="number" class="form-control mt-2" id="captcha" name="captcha" 
                               placeholder="Masukkan hasil perhitungan" required>
                    </div>
                    
                    <!-- Submit -->
                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary btn-login text-white">
                            <i class="bi bi-box-arrow-in-right me-2"></i>Login
                        </button>
                    </div>
                </form>
                
                <div class="back-link">
                    <a href="../index.php">
                        <i class="bi bi-arrow-left me-1"></i>Kembali ke Halaman Utama
                    </a>
                </div>
            </div>
        </div>
        
        <div class="text-center mt-3 text-white-50">
            <small>&copy; <?= date('Y') ?> Sistem Pengumuman Kelulusan</small>
        </div>
    </div>
    
    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    
    <script>
        // Toggle password visibility
        document.getElementById('togglePassword').addEventListener('click', function() {
            const passwordInput = document.getElementById('password');
            const icon = this.querySelector('i');
            
            if (passwordInput.type === 'password') {
                passwordInput.type = 'text';
                icon.classList.remove('bi-eye');
                icon.classList.add('bi-eye-slash');
            } else {
                passwordInput.type = 'password';
                icon.classList.remove('bi-eye-slash');
                icon.classList.add('bi-eye');
            }
        });
        
        // Refresh Captcha
        document.getElementById('refreshCaptcha').addEventListener('click', function() {
            fetch('../captcha.php?generate=1')
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        document.getElementById('captchaQuestion').textContent = data.question;
                    }
                });
        });
    </script>
</body>
</html>
