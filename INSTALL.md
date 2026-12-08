# Install VIZORA POS

1. Upload every file except the `demo/` folder to any host with PHP 8.0+ and the PDO SQLite extension.
2. Make sure the `data/` folder is writable (755 or 775 depending on the host).
3. Open `index.php` in your browser. Because the shop has no accounts yet, the first screen is **Create your account**: enter your name, your email and a password of 8 characters or more. That account is the owner/cashier account and you are signed in straight away. Nothing else is needed: the database file and its tables are created automatically.
4. Open `config.php` and set your store name, currency symbol and tax rate.
5. Add your products under Products, then sell from the Register.

## Want the sample data first?
`config.php` ships with `VIZORA_SEED_DEMO` set to `false`, so a fresh install starts empty and asks you to create your account.

To look around with sample products instead:
1. Set `VIZORA_SEED_DEMO` to `true` in `config.php`.
2. Open `index.php` and sign in with `admin@demo.com` / `demo1234`.
3. When you are done, set it back to `false`, delete `data/pos.sqlite`, and open `index.php` again. You get the **Create your account** screen and an empty shop.

The demo account only exists while the demo switch is on.

## Notes
- Times are stored in UTC.
- The cart is kept in the PHP session, so the browser must accept cookies.
- One cashier account type. Extra users can be added to the `users` table by hand; the interface does not manage them.
- There is no public sign-up route by design: only someone with access to the server files can create the first account.
