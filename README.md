# Project Guide

This project is a Laravel-based e-commerce platform with a Vue 3 front end, Vite build pipeline, Tailwind styling, JWT-based API authentication, and social login support. It combines a server-rendered Laravel backend with a modern frontend asset pipeline for a full-stack storefront and admin workflow.

## 1. Project Overview

The application is designed to support a digital commerce flow including:

- User registration and authentication
- Product catalog browsing and filtering
- Cart and checkout flow
- Seller and admin workflows
- Order lifecycle management
- Email notifications
- Reporting and downloadable invoice/PDF output
- API endpoints for mobile or integration access

## 2. Technology Stack

- PHP 8+
- Laravel 9
- Composer
- MySQL or supported Laravel database backend
- Node.js + npm
- Vite
- Vue 3
- Vue Router
- Tailwind CSS
- JWT authentication via Tymon JWT Auth
- Social login via Laravel Socialite
- DOMPDF for invoice generation

## 3. Repository Structure

- app/ – Core Laravel application logic
  - Console/
  - Http/
  - Models/
  - Jobs/
  - Mail/
  - Services/
  - Providers/
- bootstrap/ – Laravel bootstrap files
- config/ – Environment and service configuration
- database/
  - migrations/
  - factories/
  - seeders/
- public/ – Public web entry and static assets
- resources/
  - css/
  - js/
  - views/
- routes/
  - api.php
  - web.php
  - console.php
- storage/ – Local application data and cached files
- tests/ – automated tests
- vendor/ – Composer dependencies

## 4. Prerequisites

Before starting the project, install the following:

- PHP 8.0.2+
- Composer
- Node.js 18+
- npm
- MySQL or another compatible database service
- A local or remote database server
- Git

Check the environment:

```bash
php -v
composer -v
node -v
npm -v
```

## 5. Environment Setup

1. Copy the example environment file:

```bash
cp .env.example .env
```

2. Update the database and app values in `.env`:

```env
APP_NAME="Your E-Commerce App"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=your_database
DB_USERNAME=your_user
DB_PASSWORD=your_password
```

3. Generate the Laravel application key:

```bash
php artisan key:generate
```

4. Create the database if it does not exist and run migrations:

```bash
php artisan migrate
```

5. Optionally seed the database:

```bash
php artisan db:seed
```

## 6. Install Frontend Dependencies

```bash
npm install
```

For local frontend development, run:

```bash
npm run dev
```

For production build:

```bash
npm run build
```

## 7. Run the Application

Start the Laravel backend:

```bash
php artisan serve --host 0.0.0.0 --port 8000
```

The app is normally available at:

- http://localhost:8000

If Vite is being used for frontend assets, run it in parallel:

```bash
npm run dev
```

## 8. Common Artisan Commands

```bash
php artisan route:list
php artisan config:clear
php artisan cache:clear
php artisan view:clear
php artisan migrate
php artisan migrate:fresh --seed
php artisan make:model Product -m
php artisan make:controller ProductController
php artisan test
```

## 9. Authentication and Security

This project includes JWT authentication and social login integrations. Key configuration files include:

- config/jwt.php
- config/services.php
- config/sanctum.php
- config/auth.php

If login or session issues occur:

```bash
php artisan config:clear
php artisan cache:clear
php artisan optimize:clear
```

## 10. Frontend Build and Asset Pipeline

The frontend is powered by Vite and uses Tailwind CSS. The project ships with:

- `vite.config.js`
- `tailwind.config.js`
- `postcss.config.js`
- `resources/js/`
- `resources/css/`

When you change frontend code, rebuild assets using:

```bash
npm run build
```

During active development, use:

```bash
npm run dev
```

## 11. Database and Migrations

The application stores core business data in Laravel migration files. To prepare the database:

```bash
php artisan migrate
php artisan migrate:fresh
```

To create a new migration:

```bash
php artisan make:migration create_products_table
```

## 12. Testing

Run the PHPUnit suite with:

```bash
php artisan test
```

For specific tests:

```bash
php artisan test --filter=ProductTest
```

## 13. Production Notes

Before deploying to production:

1. Set `APP_ENV=production`
2. Set `APP_DEBUG=false`
3. Generate a production-safe key
4. Configure the correct database connection
5. Run `php artisan config:cache`
6. Run `php artisan route:cache`
7. Run `npm run build`
8. Ensure storage and bootstrap cache directories are writable

Production cache commands:

```bash
php artisan config:cache
php artisan route:cache
php artisan view:cache
php artisan optimize
```

## 14. Troubleshooting

### Composer dependencies are missing

```bash
composer install
```

### Frontend build fails

```bash
rm -rf node_modules package-lock.json
npm install
npm run build
```

### Migration errors

```bash
php artisan migrate:fresh --seed
```

### Cache-related issues

```bash
php artisan cache:clear
php artisan config:clear
php artisan route:clear
php artisan view:clear
```

### PHP or environment issues

```bash
php -m
php --ini
```

## 15. Recommended Workflow

For daily development:

```bash
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate
npm run dev
php artisan serve
```

Then open the local web app and verify the storefront and admin flows.

## 16. Maintenance Checklist

Before final release or handoff, confirm:

- PHP dependencies installed
- Composer lock is in sync
- Node dependencies installed
- Frontend builds cleanly
- Database migrations succeed
- `.env` values are production-safe
- Authentication and session configuration are valid
- App runs in both local and production-like modes

## 17. Summary

This project is a full Laravel commerce application with a rich backend, modern frontend stack, and tooling designed for iterative development and deployment. The standard workflow is straightforward: install dependencies, configure the environment, run migrations, build frontend assets, and start the Laravel app.

Use this guide as the single source of truth for local setup, running, deployment, and maintenance for the application.
