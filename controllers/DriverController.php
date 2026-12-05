<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\DriverModel;

final class DriverController extends Controller
{
    private function deliveryId(): int
    {
        $id = filter_var($this->data()['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            fail('Choose a valid delivery.', 422);
        }

        return (int)$id;
    }

    public function board(): void
    {
        $staff = require_role('driver');
        respond(['board' => (new DriverModel($this->db))->board((int)$staff['id']), 'me' => $staff['name']]);
    }

    public function pickUp(): void
    {
        $staff = require_role('driver');
        (new DriverModel($this->db))->pickUp($this->deliveryId(), (int)$staff['id']);
        respond(['ok' => true]);
    }

    public function deliver(): void
    {
        $staff = require_role('driver');
        $note = $this->data()['note'] ?? '';
        $note = is_string($note) ? trim($note) : '';
        if (mb_strlen($note) > 500) {
            fail('The delivery note is too long.', 422);
        }
        (new DriverModel($this->db))->deliver($this->deliveryId(), (int)$staff['id'], $note);
        respond(['ok' => true]);
    }

    public function release(): void
    {
        $staff = require_role('driver');
        (new DriverModel($this->db))->release($this->deliveryId(), (int)$staff['id']);
        respond(['ok' => true]);
    }

    public function destination(): void
    {
        $staff = require_role('driver');
        $data = $this->data();
        (new DriverModel($this->db))->saveDestination(
            $this->deliveryId(),
            (int)$staff['id'],
            $data['lat'] ?? null,
            $data['lng'] ?? null
        );
        respond(['ok' => true]);
    }

    public function location(): void
    {
        $staff = require_role('driver');
        $data = $this->data();
        (new DriverModel($this->db))->saveLocation(
            (int)$staff['id'],
            $data['lat'] ?? null,
            $data['lng'] ?? null,
            $data['accuracy'] ?? null
        );
        respond(['ok' => true]);
    }

    public function track(): void
    {
        require_role('owner');
        respond((new DriverModel($this->db))->track($this->deliveryId()));
    }
}
