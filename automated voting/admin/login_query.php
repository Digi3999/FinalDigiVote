<?php
require_once 'dbcon.php';
session_start();

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        echo "<br><center><font color='red' size='3'>Please enter both email and password</font></center>";
        exit;
    }
    
    // Restrict admin login to institutional emails
    if (!preg_match('/@malaybalay\.sti\.edu\.ph$/i', $email)) {
        echo "<br><center><font color='red' size='3'>Only @malaybalay.sti.edu.ph emails are allowed.</font></center>";
        exit;
    }

    // Fetch user by email
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        echo "<br><center><font color='red' size='3'>Email not found</font></center>";
        exit;
    }

    $db_password = trim($user['password']);

    // ✅ Support both hashed and plain-text passwords
    if (password_verify($password, $db_password) || $password === $db_password) {
        // Store session info
        $_SESSION['id'] = $user['id'];
        $_SESSION['email'] = $user['email'];
        $_SESSION['role'] = $user['role'];

        // Redirect based on role
        switch ($user['role']) {
            case 'Admin':
                header("Location: dashboard.php");
                exit();
            case 'Teacher':
                header("Location: comelec/dashboard.php");
                exit();
            case 'applicant':
                header("Location: applicant/home.php");
                exit();
            default:
                echo "<br><center><font color='red' size='3'>Role not recognized</font></center>";
        }
    } else {
        echo "<br><center><font color='red' size='3'>Incorrect password</font></center>";
    }
}
?>

