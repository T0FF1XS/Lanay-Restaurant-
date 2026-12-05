<?php
declare(strict_types=1);

namespace App\Models;

final class OwnerRequestModel extends Model
{
    /** @param array<string, mixed> $data */
    public function deliveryStatus(array $data, int $staffId): void
    {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $status = $data['status'] ?? '';
        if (!$id || !in_array($status, ['preparing', 'ready', 'delivered', 'cancelled'], true)) {
            fail('Delivery id or status is invalid.');
        }

        $current = $this->db->prepare('SELECT status FROM deliveries WHERE id = ?');
        $current->execute([$id]);
        $previous = $current->fetchColumn();
        $next = ['preparing' => 'ready', 'ready' => 'delivered'];
        if (!$previous || ($next[$previous] ?? null) !== $status) {
            fail('That delivery state transition is not allowed.', 409);
        }
        $stmt = $this->db->prepare('UPDATE deliveries SET status = ? WHERE id = ?');
        $stmt->execute([$status, $id]);
        if (!$stmt->rowCount()) {
            fail('Delivery not found or unchanged.', 404);
        }
        record_activity($this->db, $staffId, 'Updated delivery #' . $id);
    }

    /** @param array<string, mixed> $data */
    public function deliveryCreate(array $data, int $staffId): int
    {
        $name = valid_text($data['name'] ?? null, 'Delivery name', 120);
        $details = valid_text($data['details'] ?? null, 'Delivery details', 1000);
        $stmt = $this->db->prepare('INSERT INTO deliveries (name,details) VALUES (?,?)');
        $stmt->execute([$name, $details]);
        $id = (int)$this->db->lastInsertId();
        record_activity($this->db, $staffId, 'Created delivery ' . $name);
        return $id;
    }
}
