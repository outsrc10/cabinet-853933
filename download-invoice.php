<?php
/**
 * Скачивание PDF-счёта.
 *
 * Файл отдаётся через PHP, а не прямой ссылкой, чтобы:
 *   • управлять именем файла при сохранении (Content-Disposition);
 *   • принимать только файл, закреплённый за заявкой (белый список), — без обхода каталогов;
 *   • при необходимости заменить учебный PDF на счёт, сформированный из данных заявки.
 */

require __DIR__ . '/app/bootstrap.php';

$number = (string) app_config('app')['order_number'];
$order  = order_repository()->load($number);
if ($order === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Заявка не найдена.';
    exit;
}

$invoice = $order['invoice'];
$allowed = array_filter([$invoice['filename'], 'invoice-demo.pdf']);
$requested = (string) ($_GET['file'] ?? $invoice['filename']);
$requested = basename($requested); // отсекаем ../ и подкаталоги

if (!in_array($requested, $allowed, true)) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Файл не относится к этой заявке.';
    exit;
}

$dir  = app_config('invoice')['dir'];
$path = realpath($dir . DIRECTORY_SEPARATOR . $requested);
$realDir = realpath($dir);

if ($path === false || $realDir === false || !str_starts_with($path, $realDir) || !is_file($path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Файл счёта не найден в каталоге data/.';
    exit;
}

// Имя файла при скачивании: понятное человеку и безопасное для разных ОС.
$downloadName = 'Schet-' . preg_replace('/[^0-9A-Za-zА-Яа-я\-_]/u', '', $invoice['number'] ?: $number) . '.pdf';
$downloadName = preg_replace('/[^0-9A-Za-z._-]/', '', $downloadName) ?: 'invoice.pdf';

$inline = (($_GET['mode'] ?? '') === 'view');

header('Content-Type: application/pdf');
header('Content-Length: ' . filesize($path));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, max-age=0, must-revalidate');
header(
    'Content-Disposition: ' . ($inline ? 'inline' : 'attachment')
    . '; filename="' . $downloadName . '"'
    . "; filename*=UTF-8''" . rawurlencode('Счёт ' . $invoice['number'] . '.pdf')
);

if ($_SERVER['REQUEST_METHOD'] === 'HEAD') {
    exit;
}

readfile($path);
