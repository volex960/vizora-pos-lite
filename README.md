# VIZORA POS Lite - point of sale and inventory in plain PHP

A small PHP script for a shop or cafe: a touch-friendly register, printable receipts, stock that updates on every sale, and daily reports. No framework, no Composer, no database server. Data lives in one SQLite file.

**Live demo (runs real PHP in your browser):** https://volex960.github.io/vizora-pos-lite/demo/
**Product page:** https://volex960.github.io/vizora-pos-lite/
**License:** VIZORA Commercial License v1.0, see `LICENSE.md`.

## Features
- Register: tap a product to add it, change quantities, discount, tax, cash or card, change due.
- Receipts: numbered, printable, saved with every line.
- Stock: each sale lowers stock and writes a stock movement. Out-of-stock items cannot be sold.
- Products: add, edit, search, filter low stock, reorder level per product.
- Stock moves: deliveries and write-offs with a reason and a note, in one transaction.
- Dashboard: today's sales, orders, average order, 7-day chart, low stock, recent sales.
- Reports: sales by day, best sellers with profit, payment methods, reorder suggestions, stock value.
- CSV export for products, sales and stock movements.
- First-run setup: a fresh install shows a Create your account screen, so the buyer makes their own admin account instead of relying on a shipped password.
- Security: CSRF token on every form, `password_hash` passwords, HttpOnly session cookie, `data/` blocked from download, no public sign-up route.
- Responsive layout that works on a tablet at the counter.

## Requirements
PHP 8.0 or newer with PDO SQLite. Nothing else.

## Install
See `INSTALL.md`.

## Files
```
index.php        front controller and routes
config.php       store name, currency, tax rate, database path, demo switch
app/db.php       schema, demo data, sale recording
app/helpers.php  escaping, money, CSRF, input helpers
app/auth.php     session login
app/views.php    page frame and login screen
app/page-*.php   register, receipt, sales, dashboard, products, product, stock moves, reports, export
assets/style.css UI styles, no libraries
demo/            browser demo (php-wasm), not needed on your server
store/           listing text and screenshots
```

## What it does not do
- No customer accounts, no loyalty, no barcode scanner or receipt printer drivers (browser print only).
- No multi-store, no refunds screen, one cashier role.
- No scheduled updates and no support period.
