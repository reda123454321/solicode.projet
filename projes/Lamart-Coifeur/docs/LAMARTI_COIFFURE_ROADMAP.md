# LAMARTI COIFFURE --- Project Roadmap

**Document:** Project execution roadmap\
**Status:** Phase 2 public frontend foundation in progress (START received 2026-12-01)\
**Version:** 1.0\
**Date:** 2026-12-01

------------------------------------------------------------------------

## 1. Project mission

Build LAMARTI COIFFURE as a polished, premium, responsive barbershop
platform that combines online appointment booking, barber and service
management, customer accounts, a full community, and media publishing.

The product must prioritize:

-   Security and correct authorization.
-   Fast, reliable performance under realistic concurrent usage.
-   A refined, realistic luxury visual identity.
-   Maintainable, documented, testable code.
-   Accessibility, multilingual support, and responsive behavior.
-   A stable architecture that can scale without unnecessary complexity.

**Important:** The owner explicitly authorized implementation with **START** on 2026-12-01. Continue in small, verifiable phases.

------------------------------------------------------------------------

## 2. Approved product decisions

  -----------------------------------------------------------------------
  Area                                Approved decision
  ----------------------------------- -----------------------------------
  User roles                          Client, Barber, Admin

  Admin accounts                      Multiple independent Admin accounts
                                      are supported

  Barber management                   Admin manages Barbers; no separate
                                      Barber dashboard

  Community                           Full community feature set

  Media types                         Photos, Before/After, Tutorials,
                                      Videos

  Booking                             Full online appointment booking

  Payment                             Cash at the shop only; no online
                                      payment

  Notifications                       Email, In-App, SMS

  Loyalty/rewards                     Not included

  Languages                           English, French, Arabic

  Navigation                          Three-line hamburger menu

  Back navigation                     Button labeled "Back" with a
                                      left-pointing arrow

  Main colors                         Black `#090909`, Ivory `#F5F1E8`,
                                      Gold `#D4A64F`

  Gold usage                          Reserved primarily for buttons and
                                      interactive accents

  Visual direction                    Premium, realistic, polished luxury
                                      design; professional 3D effects and
                                      purposeful animations
  -----------------------------------------------------------------------

------------------------------------------------------------------------

## 3. Delivery phases

### Phase 0 --- Repository and environment discovery

**Completed for the initial implementation slice after START was received.**

1.  Inspect the existing repository before changing anything.
2.  Identify the current framework, language, package manager, build
    system, and project structure.
3.  Inspect existing application routes, components, styles, assets, and
    configuration.
4.  Identify the current backend, database, authentication approach,
    storage, hosting assumptions, and integrations.
5.  Review existing code for reusable functionality and technical debt.
6.  Run the existing project and baseline tests where possible.
7.  Record findings, risks, dependencies, and recommended implementation
    sequence.
8.  Do not overwrite or remove existing work without understanding its
    purpose.

**Exit criteria:** A repository assessment is written, the existing app
can be run or its blockers are documented, and the implementation plan
matches the actual stack.

### Phase 1 --- Technical architecture and detailed specification

1.  Confirm the architecture based on repository findings and deployment
    constraints.
2.  Confirm the frontend, backend, database, object storage, CDN, cache,
    job queue, and hosting choices.
3.  Design the data model and relationships.
4.  Define API boundaries and validation rules.
5.  Define authentication, session management, role permissions, and
    admin MFA.
6.  Define booking availability and concurrency rules.
7.  Define notification delivery and retry behavior.
8.  Define media upload, processing, storage, and delivery.
9.  Define localization and Arabic RTL behavior.
10. Record architecture decisions and trade-offs.

**Exit criteria:** Architecture, data model, access matrix, booking
rules, integration boundaries, and deployment assumptions are documented
and approved.

### Phase 2 --- Foundation and design system

1.  Establish project conventions, environment configuration, and
    secrets handling.
2.  Set up reusable layout, typography, spacing, and color tokens.
3.  Implement responsive navigation and the three-line hamburger menu.
4.  Implement the "Back" button with a left arrow and correct navigation
    history behavior.
5.  Build reusable buttons, forms, cards, dialogs, loading states, empty
    states, and error states.
6.  Implement English, French, and Arabic language infrastructure.
7.  Ensure Arabic pages use correct RTL layout and direction-aware icons
    and spacing.
8.  Establish accessibility and motion-reduction behavior.

**Exit criteria:** Shared UI foundation is consistent, responsive,
accessible, and supports all three languages.

### Phase 3 --- Authentication, authorization, and account security

1.  Implement secure registration and login flows as required by the
    approved account model.
2.  Hash passwords with Argon2id or an equally appropriate modern
    password-hashing configuration.
