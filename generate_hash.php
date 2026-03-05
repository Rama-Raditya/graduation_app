<?php
// generate_hash.php - HAPUS FILE INI SETELAH DIGUNAKAN!

// Generate hash untuk password "admin123"
 $hash = password_hash('admin123', PASSWORD_DEFAULT);

echo "<h3>Copy hash di bawah ini:</h3>";
echo "<textarea style='width:100%;height:100px'>$hash</textarea>";
echo "<br><br>";
echo "<strong>Password:</strong> admin123";
?>