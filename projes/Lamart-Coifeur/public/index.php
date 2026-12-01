<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

$pageTitle = 'LAMARTI COIFFURE — Style. Élégance. Confiance.';
$pageDescription = 'A considered grooming experience. Discover the craft, meet the barbers and prepare your next visit to LAMARTI COIFFURE.';
?><!doctype html>
<html lang="en" dir="ltr">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="theme-color" content="#f7f3ed">
  <meta name="description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
  <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Noto+Sans+Arabic:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="assets/css/app.css">
  <script>document.documentElement.classList.add('js');</script>
</head>
<body>
  <a class="skip-link" href="#main-content">Skip to content</a>
  <div class="site-shell">
    <div class="announcement"><span class="announcement-dot"></span><span data-i18n="announcement">A better kind of appointment. A sharper kind of confidence.</span></div>
    <header class="site-header" id="top">
      <a class="brand" href="#top" aria-label="LAMARTI COIFFURE home">
        <img class="brand-logo" src="assets/images/lamarti-logo.webp" width="200" height="164" alt="LAMARTI COIFFURE — Style. Élégance. Confiance" loading="eager" decoding="async">
      </a>
      <nav class="desktop-nav" aria-label="Main navigation">
        <a href="#experience" data-i18n="navExperience">The experience</a>
        <a href="#services" data-i18n="navServices">Services</a>
        <a href="#craft" data-i18n="navCraft">Our craft</a>
        <a href="#community" data-i18n="navCommunity">Community</a>
      </nav>
      <div class="header-actions">
        <button class="history-back" id="history-back" type="button" aria-label="Back" disabled><span aria-hidden="true">←</span><span data-i18n="backLabel">Back</span></button>
        <div class="language-switch" aria-label="Choose language">
          <button type="button" data-lang="en" class="is-active" aria-pressed="true">EN</button>
          <button type="button" data-lang="fr" aria-pressed="false">FR</button>
          <button type="button" data-lang="ar" aria-pressed="false">ع</button>
        </div>
        <a class="button button-gold button-small header-book" href="#booking" data-i18n="bookVisit">Book a visit</a>
        <button class="menu-toggle" type="button" aria-label="Open navigation" aria-expanded="false" aria-controls="mobile-menu"><span></span><span></span><span></span></button>
      </div>
    </header>
    <div class="mobile-menu" id="mobile-menu" hidden>
      <a href="#experience" data-i18n="navExperience">The experience</a>
      <a href="#services" data-i18n="navServices">Services</a>
      <a href="#craft" data-i18n="navCraft">Our craft</a>
      <a href="#community" data-i18n="navCommunity">Community</a>
      <a href="#booking" data-i18n="bookVisit">Book a visit</a>
    </div>

    <main id="main-content" tabindex="-1">
      <section class="hero section-wrap" id="experience">
        <div class="hero-copy reveal">
          <p class="eyebrow"><span class="eyebrow-line"></span><span data-i18n="heroEyebrow">THE ART OF THE DETAILS</span></p>
          <h1 data-i18n="heroTitle">Not just a cut.<br><em>A signature.</em></h1>
          <p class="hero-lead" data-i18n="heroLead">A refined barbershop experience built around precision, character and the confidence that stays with you.</p>
          <div class="hero-actions">
            <a class="button button-gold" href="#booking"><span data-i18n="heroCta">Reserve your chair</span><span aria-hidden="true">↗</span></a>
            <a class="text-link" href="#services"><span data-i18n="exploreServices">Explore services</span><span aria-hidden="true">↓</span></a>
          </div>
          <div class="hero-proof">
            <span class="proof-rule"></span>
            <p data-i18n="heroProof">Thoughtful service. Timeless style. Your moment.</p>
          </div>
        </div>
        <div class="hero-art reveal" data-tilt aria-label="Abstract sculptural gold barber emblem">
          <div class="art-orbit orbit-one"></div><div class="art-orbit orbit-two"></div>
          <div class="art-halo"></div>
          <div class="art-disc">
            <div class="disc-grain"></div>
            <div class="razor razor-one"></div><div class="razor razor-two"></div>
            <div class="art-crown">♛</div>
            <div class="art-monogram">L<span>.</span></div>
            <div class="art-caption">STYLE · ÉLÉGANCE · CONFIANCE</div>
          </div>
          <div class="floating-note note-top"><span>01</span><small>PRECISION<br>IN EVERY LINE</small></div>
          <div class="floating-note note-bottom"><span class="note-star">✳</span><small>MADE FOR<br>YOUR PRESENCE</small></div>
          <div class="art-shadow"></div>
        </div>
        <div class="hero-index"><span>01</span><span class="index-line"></span><span>04</span></div>
      </section>

      <section class="marquee" aria-label="Brand promise"><div class="marquee-track"><span>STYLE WITH INTENTION</span><i>✳</i><span>CRAFT WITH CHARACTER</span><i>✳</i><span>CONFIDENCE IN EVERY DETAIL</span><i>✳</i><span>STYLE WITH INTENTION</span><i>✳</i><span>CRAFT WITH CHARACTER</span><i>✳</i><span>CONFIDENCE IN EVERY DETAIL</span><i>✳</i></div></section>

      <section class="intro section-wrap section-pad">
        <div class="section-kicker reveal"><span>01 / <span data-i18n="sectionExperience">THE EXPERIENCE</span></span><span class="kicker-line"></span></div>
        <div class="intro-grid">
          <h2 class="section-title reveal" data-i18n="introTitle">Your time.<br><em>Your ritual.</em></h2>
          <div class="intro-copy reveal"><p data-i18n="introText">The best details are never rushed. From the first consultation to the final finish, every visit is considered, personal and shaped around you.</p><a href="#craft" class="underlined-link"><span data-i18n="discoverApproach">Discover our approach</span><b>↗</b></a></div>
        </div>
        <div class="values-grid">
          <article class="value-card reveal"><span class="value-number">01</span><div class="value-icon">✳</div><h3 data-i18n="valueOneTitle">Precision</h3><p data-i18n="valueOneText">Clean lines, considered technique and attention to the smallest detail.</p></article>
          <article class="value-card reveal"><span class="value-number">02</span><div class="value-icon">◈</div><h3 data-i18n="valueTwoTitle">Personal style</h3><p data-i18n="valueTwoText">A look that works with your features, your rhythm and your character.</p></article>
          <article class="value-card reveal"><span class="value-number">03</span><div class="value-icon">⌁</div><h3 data-i18n="valueThreeTitle">A moment to reset</h3><p data-i18n="valueThreeText">A welcoming space where the experience matters as much as the result.</p></article>
        </div>
      </section>

      <section class="services-section section-pad" id="services">
        <div class="section-wrap">
          <div class="section-kicker reveal"><span>02 / <span data-i18n="sectionServices">THE MENU</span></span><span class="kicker-line"></span><span data-i18n="menuNote">A considered selection</span></div>
          <div class="services-heading"><h2 class="section-title reveal" data-i18n="servicesTitle">The right cut.<br><em>The right feeling.</em></h2><p class="section-side-copy reveal" data-i18n="servicesLead">Every service begins with a conversation. We take the time to understand the finish you have in mind.</p></div>
          <div class="service-list">
            <article class="service-row reveal"><span class="service-no">01</span><div><h3 data-i18n="serviceOne">The signature cut</h3><p data-i18n="serviceOneDesc">A tailored haircut, finished with care.</p></div><span class="service-arrow">↗</span></article>
            <article class="service-row reveal"><span class="service-no">02</span><div><h3 data-i18n="serviceTwo">Beard shaping</h3><p data-i18n="serviceTwoDesc">Defined contours and a finish that feels like you.</p></div><span class="service-arrow">↗</span></article>
            <article class="service-row reveal"><span class="service-no">03</span><div><h3 data-i18n="serviceThree">The complete ritual</h3><p data-i18n="serviceThreeDesc">A considered combination of cut and beard care.</p></div><span class="service-arrow">↗</span></article>
          </div>
          <p class="catalog-note" data-i18n="catalogNote">Service names, durations and prices will be confirmed with the shop before bookings go live.</p>
        </div>
      </section>

      <section class="craft-section section-pad" id="craft">
        <div class="section-wrap craft-grid">
          <div class="craft-visual reveal"><div class="craft-frame"><div class="craft-frame-inner"><span class="craft-big-letter">L</span><span class="craft-stamp">THE<br>CRAFT<br>MATTERS</span><span class="craft-bottomline">LAMARTI / COIFFURE</span></div></div><span class="craft-side-label">EST. WITH INTENTION</span></div>
          <div class="craft-copy reveal"><div class="section-kicker"><span>03 / <span data-i18n="sectionCraft">OUR CRAFT</span></span><span class="kicker-line"></span></div><p class="eyebrow" data-i18n="craftEyebrow">A PERSONAL STANDARD</p><h2 class="section-title" data-i18n="craftTitle">Good style is<br><em>never accidental.</em></h2><p data-i18n="craftText">It is the balance between skill and instinct. We believe a great barber understands the shape, listens before the first cut and cares about how you feel when you leave.</p><a class="button button-outline" href="#booking"><span data-i18n="meetUs">Make it yours</span><span>↗</span></a></div>
        </div>
      </section>

      <section class="community-section section-pad" id="community">
        <div class="section-wrap">
          <div class="section-kicker reveal"><span>04 / <span data-i18n="sectionCommunity">THE COMMUNITY</span></span><span class="kicker-line"></span><span data-i18n="communityTag">More than a fresh cut</span></div>
          <div class="community-head"><h2 class="section-title reveal" data-i18n="communityTitle">Style is shared.<br><em>Inspiration travels.</em></h2><p class="section-side-copy reveal" data-i18n="communityLead">A place for the looks, the process and the people behind the craft. The community space is being prepared.</p></div>
          <div class="community-cards">
            <article class="community-card community-card-large reveal"><span class="community-card-label">01 / STORIES</span><div class="community-symbol">✳</div><h3 data-i18n="communityCardOne">The people.<br>The personality.</h3><span class="community-card-foot">LAMARTI COMMUNITY</span></article>
            <article class="community-card community-card-small reveal"><span class="community-card-label">02 / THE PROCESS</span><div class="community-symbol">◈</div><h3 data-i18n="communityCardTwo">Before.<br>After. Always you.</h3><span class="community-card-foot">CRAFT IN FOCUS</span></article>
            <article class="community-card community-card-small community-card-accent reveal"><span class="community-card-label">03 / LEARN</span><div class="community-symbol">⌁</div><h3 data-i18n="communityCardThree">Ideas worth<br>passing on.</h3><span class="community-card-foot">TUTORIALS & FILMS</span></article>
          </div>
        </div>
      </section>

      <section class="booking-section section-pad" id="booking">
        <div class="section-wrap booking-panel reveal">
          <div><p class="eyebrow"><span class="eyebrow-line"></span><span data-i18n="bookingEyebrow">YOUR NEXT VISIT STARTS HERE</span></p><h2 class="section-title" data-i18n="bookingTitle">Make time for<br><em>yourself.</em></h2><p data-i18n="bookingText">Online appointment booking is part of the experience we're building. The booking service will open once the shop schedule and service details are confirmed.</p></div>
          <div class="booking-action"><span class="booking-mark">L.</span><span class="booking-status"><i></i><span data-i18n="bookingStatus">BOOKING EXPERIENCE IN PREPARATION</span></span><a class="button button-gold" href="mailto:?subject=Appointment%20enquiry"><span data-i18n="contactForVisit">Enquire about a visit</span><span>↗</span></a><small data-i18n="bookingFootnote">No online payment. Payment is made in cash at the shop.</small></div>
        </div>
      </section>
    </main>

    <footer class="site-footer">
      <div class="section-wrap footer-top"><a class="brand footer-brand" href="#top"><img class="brand-logo" src="assets/images/lamarti-logo.webp" width="200" height="164" alt="LAMARTI COIFFURE" loading="lazy" decoding="async"></a><p data-i18n="footerTagline">Style. Élégance. Confiance.</p><a class="back-top" href="#top"><span data-i18n="backTop">Back to top</span> ↑</a></div>
      <div class="section-wrap footer-bottom"><span>© <?= date('Y') ?> LAMARTI COIFFURE</span><span data-i18n="footerNote">Made with care. Worn with confidence.</span><span>CASABLANCA · MOROCCO</span></div>
    </footer>
  </div>
  <script src="assets/js/app.js" defer></script>
</body>
</html>
