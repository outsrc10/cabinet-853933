<?php
/** Журнал событий заявки: что и когда происходило. Свёрнут, чтобы не мешать главному. */
$events = $order['events'] ?? [];
$kindIcon = ['created' => 'document', 'state' => 'layers', 'note' => 'clock', 'invoice' => 'document', 'payment' => 'check'];
?>
<details class="card history">
    <summary class="history__summary">
        <span class="history__summary-main"><?= icon('layers', 18) ?> История заявки</span>
        <span class="muted history__count">
            <?= count($events) ?> <?= e(ru_plural(count($events), ['событие', 'события', 'событий'])) ?>
        </span>
    </summary>

    <?php if (!$events): ?>
        <p class="muted history__empty">Событий пока нет.</p>
    <?php else: ?>
        <ol class="timeline">
            <?php foreach ($events as $event): ?>
                <li class="timeline__item">
                    <span class="timeline__dot"><?= icon($kindIcon[$event['kind']] ?? 'clock', 14) ?></span>
                    <span class="timeline__body">
                        <span class="timeline__title"><?= e($event['title']) ?></span>
                        <?php if (!empty($event['description'])): ?>
                            <span class="timeline__desc"><?= e($event['description']) ?></span>
                        <?php endif; ?>
                        <time class="timeline__time" datetime="<?= e($event['occurred_at']) ?>"><?= e(ru_date_short($event['occurred_at'])) ?></time>
                    </span>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</details>
