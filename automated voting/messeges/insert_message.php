<?php
require '../admin/dbcon.php';

$data = json_decode(file_get_contents("php://input"), true);
$sender_id = $data['sender_id'];
$receiver_id = $data['receiver_id'];
$sender_type = $data['sender_type'];
$message = $data['message'];

$stmt = $pdo->prepare("INSERT INTO messages (sender_id, receiver_id, sender_type, message) VALUES (?, ?, ?, ?)");
$stmt->execute([$sender_id, $receiver_id, $sender_type, $message]);

echo json_encode(['status' => 'success']);
?>
