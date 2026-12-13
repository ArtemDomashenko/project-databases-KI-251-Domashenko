<?php
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод запиту не дозволено.');
}

csrf_check();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    flash('error', 'Некоректний ідентифікатор клієнта.');
    redirect('index.php');
}

$pdo = db();

try {
    $stmt = $pdo->prepare("
        DELETE FROM Client
        WHERE client_id = :id
    ");

    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        flash('success', 'Клієнта успішно видалено.');
    } else {
        flash('error', 'Клієнта не знайдено.');
    }

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash(
            'error',
            'Неможливо видалити клієнта, оскільки з ним пов’язані замовлення.'
        );
    } else {
        flash('error', 'Не вдалося видалити клієнта.');
    }
}

redirect('index.php');