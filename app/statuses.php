<?php
/**
 * СИСТЕМА СТАТУСОВ.
 *
 * Заявка живёт в двух независимых «осях», и это важно для покупателя:
 *   1) обработка заявки менеджером (подбор товаров → предложение → отгрузка);
 *   2) оплата счёта (не выставлен → не оплачен → оплачен).
 * В интерфейсе они показаны раздельно: покупатель видит, на каком этапе обработка
 * и отдельно — что с оплатой.
 *
 * Цепочка обработки: получена → подбор → предложение и счёт → подготовка к отгрузке → отгружено.
 * Ветки: из «подбора» можно уйти в «нужно уточнение» (и вернуться обратно),
 * из любого нетерминального состояния заявку можно отменить.
 */

/** Шаги обработки для «степпера» (то, что видит покупатель). */
function process_stages(): array
{
    return [
        'received'  => ['label' => 'Заявка получена',   'short' => 'Получена'],
        'matching'  => ['label' => 'Подбор товаров',    'short' => 'Подбор'],
        'offer'     => ['label' => 'Предложение и счёт', 'short' => 'Предложение'],
        'preparing' => ['label' => 'Подготовка к отгрузке', 'short' => 'Отгрузка'],
        'shipped'   => ['label' => 'Отгружено',         'short' => 'Отгружено'],
    ];
}

/**
 * Состояния обработки заявки.
 * tone: info | progress | action | success | done | muted — управляет цветом бейджей.
 */
function process_states(): array
{
    return [
        'received' => [
            'label'        => 'Заявка получена',
            'stage'        => 'received',
            'tone'         => 'info',
            'summary'      => 'Мы получили вашу заявку и проверяем состав. Обычно это занимает до одного рабочего дня.',
            'next'         => 'Менеджер возьмёт заявку в работу и начнёт подбор товаров у поставщиков.',
            'buyer_action' => null,
        ],
        'matching' => [
            'label'        => 'Подбираем товары',
            'stage'        => 'matching',
            'tone'         => 'progress',
            'summary'      => 'Менеджер подбирает товары поставщиков и фиксирует цены и сроки отгрузки по каждой позиции.',
            'next'         => 'Когда все позиции будут подобраны, мы пришлём окончательное предложение и счёт — они появятся на этой странице.',
            'buyer_action' => null,
        ],
        'clarification' => [
            'label'        => 'Нужно ваше уточнение',
            'stage'        => 'matching',
            'tone'         => 'action',
            'summary'      => 'По одной позиции нужно уточнение, чтобы подобрать подходящий аналог. Остальные позиции уже подобраны.',
            'next'         => 'После вашего ответа менеджер завершит подбор и подготовит предложение со счётом.',
            'buyer_action' => 'Подтвердите замену по позиции № 10 «Тройник DN160/110 45°» — подходит ли аналог DN160/110 с углом 45°.',
        ],
        'offer_ready' => [
            'label'        => 'Предложение готово',
            'stage'        => 'offer',
            'tone'         => 'success',
            'summary'      => 'Все позиции подобраны, цены и сроки отгрузки зафиксированы. Счёт сформирован.',
            'next'         => 'Проверьте позиции, скачайте счёт и оплатите его. После оплаты начнём подготовку к отгрузке.',
            'buyer_action' => 'Проверьте предложение и оплатите счёт — без оплаты заказ не уйдёт в отгрузку.',
        ],
        'preparing' => [
            'label'        => 'Готовим к отгрузке',
            'stage'        => 'preparing',
            'tone'         => 'success',
            'summary'      => 'Оплата получена, мы собираем заказ у поставщиков и готовим документы.',
            'next'         => 'Сообщим номер отправления, когда заказ будет передан в доставку.',
            'buyer_action' => null,
        ],
        'shipped' => [
            'label'        => 'Заявка отгружена',
            'stage'        => 'shipped',
            'tone'         => 'done',
            'summary'      => 'Заказ передан в доставку. Заявка закрыта, документы остаются доступны в кабинете.',
            'next'         => 'Если понадобится повторная закупка — создайте новую заявку или напишите менеджеру.',
            'buyer_action' => null,
        ],
        'cancelled' => [
            'label'        => 'Заявка отменена',
            'stage'        => 'cancelled',
            'tone'         => 'muted',
            'summary'      => 'Заявка отменена: обработка остановлена, счёт не подлежит оплате.',
            'next'         => 'Если отмена произошла по ошибке — напишите менеджеру, заявку можно восстановить.',
            'buyer_action' => null,
        ],
    ];
}

