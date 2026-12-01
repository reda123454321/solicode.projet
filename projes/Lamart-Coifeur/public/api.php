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
if ($_SERVER['REQUEST_METHOD'] === 'GET' && $action === 'availability') {
    try {
        $barberId=(int)($_GET['barber_id'] ?? 0);
        $serviceId=(int)($_GET['service_id'] ?? 0);
        $date=(string)($_GET['date'] ?? '');
        $day=DateTimeImmutable::createFromFormat('!Y-m-d',$date);
        if ($barberId<1 || $serviceId<1 || !$day || $day->format('Y-m-d')!==$date) respond(['ok'=>false,'message'=>'Choose a valid barber, service and date.'],422);
        $serviceQ=db()->prepare('SELECT duration_minutes FROM services WHERE id=? AND is_active=1');
        $serviceQ->execute([$serviceId]);
        $service=$serviceQ->fetch();
        if (!$service) respond(['ok'=>false,'message'=>'Service not found.'],404);
        $barberQ=db()->prepare("SELECT id FROM users WHERE id=? AND role='barber' AND is_active=1");
        $barberQ->execute([$barberId]);
        if (!$barberQ->fetch()) respond(['ok'=>false,'message'=>'Barber not found.'],404);
        $hoursQ=db()->prepare('SELECT starts_at,ends_at,break_starts_at,break_ends_at FROM barber_hours WHERE barber_user_id=? AND weekday=? ORDER BY starts_at');
        $hoursQ->execute([$barberId,(int)$day->format('w')]);
        $duration=(int)$service['duration_minutes'];
        $interval=max(5,min(60,(int)env_value('BOOKING_SLOT_INTERVAL_MINUTES','15')));
        $slots=[];
        foreach($hoursQ->fetchAll() as $hours) {
            $cursor=new DateTimeImmutable($date.' '.$hours['starts_at']);
            $finish=new DateTimeImmutable($date.' '.$hours['ends_at']);
            while($cursor->modify('+'.$duration.' minutes') <= $finish) {
                $end=$cursor->modify('+'.$duration.' minutes');
                $inBreak=false;
                if($hours['break_starts_at'] && $hours['break_ends_at']) {
                    $breakStart=new DateTimeImmutable($date.' '.$hours['break_starts_at']);
                    $breakEnd=new DateTimeImmutable($date.' '.$hours['break_ends_at']);
                    $inBreak=$cursor<$breakEnd && $end>$breakStart;
                }
                if(!$inBreak && $cursor>new DateTimeImmutable('now')) {
                    $timeOff=db()->prepare('SELECT id FROM barber_time_off WHERE barber_user_id=? AND starts_at<? AND ends_at>? LIMIT 1');
                    $timeOff->execute([$barberId,$end->format('Y-m-d H:i:s'),$cursor->format('Y-m-d H:i:s')]);
                    $overlap=db()->prepare("SELECT id FROM appointments WHERE barber_user_id=? AND status IN ('pending','confirmed') AND starts_at<? AND ends_at>? LIMIT 1");
                    $overlap->execute([$barberId,$end->format('Y-m-d H:i:s'),$cursor->format('Y-m-d H:i:s')]);
                    if(!$timeOff->fetch() && !$overlap->fetch()) $slots[]=$cursor->format('Y-m-d\\TH:i');
                }
                $cursor=$cursor->modify('+'.$interval.' minutes');
            }
        }
        respond(['ok'=>true,'slots'=>$slots]);
    } catch(Throwable $error) {
        error_log($error->getMessage());
        respond(['ok'=>false,'message'=>'Unable to calculate availability.'],500);
    }
}
if ($_SERVER['REQUEST_METHOD'] !== 'POST') respond(['ok'=>false,'message'=>'Method not allowed.'],405);
require_csrf();

