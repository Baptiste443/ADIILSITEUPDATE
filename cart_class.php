<?php

class cart
{
    private Database $db;

    public function __construct(Database $db)
    {
        $this->db = $db;
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
    }

    public function add(int $productId): void
    {
        if (isset($_SESSION['cart'][$productId])) {
            $_SESSION['cart'][$productId]++;
        } else {
            $_SESSION['cart'][$productId] = 1;
        }
    }

    public function count(): int
    {
        return array_sum($_SESSION['cart'] ?? []);
    }

    public function total(): float
    {
        $ids = array_keys($_SESSION['cart'] ?? []);
        if (empty($ids)) {
            return 0.0;
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $products = $this->db->select(
            "SELECT id_article, prix_article FROM ARTICLE WHERE id_article IN ($placeholders)",
            str_repeat('i', count($ids)),
            $ids
        );

        $total = 0.0;
        foreach ($products as $product) {
            $qty = $_SESSION['cart'][$product['id_article']] ?? 0;
            $total += $product['prix_article'] * $qty;
        }

        return $total;
    }
}