/** Состояния оплаты (вторая, независимая ось). */
function payment_states(): array
{
    return [
        'not_issued'       => ['label' => 'Счёт не выставлен', 'tone' => 'muted',    'hint' => 'Счёт появится после подбора товаров.'],
        'unpaid'           => ['label' => 'Не оплачен',        'tone' => 'action',   'hint' => 'Счёт выставлен и ожидает оплаты.'],
        'paid'             => ['label' => 'Оплачен',           'tone' => 'success',  'hint' => 'Оплата получена.'],
        'awaiting_confirm' => ['label' => 'Платёж проверяется', 'tone' => 'progress', 'hint' => 'Платёж получен, проверяем поступление.'],
    ];
}

/** Разрешённые переходы обработки (используются API и серверной валидацией). */
function process_transitions(): array
{
    return [
        'received'      => ['matching', 'cancelled'],
        'matching'      => ['clarification', 'offer_ready', 'cancelled'],
        'clarification' => ['matching', 'cancelled'],
        'offer_ready'   => ['preparing', 'cancelled'],
        'preparing'     => ['shipped', 'cancelled'],
        'shipped'       => [],
        'cancelled'     => [],
    ];
}

function process_state_meta(?string $state): array
{
    $states = process_states();

    return $states[$state ?? ''] ?? [
        'label'        => 'Состояние неизвестно',
        'stage'        => 'received',
        'tone'         => 'muted',
        'summary'      => '',
        'next'         => '',
        'buyer_action' => null,
    ];
}

function payment_state_meta(?string $state): array
{
    $states = payment_states();

    return $states[$state ?? ''] ?? $states['not_issued'];
}

function is_terminal_state(?string $state): bool
{
    return in_array($state, ['shipped', 'cancelled'], true);
}

/**
 * Раскладка шагов для степпера: для каждого этапа — done / current / todo.
 * Для отменённой заявки пройденные этапы сохраняются, но всё помечается как остановленное.
 */
function stage_layout(string $processState): array
{
    $meta = process_state_meta($processState);
    $order = array_keys(process_stages());
    $currentIdx = array_search($meta['stage'], $order, true);
    $cancelled = $processState === 'cancelled';

    $layout = [];
    foreach ($order as $idx => $key) {
        $stage = process_stages()[$key];
        $status = 'todo';
        if ($cancelled) {
            $status = 'todo';
        } elseif ($currentIdx !== false) {
            if ($idx < $currentIdx) {
                $status = 'done';
            } elseif ($idx === $currentIdx) {
                $status = $processState === 'shipped' ? 'done' : 'current';
            }
        }
        $layout[] = [
            'key'    => $key,
            'label'  => $stage['label'],
            'status' => $status,
        ];
    }

    return $layout;
}

/**
 * Доступен ли счёт к скачиванию в текущем состоянии.
 * Логика: пока подобрана хотя бы одна позиция — есть предварительный счёт;
 * после подбора всех позиций счёт становится окончательным.
 */
function invoice_availability(string $processState): array
{
    $available = in_array($processState, ['matching', 'clarification', 'offer_ready', 'preparing', 'shipped'], true);

    $reason = null;
    if (!$available) {
        $reason = $processState === 'cancelled'
            ? 'Заявка отменена, счёт не подлежит оплате.'
            : 'Счёт появится после того, как менеджер подберёт товары.';
    }

    return [
        'available' => $available,
        'final'     => in_array($processState, ['offer_ready', 'preparing', 'shipped'], true),
        'reason'    => $reason,
    ];
}
