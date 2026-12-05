ALTER TABLE orders MODIFY status ENUM('pending','new','preparing','ready','served','paid','cancelled','refunded') NOT NULL DEFAULT 'new';
