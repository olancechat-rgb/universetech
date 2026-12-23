# Universe Tech

A complete e-commerce, merchant-hub, POS and business-operations platform for **Universe Tech** (Bangladesh), built with Laravel 13 and PHP 8.4.

Live site: <https://universetech.com.bd>

## What's inside

| Area | What it covers |
| --- | --- |
| **Storefront** (`/`) | Products, categories, brands, search, compare, reviews, wishlist, cart, coupons, checkout (COD + manual mobile banking + online gateways), order tracking |
| **Customer account** (`/account`) | Orders, addresses, wishlist, reviews, wallet, returns/RMA, support requests |
| **Merchant / vendor portal** (`/vendor`) | Merchant hubs (Dhanmondi, Agrabad, Zindabazar, …), hub inventory, orders, payouts, wallet, documents, settings |
| **Admin panel** (`/admin`) | Dashboard widgets, catalog, orders, customers, merchants (Merchant 360), order status engine, banners, header/footer & SEO, pages, posts, popups, coupons |
| **Payments** | Payment gateways (SSLCommerz, bKash, Nagad, Stripe, PayPal + manual methods), transactions, Mark-as-Paid, refunds, double-entry auto posting |
| **POS** (`/admin/pos`) | Shift open/close, barcode/SKU search, multi-tender checkout, holds, 80 mm receipts, sales & returns |
| **Inventory** | 6 warehouses incl. 4 vendor hubs, stock movements, transfers (warehouse ↔ warehouse / hub), adjustments, purchase orders, suppliers, low-stock alerts |
| **Branch & hub network** | Branch dashboards, sales / P&L reports, expenses, inter-branch stock requests, admin notification centre |
| **Supply chain** | Supplier 360, supplier bills, payments, ledger & ageing |
| **HR & payroll** | Employees, departments, designations, attendance register & matrix, leave requests, salary components, payroll drafts, payslips, staff commission engine |
| **Accounts** | Chart of accounts, journal/payment/receipt/contra vouchers, expenses, cash & bank book, ledger, trial balance, P&L, balance sheet, day book |
| **Messaging & marketing** | Live chat + AI assistant, chat knowledge base, SMS & mail centre (templates, logs, SMTP/SMS gateways), couriers (Pathao, Steadfast, RedX) |
| **Staff & roles** | Staff accounts, custom roles, grouped permission matrix, 2FA (email/SMS OTP + authenticator app) for admin login |
| **Auth & mail** | Email OTP login for admin, customer and vendor, panel-aware password reset, welcome/order mails through one SMTP mailbox, branded 404/403/419/429/500/503 pages |

## Tech stack

- **PHP 8.4**, Laravel 13 (`^13.17`), MySQL / MariaDB (`utf8mb4`)
- Server-rendered Blade views + vanilla JS (no Node build step required at runtime)
- Database queues / cache / sessions (`database` driver) — no Redis required
- Composer 2 for dependencies

Required PHP extensions: `ctype, curl, dom, fileinfo, filter, gd, intl, mbstring, openssl, pdo_mysql, session, tokenizer, xml, zip`.

## Local development

```bash
composer install
cp .env.example .env
php artisan key:generate
# create the database and point DB_DATABASE / DB_USERNAME / DB_PASSWORD in .env
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Local login details and demo data are seeded by `database/seeders`.

## Production deployment (Plesk)

The site is deployed from this GitHub repository:

- **Domain**: `https://universetech.com.bd`
- **App root**: `/var/www/vhosts/universetech.com.bd/httpdocs` (cloned from this repo)
- **Document root**: `/var/www/vhosts/universetech.com.bd/httpdocs/public`
- **PHP**: 8.4 (Plesk PHP-FPM), **Database**: MariaDB 10.11 (`admin_newapp`)

### How to publish a change

1. Commit and push to GitHub (`main` branch):

   ```bash
   git add -A
   git commit -m "Describe the change"
   git push origin main
   ```

2. On the server, run the deploy script (as `root` or the subscription user):

   ```bash
   bash /var/www/vhosts/universetech.com.bd/deploy.sh
   ```

   The script runs `git pull --ff-only origin main`, installs Composer dependencies when needed, runs `php artisan migrate --force`, rebuilds the Laravel caches and reloads PHP-FPM.

### Server layout

```
/var/www/vhosts/universetech.com.bd/
├── deploy.sh         # pull + migrate + cache (run after every push)
├── httpdocs/         # the Laravel application (git clone of this repo)
│   ├── .env          # production environment (not in git)
│   └── public/       # document root (index.php, css, js, storage symlink → ../storage/app/public)
└── logs/             # Plesk logs
```

Uploaded files (product images, banners, vendor documents) live in `httpdocs/storage/app/` on the server and are **not** tracked in git — back them up separately when moving servers.

### Cron

The Laravel scheduler runs every minute through a cron task for the subscription user:

```
* * * * * /usr/sbin/runuser -u universetech.com.bd_0zcth1urvbj -- /bin/bash -c 'cd /var/www/vhosts/universetech.com.bd/httpdocs && /opt/plesk/php/8.4/bin/php artisan schedule:run >> /dev/null 2>&1'
```

Outgoing mail (login OTP codes, password resets, welcome and order emails) is sent synchronously over
SMTP through `support@universetech.com.bd` (no queue worker needed). Verification codes are only
emailed — there is no demo OTP display.

See [`DEPLOY.md`](DEPLOY.md) for the full server runbook (permissions, database backup, mail, SSL, admin access).

## Repository layout

```
app/
  Http/Controllers/{Admin,Account,Vendor,Public,Auth}/   route controllers by area
  Models/                                                Eloquent models (93)
  Services/                                              domain services (Inventory, Accounts, HR, Branch, Payments, …)
  Notifications/                                         database notifications
config/                                                  laravel + app config (accounts.php, hr.php, …)
database/migrations/                                     schema (35 migrations)
public/css/*.css                                         per-module styles (no build step)
public/js/*.js                                           POS, inventory picker, admin widgets, money helpers
resources/views/{admin,account,vendor,public,auth}/      Blade templates
routes/{web,account,vendor,admin}.php                    route files
```

## License

Proprietary — © Universe Tech. All rights reserved.
