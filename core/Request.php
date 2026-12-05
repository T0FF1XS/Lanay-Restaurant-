<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    public static function method(): string
    {
        return (string)($_SERVER['REQUEST_METHOD'] ?? 'GET');
    }

    public static function action(): string
    {
        return (string)($_GET['action'] ?? '');
    }

    public static function body(): array
    {
        $raw = file_get_contents('php://input');
        if ($raw === false || $raw === '') {
            return [];
        }
        $body = json_decode($raw, true);
        if (!is_array($body)) {
            Response::fail('Request body must be a JSON object.');
        }
        return $body;
    }

    public static function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public static function isPublic(): bool
    {
        return self::query('public') === '1';
    }
}
