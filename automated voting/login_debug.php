<?php
require_once 'admin/dbcon.php';

// Create/open a log file
$logFile = __DIR__ . '/login_debug.log';
$log = fopen($logFile, 'a');

function writeLog($message) {
    global $log;
    $timestamp = date('Y-m-d H:i:s');
    fwrite($log, "[$timestamp] $message\n");
    flush();
}

writeLog("=== LOGIN DEBUG STARTED ===");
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
        writeLog("Attempting to query voters table...");
        
        try {
            // Query 1: Exact match
            $stmt = $pdo->prepare("SELECT * FROM voters WHERE voters_email = ? LIMIT 1");
            writeLog("Query (exact): SELECT * FROM voters WHERE voters_email = '$email'");
            $stmt->execute([$email]);
            $voter = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($voter) {
                writeLog("FOUND (exact match): " . json_encode([
                    'voters_id' => $voter['voters_id'] ?? null,
                    'voters_email' => $voter['voters_email'] ?? null,
                    'password_hash' => $voter['password'] ?? null,
                    'password_length' => strlen($voter['password'] ?? ''),
                    'status' => $voter['status'] ?? null
                ]));

                $stored = trim($voter['password'] ?? '');
                writeLog("Stored password hash: $stored");
                writeLog("Submitted password: $password");
                writeLog("Passwords match (===): " . ($stored === $password ? "YES" : "NO"));
            } else {
                writeLog("NOT FOUND (exact match)");

                // Query 2: Case-insensitive
                $stmtLower = $pdo->prepare("SELECT * FROM voters WHERE LOWER(voters_email) = ? LIMIT 1");
                writeLog("Query (lower): SELECT * FROM voters WHERE LOWER(voters_email) = '" . strtolower($email) . "'");
                $stmtLower->execute([strtolower($email)]);
                $voter = $stmtLower->fetch(PDO::FETCH_ASSOC);

                if ($voter) {
                    writeLog("FOUND (case-insensitive): " . json_encode([
                        'voters_id' => $voter['voters_id'] ?? null,
                        'voters_email' => $voter['voters_email'] ?? null,
                        'password_hash' => $voter['password'] ?? null,
                        'password_length' => strlen($voter['password'] ?? ''),
                        'status' => $voter['status'] ?? null
                    ]));

                    $stored = trim($voter['password'] ?? '');
                    writeLog("Stored password: $stored");
                    writeLog("Submitted password: $password");
                    writeLog("Passwords match (===): " . ($stored === $password ? "YES" : "NO"));
                } else {
                    writeLog("NOT FOUND (case-insensitive either)");
                }
            }

            // Show all voters (for debugging)
            $allStmt = $pdo->query("SELECT voters_id, voters_email, status FROM voters LIMIT 10");
            $allVoters = $allStmt->fetchAll(PDO::FETCH_ASSOC);
            writeLog("Sample voters in DB: " . json_encode($allVoters));

        } catch (Exception $e) {
            writeLog("DATABASE ERROR: " . $e->getMessage());
        }
    }
} else {
    writeLog("Not a login POST request");
}

writeLog("=== LOGIN DEBUG ENDED ===\n");
fclose($log);

// Now display the login form
include('head.php');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<title>DigiVote • Debug Login</title>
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
    background: url('images/malaybalay.jpg') no-repeat center center / cover;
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
            <h2>DigiVote • Debug Login</h2>
        </div>
        <div class="panel-body">

            <form role="form" method="post">
                <fieldset>
                    <div class="form-group">
                        <label for="email">Email (from voters table)</label>
                        <input id="email" class="form-control" placeholder="user@example.com" 
                               name="email" type="email" required autofocus>
                    </div>
                    <div class="form-group">
                        <label for="password">Password (from DB)</label>
                        <input id="password" class="form-control" placeholder="Password" 
                               name="password" type="password" required>
                    </div>
                    <button class="btn btn-lg btn-primary" name="login" type="submit">Test Login</button>
                </fieldset>
            </form>

            <div class="debug-info">
                <strong>Debug Info:</strong><br>
                DB Host: localhost<br>
                DB Name: updatedsql<br>
                Table: voters<br>
                Email Column: voters_email<br>
                Password Column: password<br>
                <div class="log-link">
                    <a href="login_debug.log" target="_blank">📄 View Full Debug Log</a>
                </div>
            </div>

            <p class="note">
                <b>Note:</b> This is a DEBUG page. 
                Enter your email and password exactly as stored in the database. 
                Check the log file for details.
            </p>
        </div>
    </div>
</div>
<?php include('script.php'); ?>
</body>
</html>
