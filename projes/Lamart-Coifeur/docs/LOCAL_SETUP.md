# Local setup — XAMPP

## 1. Get the current project branch

From the repository root inside your XAMPP htdocs folder:

```bash
git fetch origin
git switch feature/lamarti-foundation
git pull origin feature/lamarti-foundation
```

Start Apache and MySQL from the XAMPP Control Panel.

## 2. PHP requirements

Use PHP 8.2 or newer with these extensions enabled:

- PDO and pdo_mysql
- mbstring
- fileinfo
- sodium
- openssl

The application is written in PHP, MySQL, HTML, CSS and vanilla JavaScript. No frontend build step is required.

## 3. Create the local environment file

Copy `.env.example` to `.env` in the `Lamart-Coifeur` project root.

Generate a private application encryption key:

```bash
php -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

Paste the generated 64-character hexadecimal value into `APP_KEY` in `.env`. Configure the local MySQL values in the same file. Never commit `.env`.

Example local XAMPP database settings:

```ini
APP_ENV=local
APP_DEBUG=true
APP_TIMEZONE=Africa/Casablanca
APP_KEY=PASTE_YOUR_PRIVATE_64_CHARACTER_HEX_KEY

DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lamarti_coiffure
DB_USERNAME=root
DB_PASSWORD=
```

## 4. Import the database

1. Open phpMyAdmin at `http://localhost/phpmyadmin`.
2. Choose **Import**.
3. Select `database/schema.sql`.
4. Run the import and confirm that the `lamarti_coiffure` database and tables exist.

Do not use real customer data in a local development database.

## 5. Create the first Admin account

Open a terminal in the project root:

```bash
php bin/create-admin.php "Your Name" admin@example.com
php bin/setup-admin-mfa.php admin@example.com
```

The first Admin created through the CLI is the initial super-admin. The setup command prints a TOTP secret and provisioning URI. Add it to an authenticator app and keep the secret private. The same APP_KEY must remain available in the local `.env`.

The first Admin is the super-admin. Additional Admin accounts start with no permissions. A super-admin can grant a least-privilege permission from the project root:

```bash
php bin/grant-admin-permission.php superadmin@example.com staff@example.com appointments.view
```

Available keys include `dashboard.view`, `appointments.view`, `appointments.manage`, `services.manage`, `barbers.manage`, `community.moderate` and `media.manage`.

## 6. Open the application

- Public website: `http://localhost/solicode.projet/projes/Lamart-Coifeur/public/`
- Client account and booking: `http://localhost/solicode.projet/projes/Lamart-Coifeur/public/account.php`
- Community: `http://localhost/solicode.projet/projes/Lamart-Coifeur/public/community.php`
- Admin workspace: `http://localhost/solicode.projet/projes/Lamart-Coifeur/public/admin.php`

## 7. Configure the shop before testing real bookings

The database intentionally starts without invented service prices, durations, Barber records or working hours.

1. Sign in as Admin.
2. Add the real service names, translations, prices and durations.
3. Add Barber profiles.
4. Note each Barber profile ID returned by the Admin form.
5. Add each Barber's weekly working hours using that profile ID.
6. Add time-off periods when needed.
7. Test a Client registration and booking request.

Bookings are created as **Pending**. Admin confirms or changes their status. Payment is cash at the shop only.

## 8. Media upload settings

Media files are stored under `storage/media`, outside the public web root. The upload endpoint validates file signatures and dimensions. The Admin upload limit is 100 MB; adjust PHP's `upload_max_filesize` and `post_max_size` in `php.ini` accordingly, then restart Apache.

## 9. Important implementation boundaries

- Email and SMS notifications are queued in the database; provider delivery workers and credentials still need configuration.
- Admin MFA is implemented with TOTP and encrypted secrets; never change APP_KEY after enrollment unless secrets are re-encrypted.
- Password reset/email verification, production deployment, automated backups and full media processing/CDN integration remain unfinished.
- The shop's exact opening hours, services, prices, contact details and cancellation policy must be supplied by the owner.
- The current app is a development build. Do not expose it publicly with APP_DEBUG enabled or without completing the production checklist.
