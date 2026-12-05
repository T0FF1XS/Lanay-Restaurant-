<?php
declare(strict_types=1);

namespace App\Models;

final class SettingModel extends Model
{
    /** @param array<string, mixed> $data */
    public function update(array $data, int $staffId): void
    {
        $key = (string)($data['key'] ?? '');
        $value = (string)($data['value'] ?? '');
        if (!in_array($key, ['vat', 'sound', 'backup', 'qr'], true) || !in_array($value, ['0', '1'], true)) {
            fail('Setting value is invalid.');
        }

        $stmt = $this->driver() === 'sqlite'
            ? $this->db->prepare(
                'INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON CONFLICT(setting_key) DO UPDATE SET setting_value = excluded.setting_value'
            )
            : $this->db->prepare(
                'INSERT INTO settings (setting_key,setting_value) VALUES (?,?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
        $stmt->execute([$key, $value]);
        record_activity($this->db, $staffId, 'Changed setting ' . $key);
    }
}
