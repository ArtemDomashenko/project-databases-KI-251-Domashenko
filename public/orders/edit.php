<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$id = (int)($_GET['id'] ?? $_POST['id'] ?? 0);

if ($id <= 0) {
    flash('error', 'Замовлення не знайдено.');
    redirect('index.php');
}

$stmt = $pdo->prepare(
    "SELECT * FROM Orders WHERE order_id = :id"
);
$stmt->execute([':id' => $id]);

$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Замовлення не знайдено.');
    redirect('index.php');
}

$clients = $pdo->query("
    SELECT client_id, first_name, last_name
    FROM Client
    ORDER BY last_name, first_name
")->fetchAll();

$errors = [];

$client_id = $order['client_id'];
$order_date = $order['order_date'];
$status = $order['status'];
$total_amount = $order['total_amount'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $client_id = (int)($_POST['client_id'] ?? 0);
    $order_date = trim($_POST['order_date'] ?? '');
    $status = trim($_POST['status'] ?? '');
    $total_amount = trim($_POST['total_amount'] ?? '');

    // Перевірка клієнта
    if ($client_id <= 0) {
        $errors[] = 'Виберіть клієнта.';
    }

    // Перевірка дати
    $date = DateTime::createFromFormat('!Y-m-d', $order_date);

    if (!$date || $date->format('Y-m-d') !== $order_date) {
        $errors[] = 'Вкажіть правильну дату замовлення.';
    }

    // Перевірка статусу
    $allowedStatuses = ['Completed', 'In processing'];

    if (!in_array($status, $allowedStatuses, true)) {
        $errors[] = 'Виберіть правильний статус замовлення.';
    }

    // Перевірка загальної суми
    if (
        $total_amount === '' ||
        !preg_match('/^\d+(\.\d{1,2})?$/', $total_amount) ||
        (float)$total_amount > 99999999.99
    ) {
        $errors[] = 'Вкажіть правильну суму замовлення.';
    }

    // Перевірка існування клієнта
    if (!$errors) {
        $clientStmt = $pdo->prepare(
            "SELECT COUNT(*) FROM Client WHERE client_id = :id"
        );
        $clientStmt->execute([':id' => $client_id]);

        if ((int)$clientStmt->fetchColumn() === 0) {
            $errors[] = 'Вибраного клієнта не знайдено.';
        }
    }

    // Оновлення замовлення
    if (!$errors) {
        $updateStmt = $pdo->prepare("
            UPDATE Orders
            SET client_id = :client_id,
                order_date = :order_date,
                status = :status,
                total_amount = :total_amount
            WHERE order_id = :id
        ");

        $updateStmt->execute([
            ':client_id' => $client_id,
            ':order_date' => $order_date,
            ':status' => $status,
            ':total_amount' => $total_amount,
            ':id' => $id
        ]);

        flash('success', 'Замовлення успішно змінено.');
        redirect('index.php');
    }
}

require_once __DIR__ . '/../../src/header.php';
?>

<h2>Редагування замовлення</h2>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?= h($error) ?></p>
<?php endforeach; ?>

<form method="POST">

    <input type="hidden" name="id"
           value="<?= h($id) ?>">

    <input type="hidden" name="csrf_token"
           value="<?= h(csrf_token()) ?>">

    <label>Клієнт:</label><br>

    <select name="client_id" required>
        <?php foreach ($clients as $client): ?>
            <option value="<?= h($client['client_id']) ?>"
                <?= (string)$client_id === (string)$client['client_id']
                    ? 'selected' : '' ?>>

                <?= h($client['first_name'] . ' ' . $client['last_name']) ?>

            </option>
        <?php endforeach; ?>
    </select>

    <br><br>

    <label>Дата замовлення:</label><br>
    <input type="date" name="order_date"
           value="<?= h($order_date) ?>" required>

    <br><br>

    <label>Статус:</label><br>

    <select name="status" required>
        <option value="">Виберіть статус</option>

        <option value="Completed"
            <?= $status === 'Completed' ? 'selected' : '' ?>>
            Completed
        </option>
        
        <option value="In processing"
            <?= $status === 'In processing' ? 'selected' : '' ?>>
            In processing
        </option>
    </select>

    <br><br>

    <label>Загальна сума:</label><br>
    <input type="number" name="total_amount"
           step="0.01" min="0"
           value="<?= h($total_amount) ?>" required>

    <br><br>

    <button type="submit">Зберегти зміни</button>
    <a href="index.php">Скасувати зміни</a>

</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>