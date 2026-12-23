<?php
declare(strict_types=1);

namespace Etekafyar\Core;

use PDO;

final class Auth
{
    public function __construct(private PDO $db) {}

    public function attempt(string $identity, string $password): bool
    {
        $identity = trim($identity);
        if ($identity === '' || $password === '') return false;

        $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $identityHash = hash('sha256', mb_strtolower($identity, 'UTF-8'));

        $limit = $this->db->prepare(
            'SELECT COUNT(*) FROM login_attempts
             WHERE ip_address = :ip AND identity_hash = :identity_hash
               AND attempted_at >= DATE_SUB(NOW(), INTERVAL 15 MINUTE)'
        );
        $limit->execute(['ip' => $ip, 'identity_hash' => $identityHash]);
        if ((int)$limit->fetchColumn() >= 8) return false;

        $stmt = $this->db->prepare(
            "SELECT u.id, u.username, u.password_hash, u.is_active, u.must_change_password,
                    u.mosque_id, r.code AS role_code
             FROM users u INNER JOIN roles r ON r.id = u.role_id
             WHERE (u.username = :username OR u.mobile = :mobile)
               AND u.deleted_at IS NULL
             LIMIT 1"
        );
        $stmt->execute(['username' => $identity, 'mobile' => $identity]);
        $user = $stmt->fetch();

        if (!$user || !(bool)$user['is_active'] || !password_verify($password, $user['password_hash'])) {
            $failed = $this->db->prepare('INSERT INTO login_attempts (ip_address, identity_hash) VALUES (:ip, :identity_hash)');
            $failed->execute(['ip' => $ip, 'identity_hash' => $identityHash]);
            return false;
        }

        $clear = $this->db->prepare('DELETE FROM login_attempts WHERE ip_address = :ip AND identity_hash = :identity_hash');
        $clear->execute(['ip' => $ip, 'identity_hash' => $identityHash]);

        Security::regenerateSession();
        $_SESSION['user'] = [
            'id' => (int)$user['id'],
            'username' => (string)$user['username'],
            'role' => (string)$user['role_code'],
            'mosque_id' => $user['mosque_id'] !== null ? (int)$user['mosque_id'] : null,
            'must_change_password' => (bool)$user['must_change_password'],
        ];
        $_SESSION['_auth_at'] = time();

        $update = $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = :id');
        $update->execute(['id' => (int)$user['id']]);
        return true;
    }

    public static function user(): ?array
    {
        return isset($_SESSION['user']) && is_array($_SESSION['user']) ? $_SESSION['user'] : null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires' => time() - 42000,
                'path' => $params['path'] ?: '/',
                'domain' => $params['domain'],
                'secure' => (bool)$params['secure'],
                'httponly' => (bool)$params['httponly'],
                'samesite' => $params['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }
}
