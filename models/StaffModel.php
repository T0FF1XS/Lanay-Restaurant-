<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class StaffModel extends Model
{
    public function pinInUse(string $role, string $pin, ?int $exceptId = null): bool
    {
        $stmt = $this->db->prepare('SELECT id, pin_hash FROM staff WHERE role = ? AND pin_hash IS NOT NULL');
        $stmt->execute([$role]);
        foreach ($stmt->fetchAll() as $row) {
            if ($exceptId !== null && (int)$row['id'] === $exceptId) {
                continue;
            }
            if (password_verify($pin, $row['pin_hash'])) {
                return true;
            }
        }
        return false;
    }

    public function throttled(string $ip, string $role): bool
    {
        $since = time() - 900;
        $this->db->prepare('DELETE FROM login_attempts WHERE attempted_at < ?')->execute([$since]);

        $perIp = $this->db->prepare('SELECT COUNT(*) FROM login_attempts WHERE ip = ? AND attempted_at >= ?');
        $perIp->execute([$ip, $since]);
        $perRole = $this->db->prepare('SELECT COUNT(*) FROM login_attempts WHERE role = ? AND attempted_at >= ?');
        $perRole->execute([$role, $since]);

        return (int)$perIp->fetchColumn() >= 5 || (int)$perRole->fetchColumn() >= 30;
    }

    public function recordAttempt(string $ip, string $role): void
    {
        $this->db->prepare('INSERT INTO login_attempts (ip, role, attempted_at) VALUES (?, ?, ?)')
            ->execute([$ip, $role, time()]);
    }

    public function clearAttempts(string $ip): void
    {
        $this->db->prepare('DELETE FROM login_attempts WHERE ip = ?')->execute([$ip]);
    }

    public function findByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, password_hash, role FROM staff WHERE email = ? AND is_active = 1'
        );
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function findByRoleAndPin(string $role, string $pin): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT id, name, email, pin_hash, role FROM staff WHERE role = ? AND is_active = 1 AND pin_hash IS NOT NULL'
        );
        $stmt->execute([$role]);
        foreach ($stmt->fetchAll() as $candidate) {
            if (password_verify($pin, $candidate['pin_hash'])) {
                return $candidate;
            }
        }
        return null;
    }

    public function emailExists(string $email): bool
    {
        $stmt = $this->db->prepare('SELECT 1 FROM staff WHERE email = ?');
        $stmt->execute([$email]);
        return (bool)$stmt->fetchColumn();
    }

    public function create(string $name, string $email, string $password, string $pin, string $role): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO staff (name,email,password_hash,pin_hash,role) VALUES (?,?,?,?,?)'
        );
        $stmt->execute([
            $name,
            $email,
            password_hash($password, PASSWORD_DEFAULT),
            password_hash($pin, PASSWORD_DEFAULT),
            $role,
        ]);
        return (int)$this->db->lastInsertId();
    }

    public function findActiveByEmail(string $email): array|false
    {
        $stmt = $this->db->prepare('SELECT id, role FROM staff WHERE email = ? AND is_active = 1');
        $stmt->execute([$email]);
        return $stmt->fetch();
    }

    public function updatePin(int $id, string $pin): void
    {
        $this->db->prepare('UPDATE staff SET pin_hash = ? WHERE id = ?')
            ->execute([password_hash($pin, PASSWORD_DEFAULT), $id]);
    }
}
