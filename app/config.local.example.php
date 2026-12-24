<?php
/**
 * Пример локальной конфигурации.
 * Скопируйте файл в app/config.local.php и укажите параметры своего хостинга:
 * этот файл не попадает в git (см. .gitignore).
 */
return [
    'db' => [
        'driver'   => 'mysql',
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'my_db_name',
        'user'     => 'my_db_user',
        'password' => 'my_db_password',
    ],
    'app' => [
        'debug'     => false,
        'demo_mode' => true,
    ],
];
