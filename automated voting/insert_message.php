<?php
require_once 'admin/dbcon.php';
header('Content-Type: application/json; charset=utf-8');

$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['sender_id']) || !isset($input['receiver_id']) || !isset($input['sender_type']) || !isset($input['message'])) {
    echo json_encode(['error' => 'Invalid input']);
    exit;
}

$sender_id = (int) $input['sender_id'];
$receiver_id = (int) $input['receiver_id'];
$sender_type = $input['sender_type'];
$message = trim($input['message']);

$stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, sender_type, message) VALUES (?, ?, ?, ?)");
$stmt->execute([$sender_id, $receiver_id, $sender_type, $message]);

echo json_encode(['success' => true]);
