<?php

class MenuItem
{
    public static function all()
    {
        return get_rows(
            'SELECT m.*, c.category_name FROM menu_items m
             JOIN categories c ON m.category_id = c.category_id
             ORDER BY c.category_id, m.item_name'
        );
    }

    public static function find($id)
    {
        return get_row('SELECT * FROM menu_items WHERE item_id = ?', [$id]) ?: [];
    }

    public static function priceFor($id)
    {
        return get_row('SELECT item_name, price, is_available, portions_left FROM menu_items WHERE item_id = ?', [$id]);
    }

    public static function create($values)
    {
        run('INSERT INTO menu_items (category_id, item_name, price, portions_left) VALUES (?,?,?,?)', $values);
    }

    public static function update($id, $values)
    {
        $old = self::find($id);
        $portions = $values[3];
        $available = $old['is_available'];

        if ($portions !== null && $portions <= 0) {
            $available = 0;
        } elseif ($old['portions_left'] !== null && $old['portions_left'] <= 0) {
            $available = 1;
        }

        $values[] = $available;
        $values[] = $id;
        run('UPDATE menu_items SET category_id=?, item_name=?, price=?, portions_left=?, is_available=? WHERE item_id=?', $values);
    }

    public static function toggle($id)
    {
        run('UPDATE menu_items SET is_available = 1 - is_available WHERE item_id = ?', [$id]);
    }

    public static function delete($id)
    {
        run('DELETE FROM menu_items WHERE item_id = ?', [$id]);
    }
}
