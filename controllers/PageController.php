<?php

declare(strict_types=1);

require dirname(__DIR__) . '/config/database.php';

class PageController
{
    public function home(): void
    {
        require dirname(__DIR__) . '/config/database.php';
        require_once dirname(__DIR__) . '/services/OrderServices.php';

        (new OrderService($pdo))->expireOrders((int) $user_id);
        $this->render('Home | Orderly', 'home.php', '/');
    }

    public function products(): void
    {
        require dirname(__DIR__) . '/config/database.php';
        require_once dirname(__DIR__) . '/models/ProductModel.php';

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
        require dirname(__DIR__) . '/config/database.php';
        require_once dirname(__DIR__) . '/services/OrderServices.php';
        require_once dirname(__DIR__) . '/models/CartModel.php';

        $cartModel = new CartModel($pdo, $_SESSION, $user_id);
        $priceColumn = $cartModel->getPriceColumn();

        $this->render('Cart | Orderly', 'cart.php', '/cart', [
            'cart' => $cartModel,
            'priceColumn' => $priceColumn,
            'pdo' => $pdo,
            'user_id' => $user_id,
        ]);
    }

    public function orders(): void
    {
        require dirname(__DIR__) . '/config/database.php';
        require_once dirname(__DIR__) . '/models/OrdersModel.php';

        $ordersModel = new OrdersModel($pdo, $_SESSION, $user_id);

        $this->render('Orders | Orderly', 'orders.php', '/orders', [
            'ordersModel' => $ordersModel,
            'pdo' => $pdo,
            'user_id' => $user_id,
        ]);
    }

    protected function render(string $title, string $template, string $request, array $data = []): void
    {
        extract($data);
        require dirname(__DIR__) . '/config/database.php';
        require_once dirname(__DIR__) . '/models/UserModel.php';

        $userModel = new UserModel($pdo, $_SESSION, $user_id);
        $user = $userModel->getUser();

        $view = dirname(__DIR__) . '/views/' . $template;
        require dirname(__DIR__) . '/views/layout.php';
    }
}
