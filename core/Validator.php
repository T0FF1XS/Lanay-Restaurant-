<?php
declare(strict_types=1);

namespace App\Core;

final class Validator
{
    public static function text(mixed $value, string $label, int $max = 160): string
    {
        if (!is_string($value)) {
            Response::fail($label . ' is required.');
        }
        $value = trim($value);
        $length = function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
        if ($value === '' || $length > $max) {
            Response::fail($label . ' must be between 1 and ' . $max . ' characters.');
        }
        return $value;
    }

    public static function money(mixed $value, string $label, float $minimum = 0): float
    {
        if (!is_numeric($value) || !is_finite((float)$value) || (float)$value < $minimum) {
            Response::fail($label . ' must be a valid amount.');
        }
        return round((float)$value, 2);
    }

    public static function phone(mixed $value): string
    {
        $phone = self::text($value, 'Phone number', 30);
        $digits = preg_replace('/\D+/', '', $phone);
        if (!preg_match('/^[0-9+(). -]+$/', $phone) || strlen((string)$digits) < 7 || strlen((string)$digits) > 15) {
            Response::fail('Enter a valid phone number.');
        }
        return $phone;
    }

    public static function pin(mixed $pin, ?string $role = null): string
    {
        if (!is_string($pin) || !preg_match('/^\d{4,8}$/', $pin)) {
            Response::fail('PIN must be 4 to 8 digits.', 422);
        }
        if ($role === 'owner' && strlen($pin) < 6) {
            Response::fail('Owner PIN must be at least 6 digits.', 422);
        }
        return $pin;
    }

    public static function htmlSafeData(mixed $value): mixed
    {
        if (is_string($value)) {
            return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        }
        if (is_array($value)) {
            foreach ($value as $key => $child) {
                $value[$key] = self::htmlSafeData($child);
            }
        }
        return $value;
    }
}
