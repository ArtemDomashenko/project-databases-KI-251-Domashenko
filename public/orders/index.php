<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$search = $_GET['search'] ?? '';
$search = is_string($search) ? trim($search) : '';

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 5;
$offset = ($page - 1) * $limit;

$where = '';
$params = [];

if ($search !== '') {
    $where = "
        WHERE c.first_name LIKE :first_name
           OR c.last_name LIKE :last_name
           OR o.status LIKE :status
           OR CAST(o.order_id AS CHAR) LIKE :order_id
    ";

    $params = [
        ':first_name' => '%' . $search . '%',
        ':last_name' => '%' . $search . '%',
        ':status' => '%' . $search . '%',
        ':order_id' => '%' . $search . '%'
    ];
}

// Загальна кількість замовлень
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM Orders o
    JOIN Client c ON o.client_id = c.client_id
    $where
");

$countStmt->execute($params);

$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $limit));

$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

// Отримання замовлень
$sql = "
    SELECT o.*, c.first_name, c.last_name
    FROM Orders o
    JOIN Client c ON o.client_id = c.client_id
    $where
    ORDER BY o.order_id
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$orders = $stmt->fetchAll();

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Список замовлень</h1>

<p>
    <a href="create.php">Додати замовлення</a>
</p>

<form method="GET">
    <input
        type="text"
        name="search"
        placeholder="Пошук за ID, клієнтом або статусом"
        value="<?= h($search) ?>"
    >

    <button type="submit">Знайти</button>
    <a href="index.php">Очистити</a>
</form>

<br>

<?php if (empty($orders)): ?>

    <p>Замовлень не знайдено.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <tr>
            <th>ID</th>
            <th>Клієнт</th>
            <th>Дата замовлення</th>
            <th>Статус</th>
            <th>Загальна сума</th>
            <th>Дії</th>
        </tr>

        <?php foreach ($orders as $order): ?>
        <tr>
            <td><?= h($order['order_id']) ?></td>

            <td>
                <?= h($order['first_name'] . ' ' . $order['last_name']) ?>
            </td>

            <td><?= h($order['order_date']) ?></td>
            <td><?= h($order['status']) ?></td>
            <td><?= h($order['total_amount']) ?></td>

            <td>
                <a href="edit.php?id=<?= h($order['order_id']) ?>">
                    Редагувати
                </a>

                <form method="POST" action="delete.php">

                    <input type="hidden"
                           name="id"
                           value="<?= h($order['order_id']) ?>">

                    <input type="hidden"
                           name="csrf_token"
                           value="<?= h(csrf_token()) ?>">

                    <button type="submit"
                            onclick="return confirm('Видалити замовлення?')">
                        Видалити
                    </button>
                </form>
            </td>
        </tr>
        <?php endforeach; ?>

    </table>

<?php endif; ?>

<p>
    Сторінка <?= $page ?> з <?= $totalPages ?>
</p>

<?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>">
        <?= $i ?>
    </a>
<?php endfor; ?>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>