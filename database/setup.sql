CREATE DATABASE IF NOT EXISTS e_commerce_data CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE e_commerce_data;

CREATE TABLE IF NOT EXISTS customers (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    email VARCHAR(254) NOT NULL UNIQUE,
    delivery_country ENUM('GB','IE') NOT NULL,
    order_currency ENUM('GBP','EUR') NOT NULL,
    completed_orders_count INT UNSIGNED NOT NULL DEFAULT 0,
    abandoned_orders_count INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL UNIQUE,
    description VARCHAR(300) NOT NULL,
    stock_quantity INT UNSIGNED NOT NULL DEFAULT 0,
    allow_out_of_stock BOOLEAN NOT NULL DEFAULT FALSE,
    category ENUM('Furniture','Electronics','Home') NULL,
    price_gbp_minor INT UNSIGNED NULL,
    price_eur_minor INT UNSIGNED NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS product_images (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    product_id INT UNSIGNED NOT NULL,
    image_url VARCHAR(500) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_product_images_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS discount_coupons (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    customer_id INT UNSIGNED NOT NULL,
    code VARCHAR(50) NOT NULL UNIQUE,
    discount_percentage DECIMAL(5,2) NOT NULL,
    category VARCHAR(100) NULL,
    expires_at DATETIME NOT NULL,
    CONSTRAINT fk_coupon_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS orders (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    customer_id INT UNSIGNED NOT NULL,
    currency ENUM('GBP','EUR') NOT NULL,
    subtotal INT UNSIGNED NOT NULL,
    discount_amount INT UNSIGNED NOT NULL DEFAULT 0,
    tax_amount INT UNSIGNED NOT NULL DEFAULT 0,
    total_amount INT UNSIGNED NOT NULL,
    status VARCHAR(50) NOT NULL DEFAULT 'pending',
    payment_status VARCHAR(50) NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_orders_customer FOREIGN KEY (customer_id) REFERENCES customers(id)
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id INT UNSIGNED PRIMARY KEY AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    quantity INT UNSIGNED NOT NULL,
    unit_price INT UNSIGNED NOT NULL,
    total_price INT UNSIGNED NOT NULL,
    CONSTRAINT fk_order_items_order FOREIGN KEY (order_id) REFERENCES orders(id),
    CONSTRAINT fk_order_items_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

INSERT INTO customers (id, name, email, delivery_country, order_currency)
VALUES
    (1, 'Alex', 'alex_email@gmail.com', 'GB', 'EUR')
ON DUPLICATE KEY UPDATE name = VALUES(name), email = VALUES(email);

INSERT INTO discount_coupons (customer_id, code, discount_percentage, category, expires_at)
VALUES
    (1, 'SAVE10', 10.00, NULL, '2027-12-31 23:59:59'),
    (1, 'FURN20', 20.00, 'Furniture', '2027-12-31 23:59:59'),
    (1, 'EXPIRED10', 10.00, NULL, '2020-01-01 00:00:00')
ON DUPLICATE KEY UPDATE expires_at = VALUES(expires_at);
