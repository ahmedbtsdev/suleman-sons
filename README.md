# Suleman Sons Contractors & Builders: website + CMS

A single Laravel 13 application. It serves the public one-page website (Blade, built from the approved design) and the Filament 5 admin panel. The admin covers content, the cost estimator, leads, quotations, reviews, SEO and settings.

## Features

- **Public site:** server-rendered from the CMS, with the approved design reproduced exactly. It includes the estimator, the enquiry and callback forms, a blog, and review pages.
- **Content CMS:** drafts, preview, publishing, revisions and restore. Pages and home sections, services, projects, the materials guide, FAQs, team, navigation, and a media library with WebP conversions.
- **Estimator:** packages, tiers, presets, marla standards, locations and add-ons.
  - Effective-dated rate versions that go draft → verify → activate.
  - Material prices with dated history; material indexing is off by default.
  - A test calculator in the admin.
  - Prices are hidden until the rates are verified and "Show prices" is switched on.
- **Leads:** statuses with history, assignment, notes, follow-ups, duplicate merging, spam protection, CSV/XLSX export and a Kanban board. Old leads can be anonymised.
- **Quotations:** line items, PDF, send by email, WhatsApp text, expiry. Also an estimate PDF and "email me a copy".
- **Email and notifications:** an email-template editor with preview and test send, and notification rules.
- **Reviews:** requested from won leads; staff approve each one before it is published.
- **SEO:** per-item meta, JSON-LD, sitemap, a robots editor, redirects with CSV import/export, a 404 log, and an SEO auditor.
- **Admin security:** roles and permissions (Shield), MFA, an activity log, backups, security headers and CSP, and a static site export.
- **Public API:** `/api/v1` (see `docs/API.md`).

## Requirements

- PHP 8.3, with the extensions bcmath, curl, exif, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, sodium and zip.
- Composer 2.
- MySQL 8 or MariaDB 10.4+ (MariaDB 10.6+ recommended in production).
- No Node build is needed for the site or the admin.

## Local setup

```bash
composer install
cp .env.example .env                 # then set the DB_* and SEED_SUPER_ADMIN_EMAIL values
php artisan key:generate
php artisan migrate
php artisan db:seed                  # roles, settings, content, estimator config, placeholder rates, super admin
php artisan storage:link
php artisan filament:assets
php artisan serve --port=8010
```

On the development machine, Herd's PHP 8.3 runs the app and XAMPP is used only for its MariaDB.

| What | URL |
|---|---|
| Website | http://127.0.0.1:8010/ |
| Admin | http://127.0.0.1:8010/admin |
| API health | http://127.0.0.1:8010/api/v1/health |

The super admin is created from `SEED_SUPER_ADMIN_EMAIL`. If `SEED_SUPER_ADMIN_PASSWORD` is empty, the seeder generates a password and prints it once. Change it after the first login.

### MFA switch

```
MFA_REQUIRED=true    # MFA (authenticator app or email code) required at admin login
MFA_REQUIRED=false   # MFA off: local development only
```

Always keep `MFA_REQUIRED=true` in production.

## Tests and code quality

```bash
php -d memory_limit=1G vendor/pestphp/pest/bin/pest    # use this, not "artisan test" (its child process gets only 256 MB)
vendor/bin/pint --test
vendor/bin/phpstan analyse --memory-limit=1G
```

The tests run against the separate MySQL database `sulemansons_cms_test`, configured in `phpunit.xml`.

## Scheduler and queue

Run `php artisan schedule:run` every minute from cron. On shared hosting, set `SCHEDULE_RUNS_QUEUE=true` so the scheduler also processes the queue. On a VPS, run `php artisan queue:work` under Supervisor. `php artisan schedule:list` shows every scheduled task.

## Documentation

| File | Contents |
|---|---|
| `DEPLOYMENT.md` | Step-by-step deployment: shared hosting (cPanel) and dedicated server / VPS |
| `docs/RUNBOOK.md` | Operations: backup and restore, key rotation, changing rates, mail troubleshooting, static export |
| `docs/API.md` | Public API endpoints with examples |
| `docs/ESTIMATOR-FORMULA.md` | The exact estimator formula and worked examples |
| `docs/UserGuide.html` | Source of the admin user guide (the PDF is generated from it) |
| `docs/BUILD-NOTES*.md` | Build log: decisions and deviations, per milestone and track |

## Layout

```
app/ bootstrap/ config/ database/ public/ resources/ routes/ storage/ tests/   Laravel application
resources/site-source/index.html   approved design (read-only source of truth)
public/site/                       site CSS/JS and the original images (public/site/img, read-only)
docs/                              documentation
```

## Before launch (client inputs)

The admin launch checklist stays red until these are provided:

- Phone, WhatsApp and email.
- SMTP details.
- Verified rates.
- Privacy and terms text.
- Real project photos.
- Quotation terms and bank details.

Search engine indexing (`allow_indexing`) stays off until launch.

The four sample photos are Unsplash placeholders; see `public/site/img/CREDITS.txt`.
