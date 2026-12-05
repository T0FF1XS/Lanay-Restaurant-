<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Models\MenuModel;

final class KitchenController extends Controller
{
    public function menuUpdate(): void
    {
        require_role('kitchen', 'owner');
        $data = $this->data();
        if (array_key_exists('price', $data) || array_key_exists('name', $data) || array_key_exists('category', $data)) {
            require_role('owner');
        }

        $id = filter_var($data['id'] ?? null, FILTER_VALIDATE_INT);
        if (!$id) {
            fail('A valid menu item id is required.');
        }
        $staff = require_role('kitchen', 'owner');
        (new MenuModel($this->db))->update((int)$id, $data, (int)$staff['id']);
        respond(['ok' => true]);
    }
}
