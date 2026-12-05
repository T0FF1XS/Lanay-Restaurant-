<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\PaymentModel;

final class CashierController extends Controller
{
    public function payment(): void
    {
        $staff = require_role('cashier');
        $result = (new PaymentModel($this->db))->payment($this->data(), $staff);
        respond($result, 201);
    }

    public function refund(): void
    {
        $staff = require_role('cashier', 'owner');
        (new PaymentModel($this->db))->refundOrVoid('refund', $this->data(), $staff);
        respond(['ok' => true]);
    }

    public function voidOrder(): void
    {
        $staff = require_role('waiter', 'cashier', 'owner');
        (new PaymentModel($this->db))->refundOrVoid('void', $this->data(), $staff);
        respond(['ok' => true]);
    }

    public function shiftClose(): void
    {
        $staff = require_role('cashier');
        $result = (new PaymentModel($this->db))->shiftClose($this->data(), $staff);
        respond($result, 201);
    }
}
