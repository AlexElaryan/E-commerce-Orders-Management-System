<?php

declare(strict_types=1);

require_once __DIR__ . '/Model.php';

class OrdersModel extends Model
{
    public array $orders = [];
    public ?string $ordersError = null;

    public function __construct(?PDO $pdo, array &$session, string|int|null $userId)
    {
        parent::__construct($pdo, $session, $userId);
        $this->consumeFlashMessages($session, 'order_error', 'order_message');

        if ($this->pdo && $userId) {
            $this->orders = $this->loadOrders($userId);
        }
    }

    private function loadOrders(string|int $userId): array
    {
        try {
            $stmt = $this->pdo->prepare(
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
            $stmt->execute(['customer_id' => $userId]);

            $orders = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $orderId = (int) $row['order_id'];
                if (!isset($orders[$orderId])) {
                    $orders[$orderId] = [
                        'id' => $orderId,
                        'currency' => $row['currency'],
                        'subtotal' => (int) $row['subtotal'],
                        'discount_amount' => (int) $row['discount_amount'],
                        'tax_amount' => (int) $row['tax_amount'],
                        'total_amount' => (int) $row['total_amount'],
                        'status' => $row['status'],
                        'payment_status' => $row['payment_status'],
                        'created_at' => $row['created_at'],
                        'items' => [],
                    ];
                }

                if ($row['item_id'] !== null) {
                    $orders[$orderId]['items'][] = [
                        'product_id' => (int) $row['product_id'],
                        'product_name' => $row['product_name'],
                        'quantity' => (int) $row['quantity'],
                        'unit_price' => (int) $row['unit_price'],
                        'total_price' => (int) $row['total_price'],
                    ];
                }
            }

            return array_values($orders);
        } catch (PDOException $exception) {
            error_log('Unable to load customer orders: ' . $exception->getMessage());
            $this->ordersError = 'Your orders are temporarily unavailable. Please try again later.';
            return [];
        }
    }

    public function formatCurrencyAmount(int $amount): string
    {
        return number_format($amount / 100, 2);
    }
}
