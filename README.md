# Chikaima Press

Chikaima Press (CPress) is a self-hosted content management system and structured website builder for business sites, portfolios, product and landing pages, memberships, blogs and personal sites. Pages are composed from validated content blocks, every save is kept as a version, and changes move through review and scheduled publishing before they go live.

Website: https://press.chikaima.com

CPress is distributed from this repository only; it is not published to Packagist.

## Status

CPress is released in small steps. v0.1 (foundations) is complete: the content model, versioning, editorial workflow, scheduled publishing, roles and permissions, and secure media. The public renderer, blog and SEO arrive in v0.2, and the admin editing screens in v0.3.

## Requirements

- PHP 8.3+ and Composer
- Node.js 20+ and npm
- MySQL, PostgreSQL or SQLite
- Docker, if you use Laravel Sail for local development

## Installation

```bash
git clone https://github.com/iamceeso/saasphp.git chikaima-press
cd chikaima-press
cp .env.example .env
composer install
php artisan key:generate
```

## Local setup with Sail

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan db:seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

The site is available at `http://localhost` by default. Sail maps the web container to `${APP_PORT:-80}`, so set `APP_PORT` in `.env` if you need a different host port, for example `APP_PORT=8080`.

For a production-style frontend build instead of the Vite dev server:

```bash
./vendor/bin/sail npm run build
```

### Default accounts

A fresh install comes with these accounts, all using the password `password`, so you can sign in straight away:

| Account | Email | Signs in to |
| --- | --- | --- |
| Administrator | `demo@press.chikaima.com` | `/admin` |
| Sample member | `user1@press.chikaima.com` | `/dashboard` |
| Sample member | `user2@press.chikaima.com` | `/dashboard` |

When `APP_ENV=production`, any account still using the default password must choose a new one before it can do anything else: administrators are taken to their admin profile page, members to their password settings. Delete the sample members if you do not need them.

## Scheduler

Scheduled publishing and revision pruning run through Laravel's scheduler. In production, add a cron entry that runs every minute:

```cron
* * * * * cd /path/to/chikaima-press && php artisan schedule:run >> /dev/null 2>&1
```

Locally, run `./vendor/bin/sail artisan schedule:work`.

## Stack

- Laravel 13, Filament 5, Inertia.js 2
- React 19, TypeScript, Tailwind CSS 4
- Pest 4, Larastan

## Quality checks

```bash
./vendor/bin/sail artisan test   # test suite
composer analyse                 # PHPStan (Larastan), level 5
./vendor/bin/pint --test         # PHP code style
npm run lint                     # ESLint
npm run types                    # TypeScript
```

Older billing and Filament code has known static analysis issues recorded in `phpstan-baseline.neon`. New code must pass without adding to the baseline.

## Support

Use the repository issues for bug reports and feature requests.
