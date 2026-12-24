# Beauty Cosmetics Shop - Phase II

This version keeps the original HTML/CSS/JavaScript interface and adds a PHP + MySQL backend. It must be opened through a PHP web server; do not double-click `index.html`.

## Requirements

- PHP 8.0 or later with the `pdo_mysql` extension enabled.
- MySQL 8.x (or a compatible MariaDB version).
- XAMPP is a simple local setup on Windows.

## Run with XAMPP

1. Copy the whole `beauty-shop` folder into `C:\xampp\htdocs\`.
2. Open the XAMPP Control Panel and start **Apache** and **MySQL**.
3. Open `http://localhost/phpmyadmin/`.
4. Select **Import**, choose `beauty-shop/schema.sql`, and click **Import**. The script creates the `beauty_cosmetics_shop` database, its tables, and the 20 starter products.
5. Check `database.php`. The defaults are `127.0.0.1`, database `beauty_cosmetics_shop`, user `root`, and an empty password. Change them when your MySQL setup uses different credentials.
6. Open `http://localhost/beauty-shop/`.

Alternative: from this folder, run `php -S localhost:8000` after MySQL is running and the schema has been imported, then open `http://localhost:8000/`.

## Test data

- Promo code: `BEAUTY10` (10% off).
- Quantities: 1 to 10 per product.
- Payment choices: Cash on delivery, or a **demo-only card selection**. The project does not charge cards, store card numbers, or send card details to PHP.

## Phase II backend endpoints

| Endpoint | Method | Purpose | Format |
|---|---|---|---|
| `products.php` | GET | Read active products from MySQL | JSON |
| `categories.php` | GET | Read categories from MySQL | XML |
| `create_order.php` | POST | Validate and save customer, order, and order items | JSON request / response |
| `contact.php` | POST | Validate and save a contact inquiry | JSON request / response |

## Database tables

- `products`: product catalogue and prices.
- `customers`: checkout delivery information.
- `orders`: one row per submitted order and its totals.
- `order_items`: the products and quantities belonging to an order.
- `contact_messages`: messages submitted through Contact Us.

## Important notes

- Prices, product discounts, promo discount, shipping and final total are recalculated on the server from MySQL. The browser sends only product IDs and quantities.
- PDO prepared statements are used for database writes and product lookups.
- Validation runs in JavaScript and again in PHP.
- The product page reads JSON with `JSON.parse()`. Category filters are built by requesting XML with `XMLHttpRequest` and reading `responseXML` using `getElementsByTagName()`.
- If the database is not set up, the front end falls back to the original JavaScript product array so the static screens can still be viewed; ordering and contact submission require the PHP/MySQL server.
- The uploaded course lectures explain AJAX, XMLHttpRequest, JSON, XML DOM, JavaScript events and client validation. They do not include a complete PHP/MySQL setup lecture; the PHP and database layer here is added because the evaluation sheet explicitly requires one of those server-side languages and a database.

See `docs/Part2-Documentation.md` for the implementation map, schema relationships, testing checklist and discussion questions.
