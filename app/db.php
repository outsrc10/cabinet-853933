<?php
/**
 * Подключение к БД (PDO). Соединение создаётся один раз за запрос.
 * Если подключиться не удалось и включён fallback_to_json — работаем на данных из JSON,
 * чтобы прототип открывался даже при неверных настройках БД.
 */

function app_config(?string $key = null): mixed
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/config.php';
    }
    if ($key === null) {
        return $config;
    }

    return $config[$key] ?? null;
}

function db_driver(): string
{
    $driver = (string) (app_config('db')['driver'] ?? 'mysql');

    return in_array($driver, ['mysql', 'sqlite', 'json'], true) ? $driver : 'mysql';
}

function db_error(): ?string
{
    return $GLOBALS['__db_error'] ?? null;
}

/**
 * @return PDO|null PDO-подключение или null, если БД недоступна/не требуется.
 */
function db(): ?PDO
{
    static $pdo = null;
    static $tried = false;

    if ($tried) {
        return $pdo;
    }
    $tried = true;

    $cfg = app_config('db');
    $driver = db_driver();

    if ($driver === 'json') {
        $GLOBALS['__db_error'] = 'Драйвер хранилища — JSON (без БД).';

        return null;
    }

    try {
        if ($driver === 'sqlite') {
            $path = $cfg['sqlite_path'];
            $dir = dirname($path);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            $pdo = new PDO('sqlite:' . $path, null, null, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
            $pdo->exec('PRAGMA foreign_keys = ON');
        } else {
            $dsn = sprintf(
                'mysql:host=%s;port=%d;dbname=%s;charset=%s',
                $cfg['host'],
                (int) $cfg['port'],
                $cfg['name'],
                $cfg['charset'] ?? 'utf8mb4'
            );
            $pdo = new PDO($dsn, (string) $cfg['user'], (string) $cfg['password'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        }
    } catch (Throwable $e) {
        $GLOBALS['__db_error'] = $e->getMessage();
        $pdo = null;

        return null;
    }

    return $pdo;
}

/** Создаёт таблицы (idempotent). Возвращает список выполненных DDL-запросов. */
function db_migrate(PDO $pdo): array
{
    $statements = require __DIR__ . '/schema.php';
    $driver = db_driver();
    $list = is_callable($statements) ? $statements($driver) : $statements;
    $done = [];
    foreach ($list as $sql) {
        $pdo->exec($sql);
        $done[] = trim(preg_replace('/\s+/', ' ', substr($sql, 0, 90)));
    }

    return $done;
}

/** Схема уже создана? */
function db_is_installed(PDO $pdo): bool
{
    try {
        $pdo->query('SELECT 1 FROM orders LIMIT 1');

        return true;
    } catch (Throwable $e) {
        return false;
    }
}
