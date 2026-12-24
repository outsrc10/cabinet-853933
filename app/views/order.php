<?php
/**
 * Страница заявки: главный экран кабинета покупателя.
 * Порядок блоков — по важности для покупателя:
 *   1) что за заявка и что с ней сейчас (шапка + статус);
 *   2) на каком этапе обработка (степпер);
 *   3) что подобрано и сколько стоит (позиции + итог);
 *   4) что делать дальше (счёт, оплата, контакты).
 */
$company = app_config('company');
$showDemoPanel = (bool) app_config('app')['demo_mode'];
$order = $order;
?>
<div class="order-page">

    <?php partial('hero', ['order' => $order]); ?>

    <?php partial('stepper', ['order' => $order]); ?>

    <div class="layout-grid">
        <div class="layout-grid__main">
            <?php partial('items', ['order' => $order]); ?>
            <?php partial('history', ['order' => $order]); ?>
        </div>

        <?php partial('sidebar', ['order' => $order]); ?>
    </div>

    <p class="disclaimer">
        <?= icon('alert', 16) ?>
        <span>
            Учебный прототип кабинета покупателя. Реквизиты, товары и счёт вымышлены, платежи не проводятся,
            данные приходят из учебного набора. Демо-состояния переключаются вручную.
        </span>
    </p>
</div>
