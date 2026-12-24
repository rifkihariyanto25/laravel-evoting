# Leader Election E-Voting

A web-based information system for electing a leader electronically. It separates admin and voter access with roles and permissions.

## Features

- Candidate, voter, user, and role management
- Voting through the voter dashboard
- Vote counting for each candidate
- Access control based on roles and permissions

## Tech Stack

- Laravel 11
- PHP 8.2
- Spatie Laravel Permission
- SB Admin (Bootstrap)
- MySQL

## Getting Started

Prerequisites: PHP 8.2 or later, Composer, and Node.js.

```bash
git clone https://github.com/rifkihariyanto25/Evoting-Laravel.git
cd Evoting-Laravel
composer install
npm install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
npm run build
php artisan serve
```

Set the database connection in `.env` before running the migrations.

The initial admin account is created by `database/seeders/UserSeeder.php`. Change its password before using the application.
