# Local setup (XAMPP)

## Current public preview

1. Clone the repository into your XAMPP `htdocs` directory.
2. Open Apache in the XAMPP Control Panel.
3. Visit:

   `http://localhost/solicode.projet/projes/Lamart-Coifeur/public/`

The public landing page currently uses PHP only as a local server entry point; no database is required for the visual preview.

## Backend environment and database foundation

1. Copy `.env.example` to `.env` in the project root and set local database credentials. Never commit `.env`.
2. Start MySQL in XAMPP.
2. Open phpMyAdmin.
3. Review `database/schema.sql` against your installed MySQL/MariaDB version.
4. Import only into a local development database.

Do not use real client data. Do not add credentials to Git. The environment loader, PDO connection factory, secure session helper and CSRF utilities are now in place. The public landing page does not open a database connection yet; database-backed features will use the shared PDO connection.

## Brand asset

The supplied LAMARTI logo is included at `public/assets/images/lamarti-logo.webp` as an optimized WebP rendition for the current header/footer preview.

## Important

- The online booking flow is not live yet.
- The contact action currently opens an email composer; the email address is a temporary placeholder and must be confirmed before launch.
- Service labels on the preview are illustrative; actual services, prices and durations must be confirmed.
- The approved logo image has not yet been added as a binary asset. The current wordmark is a temporary typographic fallback.
