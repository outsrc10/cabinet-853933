<?php
/**
 * Точка входа приложения: подключает модули, настраивает окружение.
 * Никаких зависимостей и Composer — обычный PHP, чтобы работало на любом shared-хостинге.
 */

require_once __DIR__ . '/format.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/statuses.php';
require_once __DIR__ . '/repository.php';
require_once __DIR__ . '/demo.php';
require_once __DIR__ . '/actions.php';
require_once __DIR__ . '/view.php';

$appConfig = app_config('app');

date_default_timezone_set($appConfig['timezone'] ?? 'Europe/Moscow');
mb_internal_encoding('UTF-8');

if (!empty($appConfig['debug'])) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
} else {
    error_reporting(E_ALL);
    ini_set('display_errors', '0');
}

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    @session_start();
}

/** CSRF-токен для форм демо-панели. */
function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(16));
    }

    return $_SESSION['csrf'];
}

function csrf_check(?string $token): bool
{
    return is_string($token) && !empty($_SESSION['csrf']) && hash_equals($_SESSION['csrf'], $token);
}
