<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Models\BootstrapModel;

final class BootstrapController extends Controller
{
    public function bootstrap(): void
    {
        $publicMode = Request::isPublic();
        $staff = $publicMode ? null : staff_user();
        if (!$staff && !$publicMode) {
            fail('Sign in is required.', 401);
        }

        $tableId = (int)Request::query('table', 0);
        if (!$staff && $tableId && !table_exists($this->db, $tableId)) {
            fail('This table is not configured.', 404);
        }

        // Riders only need the delivery board (driver-board); keep restaurant data out of their payload.
        if ($staff && $staff['role'] === 'driver') {
            $staff = null;
            $tableId = 0;
        }

        respond(html_safe_data((new BootstrapModel($this->db))->get($staff, $tableId)));
    }
}
