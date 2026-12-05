<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\CateringModel;
use App\Models\CustomerModel;
use App\Models\CustomerRequestModel;

final class CustomerController extends Controller
{
    public function call(): void
    {
        (new CustomerModel($this->db))->callOrBill('call', $this->data());
        respond(['ok' => true]);
    }

    public function bill(): void
    {
        (new CustomerModel($this->db))->callOrBill('bill', $this->data());
        respond(['ok' => true]);
    }

    public function feedback(): void
    {
        (new CustomerModel($this->db))->feedback($this->data());
        respond(['ok' => true], 201);
    }

    public function customerDelivery(): void
    {
        $staff = $this->optionalStaff();
        if ($staff && !in_array($staff['role'], ['waiter', 'owner'], true)) {
            fail('Your account is not authorized for this action.', 403);
        }
        $data = $this->data();
        if (($data['mode'] ?? null) !== 'delivery') {
            fail('Choose Delivery to submit a delivery request.');
        }
        $result = (new CustomerModel($this->db))->deliveryRequest($data);
        respond($result, $result['duplicate'] ? 200 : 201);
    }

    public function cateringInquiry(): void
    {
        $result = (new CateringModel($this->db))->inquire($this->data());
        respond($result, $result['duplicate'] ? 200 : 201);
    }

    public function requestData(): void
    {
        $data = $this->data();
        $requests = new CustomerRequestModel($this->db);
        respond([
            'delivery' => $requests->records('delivery', $data['deliveryKeys'] ?? []),
            'catering' => $requests->records('catering', $data['cateringKeys'] ?? []),
        ]);
    }

    public function requestReply(): void
    {
        (new CustomerRequestModel($this->db))->customerReply($this->data());
        respond(['ok' => true], 201);
    }

    public function deliveryRequestStatus(): void
    {
        $staff = require_role('owner');
        (new CustomerModel($this->db))->deliveryRequestStatus($this->data(), (int)$staff['id']);
        respond(['ok' => true]);
    }
}
