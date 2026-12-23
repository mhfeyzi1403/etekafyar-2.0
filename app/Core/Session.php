<?php
declare(strict_types=1);

namespace Etekafyar\Core;

final class Session
{
    public static function start(array $config): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $security = $config['security'] ?? [];
        session_name((string)($security['session_name'] ?? 'etekafyar_session'));
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.cookie_httponly', '1');
        ini_set('session.cookie_samesite', 'Lax');

        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'domain' => '',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();

        $now = time();
        $idle = (int)($security['session_idle_timeout'] ?? 1800);
        $absolute = (int)($security['session_absolute_timeout'] ?? 43200);

        if (isset($_SESSION['_last_seen']) && ($now - (int)$_SESSION['_last_seen']) > $idle) {
            $_SESSION = [];
            session_regenerate_id(true);
        }
        if (isset($_SESSION['_created']) && ($now - (int)$_SESSION['_created']) > $absolute) {
            $_SESSION = [];
            session_regenerate_id(true);
        }

        $_SESSION['_created'] ??= $now;
        $_SESSION['_last_seen'] = $now;
    }

    private function __construct() {}
}
