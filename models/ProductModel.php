<?php

declare(strict_types=1);
    
require_once __DIR__ . '/Model.php';

class ProductModel extends Model
{
    public function __construct(PDO $pdo, array &$session, string|int|null $userId = null)
    {
        parent::__construct($pdo, $session, $userId);
    }

    public function getAll(): array
    {
        return $this->fetchProducts();
    }

    public function getById(int $id): ?array
    {
        return $this->fetchProducts($id)[0] ?? null;
    }

    private function fetchProducts(?int $id = null): array
    {
        if ($this->pdo === null) {
            throw new RuntimeException('A database connection is required to load products.');
        }

        $sql = '
            SELECT
                p.id,
                p.name,
                p.description,
                p.stock_quantity,
                p.allow_out_of_stock,
                p.category,
                p.price_gbp_minor,
                p.price_eur_minor,
                pi.image_url AS product_image_url
            FROM products p
            LEFT JOIN product_images pi ON pi.product_id = p.id
        ';

        if ($id !== null) {
            $sql .= ' WHERE p.id = :id';
        }

        $sql .= ' ORDER BY p.id, pi.id';
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($id === null ? [] : ['id' => $id]);

        $products = [];
        while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
            $productId = (int) $row['id'];
            if (!isset($products[$productId])) {
                $products[$productId] = [
                    'id' => $productId,
                    'name' => $row['name'],
                    'description' => $row['description'],
                    'stock_quantity' => $row['stock_quantity'],
                    'allow_out_of_stock' => $row['allow_out_of_stock'],
                    'category' => $row['category'],
                    'price_gbp_minor' => $row['price_gbp_minor'],
                    'price_eur_minor' => $row['price_eur_minor'],
                    'image_url' => [],
                ];
            }

            if ($row['product_image_url'] !== null) {
                $products[$productId]['image_url'][] = $row['product_image_url'];
            }
        }

        return array_values($products);
    }
}
