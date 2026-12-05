-- Run once in phpMyAdmin -> lanay -> SQL tab (only needed if setup.php did not already fill them).
-- Gives every table without a QR token a random 64-character token.
UPDATE dining_tables
SET access_token = CONCAT(REPLACE(UUID(),'-',''), REPLACE(UUID(),'-',''))
WHERE access_token IS NULL OR access_token = '';
