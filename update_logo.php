<?php
/**
 * Script untuk mengupdate path logo default di database
 * Jalankan sekali setelah deploy untuk memperbaiki path logo
 */

require_once 'config/config.php';

echo "<h2>Update Logo Default</h2>";

try {
    // Update logo_sekolah ke path yang benar
    $sql = "UPDATE pengaturan SET logo_sekolah = 'assets/img/logo_default.png' WHERE id = 1";
    $result = $pdo->exec($sql);
    
    if ($result !== false) {
        echo "<p style='color:green;'>✓ Logo default berhasil diupdate ke 'assets/img/logo_default.png'</p>";
    } else {
        echo "<p style='color:orange;'>⚠ Tidak ada perubahan dilakukan</p>";
    }
    
    // Verifikasi file logo ada
    $logoPath = __DIR__ . '/assets/img/logo_default.png';
    if (file_exists($logoPath)) {
        $imageInfo = getimagesize($logoPath);
        if ($imageInfo) {
            echo "<p style='color:green;'>✓ File logo ditemukan: " . $imageInfo['mime'] . " ({$imageInfo[0]}x{$imageInfo[1]})</p>";
            echo "<img src='assets/img/logo_default.png' style='max-width:150px; border:1px solid #ccc; padding:5px;'>";
        } else {
            echo "<p style='color:red;'>✗ File ada tapi bukan gambar valid</p>";
        }
    } else {
        echo "<p style='color:red;'>✗ File logo tidak ditemukan di: $logoPath</p>";
    }
    
    // Tampilkan pengaturan saat ini
    $pengaturan = getPengaturan($pdo);
    echo "<hr>";
    echo "<h3>Pengaturan Saat Ini:</h3>";
    echo "<table border='1' cellpadding='5'>";
    echo "<tr><td>Nama Sekolah</td><td>" . htmlspecialchars($pengaturan['nama_sekolah']) . "</td></tr>";
    echo "<tr><td>Logo</td><td>" . htmlspecialchars($pengaturan['logo_sekolah']) . "</td></tr>";
    echo "</table>";
    
} catch (Exception $e) {
    echo "<p style='color:red;'>Error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><a href='admin/pengaturan.php'>← Kembali ke Pengaturan</a></p>";
?>