3.  Implement secure sessions or tokens appropriate to the architecture.
4.  Enforce authorization on the server for every protected operation.
5.  Implement role-based access control for Client, Barber, and Admin.
6.  Support multiple independent Admin accounts.
7.  Add multi-factor authentication for Admin accounts.
8.  Implement password reset and email verification where appropriate.
9.  Add rate limiting and abuse protections.
10. Add security audit events for sensitive administrative actions.
11. Test privilege escalation, unauthorized object access, and session
    lifecycle.

**Exit criteria:** No protected action relies only on frontend
visibility; server-side authorization tests pass.

### Phase 4 --- Core business data and Admin management

1.  Implement service catalog management.
2.  Store service name, description, duration, price, status, and
    relevant media.
3.  Implement Barber profiles and management by Admin.
4.  Define Barber working hours, breaks, days off, and availability.
5.  Implement Client account and profile management.
6.  Implement Admin management with multiple accounts and controlled
    permissions.
7.  Define audit history for important changes.
8.  Implement safe data validation and database constraints.

**Exit criteria:** Admin can manage core business data; role permissions
and data integrity are verified.

### Phase 5 --- Appointment booking and cash-at-shop payment

1.  Build the complete online booking flow.
2.  Let a Client select a service, Barber where applicable, date, and
    available time.
3.  Calculate availability using service duration, Barber working hours,
    breaks, days off, and existing appointments.
4.  Prevent overlapping appointments and double booking using
    server-side validation and database-level concurrency protection.
5.  Define appointment statuses: Pending, Confirmed, Completed,
    Cancelled, and No-show.
6.  Allow permitted appointment cancellation and rescheduling.
7.  Give Admin tools to view and manage appointments.
8.  Record payment method as cash at the shop only.
9.  Do not implement online payment gateways, online checkout, or card
    collection.
10. Define cancellation deadlines, booking limits, buffers, and no-show
    policy during detailed business-rule confirmation.

**Exit criteria:** Concurrent booking tests cannot create conflicting
appointments; cash-only policy is enforced throughout the product.

### Phase 6 --- Notifications

1.  Implement Email notifications.
2.  Implement In-App notifications.
3.  Implement SMS notifications.
4.  Trigger notifications for relevant booking creation, confirmation,
    changes, cancellation, and reminders.
5.  Use background jobs so delivery does not block normal user requests.
6.  Add retry policies, delivery status tracking, and failure logging.
7.  Prevent duplicate notifications with idempotency/deduplication.
8.  Respect user notification preferences and applicable consent
    requirements.
9.  Keep provider credentials in server-side secrets.

**Exit criteria:** Notification events are reliable, deduplicated,
observable, and do not slow down booking requests.

### Phase 7 --- Community and media

1.  Implement community posts and relevant interactions.
2.  Support photos, Before/After content, tutorials, and videos.
3.  Add appropriate comments, reactions, and sharing if included in the
    approved detailed community scope.
4.  Add reporting, moderation, and Admin content-management tools.
5.  Validate uploads by file signature and permitted MIME type.
6.  Enforce file size, dimensions, and duration limits.
7.  Generate safe, unique storage object names.
8.  Store media files in object storage, not as large binary blobs in
    the relational database.
9.  Store media metadata and storage references in the database.
10. Process images and videos asynchronously.
11. Generate thumbnails and responsive image variants.
12. Deliver public media through a CDN where appropriate; protect
    private media with authorization and short-lived signed URLs.
13. Use lazy loading and load media when it approaches the viewport.
14. Use modern image formats such as AVIF/WebP where browser support and
    quality justify them.
15. Use adaptive bitrate streaming for video where the selected video
    infrastructure supports it.

**Exit criteria:** Uploads are validated, media is optimized, access
rules are enforced, and long-running processing does not block user
requests.

### Phase 8 --- Search, customer experience, and supporting pages

1.  Add search and filtering where useful.
2.  Add customer appointment history.
3.  Add Barber and service profile/portfolio views.
4.  Add contact information and shop location details.
5.  Add reviews and ratings only with verified eligibility rules if
    approved in the final scope.
6.  Add Privacy Policy, Terms, and cookie controls where legally and
    technically applicable.
7.  Add useful empty, loading, offline, and error states.
8.  Add SEO metadata and share previews for public pages.

### Phase 9 --- Performance, reliability, and scalability

1.  Use database connection pooling.
2.  Add indexes based on actual query patterns and query plans.
3.  Avoid N+1 queries and unnecessary repeated requests.
4.  Use pagination or cursor-based loading for large lists.
5.  Cache appropriate read-heavy data; use Redis only if justified by
    the selected architecture and workload.
6.  Invalidate or update caches safely when data changes.
7.  Compress API responses where appropriate.
8.  Split frontend bundles and load code/routes on demand.
9.  Debounce search and avoid excessive client-side work.
10. Use a CDN for static assets and media.
11. Use background jobs for image/video processing and notifications.
12. Monitor database pool saturation, slow queries, queue delays, API
    latency, and errors.
