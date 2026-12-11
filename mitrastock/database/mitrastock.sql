CREATE DATABASE IF NOT EXISTS mitrastock;
USE mitrastock;

-- 1. Tabel Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    username VARCHAR(50) NOT NULL UNIQUE,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('Admin', 'User') NOT NULL,
    status ENUM('Active', 'Inactive') DEFAULT 'Active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Insert Users (Password default: 'password123')
INSERT INTO users (name, username, email, password, role) VALUES 
('Administrator', 'admin', 'admin@mitrastock.com', '$2y$10$8/8.d9r7Qn3k1mQ/k6V1c.q/K41hJzD7v79w9G.9mQ5v6D1x/3.eO', 'Admin'),
('Staff Gudang', 'staff', 'staff@mitrastock.com', '$2y$10$8/8.d9r7Qn3k1mQ/k6V1c.q/K41hJzD7v79w9G.9mQ5v6D1x/3.eO', 'User');

-- 2. Tabel Products
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_code VARCHAR(20) NOT NULL UNIQUE,
    product_name VARCHAR(150) NOT NULL,
    category VARCHAR(50) NOT NULL,
    unit VARCHAR(20) NOT NULL,
    stock INT DEFAULT 0,
    minimum_stock INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- Insert 30 Data Barang
INSERT INTO products (product_code, product_name, category, unit, stock, minimum_stock) VALUES
('BRG001', 'Kemeja Pria Formal Lengan Panjang', 'Pakaian Pria', 'Pcs', 150, 20),
('BRG002', 'Kaos Polos Cotton Combed 30s', 'Pakaian Pria', 'Pcs', 300, 50),
('BRG003', 'Celana Chino Panjang Slim Fit', 'Pakaian Pria', 'Pcs', 120, 20),
('BRG004', 'Jaket Hoodie Jumper', 'Pakaian Pria', 'Pcs', 80, 15),
('BRG005', 'Celana Jeans Denim Reguler', 'Pakaian Pria', 'Pcs', 95, 20),
('BRG006', 'Blouse Wanita Korea', 'Pakaian Wanita', 'Pcs', 110, 20),
('BRG007', 'Dress Midi Floral', 'Pakaian Wanita', 'Pcs', 60, 10),
('BRG008', 'Rok Plisket Premium', 'Pakaian Wanita', 'Pcs', 140, 25),
('BRG009', 'Cardigan Rajut Wanita', 'Pakaian Wanita', 'Pcs', 85, 15),
('BRG010', 'Celana Kulot Highwaist', 'Pakaian Wanita', 'Pcs', 130, 20),
('BRG011', 'Sepatu Sneakers Pria', 'Sepatu', 'Pasang', 50, 10),
('BRG012', 'Sepatu Pantofel Kulit', 'Sepatu', 'Pasang', 40, 5),
('BRG013', 'Sandal Gunung Pria', 'Sepatu', 'Pasang', 70, 10),
('BRG014', 'Flat Shoes Wanita', 'Sepatu', 'Pasang', 65, 10),
('BRG015', 'Heels 5cm Elegan', 'Sepatu', 'Pasang', 45, 10),
('BRG016', 'Tas Ransel Laptop 15inch', 'Aksesoris', 'Pcs', 55, 10),
('BRG017', 'Sling Bag Kulit Pria', 'Aksesoris', 'Pcs', 40, 5),
('BRG018', 'Tote Bag Kanvas Wanita', 'Aksesoris', 'Pcs', 100, 20),
('BRG019', 'Dompet Lipat Kulit', 'Aksesoris', 'Pcs', 85, 15),
('BRG020', 'Jam Tangan Analog Pria', 'Aksesoris', 'Pcs', 30, 5),
('BRG021', 'Topi Baseball Polos', 'Aksesoris', 'Pcs', 120, 25),
('BRG022', 'Sabuk Kulit Pria', 'Aksesoris', 'Pcs', 75, 10),
('BRG023', 'Kacamata Hitam Polarized', 'Aksesoris', 'Pcs', 50, 10),
('BRG024', 'Kaos Kaki Katun (Pack isi 3)', 'Aksesoris', 'Pack', 200, 50),
('BRG025', 'Masker Kain 3 Lapis', 'Aksesoris', 'Box', 150, 30),
('BRG026', 'Gamis Syari Set Hijab', 'Pakaian Wanita', 'Set', 40, 10),
('BRG027', 'Baju Koko Kurta', 'Pakaian Pria', 'Pcs', 60, 15),
('BRG028', 'Piyama Tidur Katun', 'Pakaian Wanita', 'Set', 80, 20),
('BRG029', 'Celana Pendek Boardshort', 'Pakaian Pria', 'Pcs', 110, 20),
('BRG030', 'Jaket Parasut Windbreaker', 'Pakaian Pria', 'Pcs', 65, 15);

