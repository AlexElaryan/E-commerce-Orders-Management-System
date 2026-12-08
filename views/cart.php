<?php
$root = dirname(__DIR__);
require_once $root . '/config/database.php';
require_once $root . '/services/couponCheck.php';
require_once $root . '/services/OrderServices.php';
require_once $root . '/models/CartModel.php';

$cart = new CartModel($pdo ?? null, $_SESSION, $user_id ?? null);
$priceColumn = $cart->getPriceColumn();
?>

<section class="cart-page">
    <div class="page-heading">
        <p class="eyebrow">YOUR STORE</p>
        <h1>Your cart</h1>
        <p class="page-description">A few things you picked out for your space.</p>
    </div>

    <?php if ($cart->error !== null): ?>
        <div class="orders-message orders-message-error" role="alert"><?= $cart->escape($cart->error) ?></div>
    <?php elseif ($cart->message !== null): ?>
        <div class="cart-feedback-success" role="status"><?= $cart->escape($cart->message) ?></div>
    <?php endif; ?>

    <?php if (empty($cart->items)): ?>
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
                    <h2>Items in your bag <span class="cart-count-badge"><?= number_format($cart->itemCount) ?> items</span></h2>
                    <span>Price</span>
                </div>

                <?php foreach ($cart->items as $productId => $item): ?>
                    <?php
                    $name = (string) ($item['name'] ?? 'Product');
                    $quantity = max(1, (int) ($item['quantity'] ?? 1));
                    $unitPrice = (int) ($item[$priceColumn] ?? 0);
                    $stockQuantity = max(1, (int) ($item['stock_quantity'] ?? $quantity));
                    $allowOutOfStock = (bool) ($item['allow_out_of_stock'] ?? false);
                    $imageUrl = !empty($item['image_url']) ? (string) $item['image_url'] : 'assets/images/default-placeholder.png';
                    ?>
                    <article class="cart-item">
                        <div class="cart-item-image">
                            <img src="<?= $cart->escape($imageUrl) ?>" alt="<?= $cart->escape($name) ?>">
                        </div>
                        <div class="cart-item-details">
                            <span class="cart-item-category"><?= $cart->escape($item['category'] ?? 'PRODUCT') ?></span>
                            <h3><?= $cart->escape($name) ?></h3>
                            <p><?= $cart->formatMoney($unitPrice) ?> each</p>
                            <div class="quantity-control" role="group" aria-label="Quantity for <?= $cart->escape($name) ?>">
                                <button class="quantity-step" type="button" data-quantity-step="-1" aria-label="Decrease quantity">−</button>
                                <input class="quantity-input" type="number" name="quantities[<?= (int) $productId ?>]" form="checkout-form" min="1" step="1" value="<?= $quantity ?>" max="<?= $allowOutOfStock ? 999999 : $stockQuantity ?>" aria-label="<?= $cart->escape($name) ?> quantity">
                                <button class="quantity-step" type="button" data-quantity-step="1" aria-label="Increase quantity">+</button>
                            </div>
                        </div>
                        <strong class="cart-item-price"><?= $cart->formatMoney($unitPrice * $quantity) ?></strong>
                    </article>
                <?php endforeach; ?>

                <a class="subtle-link cart-continue-link" href="products"><span aria-hidden="true">←</span> Continue shopping</a>
            </div>

            <aside class="cart-summary">
                <p class="eyebrow">YOUR ORDER</p>
                <h2>Order summary</h2>
                <div class="summary-row">
                    <span>Subtotal <small>(<?= number_format($cart->itemCount) ?> items)</small></span>
                    <strong><?= $cart->formatMoney($cart->subtotal) ?></strong>
                </div>
                <div class="summary-row">
                    <span>Discount <small><?= $cart->appliedCouponCode !== '' ? $cart->escape($cart->appliedCouponCode) : 'No coupon applied' ?></small></span>
                    <strong class="discount-value">−<?= $cart->formatMoney($cart->discountAmount) ?></strong>
                </div>
                <div class="summary-row">
                    <span>VAT / taxes</span>
                    <strong class="calculated-value">Calculated at checkout</strong>
                </div>
                <div class="summary-row">
                    <span>Delivery</span>
                    <strong class="free-delivery">Free</strong>
                </div>
                <div class="summary-total">
                    <span>Total before tax</span>
                    <strong><?= $cart->formatMoney($cart->getTotalBeforeTax()) ?></strong>
                </div>
                <p class="summary-note">Any coupon discount and applicable taxes will be reflected in your final order total.</p>
                
                <form id="checkout-form" action="services/checkout.php" method="POST">
                    <label>
                        Customer email
                        <input type="email" name="email" value="<?= $cart->escape($cart->customerEmail) ?>" required>
                    </label>
                    <label>
                        Coupon code
                        <input type="text" name="coupon_code" value="<?= $cart->escape($cart->appliedCouponCode) ?>" placeholder="Optional">
                        <button type="submit" name="action" value="apply_coupon" class="coupon_check_btn" formaction="services/apply_coupon.php">Apply</button>
                    </label>
                    <button type="submit" class="primary-link">Place order</button>
                </form>
            </aside>
        </div>
    <?php endif; ?>
</section>
