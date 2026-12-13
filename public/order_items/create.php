<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$errors = [];

$order_id = '';
$part_id = '';
$quantity = 1;

// Отримання списку замовлень
$orders = $pdo->query("
    SELECT o.order_id, o.order_date,
           c.first_name, c.last_name
    FROM Orders o
    JOIN Client c ON o.client_id = c.client_id
    ORDER BY o.order_id
")->fetchAll();

// Отримання списку автозапчастин
$parts = $pdo->query("
    SELECT part_id, name, manufacturer, price
    FROM AutoPart
    ORDER BY name
")->fetchAll();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $orderValue = filter_var(
        $_POST['order_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $partValue = filter_var(
        $_POST['part_id'] ?? '',
        FILTER_VALIDATE_INT
    );

    $order_id = ($orderValue !== false && $orderValue > 0)
        ? $orderValue : 0;

    $part_id = ($partValue !== false && $partValue > 0)
        ? $partValue : 0;

    $quantity = $_POST['quantity'] ?? '';
    $quantity = is_string($quantity) ? trim($quantity) : '';

    // Перевірка замовлення
    if ($order_id <= 0) {
        $errors[] = 'Виберіть замовлення.';
    }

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

    if (empty($errors)) {

        // Перевірка існування замовлення
        $orderStmt = $pdo->prepare("
            SELECT COUNT(*)
            FROM Orders
            WHERE order_id = :id
        ");

        $orderStmt->execute([':id' => $order_id]);

        if ((int)$orderStmt->fetchColumn() === 0) {
            $errors[] = 'Вибраного замовлення не знайдено.';
        }

        // Отримання ціни автозапчастини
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

            // Додавання позиції замовлення
            $stmt = $pdo->prepare("
                INSERT INTO OrderItem
                    (order_id, part_id, quantity, price)
                VALUES
                    (:order_id, :part_id, :quantity, :price)
            ");

            $stmt->execute([
                ':order_id' => $order_id,
                ':part_id' => $part_id,
                ':quantity' => $quantityValue,
                ':price' => $part['price']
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

            flash('success', 'Позицію замовлення успішно додано.');
            redirect('index.php');

        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $errors[] = 'Не вдалося додати позицію замовлення.';
        }
    }
}

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Додавання позиції замовлення</h1>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?= h($error) ?></p>
<?php endforeach; ?>

<form method="POST">

    <input type="hidden"
           name="csrf_token"
           value="<?= h(csrf_token()) ?>">

    <p>
        <label>Замовлення:</label><br>

        <select name="order_id" required>
            <option value="">Виберіть замовлення</option>

            <?php foreach ($orders as $order): ?>
                <option value="<?= h($order['order_id']) ?>"
                    <?= (string)$order_id === (string)$order['order_id']
                        ? 'selected' : '' ?>>

                    №<?= h($order['order_id']) ?> -
                    <?= h($order['first_name'] . ' ' . $order['last_name']) ?>
                    (<?= h($order['order_date']) ?>)

                </option>
            <?php endforeach; ?>
        </select>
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

    <button type="submit">Зберегти</button>
    <a href="index.php">Не зберігати</a>

</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>