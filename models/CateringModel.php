<?php
declare(strict_types=1);

namespace App\Models;

use DateTimeImmutable;
use PDOException;
use Throwable;

final class CateringModel extends Model
{
    public function inquire(array $data): array
    {
        [$name, $phone, $eventDate, $guests, $requirements] = $this->validFields($data);
        $requestKey = valid_text($data['requestKey'] ?? null, 'Request key', 100);
        $existingId = $this->idForKey($requestKey);
        if ($existingId) {
            return ['id' => $existingId, 'duplicate' => true];
        }
        $items = $this->validItems($data['items'] ?? null);

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO catering_inquiries (request_key,source,customer_name,phone,event_date,guest_count,requirements) VALUES (?,?,?,?,?,?,?)'
            );
            $stmt->execute([$requestKey, 'online', $name, $phone, $eventDate, $guests, $requirements]);
            $inquiryId = (int)$this->db->lastInsertId();
            $this->saveItems($inquiryId, $items);
            $this->db->commit();
        } catch (PDOException $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            $existingId = $this->idForKey($requestKey);
            if ($existingId) {
                return ['id' => $existingId, 'duplicate' => true];
            }
            throw $error;
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        return ['id' => $inquiryId, 'duplicate' => false];
    }

    public function staffCreate(array $data, int $staffId): int
    {
        [$name, $phone, $eventDate, $guests, $requirements] = $this->validFields($data);
        $items = $this->validItems($data['items'] ?? null);
        $notes = $this->validNotes($data['followUpNotes'] ?? '');
        $requestKey = 'staff-' . bin2hex(random_bytes(16));

        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO catering_inquiries (request_key,source,customer_name,phone,event_date,guest_count,requirements,follow_up_notes) VALUES (?,?,?,?,?,?,?,?)'
            );
            $stmt->execute([$requestKey, 'staff', $name, $phone, $eventDate, $guests, $requirements, $notes !== '' ? $notes : null]);
            $inquiryId = (int)$this->db->lastInsertId();
            $this->saveItems($inquiryId, $items);
            record_activity($this->db, $staffId, 'Added staff catering inquiry #' . $inquiryId);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }

        return $inquiryId;
    }

    public function update(array $data, int $staffId): void
    {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            fail('A valid catering inquiry id is required.');
        }
        $current = $this->db->prepare('SELECT status, follow_up_notes FROM catering_inquiries WHERE id = ?');
        $current->execute([$id]);
        $previous = $current->fetch();
        if (!$previous) {
            fail('Catering inquiry not found.', 404);
        }
        $status = $data['status'] ?? $previous['status'];
        $notes = $data['followUpNotes'] ?? $previous['follow_up_notes'] ?? '';
        $allowedStatuses = ['new', 'contacted', 'quoted', 'confirmed', 'declined'];
        if ($previous['status'] === 'completed') {
            $allowedStatuses[] = 'completed';
        }
        if (!is_string($status) || !in_array($status, $allowedStatuses, true)) {
            fail('Choose New, Contacted, Quoted, Confirmed, or Declined.');
        }
        $notes = $this->validNotes($notes);

        $this->db->beginTransaction();
        try {
            $update = $this->db->prepare('UPDATE catering_inquiries SET status = ?, follow_up_notes = ? WHERE id = ?');
            $update->execute([$status, $notes !== '' ? $notes : null, $id]);
            record_activity($this->db, $staffId, 'Updated catering inquiry #' . $id . ' to ' . $status);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function itemsByInquiry(array $inquiryIds): array
    {
        if (!$inquiryIds) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($inquiryIds), '?'));
        $stmt = $this->db->prepare(
            'SELECT catering_inquiry_id, item_name, quantity
             FROM catering_inquiry_items WHERE catering_inquiry_id IN (' . $placeholders . ')
             ORDER BY catering_inquiry_id, id'
        );
        $stmt->execute($inquiryIds);
        $items = [];
        foreach ($stmt->fetchAll() as $row) {
            $items[(int)$row['catering_inquiry_id']][] = [$row['item_name'], (int)$row['quantity']];
        }

        return $items;
    }

    private function idForKey(string $requestKey): int
    {
        $stmt = $this->db->prepare('SELECT id FROM catering_inquiries WHERE request_key = ?');
        $stmt->execute([$requestKey]);

        return (int)$stmt->fetchColumn();
    }

    private function validFields(array $data): array
    {
        $name = valid_text($data['name'] ?? null, 'Contact name', 120);
        $phone = valid_phone($data['phone'] ?? null);
        $eventDate = $data['eventDate'] ?? null;
        $guests = filter_var($data['guestCount'] ?? null, FILTER_VALIDATE_INT);
        $requirements = valid_text($data['requirements'] ?? null, 'Event requirements', 3000);
        $date = is_string($eventDate) ? DateTimeImmutable::createFromFormat('!Y-m-d', $eventDate) : false;
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (!$date || ($dateErrors !== false && ($dateErrors['warning_count'] || $dateErrors['error_count']))
            || $date->format('Y-m-d') !== $eventDate || $eventDate < date('Y-m-d')
        ) {
            fail('Choose a valid event date today or later.');
        }
        if (!$guests || $guests < 1 || $guests > 10000) {
            fail('Guest count must be between 1 and 10000.');
        }

        return [$name, $phone, $eventDate, $guests, $requirements];
    }

    private function validItems(mixed $items): array
    {
        if (!is_array($items) || count($items) < 1 || count($items) > 50) {
            fail('A catering inquiry needs between 1 and 50 menu items.');
        }

        $normalized = [];
        $seen = [];
        $query = $this->db->prepare('SELECT m.id, m.name, m.is_available, c.name AS category FROM menu_items m JOIN categories c ON c.id = m.category_id WHERE m.id = ?');
        foreach ($items as $item) {
            if (!is_array($item) || !isset($item['id'], $item['quantity'])) {
                fail('Each catering item needs a menu item id and quantity.');
            }
            $itemId = filter_var($item['id'], FILTER_VALIDATE_INT);
            $quantity = filter_var($item['quantity'], FILTER_VALIDATE_INT);
            if (!$itemId || !$quantity || $quantity < 1 || $quantity > 10000 || isset($seen[$itemId])) {
                fail('Catering item ids must be unique and quantities must be between 1 and 10000.');
            }
            $query->execute([$itemId]);
            $menuItem = $query->fetch();
            if (!$menuItem || !(int)$menuItem['is_available']) {
                fail('A selected catering item is sold out or no longer available.', 409);
            }
            if ($menuItem['category'] === 'Unlimited') {
                fail('The unlimited promo is for dining in only and cannot be added to catering.', 422);
            }
            $seen[$itemId] = true;
            $normalized[] = ['id' => (int)$itemId, 'name' => $menuItem['name'], 'quantity' => (int)$quantity];
        }

        return $normalized;
    }

    private function saveItems(int $inquiryId, array $items): void
    {
        $insert = $this->db->prepare(
            'INSERT INTO catering_inquiry_items (catering_inquiry_id,menu_item_id,item_name,quantity) VALUES (?,?,?,?)'
        );
        foreach ($items as $item) {
            $insert->execute([$inquiryId, $item['id'], $item['name'], $item['quantity']]);
        }
    }

    private function validNotes(mixed $notes): string
    {
        if (!is_string($notes)) {
            fail('Follow-up notes must be text.');
        }
        $notes = trim($notes);
        $length = function_exists('mb_strlen') ? mb_strlen($notes, 'UTF-8') : strlen($notes);
        if ($length > 3000) {
            fail('Follow-up notes may not exceed 3000 characters.');
        }

        return $notes;
    }
}
