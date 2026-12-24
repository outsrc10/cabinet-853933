<?php
/**
 * Слой доступа к данным.
 *
 * OrderRepository — интерфейс, одинаковый для «настоящего» хранилища (MySQL/SQLite)
 * и для резервного режима на JSON-файле. Остальной код (страница, API, экспорт)
 * не знает, откуда пришли данные.
 */

interface OrderRepository
{
    public function load(string $number): ?array;

    /** Меняет состояние обработки и (опционально) оплаты, пишет событие в журнал. */
    public function setProcessState(string $number, string $processState, ?string $paymentState, ?string $eventTitle, string $eventDescription): bool;
}

/** Приводит позицию из JSON-источника к внутреннему формату. */
function normalize_item(array $raw, int $position): array
{
    return [
        'id'                  => (int) ($raw['id'] ?? $position),
        'position'            => $position,
        'client_name'         => (string) ($raw['clientName'] ?? ''),
        'supplier_name'       => isset($raw['supplierName']) ? (string) $raw['supplierName'] : null,
        'supplier_sku'        => isset($raw['supplierSku']) ? (string) $raw['supplierSku'] : null,
        'quantity'            => (float) ($raw['quantity'] ?? 0),
        'unit'                => (string) ($raw['unit'] ?? 'шт.'),
        'unit_price_kopecks'  => isset($raw['unitPriceKopecks']) ? (int) $raw['unitPriceKopecks'] : null,
        'line_total_kopecks'  => isset($raw['lineTotalKopecks']) ? (int) $raw['lineTotalKopecks'] : null,
        'shipping_eta'        => isset($raw['shippingEta']) ? (string) $raw['shippingEta'] : null,
        'status'              => (string) ($raw['status'] ?? 'pending'),
        'note'                => isset($raw['note']) ? (string) $raw['note'] : null,
    ];
}

/** Приводит заявку из JSON-источника к внутреннему формату. */
function normalize_order(array $src): array
{
    $items = [];
    foreach (($src['items'] ?? []) as $i => $raw) {
        $items[] = normalize_item($raw, $i + 1);
    }

    return [
        'number'          => (string) ($src['number'] ?? ''),
        'created_at'      => (string) ($src['createdAt'] ?? date('Y-m-d\TH:i:sP')),
        'currency'        => (string) ($src['currency'] ?? 'RUB'),
        'process_state'   => (string) ($src['processState'] ?? 'matching'),
        'payment_state'   => (string) ($src['paymentState'] ?? $src['paymentStatus'] ?? 'unpaid'),
        'payer'           => [
            'name'          => (string) ($src['payer']['name'] ?? ''),
            'inn'           => (string) ($src['payer']['inn'] ?? ''),
            'kpp'           => (string) ($src['payer']['kpp'] ?? ''),
            'address'       => (string) ($src['payer']['address'] ?? ''),
            'email'         => (string) ($src['payer']['email'] ?? ''),
            'is_fictional'  => (bool) ($src['payer']['isFictional'] ?? true),
            'note'          => (string) ($src['payer']['note'] ?? ''),
        ],
        'invoice'         => [
            'number'       => (string) ($src['invoice']['number'] ?? ''),
            'filename'     => (string) ($src['invoice']['filename'] ?? ''),
            'is_training'  => (bool) ($src['invoice']['isTraining'] ?? true),
            'note'         => (string) ($src['invoice']['note'] ?? ''),
            'issued_at'    => (string) ($src['invoice']['issuedAt'] ?? ''),
        ],
        'processing_note' => (string) ($src['processingNote'] ?? ''),
        'items'           => $items,
        'events'          => $src['events'] ?? [],
    ];
}

/** ---------- MySQL / SQLite ---------- */

final class PdoOrderRepository implements OrderRepository
{
    public function __construct(private PDO $pdo)
    {
    }

    public function load(string $number): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM orders WHERE number = ? LIMIT 1');
        $stmt->execute([$number]);
        $row = $stmt->fetch();
        if (!$row) {
            return null;
        }

