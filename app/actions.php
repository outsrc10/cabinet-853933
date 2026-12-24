<?php
/**
 * Обработка действий пользователя (POST + редирект, PRG).
 *
 * В прототипе единственное действие — демонстрационное переключение состояния заявки.
 * Переход валидируется по списку допустимых состояний; в реальном продукте такое
 * действие делал бы сотрудник из внутренней панели, а покупателю оно недоступно.
 */

function handle_actions(): void
{
    if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
        return;
    }

    $action = (string) ($_POST['action'] ?? '');
    if ($action !== 'set_state') {
        return;
    }

    if (!app_config('app')['demo_mode']) {
        flash('Переключение состояний доступно только в демо-режиме.', 'error');
        redirect('index.php');
    }

    if (!csrf_check($_POST['csrf'] ?? null)) {
        flash('Форма устарела, обновите страницу и попробуйте снова.', 'error');
        redirect('index.php');
    }

    $target = (string) ($_POST['state'] ?? '');
    $matrix = demo_state_matrix();
    if (!isset($matrix[$target])) {
        flash('Неизвестное состояние: ' . $target, 'error');
        redirect('index.php');
    }

    $number = (string) app_config('app')['order_number'];
    $row = $matrix[$target];

    $title = $target === 'cancelled'
        ? 'Заявка отменена (демо)'
        : 'Состояние изменено на «' . process_state_meta($row['process'])['label'] . '» (демо)';

    $ok = order_repository()->setProcessState(
        $number,
        $row['process'],
        $row['payment'],
        $title,
        'Демонстрационный переход из панели прототипа. В продукте состояние меняет сотрудник после обработки заявки.'
    );

    flash(
        $ok
            ? 'Состояние заявки изменено: ' . process_state_meta($row['process'])['label'] . '.'
            : 'Не удалось сохранить состояние (хранилище недоступно для записи).',
        $ok ? 'success' : 'error'
    );

    redirect('index.php');
}

function flash(?string $message = null, string $type = 'info'): ?array
{
    if ($message !== null) {
        $_SESSION['flash'] = ['message' => $message, 'type' => $type];

        return null;
    }

    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);

    return $flash;
}

function redirect(string $url): void
{
    header('Location: ' . $url, true, 303);
    exit;
}
