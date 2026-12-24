<?php
/**
 * JSON-API заявки: GET api/order.php
 *
 * Зачем в прототипе: страница рендерится на сервере, но те же данные могут понадобиться
 * мобильному приложению или интеграции. Формат — стабильный «плоский» JSON,
 * суммы в копейках (как в исходных данных), плюс готовые подписи статусов.
 *
 * Параметр ?state=received|matching|clarification|offer_ready|preparing|shipped|cancelled
 * позволяет посмотреть любое состояние без изменения данных (удобно для проверки).
 */

require __DIR__ . '/../app/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('X-Content-Type-Options: nosniff');
header('Cache-Control: no-store');

$number = (string) app_config('app')['order_number'];
$order  = order_load($number);

if ($order === null) {
    http_response_code(404);
    echo json_encode(['error' => 'order_not_found', 'number' => $number], JSON_UNESCAPED_UNICODE);
    exit;
}

// Просмотр состояния без сохранения (только для демонстрации).
$previewState = isset($_GET['state']) ? (string) $_GET['state'] : null;
$matrix = demo_state_matrix();
if ($previewState !== null && isset($matrix[$previewState])) {
    $order['process_state'] = $matrix[$previewState]['process'];
    $order['payment_state'] = $matrix[$previewState]['payment'];
    $order = apply_demo_presentation($order);
}

$payload = [
    'number'        => $order['number'],
    'createdAt'     => $order['created_at'],
    'currency'      => $order['currency'],
    'storage'       => $order['storage'] ?? 'json',
    'process'       => [
        'state'       => $order['process']['state'],
        'label'       => $order['process']['label'],
        'summary'     => $order['process']['summary'],
        'next'        => $order['process']['next'],
        'buyerAction' => $order['process']['buyer_action'],
        'stages'      => $order['stages'],
        'progress'    => $order['progress'],
    ],
    'payment'       => [
        'state' => $order['payment']['state'],
        'label' => $order['payment']['label'],
    ],
    'payer'         => $order['payer'],
    'invoice'       => [
        'number'      => $order['invoice']['number'],
        'filename'    => $order['invoice']['filename'],
        'downloadUrl' => 'download-invoice.php',
        'available'   => $order['invoice_availability']['available'],
        'final'       => $order['invoice_availability']['final'],
        'isTraining'  => $order['invoice']['is_training'],
    ],
    'totals'        => [
        'totalItems'       => $order['stats']['total_items'],
        'matchedItems'     => $order['stats']['matched'],
        'pendingItems'     => $order['stats']['pending'],
        'clarifyItems'     => $order['stats']['needs_clarification'],
        'evaluatedKopecks' => $order['stats']['evaluated_total'],
        'isPreliminary'    => $order['stats']['unevaluated'] > 0,
    ],
    'items'         => array_map(static function (array $item): array {
        return [
            'position'          => $item['position'],
            'clientName'        => $item['client_name'],
            'supplierName'      => $item['supplier_name'],
            'supplierSku'       => $item['supplier_sku'],
            'quantity'          => $item['quantity'],
            'unit'              => $item['unit'],
            'unitPriceKopecks'  => $item['unit_price_kopecks'],
            'lineTotalKopecks'  => $item['line_total_kopecks'],
            'shippingEta'       => $item['shipping_eta'],
            'status'            => $item['status'],
            'note'              => $item['note'],
        ];
    }, $order['items']),
    'events'        => $order['events'],
];

echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT);
