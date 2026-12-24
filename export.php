<?php
/**
 * Экспорт позиций заявки в CSV (Excel-совместимый: BOM UTF-8, разделитель «;»).
 * Полезно, если покупателю нужно согласовать заявку внутри своей компании.
 */

require __DIR__ . '/app/bootstrap.php';

$number = (string) app_config('app')['order_number'];
$order  = order_load($number);

if ($order === null) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    echo 'Заявка не найдена.';
    exit;
}

$filename = 'zayavka-' . preg_replace('/[^0-9A-Za-z_-]/', '', $number) . '.csv';

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: private, max-age=0, must-revalidate');

$out = fopen('php://output', 'wb');
fwrite($out, "\xEF\xBB\xBF"); // BOM, чтобы Excel не ломал кириллицу

$statusLabels = [
    'matched'             => 'Подобрано',
    'pending'             => 'Ожидает подбора',
    'needs_clarification' => 'Нужно уточнение',
];

fputcsv($out, [
    '№',
    'Позиция заявки (наименование клиента)',
    'Предложение поставщика',
    'Артикул поставщика',
    'Количество',
    'Ед. изм.',
    'Цена за ед., ₽',
    'Сумма по позиции, ₽',
    'Срок отгрузки',
    'Статус позиции',
], ';');

foreach ($order['items'] as $item) {
    fputcsv($out, [
        $item['position'],
        $item['client_name'],
        $item['supplier_name'] ?? '',
        $item['supplier_sku'] ?? '',
        fmt_qty((float) $item['quantity']),
        $item['unit'],
        $item['unit_price_kopecks'] !== null ? fmt_money_plain((int) $item['unit_price_kopecks']) : '',
        $item['line_total_kopecks'] !== null ? fmt_money_plain((int) $item['line_total_kopecks']) : '',
        $item['shipping_eta'] ?? '',
        $statusLabels[$item['status']] ?? $item['status'],
    ], ';');
}

fputcsv($out, [], ';');
fputcsv($out, [
    '',
    'Итог по подобранным позициям (' . $order['stats']['matched'] . ' из ' . $order['stats']['total_items'] . ')',
    '',
    '',
    '',
    '',
    '',
    fmt_money_plain($order['stats']['evaluated_total']),
    '',
    '',
], ';');
fputcsv($out, [
    '',
    'Позиций без предложения',
    $order['stats']['unevaluated'],
    '',
    '',
    '',
    '',
    '',
    '',
    'в итог не входят, сумма будет уточнена',
], ';');

fclose($out);
