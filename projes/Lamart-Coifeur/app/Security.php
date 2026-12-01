<?php
declare(strict_types=1);

function login_user(array $user): void {
    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id' => (int)$user['id'],
        'name' => $user['full_name'],
        'email' => $user['email'],
        'role' => $user['role'],
    ];
}

function logout_user(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], '', $params['secure'], $params['httponly']);
    }
    session_destroy();
}

function require_login(): array {
    $user = current_user();
    if (!$user) {
        flash('error', 'Please sign in to continue.');
        redirect('?page=signin');
    }
    return $user;
}

function audit(string $action, string $entity, ?int $id = null): void {
    $user = current_user();
    $stmt = db()->prepare('INSERT INTO audit_logs (actor_user_id, action_key, entity_type, entity_id, ip_hash) VALUES (?, ?, ?, ?, ?)');
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '');
    $stmt->execute([$user['id'] ?? null, $action, $entity, $id, hash('sha256', $ip)]);
}
