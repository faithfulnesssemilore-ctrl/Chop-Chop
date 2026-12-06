# Chop Chop Naija

A Laravel e-commerce platform for product browsing, customer accounts, cart and checkout, inventory reservations, Paystack payments, and administration.

## Stack

- Laravel 13 and PHP 8.4+
- MySQL 8.4 in production
- Blade, Bootstrap, Tailwind CSS, and Vite
- Laravel Fortify for authentication
- Spatie Permission for roles and permissions
- Paystack for payments
- Laravel Cloud Object Storage for public product images

## Local Setup

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
npm run dev
php artisan serve
```

Configure MySQL or SQLite, Google OAuth, Paystack, and mail values in `.env`.

## Verification

```bash
php artisan test --compact
npm run build
```

## Production

Production runs on Laravel Cloud. Setup and deployment details are recorded in [docs/laravel-cloud-deployment.md](docs/laravel-cloud-deployment.md).

Main production checks:

- `/up` health endpoint
- Paystack callback and webhook endpoints
- Google callback URL
- Public product image uploads
- Admin MFA and account-status enforcement
