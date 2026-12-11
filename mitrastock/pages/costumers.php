<?php
require '../config/database.php';
require '../includes/auth.php';

$msg = ''; $msg_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_customer'])) {
        $stmt = $pdo->prepare("INSERT INTO customers (customer_code, customer_name, address, phone, email) VALUES (?, ?, ?, ?, ?)");
        try {
            $stmt->execute([$_POST['customer_code'], $_POST['customer_name'], $_POST['address'], $_POST['phone'], $_POST['email']]);
            $msg = "Pelanggan berhasil ditambahkan!"; $msg_type = "success";
        } catch(PDOException $e) {
            $msg = "Gagal menambah data! Kode sudah ada."; $msg_type = "danger";
        }
    } 
    elseif (isset($_POST['edit_customer'])) {
        $stmt = $pdo->prepare("UPDATE customers SET customer_name=?, address=?, phone=?, email=? WHERE id=?");
        $stmt->execute([$_POST['customer_name'], $_POST['address'], $_POST['phone'], $_POST['email'], $_POST['id']]);
        $msg = "Pelanggan berhasil diperbarui!"; $msg_type = "success";
    } 
    elseif (isset($_POST['delete_customer'])) {
        if ($_SESSION['role'] === 'Admin') {
            try {
                $stmt = $pdo->prepare("DELETE FROM customers WHERE id=?");
                $stmt->execute([$_POST['id']]);
                $msg = "Pelanggan dihapus!"; $msg_type = "success";
            } catch(PDOException $e) {
                $msg = "Gagal! Pelanggan memiliki riwayat distribusi yang tercatat."; $msg_type = "danger";
            }
        }
    }
}

$search = $_GET['search'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM customers WHERE customer_name LIKE ? OR customer_code LIKE ? ORDER BY id DESC");
$stmt->execute(["%$search%", "%$search%"]);
$customers = $stmt->fetchAll();

require '../includes/header.php'; require '../includes/sidebar.php'; require '../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-0">Data Pelanggan</h4>
        <p class="text-muted mb-0">Daftar klien untuk distribusi barang.</p>
    </div>
    <button class="btn bg-navy text-white" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-circle"></i> Tambah Pelanggan</button>
</div>

<?php if($msg): ?>
<div class="alert alert-<?= $msg_type ?> alert-dismissible fade show"><?= $msg ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card card-stats p-4">
    <div class="row mb-3">
        <div class="col-md-4">
            <form method="GET"><div class="input-group">
                <input type="text" class="form-control" name="search" placeholder="Cari pelanggan..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            </div></form>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light text-navy">
                <tr><th>Kode</th><th>Nama Pelanggan</th><th>Telepon</th><th>Email</th><th>Alamat</th><th class="text-center">Aksi</th></tr>
            </thead>
            <tbody>
                <?php foreach($customers as $row): ?>
                <tr>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($row['customer_code']) ?></span></td>
                    <td class="fw-semibold"><?= htmlspecialchars($row['customer_name']) ?></td>
                    <td><?= htmlspecialchars($row['phone']) ?></td>
                    <td><?= htmlspecialchars($row['email']) ?></td>
                    <td><?= htmlspecialchars($row['address']) ?></td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>"><i class="bi bi-pencil"></i></button>
                        <?php if($_SESSION['role'] === 'Admin'): ?>
                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#delModal<?= $row['id'] ?>"><i class="bi bi-trash"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>

                <!-- Modal Edit -->
                <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content">
                            <div class="modal-header"><h5 class="modal-title">Edit Pelanggan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                <div class="mb-3"><label>Nama Pelanggan</label><input type="text" class="form-control" name="customer_name" value="<?= htmlspecialchars($row['customer_name']) ?>" required></div>
                                <div class="mb-3"><label>Telepon</label><input type="text" class="form-control" name="phone" value="<?= htmlspecialchars($row['phone']) ?>" required></div>
                                <div class="mb-3"><label>Email</label><input type="email" class="form-control" name="email" value="<?= htmlspecialchars($row['email']) ?>"></div>
                                <div class="mb-3"><label>Alamat Lengkap</label><textarea class="form-control" name="address" rows="3" required><?= htmlspecialchars($row['address']) ?></textarea></div>
                            </div>
                            <div class="modal-footer"><button type="submit" name="edit_customer" class="btn btn-primary">Simpan</button></div>
                        </form>
                    </div>
                </div>

                <!-- Modal Delete -->
                <div class="modal fade" id="delModal<?= $row['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content">
                            <div class="modal-header"><h5 class="modal-title">Hapus Pelanggan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body"><input type="hidden" name="id" value="<?= $row['id'] ?>">Hapus pelanggan <strong><?= htmlspecialchars($row['customer_name']) ?></strong>?</div>
                            <div class="modal-footer"><button type="submit" name="delete_customer" class="btn btn-danger">Hapus</button></div>
                        </form>
                    </div>
                </div>
                <?php endforeach; if(empty($customers)): ?><tr><td colspan="6" class="text-center text-muted">Data kosong.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Add -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Tambah Pelanggan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label>Kode Pelanggan</label><input type="text" class="form-control" name="customer_code" placeholder="Misal: CST020" required></div>
                <div class="mb-3"><label>Nama Pelanggan</label><input type="text" class="form-control" name="customer_name" required></div>
                <div class="mb-3"><label>Telepon</label><input type="text" class="form-control" name="phone" required></div>
                <div class="mb-3"><label>Email</label><input type="email" class="form-control" name="email"></div>
                <div class="mb-3"><label>Alamat Lengkap</label><textarea class="form-control" name="address" rows="3" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" name="add_customer" class="btn bg-navy text-white">Simpan</button></div>
        </form>
    </div>
</div>

<?php require '../includes/footer.php'; ?>