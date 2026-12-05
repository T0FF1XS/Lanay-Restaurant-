<?php
declare(strict_types=1);

namespace App\Models;

final class Activity extends Model
{
    public function record(?int $staffId, string $message): void
    {
        $stmt = $this->db->prepare('INSERT INTO activity_log (staff_id, action) VALUES (?, ?)');
        $stmt->execute([$staffId, $message]);
    }
}
