<?php
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод запиту не дозволено.');
}

csrf_check();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    flash('error', 'Некоректний ідентифікатор категорії.');
    redirect('index.php');
}

$pdo = db();

try {
    $stmt = $pdo->prepare("
        DELETE FROM Category
        WHERE category_id = :id
    ");

    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        flash('success', 'Категорію успішно видалено.');
    } else {
        flash('error', 'Категорію не знайдено.');
    }

} catch (PDOException $e) {
    if ($e->getCode() === '23000') {
        flash(
            'error',
            'Неможливо видалити категорію, оскільки з нею пов’язані автозапчастини.'
        );
    } else {
        flash('error', 'Не вдалося видалити категорію.');
    }
}

redirect('index.php');