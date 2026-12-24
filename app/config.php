<?php
/**
 * Конфигурация приложения.
 *
 * Значения можно переопределить:
 *   1) переменными окружения (getenv) — удобно на хостинге с панелью;
 *   2) файлом app/config.local.php — он возвращает массив с теми же ключами
 *      и в git не попадает (см. app/config.local.example.php).
 *
 * Драйверы хранилища:
 *   mysql  — основной режим для хостинга (данные в БД, состояние переключается и сохраняется);
 *   sqlite — локальный запуск без MySQL (файл в var/cabinet.sqlite);
 *   json   — режим только-чтение на случай, если БД недоступна: прототип всё равно откроется.
 */

$config = [
    'company' => [
        'name'     => 'СнабСервис',
        'tagline'  => 'кабинет покупателя',
        // Учебные контакты прототипа
        'manager'  => 'Менеджер: Ирина Ковалёва',
        'phone'    => '+7 (900) 000-00-00',
        'email'    => 'zakaz@example.com',
        'hours'    => 'Пн–Пт, 9:00–18:00 (МСК)',
    ],

    'app' => [
        // Номер заявки, которую показывает кабинет (в учебных данных она одна)
        'order_number' => '853933',
        // Демо-режим: показывает панель переключения состояний заявки.
        // В прототипе включён всегда; в реальном продукте — по роли/окружению.
        'demo_mode'    => filter_var(getenv('APP_DEMO_MODE') ?: 'true', FILTER_VALIDATE_BOOLEAN),
        'debug'        => filter_var(getenv('APP_DEBUG') ?: 'false', FILTER_VALIDATE_BOOLEAN),
        'timezone'     => 'Europe/Moscow',
    ],

    'db' => [
        'driver'      => getenv('APP_DB_DRIVER') ?: 'mysql', // mysql | sqlite | json
        'host'        => getenv('DB_HOST') ?: 'localhost',
        'port'        => (int) (getenv('DB_PORT') ?: 3306),
        'name'        => getenv('DB_NAME') ?: 'cabinet',
        'user'        => getenv('DB_USER') ?: 'root',
        'password'    => getenv('DB_PASSWORD') ?: '',
        'charset'     => 'utf8mb4',
        'sqlite_path' => dirname(__DIR__) . '/var/cabinet.sqlite',
        // Если БД недоступна — не падать, а показать прототип на данных из JSON
        'fallback_to_json' => true,
    ],

    'invoice' => [
        // Каталог с PDF-файлами счетов на диске
        'dir' => dirname(__DIR__) . '/data',
    ],
];

$localFile = __DIR__ . '/config.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $config = array_replace_recursive($config, $local);
    }
}

return $config;
