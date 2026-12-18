# DRIP ZONE

**[Live Demo](https://alaagaidi88.github.io/drip-zone/)** · Choose a size and simulate checkout. Demo data stays in this browser tab.

A streetwear storefront for the Tunisian market. Browse nine T-shirts, choose a size, and place a cash-on-delivery order as a guest or with an account.

**PHP 8.2 · MariaDB · PDO · Vanilla JavaScript · CSS**

![DRIP ZONE homepage featuring two oversized tees](docs/screenshots/storefront.png)

## Shopping experience

| Browse the collection | Choose a size |
| --- | --- |
| ![Oversized collection and category filters](docs/screenshots/catalogue.png) | ![Product details, price and size selector](docs/screenshots/product.png) |

- Filter the catalogue by oversized, basic or graphic tees.
- Update quantities in the cart without reloading the page. Different sizes stay on separate lines.
- Pay on delivery. Shipping costs 30 TND and is free for orders of 300 TND or more.
- Review the order reference, item count, delivery address and total after checkout.

## How checkout works

[Cart actions](cart_action.php) update the current PHP session. Changing a cart never edits previously submitted orders.

[Checkout](checkout.php) reserves stock using conditional SQL updates, then inserts the order and its line items in one InnoDB transaction. If a price changes or a product runs out, the transaction rolls back and the cart stays available. Stock is tracked per product across all sizes. Each order line preserves the size, price and product name at checkout.

## Run locally

Use PHP 8.2 with PDO MySQL and a running MariaDB instance. XAMPP includes both. Run the commands from the project root.

1. Connect to MariaDB using the CLI or phpMyAdmin. Create a fresh database and select it.

```sql
CREATE DATABASE drip_zone CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE drip_zone;
```

2. In the MariaDB CLI, run `SOURCE database.sql;` from the project root. In phpMyAdmin, select the database and import [database.sql](database.sql). This creates four tables and nine demo products. Reimporting the sample rows preserves existing IDs and stock.
3. Set any non-default variables in your shell and start the PHP server.

| Variable | Default for local development |
| --- | --- |
| `DZ_DB_HOST` | `127.0.0.1` |
| `DZ_DB_PORT` | `3306` |
| `DZ_DB_NAME` | `drip_zone` |
| `DZ_DB_USER` | `root` |
| `DZ_DB_PASS` | Empty |

```sh
php -S 127.0.0.1:8144
```

Open [DRIP ZONE](http://127.0.0.1:8144/). To use XAMPP on Windows without PHP in your PATH, run `C:\xampp\php\php.exe -S 127.0.0.1:8144`. No default account is provided. Register from **Sign in → Register**.

## Verify the store

On a disposable installation, install Python 3 and Requests, then run the smoke test. It creates a sample user and two orders and consumes demo stock.

```sh
python -m pip install requests
python tests/smoke.py http://127.0.0.1:8144/
```

The test covers registration, sign-in, size validation, delivery fees, cart updates, checkout, confirmation refresh and isolation between shopping sessions.

## Demo scope

Orders stay in the local database. The app does not charge a card, contact a courier or send notifications. Use fictional delivery details. The sample catalogue references external product photos and Google Fonts, so visuals require an internet connection. Replace the photo links with assets you have permission to publish before a commercial launch. Use a dedicated database user and HTTPS for any hosted deployment.
