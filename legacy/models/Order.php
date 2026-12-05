<?php

class Order
{
    public static function create($userId, $tableNo, $guests, $note, $lines)
    {
        global $conn;

        try {
            $conn->begin_transaction();

            run(
                'INSERT INTO orders (table_no, user_id, guests, note) VALUES (?, ?, ?, ?)',
                [$tableNo, $userId, $guests, $note]
            );
            $orderId = $conn->insert_id;

            foreach ($lines as $line) {
                run(
                    'INSERT INTO order_items (order_id, item_id, quantity, unit_price) VALUES (?, ?, ?, ?)',
                    [$orderId, $line['id'], $line['qty'], $line['price']]
                );

                if ($line['limited']) {
                    $stmt = run(
                        'UPDATE menu_items SET portions_left = portions_left - ?, is_available = (portions_left > 0)
                         WHERE item_id = ? AND portions_left >= ?',
                        [$line['qty'], $line['id'], $line['qty']]
                    );

                    if ($stmt->affected_rows == 0) {
                        $conn->rollback();
                        return 0;
                    }
                }
            }

            $conn->commit();
            return $orderId;
        } catch (mysqli_sql_exception $e) {
            $conn->rollback();
            return 0;
        }
    }

    public static function kitchen()
    {
        return get_rows(
            "SELECT order_id, table_no, status, note, TIMESTAMPDIFF(SECOND, created_at, NOW()) AS secs
             FROM orders WHERE status IN ('New', 'Preparing', 'Ready') ORDER BY created_at"
        );
    }

    public static function kitchenItems()
    {
        return get_rows(
            "SELECT oi.order_id, oi.quantity, m.item_name
             FROM order_items oi
             JOIN orders o ON oi.order_id = o.order_id
             JOIN menu_items m ON oi.item_id = m.item_id
             WHERE o.status IN ('New', 'Preparing', 'Ready')
             ORDER BY oi.order_item_id"
        );
    }

    public static function step($id)
    {
        $next = [
            'New' => ['Preparing', 'preparing_at'],
            'Preparing' => ['Ready', 'ready_at'],
            'Ready' => ['Served', 'served_at'],
        ];

        $order = get_row('SELECT status FROM orders WHERE order_id = ?', [$id]);

        if (!$order || !isset($next[$order['status']])) {
            return false;
        }

        [$status, $column] = $next[$order['status']];
        run("UPDATE orders SET status = ?, $column = NOW() WHERE order_id = ?", [$status, $id]);
        return true;
    }

    public static function closeTable($tableNo)
    {
        run("UPDATE orders SET status = 'Paid', paid_at = NOW() WHERE table_no = ? AND status != 'Paid'", [$tableNo]);
    }
}
