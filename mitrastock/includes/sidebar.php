<!-- Sidebar -->
        <nav id="sidebar">
            <div class="sidebar-header d-flex align-items-center">
                <i class="bi bi-box-seam fs-3 me-2"></i>
                <h4 class="mb-0 fw-bold">MitraStock</h4>
            </div>
            <ul class="list-unstyled components">
                <li class="active">
                    <a href="dashboard.php"><i class="bi bi-grid-1x2"></i> Dashboard</a>
                </li>
                <li class="px-3 mt-3 mb-1 text-uppercase text-muted" style="font-size:0.8rem;">Data Master</li>
                <li><a href="products.php"><i class="bi bi-box"></i> Data Barang</a></li>
                <li><a href="suppliers.php"><i class="bi bi-truck"></i> Data Supplier</a></li>
                <li><a href="customers.php"><i class="bi bi-people"></i> Data Pelanggan</a></li>
                
                <li class="px-3 mt-3 mb-1 text-uppercase text-muted" style="font-size:0.8rem;">Transaksi</li>
                <li><a href="stock-in.php"><i class="bi bi-box-arrow-in-right"></i> Barang Masuk</a></li>
                <li><a href="distributions.php"><i class="bi bi-send"></i> Distribusi (Keluar)</a></li>
                <li><a href="inventory.php"><i class="bi bi-clipboard-data"></i> Monitoring Persediaan</a></li>
                
                <li class="px-3 mt-3 mb-1 text-uppercase text-muted" style="font-size:0.8rem;">Laporan & Sistem</li>
                <li><a href="reports.php"><i class="bi bi-file-earmark-bar-graph"></i> Laporan</a></li>
                <?php if($_SESSION['role'] == 'Admin'): ?>
                <li><a href="users.php"><i class="bi bi-person-gear"></i> Manajemen User</a></li>
                <?php endif; ?>
            </ul>
        </nav>
        <!-- Page Content Wrapper -->
        <div id="content" class="bg-light">