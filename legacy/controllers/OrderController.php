<?php

class OrderController
{
    public function index()
    {
        require_role(['Waiter', 'Cashier', 'Owner']);

        $table = (int) ($_GET['table'] ?? 0);

        if (!DiningTable::exists($table)) {
            redirect('tables');
        }

        render('order/index', [
            'pageTitle' => 'Table ' . $table,
            'table' => $table,
            'categories' => Category::all(),
            'items' => MenuItem::all(),
        ]);
    }

    public function save()
    {
        $user = require_role(['Waiter', 'Cashier', 'Owner']);

        $table = (int) $_POST['table_no'];
        $guests = max(1, (int) $_POST['guests']);
        $note = trim($_POST['note']);
        $cart = json_decode($_POST['cart'] ?? '', true);

        $error = '';
        $lines = [];

        if (!DiningTable::exists($table)) {
            $error = 'Unknown table.';
        } elseif (!$cart) {
            $error = 'Add at least one item.';
        } else {
            foreach ($cart as $item) {
                $id = (int) ($item['item_id'] ?? 0);
                $qty = (int) ($item['quantity'] ?? 0);

                $found = MenuItem::priceFor($id);

                if (!$found || $qty < 1) {
                    $error = 'Invalid item in the order.';
                    break;
                }

                if (!$found['is_available'] || ($found['portions_left'] !== null && $found['portions_left'] < $qty)) {
                    $error = $found['item_name'] . ' is sold out. Please remove it and try again.';
                    break;
                }

                $lines[] = [
                    'id' => $id,
                    'qty' => $qty,
                    'price' => $found['price'],
                    'limited' => $found['portions_left'] !== null,
                ];
            }
        }

        if ($error == '') {
            if (Order::create($user['user_id'], $table, $guests, $note, $lines)) {
                flash('Order sent to the kitchen.');
                redirect('tables');
            }

            $error = 'Could not send the order. Please try again.';
        }

        flash($error);
        redirect('order', ['table' => $table]);
    }
}
