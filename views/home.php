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


<section class="home-page">
    <div class="home-welcome">
        <div class="home-welcome-copy">
            <p class="eyebrow">YOUR STORE, AT A GLANCE</p>
            <h1>Good morning, <?= $user['name'] ?> <span>✦</span></h1>
            <p>Find something lovely for your home, or check in on your recent orders.</p>
            <a class="primary-link" href="products">Explore products <span aria-hidden="true">→</span></a>
        </div>
        <div class="welcome-decoration" aria-hidden="true">
            <span class="decoration-sun"></span>
            <img src="assets/images/Wood_Lounge_Chair.webp" alt="">
        </div>
    </div>

    <div class="home-stats" aria-label="Store overview">
        <article class="stat-card">
            <span class="stat-icon stat-icon-blue" aria-hidden="true">↗</span>
            <div>
                <p>Orders this month</p>
                <strong><?= $user['completed_orders_count'] ?></strong>
                <span>+2 from last month</span>
            </div>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-green" aria-hidden="true">✓</span>
            <div>
                <p>Delivered</p>
                <strong><?= $user['abandoned_orders_count'] ?></strong>
                <span>Everything arrived safely</span>
            </div>
        </article>
        <article class="stat-card">
            <span class="stat-icon stat-icon-orange" aria-hidden="true">♡</span>
            <div>
                <p>Cart items</p>
                <?php $cartItems = $_SESSION['cart'] ?? []?>
                <strong><?=number_format(count($cartItems))?></strong>
                <span>A few good finds waiting</span>
            </div>
        </article>
    </div>

    <div class="section-heading home-section-heading">
        <div>
            <p class="eyebrow">A LITTLE INSPIRATION</p>
            <h2>Made for your everyday</h2>
        </div>
        <a class="subtle-link" href="products">See all products <span aria-hidden="true">→</span></a>
    </div>

    <div class="home-featured-grid">
        <article class="home-featured-card">
            <div class="home-featured-image">
                <img src="assets/images/Wood_Lounge_Chair.webp" alt="Wood lounge chair">
            </div>
            <div class="home-featured-info">
                <div>
                    <span>FURNITURE</span>
                    <h3>Wood Lounge Chair</h3>
                </div>
                <strong>€129.00</strong>
            </div>
        </article>
        <article class="home-featured-card">
            <div class="home-featured-image">
                <img src="assets/images/headphones.jpeg" alt="Wireless headphones">
            </div>
            <div class="home-featured-info">
                <div>
                    <span>ELECTRONICS</span>
                    <h3>Studio Headphones</h3>
                </div>
                <strong>€84.50</strong>
            </div>
        </article>
        <article class="home-featured-card">
            <div class="home-featured-image">
                <img src="assets/images/lamp.webp" alt="Modern table lamp">
            </div>
            <div class="home-featured-info">
                <div>
                    <span>HOME &amp; LIVING</span>
                    <h3>Soft Glow Table Lamp</h3>
                </div>
                <strong>€46.00</strong>
            </div>
        </article>
    </div>
</section>
