<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\CateringModel;
use App\Models\CustomerRequestModel;
use App\Models\MenuModel;
use App\Models\OwnerRequestModel;
use App\Models\SettingModel;
use App\Models\StaffModel;

final class OwnerController extends Controller
{
    public function menuCreate(): void
    {
        $staff = require_role('owner');
        $data = $this->data();
        $name = valid_text($data['name'] ?? null, 'Item name');
        $category = valid_text($data['category'] ?? null, 'Category', 80);
        $price = money($data['price'] ?? null, 'Price');
        $id = (new MenuModel($this->db))->create($name, $category, $price, (int)$staff['id']);
        respond(['id' => $id], 201);
    }

    public function setting(): void
    {
        $staff = require_role('owner');
        (new SettingModel($this->db))->update($this->data(), (int)$staff['id']);
        respond(['ok' => true]);
    }

    public function staffCreate(): void
    {
        $staff = require_role('owner');
        $data = $this->data();
        $name = valid_text($data['name'] ?? null, 'Name', 120);
        $email = filter_var($data['email'] ?? null, FILTER_VALIDATE_EMAIL);
        $password = $data['password'] ?? null;
        $role = $data['role'] ?? '';
        if (!$email || !is_string($password) || strlen($password) < 12 || strlen($password) > 200
            || !in_array($role, ['waiter', 'kitchen', 'cashier', 'owner', 'driver'], true)
        ) {
            fail('Use a valid email, role and password of at least 12 characters.');
        }
        $pin = valid_pin($data['pin'] ?? null, $role);

        $model = new StaffModel($this->db);
        if ($model->emailExists($email)) {
            fail('A staff account already uses that email address.', 409);
        }
        if ($model->pinInUse($role, $pin)) {
            fail('That PIN is already used by another ' . $role . ' account.', 409);
        }
        $id = $model->create($name, $email, $password, $pin, $role);
        record_activity($this->db, (int)$staff['id'], 'Created staff account ' . $email);
        respond(['id' => $id], 201);
    }

    public function staffPin(): void
    {
        $staff = require_role('owner');
        $data = $this->data();
        $email = filter_var($data['email'] ?? null, FILTER_VALIDATE_EMAIL);
        if (!$email) {
            fail('Enter the staff email address.', 422);
        }

        $model = new StaffModel($this->db);
        $target = $model->findActiveByEmail($email);
        if (!$target) {
            fail('No active staff account uses that email address.', 404);
        }
        $pin = valid_pin($data['pin'] ?? null, $target['role']);
        if ($model->pinInUse($target['role'], $pin, (int)$target['id'])) {
            fail('That PIN is already used by another ' . $target['role'] . ' account.', 409);
        }
        $model->updatePin((int)$target['id'], $pin);
        record_activity($this->db, (int)$staff['id'], 'Changed PIN for ' . $email);
        respond(['ok' => true]);
    }

    public function deliveryStatus(): void
    {
        $staff = require_role('owner');
        (new OwnerRequestModel($this->db))->deliveryStatus($this->data(), (int)$staff['id']);
        respond(['ok' => true]);
    }

    public function deliveryCreate(): void
    {
        $staff = require_role('owner');
        $id = (new OwnerRequestModel($this->db))->deliveryCreate($this->data(), (int)$staff['id']);
        respond(['id' => $id], 201);
    }

    public function cateringCreate(): void
    {
        $staff = require_role('owner');
        $id = (new CateringModel($this->db))->staffCreate($this->data(), (int)$staff['id']);
        respond(['id' => $id], 201);
    }

    public function cateringUpdate(): void
    {
        $staff = require_role('owner');
        (new CateringModel($this->db))->update($this->data(), (int)$staff['id']);
        respond(['ok' => true]);
    }

    public function requestMessage(): void
    {
        $staff = require_role('owner');
        (new CustomerRequestModel($this->db))->ownerMessage($this->data(), (int)$staff['id']);
        respond(['ok' => true], 201);
    }
}
