<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$errors = [];

$firstName = '';
$lastName = '';
$phone = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $firstName = trim($_POST['first_name'] ?? '');
    $lastName = trim($_POST['last_name'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $email = trim($_POST['email'] ?? '');

    // Перевірка імені
    if ($firstName === '' || mb_strlen($firstName) > 50) {
        $errors[] = "Ім'я обов'язкове та має містити не більше 50 символів.";
    }

    // Перевірка прізвища
    if ($lastName === '' || mb_strlen($lastName) > 50) {
        $errors[] = "Прізвище обов'язкове та має містити не більше 50 символів.";
    }

    // Перевірка телефону
    if ($phone === '' || mb_strlen($phone) > 20) {
        $errors[] = "Телефон обов'язковий та має містити не більше 20 символів.";
    }

    // Перевірка email
    if (
        $email === '' ||
        mb_strlen($email) > 100 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL)
    ) {
        $errors[] = "Введіть коректну електронну адресу.";
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO Client
                    (first_name, last_name, phone, email)
                VALUES
                    (:first_name, :last_name, :phone, :email)
            ");

            $stmt->execute([
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':phone' => $phone,
                ':email' => $email
            ]);

            flash('success', 'Клієнта успішно додано.');
            redirect('index.php');

        } catch (PDOException $e) {
            $errors[] = 'Не вдалося додати клієнта. Перевірте введені дані.';
        }
    }
}

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Додавання клієнта</h1>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?= h($error) ?></p>
<?php endforeach; ?>

<form method="POST">

    <input type="hidden"
           name="csrf_token"
           value="<?= h(csrf_token()) ?>">

    <p>
        <label>Ім'я:</label><br>
        <input type="text"
               name="first_name"
               maxlength="50"
               value="<?= h($firstName) ?>"
               required>
    </p>

    <p>
        <label>Прізвище:</label><br>
        <input type="text"
               name="last_name"
               maxlength="50"
               value="<?= h($lastName) ?>"
               required>
    </p>

    <p>
        <label>Телефон:</label><br>
        <input type="text"
               name="phone"
               maxlength="20"
               value="<?= h($phone) ?>"
               required>
    </p>

    <p>
        <label>Email:</label><br>
        <input type="email"
               name="email"
               maxlength="100"
               value="<?= h($email) ?>"
               required>
    </p>

    <button type="submit">Зберегти</button>
    <a href="index.php">Не зберігати</a>

</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>