CREATE TABLE roles (
    role_id INT AUTO_INCREMENT PRIMARY KEY,
    role_name VARCHAR(30) NOT NULL
);

CREATE TABLE users (
    user_id INT AUTO_INCREMENT PRIMARY KEY,
    role_id INT NOT NULL,
    name VARCHAR(60) NOT NULL,
    pin_hash VARCHAR(255) NOT NULL,
    is_active TINYINT NOT NULL DEFAULT 1,
    FOREIGN KEY (role_id) REFERENCES roles(role_id)
);

CREATE TABLE dining_tables (
    table_no INT PRIMARY KEY,
    seats INT NOT NULL DEFAULT 4
);

CREATE TABLE categories (
    category_id INT AUTO_INCREMENT PRIMARY KEY,
    category_name VARCHAR(40) NOT NULL
);

CREATE TABLE menu_items (
    item_id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    item_name VARCHAR(100) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    is_available TINYINT NOT NULL DEFAULT 1,
    portions_left INT NULL,
    FOREIGN KEY (category_id) REFERENCES categories(category_id),
    CHECK (price > 0),
    CHECK (portions_left IS NULL OR portions_left >= 0)
);

CREATE TABLE orders (
    order_id INT AUTO_INCREMENT PRIMARY KEY,
    table_no INT NOT NULL,
    user_id INT NOT NULL,
    guests INT NOT NULL DEFAULT 1,
    status VARCHAR(20) NOT NULL DEFAULT 'New',
    note VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    preparing_at DATETIME NULL,
    ready_at DATETIME NULL,
    served_at DATETIME NULL,
    paid_at DATETIME NULL,
    FOREIGN KEY (table_no) REFERENCES dining_tables(table_no),
    FOREIGN KEY (user_id) REFERENCES users(user_id),
    CHECK (guests > 0)
);

CREATE TABLE order_items (
    order_item_id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT NOT NULL,
    unit_price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(order_id),
    FOREIGN KEY (item_id) REFERENCES menu_items(item_id),
    CHECK (quantity > 0)
);

INSERT INTO roles (role_name) VALUES ('Waiter'), ('Kitchen'), ('Cashier'), ('Owner');

INSERT INTO dining_tables (table_no, seats) VALUES (1, 4), (2, 4), (3, 4), (4, 4), (5, 4), (6, 4), (7, 4), (8, 4), (9, 4), (10, 4);

INSERT INTO categories (category_name) VALUES ('Sushi'), ('Japanese'), ('Korean'), ('Italian'), ('Filipino'), ('Drinks');

INSERT INTO menu_items (category_id, item_name, price, is_available, portions_left) VALUES
(1, 'Salmon nigiri', 120.00, 1, 20),
(1, 'California maki', 180.00, 1, NULL),
(2, 'Chicken katsu curry', 210.00, 1, NULL),
(2, 'Gyoza', 95.00, 1, NULL),
(2, 'Tonkotsu ramen', 260.00, 0, 0),
(6, 'Iced matcha', 85.00, 1, NULL);
