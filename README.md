# E-commerce Orders Management System

## Overview

Simple native PHP and MySQL orders management application. It supports product browsing,
shopping cart totals, coupon validation, VAT calculation, order creation, payment simulation,
automatic expiration, refunds, order history, and confirmation logging.

## Requirements

- PHP 8.2 or newer
- MySQL/MariaDB
- Apache with URL rewrite enabled
- Composer

## Installation

1. Copy `.env.example` to `.env` and set the database credentials.
2. Import `database/setup.sql`.
3. Run `composer install`.
4. Open `/Orderly` in the local web server.

The database setup file creates the tables and sample customer/coupons. Existing product
and image data can remain when the file is imported into an existing database.

## Testing the application

1. Open Products and add products to the cart.
2. Open Cart and enter the customer's email.
3. Optionally enter `SAVE10`, `FURN20`, or `EXPIRED10`.
4. Place the order, then open Orders.
5. Use the payment buttons to simulate success or failure.
6. Refund a completed order with the refund button.

## Expiration command

An unpaid or failed order expires 10 minutes after creation. Run this command on demand:

```bash
php services/expire_orders.php
```

For automatic independent expiration, schedule it with cron every minute:

```cron
* * * * * cd /opt/lampp/htdocs/Orderly && php services/expire_orders.php >> logs/expiration.log 2>&1
```

The process sets expired orders to `expired`, sets payment status to `expired`, and increases
the customer's abandoned order count once per expiration.
The home dashboard also checks expiration for the current customer when it loads.

## Business assumptions

- VAT is 20% for GB/GBP and 23% for IE/EUR.
- Financial values are stored and calculated in minor currency units.
- Stock is validated during creation and decremented after successful payment.
- Out-of-stock products may be ordered only when `allow_out_of_stock` is enabled.
- Full refunds restore each refunded product quantity.
- Payment confirmations are written to `logs/order-confirmations.log`; confirmation logging
  does not affect payment success.