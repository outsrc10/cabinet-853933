<?php
/**
 * Кабинет покупателя — страница заявки.
 * Единственная публичная страница прототипа; все данные приходят из репозитория
 * (MySQL/SQLite, а при недоступности БД — из учебного JSON).
 */

require __DIR__ . '/app/bootstrap.php';

// POST-действия (переключение демо-состояния) обрабатываются до вывода HTML: PRG-паттерн.
handle_actions();

$number = (string) app_config('app')['order_number'];
$order  = order_load($number);

if ($order === null) {
    http_response_code(404);
    render('error', [
        'pageTitle' => 'Заявка не найдена',
        'heading'   => 'Заявка № ' . $number . ' не найдена',
        'message'   => 'В хранилище нет данных по этой заявке. Скорее всего, не выполнен шаг установки: '
            . 'создайте таблицы и загрузите учебные данные.',
        'action'    => ['href' => 'install.php', 'label' => 'Открыть установку'],
    ]);
    exit;
}

render('order', [
    'pageTitle' => 'Заявка № ' . $number . ' — ' . app_config('company')['name'],
    'order'     => $order,
]);
