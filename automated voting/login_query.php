<?php
require_once 'admin/dbcon.php';
session_start();

if (isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if (empty($email) || empty($password)) {
        echo "<br><center><font color='red' size='3'>Please enter both email and password</font></center>";
        exit;
    }

    // Restrict login to the institutional domain
    if (!preg_match('/@malaybalay\.sti\.edu\.ph$/i', $email)) {
        echo "<br><center><font color='red' size='3'>Only @malaybalay.sti.edu.ph emails are allowed.</font></center>";
        exit;
    }

    // ========== Check voters table first ==========
    $stmt = $pdo->prepare("SELECT * FROM voters WHERE voters_email = ?");
    $stmt->execute([$email]);
    $voter = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($voter) {
        // Check if already voted
        if (isset($voter['status']) && strtolower($voter['status']) === 'voted') {
            echo "<br><center><font color='red' size='3'>You Can Only Vote Once</font></center>";
            exit;
        }

        $db_password = trim($voter['password'] ?? '');

        // ✅ Support both hashed and plain-text passwords
        if (password_verify($password, $db_password) || $password === $db_password) {
            // Store voter session info
            $_SESSION['voters_id'] = $voter['voters_id'];
            $_SESSION['voters_email'] = $voter['voters_email'];
            header("Location: dashboard.php");
            exit();
        } else {
            echo "<br><center><font color='red' size='3'>Incorrect password</font></center>";
            exit;
        }
    }

    // ========== Check users table second ==========
    $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        $db_password = trim($user['password'] ?? '');

        // ✅ Support both hashed and plain-text passwords
        if (password_verify($password, $db_password) || $password === $db_password) {
            // Store user session info
            $_SESSION['id'] = $user['id'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['role'] = $user['role'] ?? 'user';

            // Redirect based on role
            switch ($user['role']) {
                case 'Admin':
                    header("Location: admin/dashboard.php");
                    exit();
                case 'Teacher':
                    header("Location: admin/comelec/dashboard.php");
                    exit();
                case 'applicant':
                    header("Location: applicant/home.php");
                    exit();
                default:
                    header("Location: dashboard.php");
                    exit();
            }
        } else {
            echo "<br><center><font color='red' size='3'>Incorrect password</font></center>";
            exit;
        }
    }

    // ========== User not found in either table ==========
    echo "<br><center><font color='red' size='3'>Email not found</font></center>";
}
?>
