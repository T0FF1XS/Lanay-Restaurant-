<?php

class User
{
    public static function roles()
    {
        return array_column(get_rows('SELECT role_name FROM roles ORDER BY role_id'), 'role_name');
    }

    public static function activeByRole($role)
    {
        return get_rows(
            'SELECT u.user_id, u.name, u.pin_hash, r.role_name
             FROM users u JOIN roles r ON u.role_id = r.role_id
             WHERE r.role_name = ? AND u.is_active = 1',
            [$role]
        );
    }
}
