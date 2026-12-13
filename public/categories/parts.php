<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(404);
    exit('Категорію не знайдено.');
}

// Отримання категорії
$stmt = $pdo->prepare("
    SELECT *
    FROM Category
    WHERE category_id = :id
");

$stmt->execute([':id' => $id]);

$category = $stmt->fetch();

if (!$category) {
    http_response_code(404);
    exit('Категорію не знайдено.');
}

// Отримання автозапчастин категорії
$stmt = $pdo->prepare("
    SELECT *
    FROM AutoPart
    WHERE category_id = :id
    ORDER BY part_id
");

$stmt->execute([':id' => $id]);

$parts = $stmt->fetchAll();

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Автозапчастини категорії</h1>

<h2><?= h($category['name']) ?></h2>

<p>
    <?= h($category['description']) ?>
</p>

<h3>Список автозапчастин</h3>

<table border="1" cellpadding="8">
    <tr>
        <th>ID</th>
        <th>Назва</th>
        <th>Виробник</th>
        <th>Ціна</th>
        <th>Кількість</th>
        <th>Опис</th>
    </tr>

    <?php foreach ($parts as $part): ?>
        <tr>
            <td><?= h($part['part_id']) ?></td>
            <td><?= h($part['name']) ?></td>
            <td><?= h($part['manufacturer']) ?></td>
            <td><?= h($part['price']) ?></td>
            <td><?= h($part['stock_quantity']) ?></td>
            <td><?= h($part['description']) ?></td>
        </tr>
    <?php endforeach; ?>

    <?php if (empty($parts)): ?>
        <tr>
            <td colspan="6">
                У цій категорії поки немає автозапчастин.
            </td>
        </tr>
    <?php endif; ?>
</table>

<p>
    <a href="index.php">Повернутися до категорій</a>
</p>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>