<?php
declare(strict_types=1);

namespace App\Models;

use PDO;
use PDOException;
use Throwable;

final class OrderModel extends Model
{
    /** @param array<string, mixed> $data */
    public function create(array $data, ?array $staff): array
    {
        $db = $this->db;
        $table = filter_var($data['table'] ?? null, FILTER_VALIDATE_INT);
        if (!$table || !table_exists($db, (int)$table)) {
            fail('Choose an active table.');
        }
        $key = valid_text($data['idempotencyKey'] ?? null, 'Order request key', 100);
        $items = $data['items'] ?? null;
        if (!is_array($items) || count($items) < 1 || count($items) > 50) {
            fail('An order must contain between 1 and 50 distinct items.');
        }

        $db->beginTransaction();
        try {
            $existing = $db->prepare('SELECT id FROM orders WHERE idempotency_key = ?');
            $existing->execute([$key]);
            $existingId = $existing->fetchColumn();
            if ($existingId) {
                $db->commit();
                return ['id' => (int)$existingId, 'duplicate' => true];
            }

            $normalized = [];
            $subtotal = 0.0;
            $itemSql = 'SELECT id, name, price, is_available FROM menu_items WHERE id = ?';
            if ($this->driver() === 'mysql') {
                $itemSql .= ' FOR UPDATE';
            }
            $itemQuery = $db->prepare($itemSql);
            foreach ($items as $item) {
                if (!is_array($item) || !isset($item['id'], $item['quantity'])) {
                    fail('Each order item needs an item id and quantity.');
                }
                $id = filter_var($item['id'], FILTER_VALIDATE_INT);
                $quantity = filter_var($item['quantity'], FILTER_VALIDATE_INT);
                if (!$id || !$quantity || $quantity < 1 || $quantity > 50) {
                    fail('Order item ids and quantities are invalid.');
                }
                $itemQuery->execute([$id]);
                $menuItem = $itemQuery->fetch();
                if (!$menuItem || !(int)$menuItem['is_available']) {
                    fail('A selected item is sold out or no longer available.', 409);
                }
                $note = trim((string)($item['note'] ?? ''));
                if (mb_strlen($note) > 500) {
                    fail('Item notes may not exceed 500 characters.');
                }
                $normalized[] = [
                    'id' => (int)$id,
                    'name' => $menuItem['name'],
                    'price' => (float)$menuItem['price'],
                    'quantity' => (int)$quantity,
                    'note' => $note,
                ];
                $subtotal += (float)$menuItem['price'] * (int)$quantity;
            }
            $subtotal = round($subtotal, 2);

            $status = $staff ? 'new' : 'pending';
            $create = $db->prepare(
                'INSERT INTO orders (table_id, idempotency_key, created_by, subtotal, status) VALUES (?, ?, ?, ?, ?)'
            );
            $create->execute([(int)$table, $key, $staff['id'] ?? null, $subtotal, $status]);
            $orderId = (int)$db->lastInsertId();

            $addItem = $db->prepare(
                'INSERT INTO order_items (order_id, menu_item_id, item_name, unit_price, quantity, note) VALUES (?, ?, ?, ?, ?, ?)'
            );
            foreach ($normalized as $item) {
                $addItem->execute([
                    $orderId, $item['id'], $item['name'], $item['price'], $item['quantity'], $item['note'],
                ]);
            }

            $recipes = $db->prepare(
                'SELECT ms.stock_item_id, ms.quantity_per_item, si.name, si.quantity
                 FROM menu_stock ms JOIN stock_items si ON si.id = ms.stock_item_id WHERE ms.menu_item_id = ?'
            );
            $stockUpdate = $db->prepare(
                'UPDATE stock_items SET quantity = quantity - ? WHERE id = ? AND quantity >= ?'
            );
            $movement = $db->prepare(
                "INSERT INTO stock_movements (stock_item_id, quantity_change, reason, reference, staff_id)
                 VALUES (?, ?, 'order_deduction', ?, ?)"
            );
            foreach ($normalized as $item) {
                $recipes->execute([$item['id']]);
                foreach ($recipes->fetchAll() as $recipe) {
                    $deduct = (float)$recipe['quantity_per_item'] * $item['quantity'];
                    if ((float)$recipe['quantity'] < $deduct) {
                        fail('Not enough ' . $recipe['name'] . ' in stock for this order.', 409);
                    }
                    $stockUpdate->execute([$deduct, (int)$recipe['stock_item_id'], $deduct]);
                    if ($stockUpdate->rowCount() !== 1) {
                        fail('Stock changed while placing this order. Please retry.', 409);
                    }
                    $movement->execute([
                        (int)$recipe['stock_item_id'], -$deduct, 'Order #' . $orderId, $staff['id'] ?? null,
                    ]);
                }
            }

            if ($staff) {
                record_activity($db, (int)$staff['id'], 'Placed order #' . $orderId . ' for table ' . $table);
            }
            $db->commit();
            return ['id' => $orderId, 'duplicate' => false];
        } catch (PDOException $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            $existing = $db->prepare('SELECT id FROM orders WHERE idempotency_key = ?');
            $existing->execute([$key]);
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
    }

    /** @param array<string, mixed> $data */
    public function cancelPublic(int $tableId, int $orderId): void
    {
        $db = $this->db;
        $db->beginTransaction();
        try {
            $orderSql = 'SELECT id, status FROM orders WHERE id = ? AND table_id = ?';
            if ($this->driver() === 'mysql') {
                $orderSql .= ' FOR UPDATE';
            }
            $stmt = $db->prepare($orderSql);
            $stmt->execute([$orderId, $tableId]);
            $order = $stmt->fetch();
            if (!$order) {
                fail('Order not found for this table.', 404);
            }
            if (!in_array($order['status'], ['new', 'pending'], true)) {
                fail('Only orders that have not started preparing can be cancelled.', 409);
            }

            $deductions = $db->prepare(
                "SELECT stock_item_id, -SUM(quantity_change) AS quantity
                 FROM stock_movements WHERE reason = 'order_deduction' AND reference = ?
                 GROUP BY stock_item_id"
            );
            $deductions->execute(['Order #' . $orderId]);
            $restore = $db->prepare('UPDATE stock_items SET quantity = quantity + ? WHERE id = ?');
            $movement = $db->prepare(
                "INSERT INTO stock_movements (stock_item_id,quantity_change,reason,reference,staff_id)
                 VALUES (?,?,'adjustment',?,NULL)"
            );
            foreach ($deductions->fetchAll() as $row) {
                $restore->execute([$row['quantity'], $row['stock_item_id']]);
                $movement->execute([$row['stock_item_id'], $row['quantity'], 'Customer cancelled order #' . $orderId]);
            }

            $cancel = $db->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ? AND status IN ('new','pending')");
            $cancel->execute([$orderId]);
            if ($cancel->rowCount() !== 1) {
                fail('The order changed; refresh and try again.', 409);
            }
            $db->commit();
        } catch (\Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }

    public function updateStatus(array $data, array $staff): void
    {
        $id = filter_var($data['orderId'] ?? null, FILTER_VALIDATE_INT);
        $next = $data['status'] ?? '';
        if (!$id || !is_string($next)) {
            fail('An order id and target state are required.');
        }
        $allowed = [
            'kitchen' => ['new' => 'preparing', 'preparing' => 'ready'],
            'waiter' => ['pending' => 'new', 'ready' => 'served'],
            'owner' => ['pending' => 'new', 'ready' => 'served'],
        ];
        $currentStates = $allowed[$staff['role']] ?? [];
        $stmt = $this->db->prepare('SELECT status FROM orders WHERE id = ?');
        $stmt->execute([$id]);
        $current = $stmt->fetchColumn();
        if (!$current || ($currentStates[$current] ?? null) !== $next) {
            fail('That order state transition is not allowed.', 409);
        }
        $update = $this->db->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?');
        $update->execute([$next, $id, $current]);
        if ($update->rowCount() !== 1) {
            fail('The order changed; refresh and try again.', 409);
        }
        record_activity($this->db, (int)$staff['id'], 'Order #' . $id . ' is ' . $next);
    }

    /** @param array<string, mixed> $data */
    public function move(array $data, array $staff): void
    {
        $from = filter_var($data['from'] ?? null, FILTER_VALIDATE_INT);
        $to = filter_var($data['to'] ?? null, FILTER_VALIDATE_INT);
        if (!$from || !$to || $from === $to || !table_exists($this->db, $from) || !table_exists($this->db, $to)) {
            fail('Select two different active tables.');
        }

        $this->db->beginTransaction();
        try {
            if ($this->driver() === 'mysql') {
                $lock = $this->db->prepare('SELECT id FROM dining_tables WHERE id IN (?,?) ORDER BY id FOR UPDATE');
                $lock->execute([$from, $to]);
                $lock->fetchAll();
            }
            $stmt = $this->db->prepare(
                "SELECT COUNT(*) FROM orders WHERE table_id = ? AND status NOT IN ('paid','cancelled','refunded')"
            );
            $stmt->execute([$to]);
            if ((int)$stmt->fetchColumn() > 0) {
                fail('The destination table is not free.', 409);
            }
            $this->db->prepare(
                "UPDATE orders SET table_id = ? WHERE table_id = ? AND status NOT IN ('paid','cancelled','refunded')"
            )->execute([$to, $from]);
            $this->db->prepare("UPDATE bill_requests SET table_id = ? WHERE table_id = ? AND status = 'open'")
                ->execute([$to, $from]);
            $this->db->prepare("UPDATE table_calls SET table_id = ? WHERE table_id = ? AND status = 'open'")
                ->execute([$to, $from]);
            record_activity($this->db, (int)$staff['id'], 'Moved table ' . $from . ' to ' . $to);
            $this->db->commit();
        } catch (Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function closeCalls(): void
    {
        $this->db->exec("UPDATE table_calls SET status = 'closed' WHERE status = 'open'");
    }
}
