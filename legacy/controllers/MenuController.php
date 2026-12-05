<?php

class MenuController
{
    public function index()
    {
        $user = require_role(['Owner', 'Kitchen']);

        $edit = [];
        if ($user['role'] == 'Owner' && isset($_GET['edit'])) {
            $edit = MenuItem::find((int) $_GET['edit']);
        }

        render('menu/index', [
            'pageTitle' => 'Menu',
            'isOwner' => $user['role'] == 'Owner',
            'edit' => $edit,
            'categories' => Category::all(),
            'items' => MenuItem::all(),
        ]);
    }

    public function save()
    {
        require_role(['Owner']);

        $id = (int) $_POST['item_id'];
        $portions = trim($_POST['portions_left']);
        $values = [
            $_POST['category_id'], trim($_POST['item_name']), $_POST['price'],
            $portions === '' ? null : (int) $portions,
        ];

        try {
            if ($id > 0) {
                MenuItem::update($id, $values);
                flash('Item updated.');
            } else {
                MenuItem::create($values);
                flash('Item added.');
            }
        } catch (mysqli_sql_exception $e) {
            flash('Could not save. Check the price and the portions.');
        }

        redirect('menu');
    }

    public function toggle()
    {
        require_role(['Owner', 'Kitchen']);
        MenuItem::toggle((int) $_POST['toggle']);
        redirect('menu');
    }

    public function delete()
    {
        require_role(['Owner']);

        try {
            MenuItem::delete((int) $_POST['delete']);
            flash('Item deleted.');
        } catch (mysqli_sql_exception $e) {
            flash('This item is in past orders. Switch it to Sold out instead.');
        }

        redirect('menu');
    }
}
