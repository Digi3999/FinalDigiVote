<?php
require_once 'dbcon.php';

$data = json_decode(file_get_contents('php://input'), true);

$sender_id = $data['sender_id'] ?? null;
$receiver_id = $data['receiver_id'] ?? null;
$sender_type = $data['sender_type'] ?? null;
$message = $data['message'] ?? null;

if (!$sender_id || !$receiver_id || !$sender_type || !$message) exit(json_encode(['status' => 'error']));

$stmt = $pdo->prepare("
    INSERT INTO messages (sender_id, receiver_id, sender_type, message, created_at, is_read)
    VALUES (:sender_id, :receiver_id, :sender_type, :message, NOW(), 0)
");
$stmt->execute([
    ':sender_id' => $sender_id,
    ':receiver_id' => $receiver_id,
    ':sender_type' => $sender_type,
    ':message' => $message
]);

echo json_encode(['status' => 'success']);
