<?php

declare(strict_types=1);

class OrderService
{
    private const VAT_PERCENT = [
        'GB' => 20,
        'IE' => 23,
    ];

    private PDO $pdo;

    public function __construct(PDO $pdo)
    {
        $this->pdo = $pdo;
    }

    public function calculateDiscount(int $subtotal, string $percentage): int
    {
        $percentageHundredths = (int) round((float) $percentage * 100);
        return intdiv(max(0, $subtotal) * $percentageHundredths, 10000);
    }

    public function calculateCategoryDiscount(array $items, int $subtotal, string $percentage, ?string $category): int
    {
        $eligibleSubtotal = $subtotal;
        if ($category !== null && $category !== '') {
            $eligibleSubtotal = 0;
            foreach ($items as $item) {
                if (
                    isset($item['category'])
                    && is_string($item['category'])
                    && strcasecmp($item['category'], $category) === 0
                ) {
                    $eligibleSubtotal += $item['unit_price'] * $item['quantity'];
                }
            }
        }

        return $this->calculateDiscount($eligibleSubtotal, $percentage);
    }

    public function calculateTax(int $subtotal, int $discountAmount, string $deliveryCountry): int
    {
        $vatPercent = self::VAT_PERCENT[strtoupper($deliveryCountry)] ?? 0;
        $taxableAmount = max(0, $subtotal - $discountAmount);
        return intdiv($taxableAmount * $vatPercent, 100);
    }

    public function expireOrders(): int
    {
        $this->pdo->beginTransaction();
        try {
            $stmt = $this->pdo->prepare(
                "SELECT id, customer_id
                 FROM orders
                 WHERE status = 'pending'
                   AND payment_status IN ('pending', 'failed')
                   AND created_at <= DATE_SUB(NOW(), INTERVAL 10 MINUTE)
                 FOR UPDATE"
            );
            $stmt->execute();
            $expired = $stmt->fetchAll(PDO::FETCH_ASSOC);

            if ($expired !== []) {
                $orderIds = array_column($expired, 'id');
                $placeholders = implode(',', array_fill(0, count($orderIds), '?'));
                $update = $this->pdo->prepare(
                    "UPDATE orders
                     SET status = 'expired', payment_status = 'expired', updated_at = NOW()
                     WHERE id IN ($placeholders) AND status = 'pending'"
                );
                $update->execute($orderIds);

                $counts = [];
                foreach ($expired as $order) {
                    $customerId = (int) $order['customer_id'];
                    $counts[$customerId] = ($counts[$customerId] ?? 0) + 1;
                }
                $customerUpdate = $this->pdo->prepare(
                    'UPDATE customers
                     SET abandoned_orders_count = abandoned_orders_count + :count
                     WHERE id = :customer_id'
                );
                foreach ($counts as $customerId => $count) {
                    $customerUpdate->execute([
                        'count' => $count,
                        'customer_id' => $customerId,
                    ]);
                }
            }

            $this->pdo->commit();
            return count($expired);
        } catch (Throwable $exception) {
            if ($this->pdo->inTransaction()) {
                $this->pdo->rollBack();
            }
            throw $exception;
        }
    }
}
