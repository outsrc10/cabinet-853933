<?php
/**
 * Демо-слой представления.
 *
 * Что происходит с заявкой на каждом шаге обработки, в прототипе описано декларативно:
 * состояние обработки (orders.process_state) определяет, какие позиции уже имеют
 * предложение поставщика. Так проверяющий одной кнопкой получает разные состояния
 * интерфейса, а данные позиций остаются учебными.
 *
 * В реальной системе статусы позиций и цены приходили бы из учётной системы,
 * а этот слой заменился бы на чтение реальных строк заявки.
 */

/** Состояния, которые доступны в демо-панели: состояние → подпись и краткое описание. */
function demo_state_matrix(): array
{
    return [
        'received' => [
            'label'       => 'Заявка получена',
            'payment'     => 'unpaid',
            'process'     => 'received',
            'description' => 'Подбор ещё не начат: все позиции без предложений.',
        ],
        'matching' => [
            'label'       => 'Подбираем товары',
            'payment'     => 'unpaid',
            'process'     => 'matching',
            'description' => 'Основное состояние из учебных данных: 9 из 10 позиций подобраны.',
        ],
        'clarification' => [
            'label'       => 'Нужно уточнение',
            'payment'     => 'unpaid',
            'process'     => 'clarification',
            'description' => 'По одной позиции требуется ответ покупателя.',
        ],
        'offer_ready' => [
            'label'       => 'Предложение готово',
            'payment'     => 'unpaid',
            'process'     => 'offer_ready',
            'description' => 'Все 10 позиций подобраны, счёт окончательный и ожидает оплаты.',
        ],
        'preparing' => [
            'label'       => 'Готовим к отгрузке',
            'payment'     => 'paid',
            'process'     => 'preparing',
            'description' => 'Счёт оплачен, заказ собирается у поставщиков.',
        ],
        'shipped' => [
            'label'       => 'Отгружено',
            'payment'     => 'paid',
            'process'     => 'shipped',
            'description' => 'Заказ передан в доставку, заявка закрыта.',
        ],
        'cancelled' => [
            'label'       => 'Заявка отменена',
            'payment'     => 'unpaid',
            'process'     => 'cancelled',
            'description' => 'Обработка остановлена, счёт не подлежит оплате.',
        ],
    ];
}

/** Позиция без предложения поставщика (как в начале обработки заявки). */
function demo_strip_item(array $item): array
{
    $item['supplier_name']      = null;
    $item['supplier_sku']       = null;
    $item['unit_price_kopecks'] = null;
    $item['line_total_kopecks'] = null;
    $item['shipping_eta']       = null;
    $item['status']             = 'pending';
    $item['note']               = null;

    return $item;
}

/**
 * Дополняет заявку вычисляемыми полями для интерфейса:
 * позиции в терминах текущего состояния, итоги, метаданные статусов и доступность счёта.
 */
function apply_demo_presentation(array $order): array
{
    $state   = (string) $order['process_state'];
    $extra   = require dirname(__DIR__) . '/data/demo-extra.php';
    $isEarly = in_array($state, ['received'], true);
    $isFinal = in_array($state, ['offer_ready', 'preparing', 'shipped'], true);

    $items = [];
    foreach ($order['items'] as $item) {
        if ($isEarly) {
            $item = demo_strip_item($item);
        } elseif ($state === 'clarification' && $item['status'] === 'pending') {
            $item['status'] = 'needs_clarification';
            $item['note']   = 'Менеджер предложил аналог и ждёт вашего подтверждения.';
        } elseif ($isFinal && in_array($item['status'], ['pending', 'needs_clarification'], true)) {
            $fill = $extra[$item['position']] ?? null;
            if ($fill !== null) {
                $item['supplier_name']      = $fill['supplier_name'];
                $item['supplier_sku']       = $fill['supplier_sku'];
                $item['unit_price_kopecks'] = (int) $fill['unit_price_kopecks'];
                $item['line_total_kopecks'] = (int) round($item['quantity'] * (int) $fill['unit_price_kopecks']);
                $item['shipping_eta']       = $fill['shipping_eta'];
                $item['status']             = 'matched';
                $item['note']               = $fill['note'] ?? null;
            }
        }

        // Сумма по позиции всегда пересчитывается из количества и цены —
        // так интерфейс не может показать сумму, не совпадающую с ценой × количество.
        if ($item['unit_price_kopecks'] !== null) {
            $item['line_total_kopecks'] = (int) round($item['quantity'] * $item['unit_price_kopecks']);
        }

        $items[] = $item;
    }

    $stats = [
        'total_items'         => count($items),
        'matched'             => 0,
        'pending'             => 0,
        'needs_clarification' => 0,
        'evaluated_total'     => 0,
        'quantity_total'      => 0.0,
    ];
    foreach ($items as $item) {
        $stats['quantity_total'] += (float) $item['quantity'];
        if ($item['status'] === 'matched' && $item['line_total_kopecks'] !== null) {
            $stats['matched']++;
            $stats['evaluated_total'] += (int) $item['line_total_kopecks'];
        } elseif ($item['status'] === 'needs_clarification') {
            $stats['needs_clarification']++;
        } else {
            $stats['pending']++;
        }
    }
    $stats['unevaluated'] = $stats['pending'] + $stats['needs_clarification'];

    $availability = invoice_availability($state);

    $paymentState = $isEarly || $state === 'cancelled'
        ? 'not_issued'
        : (string) $order['payment_state'];
    if ($state === 'offer_ready' && $paymentState === 'paid') {
        $paymentState = 'unpaid';
    }

    $order['items']         = $items;
    $order['stats']         = $stats;
    $order['process']       = process_state_meta($state) + ['state' => $state];
    $order['payment']       = payment_state_meta($paymentState) + ['state' => $paymentState];
    $order['invoice_availability'] = $availability;
    $order['stages']        = stage_layout($state);
    $order['progress']      = $stats['total_items'] > 0
        ? (int) round($stats['matched'] / $stats['total_items'] * 100)
        : 0;

    return $order;
}

/** Сколько раз встречается статус позиции — для подписи «9 из 10». */
function items_summary(array $stats): string
{
    $parts = [];
    if ($stats['matched'] > 0) {
        $parts[] = 'подобрано ' . $stats['matched'];
    }
    if ($stats['pending'] > 0) {
        $parts[] = 'в подборе ' . $stats['pending'];
    }
    if ($stats['needs_clarification'] > 0) {
        $parts[] = 'нужно уточнение ' . $stats['needs_clarification'];
    }

    return implode(', ', $parts);
}
