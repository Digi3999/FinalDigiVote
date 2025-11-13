<?php
require 'dbcon.php';
session_start();

// Check kung naka-login
if (!isset($_SESSION['id']) || trim($_SESSION['id']) === '') {
    header("Location: index.php");
    exit();
}

$session_id = $_SESSION['id'];

// ✅ Fetch data from `users` table
$stmt = $pdo->prepare("SELECT id, fullname, email, role, position, department, bio FROM users WHERE id = :id LIMIT 1");
$stmt->execute([':id' => $session_id]);
$user_row = $stmt->fetch(PDO::FETCH_ASSOC);

// Kung walay ma-fetch, log out
if (!$user_row) {
    session_unset();
    session_destroy();
    header("Location: index.php");
    exit();
}

// Store user info
$user_id = $user_row['id'];
$user_name = $user_row['fullname'];
$user_email = $user_row['email'];
$user_role = $user_row['role'];
$user_position = $user_row['position'];
$user_department = $user_row['department'];
$user_bio = $user_row['bio'];
?>
