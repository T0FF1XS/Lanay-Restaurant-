ALTER TABLE dining_tables ADD COLUMN access_token VARCHAR(64) NULL;

UPDATE dining_tables
SET access_token = CONCAT(REPLACE(UUID(), '-', ''), LEFT(REPLACE(UUID(), '-', ''), 32))
WHERE access_token IS NULL OR access_token = '';

CREATE TABLE IF NOT EXISTS rate_limits (
  limit_key VARCHAR(191) NOT NULL PRIMARY KEY,
  hits INT UNSIGNED NOT NULL DEFAULT 0,
  window_start INT UNSIGNED NOT NULL
);