try {
    if ($action === 'signup') {
        $name = trim((string)($_POST['name'] ?? ''));
        $email = strtolower(trim((string)($_POST['email'] ?? '')));
        $password = (string)($_POST['password'] ?? '');
        $phone = trim((string)($_POST['phone'] ?? ''));
        $language = (string)($_POST['language'] ?? 'fr');
        $smsConsent = isset($_POST['sms_consent']) ? 1 : 0;
        if (mb_strlen($name) < 2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($password) < 10) respond(['ok'=>false,'message'=>'Enter a valid name/email and a password of at least 10 characters.'],422);
        if (!in_array($language,['en','fr','ar'],true)) $language='fr';
        $stmt = db()->prepare("INSERT INTO users (role,full_name,email,phone,password_hash,preferred_language,sms_consent) VALUES ('client',?,?,?,?,?,?)");
        $stmt->execute([$name,$email,$phone ?: null,secure_password_hash($password),$language,$smsConsent]);
        $id=(int)db()->lastInsertId();
        login_user(['id'=>$id,'full_name'=>$name,'email'=>$email,'role'=>'client']);
        respond(['ok'=>true,'message'=>'Account created.','redirect'=>'?page=account']);
    }
    if ($action === 'signin') {
        $email=strtolower(trim((string)($_POST['email'] ?? '')));
        $password=(string)($_POST['password'] ?? '');
        $identityHash=hash('sha256',$email.'|'.(string)($_SERVER['REMOTE_ADDR'] ?? ''));
        $rate=db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE identity_hash=? AND attempted_at > DATE_SUB(NOW(), INTERVAL 15 MINUTE)');
        $rate->execute([$identityHash]);
        if ((int)$rate->fetchColumn() >= 8) respond(['ok'=>false,'message'=>'Too many sign-in attempts. Try again later.'],429);
        $stmt=db()->prepare('SELECT id,full_name,email,role,password_hash,is_active FROM users WHERE email=? LIMIT 1');
        $stmt->execute([$email]);
        $user=$stmt->fetch();
        if (!$user || !(int)$user['is_active'] || !password_verify($password,$user['password_hash'])) {
            $attempt=db()->prepare('INSERT INTO login_attempts (identity_hash) VALUES (?)');
            $attempt->execute([$identityHash]);
            respond(['ok'=>false,'message'=>'Email or password is incorrect.'],422);
        }
        if ($user['role']==='admin') {
            $mfa = db()->prepare('SELECT secret_nonce, secret_ciphertext, enabled FROM admin_mfa WHERE user_id = ? LIMIT 1');
            $mfa->execute([(int)$user['id']]);
            $record = $mfa->fetch();
            if (!$record || !(int)$record['enabled']) respond(['ok'=>false,'message'=>'Admin MFA is not configured. Contact the system owner.'],403);
            $secret = decrypt_admin_secret($record['secret_nonce'], $record['secret_ciphertext']);
            if (!verify_totp($secret, (string)($_POST['totp'] ?? ''))) {
                $attempt=db()->prepare('INSERT INTO login_attempts (identity_hash) VALUES (?)');
                $attempt->execute([$identityHash]);
                respond(['ok'=>false,'message'=>'The authenticator code is invalid.'],422);
            }
        }
        $clear=db()->prepare('DELETE FROM login_attempts WHERE identity_hash=?');
        $clear->execute([$identityHash]);
        if ($user['role']==='barber') respond(['ok'=>false,'message'=>'Barber profiles and schedules are managed by Admin; no separate Barber dashboard is provided.'],403);
        login_user($user);
        respond(['ok'=>true,'message'=>'Signed in.','redirect'=>$user['role']==='admin'?'?page=admin':'?page=account']);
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
    if ($action === 'booking_cancel') {
        $user=require_login();
        if ($user['role']!=='client') respond(['ok'=>false,'message'=>'Only Clients can cancel their own requests.'],403);
        $id=(int)($_POST['appointment_id'] ?? 0);
        $pdo=db();
        $pdo->beginTransaction();
        $q=$pdo->prepare('SELECT status FROM appointments WHERE id=? AND client_user_id=? FOR UPDATE');
        $q->execute([$id,(int)$user['id']]);
        $row=$q->fetch();
        if (!$row) { $pdo->rollBack(); respond(['ok'=>false,'message'=>'Appointment not found.'],404); }
        if ($row['status']!=='pending') { $pdo->rollBack(); respond(['ok'=>false,'message'=>'Only pending appointment requests can be cancelled here. Contact the shop for confirmed appointments.'],409); }
        $u=$pdo->prepare("UPDATE appointments SET status='cancelled' WHERE id=?");
        $u->execute([$id]);
        $h=$pdo->prepare("INSERT INTO appointment_status_history (appointment_id,changed_by,old_status,new_status) VALUES (?,?, 'pending','cancelled')");
        $h->execute([$id,(int)$user['id']]);
        $message='Your appointment request has been cancelled.';
        $notice=$pdo->prepare('INSERT IGNORE INTO notifications (user_id,channel,event_key,subject,body,dedupe_key) VALUES (?,?,?,?,?,?)');
        $notice->execute([(int)$user['id'],'in_app','booking_cancelled','Appointment cancelled',$message,'appointment:'.$id.':cancelled']);
        $notice->execute([(int)$user['id'],'email','booking_cancelled','LAMARTI appointment cancelled',$message,'appointment:'.$id.':cancelled']);
        $pdo->commit();
        respond(['ok'=>true,'message'=>'Pending appointment cancelled.']);
    }
    if ($action === 'notification_read') {
        $user=require_login();
        $id=(int)($_POST['notification_id'] ?? 0);
        $stmt=db()->prepare("UPDATE notifications SET delivery_status='read' WHERE id=? AND user_id=? AND channel='in_app'");
        $stmt->execute([$id,(int)$user['id']]);
        respond(['ok'=>true,'message'=>'Notification marked as read.']);
    }
    if ($action === 'community_comment') {
        $user=require_login();
        $postId=(int)($_POST['post_id'] ?? 0);
        $body=trim((string)($_POST['body'] ?? ''));
        if ($postId<1 || $body==='' || mb_strlen($body)>2000) respond(['ok'=>false,'message'=>'Enter a valid comment.'],422);
        $check=db()->prepare("SELECT id FROM community_posts WHERE id=? AND status='published'");
        $check->execute([$postId]);
        if (!$check->fetch()) respond(['ok'=>false,'message'=>'Post not found.'],404);
        $stmt=db()->prepare('INSERT INTO community_comments (post_id,author_user_id,body) VALUES (?,?,?)');
        $stmt->execute([$postId,(int)$user['id'],$body]);
        respond(['ok'=>true,'message'=>'Comment added.']);
    }
    if ($action === 'community_reaction') {
        $user=require_login();
        $postId=(int)($_POST['post_id'] ?? 0);
        $reaction=(string)($_POST['reaction'] ?? 'like');
        if ($postId<1 || !in_array($reaction,['like','love','fire'],true)) respond(['ok'=>false,'message'=>'Invalid reaction.'],422);
        $check=db()->prepare("SELECT id FROM community_posts WHERE id=? AND status='published'");
        $check->execute([$postId]);
        if (!$check->fetch()) respond(['ok'=>false,'message'=>'Post not found.'],404);
        $existing=db()->prepare('SELECT reaction FROM community_reactions WHERE post_id=? AND user_id=?');
        $existing->execute([$postId,(int)$user['id']]);
        if ($existing->fetch()) {
            $del=db()->prepare('DELETE FROM community_reactions WHERE post_id=? AND user_id=?');
            $del->execute([$postId,(int)$user['id']]);
            respond(['ok'=>true,'message'=>'Reaction removed.']);
        }
        $ins=db()->prepare('INSERT INTO community_reactions (post_id,user_id,reaction) VALUES (?,?,?)');
        $ins->execute([$postId,(int)$user['id'],$reaction]);
        respond(['ok'=>true,'message'=>'Reaction added.']);
    }
    if ($action === 'community_report') {
        $user=require_login();
        $postId=(int)($_POST['post_id'] ?? 0);
        $reason=trim((string)($_POST['reason'] ?? ''));
        if ($postId<1 || mb_strlen($reason)<5 || mb_strlen($reason)>500) respond(['ok'=>false,'message'=>'Please provide a short report reason.'],422);
        $stmt=db()->prepare("INSERT INTO community_reports (post_id,reporter_user_id,reason) SELECT id,?,? FROM community_posts WHERE id=? AND status='published'");
        $stmt->execute([(int)$user['id'],$reason,$postId]);
        if (!$stmt->rowCount()) respond(['ok'=>false,'message'=>'Post not found.'],404);
        respond(['ok'=>true,'message'=>'Report sent to Admin moderation.']);
    }
    if ($action === 'community_share') {
        $postId=(int)($_POST['post_id'] ?? 0);
        $stmt=db()->prepare("UPDATE community_posts SET share_count=share_count+1 WHERE id=? AND status='published'");
        $stmt->execute([$postId]);
        if (!$stmt->rowCount()) respond(['ok'=>false,'message'=>'Post not found.'],404);
        respond(['ok'=>true,'message'=>'Share recorded.']);
    }
    if ($action === 'media_upload') {
        $user=require_login();
        $category=(string)($_POST['category'] ?? '');
        $allowedCategories=['photo','before_after','tutorial','video'];
        if (!in_array($category,$allowedCategories,true)) respond(['ok'=>false,'message'=>'Choose a valid media category.'],422);
        if (!isset($_FILES['media']) || $_FILES['media']['error']!==UPLOAD_ERR_OK) respond(['ok'=>false,'message'=>'Choose a file to upload.'],422);
        $file=$_FILES['media'];
        $isVideo=$category==='video';
        $maxSize=$isVideo?52428800:12582912;
        if ($file['size']<1 || $file['size']>$maxSize) respond(['ok'=>false,'message'=>'File size exceeds the allowed limit.'],422);
        $finfo=new finfo(FILEINFO_MIME_TYPE);
        $mime=$finfo->file($file['tmp_name']);
        $allowedMimes=$isVideo?['video/mp4'=>'mp4','video/webm'=>'webm']:['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp'];
        if (!isset($allowedMimes[$mime])) respond(['ok'=>false,'message'=>'This file type is not allowed.'],422);
        if (!$isVideo) {
            $imageInfo=@getimagesize($file['tmp_name']);
            if (!$imageInfo || $imageInfo[0]>6000 || $imageInfo[1]>6000) respond(['ok'=>false,'message'=>'Image dimensions are invalid or too large.'],422);
        }
        $storage=dirname(__DIR__).'/storage/media';
        if (!is_dir($storage) && !mkdir($storage,0700,true) && !is_dir($storage)) respond(['ok'=>false,'message'=>'Media storage is unavailable.'],500);
        $key=bin2hex(random_bytes(24)).'.'.$allowedMimes[$mime];
        if (!move_uploaded_file($file['tmp_name'],$storage.'/'.$key)) respond(['ok'=>false,'message'=>'Unable to store uploaded media.'],500);
        $status=$user['role']==='admin'?'published':'pending';
        $stmt=db()->prepare('INSERT INTO media_items (owner_user_id,category,storage_key,mime_type,file_size,visibility,status) VALUES (?,?,?,?,?,\'public\',?)');
        $stmt->execute([(int)$user['id'],$category,$key,$mime,(int)$file['size'],$status]);
        $mediaId=(int)db()->lastInsertId();
        $body=trim((string)($_POST['body'] ?? ''));
        if ($body!=='') {
            $postType=$category==='photo'?'photo':($category==='video'?'video':$category);
            $postStatus=$user['role']==='admin'?'published':'pending';
            $post=db()->prepare('INSERT INTO community_posts (author_user_id,body,post_type,status) VALUES (?,?,?,?)');
            $post->execute([(int)$user['id'],$body,$postType,$postStatus]);
            $postId=(int)db()->lastInsertId();
            $link=db()->prepare('INSERT INTO community_post_media (post_id,media_id) VALUES (?,?)');
            $link->execute([$postId,$mediaId]);
        }
        respond(['ok'=>true,'message'=>$status==='published'?'Media uploaded and published.':'Media uploaded and waiting for Admin moderation.']);
    }
    if ($action === 'community') {
        $user=require_login();
        $body=trim((string)($_POST['body'] ?? ''));
        if ($body==='' || mb_strlen($body)>5000) respond(['ok'=>false,'message'=>'Write a post (maximum 5000 characters).'],422);
        $stmt=db()->prepare("INSERT INTO community_posts (author_user_id,body,post_type,status) VALUES (?,?,'text','pending')");
        $stmt->execute([(int)$user['id'],$body]);
        respond(['ok'=>true,'message'=>'Your post was submitted for Admin moderation.']);
    }
    if (str_starts_with($action, 'admin_')) {
        $admin = require_role('admin');
        if ($action === 'admin_create_service') {
            $nameFr = trim((string)($_POST['name_fr'] ?? ''));
            $nameEn = trim((string)($_POST['name_en'] ?? ''));
            $nameAr = trim((string)($_POST['name_ar'] ?? ''));
            $descriptionFr = trim((string)($_POST['description_fr'] ?? ''));
            $price = filter_var($_POST['price'] ?? null, FILTER_VALIDATE_FLOAT);
            $duration = filter_var($_POST['duration_minutes'] ?? null, FILTER_VALIDATE_INT);
            if ($nameFr==='' || $nameEn==='' || $nameAr==='' || $price===false || $price<0 || $duration===false || $duration<5 || $duration>600) {
                respond(['ok'=>false,'message'=>'Complete all service names and enter a valid price and duration.'],422);
            }
            $stmt=db()->prepare('INSERT INTO services (name_en,name_fr,name_ar,description_fr,price,duration_minutes,is_active) VALUES (?,?,?,?,?,?,1)');
            $stmt->execute([$nameEn,$nameFr,$nameAr,$descriptionFr,$price,$duration]);
            audit('service.created','service',(int)db()->lastInsertId());
            respond(['ok'=>true,'message'=>'Service created.']);
        }
        if ($action === 'admin_create_barber') {
            $name=trim((string)($_POST['full_name'] ?? ''));
            $email=strtolower(trim((string)($_POST['email'] ?? '')));
            $bio=trim((string)($_POST['bio'] ?? ''));
            $weekday=filter_var($_POST['weekday'] ?? null,FILTER_VALIDATE_INT);
            $start=trim((string)($_POST['starts_at'] ?? ''));
            $end=trim((string)($_POST['ends_at'] ?? ''));
            if (mb_strlen($name)<2 || !filter_var($email,FILTER_VALIDATE_EMAIL) || $weekday===false || $weekday<0 || $weekday>6 || !preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/',$start) || !preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/',$end) || $start >= $end) {
                respond(['ok'=>false,'message'=>'Enter a valid Barber name, email and weekly working hours.'],422);
            }
            $pdo=db();
            $pdo->beginTransaction();
            $stmt=$pdo->prepare("INSERT INTO users (role,full_name,email,password_hash,preferred_language) VALUES ('barber',?,?,?,'fr')");
            $stmt->execute([$name,$email,secure_password_hash(bin2hex(random_bytes(32)))]);
            $barberId=(int)$pdo->lastInsertId();
            $profile=$pdo->prepare('INSERT INTO barber_profiles (user_id,display_name,bio) VALUES (?,?,?)');
            $profile->execute([$barberId,$name,$bio]);
            $hours=$pdo->prepare('INSERT INTO barber_hours (barber_user_id,weekday,starts_at,ends_at) VALUES (?,?,?,?)');
            $hours->execute([$barberId,$weekday,$start.':00',$end.':00']);
            $pdo->commit();
            audit('barber.created','barber',$barberId);
            respond(['ok'=>true,'message'=>'Barber profile and first weekly schedule created.']);
        }
        if ($action === 'admin_update_service') {
            $id=(int)($_POST['service_id'] ?? 0);
            $price=filter_var($_POST['price'] ?? null,FILTER_VALIDATE_FLOAT);
            $duration=filter_var($_POST['duration_minutes'] ?? null,FILTER_VALIDATE_INT);
            $active=isset($_POST['is_active'])?1:0;
            if ($id<1 || $price===false || $price<0 || $duration===false || $duration<5 || $duration>600) respond(['ok'=>false,'message'=>'Enter a valid price and duration.'],422);
            $stmt=db()->prepare('UPDATE services SET price=?,duration_minutes=?,is_active=? WHERE id=?');
            $stmt->execute([$price,$duration,$active,$id]);
            audit('service.updated','service',$id);
            respond(['ok'=>true,'message'=>'Service settings updated.']);
        }
        if ($action === 'admin_add_barber_hours') {
            $barberId=(int)($_POST['barber_id'] ?? 0);
            $weekday=filter_var($_POST['weekday'] ?? null,FILTER_VALIDATE_INT);
            $start=trim((string)($_POST['starts_at'] ?? ''));
            $end=trim((string)($_POST['ends_at'] ?? ''));
            $breakStart=trim((string)($_POST['break_starts_at'] ?? ''));
            $breakEnd=trim((string)($_POST['break_ends_at'] ?? ''));
            if ($barberId<1 || $weekday===false || $weekday<0 || $weekday>6 || !preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/',$start) || !preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/',$end) || $start >= $end) respond(['ok'=>false,'message'=>'Enter valid weekly hours.'],422);
            if (($breakStart==='') !== ($breakEnd==='') || ($breakStart!=='' && (!preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/',$breakStart) || !preg_match('/^([01]\\d|2[0-3]):[0-5]\\d$/',$breakEnd) || $breakStart >= $breakEnd || $breakStart < $start || $breakEnd > $end))) respond(['ok'=>false,'message'=>'Break times must be inside the working hours.'],422);
            $check=db()->prepare("SELECT id FROM users WHERE id=? AND role='barber' AND is_active=1");
            $check->execute([$barberId]);
            if (!$check->fetch()) respond(['ok'=>false,'message'=>'Barber not found.'],404);
            $stmt=db()->prepare('INSERT INTO barber_hours (barber_user_id,weekday,starts_at,ends_at,break_starts_at,break_ends_at) VALUES (?,?,?,?,?,?)');
            $stmt->execute([$barberId,$weekday,$start.':00',$end.':00',$breakStart!==''?$breakStart.':00':null,$breakEnd!==''?$breakEnd.':00':null]);
            audit('barber.hours_added','barber',$barberId);
            respond(['ok'=>true,'message'=>'Weekly schedule saved.']);
        }
        if ($action === 'admin_add_time_off') {
            $barberId=(int)($_POST['barber_id'] ?? 0);
            $start=str_replace('T',' ',trim((string)($_POST['starts_at'] ?? '')));
            $end=str_replace('T',' ',trim((string)($_POST['ends_at'] ?? '')));
            try { $startAt=new DateTimeImmutable($start); $endAt=new DateTimeImmutable($end); } catch (Throwable) { respond(['ok'=>false,'message'=>'Enter valid time-off dates.'],422); }
            if ($barberId<1 || $endAt <= $startAt) respond(['ok'=>false,'message'=>'The end must be after the start.'],422);
            $check=db()->prepare("SELECT id FROM users WHERE id=? AND role='barber'");
            $check->execute([$barberId]);
            if (!$check->fetch()) respond(['ok'=>false,'message'=>'Barber not found.'],404);
            $stmt=db()->prepare('INSERT INTO barber_time_off (barber_user_id,starts_at,ends_at,reason) VALUES (?,?,?,?)');
            $stmt->execute([$barberId,$startAt->format('Y-m-d H:i:s'),$endAt->format('Y-m-d H:i:s'),trim((string)($_POST['reason'] ?? ''))]);
            audit('barber.time_off_added','barber',$barberId);
            respond(['ok'=>true,'message'=>'Barber time off saved.']);
        }
        if ($action === 'admin_appointment_status') {
            $id=(int)($_POST['appointment_id'] ?? 0);
            $status=(string)($_POST['status'] ?? '');
            $allowed=['confirmed','completed','cancelled','no_show'];
            if ($id<1 || !in_array($status,$allowed,true)) respond(['ok'=>false,'message'=>'Invalid appointment update.'],422);
            $pdo=db();
            $pdo->beginTransaction();
            $q=$pdo->prepare('SELECT status,client_user_id FROM appointments WHERE id=? FOR UPDATE');
            $q->execute([$id]);
            $row=$q->fetch();
            if (!$row) { $pdo->rollBack(); respond(['ok'=>false,'message'=>'Appointment not found.'],404); }
            $oldStatus=$row['status'];
            if ($oldStatus==='cancelled' || $oldStatus==='completed' || $oldStatus==='no_show') {
                $pdo->rollBack();
                respond(['ok'=>false,'message'=>'This appointment is already closed.'],409);
            }
            $u=$pdo->prepare('UPDATE appointments SET status=? WHERE id=?');
            $u->execute([$status,$id]);
            $h=$pdo->prepare('INSERT INTO appointment_status_history (appointment_id,changed_by,old_status,new_status) VALUES (?,?,?,?)');
            $h->execute([$id,(int)$admin['id'],$oldStatus,$status]);
            $clientQ=$pdo->prepare('SELECT phone,sms_consent FROM users WHERE id=?');
            $clientQ->execute([(int)$row['client_user_id']]);
            $client=$clientQ->fetch();
            $message='Your LAMARTI appointment status is now: '.$status.'.';
            $dedupe='appointment:'.$id.':'.$status;
            $notice=$pdo->prepare('INSERT IGNORE INTO notifications (user_id,channel,event_key,subject,body,dedupe_key) VALUES (?,?,?,?,?,?)');
            $notice->execute([(int)$row['client_user_id'],'in_app','booking_'.$status,'Appointment update',$message,$dedupe]);
            $notice->execute([(int)$row['client_user_id'],'email','booking_'.$status,'LAMARTI appointment update',$message,$dedupe]);
            if ($client && (int)$client['sms_consent']===1 && !empty($client['phone'])) {
                $notice->execute([(int)$row['client_user_id'],'sms','booking_'.$status,null,$message,$dedupe]);
            }
            $pdo->commit();
            audit('appointment.status_changed','appointment',$id);
            respond(['ok'=>true,'message'=>'Appointment status updated.']);
        }
        if ($action === 'admin_moderate_post') {
            $id=(int)($_POST['post_id'] ?? 0);
            $status=(string)($_POST['status'] ?? '');
            if ($id<1 || !in_array($status,['published','hidden','removed'],true)) respond(['ok'=>false,'message'=>'Invalid moderation action.'],422);
            $stmt=db()->prepare('UPDATE community_posts SET status=? WHERE id=?');
            $stmt->execute([$status,$id]);
            if (!$stmt->rowCount()) respond(['ok'=>false,'message'=>'Post not found or unchanged.'],404);
            audit('community.post_moderated','community_post',$id);
            respond(['ok'=>true,'message'=>'Community post moderation saved.']);
        }
        if ($action === 'admin_media_status') {
            $id=(int)($_POST['media_id'] ?? 0);
            $status=(string)($_POST['status'] ?? '');
            if ($id<1 || !in_array($status,['published','hidden','removed'],true)) respond(['ok'=>false,'message'=>'Invalid media moderation action.'],422);
            $stmt=db()->prepare('UPDATE media_items SET status=? WHERE id=?');
            $stmt->execute([$status,$id]);
            if (!$stmt->rowCount()) respond(['ok'=>false,'message'=>'Media not found or unchanged.'],404);
            audit('media.moderated','media_item',$id);
            respond(['ok'=>true,'message'=>'Media moderation saved.']);
        }
        if ($action === 'admin_contact_status') {
            $id=(int)($_POST['message_id'] ?? 0);
            $status=(string)($_POST['status'] ?? '');
            if ($id<1 || !in_array($status,['read','closed'],true)) respond(['ok'=>false,'message'=>'Invalid contact status.'],422);
            $stmt=db()->prepare('UPDATE contact_messages SET status=? WHERE id=?');
            $stmt->execute([$status,$id]);
            audit('contact.status_changed','contact_message',$id);
            respond(['ok'=>true,'message'=>'Contact message status updated.']);
        }
    }
    respond(['ok'=>false,'message'=>'Unknown action.'],404);
} catch (PDOException $error) {
    if ($error->getCode()==='23000') respond(['ok'=>false,'message'=>'This email is already registered or the requested record conflicts.'],409);
    error_log($error->getMessage());
    respond(['ok'=>false,'message'=>'A server/database error occurred. Check the local setup.'],500);
} catch (Throwable $error) {
    respond(['ok'=>false,'message'=>$error->getMessage()],422);
}
