<?php
require_once 'koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Get products for autocomplete
 $products = [];
 $result = $conn->query("SELECT id, sku, nama, harga_jual, stok FROM products WHERE stok > 0 ORDER BY nama");
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Get customers
 $customers = [];
 $result = $conn->query("SELECT id, nama FROM customers ORDER BY nama");
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $customers[] = $row;
    }
}

// Get cart from session or create new
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Handle add to cart
if (isset($_POST['add_to_cart']) && isset($_POST['product_id']) && isset($_POST['quantity'])) {
    $product_id = $_POST['product_id'];
    $quantity = (int)$_POST['quantity'];
    
    // Get product details
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $product = $result->fetch_assoc();
        
        // Check if product already in cart
        $found = false;
        foreach ($_SESSION['cart'] as &$item) {
            if ($item['id'] == $product_id) {
                // Check if stock allows adding more
                if (($item['quantity'] + $quantity) <= $product['stok']) {
                    $item['quantity'] += $quantity;
                    $item['subtotal'] = $item['quantity'] * $item['price'];
                    $found = true;
                    break;
                } else {
                    $_SESSION['error'] = "Stok tidak mencukupi!";
                }
            }
        }
        
        // If not found, add new item
        if (!$found && $quantity <= $product['stok']) {
            $_SESSION['cart'][] = [
                'id' => $product['id'],
                'sku' => $product['sku'],
                'name' => $product['nama'],
                'price' => $product['harga_jual'],
                'quantity' => $quantity,
                'subtotal' => $quantity * $product['harga_jual']
            ];
        }
    }
    
    header('Location: pos.php');
    exit();
}

// Handle remove from cart
if (isset($_GET['remove']) && isset($_SESSION['cart'][$_GET['remove']])) {
    unset($_SESSION['cart'][$_GET['remove']]);
    
    // Reindex array
    $_SESSION['cart'] = array_values($_SESSION['cart']);
    
    header('Location: pos.php');
    exit();
}

// Handle clear cart
if (isset($_POST['clear_cart'])) {
    $_SESSION['cart'] = [];
    header('Location: pos.php');
    exit();
}

