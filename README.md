<p align="center"><img src="public/logos/press-by-c-logo.png" alt="Press by C" width="540"></p>

# Press by C

Press by C is a self-hosted CMS and website builder with structured content blocks, revisions, review, and scheduled publishing.

**[Read the documentation](https://press.chikaima.com)** for the full installation guide and instructions for using Press by C.

## Quick start with Laravel Sail

Requires PHP 8.3+, Composer, and Docker.

```bash
git clone https://github.com/chikaima-projects/press.git press-by-c
cd press-by-c
cp .env.example .env
composer install
php artisan key:generate
```

```bash
./vendor/bin/sail up -d
./vendor/bin/sail artisan migrate
./vendor/bin/sail artisan storage:link
./vendor/bin/sail artisan db:seed
./vendor/bin/sail npm install
./vendor/bin/sail npm run dev
```

Open `http://localhost` for the site or `http://localhost/admin` to start the setup wizard. Sign in with `demo@press.chikaima.com` and the password `password`.
