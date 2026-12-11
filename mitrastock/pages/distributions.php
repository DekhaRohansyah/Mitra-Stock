<?php
require '../config/database.php';
require '../includes/auth.php';

$msg = ''; $msg_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // PROSES TAMBAH DISTRIBUSI (MENGURANGI STOK)
    if (isset($_POST['add_distribution'])) {
        $product_id = $_POST['product_id'];
        $customer_id = $_POST['customer_id'];
        $quantity = (int)$_POST['quantity'];
        $dist_date = $_POST['distribution_date'];
        $destination = trim($_POST['destination']);
        $description = trim($_POST['description']);
        $user_id = $_SESSION['user_id'];
        $dist_code = 'DIST-' . date('YmdHis') . rand(10, 99);

        try {
            $pdo->beginTransaction();

            // Kunci baris produk ini sementara waktu (Row Locking - mencegah race condition)
            $stmtCheck = $pdo->prepare("SELECT stock FROM products WHERE id = ? FOR UPDATE");
            $stmtCheck->execute([$product_id]);
            $current_stock = $stmtCheck->fetchColumn();

            if ($quantity > $current_stock) {
                throw new Exception("Stok tidak mencukupi! Sisa stok saat ini: " . $current_stock);
            }

            // Simpan Transaksi
            $stmtInsert = $pdo->prepare("INSERT INTO distributions (distribution_code, product_id, customer_id, quantity, destination, distribution_date, description, created_by, stock_deducted) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)");
            $stmtInsert->execute([$dist_code, $product_id, $customer_id, $quantity, $destination, $dist_date, $description, $user_id]);

            // Kurangi Stok
            $stmtUpdate = $pdo->prepare("UPDATE products SET stock = stock - ? WHERE id = ?");
            $stmtUpdate->execute([$quantity, $product_id]);

            $pdo->commit();
            $msg = "Distribusi berhasil dicatat! Stok otomatis dikurangi."; $msg_type = "success";
        } catch(Exception $e) {
            $pdo->rollBack();
            $msg = "Gagal: " . $e->getMessage(); $msg_type = "danger";
        }
    } 
    // PROSES UPDATE STATUS PENGIRIMAN
    elseif (isset($_POST['update_status'])) {
        $id = $_POST['distribution_id'];
        $status = $_POST['status'];
        
        $stmt = $pdo->prepare("UPDATE distributions SET status = ? WHERE id = ? AND status != 'Dibatalkan'");
        $stmt->execute([$status, $id]);
        $msg = "Status pengiriman berhasil diperbarui."; $msg_type = "success";
    }
    // PROSES PEMBATALAN OLEH ADMIN (PENGEMBALIAN STOK AMAN)
    elseif (isset($_POST['cancel_distribution'])) {
        requireAdmin(); // Validasi backend khusus admin
        $id = $_POST['distribution_id'];

        try {
            $pdo->beginTransaction();

            // Cek apakah belum dibatalkan dan stok pernah dikurangi
            $stmtCheck = $pdo->prepare("SELECT product_id, quantity, stock_deducted FROM distributions WHERE id = ? FOR UPDATE");
            $stmtCheck->execute([$id]);
            $dist = $stmtCheck->fetch();

            if ($dist && $dist['stock_deducted'] == 1) {
                // Kembalikan Stok
                $stmtReturn = $pdo->prepare("UPDATE products SET stock = stock + ? WHERE id = ?");
                $stmtReturn->execute([$dist['quantity'], $dist['product_id']]);

                // Update Status & Tandai stok sudah dikembalikan (mencegah double return)
                $stmtCancel = $pdo->prepare("UPDATE distributions SET status = 'Dibatalkan', stock_deducted = 0 WHERE id = ?");
                $stmtCancel->execute([$id]);

                $pdo->commit();
                $msg = "Transaksi dibatalkan! Stok sejumlah " . $dist['quantity'] . " berhasil dikembalikan ke gudang."; $msg_type = "success";
            } else {
                throw new Exception("Transaksi sudah dibatalkan sebelumnya.");
            }
        } catch(Exception $e) {
            $pdo->rollBack();
            $msg = "Gagal membatalkan: " . $e->getMessage(); $msg_type = "danger";
        }
    }
}

