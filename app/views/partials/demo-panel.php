<?php
/**
 * Панель демонстрации состояний.
 * Работает без JavaScript (обычные кнопки в форме), т.к. это <details> + POST-форма.
 */
$current  = $order['process']['state'];
$matrix   = demo_state_matrix();
$stateCount = count($matrix);
$step = 1;
foreach ($matrix as $key => $row) {
    if ($key === $current) {
        break;
    }
    $step++;
}
?>
<details class="demo" id="demo-panel">
    <summary class="demo__toggle">
        <span class="demo__toggle-icon"><?= icon('sparkle', 18) ?></span>
        <span class="demo__toggle-text">
            <strong>Демо: состояния заявки</strong>
            <small><?= $step ?> из <?= $stateCount ?> · <?= e($order['process']['label']) ?></small>
        </span>
    </summary>

    <div class="demo__body">
        <p class="demo__hint">
            Прототип: состояние можно переключить, чтобы увидеть, как меняется страница.
            В продукте состояние меняет сотрудник после обработки заявки.
        </p>

        <form method="post" action="index.php" class="demo__form">
            <input type="hidden" name="action" value="set_state">
            <input type="hidden" name="csrf" value="<?= e(csrf_token()) ?>">

            <div class="demo__grid">
                <?php foreach ($matrix as $key => $row): ?>
                    <button type="submit"
                            name="state"
                            value="<?= e($key) ?>"
                            class="demo__btn<?= $key === $current ? ' is-active' : '' ?>"
                            <?= $key === $current ? 'aria-current="true"' : '' ?>>
                        <span class="demo__btn-label"><?= e($row['label']) ?></span>
                        <span class="demo__btn-desc"><?= e($row['description']) ?></span>
                    </button>
                <?php endforeach; ?>
            </div>
        </form>

        <p class="demo__foot">
            Оплата в прототипе не проводится: состояния оплаты показываются как часть сценария.
        </p>
    </div>
</details>
