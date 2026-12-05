<?php

class DiningTable
{
    public static function withStatus()
    {
        return get_rows(
            "SELECT t.table_no, t.seats,
                    COALESCE(MAX(o.guests), 0) AS guests,
                    COALESCE(MAX(TIMESTAMPDIFF(MINUTE, o.created_at, NOW())), 0) AS mins,
                    CASE WHEN COUNT(o.order_id) = 0 THEN 'Free'
                         WHEN SUM(o.status IN ('New', 'Preparing')) > 0 THEN 'Ordering'
                         ELSE 'Eating' END AS state
             FROM dining_tables t
             LEFT JOIN orders o ON o.table_no = t.table_no AND o.status != 'Paid'
             GROUP BY t.table_no, t.seats
             ORDER BY t.table_no"
        );
    }

    public static function exists($tableNo)
    {
        return (bool) get_row('SELECT table_no FROM dining_tables WHERE table_no = ?', [$tableNo]);
    }
}