13. Test performance with representative data and realistic traffic.

**Important:** "Zero lag" cannot be guaranteed. The engineering goal is
to minimize latency, avoid avoidable bottlenecks, and define measurable
service targets.

### Phase 10 --- Security verification and quality assurance

1.  Run automated unit, integration, and end-to-end tests.
2.  Test authentication, authorization, and account recovery.
3.  Test input validation, XSS, CSRF where relevant, SQL injection
    protections, and access control.
4.  Test upload restrictions and private media access.
5.  Test rate limits and abuse scenarios.
6.  Test booking concurrency and notification deduplication.
7.  Run dependency and secret scanning.
8.  Perform load and stress testing.
9.  Verify backups and perform a restore drill.
10. Check accessibility, keyboard navigation, contrast, and reduced
    motion.
11. Test English, French, Arabic, and RTL layouts.
12. Test responsive behavior on mobile, tablet, and desktop.
13. Fix critical and high-severity defects before release.

### Phase 11 --- Deployment and handover

1.  Prepare production environment and secrets.
2.  Configure HTTPS, secure headers, backups, monitoring, and alerting.
3.  Configure database migrations and rollback/recovery procedures.
4.  Configure object storage, CDN, and notification providers.
5.  Deploy to staging and complete acceptance tests.
6.  Deploy production only after explicit release approval.
7.  Provide setup, deployment, maintenance, and recovery documentation.
8.  Provide a summary of implemented features, known limitations, and
    operational responsibilities.

------------------------------------------------------------------------

## 4. Quality targets

Targets are goals to validate in a representative production-like
environment, not unconditional guarantees.

  Metric                                         Target
  --------------------------------- -------------------
  Lighthouse Performance                            90+
  Lighthouse Accessibility                          95+
  Lighthouse Best Practices                         95+
  Lighthouse SEO                                    95+
  Largest Contentful Paint (LCP)      under 2.5 seconds
  Interaction to Next Paint (INP)          under 200 ms
  Cumulative Layout Shift (CLS)               under 0.1

Measure on representative pages and devices. Record test conditions and
investigate regressions rather than optimizing only for a single
Lighthouse run.

------------------------------------------------------------------------

## 5. Technical guardrails

-   Inspect the existing repository before choosing or replacing
    technologies.
-   Prefer the simplest architecture that satisfies security,
    reliability, and scale requirements.
-   Never put secrets or privileged credentials in frontend code.
-   Never trust role, price, availability, or ownership values supplied
    by the client.
-   Enforce permissions and business rules on the server.
-   Use database constraints and transactions for critical data
    integrity.
-   Never fetch all media or all records when a paginated/viewport-based
    request is sufficient.
-   Do not store large image/video binaries directly in the application
    database.
-   Do not add online payments.
-   Do not add a loyalty/rewards program.
-   Do not create a separate Barber dashboard.
-   Do not claim absolute zero lag or absolute security.
-   Document non-obvious code and important decisions.
-   Add tests with each meaningful feature; do not postpone all testing
    to the end.
-   Preserve existing working functionality unless a change is justified
    and reviewed.

------------------------------------------------------------------------

## 6. Open decisions to settle during detailed planning

These items are not silently assumed to be finalized:

1.  Exact technology stack and versions, based on repository inspection.
2.  Hosting provider, deployment topology, and expected traffic.
3.  Database engine and migration strategy.
4.  Object storage and CDN provider.
5.  Cache and job queue technology, if needed.
6.  SMS and email providers, cost limits, and delivery regions.
7.  Shop address, timezone, business hours, holidays, and closure rules.
8.  Service catalog, prices, durations, and booking buffers.
9.  Barber schedules, breaks, leave, and appointment capacity.
10. Cancellation/rescheduling deadline and no-show policy.
11. Whether bookings require manual Admin confirmation or are confirmed
    automatically.
12. Community interaction details, moderation policy, and visibility
    rules.
13. Review/rating policy and eligibility.
14. Data retention, privacy, and account deletion rules.
15. Notification preferences and SMS consent.
16. Backup retention, recovery objectives, and operational budget.
17. Exact admin permission levels and MFA recovery process.

------------------------------------------------------------------------

## 7. Definition of done

A feature is not complete merely because its screen exists. It is
complete when:

-   Its user flow works end to end.
-   Server-side validation and authorization are in place.
-   Data is persisted correctly and safely.
-   Loading, empty, error, and success states are handled.
-   It works in English, French, and Arabic where applicable.
-   It is responsive and accessible.
-   Tests cover important success and failure cases.
-   Logs and monitoring make failures diagnosable.
-   Documentation is updated.
-   No critical security or data-integrity issue remains.

