<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();
$errors = [];

$name = '';
$manufacturer = '';
$price = '';
$stock = '';
$description = '';
$categoryId = '';

$categories = $pdo->query(
    'SELECT * FROM Category ORDER BY name'
)->fetchAll();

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
        $errors['price'] = 'Введіть правильну ціну';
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
        $categoryStmt = $pdo->prepare(
            'SELECT COUNT(*) FROM Category WHERE category_id = ?'
        );
        $categoryStmt->execute([$categoryIdInt]);

        if ($categoryStmt->fetchColumn() == 0) {
            $errors['category'] = 'Оберіть існуючу категорію';
        }
    }

    // Додавання автозапчастини
    if (!$errors) {
        $stmt = $pdo->prepare("
            INSERT INTO AutoPart
            (name, manufacturer, price, stock_quantity,
             description, category_id)
            VALUES
            (:name, :manufacturer, :price, :stock,
             :description, :category)
        ");

        $stmt->execute([
            ':name' => $name,
            ':manufacturer' => $manufacturer,
            ':price' => $price,
            ':stock' => $stock,
            ':description' => $description,
            ':category' => $categoryIdInt
        ]);

        flash('success', 'Автозапчастину успішно додано');
        redirect('/autoparts/');
    }
}

require_once __DIR__ . '/../../src/header.php';
?>

<h2>Додавання автозапчастини</h2>

<form method="POST">

    <input type="hidden" name="csrf_token"
        value="<?= h(csrf_token()) ?>">

    <p>Назва:</p>
    <input name="name" value="<?= h($name) ?>">
    <p><?= h($errors['name'] ?? '') ?></p>

    <p>Виробник:</p>
    <input name="manufacturer"
        value="<?= h($manufacturer) ?>">
    <p><?= h($errors['manufacturer'] ?? '') ?></p>

    <p>Ціна:</p>
    <input type="number" step="0.01"
        name="price" value="<?= h($price) ?>">
    <p><?= h($errors['price'] ?? '') ?></p>

    <p>Кількість:</p>
    <input type="number" name="stock_quantity"
        value="<?= h($stock) ?>">
    <p><?= h($errors['stock'] ?? '') ?></p>

    <p>Опис:</p>
    <textarea name="description"><?= h($description) ?></textarea>

    <p>Категорія:</p>
    <select name="category_id">
        <option value="">Оберіть категорію</option>

        <?php foreach ($categories as $category): ?>
            <option value="<?= h($category['category_id']) ?>"
                <?= (string)$categoryId ===
                    (string)$category['category_id']
                    ? 'selected' : '' ?>>
                <?= h($category['name']) ?>
            </option>
        <?php endforeach; ?>
    </select>

    <p><?= h($errors['category'] ?? '') ?></p>

    <button type="submit">Зберегти</button>
    <a href="index.php">Не зберігати</a>

</form>

<?php
require_once __DIR__ . '/../../src/footer.php';
?>