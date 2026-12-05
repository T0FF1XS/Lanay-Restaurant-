SET @lanay_has_requested_for = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_delivery_requests' AND COLUMN_NAME = 'requested_for'
);
SET @lanay_sql = IF(
  @lanay_has_requested_for = 0,
  'ALTER TABLE customer_delivery_requests ADD COLUMN requested_for DATETIME NULL DEFAULT NULL',
  'SELECT 1'
);
PREPARE lanay_migration_stmt FROM @lanay_sql;
EXECUTE lanay_migration_stmt;
DEALLOCATE PREPARE lanay_migration_stmt;

SET @lanay_has_customer_note = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'customer_delivery_requests' AND COLUMN_NAME = 'customer_note'
);
SET @lanay_sql = IF(
  @lanay_has_customer_note = 0,
  'ALTER TABLE customer_delivery_requests ADD COLUMN customer_note VARCHAR(500) NULL',
  'SELECT 1'
);
PREPARE lanay_migration_stmt FROM @lanay_sql;
EXECUTE lanay_migration_stmt;
DEALLOCATE PREPARE lanay_migration_stmt;