// Master Data
$products = $pdo->query("SELECT id, product_code, product_name, stock FROM products WHERE stock > 0 ORDER BY product_name ASC")->fetchAll();
$customers = $pdo->query("SELECT id, customer_code, customer_name, address FROM customers ORDER BY customer_name ASC")->fetchAll();

// Riwayat Distribusi
$search = $_GET['search'] ?? '';
$query = "SELECT d.*, p.product_name, c.customer_name 
          FROM distributions d 
          JOIN products p ON d.product_id = p.id 
          JOIN customers c ON d.customer_id = c.id 
          WHERE p.product_name LIKE ? OR d.distribution_code LIKE ? OR c.customer_name LIKE ?
          ORDER BY d.id DESC";
$stmtData = $pdo->prepare($query);
$stmtData->execute(["%$search%", "%$search%", "%$search%"]);
$distributions = $stmtData->fetchAll();

require '../includes/header.php'; require '../includes/sidebar.php'; require '../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-0">Distribusi Barang</h4>
        <p class="text-muted mb-0">Keluarkan barang dari gudang ke pelanggan.</p>
    </div>
    <button class="btn bg-navy text-white" data-bs-toggle="modal" data-bs-target="#addModal"><i class="bi bi-send"></i> Catat Distribusi</button>
</div>

<?php if($msg): ?>
<div class="alert alert-<?= $msg_type ?> alert-dismissible fade show"><?= $msg ?> <button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>
<?php endif; ?>

