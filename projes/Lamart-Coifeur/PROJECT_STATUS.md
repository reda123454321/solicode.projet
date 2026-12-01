# Project status — LAMARTI COIFFURE

**Branch:** `feature/lamarti-foundation`  
**Last updated:** 2026-12-01  
**Phase:** Full-stack development — core Client, booking, Admin, Community, media and notification inbox slices implemented; integration and production hardening remain.

## Implemented

- Responsive public website with Beige / Gold / White styling.
- CSS formatted vertically: each selector has its own block and each declaration its own line.
- Supplied LAMARTI logo asset retained in the public assets folder.
- English, French and Arabic landing-page translations with Arabic RTL behavior.
- PHP bootstrap, private environment loading, PDO connection and namespace autoloading.
- Client registration and sign-in with password hashing, session ID rotation and login rate limiting.
- CSRF validation for state-changing API requests.
- TOTP Admin MFA with encrypted secrets and CLI enrollment.
- Server-side role checks, granular Admin permissions and a CLI-only Admin creation/grant process.
- Client account page and appointment list.
- Admin dashboard with appointment status management, service creation, Barber creation, working-hour and time-off forms.
- Server-side availability calculation and booking creation with a Barber row lock, overlap checks and database transactions.
- Cash-at-shop payment fields only.
- Community feed, Client posts, comments, likes, reports and Admin moderation.
- Client notification inbox; booking queues Email and In-App notices, and SMS only after explicit consent.
- Admin media upload with MIME signature validation and private storage outside the public web root.
- Media streaming endpoint and database metadata.
- Expanded relational schema and CI syntax checks across PHP and JavaScript files.

## Still required before production

- Run the latest branch locally in the owner's XAMPP environment and import the database.
- Complete email verification and password reset workflows.
- Implement and operate Email/SMS delivery workers; notification records are currently queued, not delivered.
- Complete end-to-end authorization review for every Admin action and test permission combinations.
- Implement notification workers and configure real Email/SMS providers; current notifications are queued only.
- Add media transcoding, thumbnails, virus scanning, retention rules and CDN/object storage integration.
- Add complete service/Barber editing and deletion workflows.
- Confirm shop opening hours, holidays, cancellation/rescheduling rules, service catalog, prices and staff details.
- Complete automated integration tests, browser tests and security review.
- Configure production HTTPS, backups, monitoring, error handling and deployment.

## Local setup

Follow [docs/LOCAL_SETUP.md](docs/LOCAL_SETUP.md). Do not use production customer data or expose this development branch publicly.

## Verification

GitHub Actions passed PHP and JavaScript syntax checks, frontend/security smoke tests and the RFC 6238 TOTP/encrypted-secret tests on the latest implementation commit. XAMPP, MySQL import and browser behavior still require local verification; no local server is controlled by this repository integration.
