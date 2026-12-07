<?php

declare(strict_types=1);

$root = dirname(__DIR__);
require_once $root . '/vendor/autoload.php';
require_once __DIR__ . '/OrderServices.php';

Dotenv\Dotenv::createImmutable($root)->load();

try {
    $pdo = new PDO(
        'mysql:host=' . $_ENV['HOST'] . ';dbname=' . $_ENV['DB'] . ';charset=utf8mb4',
        $_ENV['USER'],
        $_ENV['PASS'],
        [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]
    );
    $count = (new OrderService($pdo))->expireOrders();
    fwrite(STDOUT, "Expired {$count} order(s).\n");
} catch (Throwable $exception) {
    fwrite(STDERR, 'Order expiration failed: ' . $exception->getMessage() . "\n");
    exit(1);
}
