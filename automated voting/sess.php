<?php
require 'admin/dbcon.php';
session_start(); 

if (!isset($_SESSION['voters_id'])) {
    // header("location:index.php");
} else {
    $session_id = $_SESSION['voters_id'];

    // ✅ Use PDO instead of mysqli
    $stmt = $pdo->prepare("SELECT * FROM user WHERE user_id = :session_id");
    $stmt->execute(['session_id' => $session_id]);
    $user_row = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user_row) {
        $user_username = $user_row['firstname'] . " " . $user_row['lastname'];
    } else {
        $user_username = "User not found";
    }
}
?>
