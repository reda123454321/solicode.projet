# LAMARTI COIFFURE

A PHP 8.2+, MySQL 8+/MariaDB, Apache/XAMPP full-stack barbershop platform.

## Agreed product scope
- Roles: Client, Barber, Admin. Barbers have profiles and schedules but no separate dashboard; Admin manages them.
- Online appointment booking; payment is cash at the shop only.
- Full Community baseline: posts, comments, reactions, sharing, photo/video posts, reports and Admin moderation.
- Media categories: Photos, Before/After, Tutorials, Videos.
- Notifications: Email, In-App and SMS (SMS requires explicit consent).
- Languages: English, French and Arabic with RTL support.
- No online payment gateway and no loyalty/rewards program.

## Local setup
1. Place this folder under `C:\xampp\htdocs\solicode.projet\projes\Lamart-Coifeur`.
2. Copy `.env.example` to `.env` and set a long random `APP_KEY`.
3. Create a MySQL database named `lamarti_coiffure`.
4. Import `database/schema.sql` using phpMyAdmin.
5. Configure Apache so the public document root is this folder's `public/` directory, or visit the public folder path.
6. Open `/public/`.

Do not expose `app/`, `database/`, `storage/`, or `.env` through the web server. The supplied root and public Apache rules help enforce this; production should use `public/` as document root.

## First Admin
There is no public Admin registration. After importing the schema and configuring `.env`, run from the project folder: `php bin/create-admin.php "Admin Name" admin@example.com`. The command creates an Admin and prints a one-time TOTP secret for an authenticator app. Keep the secret private. Admin sign-in requires the current 6-digit authenticator code. Never hard-code Admin credentials.

## Status
This is a clean rebuild. Unresolved shop rules (hours, service catalog/prices/durations, cancellation window, booking horizon and auto-confirm vs Admin confirmation) must be configured with the owner before production use.
