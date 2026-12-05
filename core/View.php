<?php
declare(strict_types=1);

namespace App\Core;

final class View
{
    public static function asset(string $path): string
    {
        return app_base_path() . ltrim($path, '/');
    }

    /** @param array<string, mixed> $data */
    public static function render(string $name, array $data = []): void
    {
        if (!preg_match('/^[a-z0-9_\/-]+$/', $name)) {
            Response::fail('Invalid view.', 404);
        }
        $file = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'views' . DIRECTORY_SEPARATOR
            . str_replace('/', DIRECTORY_SEPARATOR, $name) . '.php';
        if (!is_file($file)) {
            Response::fail('Page not found.', 404);
        }
        extract($data, EXTR_SKIP);
        require $file;
    }

    public static function page(string $page): void
    {
        $pages = [
            'home' => 'home',
            'staff' => 'staff',
            'waiter' => 'waiter',
            'kitchen' => 'kitchen',
            'cashier' => 'cashier',
            'owner' => 'owner',
            'customer' => 'customer',
            'driver' => 'driver',
        ];
        self::render($pages[$page] ?? 'home', ['page' => $page]);
    }
}
