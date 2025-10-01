<?php
require 'db.php';

$batchSize = 100;
$maxAttempts = 3;
$stuckTimeoutSeconds = 60 * 5;

$pdo->beginTransaction();
$recoverStmt = $pdo->prepare("
    UPDATE campaign_recipients
    SET status = 'pending'
    WHERE status = 'processing' AND (last_attempt_at IS NULL OR last_attempt_at < DATE_SUB(NOW(), INTERVAL :stuck SECOND))
");
$recoverStmt->execute([':stuck' => $stuckTimeoutSeconds]);
$pdo->commit();

$pdo->beginTransaction();
$update = $pdo->prepare("UPDATE campaign_recipients SET status='processing', last_attempt_at = NOW(), attempts = attempts + 1 WHERE id IN (
    SELECT id FROM (
        SELECT id FROM campaign_recipients WHERE status='pending' ORDER BY created_at ASC LIMIT :limit
    ) tmp
)");
$update->bindValue(':limit', (int)$batchSize, PDO::PARAM_INT);
$update->execute();
$affected = $update->rowCount();
$pdo->commit();

if ($affected === 0) {
    echo "No pending messages\n";
    exit;
}

$select = $pdo->prepare("SELECT cr.id AS cr_id, cr.user_id, u.phone, u.name, cr.attempts, c.id AS campaign_id, c.title, c.body
    FROM campaign_recipients cr
    JOIN users u ON u.id = cr.user_id
    JOIN campaigns c ON c.id = cr.campaign_id
    WHERE cr.status = 'processing'
    ORDER BY cr.last_attempt_at DESC
    LIMIT :limit
");
$select->bindValue(':limit', (int)$batchSize, PDO::PARAM_INT);
$select->execute();
$rows = $select->fetchAll();

foreach ($rows as $r) {
    $crId = $r['cr_id'];
    $phone = $r['phone'];
    $title = $r['title'];
    $body = $r['body'];

    $ok = true;

    if ($ok) {
        $stmt = $pdo->prepare("UPDATE campaign_recipients SET status='sent', processed_at = NOW() WHERE id = ?");
        $stmt->execute([$crId]);
        echo "Sent cr_id={$crId} to {$phone}\n";
    } else {
        if ($r['attempts'] >= $maxAttempts) {
            $stmt = $pdo->prepare("UPDATE campaign_recipients SET status='failed', last_attempt_at = NOW() WHERE id = ?");
            $stmt->execute([$crId]);
            echo "Failed (permanent) cr_id={$crId}\n";
        } else {
            $stmt = $pdo->prepare("UPDATE campaign_recipients SET status='pending', last_attempt_at = NOW() WHERE id = ?");
            $stmt->execute([$crId]);
            echo "Will retry cr_id={$crId}\n";
        }
    }
}

echo "Batch processed: {$affected}\n";
