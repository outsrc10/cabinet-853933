-- ---------------------------------------------------------------------------
-- Кабинет покупателя: схема БД для MySQL 5.7+ / 8.x / MariaDB 10.4+
--
-- Файл сгенерирован из app/schema.php командой: php tools/build-sql.php
-- Обычно применять вручную не нужно: install.php создаёт таблицы сам.
-- Этот файл удобен, если хочется создать схему через phpMyAdmin.
--
-- Кодировка: utf8mb4, движок InnoDB. Денежные значения — целые числа в копейках.
-- Начальные данные (учебная заявка) загружаются в install.php из data/order.json.
-- ---------------------------------------------------------------------------

SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS orders (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_items (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS order_events (
    id INT UNSIGNED NOT NULL AUTO_INCREMENT,
    order_id INT UNSIGNED NOT NULL,
    occurred_at DATETIME NOT NULL,
    kind VARCHAR(32) NOT NULL,
    title VARCHAR(190) NOT NULL,
    description VARCHAR(500) NULL,
    PRIMARY KEY (id),
    KEY idx_events_order (order_id, occurred_at),
    CONSTRAINT fk_events_order FOREIGN KEY (order_id) REFERENCES orders (id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

