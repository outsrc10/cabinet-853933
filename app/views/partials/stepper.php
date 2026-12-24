<?php
/** Полоса этапов обработки заявки. Показывает, что пройдено, где заявка сейчас и что впереди. */
$stages = $order['stages'];
$statusText = ['done' => 'Пройдено', 'current' => 'Сейчас', 'todo' => 'Впереди'];
$isCancelled = $order['process']['state'] === 'cancelled';
?>
<section class="card steps-card" aria-labelledby="steps-title">
    <div class="card__head">
        <h2 id="steps-title" class="card__title">Этапы обработки</h2>
        <span class="card__hint">
            <?= $isCancelled ? 'Заявка остановлена' : 'Текущий этап: ' . e($order['process']['label']) ?>
        </span>
    </div>

    <ol class="steps<?= $isCancelled ? ' steps--cancelled' : '' ?>">
        <?php foreach ($stages as $stage): ?>
            <li class="steps__item is-<?= e($stage['status']) ?>">
                <span class="steps__marker" aria-hidden="true">
                    <?php if ($stage['status'] === 'done'): ?>
                        <?= icon('check', 16) ?>
                    <?php elseif ($stage['status'] === 'current'): ?>
                        <span class="steps__pulse"></span>
                    <?php endif; ?>
                </span>
                <span class="steps__text">
                    <span class="steps__label"><?= e($stage['label']) ?></span>
                    <span class="steps__status"><?= e($statusText[$stage['status']] ?? '') ?></span>
                </span>
            </li>
        <?php endforeach; ?>
    </ol>

    <?php if ($isCancelled): ?>
        <p class="steps__note">
            <?= icon('alert', 16) ?>
            Заявка отменена — этапы обработки остановлены. Документы остаются доступны для истории.
        </p>
    <?php endif; ?>
</section>
