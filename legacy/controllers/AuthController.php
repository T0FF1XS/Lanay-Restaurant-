<?php

class AuthController
{
    public function home()
    {
        $user = current_user();
        redirect($user ? home_page($user['role']) : 'login');
    }

    public function login()
    {
        $user = current_user();
        if ($user) {
            redirect(home_page($user['role']));
        }

        $role = $_GET['role'] ?? '';
        $roles = User::roles();

        if (!in_array($role, $roles)) {
            $role = '';
        }

        render('auth/login', ['pageTitle' => 'Sign in', 'picked' => $role, 'roles' => $roles], 'plain');
    }

    public function check()
    {
        $ip = $_SERVER['REMOTE_ADDR'];
        $role = $_POST['role'] ?? '';
        $pin = $_POST['pin'] ?? '';

        if (LoginAttempt::tooMany($ip)) {
            flash('Too many wrong tries. Please wait 15 minutes and try again.');
            redirect('login');
        }

        foreach (User::activeByRole($role) as $found) {
            if (password_verify($pin, $found['pin_hash'])) {
                LoginAttempt::clear($ip);
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'user_id' => $found['user_id'],
                    'name' => $found['name'],
                    'role' => $found['role_name'],
                ];
                redirect(home_page($found['role_name']));
            }
        }

        LoginAttempt::add($ip);
        flash('Wrong PIN. Try again.');
        redirect('login', ['role' => $role]);
    }

    public function logout()
    {
        session_destroy();
        redirect('login');
    }
}
