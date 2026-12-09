<?php

declare(strict_types=1);

require_once __DIR__ . '/Model.php';

class CartModel extends Model
{
    public array $items = [];
    public int $itemCount = 0;
    public int $subtotal = 0;
    public int $discountAmount = 0;
    public string $appliedCouponCode = '';

    public function __construct(?PDO $pdo, array &$session, string|int|null $userId)
    {
        parent::__construct($pdo, $session, $userId);

        $this->consumeFlashMessages($session, 'cart_error', 'cart_message');

        $this->items = $session['cart'] ?? [];
        $this->calculateTotals();
        $this->applyCoupon($session);
    }

    private function calculateTotals(): void
    {
        $priceCol = $this->getPriceColumn();

        foreach ($this->items as $item) {
            $qty = max(0, (int) ($item['quantity'] ?? 0));
            $this->itemCount += $qty;
            $this->subtotal += (int) ($item[$priceCol] ?? 0) * $qty;
        }
    }

    private function applyCoupon(array &$session): void
    {
        $code = (string) ($session['applied_coupon'] ?? '');
        $couponCustomerId = (int) ($session['applied_coupon_customer_id'] ?? 0);

        if ($code === '' || !$this->customer || !$this->pdo || $couponCustomerId !== (int) $this->customer['id']) {
            return;
        }

        try {
            $orderService = new OrderService($this->pdo);

            $coupon = $orderService->couponCheck($this->pdo, $code, $this->customer);
            $priceCol = $this->getPriceColumn();
            $discountItems = [];

            foreach ($this->items as $item) {
                $discountItems[] = [
                    'category'   => $item['category'] ?? null,
                    'unit_price' => (int) ($item[$priceCol] ?? 0),
                    'quantity'   => max(0, (int) ($item['quantity'] ?? 0)),
                ];
            }

            $this->discountAmount = $orderService->calculateCategoryDiscount(
                $discountItems,
                $this->subtotal,
                (string) $coupon['discount_percentage'],
                $coupon['category']
            );
            $this->appliedCouponCode = $code;
        } catch (RuntimeException $e) {
            unset($session['applied_coupon'], $session['applied_coupon_customer_id']);
            $this->error = $e->getMessage();
        }
    }

    public function getTotalBeforeTax(): int
    {
        return $this->subtotal - $this->discountAmount;
    }
}
