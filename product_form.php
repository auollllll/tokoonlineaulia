<?php
require_once 'koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Get categories
 $categories = [];
 $result = $conn->query("SELECT * FROM categories ORDER BY nama");
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $categories[] = $row;
    }
}

// Check if editing existing product
 $is_edit = false;
 $product = null;

if (isset($_GET['id'])) {
    $is_edit = true;
    $product_id = $_GET['id'];
    
    $stmt = $conn->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows == 1) {
        $product = $result->fetch_assoc();
    } else {
        $_SESSION['error'] = "Produk tidak ditemukan!";
        header('Location: products.php');
        exit();
    }
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $sku = $_POST['sku'];
    $nama = $_POST['nama'];
    $category_id = $_POST['category_id'];
    $deskripsi = $_POST['deskripsi'];
    $harga_jual = $_POST['harga_jual'];
    $harga_beli = $_POST['harga_beli'];
    $stok = $_POST['stok'];
    
    // Validate inputs
    $errors = [];
    
    if (empty($sku)) {
        $errors[] = "SKU harus diisi!";
    } else {
        // Check if SKU is unique (except when editing the same product)
        $stmt = $conn->prepare("SELECT id FROM products WHERE sku = ? AND id != ?");
        $check_id = $is_edit ? $product_id : 0;
        $stmt->bind_param("si", $sku, $check_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows > 0) {
            $errors[] = "SKU sudah digunakan!";
        }
    }
    
    if (empty($nama)) {
        $errors[] = "Nama produk harus diisi!";
    }
    
    if (empty($category_id)) {
        $errors[] = "Kategori harus dipilih!";
    }
    
    if (empty($harga_jual) || !is_numeric($harga_jual) || $harga_jual <= 0) {
        $errors[] = "Harga jual harus berupa angka positif!";
    }
    
    if (!empty($harga_beli) && (!is_numeric($harga_beli) || $harga_beli <= 0)) {
        $errors[] = "Harga beli harus berupa angka positif!";
    }
    
    if (empty($stok) || !is_numeric($stok) || $stok < 0) {
        $errors[] = "Stok harus berupa angka non-negatif!";
    }
    
    // Handle image upload
    $gambar_path = '';
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] == 0) {
        $allowed_types = ['image/jpeg', 'image/png'];
        $max_size = 2 * 1024 * 1024; // 2MB
        
        if (!in_array($_FILES['gambar']['type'], $allowed_types)) {
            $errors[] = "Hanya file JPG/PNG yang diperbolehkan!";
        } elseif ($_FILES['gambar']['size'] > $max_size) {
            $errors[] = "Ukuran file maksimal 2MB!";
        } else {
            // Create upload directory if not exists
            if (!file_exists('uploads/products')) {
                mkdir('uploads/products', 0777, true);
            }
            
            // Generate unique filename
            $file_ext = pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION);
            $file_name = uniqid() . '.' . $file_ext;
            $upload_path = 'uploads/products/' . $file_name;
            
            if (move_uploaded_file($_FILES['gambar']['tmp_name'], $upload_path)) {
                $gambar_path = $file_name;
                
                // Delete old image if editing
                if ($is_edit && !empty($product['gambar_path']) && file_exists('uploads/products/' . $product['gambar_path'])) {
                    unlink('uploads/products/' . $product['gambar_path']);
                }
            } else {
                $errors[] = "Gagal mengupload gambar!";
            }
        }
    } elseif ($is_edit && !empty($product['gambar_path'])) {
        // Keep existing image if no new image uploaded
        $gambar_path = $product['gambar_path'];
    }
    
    // If no errors, save to database
    if (empty($errors)) {
        if ($is_edit) {
            // Update product
            $sql = "UPDATE products SET sku = ?, nama = ?, category_id = ?, deskripsi = ?, harga_jual = ?, harga_beli = ?, stok = ?";
            $params = [$sku, $nama, $category_id, $deskripsi, $harga_jual, $harga_beli, $stok];
            $types = "ssisddi";
            
            if (!empty($gambar_path)) {
                $sql .= ", gambar_path = ?";
                $params[] = $gambar_path;
                $types .= "s";
            }
            
            $sql .= " WHERE id = ?";
            $params[] = $product_id;
            $types .= "i";
            
            $stmt = $conn->prepare($sql);
            $stmt->bind_param($types, ...$params);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Produk berhasil diperbarui!";
                header('Location: products.php');
                exit();
            } else {
                $errors[] = "Gagal memperbarui produk!";
            }
        } else {
            // Insert new product
            $stmt = $conn->prepare("INSERT INTO products (sku, nama, category_id, deskripsi, harga_jual, harga_beli, stok, gambar_path) 
                                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssisddis", $sku, $nama, $category_id, $deskripsi, $harga_jual, $harga_beli, $stok, $gambar_path);
            
            if ($stmt->execute()) {
                $_SESSION['success'] = "Produk berhasil ditambahkan!";
                header('Location: products.php');
                exit();
            } else {
                $errors[] = "Gagal menambahkan produk!";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $is_edit ? 'Edit Produk' : 'Tambah Produk'; ?></title>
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
        .preview-image {
            max-width: 200px;
            max-height: 200px;
            margin-top: 10px;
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
                            <a class="nav-link active" href="products.php">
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
                    <h1 class="h2"><?php echo $is_edit ? 'Edit Produk' : 'Tambah Produk'; ?></h1>
                    <div class="btn-toolbar mb-2 mb-md-0">
                        <a href="products.php" class="btn btn-outline-secondary">
                            <i class="bi bi-arrow-left me-1"></i> Kembali
                        </a>
                    </div>
                </div>

                <?php if (isset($errors) && !empty($errors)): ?>
                    <div class="alert alert-danger">
                        <ul class="mb-0">
                            <?php foreach ($errors as $error): ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-body">
                        <form method="post" action="" enctype="multipart/form-data">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="sku" class="form-label">SKU</label>
                                    <input type="text" class="form-control" id="sku" name="sku" 
                                           value="<?php echo $is_edit ? $product['sku'] : (isset($_POST['sku']) ? $_POST['sku'] : ''); ?>" required>
                                </div>
                                <div class="col-md-6">
                                    <label for="nama" class="form-label">Nama Produk</label>
                                    <input type="text" class="form-control" id="nama" name="nama" 
                                           value="<?php echo $is_edit ? $product['nama'] : (isset($_POST['nama']) ? $_POST['nama'] : ''); ?>" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="category_id" class="form-label">Kategori</label>
                                <select class="form-select" id="category_id" name="category_id" required>
                                    <option value="">-- Pilih Kategori --</option>
                                    <?php foreach ($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>" 
                                                <?php echo ($is_edit && $product['category_id'] == $category['id']) || 
                                                       (isset($_POST['category_id']) && $_POST['category_id'] == $category['id']) ? 'selected' : ''; ?>>
                                            <?php echo $category['nama']; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="mb-3">
                                <label for="deskripsi" class="form-label">Deskripsi</label>
                                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="3"><?php echo $is_edit ? $product['deskripsi'] : (isset($_POST['deskripsi']) ? $_POST['deskripsi'] : ''); ?></textarea>
                            </div>
                            
                            <div class="row mb-3">
                                <div class="col-md-4">
                                    <label for="harga_jual" class="form-label">Harga Jual (Rp)</label>
                                    <input type="number" class="form-control" id="harga_jual" name="harga_jual" 
                                           value="<?php echo $is_edit ? $product['harga_jual'] : (isset($_POST['harga_jual']) ? $_POST['harga_jual'] : ''); ?>" 
                                           min="0" step="0.01" required>
                                </div>
                                <div class="col-md-4">
                                    <label for="harga_beli" class="form-label">Harga Beli (Rp)</label>
                                    <input type="number" class="form-control" id="harga_beli" name="harga_beli" 
                                           value="<?php echo $is_edit ? $product['harga_beli'] : (isset($_POST['harga_beli']) ? $_POST['harga_beli'] : ''); ?>" 
                                           min="0" step="0.01">
                                </div>
                                <div class="col-md-4">
                                    <label for="stok" class="form-label">Stok</label>
                                    <input type="number" class="form-control" id="stok" name="stok" 
                                           value="<?php echo $is_edit ? $product['stok'] : (isset($_POST['stok']) ? $_POST['stok'] : '0'); ?>" 
                                           min="0" required>
                                </div>
                            </div>
                            
                            <div class="mb-3">
                                <label for="gambar" class="form-label">Gambar Produk</label>
                                <input type="file" class="form-control" id="gambar" name="gambar" accept="image/jpeg, image/png">
                                <div class="form-text">Format: JPG/PNG, maksimal 2MB</div>
                                
                                <?php if ($is_edit && !empty($product['gambar_path'])): ?>
                                    <div class="mt-2">
                                        <p>Gambar saat ini:</p>
                                        <img src="uploads/products/<?php echo $product['gambar_path']; ?>" class="preview-image" alt="Product Image">
                                    </div>
                                <?php endif; ?>
                            </div>
                            
                            <div class="d-flex justify-content-end">
                                <a href="products.php" class="btn btn-secondary me-2">Batal</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="bi bi-save me-1"></i> Simpan
                                </button>
                            </div>
                        </form>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>