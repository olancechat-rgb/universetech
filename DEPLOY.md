# Universe Tech — Deployment Guide (Plesk + GitHub)

Production site: **<https://universetech.com.bd>**

The live site runs on a Plesk Obsidian server (AlmaLinux 10, PHP 8.4 FPM, MariaDB 10.11)
and is deployed from this GitHub repository (`main` branch).

## 1. How the deployment works

```
Developer / GitHub  ──push──▶  github.com/olancechat-rgb/universetech (main)
                                          │
                                          ▼
Plesk server  ──  bash /var/www/vhosts/universetech.com.bd/deploy.sh
                  ├─ git pull --ff-only origin main
                  ├─ composer install --no-dev --optimize-autoloader
                  ├─ php artisan migrate --force
                  ├─ php artisan storage:link   (first time only)
                  └─ php artisan optimize       (config + events + routes + views cache)
```

Every change goes through GitHub — the server only ever pulls from `main`.
No files are edited directly on the server (except `.env`, uploads and `storage/`).

## 2. Publish a change (day-to-day workflow)

**On GitHub (or your computer):**

```bash
git add -A
git commit -m "Describe the change"
git push origin main
```

**On the server (SSH as `root`):**

```bash
bash /var/www/vhosts/universetech.com.bd/deploy.sh
```

That's it — the script pulls, installs dependencies, migrates and rebuilds the caches.
A copy of the script is versioned in the repo at [`deploy/deploy.sh`](../deploy/deploy.sh).

Useful checks after a deploy:

```bash
cd /var/www/vhosts/universetech.com.bd/httpdocs
/opt/plesk/php/8.4/bin/php artisan about          # env, debug, cached state
tail -n 50 storage/logs/laravel-$(date +%F).log  # app log (daily files)
```

## 3. Server layout

| Path | Purpose |
| --- | --- |
| `/var/www/vhosts/universetech.com.bd/deploy.sh` | Deploy script (run as root, it switches to the subscription user) |
| `/var/www/vhosts/universetech.com.bd/httpdocs` | Laravel application root (git clone of this repo) |
| `…/httpdocs/public` | **Document root** (set in Plesk → Hosting Settings) |
| `…/httpdocs/.env` | Production environment (not in git, `chmod 600`) |
| `…/httpdocs/storage/app/public` | Public uploads (product images, banners) → `public/storage` symlink |
| `…/httpdocs/storage/app/private` | Private files (vendor documents, payment screenshots) |
| `…/httpdocs/storage/logs` | `laravel-YYYY-MM-DD.log` |
| `/var/www/vhosts/universetech.com.bd/old.zip` | Old unrelated project archive kept as a backup (moved out of `httpdocs`) |

Server facts: Plesk Obsidian 18.0.82, AlmaLinux 10.3, PHP 8.4.29 (`/opt/plesk/php/8.4/bin/php`),
Composer 2.8 (`/usr/local/psa/var/modules/composer/composer.phar`), Git 2.52,
MariaDB 10.11, `opcache` enabled with timestamp validation (code changes apply immediately).

### Permissions (important)

Apache/nginx need to traverse `httpdocs`; the subscription user owns the files:

```bash
chgrp psaserv /var/www/vhosts/universetech.com.bd /var/www/vhosts/universetech.com.bd/httpdocs
chmod 710 /var/www/vhosts/universetech.com.bd
chmod 750 /var/www/vhosts/universetech.com.bd/httpdocs
```

(`vhosts/<domain>` is `drwx--x--- owner:psaserv`, `httpdocs` is `drwxr-x--- owner:psaserv` —
the same layout Plesk uses on the other vhosts. Without the `psaserv` group Apache returns 403.)

## 4. Production environment (`.env`)

```ini
APP_NAME="Universe Tech"
APP_ENV=production
APP_DEBUG=false
APP_URL=https://universetech.com.bd
LOG_STACK=daily
LOG_LEVEL=warning
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_DATABASE=admin_newapp
DB_USERNAME=admin_newapp2
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database
FILESYSTEM_DISK=local
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=mail.universetech.com.bd
MAIL_PORT=465
MAIL_USERNAME=support@universetech.com.bd
MAIL_FROM_ADDRESS="support@universetech.com.bd"
MAIL_FROM_NAME="Universe Tech"
```

Secrets (`APP_KEY`, `DB_PASSWORD`, `MAIL_PASSWORD`) live only in the server's `.env`.
All automatic mail (login OTP, password reset, welcome, order updates, …) is sent through the
`support@universetech.com.bd` mailbox. There is **no demo OTP mode**: verification codes are
only ever delivered by email/SMS, never shown on screen.

Generate the key with `php artisan key:generate --force` as the subscription user
(`runuser -u universetech.com.bd_0zcth1urvbj -- /opt/plesk/php/8.4/bin/php artisan key:generate --force`).

## 5. Database

