<?php
declare(strict_types=1);

require __DIR__ . '/../app/bootstrap.php';
require __DIR__ . '/../app/Booking.php';

$pdo=db();
$token=bin2hex(random_bytes(6));
$clientEmail='client-'.$token.'@example.invalid';
$barberEmail='barber-'.$token.'@example.invalid';

$client=$pdo->prepare("INSERT INTO users (role,full_name,email,password_hash) VALUES ('client','Smoke Client',?,?)");
$client->execute([$clientEmail,secure_password_hash('Smoke-Test-Password-2026')]);
$clientId=(int)$pdo->lastInsertId();

$barber=$pdo->prepare("INSERT INTO users (role,full_name,email,password_hash) VALUES ('barber','Smoke Barber',?,?)");
$barber->execute([$barberEmail,secure_password_hash(bin2hex(random_bytes(24)))]);
$barberId=(int)$pdo->lastInsertId();

$profile=$pdo->prepare('INSERT INTO barber_profiles (user_id,display_name) VALUES (?,?)');
$profile->execute([$barberId,'Smoke Barber']);

$service=$pdo->prepare("INSERT INTO services (name_en,name_fr,name_ar,price,duration_minutes,is_active) VALUES ('Smoke Cut','Coupe test','قص تجريبي',100,30,1)");
$service->execute();
$serviceId=(int)$pdo->lastInsertId();

$date=(new DateTimeImmutable('tomorrow 10:00'))->format('Y-m-d');
$weekday=(int)(new DateTimeImmutable($date))->format('w');
$hours=$pdo->prepare('INSERT INTO barber_hours (barber_user_id,weekday,starts_at,ends_at) VALUES (?,?,\'09:00:00\',\'18:00:00\')');
$hours->execute([$barberId,$weekday]);

$starts=$date.' 10:00';
$appointmentId=create_booking($clientId,$barberId,$serviceId,$starts);
$check=$pdo->prepare('SELECT status,payment_method FROM appointments WHERE id=?');
$check->execute([$appointmentId]);
$appointment=$check->fetch();
if (!$appointment || $appointment['status']!=='pending' || $appointment['payment_method']!=='cash_at_shop') {
    throw new RuntimeException('Booking persistence or cash-only rule failed.');
}

$overlapRejected=false;
try {
    create_booking($clientId,$barberId,$serviceId,$starts);
} catch (RuntimeException $error) {
    $overlapRejected=str_contains($error->getMessage(),'booked');
}
if (!$overlapRejected) throw new RuntimeException('Overlapping booking was not rejected.');

$pdo->prepare('DELETE FROM appointments WHERE id=?')->execute([$appointmentId]);
$pdo->prepare('DELETE FROM services WHERE id=?')->execute([$serviceId]);
$pdo->prepare('DELETE FROM users WHERE id IN (?,?)')->execute([$barberId,$clientId]);

echo "LAMARTI MySQL booking integration checks passed.\n";
