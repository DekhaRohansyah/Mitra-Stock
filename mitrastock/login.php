<?php
session_start();
require 'config/database.php';

if (isset($_SESSION['user_id'])) {
    header("Location: pages/dashboard.php");
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];

    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = :username OR email = :username LIMIT 1");
    $stmt->execute(['username' => $username]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        if ($user['status'] == 'Inactive') {
            $error = "Akun Anda dinonaktifkan. Hubungi Admin.";
        } else {
            // Mencegah Session Fixation
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['name'] = $user['name'];
            $_SESSION['role'] = $user['role'];
            
            header("Location: pages/dashboard.php");
            exit();
        }
    } else {
        $error = "Username/Email atau Password salah!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Login - MitraStock</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="login-body">
    <div class="login-card text-center">
        <i class="bi bi-box-seam text-navy" style="font-size: 3rem;"></i>
        <h3 class="fw-bold mt-2 text-navy">MitraStock</h3>
        <p class="text-muted mb-4">Sistem Monitoring Persediaan & Distribusi</p>

        <?php if($error): ?>
            <div class="alert alert-danger py-2"><?= $error; ?></div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-floating mb-3 text-start">
                <input type="text" class="form-control" id="username" name="username" placeholder="Username / Email" required>
                <label for="username">Username / Email</label>
            </div>
            <div class="form-floating mb-3 text-start">
                <input type="password" class="form-control" id="password" name="password" placeholder="Password" required>
                <label for="password">Password</label>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2 bg-navy border-0">Masuk ke Sistem</button>
        </form>
        <div class="mt-4 text-muted small">
            PT Mitra Distribusi Indonesia &copy; <?= date('Y'); ?>
        </div>
    </div>
</body>
</html>