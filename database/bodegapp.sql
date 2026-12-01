CREATE DATABASE IF NOT EXISTS bodegapp CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bodegapp;

CREATE TABLE IF NOT EXISTS users (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(60) NOT NULL UNIQUE,
  full_name VARCHAR(120) NOT NULL,
  password_hash VARCHAR(255) NOT NULL,
  role ENUM('admin','seller') NOT NULL DEFAULT 'seller',
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS categories (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(100) NOT NULL UNIQUE,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  category_id INT UNSIGNED NOT NULL,
  code VARCHAR(30) NOT NULL UNIQUE,
  name VARCHAR(160) NOT NULL,
  price DECIMAL(12,2) NOT NULL,
  cost DECIMAL(12,2) NOT NULL DEFAULT 0,
  stock INT UNSIGNED NOT NULL DEFAULT 0,
  minimum_stock INT UNSIGNED NOT NULL DEFAULT 15,
  active TINYINT(1) NOT NULL DEFAULT 1,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_products_category FOREIGN KEY (category_id) REFERENCES categories(id),
  INDEX idx_products_category_active (category_id, active),
  INDEX idx_products_stock (stock, minimum_stock)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sales (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_number VARCHAR(24) NULL UNIQUE,
  user_id INT UNSIGNED NOT NULL,
  total DECIMAL(12,2) NOT NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_sales_user FOREIGN KEY (user_id) REFERENCES users(id),
  INDEX idx_sales_created (created_at)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS sale_items (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  sale_id BIGINT UNSIGNED NOT NULL,
  product_id INT UNSIGNED NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  unit_price DECIMAL(12,2) NOT NULL,
  unit_cost DECIMAL(12,2) NOT NULL,
  subtotal DECIMAL(12,2) NOT NULL,
  CONSTRAINT fk_items_sale FOREIGN KEY (sale_id) REFERENCES sales(id),
  CONSTRAINT fk_items_product FOREIGN KEY (product_id) REFERENCES products(id),
  INDEX idx_items_sale (sale_id),
  INDEX idx_items_product (product_id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS stock_movements (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  product_id INT UNSIGNED NOT NULL,
  user_id INT UNSIGNED NOT NULL,
  movement_type ENUM('IN','OUT') NOT NULL,
  quantity INT UNSIGNED NOT NULL,
  note VARCHAR(160) NULL,
  sale_id BIGINT UNSIGNED NULL,
  created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_movements_product FOREIGN KEY (product_id) REFERENCES products(id),
  CONSTRAINT fk_movements_user FOREIGN KEY (user_id) REFERENCES users(id),
  CONSTRAINT fk_movements_sale FOREIGN KEY (sale_id) REFERENCES sales(id),
  INDEX idx_movements_product_date (product_id, created_at),
  INDEX idx_movements_date (created_at)
) ENGINE=InnoDB;

INSERT IGNORE INTO users (id, username, full_name, password_hash, role) VALUES
(1, 'vendedor01', 'Vendedor de demostración', '$2y$10$CDl1Kr7j1JylQob7XxxQG.YZRi9CLSXRs9HSu4LJN3kPEaEXgWyQS', 'admin');

INSERT IGNORE INTO categories (id, name) VALUES
(1, 'Electrónica'), (2, 'Hogar'), (3, 'Electrodomésticos'), (4, 'Accesorios');

INSERT IGNORE INTO products (id, category_id, code, name, price, cost, stock, minimum_stock) VALUES
(1, 1, 'P001', 'Laptop Lenovo IdeaPad', 100.00, 70.00, 150, 15),
(2, 2, 'P002', 'Lavadora automática', 250.50, 180.00, 230, 15),
(3, 2, 'P003', 'Licuadora Oster', 50.75, 35.00, 80, 15),
(4, 1, 'P004', 'Audífonos inalámbricos', 89.90, 62.00, 12, 15),
(5, 3, 'P005', 'Cafetera eléctrica', 120.00, 84.00, 34, 15),
(6, 4, 'P006', 'Mouse inalámbrico', 45.00, 31.50, 46, 15);

INSERT IGNORE INTO sales (id, sale_number, user_id, total, created_at) VALUES
(1, 'V-0246', 1, 250.50, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 3 DAY)),
(2, 'V-0247', 1, 120.00, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 2 DAY)),
(3, 'V-0248', 1, 200.00, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 DAY)),
(4, 'V-0249', 1, 200.00, CURRENT_TIMESTAMP);

INSERT IGNORE INTO sale_items (id, sale_id, product_id, quantity, unit_price, unit_cost, subtotal) VALUES
(1, 1, 2, 1, 250.50, 180.00, 250.50),
(2, 2, 5, 1, 120.00, 84.00, 120.00),
(3, 3, 1, 2, 100.00, 70.00, 200.00),
(4, 4, 1, 2, 100.00, 70.00, 200.00);

INSERT IGNORE INTO stock_movements (id, product_id, user_id, movement_type, quantity, note, sale_id, created_at) VALUES
(1, 2, 1, 'OUT', 1, 'Venta V-0246', 1, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 3 DAY)),
(2, 5, 1, 'OUT', 1, 'Venta V-0247', 2, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 2 DAY)),
(3, 1, 1, 'OUT', 2, 'Venta V-0248', 3, DATE_SUB(CURRENT_TIMESTAMP, INTERVAL 1 DAY)),
(4, 1, 1, 'OUT', 2, 'Venta V-0249', 4, CURRENT_TIMESTAMP);