<div class="card card-stats p-4">
    <div class="row mb-3">
        <div class="col-md-4">
            <form method="GET"><div class="input-group">
                <input type="text" class="form-control" name="search" placeholder="Cari kode, barang, atau tujuan..." value="<?= htmlspecialchars($search) ?>">
                <button class="btn btn-outline-secondary" type="submit"><i class="bi bi-search"></i></button>
            </div></form>
        </div>
    </div>
    
    <div class="table-responsive">
        <table class="table table-hover align-middle">
            <thead class="table-light text-navy">
                <tr><th>Tgl</th><th>Kode Transaksi</th><th>Barang</th><th>Tujuan</th><th>Qty</th><th>Status</th><th class="text-center">Aksi</th></tr>
            </thead>
            <tbody>
                <?php foreach($distributions as $row): ?>
                <tr>
                    <td><?= date('d/m/Y', strtotime($row['distribution_date'])) ?></td>
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($row['distribution_code']) ?></span></td>
                    <td class="fw-semibold"><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><?= htmlspecialchars($row['customer_name']) ?></td>
                    <td><span class="badge bg-danger text-white px-2 py-1">- <?= $row['quantity'] ?></span></td>
                    <td>
                        <?php 
                        $btnClass = 'secondary';
                        if($row['status'] == 'Diproses') $btnClass = 'warning text-dark';
                        if($row['status'] == 'Dikirim') $btnClass = 'primary';
                        if($row['status'] == 'Selesai') $btnClass = 'success';
                        if($row['status'] == 'Dibatalkan') $btnClass = 'dark';
                        ?>
                        <span class="badge bg-<?= $btnClass ?>"><?= $row['status'] ?></span>
                    </td>
                    <td class="text-center">
                        <?php if($row['status'] != 'Dibatalkan'): ?>
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#statusModal<?= $row['id'] ?>"><i class="bi bi-truck"></i> Status</button>
                            <?php if($_SESSION['role'] === 'Admin'): ?>
                                <button class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#cancelModal<?= $row['id'] ?>"><i class="bi bi-x-circle"></i> Batal</button>
                            <?php endif; ?>
                        <?php else: ?>
                            <span class="text-muted small">Transaksi Dibatalkan</span>
                        <?php endif; ?>
                    </td>
                </tr>

                <!-- Modal Update Status -->
                <div class="modal fade" id="statusModal<?= $row['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content">
                            <div class="modal-header"><h5 class="modal-title">Update Status Pengiriman</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <input type="hidden" name="distribution_id" value="<?= $row['id'] ?>">
                                <div class="mb-3">
                                    <label>Status Saat Ini</label>
                                    <select name="status" class="form-select">
                                        <option value="Diproses" <?= $row['status']=='Diproses'?'selected':'' ?>>Diproses</option>
                                        <option value="Dikirim" <?= $row['status']=='Dikirim'?'selected':'' ?>>Dikirim</option>
                                        <option value="Selesai" <?= $row['status']=='Selesai'?'selected':'' ?>>Selesai</option>
                                    </select>
                                </div>
                                <small class="text-muted">*Perubahan status tidak memengaruhi stok fisik barang.</small>
                            </div>
                            <div class="modal-footer"><button type="submit" name="update_status" class="btn btn-primary">Simpan Perubahan</button></div>
                        </form>
                    </div>
                </div>

                <!-- Modal Cancel (Admin Only) -->
                <?php if($_SESSION['role'] === 'Admin'): ?>
                <div class="modal fade" id="cancelModal<?= $row['id'] ?>" tabindex="-1">
                    <div class="modal-dialog">
                        <form method="POST" class="modal-content border-danger">
                            <div class="modal-header bg-danger text-white"><h5 class="modal-title"><i class="bi bi-exclamation-triangle"></i> Batalkan Distribusi</h5><button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button></div>
                            <div class="modal-body">
                                <input type="hidden" name="distribution_id" value="<?= $row['id'] ?>">
                                <p>Anda yakin ingin membatalkan distribusi <strong><?= htmlspecialchars($row['distribution_code']) ?></strong>?</p>
                                <div class="alert alert-warning py-2 mb-0">Stok sejumlah <strong><?= $row['quantity'] ?></strong> akan otomatis dikembalikan ke gudang (Barang: <?= htmlspecialchars($row['product_name']) ?>).</div>
                            </div>
                            <div class="modal-footer"><button type="submit" name="cancel_distribution" class="btn btn-danger">Batalkan & Kembalikan Stok</button></div>
                        </form>
                    </div>
                </div>
                <?php endif; ?>
                <?php endforeach; if(empty($distributions)): ?><tr><td colspan="7" class="text-center text-muted">Belum ada riwayat distribusi.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal Add -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="POST" class="modal-content">
            <div class="modal-header"><h5 class="modal-title">Catat Distribusi Barang</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label>Pilih Barang (Hanya yang memiliki stok)</label>
                    <select name="product_id" class="form-select" required>
                        <option value="">-- Pilih Barang --</option>
                        <?php foreach($products as $p): ?>
                        <option value="<?= $p['id'] ?>"><?= htmlspecialchars($p['product_name']) ?> (Sisa Stok: <?= $p['stock'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label>Pilih Pelanggan / Tujuan</label>
                    <select name="customer_id" id="customerSelect" class="form-select" required onchange="setAddress()">
                        <option value="" data-address="">-- Pilih Pelanggan --</option>
                        <?php foreach($customers as $c): ?>
                        <option value="<?= $c['id'] ?>" data-address="<?= htmlspecialchars($c['address']) ?>"><?= htmlspecialchars($c['customer_code'] . ' - ' . $c['customer_name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-3"><label>Jumlah Barang</label><input type="number" class="form-control" name="quantity" min="1" required></div>
                    <div class="col-md-6 mb-3"><label>Tanggal Kirim</label><input type="date" class="form-control" name="distribution_date" value="<?= date('Y-m-d') ?>" required></div>
                </div>
                <div class="mb-3"><label>Alamat Tujuan</label><textarea class="form-control" name="destination" id="destination" rows="2" required></textarea></div>
                <div class="mb-3"><label>Keterangan Tambahan</label><textarea class="form-control" name="description" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" name="add_distribution" class="btn bg-navy text-white">Simpan & Kurangi Stok</button></div>
        </form>
    </div>
</div>

<script>
function setAddress() {
    var select = document.getElementById('customerSelect');
    var address = select.options[select.selectedIndex].getAttribute('data-address');
    document.getElementById('destination').value = address;
}
</script>

<?php require '../includes/footer.php'; ?>