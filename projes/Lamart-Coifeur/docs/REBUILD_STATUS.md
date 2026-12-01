# LAMARTI COIFFURE — Rebuild checkpoint

## Approved scope
See `LAMARTI_COIFFURE_PRD.prd` and `LAMARTI_COIFFURE_ROADMAP.md`. These are the source of truth for the agreed scope. Do not add unapproved features.

- Roles: Client, Barber, Admin.
- No separate Barber dashboard; Admin manages Barber profiles and schedules.
- Online appointment booking; cash at the shop only.
- Notifications: Email, In-App and SMS.
- Full Community baseline and approved media categories: Photos, Before/After, Tutorials, Videos.
- Languages: English, French, Arabic (Arabic RTL).
- No online payment and no loyalty/rewards program.
- Visual identity: supplied LAMARTI logo; black, ivory and selective gold palette.
- CSS declarations must remain vertical, one property per line, with comments for non-obvious code.

## Clean rebuild
The previous application implementation was removed from this branch's project directory and replaced with a clean PHP/MySQL foundation. Both `feature/lamarti-rebuild` and `feature/lamarti-foundation` now point to the same clean rebuild commit, so the previously used branch name also contains the rebuilt project.

## Implemented in the initial rebuild commit
- PHP bootstrap, environment loading, PDO MySQL connection, secure session cookies, CSRF token validation and baseline security headers.
- MySQL schema for accounts, roles, barber schedules, services, appointments, notification queue, community, media metadata, contact messages and audit logs.
- Client sign-up/sign-in/sign-out API endpoints.
- Booking request endpoint with transaction, barber row lock, server-side service duration, work-hour, break, time-off and overlap checks.
- Encrypted Admin TOTP MFA and CLI-only provisioning for multiple Admin accounts.
- Admin dashboard endpoints/UI for service creation and price/duration/active updates, Barber creation and weekly schedules/time off, appointment status management, Community moderation, media moderation and Contact message status.
- Community comments, reactions, reports and share counters; safe media upload validation and controlled media streaming.
- Server-calculated appointment availability slots; Clients can cancel their own pending requests.
- Public Tutorials page and Client in-app notification inbox.
- Client in-app notification inbox; booking creation and status changes queue Email/In-App and consented SMS records.
- Contact form persistence.
- Community text post submission with pending moderation.
- Public navigation and pages: Home, Services, Barbers, Booking, Community, Media, About, Contact, Sign in, Sign up and Client account.
- English/French/Arabic navigation labels and Arabic document direction.
- Responsive premium black/ivory/gold visual foundation.

## Not complete yet
- Admin permission tiers and broader Admin account lifecycle management.
- Community comment display, richer sharing UX and additional abuse/rate controls.
- Client rescheduling, booking policy configuration and additional appointment lifecycle rules.
- Notification workers and real Email/SMS provider integration. Queue records alone do not mean delivery.
- Email verification and password reset.
- Migration tooling, automated integration/E2E tests, production setup, backups, monitoring and deployment.
- Exact shop opening hours, timezone confirmation, services/prices/durations, cancellation/rescheduling policy and booking confirmation policy must be finalized with the owner.

## Validation status
GitHub branch commit is created. Local XAMPP/MySQL/browser integration has not been run from this environment. Do not mark the project production-ready until the outstanding features and tests are complete.
