<?php
session_start();

// Periksa apakah user sudah login
if (!isset($_SESSION['user_id'])) {
    header("Location: ../login.php");
    exit();
}

// Fungsi untuk mengecek hak akses (Role-Based Access Control)
function requireAdmin() {
    if ($_SESSION['role'] !== 'Admin') {
        echo "<script>alert('Akses Ditolak! Anda bukan Admin.'); window.history.back();</script>";
        exit();
    }
}
?>