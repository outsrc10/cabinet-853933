<?php
/**
 * Форматирование значений для интерфейса: деньги, количества, даты, суммы прописью.
 * Все денежные значения в проекте хранятся в копейках (целые числа),
 * чтобы избежать ошибок округления при сложении позиций.
 */

const NBSP = "\u{00A0}";

/** Разбивает число на группы по 3 цифры неразрывным пробелом. */
function fmt_thousands(int $number): string
{
    $digits = (string) abs($number);
    $groups = [];
    while (strlen($digits) > 3) {
        $groups[] = substr($digits, -3);
        $digits = substr($digits, 0, -3);
    }
    $groups[] = $digits;
    $out = implode(NBSP, array_reverse($groups));

    return ($number < 0 ? '−' : '') . $out;
}

/** 1630400 → «16 304,00 ₽» */
function fmt_money(int $kopecks, bool $withSymbol = true): string
{
    $sign = $kopecks < 0 ? '−' : '';
    $abs = abs($kopecks);
    $rub = intdiv($abs, 100);
    $kop = $abs % 100;
    $s = $sign . fmt_thousands($rub) . ',' . str_pad((string) $kop, 2, '0', STR_PAD_LEFT);

    return $withSymbol ? $s . NBSP . '₽' : $s;
}

/** 13178600 → «131 786 ₽» (без копеек, если они нулевые) — для акцентных сумм. */
function fmt_money_short(int $kopecks, bool $withSymbol = true): string
{
    $rub = intdiv(abs($kopecks), 100);
    $kop = abs($kopecks) % 100;
    $sign = $kopecks < 0 ? '−' : '';
    $s = $sign . fmt_thousands($rub);
    if ($kop !== 0) {
        $s .= ',' . str_pad((string) $kop, 2, '0', STR_PAD_LEFT);
    }

    return $withSymbol ? $s . NBSP . '₽' : $s;
}

/** 1630400 → «16304,00» — для CSV/Excel: без разделителей разрядов и символа валюты. */
function fmt_money_plain(int $kopecks): string
{
    $abs = abs($kopecks);
    $sign = $kopecks < 0 ? '-' : '';

    return $sign . intdiv($abs, 100) . ',' . str_pad((string) ($abs % 100), 2, '0', STR_PAD_LEFT);
}

/** 8 → «8», 2.5 → «2,5» */
function fmt_qty(float $qty): string
{
    $isInt = abs($qty - round($qty)) < 0.00001;
    $s = $isInt ? (string) (int) round($qty) : number_format($qty, 2, ',', NBSP);

    return $s;
}

const RU_MONTHS_GENITIVE = [
    1 => 'января', 'февраля', 'марта', 'апреля', 'мая', 'июня',
    'июля', 'августа', 'сентября', 'октября', 'ноября', 'декабря',
];

function ru_datetime(?string $iso, bool $withTime = true): string
{
    if ($iso === null || $iso === '') {
        return '—';
    }
    try {
        $dt = new DateTimeImmutable($iso, new DateTimeZone(date_default_timezone_get()));
    } catch (Exception $e) {
        return '—';
    }
    $date = $dt->format('j') . ' ' . RU_MONTHS_GENITIVE[(int) $dt->format('n')] . ' ' . $dt->format('Y');

    return $withTime ? $date . ', ' . $dt->format('H:i') : $date;
}

function ru_date_short(?string $iso): string
{
    if ($iso === null || $iso === '') {
        return '—';
    }
    try {
        $dt = new DateTimeImmutable($iso, new DateTimeZone(date_default_timezone_get()));
    } catch (Exception $e) {
        return '—';
    }

    return $dt->format('d.m.Y H:i');
}

/** Русская форма слова для числа: ru_plural(2, ['день','дня','дней']) → «дня». */
function ru_plural(int $n, array $forms): string
{
    $n = abs($n) % 100;
    $n1 = $n % 10;
    if ($n > 10 && $n < 20) {
        return $forms[2];
    }
    if ($n1 > 1 && $n1 < 5) {
        return $forms[1];
    }
    if ($n1 === 1) {
        return $forms[0];
    }

    return $forms[2];
}

/** Сумма прописью: 13178600 → ['Сто тридцать одна тысяча ... рублей', '00 копеек'] */
function money_in_words(int $kopecks): array
{
    $abs = abs($kopecks);
    $rub = intdiv($abs, 100);
    $kop = $abs % 100;

    $rubles = ru_number_words($rub);
    $rubles = mb_strtoupper(mb_substr($rubles, 0, 1)) . mb_substr($rubles, 1);
    $rubles .= ' ' . ru_plural($rub, ['рубль', 'рубля', 'рублей']);
    $kopeckStr = str_pad((string) $kop, 2, '0', STR_PAD_LEFT) . ' ' . ru_plural($kop, ['копейка', 'копейки', 'копеек']);

    return [$rubles, $kopeckStr];
}

/** Число словами (0 … 999 999 999), мужской род. */
function ru_number_words(int $number): string
{
    if ($number === 0) {
        return 'ноль';
    }

    $unitsMale = ['', 'один', 'два', 'три', 'четыре', 'пять', 'шесть', 'семь', 'восемь', 'девять',
        'десять', 'одиннадцать', 'двенадцать', 'тринадцать', 'четырнадцать', 'пятнадцать',
        'шестнадцать', 'семнадцать', 'восемнадцать', 'девятнадцать'];
    $unitsFemale = ['', 'одна', 'две', 'три', 'четыре', 'пять', 'шесть', 'семь', 'восемь', 'девять',
        'десять', 'одиннадцать', 'двенадцать', 'тринадцать', 'четырнадцать', 'пятнадцать',
        'шестнадцать', 'семнадцать', 'восемнадцать', 'девятнадцать'];
    $tens = ['', '', 'двадцать', 'тридцать', 'сорок', 'пятьдесят', 'шестьдесят', 'семьдесят', 'восемьдесят', 'девяносто'];
    $hundreds = ['', 'сто', 'двести', 'триста', 'четыреста', 'пятьсот', 'шестьсот', 'семьсот', 'восемьсот', 'девятьсот'];

    $triples = [
        ['forms' => ['', '', ''], 'units' => $unitsMale],
        ['forms' => ['тысяча', 'тысячи', 'тысяч'], 'units' => $unitsFemale],
        ['forms' => ['миллион', 'миллиона', 'миллионов'], 'units' => $unitsMale],
    ];

    $parts = [];
    $groups = [];
    while ($number > 0) {
        $groups[] = $number % 1000;
        $number = intdiv($number, 1000);
    }

    for ($i = count($groups) - 1; $i >= 0; $i--) {
        $group = $groups[$i];
        if ($group === 0) {
            continue;
        }
        $words = [];
        $h = intdiv($group, 100);
        if ($h > 0) {
            $words[] = $hundreds[$h];
        }
        $rest = $group % 100;
        if ($rest > 0 && $rest < 20) {
            $words[] = $triples[$i]['units'][$rest];
        } else {
            $t = intdiv($rest, 10);
            if ($t > 0) {
                $words[] = $tens[$t];
            }
            $u = $rest % 10;
            if ($u > 0) {
                $words[] = $triples[$i]['units'][$u];
            }
        }
        if ($i > 0) {
            $words[] = ru_plural($group, $triples[$i]['forms']);
        }
        $parts[] = implode(' ', $words);
    }

    return implode(' ', $parts);
}

/** Экранирование для HTML. */
function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
