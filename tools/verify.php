<?php
/**
 * Проверка учебных данных и логики отображения.
 * Запуск: php tools/verify.php
 *
 * Скрипт — «страховка» для прототипа: он падает с ошибкой, если суммы в данных
 * перестали сходиться, если позиции потерялись или если какое-то демо-состояние
 * стало показывать некорректный итог.
 */

require __DIR__ . '/../app/bootstrap.php';

$failures = [];
$checks = 0;

function check(string $name, bool $ok, string $details = ''): void
{
    global $failures, $checks;
    $checks++;
    if ($ok) {
        echo "  ok   {$name}\n";

        return;
    }
    $failures[] = $name . ($details !== '' ? ' — ' . $details : '');
    echo "  FAIL {$name}" . ($details !== '' ? ' — ' . $details : '') . "\n";
}

echo "1. Исходные учебные данные\n";
$raw = json_decode((string) file_get_contents(__DIR__ . '/../data/order.json'), true);
check('order.json читается', is_array($raw));
check('номер заявки 853933', ($raw['number'] ?? '') === '853933');
check('позиций 10', count($raw['items'] ?? []) === 10, 'найдено ' . count($raw['items'] ?? []));
check('processedCount = 9', (int) ($raw['processedCount'] ?? 0) === 9);
check('totalCount = 10', (int) ($raw['totalCount'] ?? 0) === 10);

$sum = 0;
$matched = 0;
$pending = 0;
foreach ($raw['items'] as $item) {
    if (($item['status'] ?? '') === 'matched') {
        $matched++;
        $sum += (int) $item['lineTotalKopecks'];
        $expected = (int) round($item['quantity'] * $item['unitPriceKopecks']);
        check(
            'позиция ' . $item['id'] . ': сумма = цена × количество',
            (int) $item['lineTotalKopecks'] === $expected,
            $item['lineTotalKopecks'] . ' vs ' . $expected
        );
    } else {
        $pending++;
        check('позиция ' . $item['id'] . ': нет цены у необработанной позиции', $item['unitPriceKopecks'] === null);
    }
}
check('подобрано 9 позиций', $matched === 9, 'найдено ' . $matched);
check('ожидает подбора 1 позиция', $pending === 1, 'найдено ' . $pending);
check('итог 131 786,00 ₽ (13 178 600 копеек)', $sum === 13178600, 'получено ' . $sum);
check('totalKopecks в данных совпадает с суммой', (int) $raw['totalKopecks'] === $sum);

echo "\n2. Форматирование\n";
check('fmt_money(1630400)', fmt_money(1630400) === "16\u{00A0}304,00\u{00A0}₽", fmt_money(1630400));
check('fmt_money_short(13178600)', fmt_money_short(13178600) === "131\u{00A0}786\u{00A0}₽", fmt_money_short(13178600));
check('fmt_qty(8)', fmt_qty(8.0) === '8');
check('fmt_money_plain(1630400)', fmt_money_plain(1630400) === '16304,00', fmt_money_plain(1630400));
check('ru_plural(1/2/5)', ru_plural(1, ['день', 'дня', 'дней']) === 'день'
    && ru_plural(3, ['день', 'дня', 'дней']) === 'дня'
    && ru_plural(7, ['день', 'дня', 'дней']) === 'дней');
[$words, $kop] = money_in_words(13178600);
check('сумма прописью', $words === 'Сто тридцать одна тысяча семьсот восемьдесят шесть рублей', $words);
check('копейки прописью', $kop === '00 копеек', $kop);

echo "\n3. Состояния заявки\n";
$states = process_states();
$transitions = process_transitions();
foreach ($transitions as $from => $targets) {
    check('состояние «' . $from . '» описано', isset($states[$from]));
    foreach ($targets as $to) {
        check('переход ' . $from . ' → ' . $to . ' ведёт в известное состояние', isset($states[$to]));
    }
}

echo "\n4. Демо-состояния: позиции и итоги\n";
$source = json_decode((string) file_get_contents(__DIR__ . '/../data/order.json'), true);
$source['createdAt'] = date('c');
$base = normalize_order($source);
$base['payment_state'] = 'unpaid';

foreach (demo_state_matrix() as $key => $row) {
    $order = $base;
    $order['process_state'] = $row['process'];
    $order['payment_state'] = $row['payment'];
    $order = apply_demo_presentation($order);
    $stats = $order['stats'];

    check(
        'состояние «' . $key . '»: позиций ' . $stats['total_items'],
        $stats['total_items'] === 10
    );
    check(
        'состояние «' . $key . '»: подобранных + без цены = 10',
        $stats['matched'] + $stats['unevaluated'] === 10,
        $stats['matched'] . ' + ' . $stats['unevaluated']
    );

    $sumItems = 0;
    foreach ($order['items'] as $item) {
        if ($item['line_total_kopecks'] !== null) {
            $sumItems += (int) $item['line_total_kopecks'];
            $ok = (int) $item['line_total_kopecks'] === (int) round($item['quantity'] * $item['unit_price_kopecks']);
            if (!$ok) {
                check('состояние «' . $key . '»: сумма позиции ' . $item['position'], false);
            }
        }
    }
    check(
        'состояние «' . $key . '»: итог = сумме позиций',
        $sumItems === $stats['evaluated_total'],
        $sumItems . ' vs ' . $stats['evaluated_total']
    );

    if ($key === 'matching') {
        check('основное состояние: итог 131 786,00 ₽', $stats['evaluated_total'] === 13178600, (string) $stats['evaluated_total']);
        check('основное состояние: 9 из 10 с ценой', $stats['matched'] === 9);
    }
    if ($key === 'received') {
        check('состояние «получена»: итога нет', $stats['evaluated_total'] === 0);
        check('состояние «получена»: счёт недоступен', $order['invoice_availability']['available'] === false);
    }
    if (in_array($key, ['offer_ready', 'preparing', 'shipped'], true)) {
        check('состояние «' . $key . '»: подобраны все 10 позиций', $stats['matched'] === 10, (string) $stats['matched']);
        check('состояние «' . $key . '»: счёт итоговый', $order['invoice_availability']['final'] === true);
    }
}

echo "\n5. Счёт\n";
check('файл счёта существует', is_file(__DIR__ . '/../data/invoice-demo.pdf'));
check('PDF-сигнатура', str_starts_with((string) file_get_contents(__DIR__ . '/../data/invoice-demo.pdf', false, null, 0, 5), '%PDF-'));
check('имя файла счёта в данных', ($raw['invoice']['filename'] ?? '') === 'invoice-demo.pdf');

echo "\n6. Схема БД\n";
$schema = require __DIR__ . '/../app/schema.php';
check('DDL для MySQL', count($schema('mysql')) >= 3);
check('DDL для SQLite', count($schema('sqlite')) >= 3);
check('sql/mysql.sql сгенерирован и не пуст', is_file(__DIR__ . '/../sql/mysql.sql') && filesize(__DIR__ . '/../sql/mysql.sql') > 500);

echo "\n";
printf("Проверок: %d, ошибок: %d\n", $checks, count($failures));
if ($failures) {
    echo "\nОшибки:\n";
    foreach ($failures as $failure) {
        echo '  - ' . $failure . "\n";
    }
    exit(1);
}
echo "Все проверки пройдены.\n";
exit(0);
