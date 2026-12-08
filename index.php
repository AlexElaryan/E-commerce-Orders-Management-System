<?php

declare(strict_types=1);

session_start();

require_once __DIR__ . '/Router.php';
require_once __DIR__ . '/controllers/PageController.php';

$router = new Router();
$pageController = new PageController();

$router->get('/', static fn() => $pageController->home());
$router->get('/home', static fn() => $pageController->home());
$router->get('/products', static fn() => $pageController->products());
$router->get('/cart', static fn() => $pageController->cart());
$router->get('/orders', static fn() => $pageController->orders());

$router->dispatch();

