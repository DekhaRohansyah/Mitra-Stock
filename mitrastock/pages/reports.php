<?php
require '../config/database.php';
require '../includes/auth.php';

$jenis_laporan = $_GET['jenis'] ?? 'masuk';
$start_date = $_GET['start_date'] ?? date('Y-m-01');
$end_date = $_GET['end_date'] ?? date('Y-m-t');

$data = [];
$total_qty = 0;

if ($jenis_laporan == 'masuk') {
    $query = "SELECT st.transaction_date as tgl, st.transaction_code as kode, p.product_name as barang, s.supplier_name as pihak, st.quantity as qty 
              FROM stock_transactions st 
              JOIN products p ON st.product_id = p.id 
              JOIN suppliers s ON st.supplier_id = s.id 
              WHERE st.transaction_date BETWEEN ? AND ? ORDER BY st.transaction_date ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$start_date, $end_date]);
    $data = $stmt->fetchAll();
} else {
    $query = "SELECT d.distribution_date as tgl, d.distribution_code as kode, p.product_name as barang, c.customer_name as pihak, d.quantity as qty, d.status 
              FROM distributions d 
              JOIN products p ON d.product_id = p.id 
              JOIN customers c ON d.customer_id = c.id 
              WHERE d.distribution_date BETWEEN ? AND ? ORDER BY d.distribution_date ASC";
    $stmt = $pdo->prepare($query);
    $stmt->execute([$start_date, $end_date]);
    $data = $stmt->fetchAll();
}

foreach ($data as $row) {
    // Jika laporan distribusi dan dibatalkan, jangan hitung ke total mutasi valid (opsional)
    if(isset($row['status']) && $row['status'] == 'Dibatalkan') continue;
    $total_qty += $row['qty'];
}

require '../includes/header.php'; 
require '../includes/sidebar.php'; 
require '../includes/navbar.php';
?>

<style>
/* CSS khusus saat halaman di-print */
@media print {
    body * { visibility: hidden; }
    #printArea, #printArea * { visibility: visible; }
    #printArea { position: absolute; left: 0; top: 0; width: 100%; }
    .no-print { display: none !important; }
    .card { border: none !important; box-shadow: none !important; }
}
</style>

<div class="d-flex justify-content-between align-items-center mb-4 no-print">
    <div>
        <h4 class="fw-bold text-navy mb-0">Laporan Transaksi</h4>
        <p class="text-muted mb-0">Rekapitulasi pergerakan barang masuk dan distribusi.</p>
    </div>
    <button onclick="window.print()" class="btn btn-primary bg-navy border-0"><i class="bi bi-printer"></i> Cetak Laporan</button>
</div>

<!-- Form Filter -->
<div class="card card-stats p-4 mb-4 no-print">
    <form method="GET" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Jenis Laporan</label>
            <select name="jenis" class="form-select">
                <option value="masuk" <?= $jenis_laporan == 'masuk' ? 'selected' : '' ?>>Barang Masuk</option>
                <option value="distribusi" <?= $jenis_laporan == 'distribusi' ? 'selected' : '' ?>>Distribusi (Keluar)</option>
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label">Dari Tanggal</label>
            <input type="date" class="form-control" name="start_date" value="<?= $start_date ?>" required>
        </div>
        <div class="col-md-3">
            <label class="form-label">Sampai Tanggal</label>
            <input type="date" class="form-control" name="end_date" value="<?= $end_date ?>" required>
        </div>
        <div class="col-md-3">
            <button type="submit" class="btn btn-primary w-100 bg-navy"><i class="bi bi-search"></i> Tampilkan</button>
        </div>
    </form>
</div>

<!-- Area Cetak -->
<div class="card p-4" id="printArea">
    <div class="text-center mb-4 border-bottom pb-3">
        <h4 class="fw-bold text-navy text-uppercase">PT Mitra Distribusi Indonesia</h4>
        <h5>LAPORAN <?= $jenis_laporan == 'masuk' ? 'BARANG MASUK DARI SUPPLIER' : 'DISTRIBUSI KE PELANGGAN' ?></h5>
        <p class="mb-0">Periode: <?= date('d/m/Y', strtotime($start_date)) ?> s.d <?= date('d/m/Y', strtotime($end_date)) ?></p>
    </div>

    <div class="table-responsive">
        <table class="table table-bordered align-middle">
            <thead class="table-light text-center">
                <tr>
                    <th>No</th>
                    <th>Tanggal</th>
                    <th>Kode Transaksi</th>
                    <th>Nama Barang</th>
                    <th><?= $jenis_laporan == 'masuk' ? 'Supplier' : 'Pelanggan Tujuan' ?></th>
                    <?php if($jenis_laporan == 'distribusi'): ?><th>Status</th><?php endif; ?>
                    <th>Jumlah (Qty)</th>
                </tr>
            </thead>
            <tbody>
                <?php $no=1; foreach($data as $row): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td class="text-center"><?= date('d/m/Y', strtotime($row['tgl'])) ?></td>
                    <td class="text-center"><?= htmlspecialchars($row['kode']) ?></td>
                    <td><?= htmlspecialchars($row['barang']) ?></td>
                    <td><?= htmlspecialchars($row['pihak']) ?></td>
                    <?php if($jenis_laporan == 'distribusi'): ?>
                        <td class="text-center"><?= $row['status'] ?></td>
                    <?php endif; ?>
                    <td class="text-center fw-bold <?= ($jenis_laporan == 'distribusi' && $row['status'] == 'Dibatalkan') ? 'text-decoration-line-through text-muted' : '' ?>">
                        <?= $row['qty'] ?>
                    </td>
                </tr>
                <?php endforeach; if(empty($data)): ?>
                <tr><td colspan="<?= $jenis_laporan == 'distribusi' ? '7' : '6' ?>" class="text-center py-3">Tidak ada data transaksi pada periode ini.</td></tr>
                <?php endif; ?>
            </tbody>
            <tfoot>
                <tr class="fw-bold bg-light">
                    <td colspan="<?= $jenis_laporan == 'distribusi' ? '6' : '5' ?>" class="text-end">Total Kuantitas Valid:</td>
                    <td class="text-center fs-5 text-navy"><?= number_format($total_qty) ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
    
    <div class="row mt-5 pt-3">
        <div class="col-8"></div>
        <div class="col-4 text-center">
            <p>Tangerang, <?= date('d F Y') ?></p>
            <br><br><br>
            <p class="fw-bold text-decoration-underline mb-0"><?= $_SESSION['name'] ?></p>
            <p>Admin / Petugas Laporan</p>
        </div>
    </div>
</div>

<?php require '../includes/footer.php'; ?>