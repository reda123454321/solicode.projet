# LAMARTI COIFFURE

Premium barbershop platform — project workspace.

**Intended domain name:** `Lamart-Coifeur.Com` (owner-provided; registration/DNS not verified).

## Current status

The first implementation slice is on branch `feature/lamarti-foundation`. It delivers a responsive public landing page and frontend design foundation. The transactional application is still under development.

## Run the public preview

Clone the repository into XAMPP `htdocs`, start Apache, then open:

`http://localhost/solicode.projet/projes/Lamart-Coifeur/public/`

See [Local setup](docs/LOCAL_SETUP.md).

## Project structure

- `public/` — public entry point, CSS, JavaScript and supplied brand logo.
- `app/` — server bootstrap and shared application code.
- `database/` — initial relational schema blueprint.
- `docs/` — PRD, roadmap, architecture and setup.
- `PROJECT_STATUS.md` — current verified checkpoint.

## Confirmed product decisions

- Roles: Client, Barber, Admin; multiple Admin accounts.
- Admin manages Barbers; no separate Barber dashboard.
- Full online appointment booking.
- Payment in cash at the shop only; no online payments.
- Notifications: Email, In-App, SMS.
- Full Community.
- Media: Photos, Before/After, Tutorials, Videos.
- Languages: English, French, Arabic.
- Three-line hamburger menu; Back control with left arrow.
- No loyalty/rewards system.

## Brand

Warm beige `#F5EFE5`, clean white `#FFFEFA`, and rich gold `#C49A45` with deep brown-black `#29231D` for contrast.
Premium, realistic, refined visual identity with a light, warm and minimal palette. Supplied logo tagline: **Style · Élégance · Confiance**.

## Important scope boundaries

- Reviews/ratings and other unconfirmed suggestions remain out of scope.
- Shop services, prices, staff, schedule and contact details are not invented.
- No online payment, no loyalty program and no Barber dashboard.
- No secrets or production credentials in source control.

Read [PRD](docs/LAMARTI_COIFFURE_PRD.prd), [Roadmap](docs/LAMARTI_COIFFURE_ROADMAP.md), [Architecture](docs/ARCHITECTURE.md), and [Project status](PROJECT_STATUS.md) before continuing.
