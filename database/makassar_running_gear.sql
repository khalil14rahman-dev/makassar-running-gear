-- 1. Tabel Admin (untuk login ke folder /admin/)
CREATE TABLE admins (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Akun admin default (username: admin, password: password)
INSERT INTO admins (username, password_hash, full_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Admin Makassar Running Gear');

-- 2. Tabel Produk (Footwear & Apparel)
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    subtitle VARCHAR(150) NOT NULL,
    brand VARCHAR(80) NOT NULL,
    category ENUM('s', 'k') NOT NULL COMMENT 's = Footwear (Sepatu), k = Apparel (Pakaian)',
    gender ENUM('u', 'm', 'f') NOT NULL DEFAULT 'u' COMMENT 'u = Unisex, m = Pria, f = Wanita',
    price INT NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    sizes VARCHAR(100) NOT NULL COMMENT 'Dipisahkan koma, misal: 40,41,42,43,44,45 atau S,M,L,XL',
    popularity INT NOT NULL DEFAULT 0,
    description TEXT,
    image VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Data awal 6 produk sesuai katalog
INSERT INTO products (name, subtitle, brand, category, gender, price, stock, sizes, popularity, description) VALUES
('On Cloudtilt Moon', 'Sepatu lari', 'On Cloud', 's', 'u', 3700000, 4, '40,41,42,43,44,45', 90, 'Sepatu lari dengan bantalan CloudTec untuk pendaratan lembut di jarak jauh.'),
('Adidas Adizero Evo SL ATR', 'Sepatu lari', 'Adidas', 's', 'u', 2600000, 18, '40,41,42,43,44,45', 60, 'Ringan dan responsif untuk latihan cepat dan lomba trail ringan.'),
('On Cloudmonster Waterproof', 'Sepatu lari', 'On Cloud', 's', 'u', 3700000, 2, '40,41,42,43,44,45', 75, 'Bantalan tebal dengan lapisan tahan air untuk lari di cuaca hujan.'),
('Nike Pro', 'Tight Short Sleeve Fitness Top', 'Nike', 'k', 'm', 369000, 35, 'S,M,L,XL', 120, 'Kaus ketat yang menyerap keringat dan tetap nyaman saat bergerak.'),
('Alo Vapor', 'Crewneck Long Sleeve', 'Alo', 'k', 'm', 1559000, 12, 'S,M,L,XL', 40, 'Lengan panjang bahan ringan, cocok untuk lari pagi yang sejuk.'),
('Nike Stride', 'Short Sleeve Running Top', 'Nike', 'k', 'f', 569000, 3, 'S,M,L,XL', 85, 'Kaus lari dengan sirkulasi udara baik untuk jarak jauh.');

-- 3. Tabel Pesanan (Header Transaksi Checkout)
CREATE TABLE orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_code VARCHAR(20) NOT NULL UNIQUE,
    customer_name VARCHAR(120) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    address TEXT NOT NULL,
    city VARCHAR(80) NOT NULL,
    courier VARCHAR(50) NOT NULL,
    payment_method VARCHAR(50) NOT NULL,
    subtotal INT NOT NULL,
    shipping_cost INT NOT NULL DEFAULT 20000,
    total INT NOT NULL,
    status ENUM('Menunggu', 'Dikemas', 'Dikirim', 'Selesai', 'Dibatalkan') NOT NULL DEFAULT 'Dikemas',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 4. Tabel Detail Item Pesanan
CREATE TABLE order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    size VARCHAR(20) NOT NULL,
    qty INT NOT NULL,
    price INT NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Contoh data pesanan awal untuk tampilan tabel dashboard
INSERT INTO orders (order_code, customer_name, phone, address, city, courier, payment_method, subtotal, shipping_cost, total, status) VALUES
('SR-1042', 'Andi Pratama', '081234567801', 'Jl. Boulevard Panakkukang No. 12', 'Makassar', 'JNE Reguler', 'Transfer bank', 3700000, 20000, 3720000, 'Dikemas'),
('SR-1041', 'Siti Rahma', '081234567802', 'Jl. Andi Pangeran Pettarani No. 45', 'Makassar', 'SiCepat', 'QRIS', 369000, 20000, 389000, 'Dikirim'),
('SR-1040', 'Budi Santoso', '081234567803', 'Jl. Urip Sumoharjo Km. 4', 'Makassar', 'J&T Express', 'Transfer bank', 1559000, 20000, 1579000, 'Selesai');

INSERT INTO order_items (order_id, product_id, size, qty, price) VALUES
(1, 1, '42', 1, 3700000),
(2, 4, 'M', 1, 369000),
(3, 5, 'L', 1, 1559000);

ALTER TABLE products
ADD COLUMN is_preorder TINYINT(1) NOT NULL DEFAULT 0 COMMENT '0 = Ready Stock, 1 = Pre-Order' AFTER popularity,
ADD COLUMN po_estimate VARCHAR(100) DEFAULT NULL COMMENT 'Estimasi waktu pengiriman Pre-Order' AFTER is_preorder;

-- Jadikan 1 produk contoh sebagai Pre-Order untuk pengujian tampilan
UPDATE products
SET is_preorder = 1, po_estimate = '7-14 hari kerja'
WHERE id = 3;