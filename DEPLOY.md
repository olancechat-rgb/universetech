# Universe Tech — Deployment Guide (Phase 8)

Target pattern: shared cPanel + SSH (same style as previous projects). The app is
plain PHP + MySQL — no queues, no cron jobs, no scheduled tasks required.

## 1. What goes up

| Item | How |
|---|---|
| Code (repo, incl. `public/css js assets`) | `git clone` / `git pull` on the server |
| `vendor/` (gitignored!) | Upload once as zip and extract on the server (no composer on cPanel); re-upload after any `composer update` |
| `.env` | Created ON the server from `.env.example` — never committed |
| Assets | Already committed (`public/css`, `public/js`, `public/assets`) |

## 2. Server setup (once)

1. cPanel → MySQL: create database + user (e.g. `user_laraveltech`), grant ALL.
2. cPanel → Email: create mailbox e.g. `no-reply@<domain>` (for order/contact mail).
3. Upload code so the app root sits at the domain's docroot, with this root
   `.htaccess` (Laravel → public/):

   ```apache
   <IfModule mod_rewrite.c>
       RewriteEngine On
       RewriteRule ^(.*)$ public/$1 [L]
   </IfModule>
   ```

4. `cd <app root>` and create `.env` from `.env.example`:
   - `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://<domain>`
   - DB credentials from step 1
   - `MAIL_*` from step 2 (port 465, scheme smtp)
   - `SESSION_ENCRYPT=true`
   - `APP_KEY`: run `php artisan key:generate` on the server (or copy the local
     key if the local dev DB is migrated to prod — see step 5).
5. Import the local database once (seeded demo data included):

   ```powershell
   # local
   C:\laragon\bin\mysql\mysql-8.4.3-winx64\bin\mysqldump.exe -u root -h 127.0.0.1 laraveltech > laraveltech.sql
   ```

   then import via cPanel phpMyAdmin. **Same APP_KEY must be used locally and on
   the server** if you import the dump (encrypted 2FA secrets + session data
   depend on it).

6. PHP version: 8.4 (ea-php85 on cPanel). Extensions: pdo_mysql, mbstring,
   openssl, tokenizer, xml, ctype, fileinfo (Laravel defaults).

## 3. Go-live checklist

- [ ] `https://<domain>/up` returns 200 (Laravel health route)
- [ ] Home page renders; product/category/search pages work
- [ ] Register → login → dashboard (customer)
- [ ] Admin login `https://<domain>/admin/login` → **2FA enrollment screen
      appears** — enroll with an authenticator app and SAVE the recovery codes
      (break-glass: `php artisan security:two-factor <email> --off`)
- [ ] Vendor login works for an approved hub
- [ ] Place one COD test order end-to-end: cart → checkout → order number
- [ ] Contact form → message lands in Admin → Messages
- [ ] `.env` has `APP_DEBUG=false`; error pages show no stack traces
- [ ] `robots.txt` reachable at `/robots.txt`
- [ ] Caches: `php artisan config:cache && php artisan route:cache && php artisan view:cache`
      (run `php artisan optimize:clear` before and after any code pull)

## 4. After-deploy ops (optional but recommended)

- cPanel cron: none required (no jobs/schedule). If mail sending matters,
  verify with a password-reset email.
- Backups: cPanel daily backup is enough to start; the DB is small.
- When online payments (bKash/Nagad) get wired: Admin → Settings → payments
  toggles + gateway credentials.

## 5. Local → prod divergence notes

- Local uses `php artisan serve` (port 8000); prod runs under Apache — the app
  already works from a docroot via the root `.htaccess`.
- `SESSION_DRIVER`/`CACHE_STORE`/`QUEUE_CONNECTION` are database-backed on both
  ends (tables exist from the base Laravel migrations).
- The 2FA setup screen shows the secret + `otpauth://` URI (manual key entry,
  no QR image). Point the authenticator app at the same secret shown.
- Filesystem: vendor documents are stored under `storage/app/private/vendor-docs`
  (outside webroot, correct by default).
