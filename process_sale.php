<?php
require_once 'koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Check if cart is empty
if (empty($_SESSION['cart'])) {
    $_SESSION['error'] = "Keranjang belanja kosong!";
    header('Location: pos.php');
    exit();
}

// Process sale
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $customer_id = !empty($_POST['customer_id']) ? $_POST['customer_id'] : null;
    $pembayaran_method = $_POST['pembayaran_method'];
    
    // Calculate total
    $total_amount = 0;
    $total_items = 0;
    
    foreach ($_SESSION['cart'] as $item) {
        $total_amount += $item['subtotal'];
        $total_items += $item['quantity'];
    }
    
    // Generate unique invoice number
    $invoice_no = 'INV-' . date('YmdHis');
    
    // Start transaction
    $conn->begin_transaction();
    
    try {
        // Insert sale record
        $stmt = $conn->prepare("INSERT INTO sales (invoice_no, customer_id, total_amount, total_items, pembayaran_method) 
                                VALUES (?, ?, ?, ?, ?)");
        $stmt->bind_param("sidis", $invoice_no, $customer_id, $total_amount, $total_items, $pembayaran_method);
        $stmt->execute();
        
        // Get sale ID
        $sale_id = $conn->insert_id;
        
        // Insert sale items and update product stock
        foreach ($_SESSION['cart'] as $item) {
            // Insert sale item
            $stmt = $conn->prepare("INSERT INTO sale_items (sale_id, product_id, qty, price, subtotal) 
                                    VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("iiidd", $sale_id, $item['id'], $item['quantity'], $item['price'], $item['subtotal']);
            $stmt->execute();
            
            // Update product stock
            $stmt = $conn->prepare("UPDATE products SET stok = stok - ? WHERE id = ?");
            $stmt->bind_param("ii", $item['quantity'], $item['id']);
            $stmt->execute();
        }
        
        // Commit transaction
        $conn->commit();
        
        // Clear cart
        $_SESSION['cart'] = [];
        
        // Set success message
        $_SESSION['success'] = "Penjualan berhasil diproses! Invoice: " . $invoice_no;
        
        // Redirect to sales list
        header('Location: sales_list.php');
        exit();
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        $_SESSION['error'] = "Gagal memproses penjualan: " . $e->getMessage();
        header('Location: pos.php');
        exit();
    }
}

// If not a valid request, redirect back
header('Location: pos.php');
exit();
?>