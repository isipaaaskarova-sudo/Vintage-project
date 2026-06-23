CREATE DATABASE IF NOT EXISTS `Магазин винтажной одежды`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `Магазин винтажной одежды`;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    first_name VARCHAR(100) NOT NULL,
    last_name VARCHAR(100) DEFAULT '',
    city VARCHAR(100) DEFAULT '',
    phone VARCHAR(20) DEFAULT '',
    address TEXT,
    role ENUM('user', 'admin') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    description TEXT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    description TEXT,
    category VARCHAR(100),
    brand VARCHAR(100),
    size VARCHAR(20),
    year INT,
    price DECIMAL(10, 2) NOT NULL,
    stock_quantity INT DEFAULT 0,
    image_url VARCHAR(500) DEFAULT '',
    production_year INT,
    `condition` VARCHAR(50) DEFAULT 'good',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    total_amount DECIMAL(10, 2) NOT NULL,
    status ENUM('new', 'processing', 'shipped', 'delivered', 'cancelled') DEFAULT 'new',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS favorites (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY unique_favorite (user_id, product_id),
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS reviews (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    product_id INT NOT NULL,
    rating TINYINT NOT NULL CHECK (rating BETWEEN 1 AND 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE OR REPLACE VIEW v_clothing_by_year AS
SELECT
    id AS id_product,
    name,
    price,
    production_year,
    `condition`
FROM products
WHERE production_year = 1990;

INSERT INTO users (email, password_hash, first_name, last_name, city, role)
VALUES ('admin@lunie.com', '$2y$10$m1pAGacnY5valGt9mfWDDuipCIeZmu1MLe6Ur5N.88ktwxW3K6m7y', 'Админ', 'Lunie', 'Москва', 'admin')
ON DUPLICATE KEY UPDATE email = email;

INSERT INTO categories (name, description) VALUES
('Топы', 'Винтажные топы и блузки'),
('Юбки', 'Винтажные юбки'),
('Сумки', 'Дизайнерские сумки'),
('Футболки', 'Винтажные футболки')
ON DUPLICATE KEY UPDATE name = name;

INSERT INTO products (name, description, category, brand, size, year, price, stock_quantity, image_url, production_year, `condition`) VALUES
('Винтажный топ с завязками', 'Нежный топ в винтажном стиле', 'Топы', 'Vintage', 'M', 1990, 2300.00, 5, 'img/топ 1.jpg', 1990, 'good'),
('Блузка с кружевом', 'Кружевная блузка', 'Топы', 'Chanel', 'S', 1985, 1500.00, 3, 'img/кофта 3.jpg', 1985, 'excellent'),
('Сиреневая сумочка Louis Vuitton', 'Редкая винтажная сумка', 'Сумки', 'Louis Vuitton', 'S', 1992, 4200.00, 1, 'img/сумка 5.jpg', 1992, 'good')
ON DUPLICATE KEY UPDATE name = name;
