<p align="center"><img src="public/logos/press-by-c-logo.png" alt="Press by C" width="540"></p>

# Press by C

Press by C (Press by C) is a self-hosted content management system and structured website builder for business sites, portfolios, product and landing pages, memberships, blogs and personal sites. Pages are composed from validated content blocks, every save is kept as a version, and changes move through review and scheduled publishing before they go live.

Website: https://press.chikaima.com

Press by C is distributed from this repository only; it is not published to Packagist.

This README covers installation only. How to use Press by C is explained on the documentation website.

## Requirements

- PHP 8.3+ and Composer
- Node.js 20+ and npm
- MySQL 8.0+, PostgreSQL or SQLite
- Docker, if you use Laravel Sail for local development

## Installation

```bash
git clone https://github.com/iamceeso/saasphp.git cpress
cd cpress
cp .env.example .env
composer install
php artisan key:generate
```

## Local setup with Sail

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail artisan db:seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

`storage:link` makes uploaded images, including the starter homepage's, visible on the website. The site is available at `http://localhost` by default. Sail maps the web container to `${APP_PORT:-80}`, so set `APP_PORT` in `.env` if you need a different host port, for example `APP_PORT=8080`.

For a production-style frontend build instead of the Vite dev server:

```bash
./vendor/bin/sail npm run build
```

### Default accounts

A fresh install comes with these accounts, all using the password `password`, so you can sign in straight away:

| Account       | Email                      | Signs in to  |
| ------------- | -------------------------- | ------------ |
| Administrator | `demo@press.chikaima.com`  | `/admin`     |
| Sample member | `user1@press.chikaima.com` | `/dashboard` |
| Sample member | `user2@press.chikaima.com` | `/dashboard` |

When `APP_ENV=production`, any account still using the default password must choose a new one before it can do anything else: administrators are taken to their admin profile page, members to their password settings. Delete the sample members if you do not need them.

### First sign-in

On a fresh install, the administrator's first visit to `/admin` opens a short setup: the site's name, language and timezone, your own sign-in details in place of the default account, and an optional starter template (business, blog, product or portfolio).

Every new site starts with a homepage made from an ordinary page, **Website › Pages › Home**, created by `db:seed`. Edit it like any other page, or choose a template's home page during setup. To add it again later, install **Starter homepage** under **System › Templates, import and export**. It can be skipped, and it does not appear on sites that already have content.

## Scheduler

Scheduled publishing, revision pruning and the clean-up of old website exports run through Laravel's scheduler. In production, add a cron entry that runs every minute:

```cron
* * * * * cd /path/to/cpress && php artisan schedule:run >> /dev/null 2>&1
```

Locally, run `./vendor/bin/sail artisan schedule:work`.

## Queue worker

Website exports, emails and other slow work run on the queue (`QUEUE_CONNECTION=database` by default). In production, keep a worker running with your process manager:

```bash
php artisan queue:work --tries=3
```

Locally, run `./vendor/bin/sail artisan queue:work`. Restart workers after each deployment with `php artisan queue:restart`.

Large website exports and imports can also be run from the command line: `php artisan cms:export` and `php artisan cms:import`.

## Server-side rendering

Public pages and posts are rendered on the server, so search engines and link previews see the full content without running JavaScript.

1. Build both bundles: `npm run build:ssr`.
2. Run the render server and keep it running with your process manager (Supervisor, systemd, Forge daemon, ...):

    ```bash
    php artisan inertia:start-ssr
    ```

    It listens on `127.0.0.1:13714`; change it with `INERTIA_SSR_URL`. After each deployment, rebuild and run `php artisan inertia:stop-ssr` so your process manager restarts it with the new bundle.

**If the render server is down**, pages are still served and work normally. They are rendered in the visitor's browser instead. Titles, descriptions, canonical URLs, Open Graph and Twitter tags and JSON-LD are always printed by Laravel itself, so crawlers and social previews keep working; only the page body is missing from the initial HTML. Each outage is logged as a warning (`Server-side rendering is unavailable`), at most once every five minutes, so it can be alerted on. Set `INERTIA_SSR_ENABLED=false` to switch SSR off on purpose. The admin panel never uses SSR.

## Stack

- Laravel 13, Filament 5, Inertia.js 2
- React 19, TypeScript, Tailwind CSS 4
- Pest 4, Larastan

## Quality checks

```bash
./vendor/bin/sail artisan test   # test suite
php artisan test --testsuite=Browser   # real-browser workflows
composer analyse                 # PHPStan (Larastan), level 5
./vendor/bin/pint --test         # PHP code style
npm run lint                     # ESLint
npm run types                    # TypeScript
```

The browser tests need Chromium for Playwright once: `npx playwright install chromium`, and built assets (`npm run build`).

Older billing and Filament code has known static analysis issues recorded in `phpstan-baseline.neon`. New code must pass without adding to the baseline.

## Support

Use the repository issues for bug reports and feature requests.
