<?php
require_once 'koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'];
    
    if ($action == 'add' || $action == 'edit') {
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
            $check_id = ($action == 'edit') ? $_POST['id'] : 0;
            $stmt = $conn->prepare("SELECT id FROM products WHERE sku = ? AND id != ?");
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
                    if ($action == 'edit' && !empty($_POST['old_image']) && file_exists('uploads/products/' . $_POST['old_image'])) {
                        unlink('uploads/products/' . $_POST['old_image']);
                    }
                } else {
                    $errors[] = "Gagal mengupload gambar!";
                }
            }
        } elseif ($action == 'edit' && !empty($_POST['old_image'])) {
            // Keep existing image if no new image uploaded
            $gambar_path = $_POST['old_image'];
        }
        
        // If no errors, save to database
        if (empty($errors)) {
            if ($action == 'add') {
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
            } else {
                // Update product
                $product_id = $_POST['id'];
                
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
            }
        }
        
        // If there are errors, redirect back with errors
        $_SESSION['errors'] = $errors;
        $_SESSION['form_data'] = $_POST;
        
        if ($action == 'add') {
            header('Location: product_form.php');
        } else {
            header('Location: product_form.php?id=' . $_POST['id']);
        }
        exit();
    } elseif ($action == 'delete') {
        $product_id = $_POST['id'];
        
        // Get product image path
        $stmt = $conn->prepare("SELECT gambar_path FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $product = $result->fetch_assoc();
        
        // Delete product
        $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        
        if ($stmt->execute()) {
            // Delete image file if exists
            if (!empty($product['gambar_path']) && file_exists('uploads/products/' . $product['gambar_path'])) {
                unlink('uploads/products/' . $product['gambar_path']);
            }
            
            $_SESSION['success'] = "Produk berhasil dihapus!";
        } else {
            $_SESSION['error'] = "Gagal menghapus produk!";
        }
        
        header('Location: products.php');
        exit();
    }
}

// If not a valid request, redirect back
header('Location: products.php');
exit();
?>