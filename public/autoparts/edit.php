<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(404);
    exit('Автозапчастину не знайдено');
}

$stmt = $pdo->prepare(
    'SELECT * FROM AutoPart WHERE part_id = :id'
);
$stmt->execute([':id' => $id]);

$part = $stmt->fetch();

if (!$part) {
    http_response_code(404);
    exit('Автозапчастину не знайдено');
}

$categories = $pdo->query(
    'SELECT * FROM Category ORDER BY name'
)->fetchAll();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name = trim($_POST['name'] ?? '');
    $manufacturer = trim($_POST['manufacturer'] ?? '');
    $price = trim($_POST['price'] ?? '');
    $stock = trim($_POST['stock_quantity'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $categoryId = $_POST['category_id'] ?? '';

    // Перевірка назви
    if ($name === '') {
        $errors['name'] = 'Введіть назву';
    }

    // Перевірка виробника
    if ($manufacturer === '') {
        $errors['manufacturer'] = 'Введіть виробника';
    }

    // Перевірка ціни
    if (!is_numeric($price) || (float)$price <= 0) {
        $errors['price'] = 'Некоректна ціна';
    }

    // Перевірка кількості
    if (
        filter_var($stock, FILTER_VALIDATE_INT) === false ||
        (int)$stock < 0
    ) {
        $errors['stock'] = 'Некоректна кількість';
    }

    // Перевірка категорії
    $categoryIdInt = filter_var(
        $categoryId,
        FILTER_VALIDATE_INT
    );

    if ($categoryIdInt === false || $categoryIdInt <= 0) {
        $errors['category'] = 'Оберіть існуючу категорію';
    } else {
        $check = $pdo->prepare(
            'SELECT COUNT(*) FROM Category WHERE category_id = ?'
        );
        $check->execute([$categoryIdInt]);

        if ($check->fetchColumn() == 0) {
            $errors['category'] = 'Оберіть існуючу категорію';
        }
    }

    // Оновлення автозапчастини
    if (!$errors) {
        $update = $pdo->prepare("
            UPDATE AutoPart
            SET name = :name,
                manufacturer = :manufacturer,
                price = :price,
                stock_quantity = :stock,
                description = :description,
                category_id = :category
            WHERE part_id = :id
        ");

        $update->execute([
            ':name' => $name,
            ':manufacturer' => $manufacturer,
            ':price' => $price,
            ':stock' => $stock,
            ':description' => $description,
            ':category' => $categoryIdInt,
            ':id' => $id
        ]);

        flash('success', 'Дані автозапчастини оновлено');
        redirect('/autoparts/');
    }

    // Збереження введених даних при помилках
    $part = array_merge($part, [
        'name' => $name,
        'manufacturer' => $manufacturer,
        'price' => $price,
        'stock_quantity' => $stock,
        'description' => $description,
        'category_id' => $categoryId
    ]);
}

require_once __DIR__ . '/../../src/header.php';
?>

<h2>Редагування автозапчастини</h2>

<form method="POST">

    <input type="hidden" name="csrf_token"
        value="<?= h(csrf_token()) ?>">

    <p>Назва:</p>
    <input name="name" value="<?= h($part['name']) ?>">
    <p><?= h($errors['name'] ?? '') ?></p>

    <p>Виробник:</p>
    <input name="manufacturer"
        value="<?= h($part['manufacturer']) ?>">
    <p><?= h($errors['manufacturer'] ?? '') ?></p>

    <p>Ціна:</p>
    <input type="number" step="0.01" name="price"
        value="<?= h($part['price']) ?>">
    <p><?= h($errors['price'] ?? '') ?></p>

    <p>Кількість:</p>
    <input type="number" name="stock_quantity"
        value="<?= h($part['stock_quantity']) ?>">
    <p><?= h($errors['stock'] ?? '') ?></p>

    <p>Опис:</p>
    <textarea name="description"><?= h($part['description']) ?></textarea>

    <p>Категорія:</p>
    <select name="category_id">
        <option value="">Оберіть категорію</option>
        <?php foreach ($categories as $category): ?>
            <option value="<?= h($category['category_id']) ?>"
                <?= (string)$part['category_id'] ===
                    (string)$category['category_id']
                    ? 'selected' : '' ?>>
                <?= h($category['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <p><?= h($errors['category'] ?? '') ?></p>

    <button type="submit">Зберегти зміни</button>
    <a href="index.php">Скасувати зміни</a>

</form>

<?php
require_once __DIR__ . '/../../src/footer.php';
?>