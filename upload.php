<?php
header('Content-Type: application/json; charset=utf-8');
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Only POST']);
    exit;
}

if (!isset($_FILES['file'])) {
    http_response_code(400);
    echo json_encode(['error' => 'No file uploaded (field name "file")']);
    exit;
}

$file = $_FILES['file']['tmp_name'];
if (!is_uploaded_file($file)) {
    http_response_code(400);
    echo json_encode(['error' => 'Invalid upload']);
    exit;
}

$fh = fopen($file, 'r');
if (!$fh) {
    http_response_code(500);
    echo json_encode(['error' => 'Cannot open uploaded file']);
    exit;
}

$inserted = 0;
$skipped = 0;
$errors = 0;

$insertStmt = $pdo->prepare("
    INSERT INTO users (phone, name) VALUES (:phone, :name)
    ON DUPLICATE KEY UPDATE name = VALUES(name)
");

$rowNum = 0;
while (($row = fgetcsv($fh)) !== false) {
    $rowNum++;
    if (count($row) === 0) continue;

    if ($rowNum === 1) {
        $first = mb_strtolower(trim($row[0]));
        if (strpos($first, 'phone') !== false || strpos($first, 'номер') !== false) {
            continue;
        }
    }

    $phone = isset($row[0]) ? trim($row[0]) : '';
    $name  = isset($row[1]) ? trim($row[1]) : null;

    if ($phone === '') {
        $skipped++;
        continue;
    }

    $normalized = preg_replace('/[^\\d+]/', '', $phone);
    try {
        $insertStmt->execute([':phone' => $normalized, ':name' => $name]);
        $inserted++;
    } catch (Exception $e) {
        $errors++;
    }
}
fclose($fh);

echo json_encode([
    'status' => 'ok',
    'inserted' => $inserted,
    'skipped' => $skipped,
    'errors' => $errors,
]);
