<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/Security.php';

$page = (string)($_GET['page'] ?? 'home');
$pages = ['home','services','barbers','booking','community','media','about','contact','signin','signup','account','admin'];
if (!in_array($page, $pages, true)) { http_response_code(404); $page = 'home'; }
$user = current_user();
$lang = (string)($_GET['lang'] ?? ($_SESSION['lang'] ?? 'fr'));
if (!in_array($lang, ['en','fr','ar'], true)) $lang = 'fr';
$_SESSION['lang'] = $lang;
$rtl = $lang === 'ar';
$labels = [
'en'=>['home'=>'Home','services'=>'Services','barbers'=>'Barbers','booking'=>'Book now','community'=>'Community','media'=>'Gallery','about'=>'About','contact'=>'Contact','signin'=>'Sign in','signup'=>'Sign up','account'=>'My account','admin'=>'Admin','hero'=>'A cut above the ordinary.','cash'=>'Cash payment at the shop only.'],
'fr'=>['home'=>'Accueil','services'=>'Services','barbers'=>'Barbiers','booking'=>'Rendez-vous','community'=>'Communauté','media'=>'Galerie','about'=>'À propos','contact'=>'Contact','signin'=>'Connexion','signup'=>'Créer un compte','account'=>'Mon compte','admin'=>'Admin','hero'=>'Le style au-delà de l’ordinaire.','cash'=>'Paiement en espèces au salon uniquement.'],
'ar'=>['home'=>'الرئيسية','services'=>'الخدمات','barbers'=>'الحلاقون','booking'=>'احجز موعداً','community'=>'المجتمع','media'=>'المعرض','about'=>'من نحن','contact'=>'اتصل بنا','signin'=>'دخول','signup'=>'إنشاء حساب','account'=>'حسابي','admin'=>'الإدارة','hero'=>'أناقة تتجاوز المألوف.','cash'=>'الأداء نقداً داخل المحل فقط.']
];
$t = $labels[$lang];
$services = $barbers = $posts = $appointments = [];
try {
    if (in_array($page, ['home','services','booking'], true)) $services = db()->query('SELECT * FROM services WHERE is_active=1 ORDER BY id')->fetchAll();
    if (in_array($page, ['barbers','booking'], true)) $barbers = db()->query("SELECT u.id, COALESCE(bp.display_name,u.full_name) AS display_name, bp.bio FROM users u LEFT JOIN barber_profiles bp ON bp.user_id=u.id WHERE u.role='barber' AND u.is_active=1 AND COALESCE(bp.is_bookable,1)=1 ORDER BY display_name")->fetchAll();
    if ($page === 'community') $posts = db()->query("SELECT p.id,p.body,p.created_at,u.full_name FROM community_posts p JOIN users u ON u.id=p.author_user_id WHERE p.status='published' ORDER BY p.created_at DESC LIMIT 30")->fetchAll();
    if ($page === 'admin' && $user && $user['role']==='admin') {
        $services = db()->query('SELECT * FROM services ORDER BY id DESC')->fetchAll();
        $barbers = db()->query("SELECT u.id, u.full_name, u.email, bp.display_name FROM users u LEFT JOIN barber_profiles bp ON bp.user_id=u.id WHERE u.role='barber' ORDER BY u.id DESC")->fetchAll();
        $appointments = db()->query("SELECT a.id,a.starts_at,a.status,c.full_name AS client_name,b.full_name AS barber_name,s.name_fr FROM appointments a JOIN users c ON c.id=a.client_user_id JOIN users b ON b.id=a.barber_user_id JOIN services s ON s.id=a.service_id ORDER BY a.starts_at DESC LIMIT 50")->fetchAll();
        $posts = db()->query("SELECT p.id,p.body,p.status,p.created_at,u.full_name FROM community_posts p JOIN users u ON u.id=p.author_user_id WHERE p.status IN ('pending','published') ORDER BY p.created_at DESC LIMIT 30")->fetchAll();
        $contacts = db()->query("SELECT * FROM contact_messages WHERE status IN ('new','read') ORDER BY created_at DESC LIMIT 30")->fetchAll();
    }
    if ($page === 'account' && $user) {
        $q=db()->prepare('SELECT a.starts_at,a.status,a.payment_method,s.name_fr,b.full_name AS barber_name FROM appointments a JOIN services s ON s.id=a.service_id JOIN users b ON b.id=a.barber_user_id WHERE a.client_user_id=? ORDER BY a.starts_at DESC LIMIT 20');
        $q->execute([(int)$user['id']]); $appointments=$q->fetchAll();
    }
} catch (Throwable $error) { error_log($error->getMessage()); }
?><!doctype html>
<html lang="<?= e($lang) ?>" dir="<?= $rtl ? 'rtl' : 'ltr' ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="theme-color" content="#090909">
<title>LAMARTI COIFFURE | Style · Élégance · Confiance</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600;700&family=Playfair+Display:wght@500;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="assets/css/app.css">
<script>window.LAMARTI={csrf:<?= json_encode(csrf_token()) ?>,lang:<?= json_encode($lang) ?>};</script>
<script src="assets/js/app.js" defer></script>
</head>
<body>
<header class="header">
  <a class="brand" href="?page=home"><img src="assets/images/lamarti-logo.webp" alt="LAMARTI COIFFURE"></a>
  <button class="menu-toggle" type="button" aria-label="Open menu" aria-expanded="false"><span></span><span></span><span></span></button>
  <nav class="nav">
    <?php foreach (['home','services','barbers','booking','community','media','about','contact'] as $item): ?><a class="<?= $page===$item?'active':'' ?>" href="?page=<?= $item ?>"><?= e($t[$item]) ?></a><?php endforeach; ?>
    <?php if ($user): ?><a href="?page=account"><?= e($t['account']) ?></a><?php if ($user['role']==='admin'): ?><a href="?page=admin"><?= e($t['admin']) ?></a><?php endif; ?><button class="nav-signout" type="button" data-signout>Logout</button><?php else: ?><a href="?page=signin"><?= e($t['signin']) ?></a><a class="nav-join" href="?page=signup"><?= e($t['signup']) ?></a><?php endif; ?>
    <div class="languages"><a href="?page=<?= e($page) ?>&lang=fr">FR</a><a href="?page=<?= e($page) ?>&lang=en">EN</a><a href="?page=<?= e($page) ?>&lang=ar">ع</a></div>
  </nav>
