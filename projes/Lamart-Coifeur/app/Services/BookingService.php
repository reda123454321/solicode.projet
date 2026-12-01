<?php
declare(strict_types=1);

namespace Lamarti\Services;

use DateTimeImmutable;
use Lamarti\Database\Connection;
use PDO;
use RuntimeException;
use Throwable;

/**
 * Creates bookings only after rechecking all availability rules on the server.
 * A row lock on the Barber profile serializes competing bookings for that Barber.
 */
final class BookingService
{
    public static function create(int $clientId, array $input): array
    {
        $barberId = filter_var($input['barber_id'] ?? null, FILTER_VALIDATE_INT);
        $serviceId = filter_var($input['service_id'] ?? null, FILTER_VALIDATE_INT);
        $startsAtRaw = trim((string) ($input['starts_at'] ?? ''));
        $note = trim((string) ($input['client_note'] ?? ''));

        if (!$barberId || !$serviceId || $startsAtRaw === '') {
            throw new RuntimeException('Choose a service, a Barber and an appointment time.');
        }

        if (mb_strlen($note) > 1000) {
            throw new RuntimeException('The appointment note is too long.');
        }

        $startsAt = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $startsAtRaw);
        $errors = DateTimeImmutable::getLastErrors();

        if (!$startsAt || ($errors !== false && ($errors['warning_count'] > 0 || $errors['error_count'] > 0))) {
            throw new RuntimeException('Use the date and time format YYYY-MM-DD HH:MM:SS.');
        }

        if ($startsAt <= new DateTimeImmutable('now')) {
            throw new RuntimeException('Choose an appointment in the future.');
        }

        $pdo = Connection::get();

        try {
            $pdo->beginTransaction();

            // Lock the Barber row so two requests cannot book the same slot concurrently.
            $barberQuery = $pdo->prepare(
                'SELECT id FROM barber_profiles WHERE id = :id AND is_active = 1 FOR UPDATE'
            );
            $barberQuery->execute(['id' => $barberId]);

            if (!$barberQuery->fetchColumn()) {
                throw new RuntimeException('This Barber is not currently available.');
            }

            $serviceQuery = $pdo->prepare(
                'SELECT id, duration_minutes, buffer_minutes
                 FROM services WHERE id = :id AND is_active = 1 LIMIT 1'
            );
            $serviceQuery->execute(['id' => $serviceId]);
            $service = $serviceQuery->fetch(PDO::FETCH_ASSOC);

            if (!$service || empty($service['duration_minutes'])) {
                throw new RuntimeException('This service is not ready for online booking.');
            }

            $duration = (int) $service['duration_minutes'] + (int) $service['buffer_minutes'];
            $endsAt = $startsAt->modify('+' . $duration . ' minutes');
            $weekday = (int) $startsAt->format('N');
            $startTime = $startsAt->format('H:i:s');
            $endTime = $endsAt->format('H:i:s');

            $schedule = $pdo->prepare(
                'SELECT 1 FROM barber_availability
                 WHERE barber_id = :barber AND weekday = :weekday AND is_available = 1
                   AND starts_at <= :starts AND ends_at >= :ends LIMIT 1'
            );
            $schedule->execute([
                'barber' => $barberId,
                'weekday' => $weekday,
                'starts' => $startTime,
                'ends' => $endTime,
            ]);

            if (!$schedule->fetchColumn()) {
                throw new RuntimeException('The selected time is outside this Barber\'s working hours.');
            }

            $timeOff = $pdo->prepare(
                'SELECT 1 FROM barber_time_off
                 WHERE barber_id = :barber AND starts_at < :ends AND ends_at > :starts LIMIT 1'
            );
            $timeOff->execute([
                'barber' => $barberId,
                'starts' => $startsAt->format('Y-m-d H:i:s'),
                'ends' => $endsAt->format('Y-m-d H:i:s'),
            ]);

            if ($timeOff->fetchColumn()) {
                throw new RuntimeException('The Barber is unavailable during that period.');
            }

            $conflict = $pdo->prepare(
                'SELECT 1 FROM appointments
                 WHERE barber_id = :barber
                   AND status IN (\'pending\', \'confirmed\')
                   AND starts_at < :ends AND ends_at > :starts
                 LIMIT 1'
            );
            $conflict->execute([
                'barber' => $barberId,
                'starts' => $startsAt->format('Y-m-d H:i:s'),
                'ends' => $endsAt->format('Y-m-d H:i:s'),
            ]);

            if ($conflict->fetchColumn()) {
                throw new RuntimeException('This time slot has just been taken. Please choose another time.');
            }

            $insert = $pdo->prepare(
                'INSERT INTO appointments
                    (client_id, barber_id, service_id, starts_at, ends_at, status, payment_method, payment_status, client_note)
                 VALUES
                    (:client, :barber, :service, :starts, :ends, \'pending\', \'cash_at_shop\', \'unpaid\', :note)'
            );
            $insert->execute([
                'client' => $clientId,
                'barber' => $barberId,
                'service' => $serviceId,
                'starts' => $startsAt->format('Y-m-d H:i:s'),
                'ends' => $endsAt->format('Y-m-d H:i:s'),
                'note' => $note !== '' ? $note : null,
            ]);

            $appointmentId = (int) $pdo->lastInsertId();

            $history = $pdo->prepare(
                'INSERT INTO appointment_status_history (appointment_id, changed_by, old_status, new_status)
                 VALUES (:appointment, :actor, NULL, \'pending\')'
            );
            $history->execute(['appointment' => $appointmentId, 'actor' => $clientId]);

            // Queue in-app and email notices. SMS is queued only after explicit Client consent.
            $channels = ['in_app', 'email'];
            $consentQuery = $pdo->prepare('SELECT sms_consent, phone FROM users WHERE id = :id');
            $consentQuery->execute(['id' => $clientId]);
            $clientContact = $consentQuery->fetch(PDO::FETCH_ASSOC);

            if ($clientContact && (int) $clientContact['sms_consent'] === 1 && !empty($clientContact['phone'])) {
                $channels[] = 'sms';
            }

            foreach ($channels as $channel) {
                $notification = $pdo->prepare(
                    'INSERT INTO notifications (user_id, channel, event_key, payload, deduplication_key)
                     VALUES (:user, :channel, \'booking_created\', :payload, :dedupe)'
                );
                $notification->execute([
                    'user' => $clientId,
                    'channel' => $channel,
                    'payload' => json_encode(['appointment_id' => $appointmentId], JSON_THROW_ON_ERROR),
                    'dedupe' => 'booking-created-' . $appointmentId . '-' . $channel,
                ]);
            }

            $pdo->commit();

            return [
                'id' => $appointmentId,
                'status' => 'pending',
                'payment_method' => 'cash_at_shop',
                'payment_status' => 'unpaid',
                'starts_at' => $startsAt->format('Y-m-d H:i:s'),
                'ends_at' => $endsAt->format('Y-m-d H:i:s'),
            ];
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $exception;
        }
    }
}
