<?php

declare(strict_types=1);

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../cart');
    exit;
}

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once __DIR__ . '/OrderServices.php';

Dotenv\Dotenv::createMutable($root)->load();

try {
    $pdo = new PDO(
        'mysql:host=' . $_ENV['HOST'] . ';dbname=' . $_ENV['DB'] . ';charset=utf8mb4',
        $_ENV['USER'],
        $_ENV['PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $email = trim((string) ($_POST['email'] ?? ''));
    $couponCode = strtoupper(trim((string) ($_POST['coupon_code'] ?? '')));
    $cart = $_SESSION['cart'] ?? [];
    $submittedQuantities = $_POST['quantities'] ?? [];

    if ($email === '' || $cart === []) {
        throw new RuntimeException('Enter a valid customer email and add at least one product.');
    }

    $customerStmt = $pdo->prepare(
        'SELECT id, name, email, delivery_country, order_currency
         FROM customers
         WHERE email = :email
         LIMIT 1'
    );
    $customerStmt->execute(['email' => $email]);
    $customer = $customerStmt->fetch(PDO::FETCH_ASSOC);
    if (!$customer) {
        throw new RuntimeException('No customer exists with that email address.');
    }

    $pdo->beginTransaction();
    $items = [];
    $subtotal = 0;
    $productSelect = $pdo->prepare(
        'SELECT id, name, category, stock_quantity, allow_out_of_stock,
                price_gbp_minor, price_eur_minor
         FROM products
         WHERE id = :id
         FOR UPDATE'
    );

    foreach ($cart as $productId => $cartItem) {
        $submittedQuantity = $submittedQuantities[$productId] ?? $cartItem['quantity'] ?? null;
        $quantity = filter_var($submittedQuantity, FILTER_VALIDATE_INT, [
            'options' => ['min_range' => 1],
        ]);
        if ($quantity === false) {
            throw new RuntimeException('Quantities must be positive integers.');
        }

        $productSelect->execute(['id' => (int) $productId]);
        $product = $productSelect->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            throw new RuntimeException('One of the selected products no longer exists.');
        }

        $priceColumn = $customer['order_currency'] === 'GBP'
            ? 'price_gbp_minor'
            : 'price_eur_minor';
        $unitPrice = (int) $product[$priceColumn];
        if ($unitPrice <= 0) {
            throw new RuntimeException('One of the selected products has no price in your currency.');
        }
        if ((int) $product['stock_quantity'] < $quantity && !(bool) $product['allow_out_of_stock']) {
            throw new RuntimeException('Requested quantity exceeds stock for ' . $product['name'] . '.');
        }

        $lineTotal = $unitPrice * $quantity;
        $subtotal += $lineTotal;
        $items[] = [
            'product_id' => (int) $product['id'],
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'total_price' => $lineTotal,
            'category' => $product['category'],
        ];
    }

    $discountAmount = 0;
    if ($couponCode !== '') {
        $couponStmt = $pdo->prepare(
            'SELECT id, discount_percentage, category, expires_at
             FROM discount_coupons
             WHERE code = :code
               AND customer_id = :customer_id
               AND expires_at > NOW()
             LIMIT 1'
        );
        $couponStmt->execute([
            'code' => $couponCode,
            'customer_id' => (int) $customer['id'],
        ]);
        $coupon = $couponStmt->fetch(PDO::FETCH_ASSOC);
        if (!$coupon) {
            throw new RuntimeException('The coupon is invalid, expired, or does not belong to this customer.');
        }

        $service = new OrderService($pdo);
        $discountAmount = $service->calculateCategoryDiscount(
            $items,
            $subtotal,
            (string) $coupon['discount_percentage'],
            $coupon['category']
        );
    } else {
        $service = new OrderService($pdo);
    }

    $taxAmount = $service->calculateTax(
        $subtotal,
        $discountAmount,
        (string) $customer['delivery_country']
    );
    $totalAmount = $subtotal - $discountAmount + $taxAmount;

    $orderStmt = $pdo->prepare(
        "INSERT INTO orders
            (customer_id, currency, subtotal, discount_amount, tax_amount, total_amount, status, payment_status)
         VALUES
            (:customer_id, :currency, :subtotal, :discount_amount, :tax_amount, :total_amount, 'pending', 'pending')"
    );
    $orderStmt->execute([
        'customer_id' => (int) $customer['id'],
        'currency' => $customer['order_currency'],
        'subtotal' => $subtotal,
        'discount_amount' => $discountAmount,
        'tax_amount' => $taxAmount,
        'total_amount' => $totalAmount,
    ]);
    $orderId = (int) $pdo->lastInsertId();

    $itemStmt = $pdo->prepare(
        'INSERT INTO order_items
            (order_id, product_id, quantity, unit_price, total_price)
         VALUES
            (:order_id, :product_id, :quantity, :unit_price, :total_price)'
    );
    foreach ($items as $item) {
        $itemStmt->execute([
            'order_id' => $orderId,
            'product_id' => $item['product_id'],
            'quantity' => $item['quantity'],
            'unit_price' => $item['unit_price'],
            'total_price' => $item['total_price'],
        ]);
    }

    $pdo->commit();
    unset($_SESSION['cart']);
    unset($_SESSION['applied_coupon'], $_SESSION['applied_coupon_customer_id']);
    $_SESSION['order_message'] = 'Order #' . $orderId . ' created successfully.';
    header('Location: ../orders');
    exit;
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $message = $exception instanceof RuntimeException
        ? $exception->getMessage()
        : 'We could not create the order right now.';
    error_log('Unable to create order: ' . $exception->getMessage());
    $_SESSION['cart_error'] = $message;
    header('Location: ../cart');
    exit;
}
