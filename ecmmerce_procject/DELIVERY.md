Delivery & Handoff Checklist
===========================

This file provides steps to prepare the project for delivery and deployment.

Pre-delivery checklist
----------------------
- [ ] Ensure `config/config.php` has the correct `BASE_URL` and database credentials are set for the target environment.
- [ ] Remove sample/test data if required.
- [ ] Create a DB dump for migration using `mysqldump`.

Applying DB migration (if needed)
---------------------------------
If your `admins` table is missing `full_name` and `phone`, run the migration SQL in `database/migrate_admins_table.sql`.

Using mysql CLI:

```bash
# from terminal on the DB host
mysql -u DB_USER -p DB_NAME < database/migrate_admins_table.sql
```

Or open the file in phpMyAdmin SQL tab and execute.

Deploy to production
--------------------
1. Use HTTPS and obtain an SSL certificate (Let's Encrypt).
2. Store DB credentials securely (environment variables or a protected config outside webroot).
3. Set file permissions so uploads and cache directories are writable by the web server user only.
4. Turn off `display_errors` in PHP.ini and configure error logging.
5. Use a modern PHP version (8.x recommended) and keep dependencies updated.

Handoff notes
-------------
- Provide DB credentials or a DB dump to the Ops team.
- Provide any environment-specific configuration (SMTP, payment gateways).
- Share this README and CUSTOMIZE.md with the recipient.

Post-delivery recommendations
----------------------------
- Periodically review PHP and MySQL logs for errors.
- Set up regular DB backups and file backups for `uploads/`.
- Use monitoring and uptime alerts for the production site.


DELIVERY guide created at `DELIVERY.md`