<?php
require_once 'koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Get today's date
 $today = date('Y-m-d');

// Get today's sales
 $stmt = $conn->prepare("SELECT COUNT(*) as total_sales, SUM(total_amount) as total_revenue FROM sales WHERE DATE(created_at) = ?");
 $stmt->bind_param("s", $today);
 $stmt->execute();
 $today_sales = $stmt->get_result()->fetch_assoc();

// Get low stock products
 $low_stock_threshold = 10;
 $stmt = $conn->prepare("SELECT COUNT(*) as low_stock_count FROM products WHERE stok <= ?");
 $stmt->bind_param("i", $low_stock_threshold);
 $stmt->execute();
 $low_stock = $stmt->get_result()->fetch_assoc();

// Get recent sales
 $stmt = $conn->prepare("SELECT s.invoice_no, c.nama as customer_nama, s.total_amount, s.created_at 
                        FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.id 
                        ORDER BY s.created_at DESC LIMIT 5");
 $stmt->execute();
 $recent_sales = $stmt->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .sidebar {
            min-height: 100vh;
            background-color: #212529;
        }
        .sidebar .nav-link {
            color: #adb5bd;
        }
        .sidebar .nav-link:hover,
        .sidebar .nav-link.active {
            color: white;
            background-color: #0d6efd;
        }
        .stat-card {
            border-left: 4px solid;
            transition: transform 0.3s;
        }
        .stat-card:hover {
            transform: translateY(-5px);
        }
        .stat-card.sales {
            border-left-color: #0d6efd;
        }
        .stat-card.revenue {
            border-left-color: #198754;
        }
        .stat-card.low-stock {
            border-left-color: #dc3545;
        }
        .content {
            padding: 20px;
        }
    </style>
</head>
<body>
    <div class="container-fluid">
        <div class="row">
            <!-- Sidebar -->
            <nav class="col-md-3 col-lg-2 d-md-block sidebar collapse">
                <div class="position-sticky pt-3">
                    <div class="text-center text-white mb-4">
                        <h4>Admin Panel</h4>
                        <p class="mb-0">Selamat datang, <?php echo $_SESSION['admin_name']; ?></p>
                    </div>
                    <ul class="nav flex-column">
                        <li class="nav-item">
                            <a class="nav-link active" href="admin_dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="products.php">
                                <i class="bi bi-box-seam me-2"></i> Produk
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="pos.php">
                                <i class="bi bi-cart-plus me-2"></i> Kasir
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="sales_list.php">
                                <i class="bi bi-receipt me-2"></i> Daftar Penjualan
                            </a>
                        </li>
                        <li class="nav-item mt-auto">
                            <a class="nav-link" href="logout.php">
                                <i class="bi bi-box-arrow-right me-2"></i> Logout
                            </a>
                        </li>
                    </ul>
                </div>
            </nav>

            <!-- Main content -->
            <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 content">
                <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                    <h1 class="h2">Dashboard</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <div class="btn-group me-2">
                            <a href="index.php" class="btn btn-sm btn-outline-secondary">Lihat Toko</a>
                        </div>
                    </div>
                </div>

                <!-- Stats Cards -->
                <div class="row mb-4">
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card sales">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title">Penjualan Hari Ini</h5>
                                        <h2 class="mb-0"><?php echo $today_sales['total_sales'] ?? 0; ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-cart-check fs-1 text-primary"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card revenue">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title">Pendapatan Hari Ini</h5>
                                        <h2 class="mb-0">Rp <?php echo number_format($today_sales['total_revenue'] ?? 0, 0, ',', '.'); ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-cash-stack fs-1 text-success"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="col-md-4 mb-3">
                        <div class="card stat-card low-stock">
                            <div class="card-body">
                                <div class="d-flex justify-content-between">
                                    <div>
                                        <h5 class="card-title">Stok Menipis</h5>
                                        <h2 class="mb-0"><?php echo $low_stock['low_stock_count'] ?? 0; ?></h2>
                                    </div>
                                    <div class="align-self-center">
                                        <i class="bi bi-exclamation-triangle fs-1 text-danger"></i>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Sales -->
                <div class="card">
                    <div class="card-header d-flex justify-content-between align-items-center">
                        <h5 class="mb-0">Penjualan Terbaru</h5>
                        <a href="sales_list.php" class="btn btn-sm btn-primary">Lihat Semua</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-hover">
                                <thead>
                                    <tr>
                                        <th>Invoice</th>
                                        <th>Pelanggan</th>
                                        <th>Total</th>
                                        <th>Tanggal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if ($recent_sales->num_rows > 0): ?>
                                        <?php while ($sale = $recent_sales->fetch_assoc()): ?>
                                            <tr>
                                                <td><?php echo $sale['invoice_no']; ?></td>
                                                <td><?php echo $sale['customer_nama'] ?? 'Umum'; ?></td>
                                                <td>Rp <?php echo number_format($sale['total_amount'], 0, ',', '.'); ?></td>
                                                <td><?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></td>
                                            </tr>
                                        <?php endwhile; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="4" class="text-center">Belum ada transaksi hari ini</td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>