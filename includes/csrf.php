<?php

function csrfToken(): string
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrfField(): string
{
    return '<input type="hidden" name="csrf" value="'
        . htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8')
        . '">';
}

function exigeCsrf(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    $token = $_POST['csrf'] ?? '';
    if (
        $token === ''
        || empty($_SESSION['csrf'])
        || !hash_equals($_SESSION['csrf'], $token)
    ) {
        http_response_code(403);
        echo 'Jeton de sécurité invalide. Rechargez la page et réessayez.';
        exit;
    }
}
