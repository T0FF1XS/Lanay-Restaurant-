<?php

class Category
{
    public static function all()
    {
        return get_rows('SELECT category_id, category_name FROM categories ORDER BY category_id');
    }
}