        $itemsStmt = $this->pdo->prepare('SELECT * FROM order_items WHERE order_id = ? ORDER BY position ASC');
        $itemsStmt->execute([$row['id']]);
        $items = [];
        foreach ($itemsStmt->fetchAll() as $item) {
            $items[] = [
                'id'                 => (int) $item['id'],
                'position'           => (int) $item['position'],
                'client_name'        => (string) $item['client_name'],
                'supplier_name'      => $item['supplier_name'] !== null ? (string) $item['supplier_name'] : null,
                'supplier_sku'       => $item['supplier_sku'] !== null ? (string) $item['supplier_sku'] : null,
                'quantity'           => (float) $item['quantity'],
                'unit'               => (string) $item['unit'],
                'unit_price_kopecks' => $item['unit_price_kopecks'] !== null ? (int) $item['unit_price_kopecks'] : null,
                'line_total_kopecks' => $item['line_total_kopecks'] !== null ? (int) $item['line_total_kopecks'] : null,
                'shipping_eta'       => $item['shipping_eta'] !== null ? (string) $item['shipping_eta'] : null,
                'status'             => (string) $item['status'],
                'note'               => $item['note'] !== null ? (string) $item['note'] : null,
            ];
        }

        $eventsStmt = $this->pdo->prepare('SELECT * FROM order_events WHERE order_id = ? ORDER BY occurred_at ASC, id ASC');
        $eventsStmt->execute([$row['id']]);
        $events = [];
        foreach ($eventsStmt->fetchAll() as $event) {
            $events[] = [
                'occurred_at' => cue_datetime($event['occurred_at']),
                'kind'        => (string) $event['kind'],
                'title'       => (string) $event['title'],
                'description' => $event['description'] !== null ? (string) $event['description'] : null,
            ];
        }

        return [
            'number'        => (string) $row['number'],
            'created_at'    => cue_datetime($row['created_at']),
            'currency'      => (string) $row['currency'],
            'process_state' => (string) $row['process_state'],
            'payment_state' => (string) $row['payment_state'],
            'payer'         => [
                'name'         => (string) $row['payer_name'],
                'inn'          => (string) $row['payer_inn'],
                'kpp'          => (string) $row['payer_kpp'],
                'address'      => (string) $row['payer_address'],
                'email'        => (string) $row['payer_email'],
                'is_fictional' => (bool) $row['payer_is_fictional'],
                'note'         => '',
            ],
            'invoice'       => [
                'number'      => (string) $row['invoice_number'],
                'filename'    => (string) $row['invoice_filename'],
                'is_training' => (bool) $row['invoice_is_training'],
                'note'        => (string) $row['invoice_note'],
                'issued_at'   => '',
            ],
            'processing_note' => (string) ($row['processing_note'] ?? ''),
            'items'           => $items,
            'events'          => $events,
            'storage'         => 'db',
        ];
    }

    public function setProcessState(string $number, string $processState, ?string $paymentState, ?string $eventTitle, string $eventDescription): bool
    {
        $order = $this->load($number);
        if ($order === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('SELECT id FROM orders WHERE number = ? LIMIT 1');
        $stmt->execute([$number]);
        $orderId = (int) $stmt->fetchColumn();

        $this->pdo->beginTransaction();
        try {
            $update = $this->pdo->prepare('UPDATE orders SET process_state = ?, payment_state = ?, updated_at = ? WHERE id = ?');
            $update->execute([
                $processState,
                $paymentState ?? $order['payment_state'],
                date('Y-m-d H:i:s'),
                $orderId,
            ]);
            if ($eventTitle !== null) {
                $this->logEvent($orderId, 'state', $eventTitle, $eventDescription);
            }
            $this->pdo->commit();
        } catch (Throwable $e) {
            $this->pdo->rollBack();
            throw $e;
        }

        return true;
    }

    public function logEvent(int $orderId, string $kind, string $title, string $description = ''): void
    {
        $stmt = $this->pdo->prepare('INSERT INTO order_events (order_id, occurred_at, kind, title, description) VALUES (?, ?, ?, ?, ?)');
        $stmt->execute([$orderId, date('Y-m-d H:i:s'), $kind, $title, $description]);
    }
}

/** DATETIME из БД («Y-m-d H:i:s», время московское) → ISO-8601. */
function cue_datetime(string $value): string
{
    try {
        $dt = new DateTimeImmutable($value, new DateTimeZone(app_config('app')['timezone'] ?? 'Europe/Moscow'));
    } catch (Throwable $e) {
        return date('c');
    }

    return $dt->format('c');
}

