Customization Guide
===================

This guide explains how to customize the project safely and where to look for common changes.

1) Branding & Styles
--------------------
- Global styles: `assets/css/styles.css` (Tailwind utilities are used via CDN in templates).
- Logo and header: The site header is in `includes/header.php` and admin header in `admin/header.php`.
  - To change the logo, update `settings` in the DB (`database/schema.sql` shows keys like `logo` and `business_name`).

2) Changing BASE_URL or moving the project
-----------------------------------------
- Update `config/config.php` `BASE_URL` to your site's base path (e.g. `https://example.com/shop`).
- Update any hard-coded paths in templates if present.

3) Adding/modifying admin fields
--------------------------------
- Current admin schema is in `database/schema.sql`. If you add columns (for example `role`), update both:
  - `database/schema.sql` (new column definition)
  - any admin code that inserts or reads those columns (`admin/add_admin.php`, `includes/auth.php`, admin dashboard pages)

- `admin/add_admin.php` dynamically adapts to these columns where reasonable, but you should still test after schema changes.

4) Product images and uploads
----------------------------
- Upload path: `uploads/products/` (ensure writable by web server).
- Limits and allowed types are defined in `config/config.php` and enforced in `includes/functions.php` `validate_image_upload()`.

5) Settings stored in DB
------------------------
- Use the `settings` table to manage site-wide values (business_name, phone, email, address, theme_color, hero_message, logo).
- Helper `get_setting()` and `get_all_settings()` are in `includes/functions.php`.

6) Email / external services
----------------------------
- This template does not include a mail subsystem. Add a Mailer (PHPMailer, Symfony Mailer) and abstract sending in `includes/functions.php`.

7) Security Hardening
---------------------
- Use HTTPS in production.
- Move DB credentials to environment variables if deploying to hosted environments.
- Disable display_errors in production and rely on logs.

8) Adding features
------------------
- New admin pages: place them under `admin/` and include `admin/header.php` and `admin/footer.php` for consistent UI.
- New public pages: place templates at the repo root and include `includes/header.php` / `includes/footer.php`.

9) Testing changes
------------------
- Syntax check PHP files:

```bash
php -l path/to/file.php
```

- Manually verify forms in browser; check `php_error.log` and `mysql` logs on failures.


CUSTOMIZE guide created at `CUSTOMIZE.md`