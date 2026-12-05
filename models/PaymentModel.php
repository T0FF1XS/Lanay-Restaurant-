<?php
declare(strict_types=1);

namespace App\Models;

use Throwable;

final class PaymentModel extends Model
{
    /** @param array<string, mixed> $data
     *  @return array<string, float>
     */
    public function payment(array $data, array $staff): array
    {
        $id = filter_var($data['orderId'] ?? null, FILTER_VALIDATE_INT);
        $method = strtolower((string)($data['method'] ?? ''));
        $discountType = strtolower((string)($data['discountType'] ?? 'none'));
        if (!$id || !in_array($method, ['cash', 'gcash', 'card'], true)
            || !in_array($discountType, ['none', 'senior', 'pwd'], true)
        ) {
            fail('Choose a valid order, payment method and discount type.');
        }

        $db = $this->db;
        $db->beginTransaction();
        try {
            $orderSql = 'SELECT id, status, subtotal FROM orders WHERE id = ?';
            if ($this->driver() === 'mysql') {
                $orderSql .= ' FOR UPDATE';
            }
            $stmt = $db->prepare($orderSql);
            $stmt->execute([$id]);
            $order = $stmt->fetch();
            if (!$order || $order['status'] !== 'served') {
                fail('Only served orders can be paid.', 409);
            }
            $existing = $db->prepare("SELECT id FROM payments WHERE order_id = ? AND kind = 'sale'");
            $existing->execute([$id]);
            if ($existing->fetchColumn()) {
                fail('This order already has a payment.', 409);
            }

            $subtotal = (float)$order['subtotal'];
            $discount = 0.0;
            if ($discountType !== 'none') {
                $customerName = valid_text($data['customerName'] ?? null, 'Name on ID', 120);
                $idNumber = valid_text($data['idNumber'] ?? null, 'ID number', 80);
                $discount = round($subtotal * 0.20, 2);
            } else {
                $customerName = '';
                $idNumber = '';
            }
            $due = round($subtotal - $discount, 2);
            $tendered = money($data['tendered'] ?? $due, 'Amount tendered');
            if ($tendered < $due) {
                fail('Payment tendered is less than the amount due.', 422);
            }
            $change = $method === 'cash' ? round($tendered - $due, 2) : 0.0;

            $stmt = $db->prepare(
                "INSERT INTO payments (order_id,kind,method,subtotal,discount_amount,amount,tendered,change_amount,staff_id)
                 VALUES (?,'sale',?,?,?,?,?,?,?)"
            );
            $stmt->execute([$id, $method, $subtotal, $discount, $due, $tendered, $change, $staff['id']]);
            if ($discount > 0) {
                $stmt = $db->prepare(
                    'INSERT INTO discounts (order_id,type,customer_name,id_number,amount,staff_id) VALUES (?,?,?,?,?,?)'
                );
                $stmt->execute([$id, $discountType, $customerName, $idNumber, $discount, $staff['id']]);
            }
            $db->prepare("UPDATE orders SET status = 'paid' WHERE id = ? AND status = 'served'")->execute([$id]);
            $db->prepare(
                "UPDATE bill_requests SET status = 'closed' WHERE table_id = (SELECT table_id FROM orders WHERE id = ?) AND status = 'open'"
            )->execute([$id]);
            record_activity($db, (int)$staff['id'], 'Payment for order #' . $id . ' (' . strtoupper($method) . ')');
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }

        return [
            'subtotal' => $subtotal,
            'discount' => $discount,
            'due' => $due,
            'tendered' => $tendered,
            'change' => $change,
        ];
    }

