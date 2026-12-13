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
    $where = 'WHERE name LIKE :name';
    $params[':name'] = '%' . $search . '%';
}

// Підрахунок кількості категорій
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM Category $where"
);

$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($total / $limit));

$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

// Отримання списку категорій
$sql = "
    SELECT *
    FROM Category
    $where
    ORDER BY category_id
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$categories = $stmt->fetchAll();

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Список категорій</h1>

<?php show_flash(); ?>

<p>
    <a href="create.php">Додати категорію</a>
</p>

<form method="GET">
    <input
        type="text"
        name="search"
        placeholder="Пошук категорії"
        value="<?= h($search) ?>"
    >

    <button type="submit">Знайти</button>
    <a href="index.php">Очистити</a>
</form>

<br>

<?php if (empty($categories)): ?>

    <p>Категорій не знайдено.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <tr>
            <th>ID</th>
            <th>Назва</th>
            <th>Опис</th>
            <th>Дії</th>
        </tr>

        <?php foreach ($categories as $category): ?>
            <tr>
                <td><?= h($category['category_id']) ?></td>
                <td><?= h($category['name']) ?></td>
                <td><?= h($category['description']) ?></td>

                <td>
                    <a href="parts.php?id=<?= h($category['category_id']) ?>">
                        Переглянути запчастини
                    </a>
                    <br>

                    <a href="edit.php?id=<?= h($category['category_id']) ?>">
                        Редагувати
                    </a>
                    <br>

                    <form method="POST" action="delete.php">

                        <input type="hidden"
                            name="csrf_token"
                            value="<?= h(csrf_token()) ?>">

                        <input type="hidden"
                            name="id"
                            value="<?= h($category['category_id']) ?>">

                        <button type="submit"
                            onclick="return confirm('Видалити категорію?')">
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