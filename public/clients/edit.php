<?php
require_once __DIR__ . '/../../src/helpers.php';

$pdo = db();

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);

if (!$id || $id <= 0) {
    http_response_code(404);
    exit('Клієнта не знайдено.');
}

// Отримання клієнта
$stmt = $pdo->prepare("
    SELECT *
    FROM Client
    WHERE client_id = :id
");

$stmt->execute([':id' => $id]);

$client = $stmt->fetch();

if (!$client) {
    http_response_code(404);
    exit('Клієнта не знайдено.');
}

$errors = [];

$firstName = $client['first_name'];
$lastName = $client['last_name'];
$phone = $client['phone'];
$email = $client['email'];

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
                UPDATE Client
                SET first_name = :first_name,
                    last_name = :last_name,
                    phone = :phone,
                    email = :email
                WHERE client_id = :id
            ");

            $stmt->execute([
                ':first_name' => $firstName,
                ':last_name' => $lastName,
                ':phone' => $phone,
                ':email' => $email,
                ':id' => $id
            ]);

            flash('success', 'Дані клієнта успішно оновлено.');
            redirect('index.php');

        } catch (PDOException $e) {
            $errors[] = 'Не вдалося оновити дані клієнта.';
        }
    }
}

require_once __DIR__ . '/../../src/header.php';
?>

<h1>Редагування клієнта</h1>

<?php foreach ($errors as $error): ?>
    <p style="color:red;"><?= h($error) ?></p>
<?php endforeach; ?>

<form method="POST">

    <input type="hidden"
           name="csrf_token"
           value="<?= h(csrf_token()) ?>">

    <input type="hidden"
           name="id"
           value="<?= h($id) ?>">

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

    <button type="submit">Зберегти зміни</button>
    <a href="index.php">Скасувати зміни</a>

</form>

<?php require_once __DIR__ . '/../../src/footer.php'; ?>