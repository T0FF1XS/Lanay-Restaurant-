-- Delivery drivers: driver role, destination coordinates, assignment and live location.
ALTER TABLE staff MODIFY COLUMN role ENUM('waiter','kitchen','cashier','owner','driver') NOT NULL;

SET @lanay_has_delivery_lat = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_delivery_requests' AND COLUMN_NAME = 'lat'
);
SET @lanay_sql = IF(
  @lanay_has_delivery_lat = 0,
  'ALTER TABLE customer_delivery_requests ADD COLUMN lat DECIMAL(9,6) NULL',
  'SELECT 1'
);
PREPARE lanay_migration_stmt FROM @lanay_sql;
EXECUTE lanay_migration_stmt;
DEALLOCATE PREPARE lanay_migration_stmt;

SET @lanay_has_delivery_lng = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_delivery_requests' AND COLUMN_NAME = 'lng'
);
SET @lanay_sql = IF(
  @lanay_has_delivery_lng = 0,
  'ALTER TABLE customer_delivery_requests ADD COLUMN lng DECIMAL(9,6) NULL',
  'SELECT 1'
);
PREPARE lanay_migration_stmt FROM @lanay_sql;
EXECUTE lanay_migration_stmt;
DEALLOCATE PREPARE lanay_migration_stmt;

SET @lanay_has_delivery_driver_id = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_delivery_requests' AND COLUMN_NAME = 'driver_id'
);
SET @lanay_sql = IF(
  @lanay_has_delivery_driver_id = 0,
  'ALTER TABLE customer_delivery_requests ADD COLUMN driver_id BIGINT UNSIGNED NULL',
  'SELECT 1'
);
PREPARE lanay_migration_stmt FROM @lanay_sql;
EXECUTE lanay_migration_stmt;
DEALLOCATE PREPARE lanay_migration_stmt;

SET @lanay_has_delivery_picked_up_at = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_delivery_requests' AND COLUMN_NAME = 'picked_up_at'
);
SET @lanay_sql = IF(
  @lanay_has_delivery_picked_up_at = 0,
  'ALTER TABLE customer_delivery_requests ADD COLUMN picked_up_at TIMESTAMP NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE lanay_migration_stmt FROM @lanay_sql;
EXECUTE lanay_migration_stmt;
DEALLOCATE PREPARE lanay_migration_stmt;

SET @lanay_has_delivery_delivered_at = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_delivery_requests' AND COLUMN_NAME = 'delivered_at'
);
SET @lanay_sql = IF(
  @lanay_has_delivery_delivered_at = 0,
  'ALTER TABLE customer_delivery_requests ADD COLUMN delivered_at TIMESTAMP NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE lanay_migration_stmt FROM @lanay_sql;
EXECUTE lanay_migration_stmt;
DEALLOCATE PREPARE lanay_migration_stmt;

SET @lanay_has_delivery_delivery_note = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_delivery_requests' AND COLUMN_NAME = 'delivery_note'
);
SET @lanay_sql = IF(
  @lanay_has_delivery_delivery_note = 0,
  'ALTER TABLE customer_delivery_requests ADD COLUMN delivery_note VARCHAR(500) NULL',
  'SELECT 1'
);
PREPARE lanay_migration_stmt FROM @lanay_sql;
EXECUTE lanay_migration_stmt;
DEALLOCATE PREPARE lanay_migration_stmt;

CREATE TABLE IF NOT EXISTS driver_locations (
  staff_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  lat DECIMAL(9,6) NOT NULL,
  lng DECIMAL(9,6) NOT NULL,
  accuracy_m INT UNSIGNED NULL,
  updated_ts INT UNSIGNED NOT NULL,
  CONSTRAINT fk_driver_location_staff FOREIGN KEY (staff_id) REFERENCES staff(id) ON DELETE CASCADE
);