</header>
<main>
<?php if ($page==='home'): ?>
<section class="hero"><div class="hero-text"><p class="eyebrow">LAMARTI COIFFURE · TANGIER</p><h1><?= e($t['hero']) ?></h1><p class="tagline">Style · Élégance · Confiance</p><p class="hero-note"><?= e($t['cash']) ?></p><div class="actions"><a class="btn gold" href="?page=booking"><?= e($t['booking']) ?> ↗</a><a class="btn outline" href="?page=services"><?= e($t['services']) ?></a></div></div><div class="hero-logo"><img src="assets/images/lamarti-logo.webp" alt="LAMARTI gold crown and scissors logo"></div></section>
<section class="section centered"><p class="eyebrow">THE LAMARTI EXPERIENCE</p><h2>Craftsmanship. Confidence. Character.</h2><p>Thoughtful cuts, precise details and a welcoming barbershop experience.</p></section>
<section class="section pale"><div class="section-head"><div><p class="eyebrow">OUR CRAFT</p><h2><?= e($t['services']) ?></h2></div><a class="under" href="?page=services">View all ↗</a></div><div class="cards"><?php foreach (array_slice($services,0,3) as $s): ?><article class="service-card"><h3><?= e($lang==='ar'?$s['name_ar']:($lang==='en'?$s['name_en']:$s['name_fr'])) ?></h3><p><?= e($lang==='ar'?$s['description_ar']:($lang==='en'?$s['description_en']:$s['description_fr'])) ?></p><div class="service-foot"><span><?= (int)$s['duration_minutes'] ?> min</span><strong><?= number_format((float)$s['price'],2) ?> MAD</strong></div></article><?php endforeach; ?><?php if (!$services): ?><p class="muted">Services will be published by Admin.</p><?php endif; ?></div></section>
<?php elseif ($page==='services'): ?>
<section class="page-title"><p class="eyebrow">OUR CRAFT</p><h1><?= e($t['services']) ?></h1></section><section class="section"><div class="cards"><?php foreach ($services as $s): ?><article class="service-card"><h3><?= e($s['name_fr']) ?></h3><p><?= e($s['description_fr'] ?? '') ?></p><div class="service-foot"><span><?= (int)$s['duration_minutes'] ?> min</span><strong><?= number_format((float)$s['price'],2) ?> MAD</strong></div></article><?php endforeach; ?><?php if (!$services): ?><p class="muted">No services published yet.</p><?php endif; ?></div></section>
<?php elseif ($page==='barbers'): ?>
<section class="page-title"><p class="eyebrow">THE ARTISANS</p><h1><?= e($t['barbers']) ?></h1></section><section class="section cards"><?php foreach ($barbers as $b): ?><article class="barber-card"><div class="initial"><?= e(mb_strtoupper(mb_substr($b['display_name'],0,1))) ?></div><h3><?= e($b['display_name']) ?></h3><p><?= e($b['bio'] ?? '') ?></p><a class="under" href="?page=booking">Book ↗</a></article><?php endforeach; ?><?php if (!$barbers): ?><p class="muted">Barber profiles will appear here when managed by Admin.</p><?php endif; ?></section>
<?php elseif ($page==='booking'): ?>
<section class="page-title"><p class="eyebrow">YOUR MOMENT, YOUR STYLE</p><h1><?= e($t['booking']) ?></h1><p><?= e($t['cash']) ?></p></section><section class="section form-section"><?php if (!$user): ?><div class="form-card"><h2>Sign in to book</h2><a class="btn gold" href="?page=signin">Sign in</a></div><?php else: ?><form class="form-card" data-form="booking"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Service<select name="service_id" required><option value="">Choose a service</option><?php foreach ($services as $s): ?><option value="<?= (int)$s['id'] ?>"><?= e($s['name_fr']) ?> — <?= number_format((float)$s['price'],2) ?> MAD (<?= (int)$s['duration_minutes'] ?> min)</option><?php endforeach; ?></select></label><label>Barber<select name="barber_id" required><option value="">Choose a barber</option><?php foreach ($barbers as $b): ?><option value="<?= (int)$b['id'] ?>"><?= e($b['display_name']) ?></option><?php endforeach; ?></select></label><label>Date and time<input type="datetime-local" name="starts_at" required></label><label>Note (optional)<textarea name="note" maxlength="1000" rows="3"></textarea></label><p class="hint">Booking requests are Pending until Admin confirms. Payment is cash at the shop.</p><button class="btn gold" type="submit">Request appointment ↗</button><p class="form-result" aria-live="polite"></p></form><?php endif; ?></section>
<?php elseif ($page==='community'): ?>
<section class="page-title"><p class="eyebrow">SHARE THE CRAFT</p><h1><?= e($t['community']) ?></h1></section><section class="section feed-layout"><?php if ($user): ?><form class="form-card" data-form="community"><h2>Share with the community</h2><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><textarea name="body" rows="4" maxlength="5000" required placeholder="Write a post..."></textarea><button class="btn gold" type="submit">Submit post</button><p class="hint">Posts are reviewed by Admin before publication.</p><p class="form-result" aria-live="polite"></p></form><?php else: ?><div class="form-card"><h2>Join the community</h2><a class="btn gold" href="?page=signin">Sign in</a></div><?php endif; ?><div class="feed"><?php foreach ($posts as $p): ?><article class="post-card"><p class="eyebrow"><?= e($p['created_at']) ?></p><h3><?= e($p['full_name']) ?></h3><p><?= nl2br(e($p['body'])) ?></p></article><?php endforeach; ?><?php if (!$posts): ?><p class="muted">Published posts will appear here.</p><?php endif; ?></div></section>
<?php elseif ($page==='media'): ?>
<section class="page-title"><p class="eyebrow">VISUAL JOURNAL</p><h1><?= e($t['media']) ?></h1><p>Photos · Before/After · Tutorials · Videos</p></section><section class="section centered"><h2>Our work, in focus.</h2><p>Media will appear here once published by Admin.</p></section>
<?php elseif ($page==='about'): ?>
<section class="page-title"><p class="eyebrow">OUR STORY</p><h1><?= e($t['about']) ?></h1><p>Style · Élégance · Confiance</p></section><section class="section centered"><h2>Craft is in the details.</h2><p>Precision, personal style and a premium barbershop experience.</p></section>
<?php elseif ($page==='contact'): ?>
<section class="page-title"><p class="eyebrow">GET IN TOUCH</p><h1><?= e($t['contact']) ?></h1></section><section class="section form-section"><form class="form-card" data-form="contact"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Name<input name="name" required maxlength="120"></label><label>Email<input name="email" type="email" required maxlength="190"></label><label>Subject<input name="subject" required maxlength="190"></label><label>Message<textarea name="message" rows="5" minlength="10" required></textarea></label><button class="btn gold" type="submit">Send message ↗</button><p class="form-result" aria-live="polite"></p></form></section>
<?php elseif (in_array($page,['signin','signup'],true)): ?>
<section class="page-title compact"><p class="eyebrow">YOUR LAMARTI ACCOUNT</p><h1><?= $page==='signin'?e($t['signin']):e($t['signup']) ?></h1></section><section class="section form-section"><form class="form-card narrow" data-form="<?= e($page) ?>"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><?php if ($page==='signup'): ?><label>Full name<input name="name" required minlength="2" maxlength="120"></label><label>Phone (optional)<input name="phone" type="tel" maxlength="30"></label><label>Language<select name="language"><option value="fr">Français</option><option value="en">English</option><option value="ar">العربية</option></select></label><?php endif; ?><label>Email<input name="email" type="email" required></label><label>Password<input name="password" type="password" required minlength="<?= $page==='signup'?10:1 ?>"></label><?php if ($page==='signin'): ?><label>Authenticator code (Admin only)<input name="totp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"></label><?php endif; ?><button class="btn gold" type="submit"><?= $page==='signin'?'Sign in':'Create account' ?> ↗</button><p class="form-result" aria-live="polite"></p><p class="hint"><?= $page==='signin'?'No account?':'Already registered?' ?> <a href="?page=<?= $page==='signin'?'signup':'signin' ?>"><?= $page==='signin'?'Sign up':'Sign in' ?></a></p></form></section>
<?php elseif ($page==='account'): ?>
<section class="page-title"><p class="eyebrow">CLIENT SPACE</p><h1><?= e($user['name'] ?? 'My account') ?></h1></section><section class="section"><?php if (!$user): ?><a class="btn gold" href="?page=signin">Sign in</a><?php else: ?><h2>Your appointments</h2><div class="table-wrap"><table><thead><tr><th>Service</th><th>Barber</th><th>Date</th><th>Status</th><th>Payment</th></tr></thead><tbody><?php foreach ($appointments as $a): ?><tr><td><?= e($a['name_fr']) ?></td><td><?= e($a['barber_name']) ?></td><td><?= e($a['starts_at']) ?></td><td><?= e($a['status']) ?></td><td>Cash at shop</td></tr><?php endforeach; ?></tbody></table></div><?php if (!$appointments): ?><p class="muted">No appointments yet.</p><?php endif; ?><?php endif; ?></section>
<?php elseif ($page==='admin'): ?>
<section class="page-title"><p class="eyebrow">CONTROL CENTRE</p><h1>Admin dashboard</h1></section>
<?php if (!$user || $user['role']!=='admin'): ?><section class="section"><p class="muted">Admin access only.</p></section><?php else: ?>
<section class="section admin-grid">
  <div class="admin-panel"><p class="eyebrow">CATALOGUE</p><h2>Create service</h2><form class="form-card compact-form" data-form="admin_create_service"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Name (French)<input name="name_fr" required></label><label>Name (English)<input name="name_en" required></label><label>Name (Arabic)<input name="name_ar" required></label><label>Description (French)<textarea name="description_fr" rows="2"></textarea></label><label>Price (MAD)<input name="price" type="number" min="0" step="0.01" required></label><label>Duration (minutes)<input name="duration_minutes" type="number" min="5" max="600" required></label><button class="btn gold" type="submit">Save service</button><p class="form-result" aria-live="polite"></p></form></div>
  <div class="admin-panel"><p class="eyebrow">TEAM</p><h2>Add Barber</h2><form class="form-card compact-form" data-form="admin_create_barber"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><label>Full name<input name="full_name" required></label><label>Email<input name="email" type="email" required></label><label>Bio<textarea name="bio" rows="2"></textarea></label><label>Weekly day<select name="weekday"><option value="1">Monday</option><option value="2">Tuesday</option><option value="3">Wednesday</option><option value="4">Thursday</option><option value="5">Friday</option><option value="6">Saturday</option><option value="0">Sunday</option></select></label><label>Starts at<input name="starts_at" type="time" required></label><label>Ends at<input name="ends_at" type="time" required></label><button class="btn gold" type="submit">Add Barber</button><p class="form-result" aria-live="polite"></p></form></div>