* MariaDB database `admin_newapp`, user `admin_newapp2` (localhost + 127.0.0.1), `utf8mb4_unicode_ci`.
* The live data was imported once from the local development database
  (105 tables — products, settings, orders, accounts, permissions, …).
* Schema changes ship as Laravel migrations; `deploy.sh` runs `php artisan migrate --force`.

Backup / restore:

```bash
# backup
mysqldump --single-transaction --routines --triggers admin_newapp | gzip > /root/backup-$(date +%F).sql.gz
# restore
gunzip -c /root/backup-YYYY-MM-DD.sql.gz | mysql --default-character-set=utf8mb4 admin_newapp
```

## 6. Mail (OTP, password reset, order emails)

Every automatic email leaves through the **`support@universetech.com.bd`** mailbox via SMTP
(same server, SPF + DKIM + DMARC pass). Real SMTP delivery is configured in
**Admin → SMS & Mail → Mail Settings** (saved in the `settings` table, password encrypted with `APP_KEY`):

| Setting | Value |
| --- | --- |
| Enable real SMTP | Yes |
| Host / Port / Encryption | `mail.universetech.com.bd` / `465` / `SSL` |
| Username | `support@universetech.com.bd` |
| From address | `support@universetech.com.bd` |
| From name | `Universe Tech` |

The `.env` `MAIL_*` block is kept in sync with the same values as a fallback
(`config/mail.php` defaults). What is sent through it:

* **Login verification codes** — admin, customer and vendor sign-in all require a 6-digit
  email code (the admin screen additionally supports SMS or an authenticator app).
* **Password reset** — `Forgot password` on the customer, vendor and admin login screens
  (links are panel-aware and land back on the right login page) + a “password was changed” confirmation.
* **Welcome mails** — customer registration, vendor application received, vendor approved / rejected.
* **Order lifecycle** — order placed, status changes, payment received.

Both mailboxes (`support@universetech.com.bd`, `admin@universetech.com.bd`) were created in Plesk
(mail service on the same server). Read them at <https://webmail.universetech.com.bd> (or any
mail client using `mail.universetech.com.bd`, IMAP 993 / SMTP 465).

Every outgoing message is logged in **Admin → SMS & Mail → Mail Logs** (status, mailer, error).
The mail templates (OTP, reset, welcome, vendor, order…) are editable under
**Admin → SMS & Mail → Mail Templates**.

## 6b. Error pages

Branded, self-contained error screens live in `resources/views/errors/` for
404 (wrong URL, unknown product/category/page), 403, 419 (expired form), 429 (too many requests),
500 and 503. They never expose debug output (production runs with `APP_DEBUG=false`).

## 7. SSL / HTTPS

* Let's Encrypt certificate for `universetech.com.bd`, `www.universetech.com.bd`,
  `mail.universetech.com.bd`, `webmail.universetech.com.bd` (auto-renewed by Plesk).
* HTTP → HTTPS 301 redirect is on.
* `www.universetech.com.bd` 301-redirects to `https://universetech.com.bd` (Plesk → Hosting Settings → SEO redirect "non-www").
* Note: Plesk's "Plesk access via domain name" setting was disabled (`plesk bin settings --set access-domain-enabled=false`)
  because it pointed `www.universetech.com.bd` at the Plesk panel instead of the website.
  The panel stays reachable at <https://217.216.111.18:8443/>.

## 8. Cron

Laravel's scheduler runs every minute for the subscription user:

```
* * * * * /usr/sbin/runuser -u universetech.com.bd_0zcth1urvbj -- /bin/bash -c 'cd /var/www/vhosts/universetech.com.bd/httpdocs && /opt/plesk/php/8.4/bin/php artisan schedule:run >> /dev/null 2>&1'
```

Mail and notifications are sent synchronously (no queue worker is required).

## 9. Admin panel access (production)

* URL: <https://universetech.com.bd/admin/login>
* Email: `admin@universetech.com.bd`
* Step 2 is the login verification: choose **email code** (sent from `support@universetech.com.bd`
  to the admin mailbox) or enrol an authenticator app (Google Authenticator / Authy) right on the
  verification screen and save the recovery codes shown after confirmation.
* Change the admin password in **Admin → Staff & Roles → Staff** (Reset password).
* Customer (`/login`) and vendor (`/vendor/login`) sign-in also ask for an email code after the
  password; the **Forgot password?** link on every login screen sends a panel-aware reset link.

## 10. What is *not* in git

| Item | Where it lives | How to back up |
| --- | --- | --- |
| `.env` | `httpdocs/.env` on the server | copy to a safe place (contains secrets) |
| `vendor/` | installed by Composer | regenerated by `composer install` |
| `public/storage` | symlink → `storage/app/public` | recreated by `php artisan storage:link` |
| Uploaded files | `httpdocs/storage/app/` | `tar czf storage-$(date +%F).tar.gz storage/app` |
| Database | MariaDB `admin_newapp` | `mysqldump` (see §5) |
