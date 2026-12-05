ALTER TABLE staff ADD COLUMN pin_hash VARCHAR(255) NULL;

CREATE TABLE IF NOT EXISTS login_attempts (
  id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ip VARCHAR(64) NOT NULL,
  role VARCHAR(20) NOT NULL,
  attempted_at INT UNSIGNED NOT NULL,
  KEY idx_login_attempts_ip (ip, attempted_at)
);
