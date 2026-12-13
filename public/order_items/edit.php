<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$idValue = filter_var(
    $_GET['id'] ?? $_POST['id'] ?? '',
    FILTER_VALIDATE_INT
);

$id = ($idValue !== false && $idValue > 0) ? $idValue : 0;

if ($id <= 0) {
    flash('error', 'Позицію замовлення не знайдено.');
    redirect('index.php');
}

$stmt = $pdo->prepare("
    SELECT *
    FROM OrderItem
    WHERE order_item_id = :id
");

$stmt->execute([':id' => $id]);

$item = $stmt->fetch();

if (!$item) {
    flash('error', 'Позицію замовлення не знайдено.');
    redirect('index.php');
}

$parts = $pdo->query("
    SELECT part_id, name, manufacturer, price
    FROM AutoPart
    ORDER BY name
")->fetchAll();

$errors = [];

$order_id = $item['order_id'];
$part_id = $item['part_id'];
$quantity = $item['quantity'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $partValue = filter_var(
        $_POST['part_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $part_id = ($partValue !== false && $partValue > 0)
        ? $partValue : 0;

    $quantity = $_POST['quantity'] ?? '';
    $quantity = is_string($quantity) ? trim($quantity) : '';

    // Перевірка автозапчастини
    if ($part_id <= 0) {
        $errors[] = 'Виберіть автозапчастину.';
    }

    // Перевірка кількості
    $quantityValue = filter_var(
        $quantity,
        FILTER_VALIDATE_INT,
        [
            'options' => [
                'min_range' => 1,
                'max_range' => 2147483647
            ]
        ]
    );

    if ($quantityValue === false) {
        $errors[] = 'Вкажіть правильну кількість.';
    }

    // Перевірка існування автозапчастини
    if (!$errors) {
        $partStmt = $pdo->prepare("
            SELECT price
            FROM AutoPart
            WHERE part_id = :id
        ");

        $partStmt->execute([':id' => $part_id]);

        $part = $partStmt->fetch();

        if (!$part) {
            $errors[] = 'Вибрану автозапчастину не знайдено.';
        }
    }

    if (empty($errors)) {
        try {
            $pdo->beginTransaction();

            // Оновлення позиції замовлення
            $updateStmt = $pdo->prepare("
                UPDATE OrderItem
                SET part_id = :part_id,
                    quantity = :quantity,
                    price = :price
                WHERE order_item_id = :id
            ");

            $updateStmt->execute([
                ':part_id' => $part_id,
                ':quantity' => $quantityValue,
                ':price' => $part['price'],
                ':id' => $id
            ]);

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

            flash('success', 'Позицію замовлення успішно змінено.');
            redirect('index.php');

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Не вдалося змінити позицію замовлення.';
        }
    }
}

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Редагування позиції замовлення</h1>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?= h($error) ?></p>
<?php endforeach; ?>

<form method="POST">

    <input type="hidden" name="id"
           value="<?= h($id) ?>">

    <input type="hidden" name="csrf_token"
           value="<?= h(csrf_token()) ?>">

    <p>
        <strong>ID замовлення:</strong>
        <?= h($order_id) ?>
    </p>

    <p>
        <label>Автозапчастина:</label><br>

        <select name="part_id" required>
            <option value="">Виберіть автозапчастину</option>

            <?php foreach ($parts as $part): ?>
                <option value="<?= h($part['part_id']) ?>"
                    <?= (string)$part_id === (string)$part['part_id']
                        ? 'selected' : '' ?>>

                    <?= h($part['name']) ?> -
                    <?= h($part['manufacturer']) ?> -
                    <?= h($part['price']) ?> грн

                </option>
            <?php endforeach; ?>
        </select>
    </p>

    <p>
        <label>Кількість:</label><br>

        <input type="number"
               name="quantity"
               min="1"
               value="<?= h($quantity) ?>"
               required>
    </p>

    <button type="submit">Зберегти зміни</button>
    <a href="index.php">Скасувати зміни</a>

</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>