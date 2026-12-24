<?php
/** Позиции заявки: строка клиента + предложение поставщика, количество, цена, сумма, отгрузка. */
$stats = $order['stats'];
$matchedItems = array_values(array_filter($order['items'], static fn($i) => $i['status'] === 'matched'));
?>
<section class="card items-card" aria-labelledby="items-title">
    <div class="card__head">
        <div>
            <h2 id="items-title" class="card__title">Позиции заявки</h2>
            <p class="card__subtitle">
                <?= $stats['total_items'] ?> <?= e(ru_plural($stats['total_items'], ['позиция', 'позиции', 'позиций'])) ?>,
                <?= e(items_summary($stats)) ?>
            </p>
        </div>
        <a class="btn btn--small btn--outline" href="export.php">
            <?= icon('download', 16) ?> Скачать позиции (CSV)
        </a>
    </div>

    <div class="table-wrap">
        <table class="items-table">
            <caption class="visually-hidden">Позиции заявки № <?= e($order['number']) ?></caption>
            <thead>
            <tr>
                <th scope="col" class="col-no">№</th>
                <th scope="col">Товар в заявке и предложение поставщика</th>
                <th scope="col" class="col-num">Кол-во</th>
                <th scope="col" class="col-num">Цена</th>
                <th scope="col" class="col-num">Сумма</th>
                <th scope="col" class="col-ship">Отгрузка</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($order['items'] as $item): ?>
                <?php
                $isMatched = $item['status'] === 'matched';
                $isClarify = $item['status'] === 'needs_clarification';
                $rowClass = $isMatched ? 'is-matched' : ($isClarify ? 'is-clarify' : 'is-pending');
                ?>
                <tr class="items-row <?= $rowClass ?>">
                    <td class="col-no" data-label="№"><?= (int) $item['position'] ?></td>

                    <td class="col-product" data-label="Товар">
                        <span class="item-client"><?= e($item['client_name']) ?></span>

                        <?php if ($isMatched): ?>
                            <span class="item-offer">
                                <span class="item-offer__label">Предложено</span>
                                <span class="item-offer__name"><?= e($item['supplier_name']) ?></span>
                                <?php if (!empty($item['supplier_sku'])): ?>
                                    <span class="sku" title="Артикул поставщика">арт. <?= e($item['supplier_sku']) ?></span>
                                <?php endif; ?>
                            </span>                        <?php elseif ($isClarify): ?>
                            <span class="item-offer item-offer--clarify">
                                <span class="item-offer__label">Нужно уточнение</span>
                                <span class="item-offer__name"><?= e($item['note'] ?? 'Менеджер ждёт вашего подтверждения по аналогу.') ?></span>
                            </span>
                        <?php else: ?>
                            <span class="item-offer item-offer--pending">
                                <span class="item-offer__label">Предложения пока нет</span>
                                <span class="item-offer__name">Менеджер подбирает товар у поставщиков — цена и срок отгрузки появятся после подтверждения наличия.</span>
                            </span>
                        <?php endif; ?>
                    </td>

                    <td class="col-num" data-label="Кол-во">
                        <span class="qty-value"><?= e(fmt_qty((float) $item['quantity'])) ?></span>
                        <span class="qty-unit"><?= e($item['unit']) ?></span>
                    </td>

                    <td class="col-num" data-label="Цена">
                        <?php if ($item['unit_price_kopecks'] !== null): ?>
                            <?= e(fmt_money((int) $item['unit_price_kopecks'])) ?>
                        <?php else: ?>
                            <span class="no-data" title="Цена появится после подбора">—</span>
                        <?php endif; ?>
                    </td>

                    <td class="col-num col-sum" data-label="Сумма">
                        <?php if ($item['line_total_kopecks'] !== null): ?>
                            <strong><?= e(fmt_money((int) $item['line_total_kopecks'])) ?></strong>
                        <?php else: ?>
                            <span class="no-data no-data--text">не рассчитана</span>
                        <?php endif; ?>
                    </td>

                    <td class="col-ship" data-label="Отгрузка">
                        <?php if ($isMatched && !empty($item['shipping_eta'])): ?>
                            <span class="eta"><?= e($item['shipping_eta']) ?></span>
                        <?php elseif ($isClarify): ?>
                            <span class="chip chip--warn">Ждём ответ</span>
                        <?php else: ?>
                            <span class="chip chip--muted">Подбираем</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>

            <tfoot>
            <tr>
                <td colspan="4" class="items-foot__label">
                    Итог по подобранным позициям
                    <span class="items-foot__hint"><?= $stats['matched'] ?> из <?= $stats['total_items'] ?> <?= e(ru_plural($stats['total_items'], ['позиции', 'позиций', 'позиций'])) ?></span>
                </td>
                <td class="col-num items-foot__sum" colspan="2">
                    <?php if ($stats['matched'] > 0): ?>
                        <strong><?= e(fmt_money($stats['evaluated_total'])) ?></strong>
                    <?php else: ?>
                        <span class="no-data">—</span>
                    <?php endif; ?>
                </td>
            </tr>
            </tfoot>
        </table>
    </div>

    <?php if ($stats['unevaluated'] > 0): ?>
        <p class="items-note">
            <?= icon('alert', 16) ?>
            <span>
                <?= $stats['unevaluated'] ?> <?= e(ru_plural($stats['unevaluated'], ['позиция', 'позиции', 'позиций'])) ?>
                пока без предложения — это не бесплатный товар и не ошибка заявки.
                Такие позиции не входят в итог: сумма и срок отгрузки появятся, когда менеджер подберёт товар.
            </span>
        </p>
    <?php endif; ?>

    <?php if ($matchedItems && count(array_unique(array_column($matchedItems, 'shipping_eta'))) > 1): ?>
        <p class="items-foot-text">
            Сроки отгрузки отличаются по позициям: часть товара едет со склада поставщика дольше.
            Заказ может быть отгружен несколькими партиями — итоговый срок сообщит менеджер.
        </p>
    <?php endif; ?>
</section>
