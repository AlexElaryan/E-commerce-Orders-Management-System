<?php

declare(strict_types=1);

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../cart');
    exit;
}

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once __DIR__ . '/couponCheck.php';

Dotenv\Dotenv::createMutable($root)->load();

try {
    $couponCode = strtoupper(trim((string) ($_POST['coupon_code'] ?? '')));
    $email = trim((string) ($_POST['email'] ?? ''));
    $cart = $_SESSION['cart'] ?? [];

    if ($couponCode === '') {
        throw new RuntimeException('Enter a coupon code to apply.');
    }
    if ($email === '' || $cart === []) {
        throw new RuntimeException('Enter a customer email and add products before applying a coupon.');
    }

    $pdo = new PDO(
        'mysql:host=' . $_ENV['HOST'] . ';dbname=' . $_ENV['DB'] . ';charset=utf8mb4',
        $_ENV['USER'],
        $_ENV['PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $customerStmt = $pdo->prepare(
        'SELECT id, email FROM customers WHERE email = :email LIMIT 1'
    );
    $customerStmt->execute(['email' => $email]);
    $customer = $customerStmt->fetch(PDO::FETCH_ASSOC);
    if (!$customer) {
        throw new RuntimeException('No customer exists with that email address.');
    }

    couponCheck($pdo, $couponCode, $customer);

    $submittedQuantities = $_POST['quantities'] ?? [];
    foreach ($submittedQuantities as $productId => $submittedQuantity) {
        if (!isset($cart[$productId])) {
            throw new RuntimeException('The cart contains an invalid product.');
        }
        $quantity = filter_var($submittedQuantity, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($quantity === false) {
            throw new RuntimeException('Quantities must be positive integers.');
        }
        $cart[$productId]['quantity'] = $quantity;
    }

    $_SESSION['cart'] = $cart;
    $_SESSION['applied_coupon'] = $couponCode;
    $_SESSION['applied_coupon_customer_id'] = (int) $customer['id'];
    $_SESSION['cart_message'] = 'Coupon ' . $couponCode . ' applied.';
    unset($_SESSION['cart_error']);
} catch (Throwable $exception) {
    unset($_SESSION['applied_coupon'], $_SESSION['applied_coupon_customer_id']);
    $message = $exception instanceof RuntimeException
        ? $exception->getMessage()
        : 'We could not apply that coupon right now.';
    error_log('Unable to apply coupon: ' . $exception->getMessage());
    $_SESSION['cart_error'] = $message;
}

header('Location: ../cart');
exit;
