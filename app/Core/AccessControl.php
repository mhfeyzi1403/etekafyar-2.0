<?php
declare(strict_types=1);

namespace Etekafyar\Core;

use PDO;
use RuntimeException;

final class AccessControl
{
    public function __construct(private PDO $db) {}

    public function requireLogin(): array
    {
        $user = Auth::user();
        if (!$user) {
            header('Location: index.php', true, 303);
            exit;
        }
        if (!empty($user['must_change_password'])) {
            header('Location: change-password.php', true, 303);
            exit;
        }
        return $user;
    }

    public function requireRoles(array $allowed): array
    {
        $user = $this->requireLogin();
        if (!in_array($user['role'], $allowed, true)) {
            http_response_code(403);
            throw new RuntimeException('شما اجازه دسترسی به این بخش را ندارید.');
        }
        return $user;
    }

    public function can(string $permissionCode): bool
    {
        $user = Auth::user();
        if (!$user) return false;
        if ($user['role'] === 'superadmin') return true;

        $stmt = $this->db->prepare(
            'SELECT 1 FROM role_permissions rp
             INNER JOIN permissions p ON p.id = rp.permission_id
             INNER JOIN roles r ON r.id = rp.role_id
             WHERE r.code = :role AND p.code = :permission LIMIT 1'
        );
        $stmt->execute(['role' => $user['role'], 'permission' => $permissionCode]);
        return (bool)$stmt->fetchColumn();
    }

    public function requirePermission(string $permissionCode): array
    {
        $user = $this->requireLogin();
        if (!$this->can($permissionCode)) {
            http_response_code(403);
            throw new RuntimeException('مجوز لازم برای این عملیات تعریف نشده است.');
        }
        return $user;
    }

    public function mosqueScope(string $column = 'mosque_id'): array
    {
        $user = $this->requireLogin();
        if ($user['role'] === 'superadmin') return ['sql' => '', 'params' => []];
        if (empty($user['mosque_id'])) {
            http_response_code(403);
            throw new RuntimeException('حساب کاربری به مسجدی متصل نیست.');
        }
        if (!preg_match('/^[a-zA-Z_][a-zA-Z0-9_.]*$/', $column)) {
            throw new RuntimeException('ستون محدوده دسترسی نامعتبر است.');
        }
        return ['sql' => " AND {$column} = :scope_mosque_id", 'params' => ['scope_mosque_id' => (int)$user['mosque_id']]];
    }
}
