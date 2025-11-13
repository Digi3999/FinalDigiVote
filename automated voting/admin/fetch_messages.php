<?php
require_once 'dbcon.php';

$admin_id = $_GET['sender_id'] ?? null;
$voter_id = $_GET['receiver_id'] ?? null;

if (!$admin_id || !$voter_id) exit(json_encode([]));

// Mark all unread messages from voter as read
$pdo->prepare("
    UPDATE messages 
    SET is_read = 1 
    WHERE sender_id = :voter_id AND receiver_id = :admin_id AND sender_type = 'voter' AND is_read = 0
")->execute([
    ':voter_id' => $voter_id,
    ':admin_id' => $admin_id
]);

// Fetch messages
$stmt = $pdo->prepare("
    SELECT * 
    FROM messages
    WHERE (sender_id = :admin_id AND receiver_id = :voter_id)
       OR (sender_id = :voter_id AND receiver_id = :admin_id)
    ORDER BY created_at ASC
");
$stmt->execute([
    ':admin_id' => $admin_id,
    ':voter_id' => $voter_id
]);

$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(array_map(function($m){
    return [
        'id' => $m['id'],
        'sender_type' => $m['sender_type'],
        'sender_name' => $m['sender_type'] === 'admin' ? 'Admin' : 'Voter',
        'message' => $m['message'],
        'created_at' => $m['created_at']
    ];
}, $messages));
