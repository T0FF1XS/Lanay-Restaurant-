<?php
declare(strict_types=1);

namespace App\Models;

/**
 * Delivery dispatch for riders: which deliveries can be taken, who has what,
 * and the rider's last known location.
 */
final class DriverModel extends Model
{
    private const COLUMNS = 'r.id, r.customer_name, r.phone, r.address, r.items_json, r.status, r.created_at,
        r.lat, r.lng, r.driver_id, r.delivery_note, r.requested_for, r.customer_note, s.name AS driver_name';

    /** @return array<string, mixed> */
    private function present(array $row): array
    {
        return [
            'id' => (int)$row['id'],
            'name' => $row['customer_name'],
            'phone' => $row['phone'],
            'address' => $row['address'],
            'items' => json_decode((string)$row['items_json'], true) ?: [],
            'status' => $row['status'],
            'createdAt' => $row['created_at'],
            'lat' => $row['lat'] === null ? null : (float)$row['lat'],
            'lng' => $row['lng'] === null ? null : (float)$row['lng'],
            'driverId' => $row['driver_id'] === null ? null : (int)$row['driver_id'],
            'driver' => $row['driver_name'] ?? null,
            'note' => $row['delivery_note'] ?? '',
            'requestedFor' => $row['requested_for'] ?? null,
            'customerNote' => $row['customer_note'] ?? '',
        ];
    }

    /** @return array{upcoming: array, available: array, mine: array, done: array} */
    public function board(int $staffId): array
    {
        $base = 'SELECT ' . self::COLUMNS . ' FROM customer_delivery_requests r
                 LEFT JOIN staff s ON s.id = r.driver_id ';

        $upcoming = $this->db->query($base . "WHERE r.status = 'preparing' AND r.driver_id IS NULL ORDER BY r.id")->fetchAll();
        $available = $this->db->query($base . "WHERE r.status = 'ready' AND r.driver_id IS NULL ORDER BY r.id")->fetchAll();

        $mine = $this->db->prepare($base . "WHERE r.status = 'out_for_delivery' AND r.driver_id = ? ORDER BY r.id");
        $mine->execute([$staffId]);

        $done = $this->db->prepare(
            $base . "WHERE r.status = 'delivered' AND r.driver_id = ? ORDER BY r.delivered_at DESC, r.id DESC LIMIT 15"
        );
        $done->execute([$staffId]);

        $map = fn(array $rows): array => array_map(fn(array $row): array => $this->present($row), $rows);

        return [
            'upcoming' => $map($upcoming),
            'available' => $map($available),
            'mine' => $map($mine->fetchAll()),
            'done' => $map($done->fetchAll()),
        ];
    }

    public function pickUp(int $id, int $staffId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE customer_delivery_requests
             SET status = 'out_for_delivery', driver_id = ?, picked_up_at = CURRENT_TIMESTAMP
             WHERE id = ? AND driver_id IS NULL AND status = 'ready'"
        );
        $stmt->execute([$staffId, $id]);
        if (!$stmt->rowCount()) {
            fail('This delivery was already taken or is not ready for pickup.', 409);
        }
        record_activity($this->db, $staffId, 'Picked up delivery request #' . $id);
    }

    public function deliver(int $id, int $staffId, string $note): void
    {
        $stmt = $this->db->prepare(
            "UPDATE customer_delivery_requests
             SET status = 'delivered', delivered_at = CURRENT_TIMESTAMP, delivery_note = ?
             WHERE id = ? AND driver_id = ? AND status = 'out_for_delivery'"
        );
        $stmt->execute([$note === '' ? null : $note, $id, $staffId]);
        if (!$stmt->rowCount()) {
            fail('This delivery is not assigned to you or is already closed.', 409);
        }
        record_activity($this->db, $staffId, 'Delivered request #' . $id);
    }

    public function release(int $id, int $staffId): void
    {
        $stmt = $this->db->prepare(
            "UPDATE customer_delivery_requests
             SET status = 'ready', driver_id = NULL, picked_up_at = NULL
             WHERE id = ? AND driver_id = ? AND status = 'out_for_delivery'"
        );
        $stmt->execute([$id, $staffId]);
        if (!$stmt->rowCount()) {
            fail('This delivery is not assigned to you.', 409);
        }
        record_activity($this->db, $staffId, 'Returned delivery request #' . $id . ' to the queue');
    }

    public function saveDestination(int $id, int $staffId, mixed $lat, mixed $lng): void
    {
        $lat = self::coordinate($lat, -90, 90, 'Latitude');
        $lng = self::coordinate($lng, -180, 180, 'Longitude');
        $stmt = $this->db->prepare(
            "UPDATE customer_delivery_requests SET lat = ?, lng = ?
             WHERE id = ? AND status IN ('preparing','ready','out_for_delivery')
               AND (driver_id IS NULL OR driver_id = ?)"
        );
        $stmt->execute([$lat, $lng, $id, $staffId]);
        $check = $this->db->prepare('SELECT 1 FROM customer_delivery_requests WHERE id = ?');
        $check->execute([$id]);
        if (!$check->fetchColumn()) {
            fail('Delivery not found.', 404);
        }
    }

    public function saveLocation(int $staffId, mixed $lat, mixed $lng, mixed $accuracy): void
    {
        $lat = self::coordinate($lat, -90, 90, 'Latitude');
        $lng = self::coordinate($lng, -180, 180, 'Longitude');
        $accuracy = is_numeric($accuracy) ? max(0, min(100000, (int)round((float)$accuracy))) : null;

        $update = $this->db->prepare(
            'UPDATE driver_locations SET lat = ?, lng = ?, accuracy_m = ?, updated_ts = ? WHERE staff_id = ?'
        );
        $update->execute([$lat, $lng, $accuracy, time(), $staffId]);
        $exists = $this->db->prepare('SELECT 1 FROM driver_locations WHERE staff_id = ?');
        $exists->execute([$staffId]);
        if (!$exists->fetchColumn()) {
            $this->db->prepare(
                'INSERT INTO driver_locations (staff_id, lat, lng, accuracy_m, updated_ts) VALUES (?,?,?,?,?)'
            )->execute([$staffId, $lat, $lng, $accuracy, time()]);
        }
    }

    /** Owner view: where a delivery is going and where its rider last reported. */
    public function track(int $id): array
    {
        $stmt = $this->db->prepare(
            'SELECT ' . self::COLUMNS . ' FROM customer_delivery_requests r
             LEFT JOIN staff s ON s.id = r.driver_id WHERE r.id = ?'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        if (!$row) {
            fail('Delivery not found.', 404);
        }
        $delivery = $this->present($row);

        $location = null;
        if ($delivery['driverId'] !== null) {
            $loc = $this->db->prepare('SELECT lat, lng, accuracy_m, updated_ts FROM driver_locations WHERE staff_id = ?');
            $loc->execute([$delivery['driverId']]);
            $found = $loc->fetch();
            if ($found) {
                $location = [
                    'lat' => (float)$found['lat'],
                    'lng' => (float)$found['lng'],
                    'accuracy' => $found['accuracy_m'] === null ? null : (int)$found['accuracy_m'],
                    'ageSeconds' => max(0, time() - (int)$found['updated_ts']),
                ];
            }
        }

        return ['delivery' => $delivery, 'location' => $location];
    }

    public static function coordinate(mixed $value, float $min, float $max, string $label): float
    {
        if (!is_numeric($value)) {
            fail($label . ' is invalid.', 422);
        }
        $number = (float)$value;
        if ($number < $min || $number > $max) {
            fail($label . ' is out of range.', 422);
        }

        return round($number, 6);
    }
}
