<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/models/ProductModel.php';

class PageController
{
    public function home(): void
    {
        $this->render('Home | Orderly', 'home.php', '/');
    }

    public function products(): void
    {
        require dirname(__DIR__) . '/config/database.php';
        $productModel = new ProductModel($pdo, $_SESSION, $user_id);
        $allProducts = $productModel->getAll();

        $this->render('Products | Orderly', 'products.php', '/products', [
            'productModel' => $productModel,
            'products' => $allProducts,
            'pdo' => $pdo,
            'user_id' => $user_id,
        ]);
    }

    public function cart(): void
    {
        $this->render('Cart | Orderly', 'cart.php', '/cart');
    }

    public function orders(): void
    {
        $this->render('Orders | Orderly', 'orders.php', '/orders');
    }

    protected function render(string $title, string $template, string $request, array $data = []): void
    {
        extract($data);

        $view = dirname(__DIR__) . '/views/' . $template;
        require dirname(__DIR__) . '/views/layout.php';
    }
}
