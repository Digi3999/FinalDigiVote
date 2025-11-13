<?php
// Start session before any output
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Require DB connection using an explicit path
$dbFile = __DIR__ . '/dbcon.php'; // adjust path if dbcon.php is elsewhere
if (!file_exists($dbFile)) {
    // Log and show a minimal comment so markup isn't broken
    error_log('DB config not found: ' . $dbFile);
    echo '<!-- DB config not found -->';
} else {
    require_once $dbFile;
}

// Retrieve logged-in user safely
$session_id = $_SESSION['user_id'] ?? null;
$user = null;
if ($session_id && isset($pdo)) {
    $stmt = $pdo->prepare('SELECT firstname, lastname FROM user WHERE user_id = :id LIMIT 1');
    $stmt->execute(['id' => $session_id]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<nav class="navbar navbar-default navbar-static-top" role="navigation" style="margin-bottom:0; background-color:cadetblue;">
    <div class="navbar-header">
        <button type="button" class="navbar-toggle" data-toggle="collapse" data-target=".navbar-collapse">
            <span class="sr-only">Toggle navigation</span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
        </button>
        <img align="left" src="../images/dowload.png" alt="Logo" width="100" height="auto">
        <a class="navbar-brand" href="" style="color:blue; position:relative; top:20px;">Welcome to DigiVote - Admin</a>
    </div>

    <br><br><br>

    <ul class="nav navbar-top-links navbar-right">
        <?php if (!empty($user)): ?>
        <li class="dropdown">
            <a class="dropdown-toggle" data-toggle="dropdown" href="#" style="color: white">
                <i class="fa fa-cog fa-spin fa-fw"></i>
                Welcome: <?php echo htmlspecialchars($user['firstname'] . ' ' . $user['lastname'], ENT_QUOTES, 'UTF-8'); ?>
            </a>
        </li>
        <?php endif; ?>
    </ul>

    <div class="navbar-default sidebar" role="navigation">
        <div class="sidebar-nav navbar-collapse">
            <ul class="nav" id="side-menu">

                <li>
                    <a href="candidate.php"><i class="fa fa-menu fa-fw"></i> Menu</a>
                </li>

                <li>
                    <a href="#"><i class="fa fa-users fa-fw"></i> Candidate List <span class="fa arrow"></span></a>
                    <ul class="nav nav-second-level">
                        <li>
                            <a href="candidate.php"><i class="fa fa-user fa-fw"></i> View Candidates</a>
                        </li>
                    </ul>
                </li>

                <li>
                    <a href="#"><i class="fa fa-users"></i> Voters List <span class="fa arrow"></span></a>
                    <ul class="nav nav-second-level">
                        <li><a href="voters.php"><i class="fa fa-user fa-fw"></i> View Voters</a></li>
                        <li><a href="../register/index.php"><i class="fa fa-user fa-fw"></i> Add Voters</a></li>
                    </ul>
                </li>

                <li>
                    <a href="canvassing.php"><i class="fa fa-download fa-fw"></i> Canvassing Report</a>
                </li>

                <li>
                    <a href="#"><i class="fa fa-user fa-fw"></i> User <span class="fa arrow"></span></a>
                    <ul class="nav nav-second-level">
                        <li><a href="user.php"><i class="fa fa-users"></i> View User</a></li>
                        <li><a href="logout.php"><i class="fa fa-sign-out"></i> Logout</a></li>
                    </ul>
                </li>

            </ul>
        </div>
    </div>
</nav>
// ...existing code...