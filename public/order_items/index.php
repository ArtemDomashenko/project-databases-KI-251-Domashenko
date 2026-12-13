<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$search = $_GET['search'] ?? '';
$search = is_string($search) ? trim($search) : '';

$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 5;
$offset = ($page - 1) * $limit;

// Пошук позицій замовлень
$where = '';
$params = [];

if ($search !== '') {
    $where = "
        WHERE CAST(o.order_id AS CHAR) LIKE :order_id
        OR c.first_name LIKE :first_name
        OR c.last_name LIKE :last_name
        OR a.name LIKE :part_name
        OR a.manufacturer LIKE :manufacturer
    ";

    $params = [
        ':order_id' => '%' . $search . '%',
        ':first_name' => '%' . $search . '%',
        ':last_name' => '%' . $search . '%',
        ':part_name' => '%' . $search . '%',
        ':manufacturer' => '%' . $search . '%'
    ];
}

// Кількість позицій
$countStmt = $pdo->prepare("
    SELECT COUNT(*)
    FROM OrderItem oi
    JOIN Orders o ON oi.order_id = o.order_id
    JOIN Client c ON o.client_id = c.client_id
    JOIN AutoPart a ON oi.part_id = a.part_id
    $where
");

$countStmt->execute($params);

$totalRows = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalRows / $limit));

$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

// Отримання позицій замовлень
$stmt = $pdo->prepare("
    SELECT
        oi.order_item_id,
        oi.order_id,
        oi.quantity,
        oi.price,
        o.order_date,
        c.first_name,
        c.last_name,
        a.name AS part_name,
        a.manufacturer,
        oi.quantity * oi.price AS line_total
    FROM OrderItem oi
    JOIN Orders o ON oi.order_id = o.order_id
    JOIN Client c ON o.client_id = c.client_id
    JOIN AutoPart a ON oi.part_id = a.part_id
    $where
    ORDER BY oi.order_item_id ASC
    LIMIT :limit OFFSET :offset
");

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$items = $stmt->fetchAll();

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Позиції замовлень</h1>

<p>
    <a href="create.php">Додати позицію</a>
</p>

<form method="GET">
    <input
        type="text"
        name="search"
        placeholder="Пошук позицій..."
        value="<?= h($search) ?>"
    >

    <button type="submit">Знайти</button>
    <a href="index.php">Очистити</a>
</form>

<br>

<?php if (empty($items)): ?>

    <p>Позицій замовлень не знайдено.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <tr>
            <th>ID</th>
            <th>Дата замовлення</th>
            <th>Клієнт</th>
            <th>Автозапчастина</th>
            <th>Виробник</th>
            <th>Кількість</th>
            <th>Ціна</th>
            <th>Загальна сума</th>
            <th>Дії</th>
        </tr>

        <?php foreach ($items as $item): ?>
            <tr>
                <td><?= h($item['order_item_id']) ?></td>

                <td><?= h($item['order_date']) ?></td>

                <td>
                    <?= h($item['first_name'] . ' ' . $item['last_name']) ?>
                </td>

                <td><?= h($item['part_name']) ?></td>

                <td><?= h($item['manufacturer']) ?></td>

                <td><?= h($item['quantity']) ?></td>

                <td><?= h($item['price']) ?></td>

                <td>
                    <?= h(number_format(
                        (float)$item['line_total'],
                        2,
                        '.',
                        ''
                    )) ?>
                </td>

                <td>
                    <a href="edit.php?id=<?= h($item['order_item_id']) ?>">
                        Редагувати
                    </a>

                    <form method="POST" action="delete.php">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= h(csrf_token()) ?>"
                        >

                        <input
                            type="hidden"
                            name="id"
                            value="<?= h($item['order_item_id']) ?>"
                        >

                        <button
                            type="submit"
                            onclick="return confirm('Видалити цю позицію?')"
                        >
                            Видалити
                        </button>
                    </form>
                </td>
            </tr>
        <?php endforeach; ?>

    </table>

<?php endif; ?>

<?php if ($totalPages > 1): ?>
    <p>
        Сторінки:

        <?php for ($i = 1; $i <= $totalPages; $i++): ?>
            <a href="?page=<?= $i ?>&search=<?= urlencode($search) ?>">
                <?= $i ?>
            </a>
        <?php endfor; ?>
    </p>
<?php endif; ?>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>