# QA checklist — initial foundation

**Branch:** `feature/lamarti-foundation`
**Date:** 2026-12-01

## Static checks completed

- [x] JavaScript parses successfully.
- [x] All 55 unique `data-i18n` keys used by the page exist in the translation resources.
- [x] All 17 in-page anchor links point to an element ID that exists.
- [x] CSS braces are balanced.
- [x] Responsive breakpoints are present.
- [x] Reduced-motion support is present in CSS and JavaScript.
- [x] Arabic language selection sets document direction to RTL.
- [x] Mobile hamburger exposes and updates `aria-expanded`.
- [x] Back control follows browser history and is disabled when no prior history entry exists.
- [x] Skip-to-content link and visible keyboard focus styles are present.
- [x] Ambient 3D orbit/halo and marquee animations are disabled for reduced-motion users.
- [x] Supplied logo asset is committed and used in header/footer.
- [x] Database schema contains a cash-at-shop payment method and no card/payment-token fields.

## Not yet verified in a real runtime

- [ ] PHP lint and Apache/XAMPP runtime.
- [ ] Browser rendering on desktop, tablet and mobile.
- [ ] Actual font loading when offline / online.
- [ ] MySQL/MariaDB import against the owner's installed database version.
- [ ] Keyboard and screen-reader walkthrough.
- [ ] Lighthouse and performance measurements.

The execution environment could access GitHub source files but could not clone the repository because DNS/network access to GitHub was unavailable. Therefore no claim is made that PHP, Apache, or the database has been run. Use the local setup instructions to perform these runtime checks.