/** ---------- Резервный режим: JSON-файл ---------- */

final class JsonOrderRepository implements OrderRepository
{
    private string $stateFile;

    public function __construct(private string $sourceFile, string $varDir)
    {
        $this->stateFile = rtrim($varDir, '/') . '/json-state.json';
    }

    public function load(string $number): ?array
    {
        if (!is_file($this->sourceFile)) {
            return null;
        }
        $src = json_decode((string) file_get_contents($this->sourceFile), true);
        if (!is_array($src)) {
            return null;
        }
        if ((string) ($src['number'] ?? '') !== $number) {
            return null;
        }

        // Состояние из «оверлея» (файл пишется при переключении в демо-режиме).
        $overlay = [];
        if (is_file($this->stateFile)) {
            $decoded = json_decode((string) file_get_contents($this->stateFile), true);
            if (is_array($decoded)) {
                $overlay = $decoded;
            }
        }

        $created = $overlay['createdAt']
            ?? (new DateTimeImmutable('now'))->modify('-2 days')->setTime(10, 24)->format('c');

        $src['createdAt']    = $created;
        $src['processState'] = $overlay['processState'] ?? 'matching';
        $src['paymentState'] = $overlay['paymentState'] ?? 'unpaid';
        $src['invoice']['issuedAt'] = $created;
        $order = normalize_order($src);
        $order['storage'] = 'json';
        $order['events']  = $overlay['events'] ?? $this->defaultEvents($src['number'], $created, $overlay);

        return $order;
    }

    private function defaultEvents(string $number, string $created, array $overlay): array
    {
        $base = new DateTimeImmutable($created);
        $events = [
            [
                'occurred_at' => $base->format('c'),
                'kind'        => 'created',
                'title'       => 'Заявка № ' . $number . ' получена',
                'description' => 'Заявка поступила из учётной системы и передана менеджеру.',
            ],
            [
                'occurred_at' => $base->modify('+1 hour 26 minutes')->format('c'),
                'kind'        => 'state',
                'title'       => 'Заявка взята в работу',
                'description' => 'Начат подбор товаров поставщиков.',
            ],
            [
                'occurred_at' => $base->modify('+1 day 3 hours')->format('c'),
                'kind'        => 'note',
                'title'       => 'Подобрано 9 позиций из 10',
                'description' => 'Одна позиция ожидает подтверждения наличия у поставщиков.',
            ],
        ];

        return $events;
    }

