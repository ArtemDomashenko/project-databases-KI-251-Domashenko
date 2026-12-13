<?php

require_once __DIR__ . '/db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Безпечне виведення тексту
function h($value): string {
    return htmlspecialchars(
        (string)$value,
        ENT_QUOTES,
        'UTF-8'
    );
}

// Створення CSRF-токена
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(
            random_bytes(32)
        );
    }

    return $_SESSION['csrf_token'];
}

// Перевірка CSRF-токена
function csrf_check(): void {
    $token = $_POST['csrf_token'] ?? '';

    if (
        !is_string($token) ||
        !hash_equals(csrf_token(), $token)
    ) {
        http_response_code(419);
        exit('Помилка CSRF: недійсний токен');
    }
}

// Повідомлення користувачу
function flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message
    ];
}

// Перенаправлення
function redirect(string $url): never {
    header('Location: ' . $url);
    exit;
}

// Відображення повідомлення
function show_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];

        echo '<p>' . h($flash['message']) . '</p>';

        unset($_SESSION['flash']);
    }
}