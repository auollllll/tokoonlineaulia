<?php
require_once 'koneksi.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_id'])) {
    header('Location: admin_login.php');
    exit();
}

// Get sale ID
if (!isset($_GET['id'])) {
    echo '<p class="text-danger">ID penjualan tidak ditemukan</p>';
    exit();
}

 $sale_id = $_GET['id'];

// Get sale details
 $stmt = $conn->prepare("SELECT s.*, c.nama as customer_nama, c.email, c.telepon, c.alamat 
                        FROM sales s 
                        LEFT JOIN customers c ON s.customer_id = c.id 
                        WHERE s.id = ?");
 $stmt->bind_param("i", $sale_id);
 $stmt->execute();
 $result = $stmt->get_result();

if ($result->num_rows != 1) {
    echo '<p class="text-danger">Data penjualan tidak ditemukan</p>';
    exit();
}

 $sale = $result->fetch_assoc();

// Get sale items
 $stmt = $conn->prepare("SELECT si.*, p.nama, p.sku 
                        FROM sale_items si 
                        JOIN products p ON si.product_id = p.id 
                        WHERE si.sale_id = ?");
 $stmt->bind_param("i", $sale_id);
 $stmt->execute();
 $items_result = $stmt->get_result();

 $items = [];
while ($row = $items_result->fetch_assoc()) {
    $items[] = $row;
}
?>

<div class="receipt">
    <div class="receipt-header">
        <h3>TOKO ONLINE</h3>
        <p>Jl. Contoh No. 123<br>Telp: (021) 12345678</p>
        <hr>
        <h4>STRUK PENJUALAN</h4>
        <p>Invoice: <?php echo $sale['invoice_no']; ?><br>
        Tanggal: <?php echo date('d/m/Y H:i', strtotime($sale['created_at'])); ?></p>
    </div>
    
    <?php if (!empty($sale['customer_nama'])): ?>
        <div class="mb-3">
            <h5>Pelanggan</h5>
            <p>
                <?php echo $sale['customer_nama']; ?><br>
                <?php if (!empty($sale['email'])) echo 'Email: ' . $sale['email'] . '<br>'; ?>
                <?php if (!empty($sale['telepon'])) echo 'Telp: ' . $sale['telepon'] . '<br>'; ?>
                <?php if (!empty($sale['alamat'])) echo 'Alamat: ' . $sale['alamat']; ?>
            </p>
        </div>
    <?php endif; ?>
    
    <table class="table table-sm">
        <thead>
            <tr>
                <th>Produk</th>
                <th class="text-right">Harga</th>
                <th class="text-right">Qty</th>
                <th class="text-right">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): ?>
                <tr>
                    <td>
                        <?php echo $item['nama']; ?><br>
                        <small>SKU: <?php echo $item['sku']; ?></small>
                    </td>
                    <td class="text-right">Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></td>
                    <td class="text-right"><?php echo $item['qty']; ?></td>
                    <td class="text-right">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
        <tfoot>
            <tr>
                <td colspan="3" class="text-right">Total Item:</td>
                <td class="text-right"><?php echo $sale['total_items']; ?></td>
            </tr>
            <tr>
                <td colspan="3" class="text-right">Total:</td>
                <td class="text-right">Rp <?php echo number_format($sale['total_amount'], 0, ',', '.'); ?></td>
            </tr>
            <tr>
                <td colspan="3" class="text-right">Metode Pembayaran:</td>
                <td class="text-right"><?php echo $sale['pembayaran_method']; ?></td>
            </tr>
        </tfoot>
    </table>
    
    <div class="receipt-footer">
        <p>Terima kasih atas kunjungan Anda!</p>
        <p>Barang yang sudah dibeli tidak dapat dikembalikan</p>
    </div>
</div>