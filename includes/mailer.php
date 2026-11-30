<?php

require_once __DIR__ . '/env.php';
require_once __DIR__ . '/../vendor/autoload.php';

/**
 * Configure un PHPMailer selon .env (Mailpit en local, SMTP réel en production).
 */
function configurerMail(PHPMailer\PHPMailer\PHPMailer $mail): void
{
    chargerEnv();
    $mail->isSMTP();
    $mail->Host = env('SMTP_HOST', '127.0.0.1');
    $mail->Port = (int) env('SMTP_PORT', '1025');
    $mail->CharSet = 'UTF-8';

    $user = env('SMTP_USER', '');
    $pass = env('SMTP_PASS', '');
    if ($user !== '' && $user !== null) {
        $mail->SMTPAuth = true;
        $mail->Username = $user;
        $mail->Password = $pass ?? '';
        $secure = env('SMTP_SECURE', '');
        if ($secure === 'tls') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
        } elseif ($secure === 'ssl') {
            $mail->SMTPSecure = PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_SMTPS;
        }
    } else {
        $mail->SMTPAuth = false;
    }

    $from = env('MAIL_FROM', 'contact@vite-et-gourmand.test');
    $fromName = env('MAIL_FROM_NAME', 'Vite & Gourmand');
    $mail->setFrom($from, $fromName);
}

function urlApp(string $chemin = ''): string
{
    $base = rtrim(env('APP_URL', 'http://localhost:8000'), '/');
    if ($chemin === '') {
        return $base;
    }
    return $base . '/' . ltrim($chemin, '/');
}
