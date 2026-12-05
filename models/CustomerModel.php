<?php
declare(strict_types=1);

namespace App\Models;

use PDOException;
use Throwable;

final class CustomerModel extends Model
{
    /** @param array<string, mixed> $data */
    public function callOrBill(string $action, array $data): void
    {
        $table = filter_var($data['table'] ?? null, FILTER_VALIDATE_INT);
        if (!$table || !table_exists($this->db, (int)$table)) {
            fail('Choose an active table.');
        }
        if ($action === 'call') {
            $stmt = $this->db->prepare(
                "INSERT INTO table_calls (table_id) SELECT ? WHERE NOT EXISTS (SELECT 1 FROM table_calls WHERE table_id = ? AND status = 'open')"
            );
        } else {
            $stmt = $this->db->prepare(
                "INSERT INTO bill_requests (table_id) SELECT ? WHERE NOT EXISTS (SELECT 1 FROM bill_requests WHERE table_id = ? AND status = 'open')"
            );
        }
        $stmt->execute([(int)$table, (int)$table]);
    }

    /** @param array<string, mixed> $data */
    public function feedback(array $data): void
    {
        $rating = filter_var($data['rating'] ?? null, FILTER_VALIDATE_INT);
        $table = filter_var($data['table'] ?? null, FILTER_VALIDATE_INT);
        if (!$rating || $rating < 1 || $rating > 5 || !$table || !table_exists($this->db, (int)$table)) {
            fail('A valid table and rating from 1 to 5 are required.');
        }
        $name = trim((string)($data['name'] ?? 'Guest')) ?: 'Guest';
        $comment = trim((string)($data['comment'] ?? ''));
        if (mb_strlen($name) > 120 || mb_strlen($comment) > 2000) {
            fail('Feedback is too long.');
        }
        $stmt = $this->db->prepare(
            'INSERT INTO feedback (table_id, customer_name, rating, comment) VALUES (?, ?, ?, ?)'
        );
        $stmt->execute([(int)$table, $name, $rating, $comment]);
    }

    /** @param array<string, mixed> $data */
    public function deliveryRequest(array $data): array
    {
        $name = valid_text($data['name'] ?? null, 'Contact name', 120);
        $phone = valid_phone($data['phone'] ?? null);
        $address = valid_text($data['address'] ?? null, 'Delivery address', 500);
        $lat = $lng = null;
        if (($data['lat'] ?? null) !== null && ($data['lat'] ?? '') !== '' && ($data['lng'] ?? null) !== null && ($data['lng'] ?? '') !== '') {
            $lat = DriverModel::coordinate($data['lat'], -90, 90, 'Latitude');
            $lng = DriverModel::coordinate($data['lng'], -180, 180, 'Longitude');
        }
        $requestKey = valid_text($data['requestKey'] ?? null, 'Request key', 100);
        $requestedFor = $this->requestedFor($data['requestedFor'] ?? null);
        $customerNote = $this->customerNote($data['note'] ?? null);
        $items = $data['items'] ?? null;
        if (!is_array($items) || count($items) < 1 || count($items) > 50) {
            fail('A delivery request needs between 1 and 50 menu items.');
        }

        $db = $this->db;
        $db->beginTransaction();
        try {
            $existing = $db->prepare('SELECT id FROM customer_delivery_requests WHERE request_key = ?');
            $existing->execute([$requestKey]);
            $existingId = $existing->fetchColumn();
            if ($existingId) {
                $db->commit();
                return ['id' => (int)$existingId, 'duplicate' => true];
            }

            $normalized = [];
            $query = $db->prepare('SELECT m.name, m.is_available, c.name AS category FROM menu_items m JOIN categories c ON c.id = m.category_id WHERE m.id = ?');
            foreach ($items as $item) {
                if (!is_array($item) || !isset($item['id'], $item['quantity'])) {
                    fail('Each delivery item needs a menu item id and quantity.');
                }
                $itemId = filter_var($item['id'], FILTER_VALIDATE_INT);
                $quantity = filter_var($item['quantity'], FILTER_VALIDATE_INT);
                if (!$itemId || !$quantity || $quantity < 1 || $quantity > 20) {
                    fail('Delivery item ids and quantities are invalid.');
                }
                $query->execute([$itemId]);
                $menuItem = $query->fetch();
                if (!$menuItem || !(int)$menuItem['is_available']) {
                    fail('A selected item is sold out or no longer available.', 409);
                }
                if ($menuItem['category'] === 'Unlimited') {
                    fail('The unlimited promo is for dining in only and cannot be delivered.', 422);
                }
                $normalized[] = [
                    'id' => (int)$itemId, 'name' => $menuItem['name'], 'quantity' => (int)$quantity,
                ];
            }

            $stmt = $db->prepare(
                'INSERT INTO customer_delivery_requests (request_key,customer_name,phone,address,items_json,lat,lng,requested_for,customer_note) VALUES (?,?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([
                $requestKey,
                $name,
                $phone,
                $address,
                json_encode($normalized, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                $lat,
                $lng,
                $requestedFor,
                $customerNote,
            ]);
            $requestId = (int)$db->lastInsertId();
            $db->commit();
        } catch (PDOException $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $existing = $db->prepare('SELECT id FROM customer_delivery_requests WHERE request_key = ?');
            $existing->execute([$requestKey]);
            $existingId = $existing->fetchColumn();
            if ($existingId) {
                return ['id' => (int)$existingId, 'duplicate' => true];
            }
            throw $error;
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }

        return ['id' => $requestId, 'duplicate' => false];
    }

    /** @param array<string, mixed> $data */
    private function requestedFor(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        $date = is_string($value) ? \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value) : false;
        $errors = \DateTimeImmutable::getLastErrors();
        if (!$date || ($errors !== false && ($errors['warning_count'] || $errors['error_count'])) || $date->format('Y-m-d\TH:i') !== $value) {
            fail('Choose a valid delivery date and time, or leave it blank for as soon as possible.');
        }
        $now = new \DateTimeImmutable('now');
        if ($date < $now) {
            fail('The requested delivery time must be in the future.');
        }
        if ($date > $now->modify('+30 days')) {
            fail('Delivery can be scheduled up to 30 days ahead.');
        }

        return $date->format('Y-m-d H:i:00');
    }

    private function customerNote(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (!is_string($value)) {
            fail('Delivery notes must be text.');
        }
        $value = trim($value);
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ($length > 500) {
            fail('Delivery notes may not exceed 500 characters.');
        }

        return $value !== '' ? $value : null;
    }

    public function deliveryRequestStatus(array $data, int $staffId): void
    {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $status = $data['status'] ?? '';
        $allowed = [
            'pending' => ['confirmed', 'declined'],
            'confirmed' => ['preparing', 'declined'],
            'preparing' => ['ready', 'out_for_delivery', 'declined'],
            'ready' => ['out_for_delivery', 'declined'],
            'out_for_delivery' => ['delivered'],
        ];
        $current = $this->db->prepare('SELECT status FROM customer_delivery_requests WHERE id = ?');
        $current->execute([$id]);
        $previous = $current->fetchColumn();
        if (!$id || !$previous || !in_array($status, $allowed[$previous] ?? [], true)) {
            fail('That delivery request state transition is not allowed.', 409);
        }
        $this->db->prepare(
            'UPDATE customer_delivery_requests SET status = ?'
            . ($status === 'delivered' ? ', delivered_at = CURRENT_TIMESTAMP' : '')
            . ' WHERE id = ?'
        )->execute([$status, $id]);
        record_activity($this->db, $staffId, 'Updated customer delivery request #' . $id . ' to ' . $status);
    }
}
