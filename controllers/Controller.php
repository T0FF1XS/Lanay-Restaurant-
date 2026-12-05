<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Models\RateLimiter;
use PDO;

abstract class Controller
{
    public function __construct(protected PDO $db)
    {
    }

    /** @return array<string, mixed> */
    protected function data(): array
    {
        return Request::body();
    }

    /** Staff identity for public actions that may optionally be signed in. */
    protected function optionalStaff(): ?array
    {
        return Request::isPublic() ? null : staff_user();
    }

    protected function clientIp(): string
    {
        return substr((string)($_SERVER['REMOTE_ADDR'] ?? 'unknown'), 0, 64);
    }

    protected function rateLimit(string $action, int $maxHits, int $windowSeconds, ?string $scope = null): void
    {
        $key = $action . ':' . $this->clientIp();
        if ($scope !== null && $scope !== '') {
            $key .= ':' . $scope;
        }
        (new RateLimiter($this->db))->enforce(
            substr($key, 0, 191),
            $maxHits,
            $windowSeconds,
            'Too many requests. Please wait a moment and try again.'
        );
    }
}
