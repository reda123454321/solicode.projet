<?php
declare(strict_types=1);

/**
 * LAMARTI COIFFURE JSON API.
 * All state-changing requests require a session-bound CSRF token.
 * Authentication, ownership and role checks are enforced on the server.
 */

require_once dirname(__DIR__) . '/app/bootstrap.php';

use Lamarti\Database\Connection;
use Lamarti\Http\JsonResponse;
use Lamarti\Security\Auth;
use Lamarti\Security\Csrf;
use Lamarti\Security\Session;
use Lamarti\Services\AuthService;
use Lamarti\Services\BookingService;

Session::start();

header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Cache-Control: no-store, private');

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$path = trim((string) ($_GET['route'] ?? (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?? '/')), '/');
$path = preg_replace('#^.*/api(?:\.php)?/?#', '', $path) ?? '';
$input = json_decode((string) file_get_contents('php://input'), true);
$input = is_array($input) ? $input : [];
$pdo = null;

/**
 * Validate the CSRF header before processing any mutation.
 */
$requireCsrf = static function (): void {
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
    if (!Csrf::isValid(is_string($token) ? $token : null)) {
        JsonResponse::error('Your security token has expired. Refresh the page and try again.', 419);
    }
};

/**
 * Check that the signed-in Admin owns a specific permission.
 */
$requirePermission = static function (string $permission): array {
    $admin = Auth::requireRole('admin');
    $statement = Connection::get()->prepare(
        'SELECT 1 FROM admin_user_permissions up
         INNER JOIN admin_permissions p ON p.id = up.permission_id
         WHERE up.user_id = :user AND p.permission_key = :permission LIMIT 1'
    );
    $statement->execute(['user' => $admin['id'], 'permission' => $permission]);

    // An Admin without granular rows is a super-admin only when explicitly configured.
    $isSuperAdmin = (bool) ($admin['is_super_admin'] ?? false);
    if (!$statement->fetchColumn() && !$isSuperAdmin) {
        JsonResponse::error('This Admin account does not have the required permission.', 403);
    }

    return $admin;
};

