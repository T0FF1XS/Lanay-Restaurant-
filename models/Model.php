<?php
declare(strict_types=1);

namespace App\Models;

use PDO;

abstract class Model
{
    public function __construct(protected PDO $db)
    {
    }

    protected function driver(): string
    {
        return (string)$this->db->getAttribute(PDO::ATTR_DRIVER_NAME);
    }
}
