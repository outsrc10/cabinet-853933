<?php
/**
 * Установка прототипа: создаёт таблицы и загружает учебные данные.
 * Открывается один раз после загрузки файлов на хостинг: install.php
 * Повторный запуск безопасен (данные не перезаписываются), принудительная
 * переустановка — install.php?force=1.
 *
 * После установки файл можно удалить: страница работает без него.
 */

require __DIR__ . '/app/bootstrap.php';

$driver = db_driver();
$force  = isset($_GET['force']);
$log    = [];
$fatal  = null;
$pdo    = db();

if ($driver === 'json') {
    $fatal = 'В конфигурации выбран режим JSON. Прототип работает, но без сохранения состояний. '
        . 'Для полноценного режима укажите APP_DB_DRIVER=mysql (или sqlite) и параметры БД.';
} elseif ($pdo === null) {
    $fatal = 'Не удалось подключиться к БД: ' . (db_error() ?? 'неизвестная ошибка');
} else {
    try {
        $log = order_install($pdo, $force);
    } catch (Throwable $e) {
        $fatal = 'Ошибка установки: ' . $e->getMessage();
    }
}

$cfg = app_config('db');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Установка · Кабинет покупателя</title>
    <link rel="stylesheet" href="<?= e(asset('styles.css')) ?>">
</head>
<body>
<header class="topbar">
    <div class="container topbar__inner">
        <span class="brand">
            <span class="brand__text"><strong>Кабинет покупателя</strong><small>установка прототипа</small></span>
        </span>
    </div>
</header>

<main class="container page">
    <section class="card">
        <h1 class="install__title">Установка прототипа</h1>
        <p class="install__lead">
            Скрипт создаёт таблицы <code>orders</code>, <code>order_items</code>, <code>order_events</code>
            и загружает учебную заявку № <?= e(app_config('app')['order_number']) ?> из <code>data/order.json</code>.
        </p>

        <dl class="install__params">
            <div><dt>Драйвер</dt><dd><?= e($driver) ?></dd></div>
            <?php if ($driver === 'mysql'): ?>
                <div><dt>Сервер</dt><dd><?= e($cfg['host']) ?>:<?= (int) $cfg['port'] ?></dd></div>
                <div><dt>База</dt><dd><?= e($cfg['name']) ?></dd></div>
                <div><dt>Пользователь</dt><dd><?= e($cfg['user']) ?></dd></div>
            <?php elseif ($driver === 'sqlite'): ?>
                <div><dt>Файл БД</dt><dd><?= e($cfg['sqlite_path']) ?></dd></div>
            <?php endif; ?>
            <div><dt>Версия PHP</dt><dd><?= e(PHP_VERSION) ?></dd></div>
            <div><dt>PDO MySQL</dt><dd><?= extension_loaded('pdo_mysql') ? 'есть' : 'нет' ?></dd></div>
        </dl>

        <?php if ($fatal !== null): ?>
            <div class="alert alert--error">
                <span class="alert__icon"><?= icon('alert', 20) ?></span>
                <div class="alert__body">
                    <strong>Установка не завершена</strong>
                    <p><?= e($fatal) ?></p>
                    <p class="muted">
                        Проверьте параметры в <code>app/config.php</code> или создайте <code>app/config.local.php</code>
                        по образцу <code>app/config.local.example.php</code>. База данных должна быть создана
                        заранее в панели хостинга.
                    </p>
                </div>
            </div>
        <?php else: ?>
            <div class="alert alert--success">
                <span class="alert__icon"><?= icon('check', 20) ?></span>
                <div class="alert__body">
                    <strong>Готово</strong>
                    <p>Схема создана, учебные данные загружены. Можно открывать кабинет.</p>
                </div>
            </div>

            <ol class="install__log">
                <?php foreach ($log as [$status, $message]): ?>
                    <li><span class="install__log-status"><?= e($status) ?></span> <?= e($message) ?></li>
                <?php endforeach; ?>
            </ol>

            <p class="install__actions">
                <a class="btn btn--primary" href="index.php">Открыть кабинет покупателя</a>
                <a class="btn btn--ghost" href="install.php?force=1"
                   onclick="return confirm('Пересоздать заявку и загрузить учебные данные заново?');">
                    Переустановить данные
                </a>
            </p>

            <p class="muted install__foot">
                После установки файл <code>install.php</code> лучше удалить с хостинга:
                он не нужен для работы страницы.
            </p>
        <?php endif; ?>
    </section>
</main>
</body>
</html>
