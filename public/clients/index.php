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
    $where = 'WHERE first_name LIKE :first_name
              OR last_name LIKE :last_name';

    $params[':first_name'] = '%' . $search . '%';
    $params[':last_name'] = '%' . $search . '%';
}

// Підрахунок кількості клієнтів
$countStmt = $pdo->prepare(
    "SELECT COUNT(*) FROM Client $where"
);

$countStmt->execute($params);
$total = (int)$countStmt->fetchColumn();

$totalPages = max(1, (int)ceil($total / $limit));

$page = min($page, $totalPages);
$offset = ($page - 1) * $limit;

// Отримання списку клієнтів
$sql = "
    SELECT *
    FROM Client
    $where
    ORDER BY client_id
    LIMIT :limit OFFSET :offset
";

$stmt = $pdo->prepare($sql);

foreach ($params as $key => $value) {
    $stmt->bindValue($key, $value);
}

$stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$stmt->execute();

$clients = $stmt->fetchAll();

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Список клієнтів</h1>

<p>
    <a href="create.php">Додати клієнта</a>
</p>

<form method="GET">
    <input
        type="text"
        name="search"
        placeholder="Пошук за ім'ям або прізвищем"
        value="<?= h($search) ?>"
    >

    <button type="submit">Знайти</button>
    <a href="index.php">Очистити</a>
</form>

<br>

<?php if (empty($clients)): ?>

    <p>Клієнтів не знайдено.</p>

<?php else: ?>

    <table border="1" cellpadding="8">
        <tr>
            <th>ID</th>
            <th>Ім'я</th>
            <th>Прізвище</th>
            <th>Телефон</th>
            <th>Email</th>
            <th>Дії</th>
        </tr>

        <?php foreach ($clients as $client): ?>
            <tr>
                <td><?= h($client['client_id']) ?></td>
                <td><?= h($client['first_name']) ?></td>
                <td><?= h($client['last_name']) ?></td>
                <td><?= h($client['phone']) ?></td>
                <td><?= h($client['email']) ?></td>

                <td>
                    <a href="edit.php?id=<?= h($client['client_id']) ?>">
                        Редагувати
                    </a>

                    <form method="POST" action="delete.php">

                        <input type="hidden"
                               name="csrf_token"
                               value="<?= h(csrf_token()) ?>">

                        <input type="hidden"
                               name="id"
                               value="<?= h($client['client_id']) ?>">

                        <button type="submit"
                                onclick="return confirm('Видалити клієнта?')">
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