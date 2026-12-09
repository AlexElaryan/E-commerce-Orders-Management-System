<?php

declare(strict_types=1);

require_once __DIR__ . '/Model.php';

class UserModel extends Model
{
    public function __construct(?PDO $pdo, array &$session, string|int|null $userId)
    {
        parent::__construct($pdo, $session, $userId);
    }

    public function getUser(): ?array
    {
        return $this->getCustomer();
    }
}