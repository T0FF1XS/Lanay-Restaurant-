<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\DiningTable;
use App\Models\OrderModel;

final class OrderController extends Controller
{
    public function order(): void
    {
        $staff = $this->optionalStaff();
        if ($staff && !in_array($staff['role'], ['waiter', 'owner'], true)) {
            fail('Your account is not authorized for this action.', 403);
        }
        $data = $this->data();
        if (!$staff) {
            if (($data['mode'] ?? null) !== 'dine_in') {
                fail('Choose Dine in for a table order. Use Delivery to send a delivery request.');
            }
            $table = filter_var($data['table'] ?? null, FILTER_VALIDATE_INT);
            if (!$table) {
                fail('Choose an active table.');
            }
            $this->rateLimit('order', 12, 60);
            $this->rateLimit('order-table', 6, 60, (string)$table);
            (new DiningTable($this->db))->verifyPublicAccess((int)$table, $data['tableToken'] ?? null);
        }
        $result = (new OrderModel($this->db))->create($data, $staff);
        respond($result, $result['duplicate'] ? 200 : 201);
    }

    public function cancelPublic(): void
    {
        $data = $this->data();
        $table = filter_var($data['table'] ?? null, FILTER_VALIDATE_INT);
        $orderId = filter_var($data['orderId'] ?? null, FILTER_VALIDATE_INT);
        if (!$table || !$orderId) {
            fail('A table and order id are required.');
        }
        $this->rateLimit('cancel-order', 10, 60);
        $this->rateLimit('cancel-order-table', 6, 60, (string)$table);
        (new DiningTable($this->db))->verifyPublicAccess((int)$table, $data['tableToken'] ?? null);
        (new OrderModel($this->db))->cancelPublic((int)$table, (int)$orderId);
        respond(['ok' => true]);
    }

    public function status(): void
    {
        $staff = require_role('waiter', 'kitchen', 'cashier', 'owner');
        (new OrderModel($this->db))->updateStatus($this->data(), $staff);
        respond(['ok' => true]);
    }

    public function move(): void
    {
        $staff = require_role('waiter', 'owner');
        (new OrderModel($this->db))->move($this->data(), $staff);
        respond(['ok' => true]);
    }

    public function closeCalls(): void
    {
        require_role('waiter', 'owner');
        (new OrderModel($this->db))->closeCalls();
        respond(['ok' => true]);
    }
}
