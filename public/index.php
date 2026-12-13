<?php
require_once __DIR__ . '/../src/db.php';
require_once __DIR__ . '/../src/header.php';

try {
    db();

    echo "Підключення до бази даних успішне!";

} catch (PDOException $e) {

    echo "Помилка підключення до БД: "
        . htmlspecialchars($e->getMessage());
}

?>

<h1>Головна сторінка</h1>

<?php
require_once __DIR__ . '/../src/footer.php';
?>