// Handle update quantity
if (isset($_POST['update_quantity']) && isset($_POST['item_index']) && isset($_POST['quantity'])) {
    $item_index = (int)$_POST['item_index'];
    $quantity = (int)$_POST['quantity'];
    
    if (isset($_SESSION['cart'][$item_index])) {
        $product_id = $_SESSION['cart'][$item_index]['id'];
        
        // Get product stock
        $stmt = $conn->prepare("SELECT stok FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        
        if ($quantity <= $product['stok']) {
            $_SESSION['cart'][$item_index]['quantity'] = $quantity;
            $_SESSION['cart'][$item_index]['subtotal'] = $quantity * $_SESSION['cart'][$item_index]['price'];
        } else {
            $_SESSION['error'] = "Stok tidak mencukupi!";
        }
    }
    
    header('Location: pos.php');
    exit();
}

// Calculate total
 $total = 0;
foreach ($_SESSION['cart'] as $item) {
    $total += $item['subtotal'];
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Point of Sale (POS)</title>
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
        .content {
            padding: 20px;
        }
        .product-suggestion {
            cursor: pointer;
        }
        .product-suggestion:hover {
            background-color: #f8f9fa;
        }
        .cart-item {
            border-bottom: 1px solid #eee;
            padding: 10px 0;
        }
        .cart-item:last-child {
            border-bottom: none;
        }
        .receipt {
            font-family: monospace;
            background-color: #f8f9fa;
            padding: 15px;
            border-radius: 5px;
        }
        .receipt-header {
            text-align: center;
            margin-bottom: 10px;
        }
        .receipt-footer {
            margin-top: 15px;
            text-align: center;
            font-size: 0.8rem;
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
                            <a class="nav-link" href="admin_dashboard.php">
                                <i class="bi bi-speedometer2 me-2"></i> Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link" href="products.php">
                                <i class="bi bi-box-seam me-2"></i> Produk
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" href="pos.php">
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
                    <h1 class="h2">Point of Sale (POS)</h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="admin_dashboard.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Kembali
                        </a>
                    </div>
                </div>

                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['error']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['error']); ?>
                <?php endif; ?>

                <?php if (isset($_SESSION['success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <?php echo $_SESSION['success']; ?>
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                    <?php unset($_SESSION['success']); ?>
                <?php endif; ?>

                <div class="row">
                    <div class="col-md-7">
                        <div class="card mb-4">
                            <div class="card-header">
                                <h5 class="mb-0">Tambah Produk</h5>
                            </div>
                            <div class="card-body">
                                <form method="post" action="">
                                    <div class="mb-3">
                                        <label for="product_search" class="form-label">Cari Produk</label>
                                        <input type="text" class="form-control" id="product_search" placeholder="Ketik nama atau SKU produk...">
                                        <div id="product_suggestions" class="position-absolute w-100 bg-white border rounded shadow-sm mt-1 d-none"></div>
                                    </div>
                                    
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label for="product_id" class="form-label">Produk</label>
                                            <select class="form-select" id="product_id" name="product_id" required>
                                                <option value="">-- Pilih Produk --</option>
                                                <?php foreach ($products as $product): ?>
                                                    <option value="<?php echo $product['id']; ?>" 
                                                            data-price="<?php echo $product['harga_jual']; ?>"
                                                            data-stock="<?php echo $product['stok']; ?>">
                                                        <?php echo $product['nama']; ?> (Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?>)
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label for="quantity" class="form-label">Jumlah</label>
                                            <input type="number" class="form-control" id="quantity" name="quantity" value="1" min="1" required>
                                        </div>
                                    </div>
                                    
                                    <div class="d-grid">
                                        <button type="submit" name="add_to_cart" class="btn btn-primary">
                                            <i class="bi bi-cart-plus me-1"></i> Tambah ke Keranjang
                                        </button>
                                    </div>
                                </form>
                            </div>
                        </div>
                        
                        <div class="card">
                            <div class="card-header d-flex justify-content-between align-items-center">
                                <h5 class="mb-0">Keranjang Belanja</h5>
                                <form method="post" action="" class="d-inline">
                                    <button type="submit" name="clear_cart" class="btn btn-sm btn-danger" 
                                            onclick="return confirm('Apakah Anda yakin ingin mengosongkan keranjang?')">
                                        <i class="bi bi-trash me-1"></i> Kosongkan
                                    </button>
                                </form>
                            </div>
                            <div class="card-body">
                                <?php if (empty($_SESSION['cart'])): ?>
                                    <div class="text-center py-4">
                                        <i class="bi bi-cart-x fs-1 text-muted"></i>
                                        <p class="mt-2">Keranjang belanja kosong</p>
                                    </div>
                                <?php else: ?>
                                    <div class="cart-items">
                                        <?php foreach ($_SESSION['cart'] as $index => $item): ?>
                                            <div class="cart-item">
                                                <div class="d-flex justify-content-between align-items-center">
                                                    <div>
                                                        <h6 class="mb-0"><?php echo $item['name']; ?></h6>
                                                        <small class="text-muted">SKU: <?php echo $item['sku']; ?></small>
                                                    </div>
                                                    <div class="d-flex align-items-center">
                                                        <form method="post" action="" class="d-flex align-items-center">
                                                            <input type="hidden" name="item_index" value="<?php echo $index; ?>">
                                                            <input type="number" name="quantity" class="form-control form-control-sm me-2" 
                                                                   value="<?php echo $item['quantity']; ?>" min="1" style="width: 70px;">
                                                            <button type="submit" name="update_quantity" class="btn btn-sm btn-outline-secondary">
                                                                <i class="bi bi-arrow-clockwise"></i>
                                                            </button>
                                                        </form>
                                                        <span class="mx-2">x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></span>
                                                        <span class="fw-bold">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></span>
                                                        <a href="pos.php?remove=<?php echo $index; ?>" class="btn btn-sm btn-danger ms-2">
                                                            <i class="bi bi-trash"></i>
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                    
                                    <hr>
                                    
                                    <div class="d-flex justify-content-between align-items-center">
                                        <h5>Total:</h5>
                                        <h5>Rp <?php echo number_format($total, 0, ',', '.'); ?></h5>
                                    </div>
                                    
                                    <form method="post" action="process_sale.php" class="mt-4">
                                        <div class="row mb-3">
                                            <div class="col-md-6">
                                                <label for="customer_id" class="form-label">Pelanggan (Opsional)</label>
                                                <select class="form-select" id="customer_id" name="customer_id">
                                                    <option value="">-- Pelanggan Umum --</option>
                                                    <?php foreach ($customers as $customer): ?>
                                                        <option value="<?php echo $customer['id']; ?>"><?php echo $customer['nama']; ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div class="col-md-6">
                                                <label for="pembayaran_method" class="form-label">Metode Pembayaran</label>
                                                <select class="form-select" id="pembayaran_method" name="pembayaran_method" required>
                                                    <option value="Tunai">Tunai</option>
                                                    <option value="Kartu Kredit">Kartu Kredit</option>
                                                    <option value="Transfer Bank">Transfer Bank</option>
                                                    <option value="E-Wallet">E-Wallet</option>
                                                </select>
                                            </div>
                                        </div>
                                        
                                        <div class="d-grid">
                                            <button type="submit" class="btn btn-success">
                                                <i class="bi bi-check-circle me-1"></i> Proses Penjualan
                                            </button>
                                        </div>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="col-md-5">
                        <div class="card">
                            <div class="card-header">
                                <h5 class="mb-0">Struk Belanja</h5>
                            </div>
                            <div class="card-body">
                                <div class="receipt">
                                    <div class="receipt-header">
                                        <h4>TOKO ONLINE</h4>
                                        <p>Jl. Contoh No. 123<br>Telp: (021) 12345678</p>
                                    </div>
                                    
                                    <hr>
                                    
                                    <div id="receipt_items">
                                        <?php if (empty($_SESSION['cart'])): ?>
                                            <p class="text-center">Belum ada item</p>
                                        <?php else: ?>
                                            <?php foreach ($_SESSION['cart'] as $item): ?>
                                                <div class="d-flex justify-content-between mb-1">
                                                    <div>
                                                        <div><?php echo $item['name']; ?></div>
                                                        <small><?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></small>
                                                    </div>
                                                    <div>Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></div>
                                                </div>
                                            <?php endforeach; ?>
                                            
                                            <hr>
                                            
                                            <div class="d-flex justify-content-between mb-1">
                                                <div>Total:</div>
                                                <div>Rp <?php echo number_format($total, 0, ',', '.'); ?></div>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="receipt-footer">
                                        <p>Terima kasih atas kunjungan Anda!</p>
                                        <p><?php echo date('d/m/Y H:i'); ?></p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const productSearch = document.getElementById('product_search');
            const productSuggestions = document.getElementById('product_suggestions');
            const productId = document.getElementById('product_id');
            
            // Product search functionality
            productSearch.addEventListener('input', function() {
                const searchTerm = this.value.toLowerCase();
                
                if (searchTerm.length < 2) {
                    productSuggestions.classList.add('d-none');
                    return;
                }
                
                // Filter products based on search term
                const filteredProducts = <?php echo json_encode($products); ?>.filter(product => {
                    return product.nama.toLowerCase().includes(searchTerm) || 
                           product.sku.toLowerCase().includes(searchTerm);
                });
                
                if (filteredProducts.length > 0) {
                    productSuggestions.innerHTML = '';
                    productSuggestions.classList.remove('d-none');
                    
                    filteredProducts.forEach(product => {
                        const suggestion = document.createElement('div');
                        suggestion.className = 'product-suggestion p-2';
                        suggestion.innerHTML = `
                            <strong>${product.nama}</strong> <small>(${product.sku})</small>
                            <span class="float-end">Rp ${product.harga_jual.toLocaleString('id-ID')}</span>
                        `;
                        
                        suggestion.addEventListener('click', function() {
                            productSearch.value = product.nama;
                            productId.value = product.id;
                            productSuggestions.classList.add('d-none');
                            
                            // Update quantity max based on stock
                            document.getElementById('quantity').max = product.stok;
                        });
                        
                        productSuggestions.appendChild(suggestion);
                    });
                } else {
                    productSuggestions.classList.add('d-none');
                }
            });
            
            // Hide suggestions when clicking outside
            document.addEventListener('click', function(e) {
                if (!productSearch.contains(e.target) && !productSuggestions.contains(e.target)) {
                    productSuggestions.classList.add('d-none');
                }
            });
            
            // Update quantity max based on selected product
            productId.addEventListener('change', function() {
                const selectedOption = this.options[this.selectedIndex];
                const stock = selectedOption.getAttribute('data-stock');
                
                if (stock) {
                    document.getElementById('quantity').max = stock;
                }
            });
        });
    </script>
</body>
</html>