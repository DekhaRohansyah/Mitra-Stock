<?php
require '../config/database.php';
require '../includes/auth.php';

$msg = ''; $msg_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_stock_in'])) {
    $product_id = $_POST['product_id'];
    $supplier_id = $_POST['supplier_id'];
    $quantity = (int)$_POST['quantity'];
    $transaction_date = $_POST['transaction_date'];
    $description = trim($_POST['description']);
    $user_id = $_SESSION['user_id'];
    $transaction_code = 'TRX-IN-' . date('YmdHis') . rand(10, 99);

    try {
        // Mulai Database Transaction
        $pdo->beginTransaction();

        // 1. Simpan data transaksi barang masuk
        $stmt = $pdo->prepare("INSERT INTO stock_transactions (transaction_code, product_id, supplier_id, quantity, transaction_date, description, created_by) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$transaction_code, $product_id, $supplier_id, $quantity, $transaction_date, $description, $user_id]);

        // 2. Tambahkan stok barang di tabel products
        $stmtStock = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
        $stmtStock->execute([$quantity, $product_id]);

        // Jika semua berhasil, eksekusi permanen (Commit)
        $pdo->commit();
        $msg = "Transaksi Barang Masuk berhasil! Stok telah ditambahkan.";
        $msg_type = "success";
    } catch(Exception $e) {
        // Jika ada yang gagal, kembalikan semua perubahan (Rollback)
        $pdo->rollBack();
        $msg = "Gagal memproses transaksi: " . $e->getMessage();
        $msg_type = "danger";
    }
}

// Mengambil master data untuk opsi dropdown form
$products = $pdo->query("SELECT id, product_code, product_name FROM products ORDER BY product_name ASC")->fetchAll();
$suppliers = $pdo->query("SELECT id, supplier_code, supplier_name FROM suppliers ORDER BY supplier_name ASC")->fetchAll();

// Mengambil riwayat transaksi
$search = $_GET['search'] ?? '';
$query = "SELECT st.*, p.product_code, p.product_name, s.supplier_name, u.name as admin_name 
          FROM stock_transactions st 
          JOIN products p ON st.product_id = p.id 
          JOIN suppliers s ON st.supplier_id = s.id 
          JOIN users u ON st.created_by = u.id 
          WHERE p.product_name LIKE ? OR st.transaction_code LIKE ? 
          ORDER BY st.id DESC";
$stmtData = $pdo->prepare($query);
$stmtData->execute(["%$search%", "%$search%"]);
$transactions = $stmtData->fetchAll();

require '../includes/header.php'; require '../includes/sidebar.php'; require '../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-0">Transaksi Barang Masuk</h4>
        <p class="text-muted mb-0">Catat penerimaan barang dari supplier.</p>
    </div>
    <button class="btn bg-navy text-white" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-plus-circle"></i> Catat Barang Masuk</button>
</div>

<?php if($msg): ?>
<div class="alert alert-<?= $msg_type ?> alert-dismissible fade show"><?= $msg ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card card-stats p-4">
    <div class="row mb-3">
        <div class="col-md-4">
            <form method="GET"><div class="input-group">
                <input type="text" class="form-control" name="search" placeholder="Cari kode transaksi atau nama barang..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            </div></form>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light text-navy">
                <tr><th>Tgl Transaksi</th><th>Kode Transaksi</th><th>Barang</th><th>Supplier</th><th>Jumlah</th><th>Pencatat</th></tr>
            </thead>
            <tbody>
                <?php foreach($transactions as $row): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($row['transaction_date'])) ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($row['transaction_code']) ?></span></td>
                    <td class="fw-semibold"><?= htmlspecialchars($row['product_code'] . ' - ' . $row['product_name']) ?></td>
                    <td><?= htmlspecialchars($row['supplier_name']) ?></td>
                    <td><span class="badge bg-success text-white px-2 py-1">+ <?= $row['quantity'] ?></span></td>
                    <td><small><?= htmlspecialchars($row['admin_name']) ?></small></td>
                </tr>
                <?php endforeach; if(empty($transactions)): ?><tr><td colspan="6" class="text-center text-muted">Belum ada transaksi barang masuk.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Add -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Catat Barang Masuk</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label>Pilih Barang</label>
                    <select name="product_id" class="form-select" required>
                        <option value="">-- Pilih Barang --</option>
                        <?php foreach($products as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['product_code'] . ' - ' . $p['product_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Pilih Supplier</label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">-- Pilih Supplier --</option>
                        <?php foreach($suppliers as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['supplier_code'] . ' - ' . $s['supplier_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label>Jumlah Barang</label><input type="number" class="form-control" name="quantity" min="1" required></div>
                    <div class="col-md-6 mb-3"><label>Tanggal Transaksi</label><input type="date" class="form-control" name="transaction_date" value="<?= date('Y-m-d') ?>" required></div>
                </div>
                <div class="mb-3"><label>Keterangan Tambahan</label><textarea class="form-control" name="description" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" name="add_stock_in" class="btn bg-navy text-white">Simpan & Tambah Stok</button></div>
        </form>
    </div>
</div>

<?php require '../includes/footer.php'; ?>