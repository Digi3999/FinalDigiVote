<?php
// login.php
require_once 'dbcon.php';
session_start();

// Initialize error variable
$error = "";

if (isset($_POST['login'])) {
    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        $error = "Please enter both email and password";
    } else {
        // Restrict admin login to institutional emails
        if (!preg_match('/@malaybalay\.sti\.edu\.ph$/i', $email)) {
            $error = "Only @malaybalay.sti.edu.ph emails are allowed.";
        } else {
        // Fetch user by email
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user) {
            $error = "Email not found";
        } else {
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
                        $error = "Role not recognized";
                }
            } else {
                $error = "Incorrect password";
            }
        }
        }
    }
}
?>

<?php include('head.php'); ?>

<style>
/* ======== Absolute Center Login Panel ======== */
html, body {
    height: 100%;
    margin: 0;
    font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
    overflow: hidden;
}

/* Full background */
.bg {
    position: fixed;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: url('../images/malaybalay.jpg') no-repeat center center/cover;
}

/* True center using absolute + transform */
.center-wrapper {
    position: absolute;
    top: 50%;
    left: 50%;
    transform: translate(-50%, -50%);
}

/* Login box styling */
.login-panel {
    background: rgba(255, 255, 255, 0.96);
    padding: 40px 32px;
    border-radius: 12px;
    box-shadow: 0 20px 60px rgba(0, 0, 0, 0.4);
    width: 380px;
    text-align: left;
}

/* Title */
.panel-heading h2 {
    font-weight: 800;
    color: #003366;
    margin-bottom: 22px;
    text-align: center;
}

/* Inputs */
.form-group label {
    font-weight: 600;
}

.form-control {
    height: 44px;
    font-size: 15px;
    border-radius: 8px;
}

/* Button */
.btn-primary {
    background-color: #007bff;
    border: none;
    font-weight: 600;
    padding: 12px;
    transition: 0.2s ease-in-out;
}

.btn-primary:hover {
    background-color: #0056b3;
}

/* Note text */
.note {
    font-size: 13px;
    margin-top: 14px;
    color: #333;
    text-align: center;
}
</style>

<body>
<div class="bg">
    <div class="center-wrapper">
        <div class="login-panel panel panel-default">
            <div class="panel-heading">
                <h2>Welcome to DigiVote</h2>
            </div>
            <div class="panel-body">

                <!-- Display error -->
                <?php if (!empty($error)): ?>
                    <br><center><font color='red' size='3'><?= htmlspecialchars($error) ?></font></center>
                <?php endif; ?>

                <form role="form" method="post">
                    <fieldset>
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input id="username" class="form-control"
                                   placeholder="Please Enter your Username"
                                   name="email" type="text" autofocus required>
                        </div>

                        <div class="form-group">
                            <label for="password">Password</label>
                            <input id="password" class="form-control"
                                   placeholder="Password"
                                   name="password" type="password" required>
                        </div>

                        <button type="submit" class="btn btn-lg btn-primary btn-block" name="login">Login</button>
                    </fieldset>
                </form>

                <p class="note"><b>Note:</b> <i>One voter can only vote/login one time!!</i></p>
            </div>
        </div>
    </div>
</div>

<?php include('script.php'); ?>
</body>
</html>

