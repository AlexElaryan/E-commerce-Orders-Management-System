<?php
$cartItems = $_SESSION['cart'] ?? [];
$cartError = $_SESSION['cart_error'] ?? null;
$cartMessage = $_SESSION['cart_message'] ?? null;
unset($_SESSION['cart_error'], $_SESSION['cart_message']);

$escape = static function ($value) {
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
};
$root = dirname(__DIR__);
$formatMoney = static function ($amount) use (&$cartCurrency) {
    $symbol = $cartCurrency === 'GBP' ? '£' : '€';
    return $symbol . number_format(((int) $amount) / 100, 2);
};

require_once $root . '/services/couponCheck.php';
require_once $root . '/services/OrderServices.php';

$cartCurrency = 'EUR';
try {
    require_once $root . '/vendor/autoload.php';
    Dotenv\Dotenv::createImmutable($root)->load();
    $pdo = new PDO(
        'mysql:host=' . $_ENV['HOST'] . ';dbname=' . $_ENV['DB'] . ';charset=utf8mb4',
        $_ENV['USER'],
        $_ENV['PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $customerStmt = $pdo->prepare(
        'SELECT id, email, order_currency FROM customers WHERE id = :id'
    );
    $customerStmt->execute(['id' => $_ENV['USER_ID']]);
    $customer = $customerStmt->fetch(PDO::FETCH_ASSOC);
    if ($customer) {
        $cartCurrency = $customer['order_currency'];
    }
} catch (Throwable $exception) {
    $customer = ['email' => '', 'order_currency' => 'EUR'];
    error_log('Unable to load cart customer currency: ' . $exception->getMessage());
}

$priceColumn = $cartCurrency === 'GBP' ? 'price_gbp_minor' : 'price_eur_minor';

$itemCount = 0;
$subtotal = 0;
$discountAmount = 0;
$appliedCouponCode = (string) ($_SESSION['applied_coupon'] ?? '');
foreach ($cartItems as $item) {
    $quantity = max(0, (int) ($item['quantity'] ?? 0));
    $itemCount += $quantity;
    $subtotal += (int) ($item[$priceColumn] ?? 0) * $quantity;
}

if (
    $appliedCouponCode !== ''
    && $customer
    && isset($pdo)
    && (int) ($_SESSION['applied_coupon_customer_id'] ?? 0) === (int) $customer['id']
) {
    try {
        $coupon = couponCheck($pdo, $appliedCouponCode, $customer);
        $discountItems = [];
        foreach ($cartItems as $item) {
            $discountItems[] = [
                'category' => $item['category'] ?? null,
                'unit_price' => (int) ($item[$priceColumn] ?? 0),
                'quantity' => max(0, (int) ($item['quantity'] ?? 0)),
            ];
        }
        $discountAmount = (new OrderService($pdo))->calculateCategoryDiscount(
            $discountItems,
            $subtotal,
            (string) $coupon['discount_percentage'],
            $coupon['category']
        );
    } catch (RuntimeException $exception) {
        unset($_SESSION['applied_coupon'], $_SESSION['applied_coupon_customer_id']);
        $appliedCouponCode = '';
        $cartError = $exception->getMessage();
    }
}
?>

<section class="cart-page">
    <div class="page-heading">
        <p class="eyebrow">YOUR STORE</p>
        <h1>Your cart</h1>
        <p class="page-description">A few things you picked out for your space.</p>
    </div>

    <?php if ($cartError !== null): ?>
        <div class="orders-message orders-message-error" role="alert"><?= $escape($cartError) ?></div>
    <?php elseif ($cartMessage !== null): ?>
        <div class="cart-feedback-success" role="status"><?= $escape($cartMessage) ?></div>
    <?php endif; ?>

    <?php if (count($cartItems) === 0): ?>
        <div class="cart-empty-state">
            <span class="cart-empty-icon" aria-hidden="true">⌑</span>
            <h2>Your cart is empty</h2>
            <p>Browse the catalogue and add a product to see it here.</p>
            <a class="primary-link" href="products">Explore products <span aria-hidden="true">→</span></a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <div class="cart-items">
                <div class="cart-list-heading">
                    <h2>Items in your bag <span class="cart-count-badge"><?= number_format($itemCount) ?> items</span></h2>
                    <span>Price</span>
                </div>

                <?php foreach ($cartItems as $productId => $item): ?>
                    <?php
                    $name = (string) ($item['name'] ?? 'Product');
                    $quantity = max(1, (int) ($item['quantity'] ?? 1));
                    $unitPrice = (int) ($item[$priceColumn] ?? 0);
                    $stockQuantity = max(1, (int) ($item['stock_quantity'] ?? $quantity));
                    $allowOutOfStock = (bool) ($item['allow_out_of_stock'] ?? false);
                    $imageUrl = !empty($item['image_url'])
                        ? (string) $item['image_url']
                        : 'assets/images/default-placeholder.png';
                    ?>
                    <article class="cart-item">
                        <div class="cart-item-image">
                            <img src="<?= $escape($imageUrl) ?>" alt="<?= $escape($name) ?>">
                        </div>
                        <div class="cart-item-details">
                            <span class="cart-item-category"><?= $escape($item['category'] ?? 'PRODUCT') ?></span>
                            <h3><?= $escape($name) ?></h3>
                            <p><?= $formatMoney($unitPrice) ?> each</p>
                            <div class="quantity-control" role="group" aria-label="Quantity for <?= $escape($name) ?>">
                                <button class="quantity-step" type="button" data-quantity-step="-1" aria-label="Decrease quantity">−</button>
                                <input
                                    class="quantity-input"
                                    type="number"
                                    name="quantities[<?= (int) $productId ?>]"
                                    form="checkout-form"
                                    min="1"
                                    step="1"
                                    value="<?= $quantity ?>"
                                    max="<?= $allowOutOfStock ? 999999 : $stockQuantity ?>"
                                    aria-label="<?= $escape($name) ?> quantity"
                                >
                                <button class="quantity-step" type="button" data-quantity-step="1" aria-label="Increase quantity">+</button>
                            </div>
                        </div>
                        <strong class="cart-item-price"><?= $formatMoney($unitPrice * $quantity) ?></strong>
                    </article>
                <?php endforeach; ?>

                <a class="subtle-link cart-continue-link" href="products"><span aria-hidden="true">←</span> Continue shopping</a>
            </div>

            <aside class="cart-summary">
                <p class="eyebrow">YOUR ORDER</p>
                <h2>Order summary</h2>
                <div class="summary-row">
                    <span>Subtotal <small>(<?= number_format($itemCount) ?> items)</small></span>
                    <strong><?= $formatMoney($subtotal) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Discount <small><?= $appliedCouponCode !== '' ? $escape($appliedCouponCode) : 'No coupon applied' ?></small></span>
                    <strong class="discount-value">−<?= $formatMoney($discountAmount) ?></strong>
                </div>
                <div class="summary-row">
                    <span>VAT / taxes</span>
                    <strong class="calculated-value">Calculated at checkout</strong>
                </div>
                <div class="summary-row"><span>Delivery</span><strong class="free-delivery">Free</strong></div>
                <div class="summary-total"><span>Total before tax</span><strong><?= $formatMoney($subtotal - $discountAmount) ?></strong></div>
                <p class="summary-note">Any coupon discount and applicable taxes will be reflected in your final order total.</p>
                <form id="checkout-form" action="services/checkout.php" method="POST">
                    <label>
                        Customer email
                        <input type="email" name="email" value="<?= $escape($customer['email'] ?? '') ?>" required>
                    </label>
                    <label>
                        Coupon code
                        <input type="text" name="coupon_code" value="<?= $escape($appliedCouponCode) ?>" placeholder="Optional">
                        <button
                            type="submit"
                            name="action"
                            value="apply_coupon"
                            class="coupon_check_btn"
                            formaction="services/apply_coupon.php"
                        >Apply</button>
                    </label>
                    <button type="submit" class="primary-link">Place order</button>
                </form>
            </aside>
        </div>
    <?php endif; ?>
</section>