try {
    // A CSRF token is available to the frontend before the first form submission.
    if ($method === 'GET' && $path === 'csrf') {
        JsonResponse::send(['success' => true, 'csrf_token' => Csrf::token()]);
    }

    // Public catalog endpoints.
    if ($method === 'GET' && $path === 'services') {
        $statement = Connection::get()->query(
            'SELECT id, slug, name_en, name_fr, name_ar, description_en, description_fr,
                    description_ar, price, duration_minutes
             FROM services WHERE is_active = 1 ORDER BY id ASC'
        );
        JsonResponse::send(['success' => true, 'data' => $statement->fetchAll()]);
    }

    if ($method === 'GET' && $path === 'barbers') {
        $statement = Connection::get()->query(
            'SELECT id, display_name, biography, avatar_path
             FROM barber_profiles WHERE is_active = 1 ORDER BY display_name ASC'
        );
        JsonResponse::send(['success' => true, 'data' => $statement->fetchAll()]);
    }

    // Public registration creates Client accounts only; role is never accepted from input.
    if ($method === 'POST' && $path === 'auth/register') {
        $requireCsrf();
        $user = AuthService::register($input);
        JsonResponse::send(['success' => true, 'user' => $user], 201);
    }

    if ($method === 'POST' && $path === 'auth/login') {
        $requireCsrf();
        $user = AuthService::login(
            (string) ($input['email'] ?? ''),
            (string) ($input['password'] ?? '')
        );
        JsonResponse::send(['success' => true, 'user' => $user]);
    }

    if ($method === 'POST' && $path === 'auth/logout') {
        $requireCsrf();
        AuthService::logout();
        JsonResponse::send(['success' => true, 'message' => 'You have been signed out.']);
    }

    if ($method === 'GET' && $path === 'auth/me') {
        JsonResponse::send(['success' => true, 'user' => Auth::user()]);
    }

    // Client account: list only the appointments belonging to the signed-in Client.
    if ($method === 'GET' && $path === 'appointments') {
        $client = Auth::requireRole('client');
        $statement = Connection::get()->prepare(
            'SELECT a.id, a.starts_at, a.ends_at, a.status, a.payment_method, a.payment_status,
                    s.name_en AS service_name, b.display_name AS barber_name
             FROM appointments a
             INNER JOIN services s ON s.id = a.service_id
             INNER JOIN barber_profiles b ON b.id = a.barber_id
             WHERE a.client_id = :client
             ORDER BY a.starts_at DESC LIMIT 100'
        );
        $statement->execute(['client' => $client['id']]);
        JsonResponse::send(['success' => true, 'data' => $statement->fetchAll()]);
    }

    if ($method === 'POST' && $path === 'appointments') {
        $requireCsrf();
        $client = Auth::requireRole('client');
        $appointment = BookingService::create((int) $client['id'], $input);
        JsonResponse::send([
            'success' => true,
            'message' => 'Your appointment request has been received.',
            'appointment' => $appointment,
        ], 201);
    }

    // Admin dashboard overview.
    if ($method === 'GET' && $path === 'admin/overview') {
        Auth::requireRole('admin');
        $overview = [
            'clients' => (int) Connection::get()->query("SELECT COUNT(*) FROM users WHERE role = 'client'")->fetchColumn(),
            'barbers' => (int) Connection::get()->query('SELECT COUNT(*) FROM barber_profiles WHERE is_active = 1')->fetchColumn(),
            'services' => (int) Connection::get()->query('SELECT COUNT(*) FROM services WHERE is_active = 1')->fetchColumn(),
            'pending_appointments' => (int) Connection::get()->query("SELECT COUNT(*) FROM appointments WHERE status = 'pending'")->fetchColumn(),
            'community_pending' => (int) Connection::get()->query("SELECT COUNT(*) FROM community_posts WHERE status = 'pending'")->fetchColumn(),
            'open_reports' => (int) Connection::get()->query("SELECT COUNT(*) FROM community_reports WHERE status = 'open'")->fetchColumn(),
        ];
        JsonResponse::send(['success' => true, 'data' => $overview]);
    }

    if ($method === 'GET' && $path === 'admin/appointments') {
        Auth::requireRole('admin');
        $statement = Connection::get()->query(
            'SELECT a.id, a.starts_at, a.ends_at, a.status, a.payment_status,
                    u.full_name AS client_name, u.email AS client_email,
                    b.display_name AS barber_name, s.name_en AS service_name
             FROM appointments a
             INNER JOIN users u ON u.id = a.client_id
             INNER JOIN barber_profiles b ON b.id = a.barber_id
             INNER JOIN services s ON s.id = a.service_id
             ORDER BY a.starts_at DESC LIMIT 250'
        );
        JsonResponse::send(['success' => true, 'data' => $statement->fetchAll()]);
    }

    if ($method === 'PATCH' && preg_match('#^admin/appointments/(\d+)/status$#', $path, $matches)) {
        $requireCsrf();
        $admin = Auth::requireRole('admin');
        $appointmentId = (int) $matches[1];
        $newStatus = (string) ($input['status'] ?? '');
        $allowed = ['confirmed', 'completed', 'cancelled', 'no_show'];

        if (!in_array($newStatus, $allowed, true)) {
            JsonResponse::error('Invalid appointment status.', 422);
        }

        $pdo = Connection::get();
        $pdo->beginTransaction();
        $select = $pdo->prepare('SELECT status FROM appointments WHERE id = :id FOR UPDATE');
        $select->execute(['id' => $appointmentId]);
        $oldStatus = $select->fetchColumn();

        if (!$oldStatus) {
            $pdo->rollBack();
            JsonResponse::error('Appointment not found.', 404);
        }

        $update = $pdo->prepare('UPDATE appointments SET status = :status WHERE id = :id');
        $update->execute(['status' => $newStatus, 'id' => $appointmentId]);

        $history = $pdo->prepare(
            'INSERT INTO appointment_status_history (appointment_id, changed_by, old_status, new_status, note)
             VALUES (:appointment, :actor, :old, :new, :note)'
        );
        $history->execute([
            'appointment' => $appointmentId,
            'actor' => $admin['id'],
            'old' => $oldStatus,
            'new' => $newStatus,
            'note' => 'Updated by Admin.',
        ]);

        $audit = $pdo->prepare(
            'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, metadata, ip_address)
             VALUES (:actor, \'appointment.status_changed\', \'appointment\', :entity, :metadata, INET6_ATON(:ip))'
        );
        $audit->execute([
            'actor' => $admin['id'],
            'entity' => (string) $appointmentId,
            'metadata' => json_encode(['from' => $oldStatus, 'to' => $newStatus], JSON_THROW_ON_ERROR),
            'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
        ]);
        $pdo->commit();

        JsonResponse::send(['success' => true, 'message' => 'Appointment status updated.']);
    }

    // Admin creates service records; localized details and prices are provided by the owner.
    if ($method === 'POST' && $path === 'admin/services') {
        $requireCsrf();
        Auth::requireRole('admin');
        $slug = strtolower(trim((string) ($input['slug'] ?? '')));
        $name = trim((string) ($input['name_en'] ?? ''));
        $duration = filter_var($input['duration_minutes'] ?? null, FILTER_VALIDATE_INT);
        $price = $input['price'] ?? null;

        if (!preg_match('/^[a-z0-9-]{2,100}$/', $slug) || $name === '' || !$duration || $duration > 600) {
            JsonResponse::error('Provide a valid slug, English service name and duration.', 422);
        }
        if ($price !== null && (!is_numeric($price) || (float) $price < 0)) {
            JsonResponse::error('The service price must be a non-negative number.', 422);
        }

        $statement = Connection::get()->prepare(
            'INSERT INTO services (slug, name_en, name_fr, name_ar, description_en, description_fr,
                description_ar, price, duration_minutes, buffer_minutes, is_active)
             VALUES (:slug, :en, :fr, :ar, :desc_en, :desc_fr, :desc_ar, :price, :duration, :buffer, :active)'
        );
        $statement->execute([
            'slug' => $slug,
            'en' => $name,
            'fr' => trim((string) ($input['name_fr'] ?? '')) ?: null,
            'ar' => trim((string) ($input['name_ar'] ?? '')) ?: null,
            'desc_en' => trim((string) ($input['description_en'] ?? '')) ?: null,
            'desc_fr' => trim((string) ($input['description_fr'] ?? '')) ?: null,
            'desc_ar' => trim((string) ($input['description_ar'] ?? '')) ?: null,
            'price' => $price,
            'duration' => $duration,
            'buffer' => max(0, min(120, (int) ($input['buffer_minutes'] ?? 0))),
            'active' => !empty($input['is_active']) ? 1 : 0,
        ]);
        JsonResponse::send(['success' => true, 'id' => (int) Connection::get()->lastInsertId()], 201);
    }

    if ($method === 'POST' && $path === 'admin/barbers') {
        $requireCsrf();
        Auth::requireRole('admin');
        $name = trim((string) ($input['display_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 160) {
            JsonResponse::error('Enter a valid Barber display name.', 422);
        }
        $statement = Connection::get()->prepare(
            'INSERT INTO barber_profiles (display_name, biography, is_active)
             VALUES (:name, :bio, :active)'
        );
        $statement->execute([
            'name' => $name,
            'bio' => trim((string) ($input['biography'] ?? '')) ?: null,
            'active' => !empty($input['is_active']) ? 1 : 0,
        ]);
        JsonResponse::send(['success' => true, 'id' => (int) Connection::get()->lastInsertId()], 201);
    }

    // Community feed is public for published public posts; posting requires a Client account.
    if ($method === 'GET' && $path === 'community/posts') {
        $statement = Connection::get()->query(
            'SELECT p.id, p.body, p.published_at, u.full_name AS author_name,
                    (SELECT COUNT(*) FROM community_comments c WHERE c.post_id = p.id AND c.status = \'visible\') AS comments_count,
                    (SELECT COUNT(*) FROM community_reactions r WHERE r.post_id = p.id) AS likes_count
             FROM community_posts p
             INNER JOIN users u ON u.id = p.author_id
             WHERE p.status = \'published\' AND p.visibility = \'public\'
             ORDER BY p.published_at DESC, p.id DESC LIMIT 30'
        );
        JsonResponse::send(['success' => true, 'data' => $statement->fetchAll()]);
    }

    if ($method === 'POST' && $path === 'community/posts') {
        $requireCsrf();
        $client = Auth::requireRole('client');
        $body = trim((string) ($input['body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 5000) {
            JsonResponse::error('A post must contain between 1 and 5000 characters.', 422);
        }
        $statement = Connection::get()->prepare(
            'INSERT INTO community_posts (author_id, body, status, visibility)
             VALUES (:author, :body, \'pending\', \'public\')'
        );
        $statement->execute(['author' => $client['id'], 'body' => $body]);
        JsonResponse::send([
            'success' => true,
            'message' => 'Your post was submitted for moderation.',
            'id' => (int) Connection::get()->lastInsertId(),
        ], 201);
    }

    if ($method === 'POST' && preg_match('#^community/posts/(\d+)/like$#', $path, $matches)) {
        $requireCsrf();
        $client = Auth::requireRole('client');
        $postId = (int) $matches[1];
        $check = Connection::get()->prepare(
            'SELECT id FROM community_posts WHERE id = :id AND status = \'published\' AND visibility = \'public\''
        );
        $check->execute(['id' => $postId]);
        if (!$check->fetchColumn()) {
            JsonResponse::error('Post not found.', 404);
        }
        $like = Connection::get()->prepare(
            'INSERT INTO community_reactions (post_id, user_id, reaction)
             VALUES (:post, :user, \'like\')
             ON DUPLICATE KEY UPDATE reaction = VALUES(reaction)'
        );
        $like->execute(['post' => $postId, 'user' => $client['id']]);
        JsonResponse::send(['success' => true]);
    }

    JsonResponse::error('API endpoint not found.', 404);
} catch (\RuntimeException $exception) {
    JsonResponse::error($exception->getMessage(), 422);
} catch (\Throwable $exception) {
    error_log('[LAMARTI API] ' . $exception->getMessage());
    JsonResponse::error('An unexpected server error occurred.', 500);
}
