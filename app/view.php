<?php
/**
 * Мини-шаблонизатор: обычные PHP-шаблоны без зависимостей.
 */

function render(string $view, array $data = []): void
{
    $data['pageTitle'] = $data['pageTitle'] ?? 'Кабинет покупателя';

    extract($data, EXTR_SKIP);

    ob_start();
    require __DIR__ . '/views/' . $view . '.php';
    $content = ob_get_clean();

    require __DIR__ . '/views/layout.php';
}

function partial(string $name, array $vars = []): void
{
    extract($vars, EXTR_SKIP);
    require __DIR__ . '/views/partials/' . $name . '.php';
}

/** Ссылка на статику с версией по времени изменения файла (сброс кэша). */
function asset(string $path): string
{
    $file = dirname(__DIR__) . '/assets/' . $path;
    $version = is_file($file) ? substr((string) filemtime($file), -6) : '1';

    return 'assets/' . $path . '?v=' . $version;
}

/** Иконки интерфейса (инлайн SVG, без внешних библиотек). */
function icon(string $name, int $size = 20): string
{
    $paths = [
        'download' => '<path d="M12 3v10m0 0 3.5-3.5M12 13 8.5 9.5"/><path d="M4 16.5V19a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2v-2.5"/>',
        'eye'      => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12Z"/><circle cx="12" cy="12" r="2.8"/>',
        'document' => '<path d="M14 3H7a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V8l-5-5Z"/><path d="M14 3v5h5"/><path d="M9 13h6M9 17h4"/>',
        'check'    => '<path d="m4.5 12.5 5 5 10-11"/>',
        'clock'    => '<circle cx="12" cy="12" r="8.5"/><path d="M12 7.5V12l3 2"/>',
        'alert'    => '<path d="M12 4.5 2.8 20h18.4L12 4.5Z"/><path d="M12 10v4.5M12 17.4v.1"/>',
        'box'      => '<path d="m12 3 8 4.5v9L12 21l-8-4.5v-9L12 3Z"/><path d="m4.2 7.6 7.8 4.4 7.8-4.4M12 12v9"/>',
        'truck'    => '<path d="M3 7h10v9H3zM13 10.5h4l3 3V16h-7"/><circle cx="7" cy="18" r="1.6"/><circle cx="17" cy="18" r="1.6"/>',
        'phone'    => '<path d="M5 3.5h3l1.6 4-2 1.4a11 11 0 0 0 5.5 5.5l1.4-2 4 1.6v3a2 2 0 0 1-2.2 2A16.5 16.5 0 0 1 3 5.7 2 2 0 0 1 5 3.5Z"/>',
        'mail'     => '<rect x="3" y="5.5" width="18" height="13" rx="2"/><path d="m3.8 6.7 8.2 6 8.2-6"/>',
        'building' => '<path d="M4 21V6.5L12 3l8 3.5V21"/><path d="M9 21v-5h6v5"/><path d="M8.5 9h.1M12 9h.1M15.5 9h.1M8.5 12.5h.1M12 12.5h.1M15.5 12.5h.1"/>',
        'arrow'    => '<path d="M5 12h13m0 0-5-5m5 5-5 5"/>',
        'layers'   => '<path d="m12 3 8.5 4.5L12 12 3.5 7.5 12 3Z"/><path d="m4 12 8 4.5 8-4.5"/><path d="m4 16.5 8 4.5 8-4.5"/>',
        'sparkle'  => '<path d="M12 3v4M12 17v4M3 12h4M17 12h4M6 6l2.5 2.5M15.5 15.5 18 18M18 6l-2.5 2.5M8.5 15.5 6 18"/>',
    ];
    $body = $paths[$name] ?? '';

    return sprintf(
        '<svg class="icon" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="none" stroke="currentColor" '
        . 'stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">%2$s</svg>',
        $size,
        $body
    );
}
