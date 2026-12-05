<?php
declare(strict_types=1);

namespace App\Models;

use PDOException;

final class RateLimiter extends Model
{
    /**
     * @return bool true when the action is allowed, false when rate-limited.
     */
    public function hit(string $key, int $maxHits, int $windowSeconds): bool
    {
        $now = time();
        $windowStart = $now - ($now % max(1, $windowSeconds));

        $this->db->beginTransaction();
        try {
            $select = $this->db->prepare('SELECT hits, window_start FROM rate_limits WHERE limit_key = ?');
            if ($this->driver() === 'mysql') {
                $select = $this->db->prepare('SELECT hits, window_start FROM rate_limits WHERE limit_key = ? FOR UPDATE');
            }
            $select->execute([$key]);
            $row = $select->fetch();

            if (!$row || (int)$row['window_start'] !== $windowStart) {
                $upsert = $this->db->prepare(
                    $this->driver() === 'sqlite'
                        ? 'INSERT INTO rate_limits (limit_key, hits, window_start) VALUES (?, 1, ?)
                           ON CONFLICT(limit_key) DO UPDATE SET hits = 1, window_start = excluded.window_start'
                        : 'INSERT INTO rate_limits (limit_key, hits, window_start) VALUES (?, 1, ?)
                           ON DUPLICATE KEY UPDATE hits = 1, window_start = VALUES(window_start)'
                );
                $upsert->execute([$key, $windowStart]);
                $this->db->commit();
                return true;
            }

            $hits = (int)$row['hits'];
            if ($hits >= $maxHits) {
                $this->db->commit();
                return false;
            }

            $update = $this->db->prepare('UPDATE rate_limits SET hits = hits + 1 WHERE limit_key = ?');
            $update->execute([$key]);
            $this->db->commit();
            return true;
        } catch (PDOException $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            // If the rate_limits table is missing (migration not run), fail closed for public safety.
            throw $error;
        }
    }

    public function enforce(string $key, int $maxHits, int $windowSeconds, string $message): void
    {
        if (!$this->hit($key, $maxHits, $windowSeconds)) {
            fail($message, 429);
        }
    }
}
