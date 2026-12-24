<?php
/** Правая колонка: итог, счёт, плательщик, контакты. На мобильных — под позициями. */
$company = app_config('company');
$stats   = $order['stats'];
$payment = $order['payment'];
$invoice = $order['invoice'];
$payer   = $order['payer'];
$avail   = $order['invoice_availability'];
[$rublesWords, $kopeckWords] = money_in_words($stats['evaluated_total']);
?>
<div class="sidebar">

    <section class="card totals" aria-labelledby="totals-title">
        <h2 id="totals-title" class="card__title">Итог заявки</h2>

        <dl class="totals__list">
            <div class="totals__row">
                <dt>Позиций в заявке</dt>
                <dd><?= $stats['total_items'] ?></dd>
            </div>
            <div class="totals__row">
                <dt>Подобрано с ценой</dt>
                <dd><?= $stats['matched'] ?></dd>
            </div>
            <?php if ($stats['pending'] > 0): ?>
                <div class="totals__row totals__row--muted">
                    <dt>Ожидает подбора</dt>
                    <dd><?= $stats['pending'] ?></dd>
                </div>
            <?php endif; ?>
            <?php if ($stats['needs_clarification'] > 0): ?>
                <div class="totals__row totals__row--muted">
                    <dt>Ждёт уточнения</dt>
                    <dd><?= $stats['needs_clarification'] ?></dd>
                </div>
            <?php endif; ?>
        </dl>

        <div class="totals__sum">
            <span class="totals__sum-label">Итог по подобранным позициям</span>
            <span class="totals__sum-value"><?= $stats['matched'] > 0 ? e(fmt_money($stats['evaluated_total'])) : '—' ?></span>
            <?php if ($stats['matched'] > 0): ?>
                <span class="totals__sum-words"><?= e($rublesWords) ?> <?= e($kopeckWords) ?></span>
            <?php endif; ?>
        </div>

        <?php if ($stats['unevaluated'] > 0): ?>
            <p class="totals__notice">
                <?= icon('alert', 16) ?>
                <span>
                    Итог <strong>предварительный</strong>: <?= $stats['unevaluated'] ?>
                    <?= e(ru_plural($stats['unevaluated'], ['позиция', 'позиции', 'позиций'])) ?>
                    без цены. Сумма увеличится после подбора — счёт и итог обновятся на этой странице.
                </span>
            </p>
        <?php endif; ?>

        <div class="totals__payment">
            <span class="totals__payment-label">Оплата</span>
            <span class="pill pill--sm pill--<?= e($payment['tone']) ?>"><?= e($payment['label']) ?></span>
            <span class="totals__payment-hint"><?= e($payment['hint']) ?></span>
        </div>
    </section>

    <section class="card invoice-card" aria-labelledby="invoice-title">
        <div class="invoice-card__head">
            <span class="invoice-card__icon"><?= icon('document', 22) ?></span>
            <div>
                <h2 id="invoice-title" class="card__title">Счёт № <?= e($invoice['number']) ?></h2>
                <p class="card__subtitle">
                    <?= $avail['final'] ? 'Итоговый документ по заявке' : 'Предварительный документ по заявке' ?>
                    · PDF
                </p>
            </div>
        </div>

        <?php if ($avail['available']): ?>
            <div class="invoice-card__actions">
                <a class="btn btn--primary btn--block" href="download-invoice.php?file=<?= e(rawurlencode($invoice['filename'])) ?>">
                    <?= icon('download', 18) ?> Скачать PDF
                </a>
                <a class="btn btn--ghost btn--block" href="download-invoice.php?file=<?= e(rawurlencode($invoice['filename'])) ?>&mode=view" target="_blank" rel="noopener">
                    <?= icon('eye', 18) ?> Посмотреть
                </a>
            </div>
            <?php if (!$avail['final']): ?>
                <p class="invoice-card__hint">
                    <?= icon('clock', 15) ?>
                    Документ предварительный: после подбора всех позиций счёт будет перевыставлен с итоговой суммой.
                </p>
            <?php endif; ?>
            <p class="invoice-card__note"><?= e($invoice['note']) ?></p>
        <?php else: ?>
            <p class="invoice-card__unavailable">
                <?= icon('clock', 18) ?>
                <span><?= e($avail['reason']) ?></span>
            </p>
        <?php endif; ?>
    </section>

    <section class="card payer-card" aria-labelledby="payer-title">
        <div class="card__head">
            <h2 id="payer-title" class="card__title">Плательщик</h2>
            <?php if ($payer['is_fictional']): ?>
                <span class="badge badge--muted">учебные данные</span>
            <?php endif; ?>
        </div>

        <p class="payer-card__name"><?= icon('building', 18) ?> <?= e($payer['name']) ?></p>

        <dl class="payer-card__list">
            <div><dt>ИНН</dt><dd><?= e($payer['inn']) ?></dd></div>
            <div><dt>КПП</dt><dd><?= e($payer['kpp']) ?></dd></div>
            <div><dt>Адрес</dt><dd><?= e($payer['address']) ?></dd></div>
            <div><dt>E-mail</dt><dd><a href="mailto:<?= e($payer['email']) ?>"><?= e($payer['email']) ?></a></dd></div>
        </dl>

        <p class="payer-card__note"><?= e($payer['note']) ?></p>
    </section>

    <section class="card help-card" aria-labelledby="help-title">
        <h2 id="help-title" class="card__title">Вопросы по заявке</h2>
        <p class="help-card__manager"><?= e($company['manager']) ?></p>
        <ul class="help-card__contacts">
            <li><?= icon('phone', 16) ?> <a href="tel:<?= e(preg_replace('/[^+\d]/', '', $company['phone'])) ?>"><?= e($company['phone']) ?></a></li>
            <li><?= icon('mail', 16) ?> <a href="mailto:<?= e($company['email']) ?>?subject=<?= rawurlencode('Заявка № ' . $order['number']) ?>"><?= e($company['email']) ?></a></li>
            <li><?= icon('clock', 16) ?> <?= e($company['hours']) ?></li>
        </ul>
        <a class="btn btn--outline btn--block" href="mailto:<?= e($company['email']) ?>?subject=<?= rawurlencode('Заявка № ' . $order['number']) ?>">
            Написать менеджеру
        </a>
    </section>
</div>