</section>
<section class="section admin-section"><p class="eyebrow">OPERATIONS</p><h2>Appointments</h2><div class="admin-list"><?php foreach ($appointments as $a): ?><article class="admin-row"><div><strong>#<?= (int)$a['id'] ?> · <?= e($a['client_name']) ?></strong><p><?= e($a['name_fr']) ?> with <?= e($a['barber_name']) ?> · <?= e($a['starts_at']) ?> · <?= e($a['status']) ?></p></div><?php if (in_array($a['status'],['pending','confirmed'],true)): ?><form class="inline-admin-form" data-form="admin_appointment_status"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="appointment_id" value="<?= (int)$a['id'] ?>"><select name="status"><option value="confirmed">Confirm</option><option value="completed">Complete</option><option value="cancelled">Cancel</option><option value="no_show">No-show</option></select><button class="btn gold" type="submit">Update</button><p class="form-result"></p></form><?php endif; ?></article><?php endforeach; ?><?php if (!$appointments): ?><p class="muted">No appointments yet.</p><?php endif; ?></div></section>
<section class="section admin-section"><p class="eyebrow">COMMUNITY</p><h2>Moderation</h2><div class="admin-list"><?php foreach ($posts as $p): ?><article class="admin-row"><div><strong>#<?= (int)$p['id'] ?> · <?= e($p['full_name']) ?> · <?= e($p['status']) ?></strong><p><?= e(mb_strimwidth($p['body'],0,220,'…')) ?></p></div><form class="inline-admin-form" data-form="admin_moderate_post"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="post_id" value="<?= (int)$p['id'] ?>"><select name="status"><option value="published">Publish</option><option value="hidden">Hide</option><option value="removed">Remove</option></select><button class="btn gold" type="submit">Apply</button><p class="form-result"></p></form></article><?php endforeach; ?><?php if (!$posts): ?><p class="muted">No posts awaiting moderation.</p><?php endif; ?></div></section>
<section class="section admin-section"><p class="eyebrow">CONTACT</p><h2>Messages</h2><div class="admin-list"><?php foreach ($contacts as $m): ?><article class="admin-row"><div><strong><?= e($m['name']) ?> · <?= e($m['email']) ?></strong><p><?= e($m['subject']) ?> — <?= e($m['message']) ?></p></div><form class="inline-admin-form" data-form="admin_contact_status"><input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>"><input type="hidden" name="message_id" value="<?= (int)$m['id'] ?>"><select name="status"><option value="read">Mark read</option><option value="closed">Close</option></select><button class="btn gold" type="submit">Update</button><p class="form-result"></p></form></article><?php endforeach; ?><?php if (!$contacts): ?><p class="muted">No new messages.</p><?php endif; ?></div></section>
<?php endif; ?>
<?php endif; ?>
</main>
<footer class="footer"><div><img src="assets/images/lamarti-logo.webp" alt="LAMARTI COIFFURE"><p>Style · Élégance · Confiance</p></div><div class="footer-links"><a href="?page=services">Services</a><a href="?page=booking">Booking</a><a href="?page=community">Community</a><a href="?page=contact">Contact</a></div><small>© <?= date('Y') ?> LAMARTI COIFFURE</small></footer>
<div class="toast" role="status" aria-live="polite"></div>
</body>
</html>
