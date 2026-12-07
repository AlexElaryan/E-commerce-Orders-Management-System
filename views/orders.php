<?php
$root = dirname(__DIR__);

require_once $root . '/vendor/autoload.php';

Dotenv\Dotenv::createMutable($root)->load();

$orders = [];
$ordersError = null;
$currencyAmount = static function ($amount) {
    return number_format(((int) $amount) / 100, 2);
};
$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};

try {
    $pdo = new PDO(
        'mysql:host=' . $_ENV['HOST'] . ';dbname=' . $_ENV['DB'] . ';charset=utf8mb4',
        $_ENV['USER'],
        $_ENV['PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );

    $stmt = $pdo->prepare(
        'SELECT
            o.id AS order_id,
            o.currency,
            o.subtotal,
            o.discount_amount,
            o.tax_amount,
            o.total_amount,
            o.status,
            o.payment_status,
            o.created_at,
            oi.id AS item_id,
            oi.product_id,
            oi.quantity,
            oi.unit_price,
            oi.total_price,
            p.name AS product_name
        FROM orders o
        LEFT JOIN order_items oi ON oi.order_id = o.id
        LEFT JOIN products p ON p.id = oi.product_id
        WHERE o.customer_id = :customer_id
        ORDER BY o.created_at DESC, oi.id ASC'
    );
    $stmt->execute(['customer_id' => $_ENV['USER_ID']]);

    foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
        $orderId = $row['order_id'];

        if (!isset($orders[$orderId])) {
            $orders[$orderId] = [
                'id' => $orderId,
                'currency' => $row['currency'],
                'subtotal' => $row['subtotal'],
                'discount_amount' => $row['discount_amount'],
                'tax_amount' => $row['tax_amount'],
                'total_amount' => $row['total_amount'],
                'status' => $row['status'],
                'payment_status' => $row['payment_status'],
                'created_at' => $row['created_at'],
                'items' => [],
            ];
        }

        if ($row['item_id'] !== null) {
            $orders[$orderId]['items'][] = [
                'product_id' => $row['product_id'],
                'product_name' => $row['product_name'],
                'quantity' => $row['quantity'],
                'unit_price' => $row['unit_price'],
                'total_price' => $row['total_price'],
            ];
        }
    }

    $orders = array_values($orders);
} catch (PDOException $exception) {
    error_log('Unable to load customer orders: ' . $exception->getMessage());
    $ordersError = 'Your orders are temporarily unavailable. Please try again later.';
}

$orderCount = count($orders);
$deliveredOrderCount = count(array_filter(
    $orders,
    static function ($order) {
        return strtolower((string) $order['status']) === 'completed';
    }
));
$orderError = $_SESSION['order_error'] ?? null;
$orderMessage = $_SESSION['order_message'] ?? null;
unset($_SESSION['order_error'], $_SESSION['order_message']);
?>

<section class="orders-page">
    <div class="page-heading">
        <p class="eyebrow">YOUR STORE</p>
        <h1>Your orders</h1>
        <p class="page-description">A little history of the things you’ve brought home.</p>
    </div>

    <?php if ($orderError !== null): ?>
        <div class="orders-message orders-message-error" role="alert"><?= $escape($orderError) ?></div>
    <?php elseif ($orderMessage !== null): ?>
        <div class="orders-message" role="status"><?= $escape($orderMessage) ?></div>
    <?php endif; ?>

    <?php if ($ordersError !== null): ?>
        <div class="orders-message orders-message-error" role="alert">
            <?= $escape($ordersError) ?>
        </div>
    <?php else: ?>
        <div class="orders-overview">
            <div>
                <span class="orders-overview-icon" aria-hidden="true">▤</span>
                <div>
                    <strong><?= number_format($orderCount) ?> <?= $orderCount === 1 ? 'order' : 'orders' ?></strong>
                    <span>Since joining Orderly</span>
                </div>
            </div>
            <div>
                <span class="orders-overview-icon orders-overview-icon-green" aria-hidden="true">✓</span>
                <div>
                    <strong><?= number_format($deliveredOrderCount) ?> delivered</strong>
                    <span>All safely at home</span>
                </div>
            </div>
            <div class="orders-overview-note">Thanks for shopping with us <span aria-hidden="true">♡</span></div>
        </div>

        <div class="orders-list-heading">
            <div>
                <p class="eyebrow">ORDER HISTORY</p>
                <h2>Recent orders</h2>
            </div>
            <span><?= number_format($orderCount) ?> <?= $orderCount === 1 ? 'order' : 'orders' ?></span>
        </div>

        <?php if ($orderCount === 0): ?>
            <div class="orders-message">
                <h3>No orders yet</h3>
                <p>Your orders will appear here after you place one.</p>
            </div>
        <?php else: ?>
            <div class="orders-list">
                <?php foreach ($orders as $order): ?>
                    <?php
                    $status = (string) ($order['status'] ?? 'unknown');
                    $statusKey = strtolower($status);
                    $statusClass = $statusKey === 'completed'
                        ? 'status-delivered'
                        : (in_array($statusKey, ['in transit', 'in_transit', 'shipped', 'processing'], true)
                            ? 'status-transit'
                            : 'status-neutral');
                    $createdAt = strtotime((string) $order['created_at']);
                    ?>
                    <article class="order-card">
                        <div class="order-card-top">
                            <div>
                                <span class="order-label">ORDER NUMBER</span>
                                <strong>#ORD-<?= $escape($order['id']) ?></strong>
                            </div>
                            <div class="order-card-badges">
                                <span class="order-status <?= $statusClass ?>">
                                    <i></i> <?= $escape(ucwords(str_replace(['_', '-'], ' ', $status))) ?>
                                </span>
                                <span class="payment-status">
                                    Payment: <?= $escape(ucwords(str_replace(['_', '-'], ' ', (string) ($order['payment_status'] ?? 'unknown')))) ?>
                                </span>
                            </div>
                        </div>

                        <div class="order-card-content">
                            <div class="order-items">
                                <?php foreach ($order['items'] as $item): ?>
                                    <div class="order-product-preview">
                                        <div>
                                            <strong>
                                                <?= $escape($item['product_name'] ?? 'Product #' . $item['product_id']) ?>
                                            </strong>
                                            <span>
                                                <?= number_format((int) $item['quantity']) ?> ×
                                                <?= $escape($order['currency']) ?> <?= $currencyAmount($item['unit_price']) ?>
                                            </span>
                                        </div>
                                        <strong class="order-item-total">
                                            <?= $escape($order['currency']) ?> <?= $currencyAmount($item['total_price']) ?>
                                        </strong>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (count($order['items']) === 0): ?>
                                    <span class="order-no-items">No item details available for this order.</span>
                                <?php endif; ?>
                            </div>
                            <div class="order-meta">
                                <span class="order-label">ORDER DATE</span>
                                <strong><?= $createdAt === false ? $escape($order['created_at']) : date('M j, Y', $createdAt) ?></strong>
                            </div>
                        </div>

                        <div class="order-price-breakdown">
                            <div><span>Subtotal</span><strong><?= $escape($order['currency']) ?> <?= $currencyAmount($order['subtotal']) ?></strong></div>
                            <div><span>Discount</span><strong>− <?= $escape($order['currency']) ?> <?= $currencyAmount($order['discount_amount']) ?></strong></div>
                            <div><span>VAT</span><strong><?= $escape($order['currency']) ?> <?= $currencyAmount($order['tax_amount']) ?></strong></div>
                            <div class="order-total"><span>Order total</span><strong><?= $escape($order['currency']) ?> <?= $currencyAmount($order['total_amount']) ?></strong></div>
                        </div>
                        <?php if ($statusKey === 'pending'): ?>
                            <form class="order-actions" action="services/order_actions.php" method="POST">
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <?php if (in_array(strtolower((string) $order['payment_status']), ['pending', 'failed'], true)): ?>
                                    <button class="order-action-primary" type="submit" name="action" value="pay_success">Successful payment</button>
                                    <?php if (strtolower((string) $order['payment_status']) === 'pending'): ?>
                                        <button class="order-action-secondary" type="submit" name="action" value="pay_failure">Failed payment</button>
                                    <?php else: ?>
                                        <button class="order-action-secondary" type="submit" name="action" value="pay_failure">Retry payment as failed</button>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </form>
                        <?php elseif ($statusKey === 'completed' && strtolower((string) $order['payment_status']) === 'paid'): ?>
                            <form class="order-actions" action="services/order_actions.php" method="POST">
                                <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                <button class="order-action-secondary" type="submit" name="action" value="refund">Request refund</button>
                            </form>
                        <?php endif; ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</section>
