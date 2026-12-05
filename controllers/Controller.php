<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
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
}
