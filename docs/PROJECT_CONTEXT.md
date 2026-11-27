# Foundation Project Context

Last audited: 2026-11-27
Repository: Oscar-elly/francisca-kwamboka-foundation
Audited source branch: main
Working branch: architecture/laravel-filament-foundation
Production must remain untouched during this work.

## Current repository state

This is a custom PHP 8.2+ / MySQL 8+ application, not Laravel and not WordPress. The public site and CMS are implemented primarily in a single large file: public/index.php (~115 KB). public/router.php is a small PHP development-server router. There is no composer.json, Laravel bootstrap, Node package manifest, or existing Filament installation.

Public assets are in public/assets (site.css, site.js, images). Uploads are stored in public/uploads. The existing design, copy, image assets, SEO handling and public URLs should be preserved during the migration unless explicitly redesigned.

## Existing capabilities

Public routes include home, causes, news, blog, articles, gallery, contact, donate, page/{slug}, article/{slug}, news/{slug}, blog/{slug}, robots.txt and sitemap.xml.

Existing CMS/admin areas include:
- Dashboard
- Page and page-section editing (section types/layouts, ordering, enable/disable, images, preview)
- FAQs (create/edit/delete, publish/draft, ordering)
- News/blog/article management
- Gallery management
- Contact inquiries and status updates
- User management
- Site settings (site name, contact details, addresses, logo)
- Login/logout and admin/editor role checks

Existing roles are only admin and editor. Editors can manage content; user management and site settings are admin-only. The code has password hashing, session authentication, CSRF checks, prepared PDO statements, active-user checks, and upload validation. These protections must not be weakened during migration.

## Existing database

Current tables:
- users
- pages
- page_sections
- faqs
- posts
- gallery_items
- inquiries
- site_settings
- schema_migrations (migration runner bookkeeping)

The SQL migration history is database/migrations/000_initial_schema.sql through 004_page_sections_content.php. scripts/migrate.php applies ordered migrations with checksums and a database lock. scripts/seed_content.php and scripts/migrate_page_sections.php contain the initial Foundation content and page-section seeding logic.

Important: there is currently no structured donations, beneficiaries, grants, programme-management, or finance module in the schema. Donation information is currently a public content page; do not assume payment processing or donation accounting exists.

## Tests and deployment

- tests/full_site_test.php is an end-to-end HTTP/regression test that provisions a disposable MySQL database, runs the app, exercises public and authenticated flows, then cleans up.
- .github/workflows/deploy-cpanel.yml runs tests before deployment and is configured to deploy on pushes to main.
- scripts/deploy_cpanel.sh requires the cPanel checkout to be on main, pulls origin/main with --ff-only, then runs scripts/migrate.php.
- README documents a staging cPanel checkout path: /home/franpthw/staging.franciscakwambokafoundation.org, with public document root set to the repository's public/ directory.
- Do not merge to main or trigger deployment as part of migration work. Confirm actual hosting/deployment state before any production or staging deployment. The repository currently exposes only main as an existing branch at the time of audit; this working branch was created for the migration.

## Agreed technical direction

Target: Laravel + Filament 5, with the public-facing Foundation website retained in Laravel Blade views (not a separate React/Next app by default). Use Filament for the internal CMS/admin panel; keep business/domain logic in Laravel models, policies, services and actions rather than embedding it in Filament resource classes.

Preserve the existing public visual design, brand assets, page copy, slugs/URLs, SEO metadata, sitemap/robots behavior, content and CMS capabilities. Use the current PHP implementation as the migration reference. Migrate/import existing MySQL data rather than discarding it. Keep a reversible, tested migration path and verify parity before replacing the current app.

Filament 5 baseline requirements from its official documentation: PHP 8.2+, Laravel 11.28+, Tailwind CSS 4.1+. Filament supports admin panels, resources, forms, tables, dashboards and multiple panels. The Foundation currently needs a single internal admin panel, not multi-tenancy: it is one organisation's website. Multi-user access should be role/permission-based (initially map admin/editor), not tenant-based.

## Working rules

- Work only on architecture/implementation branches; main remains the production baseline.
- Do not ask the user to repeat repository details already captured here.
- Inspect current code only when a specific implementation detail is genuinely unresolved; do not restart repository discovery.
- Implement meaningful features directly, then test and report exact changed files/commands/results.
- Preserve existing content and public behavior; avoid speculative modules or feature expansion.
- Do not deploy without explicit instruction and verified staging/production target.
