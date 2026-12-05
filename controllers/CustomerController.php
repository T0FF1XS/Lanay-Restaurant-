<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\CateringModel;
use App\Models\CustomerModel;
use App\Models\CustomerRequestModel;
use App\Models\DiningTable;

final class CustomerController extends Controller
{
    public function call(): void
    {
        $data = $this->data();
        $this->enforcePublicTableAction('call', $data);
        (new CustomerModel($this->db))->callOrBill('call', $data);
        respond(['ok' => true]);
    }

    public function bill(): void
    {
        $data = $this->data();
        $this->enforcePublicTableAction('bill', $data);
        (new CustomerModel($this->db))->callOrBill('bill', $data);
        respond(['ok' => true]);
    }

    public function feedback(): void
    {
        $data = $this->data();
        $this->enforcePublicTableAction('feedback', $data);
        (new CustomerModel($this->db))->feedback($data);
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
        if (!$staff) {
            $this->rateLimit('delivery-request', 6, 600);
        }
        $result = (new CustomerModel($this->db))->deliveryRequest($data);
        respond($result, $result['duplicate'] ? 200 : 201);
    }

    public function cateringInquiry(): void
    {
        $this->rateLimit('catering-inquiry', 6, 600);
        $result = (new CateringModel($this->db))->inquire($this->data());
        respond($result, $result['duplicate'] ? 200 : 201);
    }

    public function requestData(): void
    {
        $this->rateLimit('request-data', 30, 60);
        $data = $this->data();
        $requests = new CustomerRequestModel($this->db);
        respond([
            'delivery' => $requests->records('delivery', $data['deliveryKeys'] ?? []),
            'catering' => $requests->records('catering', $data['cateringKeys'] ?? []),
        ]);
    }

    public function requestReply(): void
    {
        $this->rateLimit('request-reply', 10, 60);
        (new CustomerRequestModel($this->db))->customerReply($this->data());
        respond(['ok' => true], 201);
    }

    public function deliveryRequestStatus(): void
    {
        $staff = require_role('owner');
        (new CustomerModel($this->db))->deliveryRequestStatus($this->data(), (int)$staff['id']);
        respond(['ok' => true]);
    }

    /** @param array<string, mixed> $data */
    private function enforcePublicTableAction(string $action, array $data): void
    {
        $table = filter_var($data['table'] ?? null, FILTER_VALIDATE_INT);
        if (!$table) {
            fail('Choose an active table.');
        }
        $this->rateLimit($action, 10, 60);
        $this->rateLimit($action . '-table', 6, 60, (string)$table);
        (new DiningTable($this->db))->verifyPublicAccess((int)$table, $data['tableToken'] ?? null);
    }
}
