CREATE DATABASE IF NOT EXISTS penjualan_db;
USE penjualan_db;

-- Tabel Admin
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Kategori
CREATE TABLE categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    slug VARCHAR(100) NOT NULL UNIQUE
);

-- Tabel Produk
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(50) NOT NULL UNIQUE,
    nama VARCHAR(100) NOT NULL,
    category_id INT,
    deskripsi TEXT,
    harga_jual DECIMAL(10,2) NOT NULL,
    harga_beli DECIMAL(10,2),
    stok INT NOT NULL DEFAULT 0,
    gambar_path VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id)
);

-- Tabel Pelanggan
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE,
    telepon VARCHAR(20),
    alamat TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Penjualan
CREATE TABLE sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    invoice_no VARCHAR(20) NOT NULL UNIQUE,
    customer_id INT NULL,
    total_amount DECIMAL(10,2) NOT NULL,
    total_items INT NOT NULL,
    pembayaran_method VARCHAR(50) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (customer_id) REFERENCES customers(id)
);

-- Tabel Detail Penjualan
CREATE TABLE sale_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    sale_id INT NOT NULL,
    product_id INT NOT NULL,
    qty INT NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (sale_id) REFERENCES sales(id),
    FOREIGN KEY (product_id) REFERENCES products(id)
);

-- Index untuk optimasi
CREATE INDEX idx_sku ON products(sku);
CREATE INDEX idx_email ON customers(email);
CREATE INDEX idx_invoice ON sales(invoice_no);

-- Insert data awal
INSERT INTO admins (nama, email, password_hash) VALUES 
('Admin', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'); -- password: password

INSERT INTO categories (nama, slug) VALUES 
('Elektronik', 'elektronik'),
('Pakaian', 'pakaian'),
('Makanan', 'makanan'),
('Minuman', 'minuman');

INSERT INTO products (sku, nama, category_id, deskripsi, harga_jual, harga_beli, stok) VALUES 
('ELEC001', 'Laptop', 1, 'Laptop Core i5', 7500000, 6500000, 10),
('ELEC002', 'Smartphone', 1, 'Smartphone Android', 3000000, 2500000, 15),
('PAK001', 'Kaos', 2, 'Kaos Cotton', 75000, 50000, 50),
('PAK002', 'Celana Jeans', 2, 'Celana Jeans Denim', 150000, 100000, 30),
('MAK001', 'Keripik Kentang', 3, 'Keripik Kentang Rasa BBQ', 10000, 7500, 100),
('MIN001', 'Air Mineral', 4, 'Air Mineral Botol 600ml', 5000, 3000, 200);