# Mas Nur Huda Website

Mas Nur Huda Website is a Laravel-based open-source project for mosque information, donation/infaq records, and community content management.

## Features

- Mosque profile website
- Public information pages
- Donation/infaq record display
- Income and expense history
- Laravel Blade frontend
- MySQL database support
- Responsive public pages

## Security Notice

This repository is a public and sanitized version of the project.

It does not include production credentials, API keys, database passwords, server IP addresses, private configuration files, or real user data.

Please use `.env.example` to configure the project locally.

## Installation

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
