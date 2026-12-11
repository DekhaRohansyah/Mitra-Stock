<?php
require '../config/database.php';
require '../includes/auth.php';

// Proteksi Ekstra: Tolak jika bukan Admin
requireAdmin();

$msg = ''; $msg_type = '';

// Fungsi untuk mengecek jumlah admin aktif
function getActiveAdminCount($pdo) {
    return $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'Admin' AND status = 'Active'")->fetchColumn();
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_user'])) {
        $name = trim($_POST['name']);
        $username = trim($_POST['username']);
        $email = trim($_POST['email']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = $_POST['role'];

        try {
            $stmt = $pdo->prepare("INSERT INTO users (name, username, email, password, role) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$name, $username, $email, $password, $role]);
            $msg = "User baru berhasil ditambahkan!"; $msg_type = "success";
        } catch(PDOException $e) {
            $msg = "Gagal! Username atau Email sudah digunakan."; $msg_type = "danger";
        }
    } 
    elseif (isset($_POST['edit_user'])) {
        $id = $_POST['id'];
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $role = $_POST['role'];
        $status = $_POST['status'];
        
        // Mencegah admin menonaktifkan dirinya sendiri jika dia admin terakhir
        if ($role == 'User' || $status == 'Inactive') {
            $checkSelf = $pdo->prepare("SELECT role, status FROM users WHERE id = ?");
            $checkSelf->execute([$id]);
            $targetUser = $checkSelf->fetch();
            
            if ($targetUser['role'] == 'Admin' && getActiveAdminCount($pdo) <= 1) {
                $msg = "Gagal! Sistem harus memiliki setidaknya 1 Admin yang aktif."; $msg_type = "danger";
                goto end_process;
            }
        }

        // Cek jika ganti password
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, status=?, password=? WHERE id=?");
            $stmt->execute([$name, $email, $role, $status, $password, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE users SET name=?, email=?, role=?, status=? WHERE id=?");
            $stmt->execute([$name, $email, $role, $status, $id]);
        }
        $msg = "Data user berhasil diperbarui!"; $msg_type = "success";
    } 
    elseif (isset($_POST['delete_user'])) {
        $id = $_POST['id'];
        
        // Mencegah menghapus diri sendiri
        if ($id == $_SESSION['user_id']) {
            $msg = "Anda tidak dapat menghapus akun Anda sendiri yang sedang login!"; $msg_type = "danger";
        } else {
            $checkAdmin = $pdo->prepare("SELECT role FROM users WHERE id = ?");
            $checkAdmin->execute([$id]);
            if ($checkAdmin->fetchColumn() == 'Admin' && getActiveAdminCount($pdo) <= 1) {
                $msg = "Gagal! Tidak dapat menghapus Admin terakhir."; $msg_type = "danger";
            } else {
                try {
                    $stmt = $pdo->prepare("DELETE FROM users WHERE id=?");
                    $stmt->execute([$id]);
                    $msg = "User berhasil dihapus!"; $msg_type = "success";
                } catch(PDOException $e) {
                    $msg = "User tidak dapat dihapus karena memiliki riwayat transaksi."; $msg_type = "danger";
                }
            }
        }
    }
    end_process:
}

$users = $pdo->query("SELECT * FROM users ORDER BY id DESC")->fetchAll();

require '../includes/header.php'; require '../includes/sidebar.php'; require '../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-0">Manajemen User</h4>
        <p class="text-muted mb-0">Kelola akun dan hak akses pengguna sistem.</p>
    </div>
    <button class="btn bg-navy text-white" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-person-plus"></i> Tambah User</button>
</div>

<?php if($msg): ?>
<div class="alert alert-<?= $msg_type ?> alert-dismissible fade show"><?= $msg ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card card-stats p-4">
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light text-navy">
                <tr><th>Nama Lengkap</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th class="text-center">Aksi</th></tr>
            </thead>
            <tbody>
                <?php foreach($users as $row): ?>
                <tr>
                    <td class="fw-semibold"><?= htmlspecialchars($row['name']) ?>
                        <?php if($row['id'] == $_SESSION['user_id']): ?> <span class="badge bg-info text-dark ms-1">You</span> <?php endif; ?>
                    </td>
                    <td>@<?= htmlspecialchars($row['username']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><span class="badge bg-<?= $row['role'] == 'Admin' ? 'primary' : 'secondary' ?>"><?= $row['role'] ?></span></td>
                    <td><span class="badge bg-<?= $row['status'] == 'Active' ? 'success' : 'danger' ?>"><?= $row['status'] ?></span></td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>"><i class="bi bi-pencil"></i></button>
                        <button class="btn btn-sm btn-outline-danger <?= $row['id'] == $_SESSION['user_id'] ? 'disabled' : '' ?>" data-bs-toggle="modal" data-bs-target="#delModal<?= $row['id'] ?>"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>

                <!-- Modal Edit -->
                <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content">
                            <div class="modal-header"><h5 class="modal-title">Edit User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <div class="mb-3"><label>Username (Tidak bisa diubah)</label><input type="text" class="form-control bg-light" value="<?= htmlspecialchars($row['username']) ?>" readonly></div>
                                <div class="mb-3"><label>Nama Lengkap</label><input type="text" class="form-control" name="name" value="<?= htmlspecialchars($row['name']) ?>" required></div>
                                <div class="mb-3"><label>Email</label><input type="email" class="form-control" name="email" value="<?= htmlspecialchars($row['email']) ?>" required></div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>Role</label>
                                        <select name="role" class="form-select">
                                            <option value="User" <?= $row['role']=='User'?'selected':'' ?>>User / Staff</option>
                                            <option value="Admin" <?= $row['role']=='Admin'?'selected':'' ?>>Admin</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Status Akun</label>
                                        <select name="status" class="form-select">
                                            <option value="Active" <?= $row['status']=='Active'?'selected':'' ?>>Active</option>
                                            <option value="Inactive" <?= $row['status']=='Inactive'?'selected':'' ?>>Inactive</option>
                                        </select>
                                    </div>
                                </div>
                                <hr>
                                <div class="mb-3"><label>Reset Password (Kosongkan jika tidak ingin diubah)</label><input type="password" class="form-control" name="password" placeholder="Masukkan password baru"></div>
                            </div>
                            <div class="modal-footer"><button type="submit" name="edit_user" class="btn btn-primary">Simpan</button></div>
                        </form>
                    </div>
                </div>

                <!-- Modal Delete -->
                <div class="modal fade" id="delModal<?= $row['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content">
                            <div class="modal-header"><h5 class="modal-title">Hapus User</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body"><input type="hidden" name="id" value="<?= $row['id'] ?>">Hapus user <strong><?= htmlspecialchars($row['name']) ?></strong> secara permanen?</div>
                            <div class="modal-footer"><button type="submit" name="delete_user" class="btn btn-danger">Hapus</button></div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Add -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah User Baru</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label>Nama Lengkap</label><input type="text" class="form-control" name="name" required></div>
                <div class="mb-3"><label>Username (Unik)</label><input type="text" class="form-control" name="username" required></div>
                <div class="mb-3"><label>Email</label><input type="email" class="form-control" name="email" required></div>
                <div class="mb-3"><label>Password</label><input type="password" class="form-control" name="password" required></div>
                <div class="mb-3">
                    <label>Role</label>
                    <select name="role" class="form-select">
                        <option value="User">User / Staff</option>
                        <option value="Admin">Admin</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer"><button type="submit" name="add_user" class="btn bg-navy text-white">Simpan</button></div>
        </form>
    </div>
</div>

<?php require '../includes/footer.php'; ?>s