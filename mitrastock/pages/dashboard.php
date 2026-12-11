<?php
require '../config/database.php';
require '../includes/auth.php';

// Menghitung Metrik Dashboard
$total_products = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$total_suppliers = $pdo->query("SELECT COUNT(*) FROM suppliers")->fetchColumn();
$total_customers = $pdo->query("SELECT COUNT(*) FROM customers")->fetchColumn();
$total_stock = $pdo->query("SELECT SUM(stock) FROM products")->fetchColumn();

// Menghitung status stok menipis/habis
$low_stock = $pdo->query("SELECT COUNT(*) FROM products WHERE stock <= minimum_stock")->fetchColumn();

// Data untuk Chart (6 Bulan Terakhir - Dummy Logic Query)
// Untuk produksi nyata, gunakan GROUP BY MONTH()
$chart_months = "['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun']";
$chart_masuk = "[120, 150, 180, 130, 210, 190]"; // Bisa diganti query dinamis
$chart_keluar = "[90, 110, 160, 150, 180, 200]";

require '../includes/header.php';
require '../includes/sidebar.php';
require '../includes/navbar.php';
?>

<div class="mb-4">
    <h3 class="fw-bold text-navy">Kelola Persediaan, Pantau Distribusi, Kendalikan Bisnis.</h3>
    <p class="text-muted">MitraStock membantu PT Mitra Distribusi Indonesia memantau ketersediaan barang dan mengelola proses distribusi secara lebih mudah, terstruktur, dan efisien.</p>
</div>

<div class="row g-4 mb-4">
    <!-- Card Total Barang -->
    <div class="col-md-3">
        <div class="card card-stats p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box" style="background-color: var(--accent-blue);">
                    <i class="bi bi-box"></i>
                </div>
                <div class="ms-3">
                    <p class="mb-0 text-muted small">Total Jenis Barang</p>
                    <h4 class="mb-0 fw-bold"><?= number_format($total_products); ?></h4>
                </div>
            </div>
        </div>
    </div>
    <!-- Card Total Stok Fisik -->
    <div class="col-md-3">
        <div class="card card-stats p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box" style="background-color: var(--success);">
                    <i class="bi bi-layers"></i>
                </div>
                <div class="ms-3">
                    <p class="mb-0 text-muted small">Total Fisik Barang</p>
                    <h4 class="mb-0 fw-bold"><?= number_format($total_stock ?? 0); ?></h4>
                </div>
            </div>
        </div>
    </div>
    <!-- Card Stok Menipis -->
    <div class="col-md-3">
        <div class="card card-stats p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box" style="background-color: var(--danger);">
                    <i class="bi bi-exclamation-triangle"></i>
                </div>
                <div class="ms-3">
                    <p class="mb-0 text-muted small">Stok Menipis/Habis</p>
                    <h4 class="mb-0 fw-bold"><?= number_format($low_stock); ?></h4>
                </div>
            </div>
        </div>
    </div>
    <!-- Card Pelanggan -->
    <div class="col-md-3">
        <div class="card card-stats p-3">
            <div class="d-flex align-items-center">
                <div class="icon-box" style="background-color: var(--warning);">
                    <i class="bi bi-people"></i>
                </div>
                <div class="ms-3">
                    <p class="mb-0 text-muted small">Total Pelanggan</p>
                    <h4 class="mb-0 fw-bold"><?= number_format($total_customers); ?></h4>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Chart Section -->
    <div class="col-md-8 mb-4">
        <div class="card card-stats h-100 p-3">
            <h5 class="fw-bold mb-3">Statistik Barang Masuk & Distribusi</h5>
            <canvas id="stockChart" height="100"></canvas>
        </div>
    </div>

    <!-- Tim Pengembang -->
    <div class="col-md-4 mb-4">
        <div class="card card-stats h-100 p-3">
            <h5 class="fw-bold mb-3"><i class="bi bi-code-slash text-navy"></i> Tim Pengembang Sistem</h5>
            <ul class="list-group list-group-flush">
                <li class="list-group-item d-flex align-items-center">
                    <div class="rounded-circle bg-navy text-white d-flex justify-content-center align-items-center me-3" style="width:35px; height:35px;">AS</div>
                    Aprima Sunjani
                </li>
                <li class="list-group-item d-flex align-items-center">
                    <div class="rounded-circle bg-navy text-white d-flex justify-content-center align-items-center me-3" style="width:35px; height:35px;">DR</div>
                    Dekha Rohansyah
                </li>
                <li class="list-group-item d-flex align-items-center">
                    <div class="rounded-circle bg-navy text-white d-flex justify-content-center align-items-center me-3" style="width:35px; height:35px;">MB</div>
                    Muhammad Bintang Firansyah
                </li>
                <li class="list-group-item d-flex align-items-center">
                    <div class="rounded-circle bg-navy text-white d-flex justify-content-center align-items-center me-3" style="width:35px; height:35px;">RI</div>
                    Ridho Ikhsan
                </li>
            </ul>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const ctx = document.getElementById('stockChart').getContext('2d');
    new Chart(ctx, {
        type: 'bar',
        data: {
            labels: <?= $chart_months; ?>,
            datasets: [
                {
                    label: 'Barang Masuk',
                    data: <?= $chart_masuk; ?>,
                    backgroundColor: '#3978C5',
                    borderRadius: 5
                },
                {
                    label: 'Distribusi Keluar',
                    data: <?= $chart_keluar; ?>,
                    backgroundColor: '#21966B',
                    borderRadius: 5
                }
            ]
        },
        options: {
            responsive: true,
            plugins: { legend: { position: 'top' } },
            scales: { y: { beginAtZero: true } }
        }
    });
});
</script>

<?php require '../includes/footer.php'; ?>