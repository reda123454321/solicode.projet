# LAMARTI COIFFURE

Project workspace for the LAMARTI COIFFURE barbershop platform.

**Intended domain name:** `Lamart-Coifeur.Com` (owner-provided; registration/DNS not verified).

## Source-of-truth documents
- `docs/LAMARTI_COIFFURE_PRD.prd` — full product requirements, confirmed decisions, proposed items, unresolved decisions, security, performance, and acceptance criteria.
- `docs/LAMARTI_COIFFURE_ROADMAP.md` — phased execution plan and planning decision register.

Read both documents before making project changes. The expanded decision register records what the owner approved and clearly marks proposals and unresolved details.

## Workspace
- `assets/` — approved logo and media assets. The logo image was supplied in the planning conversation; its binary file still needs to be committed here.
- `docs/` — PRD and roadmap.
- `src/` — reserved for application source after the explicit START instruction.

## Confirmed product decisions
- Roles: Client, Barber, Admin.
- Multiple Admin accounts.
- Admin manages Barbers; no Barber dashboard.
- Full online appointment booking.
- Cash at the shop only; no online payment.
- Notifications: Email, In-App, SMS.
- Full Community.
- Media: Photos, Before/After, Tutorials, Videos.
- Languages: English, French, Arabic.
- Three-line hamburger menu opens on click.
- Back button with left arrow.
- No loyalty/rewards system.

## Brand
- Black `#090909`
- Ivory `#F5F1E8`
- Gold `#D4A64F`
- Premium, realistic, refined luxury barbershop identity.
- Supplied logo tagline: **Style · Élégance · Confiance**.

## Project rules
- Do not start coding until the owner explicitly says **START**.
- On START, inspect the existing repository and stack before implementation.
- Build in manageable phases and resume from the last verified checkpoint; do not restart or discard existing work.
- Keep unapproved suggestions separate from confirmed requirements.
