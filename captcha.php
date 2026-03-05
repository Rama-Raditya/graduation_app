<?php
/**
 * File: captcha.php
 * Deskripsi: Generate dan verifikasi captcha sederhana berbasis session
 * Menggunakan operasi matematika untuk keamanan
 */

session_start();

// Include functions
require_once __DIR__ . '/config/koneksi.php';
require_once __DIR__ . '/includes/functions.php';

// Set header untuk JSON response
header('Content-Type: application/json');

// Handle AJAX request untuk generate captcha baru
if ($_SERVER['REQUEST_METHOD'] === 'GET' && isset($_GET['generate'])) {
    $captcha = generateCaptcha();
    
    echo json_encode([
        'success' => true,
        'question' => $captcha['question'],
        'num1' => $captcha['num1'],
        'operator' => $captcha['operator'],
        'num2' => $captcha['num2']
    ]);
    exit;
}

// Handle AJAX request untuk verify captcha
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $input = json_decode(file_get_contents('php://input'), true);
    
    if (isset($input['answer'])) {
        $isValid = verifyCaptcha($input['answer']);
        
        echo json_encode([
            'success' => $isValid,
            'message' => $isValid ? 'Captcha benar' : 'Captcha salah'
        ]);
        exit;
    }
}

// Jika tidak ada action yang valid
echo json_encode([
    'success' => false,
    'message' => 'Invalid request'
]);
exit;
?>
