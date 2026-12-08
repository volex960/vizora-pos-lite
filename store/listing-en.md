# VIZORA POS Lite - Point of Sale & Inventory (PHP)

**Live demo:** https://volex960.github.io/vizora-pos-lite/demo/
**Demo login:** admin@demo.com / demo1234 (the demo opens already signed in)
**Source:** https://github.com/volex960/vizora-pos-lite

## Description
VIZORA POS is a small point of sale and inventory script in plain PHP for a shop, kiosk or cafe. Tap products at the register, take cash or card, print the receipt, and stock goes down automatically. Reports show daily sales, best sellers and profit. No framework, no Composer, no database server: data is one SQLite file that creates itself.

## Highlights
1. Touch-friendly register with product grid, search and category filter.
2. Cart with quantity buttons, discount, configurable tax rate, cash or card, change due.
3. Numbered, printable receipts saved with every line item.
4. Stock updates in the same transaction as the sale. Out-of-stock items cannot be sold.
5. Product list with reorder levels and a low-stock view.
6. Deliveries and write-offs with reason and note, plus a movement log with filters.
7. Dashboard: sales today, orders, average order, seven-day chart, low stock, recent sales.
8. Reports: sales by day, best sellers with profit, payment methods, reorder suggestions, stock value.
9. CSV export for products, sales and stock movements.
10. Security: CSRF protection, hashed passwords, HttpOnly session cookie, database folder blocked from download, first-run admin setup with no shipped password.

## Requirements
PHP 8.0+ with PDO SQLite. Works on ordinary shared hosting.

## Not included
Customer accounts, barcode scanner or receipt printer drivers (browser print only), multi-store, refunds screen, updates and support.

## Install
Upload, make `data/` writable, open `index.php`. On the first run the app asks you to create your own admin account (name, email, password of 8+ characters) and signs you in. No default password is shipped, and there is no public sign-up route. Full steps in `INSTALL.md`.

## Files in the package
index.php, config.php, app/, assets/, data/.htaccess, INSTALL.md, README.md, LICENSE.md.
