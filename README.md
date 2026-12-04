# Francisca Kwamboka Foundation

The Foundation website and content management system run on **Laravel 12**, **PHP 8.2+**, **MySQL**, and **Filament 5**. Laravel is the sole application runtime; Blade renders public pages and Filament manages website content.

## Local development

1. Install PHP 8.2+, Composer, Node.js, and MySQL.
2. Create or back up the existing `fkf_foundation` database. This project connects to the existing Foundation database; do not point it at unrelated databases.
3. Copy `.env.example` to `.env` and set the local MySQL credentials. The example uses `fkf_foundation`, `root`, and a blank password for a standard local XAMPP installation.
4. Run `composer install`, then `php artisan key:generate`.
5. Run `npm install` and `npm run build`.
6. Start the application with `php artisan serve` and open `http://127.0.0.1:8000`.

**Important database safety:** Do not run `php artisan migrate:fresh`, `migrate:refresh`, or a blanket `migrate --force` against the existing Foundation database. Its original tables and records pre-date Laravel, and the default Laravel users migration is not compatible with the existing `users` table. Review each migration against `database/schema.sql` and the live schema before applying it. Setup commands intentionally do not run migrations automatically.

Use file-backed sessions and cache for local development. Public uploads use the `public` filesystem disk; run `php artisan storage:link` where supported.

## Admin and access

Open `/admin` to sign in. Existing Foundation accounts use the legacy `password_hash` column. Active administrators and editors may access the panel; user administration and site-wide settings are restricted to administrators.

## Content management

Manage pages and their ordered content sections, news/blog/articles, gallery items, FAQs, inquiries, donation options, and site settings through Filament. Preview URLs are signed and marked noindex. Public pages are served through Laravel routes and Blade views.

Before changing the live database, take a verified backup. Keep production credentials in the hosting environment, never in Git. Deployments and changes to the production branch require explicit approval.

## Hosting

Point the web document root to the repository's `public/` directory and configure the hosting PHP version to 8.2 or newer. Configure MySQL credentials, HTTPS, writable Laravel `storage/` and `bootstrap/cache/` directories, and the public storage symlink. Do not deploy the legacy PHP router or the old `config.php` configuration system.
