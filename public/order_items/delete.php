<?php
require_once __DIR__ . '/../../src/helpers.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Метод запиту не дозволено.');
}

csrf_check();

$idValue = filter_var(
    $_POST['id'] ?? '',
    FILTER_VALIDATE_INT
);

$id = ($idValue !== false && $idValue > 0) ? $idValue : 0;

if ($id <= 0) {
    flash('error', 'Некоректний ідентифікатор позиції замовлення.');
    redirect('index.php');
}

$pdo = db();

try {
    // Отримання номера замовлення
    $stmt = $pdo->prepare("
        SELECT order_id
        FROM OrderItem
        WHERE order_item_id = :id
    ");

    $stmt->execute([':id' => $id]);

    $item = $stmt->fetch();

    if (!$item) {
        flash('error', 'Позицію замовлення не знайдено.');
        redirect('index.php');
    }

    $order_id = $item['order_id'];

    $pdo->beginTransaction();

    // Видалення позиції замовлення
    $deleteStmt = $pdo->prepare("
        DELETE FROM OrderItem
        WHERE order_item_id = :id
    ");

    $deleteStmt->execute([':id' => $id]);

    // Перевірка видалення
    if ($deleteStmt->rowCount() === 0) {
        throw new PDOException('Позицію замовлення не вдалося видалити.');
    }

    // Перерахунок загальної суми замовлення
    $totalStmt = $pdo->prepare("
        UPDATE Orders
        SET total_amount = (
            SELECT COALESCE(SUM(quantity * price), 0)
            FROM OrderItem
            WHERE order_id = :order_id
        )
        WHERE order_id = :order_id2
    ");

    $totalStmt->execute([
        ':order_id' => $order_id,
        ':order_id2' => $order_id
    ]);

    $pdo->commit();

    flash('success', 'Позицію замовлення успішно видалено.');

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    flash('error', 'Не вдалося видалити позицію замовлення.');
}

redirect('index.php');