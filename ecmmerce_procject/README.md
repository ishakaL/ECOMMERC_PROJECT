Ecommerce Project
=================

Overview
--------
This is a simple PHP + MySQL e-commerce template designed for small stores. It provides:

- Public storefront pages: `index.php`, `products.php`, `product.php`, `cart.php`, `checkout.php`, `contact.php`.
- Customer auth: `register.php`, `login.php`, `logout.php`.
- Admin panel under `/admin` for managing products, categories, orders, and settings.
- Secure admin creation helper: `admin/add_admin.php` (creates admin accounts using hashed passwords).
- Database schema and sample data: `database/schema.sql`.

Tech stack
----------
- PHP (7.4+ recommended)
- MySQL / MariaDB
- PDO for DB access
- Tailwind CSS for UI
- XAMPP / MAMP / LAMP for local development

Quick setup
-----------
1. Place the project in your web server document root (e.g. `C:/xampp/htdocs/ecmmerce_procject`).
2. Create the database and tables using `database/schema.sql` (phpMyAdmin or mysql CLI):

   ```sql
   SOURCE path/to/database/schema.sql;
   ```

3. Update `config/config.php` with your DB credentials and `BASE_URL`.
4. Start Apache + MySQL (e.g. via XAMPP) and open the site:

   - Public: `http://localhost/ecmmerce_procject/`
   - Admin: `http://localhost/ecmmerce_procject/admin/`

Creating an admin account
------------------------
- Option A (recommended): Run the migration `database/migrate_admins_table.sql` if your `admins` table is missing `full_name` and `phone` columns (see `database/migrate_admins_table.sql`).
- Option B: Use the admin creation page: `http://localhost/ecmmerce_procject/admin/add_admin.php` (the script adapts to your `admins` schema).

Security notes
--------------
- Passwords are hashed using `password_hash()`; plaintext passwords are never stored.
- All DB access uses PDO prepared statements to prevent SQL injection.
- CSRF protection tokens are used for forms via `generate_csrf_token()` and `validate_csrf_token()`.

Customization
-------------
See `CUSTOMIZE.md` for step-by-step customization instructions (styles, templates, settings, adding fields).

Delivery & deployment
---------------------
See `DELIVERY.md` for a checklist and recommended production hardening steps.

Troubleshooting
---------------
- "Unable to create admin account" — check PHP error logs or enable display_errors temporarily. The admin page also logs PDO exceptions to PHP error log.
- If pages redirect unexpectedly, verify `config/config.php` `BASE_URL` is correct and that session cookies are enabled.

Files of interest
-----------------
- `config/config.php` — application constants
- `includes/db.php` — PDO connection
- `includes/functions.php` — helper functions (escape, CSRF, uploads)
- `includes/auth.php` — session and auth helpers
- `admin/add_admin.php` — admin creation page (secure)
- `database/schema.sql` — DB schema and sample data
- `database/migrate_admins_table.sql` — migration to add `full_name` and `phone`

Contact / Next steps
--------------------
If you want, I can:
- Run the DB migration for you (requires DB access credentials).
- Add unit tests or simple integration checks.
- Harden production settings (HTTPS, secrets management, env file).


README generated: `README.md`