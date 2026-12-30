# Leader Election E-Voting

A web-based information system for electing a leader electronically. One installation serves one organization: a campus, a school, or a neighborhood (RT/RW). The interface is in Indonesian and is designed for phones first. It separates committee and voter access with roles and permissions.

## Features

- Candidate, voter, user, and role management
- Voters log in with an identity number (NIM, NIS/NISN, or a voter number) and a random token; the committee logs in with email
- CSV import of voters with a preview; a file is saved as a whole or not at all
- Printable A4 token cards; only the hash of a token is stored
- Login attempts are limited per number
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

Set the database connection in `.env` before running the migrations. Set `APP_URL` to the real address, because it is printed on the token cards.

## Running an Election

1. Log in at `/login/panitia` and change the password of the initial admin.
2. Under **Pengaturan Pemilihan**, set the organization, the election name, and what voters log in with. For RT/RW choose **Nomor Pemilih**: a sequence number is enough, and 16-digit numbers are refused because they look like a NIK or family card number.
3. Add candidates. The deputy is optional.
4. Add voters one by one or import a CSV with the columns `nomor` and `nama`, separated by commas or semicolons.
5. Under **Kartu Token**, create and print the cards, 100 at a time. **A token is shown only once.** A lost card gets a new token, and the old one stops working.
6. Open the election, then close it to publish the results.

Anyone who can create tokens could log in as a voter who has not voted yet. Give that permission to as few people as possible; the application records who created each batch and when.

## Upgrading

The `2026_12_27_000000_secure_voting` migration separates votes from voters. **This cannot be undone, so back up the database first.** An election that already has votes stays open after the migration.

The migration stops without changing anything if a voter has more than one vote. The committee has to decide which one counts. To keep only the first vote of each voter:

```sql
DELETE a FROM votes a JOIN votes b ON a.voter_id = b.voter_id AND a.id > b.id;
```

The `2026_12_27_100000_general_election` migration only adds columns. Accounts, votes, and candidates stay as they are, and `ELECTION_ORGANIZATION` and `ELECTION_NAME` are copied from `.env` to the settings page. **Voters can no longer log in with email and password.** Give existing voters a number by editing them, or import a CSV with the columns `nomor`, `nama`, and `email`; existing voters are matched by email. Then print their cards.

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

## License

[MIT License](LICENSE). Copyright (c) 2025-2026 Rifki Aditya Hariyanto. Keep this copyright notice when you copy or reuse the code.

This project started from a Laravel starter by [xrafffcode](https://github.com/xrafffcode) (the 2024 commits). That part belongs to its author and is not covered by this license.
