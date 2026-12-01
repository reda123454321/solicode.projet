# LAMARTI COIFFURE

Premium full-stack barbershop platform, built for the owner's XAMPP/PHP workflow.

**Intended domain:** `Lamart-Coifeur.Com` (registration and DNS are not verified).

## Current implementation

Work is on `feature/lamarti-foundation`. The branch now includes:

- Responsive public website with the Beige / Gold / White visual identity.
- Client registration, sign-in and account session.
- PHP JSON API with CSRF validation and server-side role checks.
- Admin workspace for services, Barbers, working hours, time off and appointments.
- Server-calculated availability and transaction-safe booking checks.
- Cash-at-shop payment model only.
- Community posts, comments, likes, reports and Admin moderation.
- Admin media upload with MIME/signature checks and storage outside the public web root.
- TOTP MFA for Admin accounts and login rate limiting.
- MySQL schema for users, roles, appointments, community, media, notifications and audit history.

This is an active development build, not yet a production-ready release. Email/SMS delivery workers, password recovery/email verification, full permission management, production deployment and end-to-end XAMPP verification remain outstanding.

## Local preview

After cloning into XAMPP htdocs and checking out the feature branch:

`http://localhost/solicode.projet/projes/Lamart-Coifeur/public/`

Account: `public/account.php`  
Community: `public/community.php`  
Admin: `public/admin.php`

See [Local setup](docs/LOCAL_SETUP.md) for database import, APP_KEY, Admin creation and MFA setup.

## Project structure

- `public/` — website, account pages, Admin workspace, JSON API and media streaming.
- `public/assets/` — CSS, JavaScript and supplied LAMARTI logo.
- `app/` — PHP configuration, database, security and service classes.
- `database/schema.sql` — relational schema.
- `bin/` — CLI-only Admin account and MFA setup.
- `storage/` — private uploaded media, blocked from direct web access.
- `tests/` — automated smoke checks.
- `docs/` — PRD, architecture, roadmap, setup and QA notes.

## Confirmed product decisions

- Roles: Client, Barber, Admin; multiple Admin accounts.
- Admin manages Barbers; there is no separate Barber dashboard.
- Full online appointment booking.
- Payment in cash at the shop only; no online payments.
- Notifications: Email, In-App and SMS.
- Full Community.
- Media: Photos, Before/After, Tutorials and Videos.
- Languages: English, French and Arabic.
- Three-line hamburger menu and history-aware Back control.
- No loyalty/rewards system.

## Brand

- Beige: `#F5EFE5`
- White: `#FFFEFA`
- Gold: `#C49A45`
- Deep brown-black: `#29231D`

The supplied LAMARTI logo asset is kept in `public/assets/images/lamarti-logo.webp`.

## Scope boundaries

No invented shop services, prices, staff identities, schedules or contact details. Reviews/ratings remain unapproved. No online payment gateway, loyalty program or Barber dashboard.

Read the [PRD](docs/LAMARTI_COIFFURE_PRD.prd), [Roadmap](docs/LAMARTI_COIFFURE_ROADMAP.md), [Architecture](docs/ARCHITECTURE.md), and [Project status](PROJECT_STATUS.md) before continuing.
