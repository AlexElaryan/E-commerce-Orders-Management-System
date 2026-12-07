<?php
session_start();
$request = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

$basePath = dirname($_SERVER['SCRIPT_NAME']);
if ($basePath !== '/' && $basePath !== '\\') {
    $request = substr($request, strlen($basePath));
}

$request = '/' . ltrim($request, '/');

$name = 'Orderly';
$title = 'Orderly';
$view = __DIR__ . '/views/404.php';

switch ($request) {
    case '':
    case '/':
    case '/home':
        $title = 'Home | Orderly';
        $view = __DIR__ . '/views/home.php';
        break;

    case '/products':
        $title = 'Products | Orderly';
        $view = __DIR__ . '/views/products.php';
        break;

    case '/cart':
        $title = 'Cart | Orderly';
        $view = __DIR__ . '/views/cart.php';
        break;

    case '/orders':
        $title = 'Orders | Orderly';
        $view = __DIR__ . '/views/orders.php';
        break;

    default:
        http_response_code(404);
        break;
}

require __DIR__ . '/views/layout.php';