    public function setProcessState(string $number, string $processState, ?string $paymentState, ?string $eventTitle, string $eventDescription): bool
    {
        $current = $this->load($number);
        if ($current === null) {
            return false;
        }

        $overlay = is_file($this->stateFile)
            ? (json_decode((string) file_get_contents($this->stateFile), true) ?: [])
            : [];

        $overlay['processState'] = $processState;
        $overlay['paymentState'] = $paymentState ?? $current['payment_state'];
        $overlay['createdAt']    = $overlay['createdAt'] ?? $current['created_at'];
        $overlay['events']       = $current['events'];
        if ($eventTitle !== null) {
            $overlay['events'][] = [
                'occurred_at' => date('c'),
                'kind'        => 'state',
                'title'       => $eventTitle,
                'description' => $eventDescription,
            ];
        }

        $dir = dirname($this->stateFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        return @file_put_contents($this->stateFile, json_encode($overlay, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)) !== false;
    }
}

/** ---------- Фабрика + сервисные функции ---------- */

function order_repository(): OrderRepository
{
    static $repo = null;
    if ($repo !== null) {
        return $repo;
    }

    $pdo = db();
    if ($pdo !== null) {
        try {
            if (db_is_installed($pdo)) {
                return $repo = new PdoOrderRepository($pdo);
            }
            $GLOBALS['__db_error'] = 'Таблицы не найдены. Откройте install.php, чтобы создать схему и загрузить данные.';
        } catch (Throwable $e) {
            $GLOBALS['__db_error'] = $e->getMessage();
        }
    }

    return $repo = new JsonOrderRepository(
        dirname(__DIR__) . '/data/order.json',
        dirname(__DIR__) . '/var'
    );
}

function order_load(string $number): ?array
{
    $order = order_repository()->load($number);
    if ($order === null) {
        return null;
    }

    return apply_demo_presentation($order);
}

/** ---------- Установка/наполнение БД ---------- */

function order_install(PDO $pdo, bool $force = false): array
{
    $log = [];
    $log[] = ['schema', implode('; ', db_migrate($pdo))];

    $stmt = $pdo->prepare('SELECT id FROM orders WHERE number = ? LIMIT 1');
    $stmt->execute([app_config('app')['order_number']]);
    $existingId = $stmt->fetchColumn();

    if ($existingId && !$force) {
        $log[] = ['skip', 'Заявка уже загружена (id=' . $existingId . '), данные не изменены.'];

        return $log;
    }

    if ($existingId && $force) {
        $pdo->prepare('DELETE FROM orders WHERE id = ?')->execute([$existingId]);
        $log[] = ['reset', 'Старая заявка удалена (позиции и события удалены каскадно).'];
    }

    $src = json_decode((string) file_get_contents(dirname(__DIR__) . '/data/order.json'), true);
    if (!is_array($src)) {
        throw new RuntimeException('Не удалось прочитать data/order.json');
    }

    $created = (new DateTimeImmutable('now'))->modify('-2 days')->setTime(10, 24);
    $src['createdAt']    = $created->format('c');
    $src['processState'] = 'matching';
    $src['paymentState'] = 'unpaid';
    $order = normalize_order($src);

    $insert = $pdo->prepare(
        'INSERT INTO orders (number, created_at, currency, process_state, payment_state, payer_name, payer_inn, payer_kpp,
            payer_address, payer_email, payer_is_fictional, invoice_number, invoice_filename, invoice_is_training,
            invoice_note, processing_note, updated_at)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    $insert->execute([
        $order['number'],
        $created->format('Y-m-d H:i:s'),
        $order['currency'],
        $order['process_state'],
        $order['payment_state'],
        $order['payer']['name'],
        $order['payer']['inn'],
        $order['payer']['kpp'],
        $order['payer']['address'],
        $order['payer']['email'],
        $order['payer']['is_fictional'] ? 1 : 0,
        $order['invoice']['number'],
        $order['invoice']['filename'],
        $order['invoice']['is_training'] ? 1 : 0,
        $order['invoice']['note'],
        $order['processing_note'],
        date('Y-m-d H:i:s'),
    ]);
    $orderId = (int) $pdo->lastInsertId();
    $log[] = ['insert', 'Заявка № ' . $order['number'] . ' создана (id=' . $orderId . ').'];

    $itemInsert = $pdo->prepare(
        'INSERT INTO order_items (order_id, position, client_name, supplier_name, supplier_sku, quantity, unit,
            unit_price_kopecks, line_total_kopecks, shipping_eta, status, note)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
    );
    foreach ($order['items'] as $item) {
        $itemInsert->execute([
            $orderId,
            $item['position'],
            $item['client_name'],
            $item['supplier_name'],
            $item['supplier_sku'],
            (int) $item['quantity'],
            $item['unit'],
            $item['unit_price_kopecks'],
            $item['line_total_kopecks'],
            $item['shipping_eta'],
            $item['status'],
            $item['note'],
        ]);
    }
    $log[] = ['insert', 'Загружено позиций: ' . count($order['items']) . '.'];

    $eventInsert = $pdo->prepare('INSERT INTO order_events (order_id, occurred_at, kind, title, description) VALUES (?, ?, ?, ?, ?)');
    $events = [
        [$created, 'created', 'Заявка № ' . $order['number'] . ' получена', 'Заявка поступила из учётной системы и передана менеджеру.'],
        [$created->modify('+1 hour 26 minutes'), 'state', 'Заявка взята в работу', 'Начат подбор товаров поставщиков.'],
        [$created->modify('+1 day 3 hours'), 'note', 'Подобрано 9 позиций из 10', 'Одна позиция ожидает подтверждения наличия у поставщиков.'],
    ];
    foreach ($events as [$at, $kind, $title, $description]) {
        $eventInsert->execute([$orderId, $at->format('Y-m-d H:i:s'), $kind, $title, $description]);
    }
    $log[] = ['insert', 'Загружено событий журнала: ' . count($events) . '.'];

    return $log;
}
