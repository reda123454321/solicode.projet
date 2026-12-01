# QA checklist — LAMARTI COIFFURE

**Branch:** `feature/lamarti-foundation`  
**Last updated:** 2026-12-01

## Automated checks

- [x] PHP syntax check across all project PHP files in GitHub Actions.
- [x] JavaScript syntax check across all frontend JS files.
- [x] Public frontend smoke checks.
- [x] Session and CSRF security smoke checks.
- [x] RFC 6238 TOTP verification test vector.
- [x] Admin MFA secret encryption/decryption round-trip test.
- [x] CSS declarations formatted one property per line.
- [x] Existing landing-page translation key coverage and in-page anchors checked in the initial frontend suite.

## Implemented security controls to verify locally

- [x] Password hashing with Argon2id when available.
- [x] Session ID regeneration after registration and login.
- [x] HttpOnly and SameSite session cookies.
- [x] CSRF checks for state-changing API routes.
- [x] Server-side role checks and granular Admin permissions.
- [x] Admin TOTP MFA with encrypted secrets.
- [x] Login attempt rate limiting.
- [x] PDO prepared statements.
- [x] Client appointment ownership scoping.
- [x] Barber-row transaction lock and overlap checks for booking.
- [x] File signature validation and private media storage.
- [x] SMS queued only after explicit Client consent.

## Manual checks still required

- [ ] Import `database/schema.sql` into the owner's XAMPP MySQL/MariaDB version.
- [ ] Configure local `.env` and APP_KEY.
- [ ] Create the first Admin and enroll TOTP MFA.
- [ ] Test registration, login, logout and account lockout behavior in a browser.
- [ ] Create real services, Barber profiles and weekly schedules.
- [ ] Test availability across days, breaks, time off and concurrent booking attempts.
- [ ] Verify Admin permission restrictions with a non-super-admin account.
- [ ] Test Community publishing, comments, reactions, reports and moderation.
- [ ] Test valid and invalid media uploads and private storage behavior.
- [ ] Test desktop, tablet, mobile, keyboard navigation and Arabic RTL on all account pages.
- [ ] Configure and test Email/SMS notification workers with sandbox provider accounts.
- [ ] Test database backup and restore.

GitHub Actions validates syntax and smoke tests; it does not prove that Apache, MySQL, third-party notifications or the complete user journey work in the owner's local environment.
