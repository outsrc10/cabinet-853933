<?php
/**
 * Генерирует sql/mysql.sql из app/schema.php — чтобы DDL в репозитории
 * и схема, которую создаёт install.php, не расходились.
 *
 * Запуск: php tools/build-sql.php
 */

require __DIR__ . '/../app/bootstrap.php';

$statements = require __DIR__ . '/../app/schema.php';
$mysql = $statements('mysql');

$header = <<<SQL
-- ---------------------------------------------------------------------------
-- Кабинет покупателя: схема БД для MySQL 5.7+ / 8.x / MariaDB 10.4+
--
-- Файл сгенерирован из app/schema.php командой: php tools/build-sql.php
-- Обычно применять вручную не нужно: install.php создаёт таблицы сам.
-- Этот файл удобен, если хочется создать схему через phpMyAdmin.
--
-- Кодировка: utf8mb4, движок InnoDB. Денежные значения — целые числа в копейках.
-- Начальные данные (учебная заявка) загружаются в install.php из data/order.json.
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;

SQL;

/** Убирает лишний отступ у многострочных DDL, чтобы файл читался ровно. */
function dedent(string $sql): string
{
    $lines = explode("\n", trim($sql));
    $indents = [];
    foreach (array_slice($lines, 1) as $line) {
        if (trim($line) === '') {
            continue;
        }
        $indents[] = strlen($line) - strlen(ltrim($line));
    }
    $min = $indents ? min($indents) : 0;
    $out = [$lines[0]];
    foreach (array_slice($lines, 1) as $line) {
        $out[] = trim($line) === '' ? '' : substr($line, $min);
    }

    return implode("\n", $out);
}

$sql = $header;
foreach ($mysql as $statement) {
    $sql .= dedent($statement) . ";\n\n";
}

$path = dirname(__DIR__) . '/sql/mysql.sql';
if (!is_dir(dirname($path))) {
    mkdir(dirname($path), 0775, true);
}
file_put_contents($path, $sql);

echo 'Записано: ' . $path . ' (' . count($mysql) . " инструкций)\n";
