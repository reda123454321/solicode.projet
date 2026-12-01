<?php
declare(strict_types=1);

/* Transactional booking with a barber row lock and server-side schedule checks. */
function create_booking(int $clientId, int $barberId, int $serviceId, string $start, string $note = ''): int {
    $pdo = db();
    $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare("SELECT id FROM users WHERE id = ? AND role = 'barber' AND is_active = 1 FOR UPDATE");
        $lock->execute([$barberId]);
        if (!$lock->fetch()) throw new RuntimeException('The selected barber is unavailable.');

        $serviceQuery = $pdo->prepare('SELECT duration_minutes FROM services WHERE id = ? AND is_active = 1');
        $serviceQuery->execute([$serviceId]);
        $service = $serviceQuery->fetch();
        if (!$service) throw new RuntimeException('The selected service is unavailable.');

        $startAt = new DateTimeImmutable($start);
        if ($startAt <= new DateTimeImmutable('now')) throw new RuntimeException('Choose a future appointment time.');
        $endAt = $startAt->modify('+' . (int)$service['duration_minutes'] . ' minutes');

        $hours = $pdo->prepare('SELECT starts_at, ends_at, break_starts_at, break_ends_at FROM barber_hours WHERE barber_user_id = ? AND weekday = ?');
        $hours->execute([$barberId, (int)$startAt->format('w')]);
        $valid = false;
        foreach ($hours->fetchAll() as $row) {
            $day = $startAt->format('Y-m-d');
            $workStart = new DateTimeImmutable($day . ' ' . $row['starts_at']);
            $workEnd = new DateTimeImmutable($day . ' ' . $row['ends_at']);
            $inHours = $startAt >= $workStart && $endAt <= $workEnd;
            $inBreak = false;
            if ($row['break_starts_at'] && $row['break_ends_at']) {
                $breakStart = new DateTimeImmutable($day . ' ' . $row['break_starts_at']);
                $breakEnd = new DateTimeImmutable($day . ' ' . $row['break_ends_at']);
                $inBreak = $startAt < $breakEnd && $endAt > $breakStart;
            }
            if ($inHours && !$inBreak) { $valid = true; break; }
        }
        if (!$valid) throw new RuntimeException('This time is outside the barber schedule.');

        $timeOff = $pdo->prepare('SELECT id FROM barber_time_off WHERE barber_user_id = ? AND starts_at < ? AND ends_at > ? LIMIT 1');
        $timeOff->execute([$barberId, $endAt->format('Y-m-d H:i:s'), $startAt->format('Y-m-d H:i:s')]);
        if ($timeOff->fetch()) throw new RuntimeException('The barber is unavailable at this time.');

        $overlap = $pdo->prepare("SELECT id FROM appointments WHERE barber_user_id = ? AND status IN ('pending','confirmed') AND starts_at < ? AND ends_at > ? LIMIT 1");
        $overlap->execute([$barberId, $endAt->format('Y-m-d H:i:s'), $startAt->format('Y-m-d H:i:s')]);
        if ($overlap->fetch()) throw new RuntimeException('This time has just been booked. Please choose another slot.');

        $insert = $pdo->prepare("INSERT INTO appointments (client_user_id, barber_user_id, service_id, starts_at, ends_at, status, payment_method, client_note) VALUES (?, ?, ?, ?, ?, 'pending', 'cash_at_shop', ?)");
        $insert->execute([$clientId, $barberId, $serviceId, $startAt->format('Y-m-d H:i:s'), $endAt->format('Y-m-d H:i:s'), $note]);
        $id = (int)$pdo->lastInsertId();
        $history = $pdo->prepare("INSERT INTO appointment_status_history (appointment_id, changed_by, old_status, new_status) VALUES (?, ?, NULL, 'pending')");
        $history->execute([$id, $clientId]);
        /* Queue notification records; delivery workers/providers are configured separately. */
        $clientQuery = $pdo->prepare('SELECT full_name,email,phone,sms_consent,preferred_language FROM users WHERE id=?');
        $clientQuery->execute([$clientId]);
        $client = $clientQuery->fetch();
        if ($client) {
            $message = 'Your LAMARTI appointment request has been received and is pending Admin confirmation.';
            $dedupe = 'appointment:' . $id . ':created';
            $notice = $pdo->prepare("INSERT IGNORE INTO notifications (user_id,channel,event_key,subject,body,dedupe_key) VALUES (?,?,?,?,?,?)");
            $notice->execute([$clientId,'in_app','booking_created','Appointment request',$message,$dedupe]);
            $notice->execute([$clientId,'email','booking_created','LAMARTI appointment request',$message,$dedupe]);
            if ((int)$client['sms_consent'] === 1 && !empty($client['phone'])) {
                $notice->execute([$clientId,'sms','booking_created',null,$message,$dedupe]);
            }
        }

        $pdo->commit();
        return $id;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $error;
    }
}
