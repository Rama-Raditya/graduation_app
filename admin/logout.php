<?php
/**
 * File: admin/logout.php
 * Deskripsi: Proses logout admin
 */

require_once __DIR__ . '/../config/koneksi.php';
require_once __DIR__ . '/../includes/functions.php';

logoutAdmin();
redirect('login.php');
?>
