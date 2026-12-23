<?php
declare(strict_types=1);

namespace Etekafyar\Services;

use PDO;
use RuntimeException;
use Throwable;

final class RegistrationService
{
    public function __construct(private PDO $db) {}

    /**
     * Registers one attendee or a group in one transaction.
     * Possible duplicates are returned as warnings; they are never silently blocked.
     */
    public function createBatch(int $periodId, int $mosqueId, array $people, ?string $groupName, ?int $actorId): array
    {
        if ($periodId < 1 || $mosqueId < 1 || count($people) < 1 || count($people) > 100) {
            throw new RuntimeException('اطلاعات ثبت‌نام معتبر نیست.');
        }

        foreach ($people as $person) {
            if (trim((string)($person['first_name'] ?? '')) === '' || trim((string)($person['last_name'] ?? '')) === '') {
                throw new RuntimeException('نام و نام خانوادگی همه افراد الزامی است.');
            }
        }

        $this->db->beginTransaction();
        try {
            $scope = $this->db->prepare(
                'SELECT mp.capacity AS period_capacity, m.capacity AS mosque_capacity,
                        p.status, p.registration_opens_at, p.registration_closes_at
                 FROM mosque_periods mp
                 INNER JOIN mosques m ON m.id = mp.mosque_id
                 INNER JOIN retreat_periods p ON p.id = mp.period_id
                 WHERE mp.mosque_id = :mosque AND mp.period_id = :period AND m.status = "active"
                 FOR UPDATE'
            );
            $scope->execute(['mosque' => $mosqueId, 'period' => $periodId]);
            $period = $scope->fetch();
            if (!$period || !in_array($period['status'], ['registration','active'], true)) {
                throw new RuntimeException('ثبت‌نام برای این مسجد و دوره فعال نیست.');
            }

            $now = new \DateTimeImmutable('now');
            if ($period['registration_opens_at'] && $now < new \DateTimeImmutable($period['registration_opens_at'])) {
                throw new RuntimeException('مهلت ثبت‌نام هنوز آغاز نشده است.');
            }
            if ($period['registration_closes_at'] && $now > new \DateTimeImmutable($period['registration_closes_at'])) {
                throw new RuntimeException('مهلت ثبت‌نام به پایان رسیده است.');
            }

            $capacity = $period['period_capacity'] !== null
                ? (int)$period['period_capacity']
                : ($period['mosque_capacity'] !== null ? (int)$period['mosque_capacity'] : null);

            $count = $this->db->prepare(
                "SELECT COUNT(*) FROM attendees
                 WHERE period_id = :period AND mosque_id = :mosque AND deleted_at IS NULL
                   AND registration_status IN ('pre_registered','approved','under_review')"
            );
            $count->execute(['period' => $periodId, 'mosque' => $mosqueId]);
            $occupied = (int)$count->fetchColumn();
            $waitlisted = $capacity !== null && ($occupied + count($people) > $capacity);
            $status = $waitlisted ? 'waitlisted' : 'under_review';

            $groupId = null;
            if (count($people) > 1) {
                $group = $this->db->prepare(
                    'INSERT INTO attendee_groups (period_id, mosque_id, group_name, created_by)
                     VALUES (:period, :mosque, :name, :actor)'
                );
                $group->execute([
                    'period' => $periodId, 'mosque' => $mosqueId,
                    'name' => trim((string)($groupName ?: 'ثبت‌نام گروهی')),
                    'actor' => $actorId,
                ]);
                $groupId = (int)$this->db->lastInsertId();
            }

            $insert = $this->db->prepare(
                'INSERT INTO attendees
                 (public_id, period_id, mosque_id, group_id, first_name, last_name, father_name, national_id, mobile, registration_status)
                 VALUES (:public_id, :period, :mosque, :group_id, :first_name, :last_name, :father_name, :national_id, :mobile, :status)'
            );
            $created = [];
            $duplicates = [];

            foreach ($people as $person) {
                $first = trim((string)$person['first_name']);
                $last = trim((string)$person['last_name']);
                $nationalId = trim((string)($person['national_id'] ?? ''));
                $mobile = trim((string)($person['mobile'] ?? ''));

                $duplicate = $this->db->prepare(
                    'SELECT id, first_name, last_name, father_name, mobile
                     FROM attendees
                     WHERE period_id = :period AND mosque_id = :mosque AND deleted_at IS NULL
                       AND first_name = :first AND last_name = :last
                       AND ((:nid_nonempty <> "" AND national_id = :nid_match)
                         OR (:mobile_nonempty <> "" AND mobile = :mobile_match))
                     LIMIT 5'
                );
                $duplicate->execute([
                    'period' => $periodId, 'mosque' => $mosqueId, 'first' => $first, 'last' => $last,
                    'nid_nonempty' => $nationalId, 'nid_match' => $nationalId,
                    'mobile_nonempty' => $mobile, 'mobile_match' => $mobile,
                ]);
                $matches = $duplicate->fetchAll();
                if ($matches) $duplicates[] = ['person' => $first . ' ' . $last, 'matches' => $matches];

                $publicId = strtoupper(bin2hex(random_bytes(13)));
                $insert->execute([
                    'public_id' => $publicId,
                    'period' => $periodId,
                    'mosque' => $mosqueId,
                    'group_id' => $groupId,
                    'first_name' => $first,
                    'last_name' => $last,
                    'father_name' => trim((string)($person['father_name'] ?? '')) ?: null,
                    'national_id' => $nationalId !== '' ? $nationalId : null,
                    'mobile' => $mobile !== '' ? $mobile : null,
                    'status' => $status,
                ]);
                $created[] = ['id' => (int)$this->db->lastInsertId(), 'public_id' => $publicId, 'status' => $status];
            }

            $this->db->commit();
            return ['group_id' => $groupId, 'attendees' => $created, 'possible_duplicates' => $duplicates, 'waitlisted' => $waitlisted];
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) $this->db->rollBack();
            throw $e;
        }
    }

    public function search(string $term, int $periodId, ?int $mosqueId = null, int $limit = 50): array
    {
        $limit = max(1, min($limit, 100));
        $sql = 'SELECT id, public_id, first_name, last_name, father_name, national_id, mobile, registration_status, mosque_id, period_id
                FROM attendees WHERE deleted_at IS NULL AND period_id = :period';
        $params = ['period' => $periodId];
        if ($mosqueId !== null) {
            $sql .= ' AND mosque_id = :mosque';
            $params['mosque'] = $mosqueId;
        }
        $sql .= ' AND (first_name LIKE :term OR last_name LIKE :term OR national_id LIKE :term OR mobile LIKE :term OR public_id = :exact)';
        $params['term'] = '%' . $term . '%';
        $params['exact'] = $term;
        $sql .= ' ORDER BY last_name, first_name LIMIT ' . $limit;

        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