------------------------------------------------------------------------

## 8. Project start protocol

When the owner sends **START**:

1.  Confirm the start instruction.
2.  Inspect the existing repository and current files before editing.
3.  Report the actual stack, current state, and risks.
4.  Reconcile the roadmap with the repository.
5.  Identify any unresolved decisions that block safe implementation.
6.  Begin implementation in small, testable phases.
7.  Do not rebuild blindly or discard existing work.
8.  Keep the owner informed with concise progress, tests, blockers, and
    completed deliverables.

**Current checkpoint:** Phase 2 public frontend foundation created on branch `feature/lamarti-foundation`; see `PROJECT_STATUS.md`.

---

## 9. Expanded planning decisions and scope register (2026-12-01)

This section captures the detailed decisions discussed with the owner and distinguishes confirmed requirements from proposed items.

### 9.1 Owner-confirmed decisions

- Product/brand: **LAMARTI COIFFURE**.
- Intended domain name supplied by owner: `Lamart-Coifeur.Com` (registration/DNS not verified).
- Roles: **Client, Barber, Admin**.
- Multiple independent Admin accounts are allowed.
- No separate Barber dashboard; Admin manages Barbers.
- Full online appointment booking.
- Payment is cash at the shop only; no online payment or card collection.
- Notifications: **Email, In-App, SMS**.
- No loyalty/rewards system.
- Full Community selected.
- Media categories: **Photos, Before/After, Tutorials, Videos**.
- Languages: **English, French, Arabic**.
- Three-line hamburger menu opens on click.
- A **Back** button with a left-pointing arrow is required.
- Palette: Black `#090909`, Ivory `#F5F1E8`, Gold `#D4A64F`.
- Visual style: premium, realistic, refined luxury; professional 3D effects and purposeful animations; gold used selectively for buttons and interactive accents.
- Owner wants the build divided into manageable parts and resumed from the last verified checkpoint after interruptions, without rebuilding or losing progress.

### 9.2 Full Community baseline

Plan Community as a full platform feature, including posts, comments, likes/reactions, sharing, photo/video posts, reporting, Admin moderation/removal, and abuse/spam protection. Do not assume direct messages, stories, live streaming, or follower graphs are included unless separately approved.

### 9.3 Candidate public page inventory discussed

Keep these pages in the project plan: Home; Services/Pricing; Barbers; Booking; Community; Media Gallery; Tutorials; About; Contact; Client account/dashboard; Admin dashboard. This is the proposed sitemap discussed during planning; exact navigation labels, grouping, and every page's final content still require detailed UX review.

### 9.4 Candidate Admin dashboard modules discussed

Plan the Admin dashboard around these candidate sections:
- Overview / statistics.
- Clients.
- Barbers and schedules.
- Admin accounts and permissions.
- Appointments.
- Services and pricing.
- Community moderation.
- Media management.
- Reviews/ratings (only if separately approved).
- Security logs / audit history.
- Website settings.

The dashboard is central because Barbers have no separate dashboard. Multiple Admin accounts are supported, but the permission matrix and which Admin may create/manage other Admins remain open. No public Admin self-registration.

### 9.5 Account model questions still open

- Client open registration vs invitation/verification.
- Whether Barbers need login accounts at all; Barber role remains in the approved role model, but no Barber dashboard is allowed.
- Whether Admin creates all Barber profiles.
- Secure bootstrap of the first Admin.
- Admin permission tiers and account lifecycle.

### 9.6 Logo / brand asset

The owner supplied a logo image: black textured background, metallic gold crown and scissors, LAMARTI COIFFURE wordmark, tagline **“Style · Élégance · Confiance”**, and barber portrait/illustration. Use it as the primary visual reference without changing the brand mark. The image itself has not yet been uploaded into `assets/`.

### 9.7 Proposed features — not confirmed

Reviews/ratings, favorites, following Barbers, advanced search/filtering, offers/discounts, advanced customer analytics, shop map integration, and social features beyond the Full Community baseline are not individually approved. Keep them as proposals; do not silently implement them.

### 9.8 Business rules and technical choices to resolve

Confirm opening hours, shop timezone and closures; service catalog/prices/durations; Barber schedules; booking confirmation, cancellation, rescheduling, buffer and no-show rules; Barber selection/assignment; Community visibility and moderation; notification providers/templates/cost/consent; registration and Admin permission model; privacy/retention; and infrastructure choices. Choose the technical stack only after inspecting the actual repository.

### 9.9 Continuity protocol

Build in small parts, preserve existing work, and record the last verified checkpoint, completed work, tests, blockers, and next task. If interrupted by usage limits, resume from that checkpoint rather than starting over.

**Implementation remains blocked until the owner explicitly says START.** On START, inspect the repository and existing code before modifying anything.
