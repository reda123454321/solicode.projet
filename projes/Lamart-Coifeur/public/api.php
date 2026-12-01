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
            (string) ($input['password'] ?? ''),
            (string) ($input['mfa_code'] ?? '')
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



    if ($method === 'POST' && preg_match('#^appointments/(\\d+)/cancel$#', $path, $matches)) {
        $requireCsrf();
        $client = Auth::requireRole('client');
        $appointmentId = (int) $matches[1];
        $pdo = Connection::get();
        $pdo->beginTransaction();

        try {
            $select = $pdo->prepare(
                'SELECT status FROM appointments WHERE id = :id AND client_id = :client FOR UPDATE'
            );
            $select->execute(['id' => $appointmentId, 'client' => $client['id']]);
            $oldStatus = $select->fetchColumn();

            if (!$oldStatus) {
                $pdo->rollBack();
                JsonResponse::error('Appointment not found.', 404);
            }
            if ($oldStatus !== 'pending') {
                $pdo->rollBack();
                JsonResponse::error('Only pending appointment requests can be cancelled online. Contact the shop about confirmed visits.', 409);
            }

            $update = $pdo->prepare("UPDATE appointments SET status = 'cancelled' WHERE id = :id");
            $update->execute(['id' => $appointmentId]);

            $history = $pdo->prepare(
                'INSERT INTO appointment_status_history (appointment_id, changed_by, old_status, new_status, note)
                 VALUES (:appointment, :actor, :old, \'cancelled\', \'Cancelled by Client\')'
            );
            $history->execute([
                'appointment' => $appointmentId,
                'actor' => $client['id'],
                'old' => $oldStatus,
            ]);

            $notification = $pdo->prepare(
                'INSERT INTO notifications (user_id, channel, event_key, payload, deduplication_key)
                 VALUES (:user, \'in_app\', \'booking_cancelled\', :payload, :dedupe)'
            );
            $notification->execute([
                'user' => $client['id'],
                'payload' => json_encode(['appointment_id' => $appointmentId], JSON_THROW_ON_ERROR),
                'dedupe' => 'booking-cancelled-' . $appointmentId . '-in_app',
            ]);

            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        JsonResponse::send(['success' => true, 'message' => 'Your pending appointment request was cancelled.']);
    }

    // A Client can read only their own notifications and mark only in-app items as read.
    if ($method === 'GET' && $path === 'notifications') {
        $user = Auth::requireUser();
        $statement = Connection::get()->prepare(
            'SELECT id, channel, event_key, status, created_at
             FROM notifications WHERE user_id = :user
             ORDER BY created_at DESC LIMIT 100'
        );
        $statement->execute(['user' => $user['id']]);
        JsonResponse::send(['success' => true, 'data' => $statement->fetchAll()]);
    }

    if ($method === 'PATCH' && preg_match('#^notifications/(\\d+)/read$#', $path, $matches)) {
        $requireCsrf();
        $user = Auth::requireUser();
        $statement = Connection::get()->prepare(
            'UPDATE notifications SET status = \'read\'
             WHERE id = :id AND user_id = :user AND channel = \'in_app\''
        );
        $statement->execute(['id' => (int) $matches[1], 'user' => $user['id']]);
        if ($statement->rowCount() === 0) {
            JsonResponse::error('In-app notification not found or already read.', 404);
        }
        JsonResponse::send(['success' => true]);
    }


    // Only the initial super-admin can view Admin accounts and grant granular permissions.
    if ($method === 'GET' && $path === 'admin/users') {
        $actor = Auth::requireRole('admin');
        if (!(bool) ($actor['is_super_admin'] ?? false)) {
            JsonResponse::error('Only a super-admin can manage Admin access.', 403);
        }
        $statement = Connection::get()->query(
            "SELECT u.id, u.full_name, u.email, u.is_super_admin,
                    GROUP_CONCAT(p.permission_key ORDER BY p.permission_key) AS permissions
             FROM users u
             LEFT JOIN admin_user_permissions up ON up.user_id = u.id
             LEFT JOIN admin_permissions p ON p.id = up.permission_id
             WHERE u.role = 'admin'
             GROUP BY u.id, u.full_name, u.email, u.is_super_admin
             ORDER BY u.id"
        );
        JsonResponse::send(['success' => true, 'data' => $statement->fetchAll()]);
    }

    if ($method === 'POST' && preg_match('#^admin/users/(\\d+)/permissions$#', $path, $matches)) {
        $requireCsrf();
        $actor = Auth::requireRole('admin');
        if (!(bool) ($actor['is_super_admin'] ?? false)) {
            JsonResponse::error('Only a super-admin can grant Admin permissions.', 403);
        }

        $targetId = (int) $matches[1];
        $permissions = $input['permissions'] ?? [];
        $allowedPermissions = [
            'dashboard.view',
            'appointments.view',
            'appointments.manage',
            'services.manage',
            'barbers.manage',
            'community.moderate',
            'media.manage',
        ];

        if (!is_array($permissions) || array_diff($permissions, $allowedPermissions)) {
            JsonResponse::error('One or more permission keys are invalid.', 422);
        }

        $target = Connection::get()->prepare("SELECT id FROM users WHERE id = :id AND role = 'admin'");
        $target->execute(['id' => $targetId]);
        if (!$target->fetchColumn()) {
            JsonResponse::error('Admin account not found.', 404);
        }

        $pdo = Connection::get();
        $pdo->beginTransaction();
        try {
            $delete = $pdo->prepare('DELETE FROM admin_user_permissions WHERE user_id = :user');
            $delete->execute(['user' => $targetId]);

            $grant = $pdo->prepare(
                'INSERT INTO admin_user_permissions (user_id, permission_id)
                 SELECT :user, id FROM admin_permissions WHERE permission_key = :permission'
            );
            foreach (array_unique($permissions) as $permission) {
                $grant->execute(['user' => $targetId, 'permission' => $permission]);
            }

            $audit = $pdo->prepare(
                'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, metadata)
                 VALUES (:actor, \'admin.permissions_updated\', \'admin_user\', :entity, :metadata)'
            );
            $audit->execute([
                'actor' => $actor['id'],
                'entity' => (string) $targetId,
                'metadata' => json_encode(['permissions' => array_values(array_unique($permissions))], JSON_THROW_ON_ERROR),
            ]);
            $pdo->commit();
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }

        JsonResponse::send(['success' => true, 'message' => 'Admin permissions updated.']);
    }

    // Admin dashboard overview.
    if ($method === 'GET' && $path === 'admin/overview') {
        $requirePermission('dashboard.view');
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
        $requirePermission('appointments.view');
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
        $admin = $requirePermission('appointments.manage');
        $appointmentId = (int) $matches[1];
        $newStatus = (string) ($input['status'] ?? '');
        $allowed = ['confirmed', 'completed', 'cancelled', 'no_show'];

        if (!in_array($newStatus, $allowed, true)) {
            JsonResponse::error('Invalid appointment status.', 422);
        }

        $pdo = Connection::get();
        $pdo->beginTransaction();
        $select = $pdo->prepare('SELECT status, ends_at, client_id FROM appointments WHERE id = :id FOR UPDATE');
        $select->execute(['id' => $appointmentId]);
        $appointment = $select->fetch(PDO::FETCH_ASSOC);
        $oldStatus = $appointment['status'] ?? null;

        if (!$oldStatus) {
            $pdo->rollBack();
            JsonResponse::error('Appointment not found.', 404);
        }

        $allowedTransitions = [
            'pending' => ['confirmed', 'cancelled'],
            'confirmed' => ['completed', 'cancelled', 'no_show'],
        ];
        if (!in_array($newStatus, $allowedTransitions[$oldStatus] ?? [], true)) {
            $pdo->rollBack();
            JsonResponse::error('This appointment status transition is not allowed.', 409);
        }

        if ($newStatus === 'no_show' && new DateTimeImmutable($appointment['ends_at'] ?? 'now') > new DateTimeImmutable('now')) {
            $pdo->rollBack();
            JsonResponse::error('An appointment cannot be marked as no-show before its scheduled end.', 409);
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

        // Queue a status update for the Client; SMS is added only with recorded consent.
        $contactQuery = $pdo->prepare('SELECT sms_consent, phone FROM users WHERE id = :id');
        $contactQuery->execute(['id' => $appointment['client_id']]);
        $clientContact = $contactQuery->fetch(PDO::FETCH_ASSOC);
        $channels = ['in_app', 'email'];
        if ($clientContact && (int) $clientContact['sms_consent'] === 1 && !empty($clientContact['phone'])) {
            $channels[] = 'sms';
        }
        foreach ($channels as $channel) {
            $notify = $pdo->prepare(
                'INSERT INTO notifications (user_id, channel, event_key, payload, deduplication_key)
                 VALUES (:user, :channel, :event, :payload, :dedupe)'
            );
            $notify->execute([
                'user' => $appointment['client_id'],
                'channel' => $channel,
                'event' => 'booking_' . $newStatus,
                'payload' => json_encode(['appointment_id' => $appointmentId, 'status' => $newStatus], JSON_THROW_ON_ERROR),
                'dedupe' => 'booking-status-' . $appointmentId . '-' . $newStatus . '-' . $channel,
            ]);
        }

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
        $requirePermission('services.manage');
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
        $requirePermission('barbers.manage');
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


    if ($method === 'POST' && preg_match('#^admin/barbers/(\\d+)/availability$#', $path, $matches)) {
        $requireCsrf();
        $requirePermission('barbers.manage');
        $barberId = (int) $matches[1];
        $weekday = filter_var($input['weekday'] ?? null, FILTER_VALIDATE_INT);
        $starts = (string) ($input['starts_at'] ?? '');
        $ends = (string) ($input['ends_at'] ?? '');

        if (!$weekday || $weekday < 1 || $weekday > 7
            || !preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $starts)
            || !preg_match('/^(?:[01]\\d|2[0-3]):[0-5]\\d$/', $ends)
            || $starts >= $ends) {
            JsonResponse::error('Choose a valid weekday and a working time range.', 422);
        }

        $exists = Connection::get()->prepare('SELECT id FROM barber_profiles WHERE id = :id');
        $exists->execute(['id' => $barberId]);
        if (!$exists->fetchColumn()) {
            JsonResponse::error('Barber profile not found.', 404);
        }

        $insert = Connection::get()->prepare(
            'INSERT INTO barber_availability (barber_id, weekday, starts_at, ends_at, is_available)
             VALUES (:barber, :weekday, :starts, :ends, 1)'
        );
        $insert->execute([
            'barber' => $barberId,
            'weekday' => $weekday,
            'starts' => $starts . ':00',
            'ends' => $ends . ':00',
        ]);
        JsonResponse::send(['success' => true, 'id' => (int) Connection::get()->lastInsertId()], 201);
    }

    if ($method === 'POST' && preg_match('#^admin/barbers/(\\d+)/time-off$#', $path, $matches)) {
        $requireCsrf();
        $requirePermission('barbers.manage');
        $barberId = (int) $matches[1];
        $starts = (string) ($input['starts_at'] ?? '');
        $ends = (string) ($input['ends_at'] ?? '');
        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $starts);
        $endDate = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $ends);

        if (!$startDate || !$endDate || $endDate <= $startDate) {
            JsonResponse::error('Choose a valid start and end date/time for the time off.', 422);
        }

        $insert = Connection::get()->prepare(
            'INSERT INTO barber_time_off (barber_id, starts_at, ends_at, reason)
             VALUES (:barber, :starts, :ends, :reason)'
        );
        $insert->execute([
            'barber' => $barberId,
            'starts' => $startDate->format('Y-m-d H:i:s'),
            'ends' => $endDate->format('Y-m-d H:i:s'),
            'reason' => trim((string) ($input['reason'] ?? '')) ?: null,
        ]);
        JsonResponse::send(['success' => true, 'id' => (int) Connection::get()->lastInsertId()], 201);
    }


    // Admin media upload validates the actual file signature and stores binaries outside public/.
    if ($method === 'POST' && $path === 'admin/media') {
        $requireCsrf();
        $admin = $requirePermission('media.manage');

        if (!isset($_FILES['media_file']) || !is_uploaded_file($_FILES['media_file']['tmp_name'])) {
            JsonResponse::error('Choose a media file to upload.', 422);
        }

        $file = $_FILES['media_file'];
        $maxBytes = 100 * 1024 * 1024;
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || (int) $file['size'] < 1 || (int) $file['size'] > $maxBytes) {
            JsonResponse::error('The upload failed or the file exceeds the 100 MB limit.', 422);
        }

        $category = (string) ($_POST['category'] ?? '');
        if (!in_array($category, ['photo', 'before_after', 'tutorial', 'video'], true)) {
            JsonResponse::error('Choose a valid media category.', 422);
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowed = [
            'image/jpeg' => 'jpg',
            'image/png' => 'png',
            'image/webp' => 'webp',
            'video/mp4' => 'mp4',
            'video/webm' => 'webm',
        ];
        if (!is_string($mime) || !isset($allowed[$mime])) {
            JsonResponse::error('Only JPEG, PNG, WebP, MP4 and WebM files are allowed.', 422);
        }
        if ($category === 'video' && !str_starts_with($mime, 'video/')) {
            JsonResponse::error('The selected category requires a video file.', 422);
        }
        if ($category !== 'video' && !str_starts_with($mime, 'image/')) {
            JsonResponse::error('This category requires an image file.', 422);
        }

        $width = null;
        $height = null;
        if (str_starts_with($mime, 'image/')) {
            $imageInfo = getimagesize($file['tmp_name']);
            if ($imageInfo === false) {
                JsonResponse::error('The uploaded image could not be verified.', 422);
            }
            $width = (int) $imageInfo[0];
            $height = (int) $imageInfo[1];
            if ($width < 1 || $height < 1 || $width > 12000 || $height > 12000) {
                JsonResponse::error('The image dimensions exceed the allowed limit.', 422);
            }
        }

        $storageDirectory = LAMARTI_ROOT . '/storage/media';
        if (!is_dir($storageDirectory) && !mkdir($storageDirectory, 0750, true) && !is_dir($storageDirectory)) {
            JsonResponse::error('Media storage is not available on the server.', 500);
        }

        $storageName = bin2hex(random_bytes(24)) . '.' . $allowed[$mime];
        $destination = $storageDirectory . '/' . $storageName;
        if (!move_uploaded_file($file['tmp_name'], $destination)) {
            JsonResponse::error('The uploaded file could not be saved.', 500);
        }

        try {
            $insert = Connection::get()->prepare(
                'INSERT INTO media_assets
                    (owner_id, category, storage_key, thumbnail_key, mime_type, file_size, width, height, visibility, status)
                 VALUES
                    (:owner, :category, :storage, :thumbnail, :mime, :size, :width, :height, \'public\', \'published\')'
            );
            $insert->execute([
                'owner' => $admin['id'],
                'category' => $category,
                'storage' => $storageName,
                'thumbnail' => str_starts_with($mime, 'image/') ? $storageName : null,
                'mime' => $mime,
                'size' => (int) $file['size'],
                'width' => $width,
                'height' => $height,
            ]);
        } catch (Throwable $exception) {
            @unlink($destination);
            throw $exception;
        }

        JsonResponse::send([
            'success' => true,
            'id' => (int) Connection::get()->lastInsertId(),
            'message' => 'Media uploaded and published.',
        ], 201);
    }

    if ($method === 'GET' && $path === 'admin/media') {
        $requirePermission('media.manage');
        $statement = Connection::get()->query(
            'SELECT id, category, mime_type, file_size, width, height, status, created_at
             FROM media_assets ORDER BY created_at DESC LIMIT 200'
        );
        JsonResponse::send(['success' => true, 'data' => $statement->fetchAll()]);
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


    // Return only server-calculated slots that satisfy schedule, time-off and booking rules.
    if ($method === 'GET' && $path === 'availability') {
        $barberId = filter_var($_GET['barber_id'] ?? null, FILTER_VALIDATE_INT);
        $serviceId = filter_var($_GET['service_id'] ?? null, FILTER_VALIDATE_INT);
        $date = (string) ($_GET['date'] ?? '');
        $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        $dateErrors = DateTimeImmutable::getLastErrors();

        if (!$barberId || !$serviceId || !$parsedDate
            || ($dateErrors !== false && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
            JsonResponse::error('Choose a valid Barber, service and date.', 422);
        }

        $db = Connection::get();
        $serviceQuery = $db->prepare(
            'SELECT duration_minutes, buffer_minutes FROM services WHERE id = :id AND is_active = 1'
        );
        $serviceQuery->execute(['id' => $serviceId]);
        $service = $serviceQuery->fetch(PDO::FETCH_ASSOC);
        if (!$service || empty($service['duration_minutes'])) {
            JsonResponse::error('This service is not available for booking.', 404);
        }

        $weekday = (int) $parsedDate->format('N');
        $duration = (int) $service['duration_minutes'] + (int) $service['buffer_minutes'];
        $windows = $db->prepare(
            'SELECT starts_at, ends_at FROM barber_availability
             WHERE barber_id = :barber AND weekday = :weekday AND is_available = 1
             ORDER BY starts_at'
        );
        $windows->execute(['barber' => $barberId, 'weekday' => $weekday]);

        $slots = [];
        foreach ($windows->fetchAll(PDO::FETCH_ASSOC) as $window) {
            $cursor = new DateTimeImmutable($date . ' ' . $window['starts_at']);
            $windowEnd = new DateTimeImmutable($date . ' ' . $window['ends_at']);

            while ($cursor->modify('+' . $duration . ' minutes') <= $windowEnd) {
                $slotEnd = $cursor->modify('+' . $duration . ' minutes');
                $startValue = $cursor->format('Y-m-d H:i:s');
                $endValue = $slotEnd->format('Y-m-d H:i:s');

                if ($cursor > new DateTimeImmutable('now')) {
                    $timeOff = $db->prepare(
                        'SELECT 1 FROM barber_time_off
                         WHERE barber_id = :barber AND starts_at < :ends AND ends_at > :starts LIMIT 1'
                    );
                    $timeOff->execute(['barber' => $barberId, 'starts' => $startValue, 'ends' => $endValue]);

                    $conflict = $db->prepare(
                        'SELECT 1 FROM appointments
                         WHERE barber_id = :barber AND status IN (\'pending\', \'confirmed\')
                           AND starts_at < :ends AND ends_at > :starts LIMIT 1'
                    );
                    $conflict->execute(['barber' => $barberId, 'starts' => $startValue, 'ends' => $endValue]);

                    if (!$timeOff->fetchColumn() && !$conflict->fetchColumn()) {
                        $slots[] = $cursor->format('H:i');
                    }
                }

                $cursor = $cursor->modify('+15 minutes');
            }
        }

        JsonResponse::send(['success' => true, 'data' => $slots]);
    }

    if ($method === 'GET' && preg_match('#^community/posts/(\\d+)/comments$#', $path, $matches)) {
        $statement = Connection::get()->prepare(
            'SELECT c.id, c.body, c.created_at, u.full_name AS author_name
             FROM community_comments c INNER JOIN users u ON u.id = c.author_id
             INNER JOIN community_posts p ON p.id = c.post_id
             WHERE c.post_id = :post AND c.status = \'visible\'
               AND p.status = \'published\' AND p.visibility = \'public\'
             ORDER BY c.created_at ASC LIMIT 100'
        );
        $statement->execute(['post' => (int) $matches[1]]);
        JsonResponse::send(['success' => true, 'data' => $statement->fetchAll()]);
    }

    if ($method === 'POST' && preg_match('#^community/posts/(\\d+)/comments$#', $path, $matches)) {
        $requireCsrf();
        $client = Auth::requireRole('client');
        $postId = (int) $matches[1];
        $body = trim((string) ($input['body'] ?? ''));
        if ($body === '' || mb_strlen($body) > 2000) {
            JsonResponse::error('A comment must contain between 1 and 2000 characters.', 422);
        }
        $check = Connection::get()->prepare(
            'SELECT id FROM community_posts WHERE id = :id AND status = \'published\' AND visibility = \'public\''
        );
        $check->execute(['id' => $postId]);
        if (!$check->fetchColumn()) {
            JsonResponse::error('Post not found.', 404);
        }
        $insert = Connection::get()->prepare(
            'INSERT INTO community_comments (post_id, author_id, body) VALUES (:post, :author, :body)'
        );
        $insert->execute(['post' => $postId, 'author' => $client['id'], 'body' => $body]);
        JsonResponse::send(['success' => true, 'id' => (int) Connection::get()->lastInsertId()], 201);
    }

    if ($method === 'POST' && preg_match('#^community/posts/(\\d+)/report$#', $path, $matches)) {
        $requireCsrf();
        $client = Auth::requireRole('client');
        $reason = trim((string) ($input['reason'] ?? ''));
        if ($reason === '' || mb_strlen($reason) > 500) {
            JsonResponse::error('Please provide a short reason for the report.', 422);
        }
        $report = Connection::get()->prepare(
            'INSERT INTO community_reports (post_id, reporter_id, reason)
             VALUES (:post, :reporter, :reason)'
        );
        $report->execute(['post' => (int) $matches[1], 'reporter' => $client['id'], 'reason' => $reason]);
        JsonResponse::send(['success' => true, 'message' => 'The report was sent to the moderation team.'], 201);
    }

    if ($method === 'GET' && $path === 'admin/community/posts') {
        $requirePermission('community.moderate');
        $statement = Connection::get()->query(
            'SELECT p.id, p.body, p.status, p.created_at, u.full_name AS author_name
             FROM community_posts p INNER JOIN users u ON u.id = p.author_id
             WHERE p.status IN (\'pending\', \'published\')
             ORDER BY p.created_at DESC LIMIT 100'
        );
        JsonResponse::send(['success' => true, 'data' => $statement->fetchAll()]);
    }

    if ($method === 'PATCH' && preg_match('#^admin/community/posts/(\\d+)/moderation$#', $path, $matches)) {
        $requireCsrf();
        $admin = $requirePermission('community.moderate');
        $postId = (int) $matches[1];
        $status = (string) ($input['status'] ?? '');
        if (!in_array($status, ['published', 'hidden', 'removed'], true)) {
            JsonResponse::error('Invalid moderation status.', 422);
        }
        $statement = Connection::get()->prepare(
            'UPDATE community_posts
             SET status = :status, published_at = CASE WHEN :publish = 1 THEN COALESCE(published_at, NOW()) ELSE published_at END
             WHERE id = :id'
        );
        $statement->execute([
            'status' => $status,
            'publish' => $status === 'published' ? 1 : 0,
            'id' => $postId,
        ]);
        if ($statement->rowCount() === 0) {
            JsonResponse::error('Post not found or no changes were made.', 404);
        }
        $audit = Connection::get()->prepare(
            'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, metadata)
             VALUES (:actor, \'community.post_moderated\', \'community_post\', :entity, :metadata)'
        );
        $audit->execute([
            'actor' => $admin['id'],
            'entity' => (string) $postId,
            'metadata' => json_encode(['status' => $status], JSON_THROW_ON_ERROR),
        ]);
        JsonResponse::send(['success' => true, 'message' => 'Community post moderation updated.']);
    }

    JsonResponse::error('API endpoint not found.', 404);
} catch (\RuntimeException $exception) {
    JsonResponse::error($exception->getMessage(), 422);
} catch (\Throwable $exception) {
    error_log('[LAMARTI API] ' . $exception->getMessage());
    JsonResponse::error('An unexpected server error occurred.', 500);
}
