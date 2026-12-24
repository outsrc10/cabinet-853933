<?php
/** Страница ошибки/пустого состояния: объясняет причину и что делать. */
?>
<section class="card empty-state">
    <span class="empty-state__icon"><?= icon('alert', 26) ?></span>
    <h1><?= e($heading ?? 'Что-то пошло не так') ?></h1>
    <p><?= e($message ?? '') ?></p>

    <?php if (!empty($action)): ?>
        <p>
            <a class="btn btn--primary" href="<?= e($action['href']) ?>"><?= e($action['label']) ?></a>
        </p>
    <?php endif; ?>

    <?php if (db_error() && !empty(app_config('app')['debug'])): ?>
        <details class="empty-state__debug">
            <summary>Диагностика</summary>
            <pre><?= e((string) db_error()) ?></pre>
            <pre>driver: <?= e(db_driver()) ?></pre>
        </details>
    <?php endif; ?>

    <p class="muted">
        Проверьте настройки подключения в <code>app/config.php</code> или <code>app/config.local.php</code>
        и выполните установку: <code>php tools/install-cli.php</code> или <code>install.php</code> в браузере.
    </p>
</section>
