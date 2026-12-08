<?php

function couponCheck($pdo, $coupon, $customer) {
    $couponStmt = $pdo->prepare(
        'SELECT id, discount_percentage, category, expires_at
        FROM discount_coupons
        WHERE code = :code
        AND customer_id = :customer_id
        AND expires_at > NOW()
        LIMIT 1'
    );
    $couponStmt->execute([
        'code' => $coupon,
        'customer_id' => (int) $customer['id'],
    ]);
    $coupon = $couponStmt->fetch(PDO::FETCH_ASSOC);
    if (!$coupon) {
        throw new RuntimeException('The coupon is invalid, expired, or does not belong to this customer.');
    }
    return $coupon;
};
