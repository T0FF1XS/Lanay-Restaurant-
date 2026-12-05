<?php
declare(strict_types=1);

/**
 * Small global compatibility layer.
 *
 * The application code lives in controllers/ and models/. These helpers keep
 * entry points, setup scripts and tests simple.
 */

function respond(array $data, int $status = 200): never
{
    \App\Core\Response::json($data, $status);
}

function fail(string $message, int $status = 400): never
{
    \App\Core\Response::fail($message, $status);
}

function input(): array
{
    return \App\Core\Request::body();
}

function staff_user(): ?array
{
    return \App\Core\Session::staff();
}

function require_role(string ...$roles): array
{
    return \App\Core\Session::requireRole(...$roles);
}

function require_csrf(): void
{
    \App\Core\Session::requireCsrf();
}

function valid_text(mixed $value, string $label, int $max = 160): string
{
    return \App\Core\Validator::text($value, $label, $max);
}

function money(mixed $value, string $label, float $minimum = 0): float
{
    return \App\Core\Validator::money($value, $label, $minimum);
}

function valid_phone(mixed $value): string
{
    return \App\Core\Validator::phone($value);
}

function valid_pin(mixed $pin, ?string $role = null): string
{
    return \App\Core\Validator::pin($pin, $role);
}

function html_safe_data(mixed $value): mixed
{
    return \App\Core\Validator::htmlSafeData($value);
}

function record_activity(PDO $db, ?int $staffId, string $message): void
{
    (new \App\Models\Activity($db))->record($staffId, $message);
}

function pin_in_use(PDO $db, string $role, string $pin, ?int $exceptId = null): bool
{
    return (new \App\Models\StaffModel($db))->pinInUse($role, $pin, $exceptId);
}

function pin_throttled(PDO $db, string $ip, string $role): bool
{
    return (new \App\Models\StaffModel($db))->throttled($ip, $role);
}

function table_exists(PDO $db, int $tableId): bool
{
    return (new \App\Models\DiningTable($db))->exists($tableId);
}
