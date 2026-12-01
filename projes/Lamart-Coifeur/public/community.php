<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/app/bootstrap.php';

use Lamarti\Security\Auth;
use Lamarti\Security\Csrf;

$user = Auth::user();
$csrfToken = Csrf::token();
?><!doctype html>
<html lang="en" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Community — LAMARTI COIFFURE</title>
    <link rel="stylesheet" href="assets/css/app.css">
    <script src="assets/js/community.js" defer></script>
</head>
<body class="app-page">
    <main class="app-container">
        <a class="app-brand" href="index.php"><img src="assets/images/lamarti-logo.webp" alt="LAMARTI COIFFURE" width="150"></a>
        <header class="app-page-heading">
            <p class="eyebrow">LAMARTI / COMMUNITY</p>
            <h1>Style is shared. <em>Inspiration travels.</em></h1>
            <p>Discover the work, ideas and people behind the craft.</p>
        </header>

        <?php if ($user && $user['role'] === 'client'): ?>
            <section class="app-card">
                <p class="eyebrow">SHARE WITH THE COMMUNITY</p>
                <form class="app-form" id="community-post-form">
                    <label>Your post<textarea name="body" rows="4" maxlength="5000" required placeholder="Share a thought, a style or an idea…"></textarea></label>
                    <button class="button button-gold" type="submit">Submit for moderation</button>
                </form>
                <p class="form-feedback" id="community-feedback" role="status"></p>
            </section>
        <?php elseif (!$user): ?>
            <section class="app-card">
                <p>Sign in with a Client account to publish, like, comment or report content.</p>
                <a class="button button-gold" href="account.php">Sign in / Create account</a>
            </section>
        <?php endif; ?>

        <section class="community-feed" id="community-feed" aria-live="polite">
            <p>Loading community posts…</p>
        </section>
        <a class="app-back-link" href="index.php">← Back to LAMARTI COIFFURE</a>
    </main>
    <script>window.LAMARTI_CSRF = <?= json_encode($csrfToken, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
    <script>window.LAMARTI_USER_ROLE = <?= json_encode($user['role'] ?? null) ?>;</script>
</body>
</html>