    /** @param array<string, mixed> $data */
    public function refundOrVoid(string $action, array $data, array $staff): void
    {
        $id = filter_var($data['orderId'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            fail('A valid order id is required.');
        }

        $db = $this->db;
        $db->beginTransaction();
        try {
            $orderSql = 'SELECT status FROM orders WHERE id = ?';
            if ($this->driver() === 'mysql') {
                $orderSql .= ' FOR UPDATE';
            }
            $orderStatus = $db->prepare($orderSql);
            $orderStatus->execute([$id]);
            $currentStatus = $orderStatus->fetchColumn();
            if (!$currentStatus || in_array($currentStatus, ['cancelled', 'refunded'], true)) {
                fail('This order cannot be voided or refunded.', 409);
            }

            $stmt = $db->prepare(
                "SELECT p.* FROM payments p WHERE p.order_id = ? AND p.kind = 'sale' ORDER BY p.id LIMIT 1"
            );
            $stmt->execute([$id]);
            $sale = $stmt->fetch();
            if ($action === 'refund' && (!$sale || $sale['kind'] !== 'sale')) {
                fail('No completed sale exists to refund.', 409);
            }
            if ($action === 'void' && $sale) {
                fail('A completed sale must be refunded, not voided.', 409);
            }
            $hasVoid = $db->prepare("SELECT 1 FROM payments WHERE order_id = ? AND kind IN ('void','refund')");
            $hasVoid->execute([$id]);
            if ($hasVoid->fetchColumn()) {
                fail('This order was already voided or refunded.', 409);
            }

            if ($action === 'refund') {
                $stmt = $db->prepare(
                    "INSERT INTO payments (order_id,kind,method,subtotal,discount_amount,amount,tendered,reference_payment_id,staff_id)
                     VALUES (?,'refund',?,?,?,?,?,?,?)"
                );
                $stmt->execute([
                    $id,
                    $sale['method'],
                    $sale['subtotal'],
                    $sale['discount_amount'],
                    $sale['amount'],
                    $sale['amount'],
                    $sale['id'],
                    $staff['id'],
                ]);
                $db->prepare("UPDATE orders SET status = 'refunded' WHERE id = ?")->execute([$id]);
            } else {
                $stmt = $db->prepare(
                    "INSERT INTO payments (order_id,kind,method,subtotal,amount,tendered,staff_id)
                     VALUES (?,'void','cash',0,0,0,?)"
                );
                $stmt->execute([$id, $staff['id']]);

                $deductions = $db->prepare(
                    "SELECT stock_item_id, -SUM(quantity_change) AS quantity
                     FROM stock_movements WHERE reason = 'order_deduction' AND reference = ?
                     GROUP BY stock_item_id"
                );
                $deductions->execute(['Order #' . $id]);
                $restore = $db->prepare('UPDATE stock_items SET quantity = quantity + ? WHERE id = ?');
                $movement = $db->prepare(
                    "INSERT INTO stock_movements (stock_item_id,quantity_change,reason,reference,staff_id)
                     VALUES (?,?,'adjustment',?,?)"
                );
                foreach ($deductions->fetchAll() as $row) {
                    $restore->execute([$row['quantity'], $row['stock_item_id']]);
                    $movement->execute([
                        $row['stock_item_id'], $row['quantity'], 'Void order #' . $id, $staff['id'],
                    ]);
                }
                $db->prepare(
                    "UPDATE orders SET status = 'cancelled' WHERE id = ? AND status NOT IN ('paid','refunded')"
                )->execute([$id]);
            }

            record_activity($db, (int)$staff['id'], ucfirst($action) . ' order #' . $id);
            $db->commit();
        } catch (Throwable $error) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $error;
        }
    }

    /** @param array<string, mixed> $data
     *  @return array<string, float>
     */
    public function shiftClose(array $data, array $staff): array
    {
        $opening = money($data['openingFloat'] ?? 0, 'Opening float');
        $counted = money($data['countedCash'] ?? null, 'Cash counted');

        $stmt = $this->db->prepare('SELECT MAX(closed_at) FROM shifts WHERE staff_id = ?');
        $stmt->execute([$staff['id']]);
        $lastClose = $stmt->fetchColumn();

        $stmt = $this->db->prepare(
            "SELECT COALESCE(SUM(CASE WHEN kind = 'sale' THEN amount WHEN kind = 'refund' THEN -amount ELSE 0 END),0)
             FROM payments WHERE method = 'cash' AND staff_id = ?
               AND created_at > COALESCE(?, '1970-01-01 00:00:00')"
        );
        $stmt->execute([$staff['id'], $lastClose]);
        $expected = round($opening + (float)$stmt->fetchColumn(), 2);
        $difference = round($counted - $expected, 2);

        $stmt = $this->db->prepare(
            'INSERT INTO shifts (staff_id,opening_float,expected_cash,counted_cash,difference_amount) VALUES (?,?,?,?,?)'
        );
        $stmt->execute([$staff['id'], $opening, $expected, $counted, $difference]);
        record_activity(
            $this->db,
            (int)$staff['id'],
            'Closed shift; counted cash ' . number_format($counted, 2)
        );

        return ['expectedCash' => $expected, 'difference' => $difference];
    }
}
