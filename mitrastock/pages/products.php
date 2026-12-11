<?php
require '../config/database.php';
require '../includes/auth.php';

$msg = '';
$msg_type = '';

// Proses Form Submit (CRUD)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add_product'])) {
        $kode = trim($_POST['product_code']);
        $nama = trim($_POST['product_name']);
        $kategori = trim($_POST['category']);
        $satuan = trim($_POST['unit']);
        $min_stok = (int)$_POST['minimum_stock'];
        
        try {
            $stmt = $pdo->prepare("INSERT INTO products (product_code, product_name, category, unit, minimum_stock, stock) VALUES (?, ?, ?, ?, ?, 0)");
            $stmt->execute([$kode, $nama, $kategori, $satuan, $min_stok]);
            $msg = "Data barang berhasil ditambahkan!";
            $msg_type = "success";
        } catch(PDOException $e) {
            $msg = "Gagal menambah data! Pastikan Kode Barang unik.";
            $msg_type = "danger";
        }
    } 
    elseif (isset($_POST['edit_product'])) {
        $id = $_POST['product_id'];
        $nama = trim($_POST['product_name']);
        $kategori = trim($_POST['category']);
        $satuan = trim($_POST['unit']);
        $min_stok = (int)$_POST['minimum_stock'];
        
        $stmt = $pdo->prepare("UPDATE products SET product_name=?, category=?, unit=?, minimum_stock=? WHERE id=?");
        $stmt->execute([$nama, $kategori, $satuan, $min_stok, $id]);
        $msg = "Data barang berhasil diperbarui!";
        $msg_type = "success";
    } 
    elseif (isset($_POST['delete_product'])) {
        if ($_SESSION['role'] === 'Admin') {
            $id = $_POST['product_id'];
            try {
                $stmt = $pdo->prepare("DELETE FROM products WHERE id=?");
                $stmt->execute([$id]);
                $msg = "Data barang berhasil dihapus!";
                $msg_type = "success";
            } catch(PDOException $e) {
                $msg = "Gagal! Barang tidak dapat dihapus karena sedang digunakan dalam transaksi.";
                $msg_type = "danger";
            }
        } else {
            $msg = "Akses Ditolak! Hanya Admin yang dapat menghapus data.";
            $msg_type = "danger";
        }
    }
}

// Pencarian
$search = $_GET['search'] ?? '';
$query = "SELECT * FROM products WHERE product_name LIKE ? OR product_code LIKE ? ORDER BY id DESC";
$stmt = $pdo->prepare($query);
$stmt->execute(["%$search%", "%$search%"]);
$products = $stmt->fetchAll();

require '../includes/header.php';
require '../includes/sidebar.php';
require '../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-0">Data Barang</h4>
        <p class="text-muted mb-0">Kelola master data persediaan barang Anda.</p>
    </div>
    <button class="btn bg-navy text-white" data-bs-toggle="modal" data-bs-target="#addModal">
        <i class="bi bi-plus-circle"></i> Tambah Barang
    </button>
</div>