-- 3. Tabel Suppliers
CREATE TABLE suppliers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    supplier_code VARCHAR(20) NOT NULL UNIQUE,
    supplier_name VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO suppliers (supplier_code, supplier_name, address, phone, email) VALUES
('SPL001', 'PT Garmen Nusantara', 'Jl. Industri No. 1, Bandung', '022-123456', 'info@garmennusantara.com'),
('SPL002', 'CV Sepatu Maju', 'Jl. Cibaduyut No. 8, Bandung', '022-654321', 'sales@sepatumaju.com'),
('SPL003', 'Toko Kain Makmur', 'Ps. Tanah Abang Blok B', '021-987654', 'contact@kainmakmur.com'),
('SPL004', 'PT Aksesoris Indah', 'Jl. Sudirman No. 10, Jakarta', '021-112233', 'order@aksesorisindah.com'),
('SPL005', 'CV Mitra Konveksi', 'Jl. Melati No. 5, Tangerang', '021-556677', 'admin@mitrakonveksi.com');

-- 4. Tabel Customers
CREATE TABLE customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_code VARCHAR(20) NOT NULL UNIQUE,
    customer_name VARCHAR(100) NOT NULL,
    address TEXT,
    phone VARCHAR(20),
    email VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

INSERT INTO customers (customer_code, customer_name, address, phone, email) VALUES
('CST001', 'Toko Baju Laris', 'Jl. Raya Bogor KM 20', '08123456789', 'laris@gmail.com'),
('CST002', 'Butik Cantik', 'Mall Pondok Indah Lt. 2', '08129876543', 'butikcantik@yahoo.com'),
('CST003', 'Distro Hitz', 'Jl. Margonda Raya No. 45, Depok', '08131122334', 'distrohitz@gmail.com'),
('CST004', 'Toko Sepatu Bersama', 'Ps. Senen Blok 3', '085611223344', 'sepatubersama@gmail.com'),
('CST005', 'Gaya Pria Store', 'Jl. Bintaro Utama 3', '087711223344', 'gayapria@store.com'),
('CST006', 'Hijabers Fashion', 'Jl. Ciledug Raya No. 12', '08991234567', 'hijabers@fashion.com'),
('CST007', 'Sports Wear Arena', 'Mall Alam Sutera', '08119988776', 'sports@arena.com'),
('CST008', 'Toko Tas Rejeki', 'Ps. Baru Jakarta', '08223344556', 'tasrejeki@yahoo.co.id'),
('CST009', 'Kids Fashion Center', 'ITC Cempaka Mas', '08334455667', 'kidsfashion@gmail.com'),
('CST010', 'Family Store', 'Jl. Pahlawan Seribu, BSD', '08445566778', 'family@store.com');

-- 5. Tabel Stock Transactions (Barang Masuk)
CREATE TABLE stock_transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_code VARCHAR(30) NOT NULL UNIQUE,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    supplier_id INT NOT NULL,
    transaction_date DATE NOT NULL,
    description TEXT,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);

-- 6. Tabel Distributions (Barang Keluar)
CREATE TABLE distributions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    distribution_code VARCHAR(30) NOT NULL UNIQUE,
    product_id INT NOT NULL,
    customer_id INT NOT NULL,
    quantity INT NOT NULL,
    destination TEXT NOT NULL,
    distribution_date DATE NOT NULL,
    status ENUM('Diproses', 'Dikirim', 'Selesai', 'Dibatalkan') DEFAULT 'Diproses',
    description TEXT,
    stock_deducted TINYINT(1) DEFAULT 1,
    created_by INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT,
    FOREIGN KEY (customer_id) REFERENCES customers(id) ON DELETE RESTRICT,
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE RESTRICT
);