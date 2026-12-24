<?php
/**
 * DDL-схема БД. Один источник правды для MySQL и SQLite.
 * Файл sql/mysql.sql генерируется из этой схемы командой: php tools/build-sql.php
 *
 * Модель данных:
 *   orders       — заявка: номер, состояние обработки, состояние оплаты, реквизиты плательщика, счёт;
 *   order_items  — позиции заявки: строка клиента + предложение поставщика, количество, цены в копейках;
 *   order_events — журнал событий заявки (аудит: кто/когда/что изменил).
 */

return static function (string $driver): array {
    $mysql = $driver === 'mysql';

    $orders = $mysql
        ? "CREATE TABLE IF NOT EXISTS orders (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            number VARCHAR(32) NOT NULL,
            created_at DATETIME NOT NULL,
            currency CHAR(3) NOT NULL DEFAULT 'RUB',
            process_state VARCHAR(32) NOT NULL DEFAULT 'received',
            payment_state VARCHAR(32) NOT NULL DEFAULT 'unpaid',
            payer_name VARCHAR(255) NOT NULL DEFAULT '',
            payer_inn VARCHAR(12) NOT NULL DEFAULT '',
            payer_kpp VARCHAR(12) NOT NULL DEFAULT '',
            payer_address VARCHAR(255) NOT NULL DEFAULT '',
            payer_email VARCHAR(190) NOT NULL DEFAULT '',
            payer_is_fictional TINYINT(1) NOT NULL DEFAULT 1,
            invoice_number VARCHAR(64) NOT NULL DEFAULT '',
            invoice_filename VARCHAR(190) NOT NULL DEFAULT '',
            invoice_is_training TINYINT(1) NOT NULL DEFAULT 1,
            invoice_note VARCHAR(255) NOT NULL DEFAULT '',
            processing_note TEXT NULL,
            updated_at DATETIME NOT NULL,
            PRIMARY KEY (id),
            UNIQUE KEY uniq_orders_number (number)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        : "CREATE TABLE IF NOT EXISTS orders (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            number TEXT NOT NULL UNIQUE,
            created_at TEXT NOT NULL,
            currency TEXT NOT NULL DEFAULT 'RUB',
            process_state TEXT NOT NULL DEFAULT 'received',
            payment_state TEXT NOT NULL DEFAULT 'unpaid',
            payer_name TEXT NOT NULL DEFAULT '',
            payer_inn TEXT NOT NULL DEFAULT '',
            payer_kpp TEXT NOT NULL DEFAULT '',
            payer_address TEXT NOT NULL DEFAULT '',
            payer_email TEXT NOT NULL DEFAULT '',
            payer_is_fictional INTEGER NOT NULL DEFAULT 1,
            invoice_number TEXT NOT NULL DEFAULT '',
            invoice_filename TEXT NOT NULL DEFAULT '',
            invoice_is_training INTEGER NOT NULL DEFAULT 1,
            invoice_note TEXT NOT NULL DEFAULT '',
            processing_note TEXT,
            updated_at TEXT NOT NULL
        )";

    $items = $mysql
        ? "CREATE TABLE IF NOT EXISTS order_items (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id INT UNSIGNED NOT NULL,
            position SMALLINT UNSIGNED NOT NULL,
            client_name VARCHAR(500) NOT NULL,
            supplier_name VARCHAR(500) NULL,
            supplier_sku VARCHAR(64) NULL,
            quantity INT UNSIGNED NOT NULL DEFAULT 0,
            unit VARCHAR(16) NOT NULL DEFAULT 'шт.',
            unit_price_kopecks BIGINT NULL,
            line_total_kopecks BIGINT NULL,
            shipping_eta VARCHAR(120) NULL,
            status VARCHAR(32) NOT NULL DEFAULT 'pending',
            note VARCHAR(255) NULL,
            PRIMARY KEY (id),
            KEY idx_items_order (order_id, position),
            CONSTRAINT fk_items_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        : "CREATE TABLE IF NOT EXISTS order_items (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
            position INTEGER NOT NULL,
            client_name TEXT NOT NULL,
            supplier_name TEXT,
            supplier_sku TEXT,
            quantity INTEGER NOT NULL DEFAULT 0,
            unit TEXT NOT NULL DEFAULT 'шт.',
            unit_price_kopecks INTEGER,
            line_total_kopecks INTEGER,
            shipping_eta TEXT,
            status TEXT NOT NULL DEFAULT 'pending',
            note TEXT
        )";

    $events = $mysql
        ? "CREATE TABLE IF NOT EXISTS order_events (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            order_id INT UNSIGNED NOT NULL,
            occurred_at DATETIME NOT NULL,
            kind VARCHAR(32) NOT NULL,
            title VARCHAR(190) NOT NULL,
            description VARCHAR(500) NULL,
            PRIMARY KEY (id),
            KEY idx_events_order (order_id, occurred_at),
            CONSTRAINT fk_events_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        : "CREATE TABLE IF NOT EXISTS order_events (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            order_id INTEGER NOT NULL REFERENCES orders (id) ON DELETE CASCADE,
            occurred_at TEXT NOT NULL,
            kind TEXT NOT NULL,
            title TEXT NOT NULL,
            description TEXT
        )";

    $list = [$orders, $items, $events];
    if (!$mysql) {
        $list[] = 'CREATE INDEX IF NOT EXISTS idx_items_order ON order_items (order_id, position)';
        $list[] = 'CREATE INDEX IF NOT EXISTS idx_events_order ON order_events (order_id, occurred_at)';
    }

    return $list;
};
