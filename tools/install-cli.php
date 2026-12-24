<?php
/**
 * Установка из консоли: php tools/install-cli.php [--force]
 * Полезно при локальном запуске и для деплоя по SSH.
 */

require __DIR__ . '/../app/bootstrap.php';

$force = in_array('--force', $argv ?? [], true);
$driver = db_driver();

echo "Драйвер хранилища: {$driver}\n";

$pdo = db();
if ($pdo === null) {
    fwrite(STDERR, "Не удалось подключиться к БД: " . (db_error() ?? '?') . "\n");
    exit(1);
}

foreach (order_install($pdo, $force) as [$status, $message]) {
    echo strtoupper($status) . ': ' . $message . "\n";
}

$order = order_load((string) app_config('app')['order_number']);
if ($order === null) {
    fwrite(STDERR, "Заявка не загрузилась.\n");
    exit(1);
}

$stats = $order['stats'];
printf(
    "Готово. Заявка № %s: %d позиций, подобрано %d, итог %s\n",
    $order['number'],
    $stats['total_items'],
    $stats['matched'],
    fmt_money($stats['evaluated_total'])
);

exit(0);
