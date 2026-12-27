# Leader Election E-Voting

A web-based information system for electing a leader electronically. The interface is in Indonesian and is designed for phones first. It separates committee and voter access with roles and permissions.

## Features

- Candidate, voter, user, and role management
- A three-step ballot for voters: choose, review, done
- One vote per voter, enforced by the server
- Secret ballot: a stored vote has no voter and no time
- The committee opens and closes the election; results stay hidden from everyone until it closes
- Candidate data is locked once voting opens
- Access control based on roles and permissions

## Tech Stack

- Laravel 11
- PHP 8.2
- Spatie Laravel Permission
- Blade with plain CSS and JavaScript, no front-end build step
- MySQL

## Getting Started

Prerequisites: PHP 8.2 or later and Composer.

```bash
git clone https://github.com/rifkihariyanto25/laravel-evoting.git
cd laravel-evoting
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Set the database connection in `.env` before running the migrations. Set `ELECTION_ORGANIZATION` and `ELECTION_NAME` there too: voters see them on every page. If the configuration is cached, run `php artisan config:clear` after changing them.

## Upgrading

The `2026_12_27_000000_secure_voting` migration separates votes from voters. **This cannot be undone, so back up the database first.** An election that already has votes stays open after the migration.

The migration stops without changing anything if a voter has more than one vote. The committee has to decide which one counts. To keep only the first vote of each voter:

```sql
DELETE a FROM votes a JOIN votes b ON a.voter_id = b.voter_id AND a.id > b.id;
```

Then run:

```bash
php artisan migrate
php artisan db:seed --class=RolePermissionSeeder
```

## Tests

```bash
php artisan test
```

The tests use an in-memory SQLite database and never touch the one in `.env`.

The initial admin account is created by `database/seeders/UserSeeder.php`. Change its password before using the application.
