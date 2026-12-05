<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

final class BootstrapModel extends Model
{
    /** @return array<string, mixed> */
    public function get(?array $staff, int $tableId): array
    {
        $db = $this->db;

        $menu = $db->query(
            'SELECT m.id, c.name AS category, m.name, m.description, m.price, m.icon, m.is_featured, m.is_available
             FROM menu_items m JOIN categories c ON c.id = m.category_id ORDER BY c.sort_order, m.id'
        )->fetchAll();
        foreach ($menu as &$item) {
            $item = [
                'id' => (int)$item['id'], 'c' => $item['category'], 'n' => $item['name'],
                'd' => $item['description'] ?? '', 'p' => (float)$item['price'], 'e' => $item['icon'],
                't' => (int)$item['is_featured'], 'on' => (int)$item['is_available'],
            ];
        }
        unset($item);

        $cats = $db->query('SELECT name FROM categories ORDER BY sort_order')->fetchAll(PDO::FETCH_COLUMN);
        $tables = $db->query('SELECT id, seats, access_token FROM dining_tables WHERE is_active = 1 ORDER BY id')->fetchAll();
        $settings = [];
        foreach ($db->query('SELECT setting_key, setting_value FROM settings') as $row) {
            $settings[$row['setting_key']] = (int)$row['setting_value'];
        }

        $params = [];
        if (!$staff) {
            $orderSql = 'SELECT o.id, o.table_id, o.status, o.created_at, o.subtotal, oi.menu_item_id, oi.item_name, oi.unit_price, oi.quantity, oi.note
                     FROM orders o JOIN order_items oi ON oi.order_id = o.id
                     WHERE o.table_id = ? AND o.status NOT IN (\'paid\', \'cancelled\', \'refunded\')
                     ORDER BY o.id DESC, oi.id';
            $params[] = $tableId;
        } else {
            $recentCutoff = $this->driver() === 'sqlite' ? "datetime('now','-1 day')" : 'DATE_SUB(NOW(), INTERVAL 1 DAY)';
            $orderSql = 'SELECT o.id, o.table_id, o.status, o.created_at, o.subtotal, oi.menu_item_id, oi.item_name, oi.unit_price, oi.quantity, oi.note
                     FROM orders o
                     JOIN order_items oi ON oi.order_id = o.id
                     JOIN (
                        SELECT id FROM orders
                        WHERE status NOT IN (\'paid\', \'cancelled\', \'refunded\') OR created_at >= ' . $recentCutoff . '
                        ORDER BY id DESC LIMIT 200
                     ) recent ON recent.id = o.id
                     ORDER BY o.id DESC, oi.id';
        }
        $stmt = $db->prepare($orderSql);
        $stmt->execute($params);
        $orders = [];
        foreach ($stmt->fetchAll() as $row) {
            $id = (int)$row['id'];
            if (!isset($orders[$id])) {
                $orders[$id] = [
                    'id' => $id, 'tb' => (int)$row['table_id'], 'st' => $row['status'],
                    't' => strtotime($row['created_at']) * 1000, 'subtotal' => (float)$row['subtotal'], 'it' => [],
                ];
            }
            $orders[$id]['it'][] = [
                $row['menu_item_id'] === null ? 0 : (int)$row['menu_item_id'],
                (int)$row['quantity'], $row['note'] ?? '',
                ['n' => $row['item_name'], 'p' => (float)$row['unit_price']],
            ];
        }
        $orders = array_values($orders);

        $openBillsSql = "SELECT table_id FROM bill_requests WHERE status = 'open'";
        $openCallsSql = "SELECT table_id, message FROM table_calls WHERE status = 'open' ORDER BY id";
        $openParams = [];
        if (!$staff && $tableId > 0) {
            $openBillsSql .= ' AND table_id = ?';
            $openCallsSql = "SELECT table_id, message FROM table_calls WHERE status = 'open' AND table_id = ? ORDER BY id";
            $openParams = [$tableId];
        }
        $openBillsStmt = $db->prepare($openBillsSql);
        $openBillsStmt->execute($openParams);
        $openBills = $openBillsStmt->fetchAll(PDO::FETCH_COLUMN);
        $openCallsStmt = $db->prepare($openCallsSql);
        $openCallsStmt->execute($openParams);
        $openCalls = $openCallsStmt->fetchAll();

        $tableTokens = [];
        foreach ($tables as $table) {
            $tableTokens[(string)(int)$table['id']] = $table['access_token'] ?? '';
        }

        if (!$staff) {
            return [
                'MENU' => $menu, 'CATS' => $cats, 'TB' => array_map('intval', array_column($tables, 'id')),
                'SEATS' => array_map('intval', array_column($tables, 'seats')), 'S' => [
                    'orders' => $orders, 'bill' => array_map('intval', $openBills), 'calls' => array_map(
                        static fn(array $call): array => ['tb' => (int)$call['table_id'], 'w' => $call['message']],
                        $openCalls
                    ), 'set' => $settings, 'fb' => [],
                ],
            ];
        }

        $stocks = $db->query('SELECT id, name, unit, quantity, minimum_quantity FROM stock_items ORDER BY id')->fetchAll();
        $isOwner = $staff['role'] === 'owner';
        $isKitchen = $staff['role'] === 'kitchen';
        $isCashier = $staff['role'] === 'cashier';
        $staffRows = $isOwner
            ? $db->query('SELECT name, role FROM staff WHERE is_active = 1 ORDER BY id')->fetchAll()
            : [];
        $deliveries = $db->query('SELECT id, name, details, status FROM deliveries ORDER BY id DESC')->fetchAll();
        $customerDeliveries = $isOwner ? $db->query(
            'SELECT r.id, r.customer_name, r.phone, r.address, r.items_json, r.status, r.created_at,
                    r.lat, r.lng, s.name AS driver_name, r.requested_for, r.customer_note
             FROM customer_delivery_requests r LEFT JOIN staff s ON s.id = r.driver_id
             ORDER BY r.id DESC LIMIT 200'
        )->fetchAll() : [];
        $cateringInquiries = $isOwner ? $db->query(
            'SELECT id, customer_name, phone, event_date, guest_count, requirements, status, created_at, source, follow_up_notes
             FROM catering_inquiries ORDER BY id DESC LIMIT 200'
        )->fetchAll() : [];
        $requests = new CustomerRequestModel($db);
        $ids = static fn(array $rows): array => array_map(static fn(array $row): int => (int)$row['id'], $rows);
        $deliveryMessages = $isOwner ? $requests->messages('delivery', $ids($customerDeliveries)) : [];
        $cateringMessages = $isOwner ? $requests->messages('catering', $ids($cateringInquiries)) : [];
        $cateringItems = $isOwner ? (new CateringModel($db))->itemsByInquiry($ids($cateringInquiries)) : [];
        $feedback = $db->query('SELECT customer_name, rating, comment FROM feedback ORDER BY id DESC')->fetchAll();
        $activity = $db->query(
            'SELECT COALESCE(s.name, \'System\') AS staff_name, a.action, a.created_at
             FROM activity_log a LEFT JOIN staff s ON s.id = a.staff_id ORDER BY a.id DESC LIMIT 100'
        )->fetchAll();
        $discountRows = $isOwner ? $db->query(
            'SELECT d.created_at, d.order_id, d.type, d.customer_name, d.id_number FROM discounts d ORDER BY d.id DESC LIMIT 100'
        )->fetchAll() : [];
        $totals = $db->query(
            "SELECT
              COALESCE(SUM(CASE WHEN kind = 'sale' THEN amount WHEN kind IN ('refund','void') THEN -amount ELSE 0 END), 0) sales,
              COALESCE(SUM(CASE WHEN method = 'cash' AND kind = 'sale' THEN amount WHEN method = 'cash' AND kind = 'refund' THEN -amount ELSE 0 END), 0) cash
             FROM payments"
        )->fetch();
        $shiftCash = 0.0;
        if ($isCashier) {
            $lastShift = $db->prepare('SELECT MAX(closed_at) FROM shifts WHERE staff_id = ?');
            $lastShift->execute([$staff['id']]);
            $shiftStart = $lastShift->fetchColumn();
            $shiftPayments = $db->prepare(
                "SELECT COALESCE(SUM(CASE WHEN kind = 'sale' THEN amount WHEN kind = 'refund' THEN -amount ELSE 0 END),0)
                 FROM payments WHERE method = 'cash' AND staff_id = ?
                   AND created_at > COALESCE(?, '1970-01-01 00:00:00')"
            );
            $shiftPayments->execute([$staff['id'], $shiftStart]);
            $shiftCash = (float)$shiftPayments->fetchColumn();
        }
        $weekly = [];
        $bestSellers = [];
        if ($isOwner) {
            $weeklySql = $this->driver() === 'sqlite'
                ? "SELECT DATE(created_at) AS sale_date, SUM(CASE WHEN kind = 'sale' THEN amount WHEN kind = 'refund' THEN -amount ELSE 0 END) AS amount FROM payments WHERE DATE(created_at) >= DATE('now','-6 day') GROUP BY DATE(created_at) ORDER BY sale_date"
                : "SELECT DATE(created_at) AS sale_date, SUM(CASE WHEN kind = 'sale' THEN amount WHEN kind = 'refund' THEN -amount ELSE 0 END) AS amount FROM payments WHERE created_at >= CURRENT_DATE - INTERVAL 6 DAY GROUP BY DATE(created_at) ORDER BY sale_date";
            $weekly = $db->query($weeklySql)->fetchAll();
            $bestSellers = $db->query(
                "SELECT oi.menu_item_id, SUM(oi.quantity) AS quantity
                 FROM order_items oi JOIN orders o ON o.id = oi.order_id
                 WHERE o.status = 'paid' AND oi.menu_item_id IS NOT NULL
                 GROUP BY oi.menu_item_id ORDER BY quantity DESC LIMIT 5"
            )->fetchAll();
        }
        $waste = ($isOwner || $isKitchen) ? $db->query(
            "SELECT sm.created_at, si.name, ABS(sm.quantity_change) AS amount, sm.reference
             FROM stock_movements sm JOIN stock_items si ON si.id = sm.stock_item_id
             WHERE sm.reason = 'waste' ORDER BY sm.id DESC LIMIT 100"
        )->fetchAll() : [];

        return [
            'MENU' => $menu, 'CATS' => $cats, 'TB' => array_map('intval', array_column($tables, 'id')),
            'SEATS' => array_map('intval', array_column($tables, 'seats')),
            'TT' => $isOwner ? $tableTokens : (object)[],
            'S' => [
                'orders' => $orders, 'bill' => array_map('intval', $openBills),
                'calls' => array_map(
                    static fn(array $call): array => ['tb' => (int)$call['table_id'], 'w' => $call['message']],
                    $openCalls
                ),
                'set' => $settings,
                'fb' => $isOwner ? array_map(
                    static fn(array $row): array => [$row['customer_name'], (int)$row['rating'], $row['comment']],
                    $feedback
                ) : [],
            ],
            'T' => [
                'sales' => ($isOwner || $isCashier) ? (float)$totals['sales'] : 0,
                'cash' => ($isOwner || $isCashier) ? (float)$totals['cash'] : 0,
                'shiftCash' => $shiftCash,
                'stock' => ($isOwner || $isKitchen) ? array_map(
                    static fn(array $s): array => [
                        $s['name'], $s['unit'], (float)$s['quantity'], (float)$s['minimum_quantity'], (int)$s['id'],
                    ],
                    $stocks
                ) : [],
                'staff' => array_map(
                    static fn(array $s): array => [$s['name'], ucfirst($s['role'])],
                    $staffRows
                ),
                'deliv' => $isOwner ? array_map(
                    static fn(array $d): array => [$d['name'], $d['details'], ucfirst($d['status']), (int)$d['id']],
                    $deliveries
                ) : [],
                'deliveryRequests' => array_map(static fn(array $d): array => [
                    (int)$d['id'], $d['customer_name'], $d['phone'], $d['address'],
                    json_decode($d['items_json'], true) ?: [], $d['status'], $d['created_at'],
                    $deliveryMessages[(int)$d['id']] ?? [],
                    $d['driver_name'],
                    $d['lat'] === null ? null : (float)$d['lat'],
                    $d['lng'] === null ? null : (float)$d['lng'],
                    $d['requested_for'],
                    $d['customer_note'] ?? '',
                ], $customerDeliveries),
                'cateringInquiries' => array_map(static fn(array $c): array => [
                    (int)$c['id'], $c['customer_name'], $c['phone'], $c['event_date'],
                    (int)$c['guest_count'], $c['requirements'], $c['status'], $c['created_at'],
                    $c['source'], $c['follow_up_notes'] ?? '',
                    $cateringItems[(int)$c['id']] ?? [],
                    $cateringMessages[(int)$c['id']] ?? [],
                ], $cateringInquiries),
                'waste' => array_map(
                    static fn(array $w): array => [
                        date('H:i', strtotime($w['created_at'])), $w['name'], $w['amount'], $w['reference'],
                    ],
                    $waste
                ),
                'weekly' => $isOwner ? array_map(
                    static fn(array $day): array => [$day['sale_date'], (float)$day['amount']],
                    $weekly
                ) : [],
                'best' => $isOwner ? array_map(
                    static fn(array $row): array => [(int)$row['menu_item_id'], (int)$row['quantity']],
                    $bestSellers
                ) : [],
                'log' => $isOwner ? array_map(
                    static fn(array $a): array => [
                        date('H:i', strtotime($a['created_at'])), $a['staff_name'], $a['action'],
                    ],
                    $activity
                ) : [],
                'disc' => array_map(static fn(array $d): array => [
                    date('H:i', strtotime($d['created_at'])), '#' . $d['order_id'], strtoupper($d['type']),
                    $d['customer_name'], $d['id_number'],
                ], $discountRows),
            ],
            'staff' => [
                'id' => (int)$staff['id'], 'name' => $staff['name'], 'role' => $staff['role'],
            ],
        ];
    }
}
