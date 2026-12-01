<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use Lamarti\Security\Auth;
use Lamarti\Security\Csrf;

$user = Auth::user();
$csrfToken = Csrf::token();
$pageTitle = 'Your account — LAMARTI COIFFURE';
?><!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#f5efe5">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/account.js" defer></script>
</head>
<body class="app-page">
    <main class="app-container">
        <a class="app-brand" href="index.php">
            <img src="assets/images/lamarti-logo.webp" alt="LAMARTI COIFFURE" width="150">
        </a>
        <header class="app-page-heading">
            <p class="eyebrow">LAMARTI COIFFURE</p>
            <h1>Your next visit, <em>beautifully arranged.</em></h1>
            <p>Manage your account and request an appointment. Payment is always made in cash at the shop.</p>
        </header>

        <?php if (!$user): ?>
            <section class="app-card auth-card" id="auth-panel">
                <div class="app-tabs" role="tablist" aria-label="Account access">
                    <button class="app-tab is-active" type="button" data-auth-tab="login">Sign in</button>
                    <button class="app-tab" type="button" data-auth-tab="register">Create account</button>
                </div>
                <form class="app-form" id="login-form">
                    <label>Email address<input name="email" type="email" autocomplete="email" maxlength="190" required></label>
                    <label>Password<input name="password" type="password" autocomplete="current-password" minlength="12" required></label>
                    <label>Admin verification code (Admin accounts only)<input name="mfa_code" type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"></label>
                    <button class="button button-gold" type="submit">Sign in</button>
                </form>
                <form class="app-form" id="register-form" hidden>
                    <label>Full name<input name="full_name" type="text" autocomplete="name" minlength="2" maxlength="160" required></label>
                    <label>Email address<input name="email" type="email" autocomplete="email" maxlength="190" required></label>
                    <label>Phone (optional)<input name="phone" type="tel" autocomplete="tel" maxlength="32"></label>
                    <label>Password<input name="password" type="password" autocomplete="new-password" minlength="12" maxlength="200" required></label>
                    <label class="checkbox-label"><input name="sms_consent" type="checkbox" value="1"> I agree to receive appointment updates by SMS (optional).</label>
                    <button class="button button-gold" type="submit">Create my account</button>
                </form>
                <p class="form-feedback" id="auth-feedback" role="status" aria-live="polite"></p>
            </section>
        <?php elseif ($user['role'] === 'admin'): ?>
            <section class="app-card account-welcome">
                <div>
                    <p class="eyebrow">ADMIN ACCOUNT</p>
                    <h2><?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <a class="button button-gold" href="admin.php">Open Admin workspace</a>
            </section>
        <?php else: ?>
            <section class="app-card account-welcome">
                <div>
                    <p class="eyebrow">WELCOME BACK</p>
                    <h2><?= htmlspecialchars($user['full_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                    <p><?= htmlspecialchars($user['email'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
                <button class="button button-outline" id="logout-button" type="button">Sign out</button>
            </section>
            <section class="app-card booking-form-card">
                <p class="eyebrow">BOOK ONLINE</p>
                <h2>Reserve your chair.</h2>
                <form class="app-form" id="booking-form">
                    <label>Service<select name="service_id" id="service-select" required><option value="">Loading services…</option></select></label>
                    <label>Barber<select name="barber_id" id="barber-select" required><option value="">Loading Barbers…</option></select></label>
                    <label>Appointment date<input name="appointment_date" id="appointment-date" type="date" required></label>
                    <label>Available time<select name="appointment_time" id="appointment-time" required><option value="">Choose Barber and service first</option></select></label>
                    <label>Note (optional)<textarea name="client_note" rows="3" maxlength="1000" placeholder="Anything we should know before your visit?"></textarea></label>
                    <button class="button button-gold" type="submit">Request appointment</button>
                </form>
                <p class="form-feedback" id="booking-feedback" role="status" aria-live="polite"></p>
                <p class="app-note">Your request is pending until confirmed by the shop. No online payment is collected.</p>
            </section>
            <section class="app-card">
                <div class="app-section-heading"><div><p class="eyebrow">UPDATES</p><h2>Notifications</h2></div></div>
                <div class="notification-list" id="notification-list"><p>Loading notifications…</p></div>
            </section>
            <section class="app-card">
                <div class="app-section-heading"><div><p class="eyebrow">YOUR VISITS</p><h2>Appointments</h2></div></div>
                <div class="appointment-list" id="appointment-list"><p>Loading your appointments…</p></div>
            </section>
        <?php endif; ?>
        <a class="app-back-link" href="index.php">← Back to LAMARTI COIFFURE</a>
    </main>
    <script>window.LAMARTI_CSRF = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
</body>
</html>
