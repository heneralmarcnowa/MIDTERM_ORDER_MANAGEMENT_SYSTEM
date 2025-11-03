
-- Users table
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'superadmin') NOT NULL DEFAULT 'admin',
    full_name VARCHAR(100) NOT NULL,
    email VARCHAR(100),
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT NULL,
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (created_by) REFERENCES users(id),
    INDEX idx_role (role),
    INDEX idx_active (is_active)
);

-- Products table
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    image VARCHAR(255) NOT NULL,
    category ENUM('coffee', 'food', 'dessert') NOT NULL,
    description TEXT,
    added_by INT NOT NULL,
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (added_by) REFERENCES users(id),
    INDEX idx_category (category),
    INDEX idx_active (date_added)
);

-- Transactions table
CREATE TABLE transactions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_number VARCHAR(50) NOT NULL UNIQUE,
    total_amount DECIMAL(10, 2) NOT NULL,
    payment_amount DECIMAL(10, 2) NOT NULL,
    change_amount DECIMAL(10, 2) NOT NULL,
    cashier_id INT NOT NULL,
    date_added TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (cashier_id) REFERENCES users(id),
    INDEX idx_date (date_added),
    INDEX idx_cashier (cashier_id)
);

-- Transaction items table
CREATE TABLE transaction_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    transaction_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL,
    price DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    FOREIGN KEY (transaction_id) REFERENCES transactions(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id),
    INDEX idx_transaction (transaction_id)
);


INSERT INTO users (username, password, role, full_name, email, is_active, created_by)
VALUES ('admin', 'adminadmin123', 'admin', 'Admin User', 'admin@coffeelab.com', 1, NULL);

INSERT INTO users (username, password, role, full_name, email, is_active, created_by)
VALUES ('superuser', 'adminadmin123', 'superadmin', 'Super User', 'superuser@coffeelab.com', 1, NULL);
