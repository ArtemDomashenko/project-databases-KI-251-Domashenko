<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$search = trim($_GET['search'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$limit = 5;
$offset = ($page - 1) * $limit;

$where = '';
$params = [];

if ($search !== '') {
    $where = 'WHERE a.name LIKE :search';
    $params[':search'] = '%' . $search . '%';
}

// Загальна кількість записів
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM AutoPart a $where"
);
$countStmt->execute($params);

$total = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($total / $limit));

$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

// Отримання автозапчастин
$sql = "
    SELECT a.*, c.name AS category_name
    FROM AutoPart a
    JOIN Category c
        ON a.category_id = c.category_id
    $where
    ORDER BY a.part_id
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();
$parts = $stmt->fetchAll();

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Список автозапчастин</h1>

<p>
    <a href="create.php">Додати автозапчастину</a>
</p>

<form method="GET">
    <input
        type="text"
        name="search"
        placeholder="Пошук за назвою"
        value="<?= h($search) ?>"
    >
    <button type="submit">Знайти</button>
    <a href="index.php">Очистити</a>
</form>

<br>

<?php show_flash(); ?>

<?php if (!$parts): ?>

    <p>Записів не знайдено.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <tr>
            <th>ID</th>
            <th>Назва</th>
            <th>Виробник</th>
            <th>Ціна</th>
            <th>Кількість</th>
            <th>Категорія</th>
            <th>Дії</th>
        </tr>

        <?php foreach ($parts as $part): ?>
        <tr>
            <td><?= h($part['part_id']) ?></td>
            <td><?= h($part['name']) ?></td>
            <td><?= h($part['manufacturer']) ?></td>
            <td><?= h($part['price']) ?></td>
            <td><?= h($part['stock_quantity']) ?></td>
            <td><?= h($part['category_name']) ?></td>
            <td>
                <a href="edit.php?id=<?= h($part['part_id']) ?>">
                    Редагувати
                </a>

                <form method="POST" action="delete.php">
                    <input type="hidden" name="id"
                        value="<?= h($part['part_id']) ?>">

                    <input type="hidden" name="csrf_token"
                        value="<?= h(csrf_token()) ?>">

                    <button type="submit"
                        onclick="return confirm('Видалити автозапчастину?')">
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

<?php
require_once __DIR__ . '/../../src/footer.php';
?>