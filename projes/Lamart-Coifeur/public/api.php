<?php
declare(strict_types=1);
require dirname(__DIR__) . '/app/bootstrap.php';
require dirname(__DIR__) . '/app/Security.php';
require dirname(__DIR__) . '/app/Booking.php';
require dirname(__DIR__) . '/app/Mfa.php';

header('Content-Type: application/json; charset=utf-8');
function respond(array $data, int $status = 200): never {
    http_response_code($status);
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}
$action = (string)($_GET['action'] ?? '');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(['ok'=>false,'message'=>'Method not allowed.'],405);
require_csrf();

try {
    if ($action === 'signup') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $phone = trim((string)($_POST['phone'] ?? ''));
        $language = (string)($_POST['language'] ?? 'fr');
        if (mb_strlen($name) < 2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password) < 10) respond(['ok'=>false,'message'=>'Enter a valid name/email and a password of at least 10 characters.'],422);
        if (!in_array($language,['en','fr','ar'],true)) $language='fr';
        $stmt = db()->prepare("INSERT INTO users (role,full_name,email,phone,password_hash,preferred_language) VALUES ('client',?,?,?,?,?)");
        $stmt->execute([$name,$email,$phone ?: null,password_hash($password,PASSWORD_ARGON2ID),$language]);
        $id=(int)db()->lastInsertId();
        login_user(['id'=>$id,'full_name'=>$name,'email'=>$email,'role'=>'client']);
        respond(['ok'=>true,'message'=>'Account created.','redirect'=>'?page=account']);
    }
    if ($action === 'signin') {
        $email=strtolower(trim((string)($_POST['email'] ?? '')));
        $password=(string)($_POST['password'] ?? '');
        $stmt=db()->prepare('SELECT id,full_name,email,role,password_hash,is_active FROM users WHERE email=? LIMIT 1');
        $stmt->execute([$email]);
        $user=$stmt->fetch();
        if (!$user || !(int)$user['is_active'] || !password_verify($password,$user['password_hash'])) respond(['ok'=>false,'message'=>'Email or password is incorrect.'],422);
        if ($user['role']==='admin') {
            $mfa = db()->prepare('SELECT secret_nonce, secret_ciphertext, enabled FROM admin_mfa WHERE user_id = ? LIMIT 1');
            $mfa->execute([(int)$user['id']]);
            $record = $mfa->fetch();
            if (!$record || !(int)$record['enabled']) respond(['ok'=>false,'message'=>'Admin MFA is not configured. Contact the system owner.'],403);
            $secret = decrypt_admin_secret($record['secret_nonce'], $record['secret_ciphertext']);
            if (!verify_totp($secret, (string)($_POST['totp'] ?? ''))) respond(['ok'=>false,'message'=>'The authenticator code is invalid.'],422);
        }
        login_user($user);
        respond(['ok'=>true,'message'=>'Signed in.','redirect'=>'?page=account']);
    }
    if ($action === 'signout') {
        logout_user();
        respond(['ok'=>true,'redirect'=>'?page=home']);
    }
    if ($action === 'contact') {
        $name=trim((string)($_POST['name'] ?? ''));
        $email=trim((string)($_POST['email'] ?? ''));
        $subject=trim((string)($_POST['subject'] ?? ''));
        $message=trim((string)($_POST['message'] ?? ''));
        if ($name==='' || !filter_var($email,FILTER_VALIDATE_EMAIL) || $subject==='' || mb_strlen($message)<10) respond(['ok'=>false,'message'=>'Please complete all fields with a valid email.'],422);
        $stmt=db()->prepare('INSERT INTO contact_messages (name,email,subject,message) VALUES (?,?,?,?)');
        $stmt->execute([$name,$email,$subject,$message]);
        respond(['ok'=>true,'message'=>'Your message has been received.']);
    }
    if ($action === 'booking') {
        $user=require_login();
        if ($user['role']!=='client') respond(['ok'=>false,'message'=>'Only Client accounts can book appointments.'],403);
        $id=create_booking((int)$user['id'],(int)($_POST['barber_id'] ?? 0),(int)($_POST['service_id'] ?? 0),(string)($_POST['starts_at'] ?? ''),trim((string)($_POST['note'] ?? '')));
        respond(['ok'=>true,'message'=>'Booking request submitted. Payment is cash at the shop.','booking_id'=>$id]);
    }
    if ($action === 'community') {
        $user=require_login();
        $body=trim((string)($_POST['body'] ?? ''));
        if ($body==='' || mb_strlen($body)>5000) respond(['ok'=>false,'message'=>'Write a post (maximum 5000 characters).'],422);
        $stmt=db()->prepare("INSERT INTO community_posts (author_user_id,body,post_type,status) VALUES (?,?,'text','pending')");
        $stmt->execute([(int)$user['id'],$body]);
        respond(['ok'=>true,'message'=>'Your post was submitted for Admin moderation.']);
    }
    respond(['ok'=>false,'message'=>'Unknown action.'],404);
} catch (PDOException $error) {
    if ($error->getCode()==='23000') respond(['ok'=>false,'message'=>'This email is already registered or the requested record conflicts.'],409);
    error_log($error->getMessage());
    respond(['ok'=>false,'message'=>'A server/database error occurred. Check the local setup.'],500);
} catch (Throwable $error) {
    respond(['ok'=>false,'message'=>$error->getMessage()],422);
}
