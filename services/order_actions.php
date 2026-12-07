<?php

declare(strict_types=1);

session_start();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ../orders');
    exit;
}

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once __DIR__ . '/OrderServices.php';

Dotenv\Dotenv::createMutable($root)->load();

$orderId = filter_var($_POST['order_id'] ?? null, FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1],
]);
$action = (string) ($_POST['action'] ?? '');

if ($orderId === false || !in_array($action, ['pay_success', 'pay_failure', 'refund'], true)) {
    $_SESSION['order_error'] = 'Invalid order action.';
    header('Location: ../orders');
    exit;
}

try {
    $pdo = new PDO(
        'mysql:host=' . $_ENV['HOST'] . ';dbname=' . $_ENV['DB'] . ';charset=utf8mb4',
        $_ENV['USER'],
        $_ENV['PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    (new OrderService($pdo))->expireOrders();
    $pdo->beginTransaction();

    $stmt = $pdo->prepare(
        'SELECT * FROM orders
         WHERE id = :id
           AND customer_id = :customer_id
         FOR UPDATE'
    );
    $stmt->execute([
        'id' => $orderId,
        'customer_id' => (int) $_ENV['USER_ID'],
    ]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) {
        throw new RuntimeException('Order not found.');
    }

    $orderStatus = strtolower(trim((string) $order['status']));
    $paymentStatus = strtolower(trim((string) $order['payment_status']));

    if ($action === 'pay_success') {
        if ($orderStatus !== 'pending' || !in_array($paymentStatus, ['pending', 'failed'], true)) {
            throw new RuntimeException('This order cannot be paid.');
        }

        $itemStmt = $pdo->prepare(
            'SELECT oi.product_id, oi.quantity, p.name, p.allow_out_of_stock, p.stock_quantity
             FROM order_items oi
             JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = :order_id
             FOR UPDATE'
        );
        $itemStmt->execute(['order_id' => $orderId]);
        $items = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

        $stockUpdate = $pdo->prepare(
            'UPDATE products
             SET stock_quantity = GREATEST(stock_quantity - :quantity, 0)
             WHERE id = :product_id'
        );
        foreach ($items as $item) {
            if ((int) $item['stock_quantity'] < (int) $item['quantity'] && !(bool) $item['allow_out_of_stock']) {
                throw new RuntimeException('There is no longer enough stock to complete this payment.');
            }
            $stockUpdate->execute([
                'quantity' => (int) $item['quantity'],
                'product_id' => (int) $item['product_id'],
            ]);
        }

        $update = $pdo->prepare(
            "UPDATE orders
             SET status = 'completed', payment_status = 'paid', updated_at = NOW()
             WHERE id = :id"
        );
        $update->execute(['id' => $orderId]);
        $pdo->prepare(
            'UPDATE customers
             SET completed_orders_count = completed_orders_count + 1
             WHERE id = :customer_id'
        )->execute(['customer_id' => (int) $order['customer_id']]);

        $customerStmt = $pdo->prepare(
            'SELECT name, email FROM customers WHERE id = :id'
        );
        $customerStmt->execute(['id' => (int) $order['customer_id']]);
        $customer = $customerStmt->fetch(PDO::FETCH_ASSOC);

        $pdo->commit();

        $logDir = $root . '/logs';
        if (!is_dir($logDir)) {
            mkdir($logDir, 0775, true);
        }
        $productLines = [];
        foreach ($items as $item) {
            $productLines[] = $item['name'] . ' x ' . $item['quantity'];
        }
        $confirmation = sprintf(
            "Order #%d | %s <%s> | %s | Paid | Total: %d %s\n",
            $orderId,
            $customer['name'],
            $customer['email'],
            implode(', ', $productLines),
            $order['total_amount'],
            $order['currency']
        );
        @file_put_contents($logDir . '/order-confirmations.log', $confirmation, FILE_APPEND);
        $_SESSION['order_message'] = 'Payment succeeded for order #' . $orderId . '.';
    } elseif ($action === 'pay_failure') {
        if ($orderStatus !== 'pending' || !in_array($paymentStatus, ['pending', 'failed'], true)) {
            throw new RuntimeException('Payment failure cannot be recorded for this order.');
        }
        $update = $pdo->prepare(
            "UPDATE orders
             SET payment_status = 'failed', updated_at = NOW()
             WHERE id = :id"
        );
        $update->execute(['id' => $orderId]);
        $pdo->commit();
        $_SESSION['order_error'] = 'Payment failed. You can retry before the order expires.';
    } else {
        if ($orderStatus !== 'completed' || $paymentStatus !== 'paid') {
            throw new RuntimeException('Only successfully paid orders can be refunded.');
        }

        $itemsStmt = $pdo->prepare(
            'SELECT product_id, quantity FROM order_items WHERE order_id = :order_id FOR UPDATE'
        );
        $itemsStmt->execute(['order_id' => $orderId]);
        $refundItems = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

        $stockUpdate = $pdo->prepare(
            'UPDATE products
             SET stock_quantity = stock_quantity + :quantity
             WHERE id = :product_id'
        );
        foreach ($refundItems as $item) {
            $stockUpdate->execute([
                'quantity' => (int) $item['quantity'],
                'product_id' => (int) $item['product_id'],
            ]);
        }
        $update = $pdo->prepare(
            "UPDATE orders
             SET status = 'refunded', payment_status = 'refunded', updated_at = NOW()
             WHERE id = :id"
        );
        $update->execute(['id' => $orderId]);
        $pdo->commit();
        $_SESSION['order_message'] = 'Order #' . $orderId . ' was refunded.';
    }
} catch (Throwable $exception) {
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    $message = $exception instanceof RuntimeException
        ? $exception->getMessage()
        : 'The order action could not be completed.';
    error_log('Unable to process order action: ' . $exception->getMessage());
    $_SESSION['order_error'] = $message;
}

header('Location: ../orders');
exit;
