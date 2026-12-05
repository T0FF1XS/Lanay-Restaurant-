<?php
declare(strict_types=1);

namespace App\Models;

final class StockModel extends Model
{
    /** @param array<string, mixed> $data */
    public function addOrWaste(string $action, array $data, array $staff): void
    {
        $stockName = valid_text($data['stock'] ?? null, 'Stock item', 120);
        $amount = money($data['amount'] ?? null, 'Amount', 0.001);
        $stmt = $this->db->prepare('SELECT id,quantity FROM stock_items WHERE name = ?');
        $stmt->execute([$stockName]);
        $stock = $stmt->fetch();
        if (!$stock) {
            fail('Stock item not found.', 404);
        }
        $isWaste = $action === 'waste';
        $change = $isWaste ? -$amount : $amount;
        $reason = $isWaste ? 'waste' : 'restock';
        $reference = $isWaste ? valid_text($data['reason'] ?? null, 'Waste reason', 120) : null;

        $this->db->beginTransaction();
        try {
            if ($isWaste) {
                $update = $this->db->prepare('UPDATE stock_items SET quantity = quantity - ? WHERE id = ? AND quantity >= ?');
                $update->execute([$amount, $stock['id'], $amount]);
            } else {
                $update = $this->db->prepare('UPDATE stock_items SET quantity = quantity + ? WHERE id = ?');
                $update->execute([$amount, $stock['id']]);
            }
            if ($update->rowCount() !== 1) {
                fail('Waste amount exceeds stock on hand.', 409);
            }
            $this->db->prepare(
                'INSERT INTO stock_movements (stock_item_id,quantity_change,reason,reference,staff_id) VALUES (?,?,?,?,?)'
            )->execute([$stock['id'], $change, $reason, $reference, $staff['id']]);
            record_activity($this->db, (int)$staff['id'], ucfirst($action) . ' stock: ' . $stockName);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    /** @param array<string, mixed> $data */
    public function setMinimum(array $data, int $staffId): void
    {
        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        $minimum = money($data['minimum'] ?? null, 'Minimum quantity');
        if (!$id) {
            fail('A valid stock item id is required.');
        }
        $stmt = $this->db->prepare('UPDATE stock_items SET minimum_quantity = ? WHERE id = ?');
        $stmt->execute([$minimum, $id]);
        if ($stmt->rowCount() === 0) {
            $exists = $this->db->prepare('SELECT 1 FROM stock_items WHERE id = ? AND minimum_quantity = ?');
            $exists->execute([$id, $minimum]);
            if (!$exists->fetchColumn()) {
                fail('Stock item not found.', 404);
            }
        }
        record_activity($this->db, $staffId, 'Updated stock minimum for item #' . $id);
    }

    /** @param array<string, mixed> $data */
    public function setRecipe(array $data, int $staffId): void
    {
        $menuId = filter_var($data['menuItemId'] ?? null, FILTER_VALIDATE_INT);
        $stockName = valid_text($data['stock'] ?? null, 'Stock item', 120);
        $quantity = money($data['quantity'] ?? null, 'Quantity per menu item', 0.001);

        $menu = $this->db->prepare('SELECT 1 FROM menu_items WHERE id = ?');
        $menu->execute([$menuId]);
        $stock = $this->db->prepare('SELECT id FROM stock_items WHERE name = ?');
        $stock->execute([$stockName]);
        $stockId = $stock->fetchColumn();
        if (!$menuId || !$menu->fetchColumn() || !$stockId) {
            fail('Choose an existing menu item and stock item.');
        }

        if ($this->driver() === 'sqlite') {
            $stmt = $this->db->prepare(
                'INSERT INTO menu_stock (menu_item_id,stock_item_id,quantity_per_item) VALUES (?,?,?)
                 ON CONFLICT(menu_item_id,stock_item_id) DO UPDATE SET quantity_per_item = excluded.quantity_per_item'
            );
        } else {
            $stmt = $this->db->prepare(
                'INSERT INTO menu_stock (menu_item_id,stock_item_id,quantity_per_item) VALUES (?,?,?)
                 ON DUPLICATE KEY UPDATE quantity_per_item = VALUES(quantity_per_item)'
            );
        }
        $stmt->execute([$menuId, $stockId, $quantity]);
        record_activity($this->db, $staffId, 'Updated stock recipe for menu item #' . $menuId);
    }
}
