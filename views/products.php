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

        $customerStmt = $pdo->prepare(
            'SELECT order_currency FROM customers WHERE id = :customer_id'
        );
        $customerStmt->execute(['customer_id' => $_ENV['USER_ID']]);
        $customer = $customerStmt->fetch(PDO::FETCH_ASSOC);
        $selectedCurrency = $customer['order_currency'] ?? 'EUR';

        $stmt = $pdo->prepare("SELECT * FROM products");
        $stmt->execute();
        $products = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $imgStmt = $pdo->prepare("SELECT * FROM product_images");
        $imgStmt->execute();
        $images = $imgStmt->fetchAll(PDO::FETCH_ASSOC);
        $imagesByProductId = [];

        foreach ($images as $img) {
            $pid = $img["product_id"];
            $imagesByProductId[$pid][] = $img['image_url'];
        }

        foreach ($products as &$product) {
            $product['image_url'] = $imagesByProductId[$product['id']] ?? null;
        }
        unset($product);
    } catch (PDOException $e) {
            echo "Connection failed: " . $e->getMessage();
    }
?>

<section class="catalogue">
    <div class="page-heading">
        <p class="eyebrow">YOUR STORE</p>
        <h1>Product catalogue</h1>
        <p class="page-description">Browse products available to order.</p>
    </div>
    <div class="section-heading">
        <h2>All products</h2>
        <span><?php echo count($products) ?> products</span>
    </div>
    <div class="product-grid">
        <?php foreach ($products as $product): ?>
            <form action="services/add_to_cart.php" method="POST" class="product-card">
                <div class="product-art art-chair">
                    <img 
                        src="<?= htmlspecialchars($product['image_url'][0] ?? 'assets/images/default-placeholder.png') ?>" 
                        alt="<?= htmlspecialchars($product['name']) ?>"
                    >
                    <span><?= htmlspecialchars($product['category']) ?></span>
                </div>
                <div class="product-details">
                    <p class="product-category"><?= htmlspecialchars($product['category']) ?></p>
                    <h3><?= htmlspecialchars($product['name']) ?></h3>
                    <p class="product-description"><?= htmlspecialchars($product['description']) ?></p>
                    <div class="product-footer">
                        <div>
                            <?php
                            $priceColumn = $selectedCurrency === 'GBP'
                                ? 'price_gbp_minor'
                                : 'price_eur_minor';
                            $unitPrice = (int) ($product[$priceColumn] ?? 0);
                            ?>
                            <strong>
                                <?= $selectedCurrency === 'GBP' ? '£' : '€' ?>
                                <?= number_format($unitPrice / 100, 2) ?>
                            </strong>
                            <span class="stock-status <?= $product['stock_quantity'] === 0 ? 'stock-status-red' : '' ?>">
                                <i></i>
                                <?php if ((int) $product['stock_quantity'] > 0): ?>
                                    <?= (int) $product['stock_quantity'] ?> In stock
                                <?php elseif ((bool) $product['allow_out_of_stock']): ?>
                                    Available on backorder
                                <?php else: ?>
                                    Out of stock
                                <?php endif; ?>
                            </span>
                        </div>
                        <div class="product-purchase">
                            <div class="quantity-control" role="group" aria-label="Quantity for <?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?>">
                                <button class="quantity-step" type="button" data-quantity-step="-1" aria-label="Decrease quantity">−</button>
                                <input class="quantity-input" type="number" name="quantity" min="1" step="1" value="1" max="<?= (int) $product['stock_quantity'] > 0 ? (int) $product['stock_quantity'] : 1 ?>" aria-label="<?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?> quantity">
                                <button class="quantity-step" type="button" data-quantity-step="1" aria-label="Increase quantity">+</button>
                            </div>
                            <button 
                                type="submit" 
                                name="product_id" 
                                value="<?= (int) $product['id'] ?>"
                                <?= (int) $product['stock_quantity'] === 0 && !(bool) $product['allow_out_of_stock'] || $unitPrice <= 0 ? 'disabled' : '' ?>
                            >
                                Add to cart
                            </button>
                        </div>
                    </div>
                </div>
            </form>
        <?php endforeach; ?>

    </div>
</section>
       
