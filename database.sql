-- Toko Kanvas, untuk InfinityFree.
-- Di phpMyAdmin: klik nama databasemu dulu, buka tab Import, lalu pilih file ini.
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS admins (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(80) NOT NULL,
  email VARCHAR(160) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_attempts (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(45) NOT NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY ip_time (ip, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  slug VARCHAR(140) NOT NULL UNIQUE,
  headline VARCHAR(24) NOT NULL COMMENT 'kata raksasa di belakang karya',
  title_en VARCHAR(140) NOT NULL,
  title_id VARCHAR(140) NOT NULL,
  artist VARCHAR(120) NOT NULL,
  year VARCHAR(30) NOT NULL DEFAULT '',
  desc_en TEXT NOT NULL,
  desc_id TEXT NOT NULL,
  medium_en VARCHAR(120) NOT NULL DEFAULT '',
  medium_id VARCHAR(120) NOT NULL DEFAULT '',
  size VARCHAR(60) NOT NULL DEFAULT '',
  price INT UNSIGNED NOT NULL,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  image VARCHAR(255) NOT NULL,
  featured TINYINT(1) NOT NULL DEFAULT 0,
  active TINYINT(1) NOT NULL DEFAULT 1,
  sort INT NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS orders (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(24) NOT NULL UNIQUE,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  phone VARCHAR(30) NOT NULL,
  address VARCHAR(400) NOT NULL,
  city VARCHAR(100) NOT NULL,
  postal VARCHAR(12) NOT NULL,
  note VARCHAR(500) NOT NULL DEFAULT '',
  subtotal INT UNSIGNED NOT NULL,
  shipping INT UNSIGNED NOT NULL,
  total INT UNSIGNED NOT NULL,
  status ENUM('new','paid','shipped','done','cancelled') NOT NULL DEFAULT 'new',
  pay_method VARCHAR(10) NOT NULL DEFAULT 'qris' COMMENT 'qris, va, wallet (simulasi)',
  pay_code VARCHAR(24) NOT NULL DEFAULT '' COMMENT 'nomor virtual account contoh',
  resi VARCHAR(40) NOT NULL DEFAULT '',
  paid_at DATETIME NULL,
  shipped_at DATETIME NULL,
  done_at DATETIME NULL,
  retur VARCHAR(10) NOT NULL DEFAULT '' COMMENT 'asked, approved, rejected, refunded',
  retur_reason VARCHAR(10) NOT NULL DEFAULT '',
  retur_note VARCHAR(500) NOT NULL DEFAULT '',
  retur_reply VARCHAR(500) NOT NULL DEFAULT '',
  retur_at DATETIME NULL,
  retur_ok_at DATETIME NULL,
  retur_end_at DATETIME NULL,
  lang CHAR(2) NOT NULL DEFAULT 'en',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  KEY status_time (status, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  order_id INT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NULL,
  title VARCHAR(140) NOT NULL,
  price INT UNSIGNED NOT NULL,
  qty INT UNSIGNED NOT NULL,
  FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
  FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS messages (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(160) NOT NULL,
  message TEXT NOT NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS subscribers (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  email VARCHAR(160) NOT NULL UNIQUE,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS settings (
  k VARCHAR(40) PRIMARY KEY,
  v TEXT NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO settings (k, v) VALUES
('shop_name','Kanvas'),
('email','kanvaskala@gmail.com'),
('phone','0812345678'),
('address','Jl. Sungai Sahang'),
('shipping_fee','75000'),
('hero_en','BRING HOME\nA MASTER'),
('hero_id','BAWA PULANG\nSANG MAESTRO'),
('newsletter_popup','1');

INSERT IGNORE INTO products
(slug, headline, title_en, title_id, artist, year, desc_en, desc_id, medium_en, medium_id, size, price, stock, image, featured, sort) VALUES
('great-wave','HOKUSAI','The Great Wave','Ombak Besar','Katsushika Hokusai','ca. 1830-32','A wall of blue about to break. Printed on heavy cotton paper so the foam stays crisp up close.','Dinding biru yang hampir pecah. Dicetak di kertas katun tebal, buih ombaknya tetap tajam dari dekat.','Giclee print, oak frame','Cetak giclee, bingkai kayu ek','60 x 40 cm',1250000,24,'assets/img/great-wave.jpg',1,1),
('straw-hat','VAN GOGH','Straw Hat Portrait','Potret Topi Jerami','Vincent van Gogh','1887','Short, restless strokes and a very direct stare. It holds a small room on its own.','Sapuan pendek yang gelisah dan tatapan yang lurus. Cukup satu untuk menghidupkan ruangan kecil.','Canvas print, gilded frame','Cetak kanvas, bingkai emas','50 x 62 cm',1450000,18,'assets/img/straw-hat.jpg',1,2),
('madame-x','SARGENT','Madame X','Madame X','John Singer Sargent','1883-84','One black dress, one turned profile. The tallest print in the collection.','Satu gaun hitam, satu profil yang berpaling. Cetakan paling tinggi di koleksi ini.','Canvas print, black frame','Cetak kanvas, bingkai hitam','50 x 86 cm',1890000,9,'assets/img/madame-x.jpg',1,3),
('water-pitcher','VERMEER','Water Pitcher','Kendi Air','Johannes Vermeer','ca. 1662','Morning light, a half-open window, nothing in a hurry. Best near real daylight.','Cahaya pagi, jendela setengah terbuka, tanpa tergesa. Paling indah di dekat cahaya alami.','Canvas print, walnut frame','Cetak kanvas, bingkai walnut','55 x 62 cm',1590000,14,'assets/img/water-pitcher.jpg',0,4),
('mada-primavesi','KLIMT','Mada Primavesi','Mada Primavesi','Gustav Klimt','1912-13','Nine years old and completely in charge, on a field of pink and flowers.','Sembilan tahun dan penuh percaya diri, di hamparan merah muda dan bunga.','Giclee print, white frame','Cetak giclee, bingkai putih','55 x 74 cm',1690000,11,'assets/img/mada-primavesi.jpg',0,5),
('wheat-field','VAN GOGH','Wheat Field','Ladang Gandum','Vincent van Gogh','1889','Cypress, cloud and wheat all moving in the same wind.','Cemara, awan, dan gandum bergerak dalam angin yang sama.','Canvas print, gilded frame','Cetak kanvas, bingkai emas','75 x 60 cm',1750000,16,'assets/img/wheat-field.jpg',0,6),
('dance-class','DEGAS','The Dance Class','Kelas Menari','Edgar Degas','1874','The minutes between exercises: scratching, stretching, waiting for a turn.','Menit-menit di antara latihan: meregang, melamun, menunggu giliran.','Canvas print, gilded frame','Cetak kanvas, bingkai emas','58 x 62 cm',1650000,12,'assets/img/dance-class.jpg',0,7),
('harvesters','BRUEGEL','The Harvesters','Para Pemanen','Pieter Bruegel the Elder','1565','Lunch under a pear tree with half a country laid out behind it.','Makan siang di bawah pohon pir, dengan separuh negeri terbentang di belakangnya.','Canvas print, oak frame','Cetak kanvas, bingkai kayu ek','80 x 59 cm',1950000,7,'assets/img/harvesters.jpg',0,8);
