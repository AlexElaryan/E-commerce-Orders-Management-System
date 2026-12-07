<?php
session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../products');
    exit;
}

$productId = filter_var(
    $_POST['product_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$quantity = filter_var(
    $_POST['quantity'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);

if ($productId === false || $quantity === false) {
    $_SESSION['cart_error'] = 'Choose a valid product quantity and try again.';
    header('Location: ../cart');
    exit;
}

$root = dirname(__DIR__);

require_once $root . '/vendor/autoload.php';
Dotenv\Dotenv::createMutable($root)->load();

try {
    $pdo = new PDO(
        'mysql:host=' . $_ENV['HOST'] . ';dbname=' . $_ENV['DB'] . ';charset=utf8mb4',
        $_ENV['USER'],
        $_ENV['PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdo->prepare(
        'SELECT
            p.id,
            p.name,
            p.category,
            p.price_eur_minor,
            p.price_gbp_minor,
            p.stock_quantity,
            p.allow_out_of_stock,
            (
                SELECT pi.image_url
                FROM product_images pi
                WHERE pi.product_id = p.id
                ORDER BY pi.id
                LIMIT 1
            ) AS image_url
        FROM products p
        WHERE p.id = :product_id'
    );
    $stmt->execute(['product_id' => $productId]);
    $product = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$product) {
        $_SESSION['cart_error'] = 'That product is no longer available.';
        header('Location: ../cart');
        exit;
    }

    $cart = $_SESSION['cart'] ?? [];
    $currentQuantity = (int) ($cart[$productId]['quantity'] ?? 0);
    $stockQuantity = (int) $product['stock_quantity'];

    if (
        !(bool) $product['allow_out_of_stock']
        && $quantity + $currentQuantity > $stockQuantity
    ) {
        $_SESSION['cart_error'] = 'The requested quantity exceeds the available stock.';
        header('Location: ../cart');
        exit;
    }

    $cart[$productId] = [
        'name' => $product['name'],
        'category' => $product['category'],
        'price_eur_minor' => (int) $product['price_eur_minor'],
        'price_gbp_minor' => (int) $product['price_gbp_minor'],
        'image_url' => $product['image_url'] ?? '',
        'stock_quantity' => $stockQuantity,
        'allow_out_of_stock' => (bool) $product['allow_out_of_stock'],
        'quantity' => $currentQuantity + $quantity,
    ];

    $_SESSION['cart'] = $cart;
    unset($_SESSION['cart_error']);
    $_SESSION['cart_message'] = 'Product added to your cart.';
} catch (PDOException $exception) {
    error_log('Unable to add product to cart: ' . $exception->getMessage());
    $_SESSION['cart_error'] = 'We could not add that product right now. Please try again.';
}

header('Location: ../cart');
exit;
