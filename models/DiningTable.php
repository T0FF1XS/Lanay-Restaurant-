<?php
declare(strict_types=1);

namespace App\Models;

final class DiningTable extends Model
{
    public function exists(int $tableId): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM dining_tables WHERE id = ? AND is_active = 1');
        $stmt->execute([$tableId]);
        return (bool)$stmt->fetchColumn();
    }
}
