<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'admin/dbcon.php'; // make sure this defines $pdo

header('Content-Type: application/json; charset=utf-8');

try {
    if (!isset($_GET['sender_id']) || !isset($_GET['receiver_id'])) {
        echo json_encode(['error' => 'Missing sender_id or receiver_id']);
        exit;
    }

    $sender_id = (int) $_GET['sender_id'];
    $receiver_id = (int) $_GET['receiver_id'];

    // ✅ Get messages between voter and admin
    $stmt = $pdo->prepare("
        SELECT id, sender_id, receiver_id, sender_type, message, created_at
        FROM messages
        WHERE (sender_id = :sender_id AND receiver_id = :receiver_id)
           OR (sender_id = :receiver_id AND receiver_id = :sender_id)
        ORDER BY created_at ASC
    ");
    $stmt->execute([
        'sender_id' => $sender_id,
        'receiver_id' => $receiver_id
    ]);
    $messages = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // ✅ Attach sender names
    foreach ($messages as &$msg) {
        if ($msg['sender_type'] === 'voter') {
            // voter name comes from `voters` table
            $query = $pdo->prepare("SELECT firstname, lastname FROM voters WHERE voters_id = ?");
            $query->execute([$msg['sender_id']]);
            $voter = $query->fetch(PDO::FETCH_ASSOC);
            $msg['sender_name'] = $voter ? $voter['firstname'] . ' ' . $voter['lastname'] : 'Unknown Voter';
        } else {
            // admin name comes from `user` table
            $query = $pdo->prepare("SELECT firstname, lastname FROM user WHERE user_id = ?");
            $query->execute([$msg['sender_id']]);
            $admin = $query->fetch(PDO::FETCH_ASSOC);
            $msg['sender_name'] = $admin ? $admin['firstname'] . ' ' . $admin['lastname'] : 'Unknown Admin';
        }
    }

    echo json_encode($messages);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
