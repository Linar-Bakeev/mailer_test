<?php
$dsn = 'mysql:host=127.0.0.1;dbname=mailer;charset=utf8mb4'; #вместо mailer - как назовёте бд
$dbUser = 'root'; #ваш логин
$dbPass = ''; #ваш пароль

try {
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch (PDOException $e) {
    http_response_code(500);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => 'DB connection failed', 'msg' => $e->getMessage()]);
    exit;
}
