<nav class="navbar navbar-default navbar-static-top navbar-primary navbar-fixed" role="navigation" style="margin-bottom:6px;background-color:lightblue;color:white;">
    <div class="navbar-header">
        <button type="button" class="navbar-toggle" data-toggle="collapse" data-target=".navbar-collapse">
            <span class="sr-only">Toggle navigation</span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
            <span class="icon-bar"></span>
        </button>
        <img align="left" src="images/dowload.png" alt="Use data See photos" width="100" height="auto">
        <a class="navbar-brand" href="" style="color:blue; position:relative; top:20px;">Welcome to DigiVote</a>
    </div>

    <ul class="nav navbar-top-links navbar-right">
        <?php 
            require 'admin/dbcon.php';

            // Assuming you store voter ID in session as 'voter_id'
            $session_id = $_SESSION['voter_id'] ?? null;

            if ($session_id) {
                $stmt = $pdo->prepare("SELECT * FROM voters WHERE voters_id = :id");
                $stmt->execute(['id' => $session_id]);
                $row = $stmt->fetch(PDO::FETCH_ASSOC);
            }
        ?>

        <?php if (!empty($row)): ?>
            <li class="dropdown">
                <a class="dropdown-toggle" data-toggle="dropdown" href="#" style="color:white;font-size:14pt;">
                    <i class="fa fa-arrow fa-fw"></i> Welcome: 
                    <?php echo htmlspecialchars($row['firstname'] . " " . $row['lastname']); ?>
                    <a href="logout.php"><i class="fa fa-sign-out"></i> Logout</a>
                </a>
            </li>
        <?php endif; ?>
    </ul>
</nav>
