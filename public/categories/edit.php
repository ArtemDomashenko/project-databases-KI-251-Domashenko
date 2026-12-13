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

$errors = [];

$name = $category['name'];
$description = $category['description'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Назва категорії обов’язкова та має містити не більше 100 символів.';
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE Category
                SET name = :name,
                    description = :description
                WHERE category_id = :id
            ");

            $stmt->execute([
                ':name' => $name,
                ':description' => $description,
                ':id' => $id
            ]);

            flash('success', 'Категорію успішно оновлено.');
            redirect('index.php');

        } catch (PDOException $e) {
            $errors[] = 'Не вдалося оновити категорію.';
        }
    }
}

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Редагування категорії</h1>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?= h($error) ?></p>
<?php endforeach; ?>

<form method="POST">

    <input type="hidden"
           name="csrf_token"
           value="<?= h(csrf_token()) ?>">

    <p>
        <label>Назва категорії:</label><br>
        <input type="text"
               name="name"
               maxlength="100"
               value="<?= h($name) ?>"
               required>
    </p>

    <p>
        <label>Опис:</label><br>
        <textarea name="description"
                  rows="4"><?= h($description) ?></textarea>
    </p>

    <button type="submit">Зберегти зміни</button>
    <a href="index.php">Скасувати зміни</a>

</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>