<?php
$host = 'localhost';
$db   = 'e_commerce_data';
$user = 'root';
$pass = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $stmt = $pdo->query("SELECT * FROM products");
    echo $stmt;

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        echo "ID: " . htmlspecialchars($row['id']) . " - ";
        echo "Name: " . htmlspecialchars($row['name']) . "<br>";
        echo $row;
    }

} catch (PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
}
?>
