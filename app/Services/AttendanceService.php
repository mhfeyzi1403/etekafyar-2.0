<?php
declare(strict_types=1);

namespace Etekafyar\Services;

use PDO;
use RuntimeException;
use Throwable;

final class AttendanceService
{
    public function __construct(private PDO $db) {}

    public function recordByQr(string $publicId, string $event, int $actorId, ?int $allowedMosqueId = null): array
    {
        if (!in_array($event, ['check_in','check_out','present','absent'], true)) {
            throw new RuntimeException('نوع عملیات حضور نامعتبر است.');
        }

        $this->db->beginTransaction();
        try {
            $sql = 'SELECT a.id,a.period_id,a.mosque_id,a.first_name,a.last_name,a.registration_status
                    FROM attendees a
                    WHERE a.public_id=:public_id AND a.deleted_at IS NULL LIMIT 1 FOR UPDATE';
            $stmt = $this->db->prepare($sql);
            $stmt->execute(['public_id' => $publicId]);
            $attendee = $stmt->fetch();
            if (!$attendee) throw new RuntimeException('کارت یا شناسه معتکف پیدا نشد.');
            if ($allowedMosqueId !== null && (int)$attendee['mosque_id'] !== $allowedMosqueId) {
                throw new RuntimeException('این پرونده متعلق به مسجد دیگری است.');
            }
            if ($attendee['registration_status'] !== 'approved') {
                throw new RuntimeException('ثبت‌نام این فرد هنوز تأیید نشده است.');
            }

            $last = $this->db->prepare(
                'SELECT event_type FROM attendance_logs WHERE attendee_id=:attendee ORDER BY recorded_at DESC, id DESC LIMIT 1'
            );
            $last->execute(['attendee' => (int)$attendee['id']]);
            $lastEvent = $last->fetchColumn();

            if ($event === 'check_in' && $lastEvent === 'check_in') {
                throw new RuntimeException('ورود این معتکف قبلاً ثبت شده است.');
            }
            if ($event === 'check_out' && $lastEvent !== 'check_in') {
                throw new RuntimeException('برای این معتکف ورود فعالی ثبت نشده است.');
            }

            $insert = $this->db->prepare(
                'INSERT INTO attendance_logs (attendee_id, period_id, mosque_id, event_type, recorded_by)
                 VALUES (:attendee, :period, :mosque, :event, :actor)'
            );
            $insert->execute([
                'attendee' => (int)$attendee['id'],
                'period' => (int)$attendee['period_id'],
                'mosque' => (int)$attendee['mosque_id'],
                'event' => $event,
                'actor' => $actorId,
            ]);
            $this->db->commit();
            return $attendee + ['event_type' => $event, 'recorded_at' => date(DATE_ATOM)];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }
}
