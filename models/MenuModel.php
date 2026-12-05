<?php
declare(strict_types=1);

namespace App\Models;

final class MenuModel extends Model
{
    public function categoryId(string $category): int|false
    {
        $stmt = $this->db->prepare('SELECT id FROM categories WHERE name = ?');
        $stmt->execute([$category]);
        return $stmt->fetchColumn();
    }

    public function update(int $id, array $data, int $staffId): void
    {
        $hasAvailability = array_key_exists('available', $data);
        $hasPrice = array_key_exists('price', $data);
        $hasDetails = array_key_exists('name', $data) || array_key_exists('category', $data);
        if (!$hasAvailability && !$hasPrice && !$hasDetails) {
            fail('Provide a menu field to update.');
        }

        $available = null;
        if ($hasAvailability) {
            if (!is_bool($data['available']) && !in_array($data['available'], [0, 1, '0', '1'], true)) {
                fail('Availability must be true or false.');
            }
            $available = (int)(bool)$data['available'];
        }
        $price = $hasPrice ? money($data['price'], 'Price') : null;

        $newName = null;
        $categoryId = null;
        if ($hasDetails) {
            $newName = valid_text($data['name'] ?? null, 'Item name');
            $category = valid_text($data['category'] ?? null, 'Category', 80);
            $categoryId = $this->categoryId($category);
            if (!$categoryId) {
                fail('Select a category that exists.');
            }
            $duplicate = $this->db->prepare('SELECT 1 FROM menu_items WHERE category_id = ? AND name = ? AND id <> ?');
            $duplicate->execute([$categoryId, $newName, $id]);
            if ($duplicate->fetchColumn()) {
                fail('That menu item already exists in this category.', 409);
            }
        }

        $stmt = $this->db->prepare('SELECT name FROM menu_items WHERE id = ?');
        $stmt->execute([$id]);
        $name = $stmt->fetchColumn();
        if (!$name) {
            fail('Menu item not found.', 404);
        }

        $this->db->beginTransaction();
        try {
            if ($hasAvailability) {
                $this->db->prepare('UPDATE menu_items SET is_available = ? WHERE id = ?')->execute([$available, $id]);
            }
            if ($hasPrice) {
                $this->db->prepare('UPDATE menu_items SET price = ? WHERE id = ?')->execute([$price, $id]);
            }
            if ($hasDetails) {
                $this->db->prepare('UPDATE menu_items SET name = ?, category_id = ? WHERE id = ?')
                    ->execute([$newName, $categoryId, $id]);
                $name = $newName;
            }
            record_activity($this->db, $staffId, 'Updated menu item ' . $name);
            $this->db->commit();
        } catch (\Throwable $error) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $error;
        }
    }

    public function create(string $name, string $category, float $price, int $staffId): int
    {
        $categoryId = $this->categoryId($category);
        if (!$categoryId) {
            fail('Select a category that exists.');
        }
        $duplicate = $this->db->prepare('SELECT 1 FROM menu_items WHERE category_id = ? AND name = ?');
        $duplicate->execute([$categoryId, $name]);
        if ($duplicate->fetchColumn()) {
            fail('That menu item already exists in this category.', 409);
        }
        $stmt = $this->db->prepare('INSERT INTO menu_items (category_id, name, price) VALUES (?, ?, ?)');
        $stmt->execute([$categoryId, $name, $price]);
        $id = (int)$this->db->lastInsertId();
        record_activity($this->db, $staffId, 'Added menu item ' . $name);
        return $id;
    }
}
