<?php
declare(strict_types=1);

namespace App\Models;

final class CustomerRequestModel extends Model
{
    private const TYPES = [
        'delivery' => ['table' => 'customer_delivery_requests', 'column' => 'delivery_request_id'],
        'catering' => ['table' => 'catering_inquiries', 'column' => 'catering_inquiry_id'],
    ];

    public function messages(string $type, array $requestIds): array
    {
        if (!isset(self::TYPES[$type]) || !$requestIds) {
            return [];
        }
        $column = self::TYPES[$type]['column'];
        $placeholders = implode(',', array_fill(0, count($requestIds), '?'));
        $stmt = $this->db->prepare(
            'SELECT ' . $column . ' AS request_id, sender, message, created_at
             FROM customer_request_messages WHERE ' . $column . ' IN (' . $placeholders . ') ORDER BY id'
        );
        $stmt->execute($requestIds);
        $messages = [];
        foreach ($stmt->fetchAll() as $row) {
            $messages[(int)$row['request_id']][] = [$row['sender'], $row['message'], $row['created_at']];
        }

        return $messages;
    }

    public function records(string $type, mixed $keys): array
    {
        if (!isset(self::TYPES[$type]) || !is_array($keys) || count($keys) > 50) {
            fail('Customer request lookup is invalid.');
        }
        foreach ($keys as $key) {
            if (!is_string($key) || $key === '' || strlen($key) > 100) {
                fail('Customer request lookup keys are invalid.');
            }
        }
        $keys = array_values(array_unique($keys));
        if (!$keys) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($keys), '?'));
        $sql = $type === 'delivery'
            ? 'SELECT r.*, s.name AS driver_name FROM customer_delivery_requests r LEFT JOIN staff s ON s.id = r.driver_id
               WHERE r.request_key IN (' . $placeholders . ') ORDER BY r.id DESC'
            : 'SELECT * FROM ' . self::TYPES[$type]['table'] . ' WHERE request_key IN (' . $placeholders . ') ORDER BY id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($keys);
        $rows = $stmt->fetchAll();
        $ids = array_map(static fn(array $row): int => (int)$row['id'], $rows);
        $messages = $this->messages($type, $ids);
        $items = $type === 'catering' ? (new CateringModel($this->db))->itemsByInquiry($ids) : [];

        return array_map(static function (array $row) use ($type, $messages, $items): array {
            $id = (int)$row['id'];
            $request = [
                'id' => $id,
                'requestKey' => $row['request_key'],
                'name' => $row['customer_name'],
                'phone' => $row['phone'],
                'status' => $row['status'],
                'createdAt' => $row['created_at'],
                'messages' => $messages[$id] ?? [],
            ];
            if ($type === 'delivery') {
                $request['address'] = $row['address'];
                $request['rider'] = $row['driver_name'] ? explode(' ', trim((string)$row['driver_name']))[0] : null;
                $request['items'] = json_decode($row['items_json'], true) ?: [];
                $request['requestedFor'] = $row['requested_for'] ?? null;
                $request['note'] = $row['customer_note'] ?? '';
            } else {
                $request['eventDate'] = $row['event_date'];
                $request['guestCount'] = (int)$row['guest_count'];
                $request['requirements'] = $row['requirements'];
                $request['items'] = array_map(
                    static fn(array $item): array => ['name' => $item[0], 'quantity' => $item[1]],
                    $items[$id] ?? []
                );
            }

            return $request;
        }, $rows);
    }

    public function customerReply(array $data): void
    {
        $type = $this->type($data['type'] ?? '');
        $requestKey = valid_text($data['requestKey'] ?? null, 'Request key', 100);
        $message = valid_text($data['message'] ?? null, 'Message', 2000);
        $stmt = $this->db->prepare(
            'SELECT id' . ($type === 'catering' ? ', source' : '') . ' FROM ' . self::TYPES[$type]['table'] . ' WHERE request_key = ?'
        );
        $stmt->execute([$requestKey]);
        $request = $stmt->fetch();
        if (!$request) {
            fail('Customer request not found.', 404);
        }
        if ($type === 'catering' && $request['source'] !== 'online') {
            fail('This catering inquiry does not have a customer conversation.', 404);
        }
        $this->insertMessage($type, (int)$request['id'], 'customer', $message);
    }

    public function ownerMessage(array $data, int $staffId): void
    {
        $type = $this->type($data['type'] ?? '');
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            fail('Choose a valid customer request.');
        }
        $exists = $this->db->prepare(
            'SELECT 1 FROM ' . self::TYPES[$type]['table'] . ' WHERE id = ?' . ($type === 'catering' ? " AND source = 'online'" : '')
        );
        $exists->execute([$id]);
        if (!$exists->fetchColumn()) {
            fail('Customer request not found.', 404);
        }
        $message = valid_text($data['message'] ?? null, 'Message', 2000);
        $this->insertMessage($type, (int)$id, 'owner', $message);
        record_activity($this->db, $staffId, 'Replied to customer ' . $type . ' request #' . $id);
    }

    private function type(mixed $type): string
    {
        if (!is_string($type) || !isset(self::TYPES[$type])) {
            fail('Choose a valid customer request.');
        }

        return $type;
    }

    private function insertMessage(string $type, int $requestId, string $sender, string $message): void
    {
        $this->db->prepare(
            'INSERT INTO customer_request_messages (' . self::TYPES[$type]['column'] . ',sender,message) VALUES (?,?,?)'
        )->execute([$requestId, $sender, $message]);
    }
}
