<?php

class TableController
{
    public function index()
    {
        require_role(['Waiter', 'Cashier', 'Owner']);

        render('tables/index', [
            'pageTitle' => 'Tables',
            'tables' => DiningTable::withStatus(),
        ]);
    }

    public function close()
    {
        require_role(['Waiter', 'Cashier', 'Owner']);

        Order::closeTable((int) $_POST['table_no']);
        flash('Table cleared.');
        redirect('tables');
    }
}
