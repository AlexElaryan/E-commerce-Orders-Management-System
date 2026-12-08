<?php
    $root = dirname(__DIR__);

    require_once "$root/vendor/autoload.php";

    $dotenv = Dotenv\Dotenv::createImmutable($root);
    $dotenv->load();

    $host = $_ENV['HOST'];
    $db   = $_ENV['DB'];
    $user = $_ENV['USER'];
    $pass = $_ENV['PASS'];

    try {
        $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8", $user, $pass);

        $stmt = $pdo->prepare("SELECT * FROM customers WHERE id = :user_id");
        $stmt->execute(['user_id' => $_ENV['USER_ID']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        } catch (PDOException $e) {
            echo "Connection failed: " . $e->getMessage();
    }
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="style/style.css">
    <title><?= htmlspecialchars($title ?? 'Orderly', ENT_QUOTES, 'UTF-8') ?></title>

</head>

<body>

    <div class="hero">
        <div class="side-bar">
            <a class="brand" href="./">orderly<span>.</span></a>
            <nav class="nav-menu">
                <ul>
                    <li class="<?= ($request === '/' || $request === '/home') ? 'active' : '' ?>">
                        <a href="home">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" >
                                <path d="M15 21v-8a1 1 0 0 0-1-1h-4a1 1 0 0 0-1 1v8" />
                                <path d="M3 10a2 2 0 0 1 .709-1.528l7-5.999a2 2 0 0 1 2.582 0l7 5.999A2 2 0 0 1 21 10v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z" />
                            </svg> Home
                        </a>
                    </li>
                    <li class="<?= $request === '/products' ? 'active' : '' ?>">
                        <a href="products">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <line x1="8" y1="6" x2="21" y2="6"></line>
                                <line x1="8" y1="12" x2="21" y2="12"></line>
                                <line x1="8" y1="18" x2="21" y2="18"></line>
                                <circle cx="4" cy="6" r="1" fill="currentColor"></circle>
                                <circle cx="4" cy="12" r="1" fill="currentColor"></circle>
                                <circle cx="4" cy="18" r="1" fill="currentColor"></circle>
                            </svg> Products
                        </a>
                    </li>
                    <li class="<?= $request === '/cart' ? 'active' : '' ?>">
                        <a href="cart">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 10h14l-1.5 9h-11L5 10z" />
                                <path d="M8.5 10L12 4l3.5 6" />
                                <path d="M4 10h16" />
                            </svg> Cart
                        </a>
                    </li>
                    <li class="<?= $request === '/orders' ? 'active' : '' ?>">
                        <a href="orders">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                                <polyline points="14 2 14 8 20 8"/>
                                <line x1="11" y1="13" x2="16" y2="13"/>
                                <line x1="11" y1="17" x2="16" y2="17"/>
                                <circle cx="8" cy="13" r="0.5" fill="currentColor"/>
                                <circle cx="8" cy="17" r="0.5" fill="currentColor"/>
                            </svg> Orders
                        </a>
                    </li>
                    <li class="<?= $request === '/profile' ? 'active' : '' ?>">
                        <a href="profile">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg> Profile
                        </a>
                    </li>
                    <li>
                        <a href="">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4" />
                                <polyline points="16 17 21 12 16 7" />
                                <line x1="21" y1="12" x2="9" y2="12" />
                            </svg> Logout
                        </a>
                    </li>
                </ul>
            </nav>
        </div>

        <header>
            <label class="search-bar">
                <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" >
                    <circle cx="11" cy="11" r="8"></circle>
                    <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                </svg>
                <input type="search" placeholder="Search products..." aria-label="Search products">
            </label>
            <div class="head-user">
                <span class="currency-badge"><?= $user['order_currency'] ?> <span>·</span> <?= $user['delivery_country'] ?></span>
                <div class="user-lk">
                    <img src="assets/images/user.png" alt="">
                </div>
                <p><?= $user['name']?></p>
            </div>
        </header>
        <main>
            <?php require $view?>
        </main>
    </div>

    <script src="assets/js/quantity-controls.js" defer></script>
</body>

</html>