<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Session;
use App\Models\StaffModel;

final class AuthController extends Controller
{
    public function session(): void
    {
        respond(['staff' => staff_user(), 'csrf' => Session::csrf()]);
    }

    public function login(): void
    {
        $data = $this->data();
        $email = filter_var($data['email'] ?? null, FILTER_VALIDATE_EMAIL);
        $password = $data['password'] ?? null;
        if (!$email || !is_string($password) || strlen($password) < 1 || strlen($password) > 200) {
            fail('Enter a valid email address and password.', 422);
        }

        $staff = (new StaffModel($this->db))->findByEmail($email);
        if (!$staff || !password_verify($password, $staff['password_hash'])) {
            fail('Email or password is incorrect.', 401);
        }

        $sessionStaff = [
            'id' => (int)$staff['id'],
            'name' => $staff['name'],
            'email' => $staff['email'],
            'role' => $staff['role'],
        ];
        Session::signIn($sessionStaff);
        record_activity($this->db, (int)$staff['id'], 'Signed in');
        respond(['staff' => $sessionStaff, 'csrf' => Session::csrf()]);
    }

    public function loginPin(): void
    {
        $data = $this->data();
        $role = $data['role'] ?? '';
        if (!in_array($role, ['waiter', 'kitchen', 'cashier', 'owner', 'driver'], true)) {
            fail('Select a valid station.', 422);
        }
        $pin = valid_pin($data['pin'] ?? null, $role);
        $ip = substr((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 64);

        $model = new StaffModel($this->db);
        if ($model->throttled($ip, $role)) {
            fail('Too many incorrect PIN attempts. Wait 15 minutes and try again.', 429);
        }
        $staff = $model->findByRoleAndPin($role, $pin);
        if (!$staff) {
            $model->recordAttempt($ip, $role);
            fail('Incorrect PIN.', 401);
        }
        $model->clearAttempts($ip, $role);

        $sessionStaff = [
            'id' => (int)$staff['id'],
            'name' => $staff['name'],
            'email' => $staff['email'],
            'role' => $staff['role'],
        ];
        Session::signIn($sessionStaff);
        record_activity($this->db, (int)$staff['id'], 'Signed in');
        respond(['staff' => $sessionStaff, 'csrf' => Session::csrf()]);
    }

    public function logout(): void
    {
        $staff = require_role('waiter', 'kitchen', 'cashier', 'owner', 'driver');
        require_csrf();
        record_activity($this->db, (int)$staff['id'], 'Signed out');
        Session::destroy();
        respond(['ok' => true]);
    }
}
