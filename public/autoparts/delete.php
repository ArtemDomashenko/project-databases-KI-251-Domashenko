<?php
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод не дозволений');
}

csrf_check();

$id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(400);
    exit('Некоректний ID');
}

$pdo = db();

try {
    $stmt = $pdo->prepare(
        'DELETE FROM AutoPart WHERE part_id = :id'
    );

    $stmt->execute([':id' => $id]);

    if ($stmt->rowCount() > 0) {
        flash('success', 'Автозапчастину видалено');
    } else {
        flash('error', 'Автозапчастину не знайдено');
    }

} catch (PDOException $e) {

    if (($e->errorInfo[1] ?? null) == 1451) {
        flash(
            'error',
            'Не можна видалити запчастину, оскільки вона використовується у замовленнях'
        );
    } else {
        throw $e;
    }
}

redirect('/autoparts/');