<?php if($msg): ?>
<div class="alert alert-<?= $msg_type ?> alert-dismissible fade show" role="alert">
    <?= $msg ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="card card-stats p-4">
    <div class="row mb-3">
        <div class="col-md-4">
            <form method="GET" action="">
                <div class="input-group">
                    <input type="text" class="form-control" name="search" placeholder="Cari kode atau nama barang..." value="<?= htmlspecialchars($search) ?>">
                    <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
                </div>
            </form>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light text-navy">
                <tr>
                    <th>Kode</th>
                    <th>Nama Barang</th>
                    <th>Kategori</th>
                    <th>Stok</th>
                    <th>Min. Stok</th>
                    <th>Satuan</th>
                    <th class="text-center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($products as $row): ?>
                <tr>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($row['product_code']) ?></span></td>
                    <td class="fw-semibold"><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><?= htmlspecialchars($row['category']) ?></td>
                    <td>
                        <?php if($row['stock'] <= 0): ?>
                            <span class="badge bg-danger">Habis (0)</span>
                        <?php elseif($row['stock'] <= $row['minimum_stock']): ?>
                            <span class="badge bg-warning text-dark">Menipis (<?= $row['stock'] ?>)</span>
                        <?php else: ?>
                            <span class="badge bg-success">Aman (<?= $row['stock'] ?>)</span>
                        <?php endif; ?>
                    </td>
                    <td><?= $row['minimum_stock'] ?></td>
                    <td><?= htmlspecialchars($row['unit']) ?></td>
                    <td class="text-center">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>"><i class="bi bi-pencil"></i></button>
                        <?php if($_SESSION['role'] === 'Admin'): ?>
                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal<?= $row['id'] ?>"><i class="bi bi-trash"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>

                <!-- Modal Edit -->
                <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Edit Barang</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                <div class="mb-3">
                                    <label>Kode Barang (Tidak bisa diubah)</label>
                                    <input type="text" class="form-control bg-light" value="<?= htmlspecialchars($row['product_code']) ?>" readonly>
                                </div>
                                <div class="mb-3">
                                    <label>Nama Barang</label>
                                    <input type="text" class="form-control" name="product_name" value="<?= htmlspecialchars($row['product_name']) ?>" required>
                                </div>
                                <div class="mb-3">
                                    <label>Kategori</label>
                                    <input type="text" class="form-control" name="category" value="<?= htmlspecialchars($row['category']) ?>" required>
                                </div>
                                <div class="row">
                                    <div class="col-md-6 mb-3">
                                        <label>Batas Stok Minimum</label>
                                        <input type="number" class="form-control" name="minimum_stock" value="<?= $row['minimum_stock'] ?>" required>
                                    </div>
                                    <div class="col-md-6 mb-3">
                                        <label>Satuan</label>
                                        <input type="text" class="form-control" name="unit" value="<?= htmlspecialchars($row['unit']) ?>" required>
                                    </div>
                                </div>
                                <small class="text-danger">* Stok barang tidak dapat diubah di sini. Gunakan form Barang Masuk/Distribusi.</small>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="edit_product" class="btn btn-primary">Simpan Perubahan</button>
                            </div>
                        </form>
                    </div>
                </div>

                <!-- Modal Delete -->
                <div class="modal fade" id="deleteModal<?= $row['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Hapus Barang</h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                            </div>
                            <div class="modal-body">
                                <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                                <p>Apakah Anda yakin ingin menghapus barang <strong><?= htmlspecialchars($row['product_name']) ?></strong>?</p>
                                <p class="text-danger small"><i class="bi bi-exclamation-triangle"></i> Tindakan ini tidak dapat dibatalkan.</p>
                            </div>
                            <div class="modal-footer">
                                <button type="submit" name="delete_product" class="btn btn-danger">Ya, Hapus</button>
                            </div>
                        </form>
                    </div>
                </div>
                <?php endforeach; ?>
                <?php if(empty($products)): ?>
                <tr><td colspan="7" class="text-center text-muted py-4">Data barang tidak ditemukan.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Add -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Tambah Barang Baru</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label>Kode Barang (Unik)</label>
                    <input type="text" class="form-control" name="product_code" placeholder="Misal: BRG050" required>
                </div>
                <div class="mb-3">
                    <label>Nama Barang</label>
                    <input type="text" class="form-control" name="product_name" required>
                </div>
                <div class="mb-3">
                    <label>Kategori</label>
                    <input type="text" class="form-control" name="category" placeholder="Misal: Pakaian Pria" required>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label>Stok Minimum</label>
                        <input type="number" class="form-control" name="minimum_stock" value="10" required>
                    </div>
                    <div class="col-md-6 mb-3">
                        <label>Satuan</label>
                        <input type="text" class="form-control" name="unit" placeholder="Misal: Pcs" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="add_product" class="btn bg-navy text-white">Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<?php require '../includes/footer.php'; ?>