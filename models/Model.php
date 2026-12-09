<?php

declare(strict_types=1);

abstract class Model
{
    public ?string $error = null;
    public ?string $message = null;
    public string $currency = 'EUR';
    public string $customerEmail = '';

    protected ?PDO $pdo;
    protected ?array $customer = null;

    public function __construct(?PDO $pdo, array &$session, string|int|null $userId = null)
    {
        $this->pdo = $pdo;
        $this->loadCustomer($userId);
    }

    protected function consumeFlashMessages(array &$session, string $errorKey, string $messageKey): void
    {
        $this->error = $session[$errorKey] ?? null;
        $this->message = $session[$messageKey] ?? null;
        unset($session[$errorKey], $session[$messageKey]);
    }

    protected function loadCustomer(string|int|null $userId): void
    {
        if (!$this->pdo || !$userId) {
            return;
        }

        try {
            $stmt = $this->pdo->prepare(
                'SELECT *
                 FROM customers
                 WHERE id = :id'
            );
            $stmt->execute(['id' => $userId]);
            $customer = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($customer) {
                $this->customer = $customer;
                $this->currency = $customer['order_currency'] ?? 'EUR';
                $this->customerEmail = $customer['email'] ?? '';
            }
        } catch (Throwable $e) {
            error_log('Unable to load customer data: ' . $e->getMessage());
        }
    }

    public function getCustomer(): ?array
    {
        return $this->customer;
    }

    public function getPriceColumn(): string
    {
        return $this->currency === 'GBP' ? 'price_gbp_minor' : 'price_eur_minor';
    }

    public function formatMoney(int $amount): string
    {
        $symbol = $this->currency === 'GBP' ? '£' : '€';
        return $symbol . number_format($amount / 100, 2);
    }

    public function escape(mixed $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
    }
}
