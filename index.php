<?php
require_once 'koneksi.php';

// Ambil data produk
 $products = [];
 $result = $conn->query("SELECT p.*, c.nama as category_nama FROM products p JOIN categories c ON p.category_id = c.id ORDER BY p.nama");
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
}

// Ambil kategori untuk filter
 $categories = [];
 $result = $conn->query("SELECT * FROM categories ORDER BY nama");
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Toko Online - Katalog Produk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        .product-card {
            height: 100%;
            transition: transform 0.3s;
        }
        .product-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        .product-img {
            height: 200px;
            object-fit: cover;
        }
        .stock-badge {
            position: absolute;
            top: 10px;
            right: 10px;
        }
        .header {
            background-color: #0d6efd;
            color: white;
            padding: 15px 0;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="container">
            <div class="d-flex justify-content-between align-items-center">
                <h1 class="h3 mb-0">Toko Online</h1>
                <div>
                    <a href="admin_login.php" class="btn btn-light btn-sm">Admin Login</a>
                    <a href="pos.php" class="btn btn-warning btn-sm ms-2">Kasir</a>
                </div>
            </div>
        </div>
    </div>

    <div class="container mt-4">
        <div class="row mb-4">
            <div class="col-md-6">
                <h2>Katalog Produk</h2>
            </div>
            <div class="col-md-6">
                <div class="input-group">
                    <input type="text" id="search" class="form-control" placeholder="Cari produk...">
                    <select id="category-filter" class="form-select">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($categories as $category): ?>
                            <option value="<?php echo $category['id']; ?>"><?php echo $category['nama']; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>

        <div class="row" id="products-container">
            <?php foreach ($products as $product): ?>
                <div class="col-md-4 col-lg-3 mb-4 product-item" data-category="<?php echo $product['category_id']; ?>" data-name="<?php echo strtolower($product['nama']); ?>">
                    <div class="card product-card">
                        <div class="position-relative">
                            <img src="<?php echo !empty($product['gambar_path']) ? 'uploads/products/' . $product['gambar_path'] : 'https://via.placeholder.com/300x200?text=No+Image'; ?>" 
                                 class="card-img-top product-img" alt="<?php echo $product['nama']; ?>">
                            <span class="badge bg-<?php echo $product['stok'] > 10 ? 'success' : ($product['stok'] > 0 ? 'warning' : 'danger'); ?> stock-badge">
                                Stok: <?php echo $product['stok']; ?>
                            </span>
                        </div>
                        <div class="card-body">
                            <h5 class="card-title"><?php echo $product['nama']; ?></h5>
                            <p class="card-text text-muted small"><?php echo $product['category_nama']; ?></p>
                            <p class="card-text"><?php echo substr($product['deskripsi'], 0, 50) . '...'; ?></p>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-bold">Rp <?php echo number_format($product['harga_jual'], 0, ',', '.'); ?></span>
                                <button class="btn btn-primary btn-sm add-to-cart" data-id="<?php echo $product['id']; ?>" 
                                        data-name="<?php echo $product['nama']; ?>" data-price="<?php echo $product['harga_jual']; ?>"
                                        data-stok="<?php echo $product['stok']; ?>">
                                    <i class="bi bi-cart-plus"></i> Tambah
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Shopping Cart Modal -->
    <div class="modal fade" id="cartModal" tabindex="-1" aria-labelledby="cartModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="cartModalLabel">Keranjang Belanja</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="table-responsive">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Produk</th>
                                    <th>Harga</th>
                                    <th>Qty</th>
                                    <th>Subtotal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody id="cart-items">
                                <!-- Cart items will be added here dynamically -->
                            </tbody>
                            <tfoot>
                                <tr>
                                    <td colspan="3" class="text-end fw-bold">Total:</td>
                                    <td id="cart-total" class="fw-bold">Rp 0</td>
                                    <td></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <a href="pos.php" class="btn btn-primary">Lanjut ke Pembayaran</a>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Search functionality
            const searchInput = document.getElementById('search');
            const categoryFilter = document.getElementById('category-filter');
            const productItems = document.querySelectorAll('.product-item');
            
            function filterProducts() {
                const searchTerm = searchInput.value.toLowerCase();
                const selectedCategory = categoryFilter.value;
                
                productItems.forEach(item => {
                    const productName = item.getAttribute('data-name');
                    const productCategory = item.getAttribute('data-category');
                    
                    const matchesSearch = productName.includes(searchTerm);
                    const matchesCategory = selectedCategory === '' || productCategory === selectedCategory;
                    
                    if (matchesSearch && matchesCategory) {
                        item.style.display = '';
                    } else {
                        item.style.display = 'none';
                    }
                });
            }
            
            searchInput.addEventListener('input', filterProducts);
            categoryFilter.addEventListener('change', filterProducts);
            
            // Shopping cart functionality
            const cartModal = new bootstrap.Modal(document.getElementById('cartModal'));
            const cartItemsContainer = document.getElementById('cart-items');
            const cartTotalElement = document.getElementById('cart-total');
            let cart = [];
            
            // Load cart from localStorage
            if (localStorage.getItem('shoppingCart')) {
                cart = JSON.parse(localStorage.getItem('shoppingCart'));
                updateCartUI();
            }
            
            // Add to cart buttons
            document.querySelectorAll('.add-to-cart').forEach(button => {
                button.addEventListener('click', function() {
                    const productId = this.getAttribute('data-id');
                    const productName = this.getAttribute('data-name');
                    const productPrice = parseFloat(this.getAttribute('data-price'));
                    const productStock = parseInt(this.getAttribute('data-stok'));
                    
                    // Check if product already in cart
                    const existingItem = cart.find(item => item.id === productId);
                    
                    if (existingItem) {
                        // Check if stock allows adding more
                        if (existingItem.qty < productStock) {
                            existingItem.qty++;
                            existingItem.subtotal = existingItem.qty * existingItem.price;
                        } else {
                            alert('Stok tidak mencukupi!');
                            return;
                        }
                    } else {
                        // Add new item to cart
                        cart.push({
                            id: productId,
                            name: productName,
                            price: productPrice,
                            qty: 1,
                            subtotal: productPrice
                        });
                    }
                    
                    // Save cart to localStorage
                    localStorage.setItem('shoppingCart', JSON.stringify(cart));
                    
                    // Update cart UI
                    updateCartUI();
                    
                    // Show cart modal
                    cartModal.show();
                });
            });
            
            function updateCartUI() {
                cartItemsContainer.innerHTML = '';
                let total = 0;
                
                cart.forEach(item => {
                    const row = document.createElement('tr');
                    row.innerHTML = `
                        <td>${item.name}</td>
                        <td>Rp ${item.price.toLocaleString('id-ID')}</td>
                        <td>
                            <div class="input-group input-group-sm">
                                <button class="btn btn-outline-secondary decrease-qty" data-id="${item.id}">-</button>
                                <input type="text" class="form-control text-center qty-input" value="${item.qty}" readonly>
                                <button class="btn btn-outline-secondary increase-qty" data-id="${item.id}">+</button>
                            </div>
                        </td>
                        <td>Rp ${item.subtotal.toLocaleString('id-ID')}</td>
                        <td>
                            <button class="btn btn-sm btn-danger remove-item" data-id="${item.id}">
                                <i class="bi bi-trash"></i>
                            </button>
                        </td>
                    `;
                    cartItemsContainer.appendChild(row);
                    
                    total += item.subtotal;
                });
                
                cartTotalElement.textContent = `Rp ${total.toLocaleString('id-ID')}`;
                
                // Add event listeners to new buttons
                document.querySelectorAll('.decrease-qty').forEach(button => {
                    button.addEventListener('click', function() {
                        const productId = this.getAttribute('data-id');
                        const item = cart.find(item => item.id === productId);
                        if (item && item.qty > 1) {
                            item.qty--;
                            item.subtotal = item.qty * item.price;
                            localStorage.setItem('shoppingCart', JSON.stringify(cart));
                            updateCartUI();
                        }
                    });
                });
                
                document.querySelectorAll('.increase-qty').forEach(button => {
                    button.addEventListener('click', function() {
                        const productId = this.getAttribute('data-id');
                        const item = cart.find(item => item.id === productId);
                        if (item) {
                            const productStock = parseInt(document.querySelector(`.add-to-cart[data-id="${productId}"]`).getAttribute('data-stok'));
                            if (item.qty < productStock) {
                                item.qty++;
                                item.subtotal = item.qty * item.price;
                                localStorage.setItem('shoppingCart', JSON.stringify(cart));
                                updateCartUI();
                            } else {
                                alert('Stok tidak mencukupi!');
                            }
                        }
                    });
                });
                
                document.querySelectorAll('.remove-item').forEach(button => {
                    button.addEventListener('click', function() {
                        const productId = this.getAttribute('data-id');
                        cart = cart.filter(item => item.id !== productId);
                        localStorage.setItem('shoppingCart', JSON.stringify(cart));
                        updateCartUI();
                    });
                });
            }
        });
    </script>
</body>
</html>