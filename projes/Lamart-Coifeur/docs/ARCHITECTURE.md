# LAMARTI COIFFURE — Architecture baseline

**Status:** Initial technical baseline, to be validated during implementation.

## Repository findings

- The repository contains SOLICODE exercises and PHP/HTML/CSS/JavaScript projects.
- No existing LAMARTI application code or package manager configuration was present in `projes/Lamart-Coifeur/`.
- The owner has an established local XAMPP/PHP workflow.
- Existing unrelated student projects are outside this project folder and must remain untouched.

## Initial stack choice

Use a progressive, XAMPP-compatible foundation:

- PHP 8.2+ for server-rendered pages and backend endpoints.
- MySQL/MariaDB with InnoDB and utf8mb4 for relational data.
- HTML5, modern CSS and vanilla JavaScript for the public frontend.
- No frontend build step for the first delivery; avoid adding framework complexity before it is justified.
- Use Composer only when a concrete backend dependency is selected and installed.
- Use CSS 3D transforms and restrained motion for the first visual system. Add a dedicated 3D library only if a real interactive 3D scene materially improves the experience.

This is a pragmatic initial choice, not a claim that all production infrastructure is complete. Reassess before authentication, media processing and deployment.

## Security principles

- Deny by default; enforce RBAC and ownership checks on the server.
- Use PDO prepared statements for database access.
- Use password_hash/password_verify with Argon2id when supported, otherwise PHP's secure default algorithm.
- Use secure, HttpOnly, SameSite cookies; enable Secure in HTTPS production.
- Add CSRF protection to state-changing requests.
- Keep credentials in environment configuration, never in Git.
- Add rate limiting, MFA for Admin, audit trails and security tests before production use.
- Do not expose PHP error details to visitors in production.

## UI principles

- Palette: black `#090909`, ivory `#F5F1E8`, gold `#D4A64F`.
- Premium editorial typography, disciplined spacing, refined borders and realistic surface treatment.
- Motion must support hierarchy and feedback, not distract.
- Respect `prefers-reduced-motion`, keyboard access and visible focus.
- English, French and Arabic are required; Arabic uses RTL direction and mirrored layout where appropriate.
- Do not invent shop prices, schedules, staff identities or contact details.

## Current implementation boundary

The first delivery is the public-facing visual foundation and responsive interaction layer. Booking, authentication, database persistence, Admin management, Community publishing, media uploads and notifications remain subsequent implementation phases. The booking CTA is intentionally an enquiry link until business details and the transactional booking service are implemented.
