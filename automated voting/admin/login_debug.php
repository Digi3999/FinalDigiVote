<?php
require_once 'dbcon.php';

// Create/open a log file
$logFile = __DIR__ . '/login_debug.log';
$log = fopen($logFile, 'a');

function writeLog($message) {
    global $log;
    $timestamp = date('Y-m-d H:i:s');
    fwrite($log, "[$timestamp] $message\n");
    flush();
}

writeLog("=== ADMIN LOGIN DEBUG STARTED ===");
writeLog("REQUEST METHOD: " . $_SERVER['REQUEST_METHOD']);
writeLog("POST DATA: " . json_encode($_POST));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['login'])) {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    writeLog("Email submitted: '$email'");
    writeLog("Password length: " . strlen($password));

    if ($email === '' || $password === '') {
        writeLog("ERROR: Empty email or password");
        $error = "Please enter email and password.";
    } else {
        writeLog("Attempting to query users table...");
        
        try {
            // Query 1: Exact match
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? LIMIT 1");
            writeLog("Query (exact): SELECT * FROM users WHERE email = '$email'");
            $stmt->execute([$email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                writeLog("FOUND (exact match): " . json_encode([
                    'id' => $user['id'] ?? null,
                    'email' => $user['email'] ?? null,
                    'password_hash' => $user['password'] ?? null,
                    'password_length' => strlen($user['password'] ?? ''),
                    'role' => $user['role'] ?? null
                ]));

                    $stored = trim($user['password'] ?? '');
                    writeLog("Stored password hash: $stored");
                    writeLog("Submitted password: $password");
                    writeLog("Passwords match (plaintext ===): " . ($stored === $password ? "YES" : "NO"));
                    
                    // Try password_verify as well
                    if (function_exists('password_verify')) {
                        $bcrypt_match = password_verify($password, $stored);
                        writeLog("password_verify() result: " . ($bcrypt_match ? "YES" : "NO"));
                    }
                } else {
                    writeLog("NOT FOUND (exact match)");

                    // Query 2: Case-insensitive
                    $stmtLower = $pdo->prepare("SELECT * FROM users WHERE LOWER(email) = ? LIMIT 1");
                    writeLog("Query (lower): SELECT * FROM users WHERE LOWER(email) = '" . strtolower($email) . "'");
                    $stmtLower->execute([strtolower($email)]);
                    $user = $stmtLower->fetch(PDO::FETCH_ASSOC);

                    if ($user) {
                        writeLog("FOUND (case-insensitive): " . json_encode([
                            'id' => $user['id'] ?? null,
                            'email' => $user['email'] ?? null,
                            'password_hash' => $user['password'] ?? null,
                            'password_length' => strlen($user['password'] ?? ''),
                            'role' => $user['role'] ?? null
                        ]));

                        $stored = trim($user['password'] ?? '');
                        writeLog("Stored password: $stored");
                        writeLog("Submitted password: $password");
                        writeLog("Passwords match (plaintext ===): " . ($stored === $password ? "YES" : "NO"));
                        
                        if (function_exists('password_verify')) {
                            $bcrypt_match = password_verify($password, $stored);
                            writeLog("password_verify() result: " . ($bcrypt_match ? "YES" : "NO"));
                        }
                    } else {
                        writeLog("NOT FOUND (case-insensitive either)");
                    }
                }

            // Show all users (for debugging)
            $allStmt = $pdo->query("SELECT id, email, role FROM users LIMIT 20");
            $allUsers = $allStmt->fetchAll(PDO::FETCH_ASSOC);
            writeLog("Sample users in DB: " . json_encode($allUsers));        } catch (Exception $e) {
            writeLog("DATABASE ERROR: " . $e->getMessage());
        }
    }
} else {
    writeLog("Not a login POST request");
}

writeLog("=== ADMIN LOGIN DEBUG ENDED ===\n");
fclose($log);

// Now display the login form
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>DigiVote • Admin Debug Login</title>
<style>
html, body {
    height: 100%;
    margin: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    overflow: auto;
}
.bg {
    position: fixed;
    inset: 0;
    background: url('../images/malaybalay.jpg') no-repeat center center / cover;
    z-index: -1;
}
.center-wrapper {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}
.login-panel {
    background: rgba(255, 255, 255, 0.96);
    padding: 40px 32px;
    border-radius: 12px;
    box-shadow: 0 20px 60px rgba(0,0,0,0.4);
    width: 380px;
    text-align: left;
}
.panel-heading h2 {
    font-weight: 800;
    color: #003366;
    margin: 0 0 22px 0;
    text-align: center;
}
.form-group label {
    font-weight: 600;
    margin-bottom: 6px;
}
.form-control {
    height: 44px;
    font-size: 15px;
    border-radius: 8px;
    width: 100%;
    padding: 8px;
    box-sizing: border-box;
}
.btn-primary {
    background-color: #007bff;
    border: none;
    font-weight: 600;
    padding: 12px;
    transition: 0.2s ease-in-out;
    width: 100%;
    color: white;
    border-radius: 8px;
    cursor: pointer;
}
.btn-primary:hover {
    background-color: #0056b3;
}
.note {
    font-size: 12px;
    margin-top: 14px;
    color: #333;
    text-align: center;
}
.debug-info {
    background: #f0f0f0;
    padding: 12px;
    border-radius: 8px;
    margin-top: 20px;
    font-size: 12px;
    color: #333;
}
.log-link {
    margin-top: 10px;
}
.log-link a {
    color: #007bff;
    text-decoration: none;
}
.log-link a:hover {
    text-decoration: underline;
}
</style>
</head>
<body>
<div class="bg"></div>
<div class="center-wrapper">
    <div class="login-panel panel panel-default">
        <div class="panel-heading">
            <h2>DigiVote • Admin Debug Login</h2>
        </div>
        <div class="panel-body">

            <form role="form" method="post">
                <fieldset>
                    <div class="form-group">
                        <label for="email">Email (from users table)</label>
                        <input id="email" class="form-control" placeholder="admin@example.com" 
                               name="email" type="email" required autofocus>
                    </div>
                    <div class="form-group">
                        <label for="password">Password (from DB)</label>
                        <input id="password" class="form-control" placeholder="Password" 
                               name="password" type="password" required>
                    </div>
                    <button class="btn btn-lg btn-primary" name="login" type="submit">Test Admin Login</button>
                </fieldset>
            </form>

            <div class="debug-info">
                <strong>Debug Info:</strong><br>
                DB Host: localhost<br>
                DB Name: updatedsql<br>
                Table: users<br>
                Email Column: email<br>
                Password Column: password<br>
                <div class="log-link">
                    <a href="login_debug.log" target="_blank">📄 View Full Debug Log</a>
                </div>
            </div>

            <p class="note">
                <b>Note:</b> This is a DEBUG page for ADMIN login. 
                Enter your email and password exactly as stored in the database. 
                Check the log file for details.
            </p>
        </div>
    </div>
</div>
</body>
</html>
