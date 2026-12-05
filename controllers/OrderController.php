<?php
declare(strict_types=1);

namespace App\Controllers;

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
        if (!$staff && ($data['mode'] ?? null) !== 'dine_in') {
            fail('Choose Dine in for a table order. Use Delivery to send a delivery request.');
        }
        $result = (new OrderModel($this->db))->create($data, $staff);
        respond($result, $result['duplicate'] ? 200 : 201);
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
