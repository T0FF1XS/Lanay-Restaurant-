<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\StockModel;

final class StockController extends Controller
{
    public function stockAdd(): void
    {
        $staff = require_role('owner');
        (new StockModel($this->db))->addOrWaste('stock-add', $this->data(), $staff);
        respond(['ok' => true]);
    }

    public function waste(): void
    {
        $staff = require_role('kitchen');
        (new StockModel($this->db))->addOrWaste('waste', $this->data(), $staff);
        respond(['ok' => true]);
    }

    public function stockMinimum(): void
    {
        $staff = require_role('owner');
        (new StockModel($this->db))->setMinimum($this->data(), (int)$staff['id']);
        respond(['ok' => true]);
    }

    public function recipeSet(): void
    {
        $staff = require_role('owner');
        (new StockModel($this->db))->setRecipe($this->data(), (int)$staff['id']);
        respond(['ok' => true]);
    }
}
