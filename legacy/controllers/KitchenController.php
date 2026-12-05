<?php

class KitchenController
{
    public function index()
    {
        require_role(['Kitchen', 'Owner']);

        $lines = [];
        foreach (Order::kitchenItems() as $row) {
            $lines[$row['order_id']][] = $row['quantity'] . '× ' . $row['item_name'];
        }

        $columns = ['New' => [], 'Preparing' => [], 'Ready' => []];
        foreach (Order::kitchen() as $order) {
            $order['lines'] = $lines[$order['order_id']] ?? [];
            $columns[$order['status']][] = $order;
        }

        render('kitchen/index', [
            'pageTitle' => 'Kitchen',
            'columns' => $columns,
        ]);
    }

    public function step()
    {
        require_role(['Kitchen', 'Owner']);

        if (!Order::step((int) $_POST['order_id'])) {
            flash('That order cannot move forward.');
        }

        redirect('kitchen');
    }
}
