# MediQueue — Deployment Guide (ByetHost Shared Hosting)

> **Target Stack:** PHP 8.x · MySQL 5.7+ · Apache 2.4 · ByetHost Free/Premium

---

## 1. Prerequisites

| Item | Details |
|------|---------|
| ByetHost account | Free or premium at [byethost.com](https://byethost.com) |
| FTP client | FileZilla, WinSCP or ByetHost File Manager |
| phpMyAdmin access | Via ByetHost control panel → MySQL Databases |
| Gmail account | For SMTP email (with App Password enabled) |
| Local PHP 8.x | For generating password hashes if needed |

---

## 2. Create the Database

1. Log in to **ByetHost Control Panel** → **MySQL Databases**.
2. Create a new database. Note the assigned name (e.g., `b12_34567890_mediqueue`).
3. Note the **DB host** shown on the panel (typically `sql_server` or `sqlXXX.byethost.com`).
4. Your **DB username** is usually the same as your hosting username.

---

## 3. Import the Schema

1. Open **phpMyAdmin** from the control panel.
2. Select the database you just created.
3. Click the **Import** tab.
4. Upload `mediqueue_schema.sql` (under the project root).
5. Click **Go**. This creates all 8 tables and inserts seed data (9 users, sample appointments, doctor profiles).

### Seed Accounts

| Role | Email | Password |
|------|-------|----------|
| Admin | admin@mediqueue.com | `password` |
| Staff | sarah.admin@mediqueue.com | `password` |
| Doctor | dr.smith@mediqueue.com | `password` |
| Doctor | dr.jones@mediqueue.com | `password` |
| Doctor | dr.patel@mediqueue.com | `password` |
| Doctor | dr.kim@mediqueue.com | `password` |
| Patient | john.patient@mediqueue.com | `password` |
| Patient | jane.patient@mediqueue.com | `password` |
| Patient | mike.patient@mediqueue.com | `password` |

> **Security:** Change all seed passwords immediately after first login.

---

## 4. Configure `includes/config.php`

Edit the following constants to match your ByetHost environment:

```php
// Database
define('DB_HOST', 'sql_server');               // ← your ByetHost DB host
define('DB_NAME', 'b12_34567890_mediqueue');    // ← your actual DB name
define('DB_USER', 'b12_34567890');              // ← your DB username
define('DB_PASS', 'your_db_password');          // ← your DB password

// Base URL (no trailing slash)
define('BASE_URL', '/mediqueue');               // ← or '' if deployed to root

// Debug mode
define('MQ_DEBUG', false);                      // ← set FALSE for production

// Gmail SMTP
define('MAIL_USER', 'your-email@gmail.com');
define('MAIL_PASS', 'your-gmail-app-password');
```

### Gmail App Password Setup

1. Go to [myaccount.google.com/security](https://myaccount.google.com/security).
2. Enable **2-Step Verification** if not already active.
3. Under "2-Step Verification", scroll down to **App passwords**.
4. Create a new app password for "Mail" → "Other" → enter "MediQueue".
5. Copy the 16-character password into `MAIL_PASS`.

---

## 5. Upload Files via FTP

### FTP Credentials (from ByetHost panel)

| Setting | Value |
|---------|-------|
| Host | `ftp.yourdomain.byethost.com` |
| Username | Your ByetHost username |
| Password | Your ByetHost password |
| Port | 21 |

### Upload Procedure

1. Connect via FTP to your hosting account.
2. Navigate to `/htdocs/` (the web root).
3. Upload the **entire `mediqueue/`** folder into `/htdocs/`.
4. Final structure should be: `/htdocs/mediqueue/` containing all project files.

> If you want MediQueue at the domain root, upload the *contents* of `mediqueue/` directly into `/htdocs/` and set `BASE_URL` to `''`.

---

## 6. Set File Permissions

| Path | Permission | Purpose |
|------|-----------|---------|
| `assets/uploads/photos/` | 755 | Profile photo uploads |
| `includes/` | 755 | PHP includes (blocked by .htaccess) |
| `vendor/` | 755 | PHPMailer library |
| All `.php` files | 644 | Standard PHP permissions |
| All `.htaccess` files | 644 | Apache config |

Most ByetHost setups handle this automatically. If photo uploads fail, verify `assets/uploads/photos/` is writable.

---

## 7. Verify .htaccess Support

ByetHost supports `.htaccess` by default. Verify by navigating to:

- `https://yourdomain/mediqueue/includes/config.php` → should return **403 Forbidden**
- `https://yourdomain/mediqueue/api/` → should show no directory listing

If `.htaccess` is not working, check that `AllowOverride All` is active (contact ByetHost support).

---

## 8. PHPMailer (Composer Dependency)

The project includes PHPMailer in `vendor/`. If missing or you need to reinstall:

```bash
cd mediqueue/
composer require phpmailer/phpmailer
```

On ByetHost (no SSH), upload the `vendor/` folder from your local machine after running Composer locally.

---

## 9. Generate Appointment Slots

After deployment, generate time slots for doctors:

1. Log in as **Admin** (admin@mediqueue.com).
2. Navigate to **Admin Dashboard** → use the slot generation feature.
3. Or call the API directly:
   ```
   POST /mediqueue/api/appointments/slots/generate.php
   Body: { "doctor_id": 3, "start_date": "2026-04-06", "days": 7 }
   ```

---

## 10. Post-Deployment Checklist

- [ ] Database imported successfully (8 tables visible in phpMyAdmin)
- [ ] `config.php` updated with correct DB credentials
- [ ] `MQ_DEBUG` set to `false`
- [ ] `MAIL_USER` and `MAIL_PASS` configured
- [ ] `BASE_URL` matches deployment path
- [ ] Landing page loads: `https://yourdomain/mediqueue/pages/index.php`
- [ ] Login works: `https://yourdomain/mediqueue/pages/login.php`
- [ ] Admin dashboard loads after login
- [ ] Photo upload directory is writable
- [ ] Email sending works (try forgot-password flow)
- [ ] Seed passwords changed for all accounts

---

## 11. Troubleshooting

| Issue | Fix |
|-------|-----|
| Blank page | Set `MQ_DEBUG` to `true`, check PHP error log |
| DB connection error | Verify `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` in config.php |
| 500 Internal Server Error | Check `.htaccess` syntax; try removing `mod_headers` directives |
| Email not sending | Verify Gmail App Password; check `MAIL_USER`/`MAIL_PASS`; ensure port 587 not blocked |
| CSS/JS not loading | Verify `BASE_URL` matches your deployment path |
| Photo upload fails | Check `assets/uploads/photos/` permissions (755) |
| Session issues | Ensure `session_start()` is called before any output |
| Rate limiter errors | Verify `/tmp/` is writable, or adjust rate limiter path |

---

## 12. Security Hardening (Production)

1. Set `MQ_DEBUG` to `false` — never expose errors in production.
2. Change all seed account passwords immediately.
3. Use strong, unique passwords for the admin account.
4. Regularly back up the database via phpMyAdmin → Export.
5. Monitor `rate_limiter` files in `/tmp/mediqueue_rates/` for brute-force attempts.
6. Consider enabling HTTPS if your ByetHost plan supports it.
