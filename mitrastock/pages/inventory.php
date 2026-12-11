<?php
require '../config/database.php';
require '../includes/auth.php';

$search = $_GET['search'] ?? '';
$status_filter = $_GET['status'] ?? 'all';

$whereClause = "WHERE (product_name LIKE :search OR product_code LIKE :search)";
if ($status_filter == 'aman') {
    $whereClause .= " AND stock > minimum_stock";
} elseif ($status_filter == 'menipis') {
    $whereClause .= " AND stock > 0 AND stock <= minimum_stock";
} elseif ($status_filter == 'habis') {
    $whereClause .= " AND stock = 0";
}

$query = "SELECT * FROM products $whereClause ORDER BY product_name ASC";
$stmt = $pdo->prepare($query);
$stmt->execute(['search' => "%$search%"]);
$inventory = $stmt->fetchAll();

require '../includes/header.php'; require '../includes/sidebar.php'; require '../includes/navbar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-0">Monitoring Persediaan</h4>
        <p class="text-muted mb-0">Pantau ketersediaan fisik stok barang secara real-time.</p>
    </div>
</div>

<div class="card card-stats p-4">
    <form method="GET" class="row g-3 mb-4">
        <div class="col-md-5">
            <input type="text" class="form-control" name="search" placeholder="Cari nama atau kode barang..." value="<?= htmlspecialchars($search) ?>">
        </div>
        <div class="col-md-4">
            <select name="status" class="form-select">
                <option value="all" <?= $status_filter=='all'?'selected':'' ?>>Semua Status Stok</option>
                <option value="aman" <?= $status_filter=='aman'?'selected':'' ?>>🟢 Aman (Stok > Batas Minimum)</option>
                <option value="menipis" <?= $status_filter=='menipis'?'selected':'' ?>>🟡 Menipis (Stok <= Batas Minimum)</option>
                <option value="habis" <?= $status_filter=='habis'?'selected':'' ?>>🔴 Habis (Stok = 0)</option>
            </select>
        </div>
        <div class="col-md-2">
            <button class="btn bg-navy text-white w-100" type="submit"><i class="bi bi-funnel"></i> Filter</button>
        </div>
    </form>
    
    <div class="table-responsive">
        <table class="table table-hover align-middle table-bordered">
            <thead class="table-light text-navy text-center">
                <tr>
                    <th>Kode</th>
                    <th class="text-start">Nama Barang</th>
                    <th>Kategori</th>
                    <th>Stok Tersedia</th>
                    <th>Batas Minimum</th>
                    <th>Satuan</th>
                    <th>Status Persediaan</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($inventory as $row): ?>
                <tr class="text-center">
                    <td><span class="badge bg-secondary"><?= htmlspecialchars($row['product_code']) ?></span></td>
                    <td class="fw-semibold text-start"><?= htmlspecialchars($row['product_name']) ?></td>
                    <td><?= htmlspecialchars($row['category']) ?></td>
                    <td class="fs-5 fw-bold"><?= $row['stock'] ?></td>
                    <td><?= $row['minimum_stock'] ?></td>
                    <td><?= htmlspecialchars($row['unit']) ?></td>
                    <td>
                        <?php if($row['stock'] == 0): ?>
                            <span class="badge bg-danger p-2 px-3 w-100"><i class="bi bi-x-circle"></i> Habis</span>
                        <?php elseif($row['stock'] <= $row['minimum_stock']): ?>
                            <span class="badge bg-warning text-dark p-2 px-3 w-100"><i class="bi bi-exclamation-triangle"></i> Menipis</span>
                        <?php else: ?>
                            <span class="badge bg-success p-2 px-3 w-100"><i class="bi bi-check-circle"></i> Aman</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; if(empty($inventory)): ?><tr><td colspan="7" class="text-center text-muted py-4">Data persediaan tidak ditemukan berdasarkan filter tersebut.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require '../includes/footer.php'; ?>