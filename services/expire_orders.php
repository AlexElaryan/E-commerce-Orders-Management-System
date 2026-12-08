<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require_once __DIR__ . '/OrderServices.php';

try {
    require_once $root . '/config/database.php';
    $count = (new OrderService($pdo))->expireOrders();
    fwrite(STDOUT, "Expired {$count} order(s).\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Order expiration failed: ' . $exception->getMessage() . "\n");
    exit(1);
}
