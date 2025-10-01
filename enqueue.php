<?php
header('Content-Type: application/json; charset=utf-8');
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Only POST']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || empty($input['title']) || empty($input['body'])) {
    http_response_code(400);
    echo json_encode(['error' => 'title and body required']);
    exit;
}

$title = $input['title'];
$body = $input['body'];

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("INSERT INTO campaigns (title, body) VALUES (:title, :body)");
    $stmt->execute([':title'=>$title, ':body'=>$body]);
    $campaignId = $pdo->lastInsertId();

    $userRows = $pdo->query("SELECT id FROM users")->fetchAll(PDO::FETCH_COLUMN);

    if (empty($userRows)) {
        $pdo->commit();
        echo json_encode(['status'=>'ok','campaign_id'=>$campaignId,'queued'=>0]);
        exit;
    }

    $insertSql = "INSERT IGNORE INTO campaign_recipients (campaign_id, user_id) VALUES ";
    $vals = [];
    $params = [];
    $i = 0;
    foreach ($userRows as $uid) {
        $vals[] = "(?, ?)";
        $params[] = $campaignId;
        $params[] = $uid;
        $i++;
        if ($i % 500 == 0) {
            $pdo->prepare($insertSql . implode(',', $vals))->execute($params);
            $vals = [];
            $params = [];
        }
    }
    if (!empty($vals)) {
        $pdo->prepare($insertSql . implode(',', $vals))->execute($params);
    }

    $pdo->commit();

    $countStmt = $pdo->prepare("SELECT COUNT(*) FROM campaign_recipients WHERE campaign_id = ? AND status = 'pending'");
    $countStmt->execute([$campaignId]);
    $queued = $countStmt->fetchColumn();

    echo json_encode(['status'=>'ok','campaign_id'=>$campaignId,'queued'=>intval($queued)]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    http_response_code(500);
    echo json_encode(['error'=>'db error', 'msg'=>$e->getMessage()]);
}
