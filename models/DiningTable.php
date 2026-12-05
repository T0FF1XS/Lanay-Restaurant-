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

    /** @return array{id:int,seats:int,access_token:string|null}|false */
    public function findActive(int $tableId): array|false
    {
        $stmt = $this->db->prepare('SELECT id, seats, access_token FROM dining_tables WHERE id = ? AND is_active = 1');
        $stmt->execute([$tableId]);
        return $stmt->fetch();
    }

    public function verifyPublicAccess(int $tableId, mixed $token): void
    {
        if (!is_string($token) || !preg_match('/^[a-f0-9]{32,64}$/', $token)) {
            fail('This table link is invalid. Scan the QR code on your table.', 403);
        }
        $table = $this->findActive($tableId);
        if (!$table) {
            fail('This table is not configured.', 404);
        }
        $expected = (string)($table['access_token'] ?? '');
        if ($expected === '' || !hash_equals($expected, $token)) {
            fail('This table link is invalid. Scan the QR code on your table.', 403);
        }
    }

    /** @return array<int, array{id:int,seats:int,access_token:string|null}> */
    public function activeWithTokens(): array
    {
        $rows = $this->db->query('SELECT id, seats, access_token FROM dining_tables WHERE is_active = 1 ORDER BY id')->fetchAll();
        return array_map(static fn(array $row): array => [
            'id' => (int)$row['id'],
            'seats' => (int)$row['seats'],
            'access_token' => $row['access_token'] !== null ? (string)$row['access_token'] : null,
        ], $rows);
    }
}
