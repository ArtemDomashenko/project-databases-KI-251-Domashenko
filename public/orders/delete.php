<?php
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод запиту не дозволено.');
}

csrf_check();

$id = (int)($_POST['id'] ?? 0);

if ($id <= 0) {
    flash('error', 'Некоректний ідентифікатор замовлення.');
    redirect('index.php');
}

$pdo = db();

try {
    $stmt = $pdo->prepare("
        DELETE FROM Orders
        WHERE order_id = :id
    ");

    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        flash('success', 'Замовлення успішно видалено.');
    } else {
        flash('error', 'Замовлення не знайдено.');
    }

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash(
            'error',
            'Неможливо видалити замовлення, оскільки з ним пов’язані позиції замовлення.'
        );
    } else {
        flash('error', 'Не вдалося видалити замовлення.');
    }
}

redirect('index.php');