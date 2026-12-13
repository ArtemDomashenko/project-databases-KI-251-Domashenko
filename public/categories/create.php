<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$errors = [];

$name = '';
$description = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Перевірка назви
    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Назва категорії обов’язкова та має містити не більше 100 символів.';
    }

    // Додавання категорії
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO Category (name, description)
                VALUES (:name, :description)
            ");

            $stmt->execute([
                ':name' => $name,
                ':description' => $description
            ]);

            flash('success', 'Категорію успішно додано.');
            redirect('index.php');

        } catch (PDOException $e) {
            $errors[] = 'Не вдалося додати категорію. Перевірте введені дані.';
        }
    }
}

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Додавання категорії</h1>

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

    <button type="submit">Зберегти</button>
    <a href="index.php">Не зберігати</a>

</form>

<?php
require_once __DIR__ . '/../../src/footer.php';
?>