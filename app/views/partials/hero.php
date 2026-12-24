<?php
/**
 * Шапка заявки: что за заявка, что с ней сейчас, итог и главное действие (счёт).
 * Слева — название, статус и «что дальше». Справа — сумма, состояние оплаты и кнопки счёта.
 * Требование действия (если оно есть) — отдельным блоком под обеими колонками.
 */
$company = app_config('company');
$stats   = $order['stats'];
$process = $order['process'];
$payment = $order['payment'];
$invoice = $order['invoice'];
$avail   = $order['invoice_availability'];

$hasTotal = $stats['matched'] > 0;
$positionsWord = ru_plural($stats['total_items'], ['позиция', 'позиции', 'позиций']);
?>
<section class="card hero" aria-labelledby="order-title">
    <div class="hero__grid">
        <div class="hero__main">
            <nav class="crumbs" aria-label="Навигационная цепочка">
                <span>Кабинет покупателя</span>
                <span class="crumbs__sep" aria-hidden="true">/</span>
                <span class="crumbs__current">Заявка № <?= e($order['number']) ?></span>
            </nav>

            <div class="hero__title-row">
                <h1 id="order-title">Заявка № <?= e($order['number']) ?></h1>
                <span class="pill pill--<?= e($process['tone']) ?>">
                    <span class="pill__dot" aria-hidden="true"></span>
                    <?= e($process['label']) ?>
                </span>
            </div>

            <p class="hero__meta">
                <span>создана <?= e(ru_datetime($order['created_at'])) ?></span>
                <span class="dot" aria-hidden="true"></span>
                <span><?= e($order['payer']['name']) ?></span>
                <span class="dot" aria-hidden="true"></span>
                <span><?= $stats['total_items'] ?> <?= e($positionsWord) ?></span>
            </p>

            <p class="hero__summary"><?= e($process['summary']) ?></p>

            <p class="hero__next">
                <span class="hero__next-icon"><?= icon('arrow', 18) ?></span>
                <span><strong>Что дальше:</strong> <?= e($process['next']) ?></span>
            </p>

            <div class="hero__progress">
                <div class="hero__progress-head">
                    <span>Подбор позиций</span>
                    <span class="hero__progress-value">
                        <strong><?= $stats['matched'] ?></strong> из <?= $stats['total_items'] ?>
                        <?= e(ru_plural($stats['total_items'], ['позиции', 'позиций', 'позиций'])) ?>
                        · <?= $order['progress'] ?>%
                    </span>
                </div>
                <div class="progress" role="progressbar" aria-valuenow="<?= $order['progress'] ?>"
                     aria-valuemin="0" aria-valuemax="100"
                     aria-label="Подобрано позиций: <?= $stats['matched'] ?> из <?= $stats['total_items'] ?>">
                    <span class="progress__bar" style="width: <?= $order['progress'] ?>%"></span>
                </div>
            </div>
        </div>

        <aside class="hero__aside">
            <div class="total-box">
                <span class="total-box__label">
                    <?= $hasTotal ? 'Итог по подобранным позициям' : 'Итог по заявке' ?>
                </span>
                <?php if ($hasTotal): ?>
                    <span class="total-box__value"><?= e(fmt_money_short($stats['evaluated_total'])) ?></span>
                <?php else: ?>
                    <span class="total-box__pending">уточняется</span>
                <?php endif; ?>
                <span class="total-box__caption">
                    <?php if ($hasTotal): ?>
                        по <?= $stats['matched'] ?> из <?= $stats['total_items'] ?> <?= e(ru_plural($stats['total_items'], ['позиции', 'позиций', 'позиций'])) ?>
                    <?php else: ?>
                        позиции ещё не подобраны
                    <?php endif; ?>
                </span>

                <?php if ($hasTotal && $stats['unevaluated'] > 0): ?>
                    <span class="total-box__note">
                        <?= icon('alert', 15) ?>
                        <?= $stats['unevaluated'] ?> <?= e(ru_plural($stats['unevaluated'], ['позиция', 'позиции', 'позиций'])) ?>
                        ещё без цены — итог может измениться
                    </span>
                <?php elseif (!$hasTotal): ?>
                    <span class="total-box__note">
                        <?= icon('clock', 15) ?>
                        Итог появится, когда менеджер подберёт товары.
                    </span>
                <?php endif; ?>
            </div>

            <div class="hero__payment">
                <span class="payment-label">Оплата</span>
                <span class="pill pill--sm pill--<?= e($payment['tone']) ?>"><?= e($payment['label']) ?></span>
            </div>

            <div class="hero__actions">
                <?php if ($avail['available']): ?>
                    <a class="btn btn--primary btn--block" href="download-invoice.php?file=<?= e(rawurlencode($invoice['filename'])) ?>">
                        <?= icon('download', 18) ?> Скачать счёт PDF
                    </a>
                    <a class="hero__link" href="download-invoice.php?file=<?= e(rawurlencode($invoice['filename'])) ?>&mode=view" target="_blank" rel="noopener">
                        <?= icon('eye', 16) ?> Открыть счёт в браузере
                    </a>
                <?php else: ?>
                    <span class="btn btn--primary btn--block is-disabled" aria-disabled="true">
                        <?= icon('download', 18) ?> Счёт пока недоступен
                    </span>
                    <p class="hero__hint"><?= e($avail['reason']) ?></p>
                <?php endif; ?>
            </div>

            <p class="hero__invoice-meta">
                <?php if (!$avail['available']): ?>
                    Счёт № <?= e($invoice['number']) ?> сформируем после подбора товаров
                <?php elseif ($avail['final']): ?>
                    Счёт № <?= e($invoice['number']) ?> · итоговый документ
                <?php else: ?>
                    Счёт № <?= e($invoice['number']) ?> · предварительный: обновится после подбора всех позиций
                <?php endif; ?>
            </p>
        </aside>
    </div>

    <?php if (!empty($process['buyer_action'])): ?>
        <div class="alert alert--action hero__alert">
            <span class="alert__icon"><?= icon('alert', 20) ?></span>
            <div class="alert__body">
                <strong>Требуется ваше действие</strong>
                <p><?= e($process['buyer_action']) ?></p>
            </div>
            <a class="btn btn--small btn--outline" href="mailto:<?= e($company['email']) ?>?subject=<?= rawurlencode('Заявка № ' . $order['number']) ?>">
                Написать менеджеру
            </a>
        </div>
    <?php endif; ?>
</section>
