<?php
require 'config/database.php';

// Membuat enkripsi password baru yang valid
$password_baru = password_hash('password123', PASSWORD_DEFAULT);

// Memperbarui semua password user di database
$stmt = $pdo->prepare("UPDATE users SET password = ?");
$stmt->execute([$password_baru]);

echo "<h3>Sukses!</h3>";
echo "Password untuk semua akun telah diperbarui menjadi: <b>password123</b><br>";
echo "<a href='login.php'>Klik di sini untuk Login</a>";
?>