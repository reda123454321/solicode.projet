<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use Lamarti\Security\Auth;
use Lamarti\Security\Csrf;

$admin = Auth::user();

if (!$admin || $admin['role'] !== 'admin') {
    header('Location: account.php');
    exit;
}

$csrfToken = Csrf::token();
?><!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#29231d">
    <title>Admin workspace — LAMARTI COIFFURE</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/admin.js" defer></script>
</head>
<body class="app-page admin-page">
    <main class="app-container app-container-wide">
        <header class="admin-topbar">
            <a class="app-brand" href="index.php"><img src="assets/images/lamarti-logo.webp" alt="LAMARTI COIFFURE" width="132"></a>
            <div><p class="eyebrow">ADMIN WORKSPACE</p><strong><?= htmlspecialchars($admin['full_name'], ENT_QUOTES, 'UTF-8') ?></strong></div>
            <button class="button button-outline" id="logout-button" type="button">Sign out</button>
        </header>
        <header class="app-page-heading">
            <p class="eyebrow">LAMARTI / OPERATIONS</p>
            <h1>Good work starts <em>behind the chair.</em></h1>
            <p>Manage appointments, services and Barber profiles. Barber accounts do not have a separate dashboard.</p>
        </header>
        <section class="admin-stats" id="admin-stats" aria-live="polite">
            <article class="app-card"><span>Clients</span><strong>—</strong></article>
            <article class="app-card"><span>Active Barbers</span><strong>—</strong></article>
            <article class="app-card"><span>Active services</span><strong>—</strong></article>
            <article class="app-card"><span>Pending appointments</span><strong>—</strong></article>
        </section>
        <section class="app-card">
            <div class="app-section-heading"><div><p class="eyebrow">SCHEDULE</p><h2>Appointments</h2></div></div>
            <div class="table-scroll"><table class="admin-table"><thead><tr><th>Client</th><th>Service</th><th>Barber</th><th>Date</th><th>Status</th><th>Action</th></tr></thead><tbody id="admin-appointments"><tr><td colspan="6">Loading appointments…</td></tr></tbody></table></div>
        </section>
        <div class="admin-grid">
            <section class="app-card">
                <p class="eyebrow">SERVICE CATALOG</p><h2>Add a service</h2>
                <form class="app-form" id="service-form">
                    <label>Slug<input name="slug" pattern="[a-z0-9-]{2,100}" required></label>
                    <label>Name (English)<input name="name_en" required maxlength="160"></label>
                    <label>Name (French)<input name="name_fr" maxlength="160"></label>
                    <label>Name (Arabic)<input name="name_ar" maxlength="160"></label>
                    <label>Price (MAD)<input name="price" type="number" min="0" step="0.01"></label>
                    <label>Duration (minutes)<input name="duration_minutes" type="number" min="1" max="600" required></label>
                    <label>Buffer (minutes)<input name="buffer_minutes" type="number" min="0" max="120" value="0"></label>
                    <label class="checkbox-label"><input name="is_active" type="checkbox" value="1"> Publish service</label>
                    <button class="button button-gold" type="submit">Save service</button>
                </form>
                <p class="form-feedback" id="service-feedback" role="status"></p>
            </section>
            <section class="app-card">
                <p class="eyebrow">TEAM</p><h2>Add a Barber</h2>
                <form class="app-form" id="barber-form">
                    <label>Display name<input name="display_name" required maxlength="160"></label>
                    <label>Biography<textarea name="biography" rows="4"></textarea></label>
                    <label class="checkbox-label"><input name="is_active" type="checkbox" value="1" checked> Active profile</label>
                    <button class="button button-gold" type="submit">Save Barber</button>
                </form>
                <p class="form-feedback" id="barber-feedback" role="status"></p>
                <hr class="app-divider">
                <p class="eyebrow">WORKING HOURS</p>
                <form class="app-form" id="availability-form">
                    <label>Barber profile ID<input name="barber_id" type="number" min="1" required></label>
                    <label>Weekday<select name="weekday" required><option value="1">Monday</option><option value="2">Tuesday</option><option value="3">Wednesday</option><option value="4">Thursday</option><option value="5">Friday</option><option value="6">Saturday</option><option value="7">Sunday</option></select></label>
                    <label>Starts at<input name="starts_at" type="time" required></label>
                    <label>Ends at<input name="ends_at" type="time" required></label>
                    <button class="button button-gold" type="submit">Add working hours</button>
                </form>
                <p class="form-feedback" id="availability-feedback" role="status"></p>
                <hr class="app-divider">
                <p class="eyebrow">TIME OFF</p>
                <form class="app-form" id="timeoff-form">
                    <label>Barber profile ID<input name="barber_id" type="number" min="1" required></label>
                    <label>Starts at<input name="starts_at" type="datetime-local" required></label>
                    <label>Ends at<input name="ends_at" type="datetime-local" required></label>
                    <label>Reason (optional)<input name="reason" maxlength="255"></label>
                    <button class="button button-gold" type="submit">Save time off</button>
                </form>
                <p class="form-feedback" id="timeoff-feedback" role="status"></p>
            </section>
        </div>
        <section class="app-card" id="admin-access-panel">
            <p class="eyebrow">SECURITY / ADMIN ACCESS</p>
            <h2>Admin permissions</h2>
            <form class="app-form" id="admin-permissions-form">
                <label>Admin account<select name="admin_id" id="admin-user-select" required><option value="">Loading Admin accounts…</option></select></label>
                <div class="permission-grid">
                    <label class="checkbox-label"><input type="checkbox" name="permissions" value="dashboard.view"> Dashboard view</label>
                    <label class="checkbox-label"><input type="checkbox" name="permissions" value="appointments.view"> Appointments view</label>
                    <label class="checkbox-label"><input type="checkbox" name="permissions" value="appointments.manage"> Manage appointments</label>
                    <label class="checkbox-label"><input type="checkbox" name="permissions" value="services.manage"> Manage services</label>
                    <label class="checkbox-label"><input type="checkbox" name="permissions" value="barbers.manage"> Manage Barbers</label>
                    <label class="checkbox-label"><input type="checkbox" name="permissions" value="community.moderate"> Moderate Community</label>
                    <label class="checkbox-label"><input type="checkbox" name="permissions" value="media.manage"> Manage media</label>
                </div>
                <button class="button button-gold" type="submit">Save permissions</button>
            </form>
            <p class="form-feedback" id="admin-permissions-feedback" role="status"></p>
        </section>
        <section class="app-card">
            <p class="eyebrow">MEDIA LIBRARY</p>
            <h2>Publish media</h2>
            <form class="app-form" id="media-form">
                <label>Media category
                    <select name="category" required>
                        <option value="photo">Photo</option>
                        <option value="before_after">Before / After</option>
                        <option value="tutorial">Tutorial</option>
                        <option value="video">Video</option>
                    </select>
                </label>
                <label>Choose image or video
                    <input name="media_file" type="file" accept="image/jpeg,image/png,image/webp,video/mp4,video/webm" required>
                </label>
                <button class="button button-gold" type="submit">Upload and publish</button>
            </form>
            <p class="form-feedback" id="media-feedback" role="status"></p>
            <div class="admin-media-list" id="admin-media-list"></div>
        </section>
        <section class="app-card">
            <div class="app-section-heading"><div><p class="eyebrow">COMMUNITY</p><h2>Content moderation</h2></div></div>
            <div class="admin-moderation-list" id="admin-community-posts"><p>Loading community submissions…</p></div>
        </section>
        <p class="app-note">Admin MFA enrollment, granular permission management and production notification providers must be configured before launch.</p>
        <a class="app-back-link" href="index.php">← Back to public website</a>
    </main>
    <script>window.LAMARTI_CSRF = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
</body>
</html>
