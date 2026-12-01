-- Import file nay trong phpMyAdmin (tab Import) hoac chay trong tab SQL
CREATE DATABASE IF NOT EXISTS quanlythoitrang CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE quanlythoitrang;

DROP TABLE IF EXISTS products;
DROP TABLE IF EXISTS categories;
DROP TABLE IF EXISTS users;

CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  full_name VARCHAR(100) NOT NULL,
  email VARCHAR(100) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,              -- luu chuoi bam (password_hash)
  role ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE categories (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(50) NOT NULL,
  icon VARCHAR(10) DEFAULT ''
) ENGINE=InnoDB;

CREATE TABLE products (
  id INT AUTO_INCREMENT PRIMARY KEY,
  category_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  description TEXT,
  price DECIMAL(12,0) NOT NULL,
  image VARCHAR(255) DEFAULT '',               -- ten file trong assets/img (co the de trong)
  is_featured TINYINT(1) DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (category_id) REFERENCES categories(id)
) ENGINE=InnoDB;

INSERT INTO categories (name, icon) VALUES
('Áo','👕'),('Quần','👖'),('Váy','👗'),('Giày dép','👟'),('Túi xách','👜'),('Phụ kiện thời trang','🧣');

INSERT INTO products (category_id,name,description,price,is_featured) VALUES
(1,'Áo sơ mi trắng oxford','Vải cotton oxford dày dặn, form regular, dễ phối đồ đi làm và đi chơi.',350000,1),
(1,'Áo thun basic cổ tròn','Cotton 100%, mềm và thấm hút tốt, có nhiều màu.',180000,1),
(1,'Áo khoác denim','Denim wash nhẹ, túi ngực, phù hợp mọi mùa.',520000,0),
(2,'Quần jeans ống suông','Co giãn nhẹ, lưng cao, ống suông tôn dáng.',450000,1),
(2,'Quần tây slimfit','Vải tuyết mưa ít nhăn, phù hợp môi trường công sở.',420000,0),
(3,'Váy midi hoa nhí','Chất voan lụa nhẹ, có lớp lót, dáng xòe nữ tính.',390000,1),
(3,'Váy bodycon đen','Thun gân co giãn 4 chiều, ôm dáng gọn gàng.',330000,0),
(4,'Giày sneaker trắng','Đế cao su êm, da tổng hợp dễ lau chùi.',690000,1),
(4,'Sandal quai ngang','Đế mềm, quai chắc chắn, đi cả ngày không đau chân.',250000,0),
(5,'Túi tote vải canvas','Canvas dày, ngăn chính rộng, có khóa kéo.',220000,0),
(5,'Túi đeo chéo da','Da PU cao cấp, 2 ngăn, dây đeo điều chỉnh được.',480000,1),
(6,'Khăn len cổ','Len mềm, giữ ấm tốt, nhiều màu sắc.',150000,0);
