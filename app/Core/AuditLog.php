<?php
declare(strict_types=1);

namespace Etekafyar\Core;

use PDO;

final class AuditLog
{
    public function __construct(private PDO $db) {}

    public function record(string $action, ?string $entityType = null, ?int $entityId = null, array $metadata = []): void
    {
        $user = Auth::user();
        $stmt = $this->db->prepare(
            'INSERT INTO audit_logs (actor_user_id, action, entity_type, entity_id, mosque_id, ip_address, user_agent, metadata)
             VALUES (:actor, :action, :entity_type, :entity_id, :mosque_id, :ip, :agent, :metadata)'
        );
        $stmt->execute([
            'actor' => $user['id'] ?? null,
            'action' => $action,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'mosque_id' => $user['mosque_id'] ?? null,
            'ip' => $_SERVER['REMOTE_ADDR'] ?? null,
            'agent' => substr((string)($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 500),
            'metadata' => $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) : null,
        ]);
    }
}
