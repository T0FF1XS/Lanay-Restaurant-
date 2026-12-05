<?php
declare(strict_types=1);

namespace App\Core;

final class Session
{
    public static function start(): void
    {
        $secureSetting = strtolower((string)app_config('LANAY_SESSION_SECURE', 'auto'));
        if (!in_array($secureSetting, ['auto', '1', '0'], true)) {
            error_log('LANAY_SESSION_SECURE must be auto, 1, or 0.');
            Response::fail('The server session configuration is invalid.', 500);
        }

        $secure = $secureSetting === '1' || ($secureSetting === 'auto' && request_uses_https());
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        session_name('LANAYSESSID');
        session_set_cookie_params([
            'httponly' => true,
            'secure' => $secure,
            'samesite' => 'Lax',
            'path' => app_base_path(),
        ]);
        session_start();
    }

    public static function staff(): ?array
    {
        return isset($_SESSION['staff']) && is_array($_SESSION['staff']) ? $_SESSION['staff'] : null;
    }

    public static function csrf(): ?string
    {
        $csrf = $_SESSION['csrf'] ?? null;
        return is_string($csrf) ? $csrf : null;
    }

    public static function requireRole(string ...$roles): array
    {
        $staff = self::staff();
        if (!$staff) {
            Response::fail('Sign in is required.', 401);
        }
        if (!in_array($staff['role'], $roles, true)) {
            Response::fail('Your account is not authorized for this action.', 403);
        }
        return $staff;
    }

    public static function requireCsrf(): void
    {
        $expected = self::csrf();
        $provided = (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
        if ($expected === null || $expected === '' || !hash_equals($expected, $provided)) {
            Response::fail('Session verification failed. Reload the page and try again.', 403);
        }
    }

    public static function signIn(array $staff): void
    {
        session_regenerate_id(true);
        $_SESSION['staff'] = $staff;
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }
}
