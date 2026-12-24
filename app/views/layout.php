<?php
/** @var string $content */
/** @var array $company */
$company = $company ?? app_config('company');
$flash = flash();
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="color-scheme" content="light">
    <title><?= e($pageTitle) ?></title>
    <meta name="description" content="Кабинет покупателя: статус обработки заявки, позиции, итог и счёт.">
    <link rel="stylesheet" href="<?= e(asset('styles.css')) ?>">
    <link rel="icon" href="data:image/svg+xml,<?= rawurlencode('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 32 32"><rect width="32" height="32" rx="8" fill="#1d4ed8"/><path d="M9 21V13l7-4 7 4v8l-7 4-7-4Z" fill="none" stroke="#fff" stroke-width="2" stroke-linejoin="round"/></svg>') ?>">
</head>
<body>
<a class="skip-link" href="#main">Перейти к содержимому</a>

<header class="topbar">
    <div class="container topbar__inner">
        <a class="brand" href="index.php">
            <span class="brand__mark" aria-hidden="true">
                <svg width="26" height="26" viewBox="0 0 32 32" fill="none">
                    <path d="M9 21.5V12.7l7-4 7 4v8.8l-7 4-7-4Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                    <path d="m9 12.7 7 4 7-4M16 16.7v8" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                </svg>
            </span>
            <span class="brand__text">
                <strong><?= e($company['name']) ?></strong>
                <small><?= e($company['tagline']) ?></small>
            </span>
        </a>

        <div class="topbar__meta">
            <span class="badge badge--demo"><?= icon('sparkle', 15) ?> Учебный прототип</span>
            <span class="topbar__contact">
                <span class="topbar__contact-label"><?= e($company['manager']) ?></span>
                <a href="tel:<?= e(preg_replace('/[^+\d]/', '', $company['phone'])) ?>"><?= e($company['phone']) ?></a>
            </span>
        </div>
    </div>
</header>

<?php if ($flash): ?>
    <div class="container">
        <div class="flash flash--<?= e($flash['type']) ?>" role="status">
            <?= $flash['type'] === 'success' ? icon('check', 18) : icon('alert', 18) ?>
            <span><?= e($flash['message']) ?></span>
        </div>
    </div>
<?php endif; ?>

<main id="main" class="container page">
    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container site-footer__inner">
        <p>
            <strong><?= e($company['name']) ?> · кабинет покупателя</strong> — прототип для проверки сценария обработки заявки.
        </p>
        <p class="muted">
            Все реквизиты, товары и счёт — учебные и вымышленные. Документ не предназначен для оплаты.
            <?= e($company['manager']) ?> · <a href="mailto:<?= e($company['email']) ?>"><?= e($company['email']) ?></a> · <?= e($company['hours']) ?>
        </p>
    </div>
</footer>

<?php if (!empty($showDemoPanel)) { partial('demo-panel', ['order' => $order]); } ?>

<script src="<?= e(asset('app.js')) ?>" defer></script>
</body>
</html>
