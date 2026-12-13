<?php
require_once __DIR__ . '/helpers.php';
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <title>Магазин автозапчастин</title>
</head>
<body>

<h1>Система продажу автозапчастин</h1>

<nav>
    <a href="/">Головна</a> |
    <a href="/autoparts/">Автозапчастини</a> |
    <a href="/categories/">Категорії</a> |
    <a href="/clients/">Клієнти</a> |
    <a href="/orders/">Замовлення</a> |
    <a href="/order_items/">Позиції замовлень</a>
</nav>

<hr>

<?php show_flash(); ?>