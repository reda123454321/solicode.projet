# LAMARTI COIFFURE — Application architecture

**Runtime target:** PHP 8.2+, MySQL 8.0+/compatible MariaDB, Apache/XAMPP.  
**Frontend:** HTML5, CSS and vanilla JavaScript.  
**Current branch:** `feature/lamarti-foundation`.

## Application layers

- `public/` contains server-rendered pages, the JSON API and controlled media streaming.
- `app/Config` loads private environment configuration.
- `app/Database` owns the PDO connection factory.
- `app/Security` contains sessions, CSRF, authenticated-user checks and TOTP MFA.
- `app/Services` contains authentication and transactional booking rules.
- `database/schema.sql` defines relational entities and integrity constraints.
- `bin/` contains CLI-only Admin provisioning and permission utilities.
- `storage/media` holds uploaded media outside the public web root.

## Request and security flow

1. Public PHP entry points load `app/bootstrap.php`.
2. Bootstrap loads `.env`, registers the `Lamarti\\` namespace autoloader and applies baseline HTTP headers.
3. API mutations require a session-bound CSRF token.
4. Authentication reads identity from the server-side session; browser-supplied roles and user IDs are never trusted.
5. Admin endpoints enforce server-side role and permission checks.
6. Client appointment reads are scoped to the authenticated Client.
7. SQL uses PDO prepared statements.
8. Passwords use Argon2id when available, otherwise PHP's secure default algorithm.
9. Admin sign-in requires TOTP MFA; secrets are encrypted with sodium secretbox and a private APP_KEY.
10. Login failures are rate-limited using hashed email/IP identifiers.

## Booking integrity

- Availability is calculated on the server from Barber weekly hours, time off, service duration and existing appointments.
- Booking submission recalculates availability and does not trust browser prices or duration.
- A transaction locks the Barber profile row, serializing concurrent booking attempts for the same Barber.
- Overlapping pending/confirmed bookings are rejected.
- Booking starts as `pending`; Admin changes the appointment status.
- Payment is `cash_at_shop` only and is not mixed with appointment status.

## Community and media

- Public feed returns only published public posts.
- Clients can submit posts, comments, reactions and reports.
- New posts require Admin moderation.
- Admin can publish, hide or remove content.
- Media upload validates actual MIME signatures and image dimensions.
- Media files are stored outside `public/`; the media endpoint resolves database IDs rather than accepting user-supplied storage paths.

## Notifications

Booking creation writes deduplicated Email and In-App notification records. SMS is queued only when the Client has explicitly consented and has a phone number. Delivery workers and real provider integration are not yet complete; queued records are not proof of successful delivery.

## Database

The schema includes users, Admin permissions, Barber profiles, services, weekly availability, time off, appointments and status history, notifications, Community posts/comments/reactions/reports, media metadata, password reset tokens, Admin MFA, login attempts and audit logs.

## Visual system

- Beige: `#F5EFE5`
- White: `#FFFEFA`
- Gold: `#C49A45`
- Deep brown-black: `#29231D`

CSS declarations are formatted vertically, one property per line. Preserve the supplied logo asset. Motion must respect `prefers-reduced-motion`; Arabic layout uses RTL.

## Known production gaps

Email verification, password reset delivery, notification workers, full media processing/transcoding, CDN/object storage, end-to-end browser tests, database migration tooling, backup/restore, production HTTPS/deployment and monitoring are still required. Shop services, prices, hours, holidays and cancellation policy must be confirmed by the owner.
