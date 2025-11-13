<?php include('session.php'); ?>
<?php
include('head.php');


require 'dbcon.php';

// number of president
$sql = "SELECT * FROM candidate";
$res = $conn->query($sql);


// find all the president base on candidate id


// check for the type of candidate base on parameter
if (isset($_GET['candidate'])) {
    require 'dbcon.php';

    $position = "";
    $candidate = $_GET['candidate'];

    $presss = [];
    $found = false;

    // get the position base on candidate id
    while ($row = $res->fetch_assoc()) {
        if ($candidate == $row['candidate_id']) {
            $position = $row['position'];
            $found = true;
            break;
        }
    }
}


?>

<head>
    <style>
        .result {
            padding: 20px 0;
            width: 70%;
            margin: 0 auto;
            display: flex;
            /* border: 1px solid #000; */
            justify-content: space-around;
            align-items: center;
        }


        .result .percent {
            font-size: 8rem;
        }

        .result .name,
        .result .votes {
            color: #000121;
        }

        .result .img {
            width: 300px;
            height: auto;
        }

        .result .img img {
            width: 100%;
            height: auto;
        }
    </style>
</head>
<!-- <h2 class="percent">75%</h2>
<p class="name">Name</p>
<p class="votes">Total votes</p> -->

<body>

    <div id="wrapper">

        <!-- Navigation -->
        <?php include('side_bar.php'); ?>

        <!-- Page Content -->
        <div id="page-wrapper">
            <div class="row">
                <div class="col-lg-12">


                </div>
                <hr />

                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="alert alert-success">Vote Results for <?= $position ?></h4>
                    </div>

                    <br />

                    <?php

                    if ($found) {
                        $total = 0;

                        // check for position
                        if ($position == "President") {
                            $sql = "SELECT * FROM candidate WHERE `position`='President'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                    ?>
                            <div class="result">

                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        <?php

                        }

                        // check for position
                        if ($position == "Vice President for Internal Affairs") {
                            $sql = "SELECT * FROM candidate WHERE `position`='Vice President for Internal Affairs'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                        ?>
                            <div class="result">
                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        <?php

                        }

                        // check for position
                        if ($position == "Vice President for External Affairs") {
                            $sql = "SELECT * FROM candidate WHERE `position`='Vice President for External Affairs'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                        ?>
                            <div class="result">
                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        <?php

                        }

                        // check for position
                        if ($position == "Secretary") {
                            $sql = "SELECT * FROM candidate WHERE `position`='Secretary'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                        ?>
                            <div class="result">
                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        <?php

                        }


                        // check for position
                        if ($position == "Auditor") {
                            $sql = "SELECT * FROM candidate WHERE `position`='Auditor'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                        ?>
                            <div class="result">
                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        <?php

                        }


                        // check for position
                        if ($position == "Treasurer") {
                            $sql = "SELECT * FROM candidate WHERE `position`='Treasurer'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                        ?>
                            <div class="result">
                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        <?php

                        }

                        // check for position
                        if ($position == "PIO") {
                            $sql = "SELECT * FROM candidate WHERE `position`='PIO'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                        ?>
                            <div class="result">
                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        <?php

                        }

                        // check for position
                        if ($position == "Business Manager") {
                            $sql = "SELECT * FROM candidate WHERE `position`='Business Manager'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                        ?>
                            <div class="result">
                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        <?php

                        }

                        // check for position
                        if ($position == "Sgt. @ Arms") {
                            $sql = "SELECT * FROM candidate WHERE `position`='Sgt. @ Arms'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                        ?>
                            <div class="result">
                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        <?php

                        }

                        // check for position
                        if ($position == "Muse") {
                            $sql = "SELECT * FROM candidate WHERE `position`='Muse'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                        ?>
                            <div class="result">
                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                        <?php

                        }


                        // check for position
                        if ($position == "Escort") {
                            $sql = "SELECT * FROM candidate WHERE `position`='Escort'";
                            $res = $conn->query($sql);

                            // collect all the candidate_id and store it to an array
                            while ($row = $res->fetch_assoc()) {
                                $presss[] = $row['candidate_id'];
                            }

                            // overAll vote for president

                            // PRESIDENT
                            $sql = "SELECT * FROM votes WHERE candidate_id = $candidate";
                            $res = $conn->query($sql);
                            // total votes per president
                            $totalVotePercandidate = $res->num_rows;

                            // echo "Total votes for president with the candidate id of $candidate = " . $totalVotePercandidate = $res->num_rows . "<br>";

                            // get all the votes
                            foreach ($presss as $vote) {
                                $sql = "SELECT * FROM votes WHERE candidate_id = $vote";
                                $res = $conn->query($sql);
                                $total += $res->num_rows;
                            }

                        ?>
                            <div class="result">
                                <!-- loop for the name -->
                                <?php
                                $sql = "SELECT * FROM candidate WHERE candidate_id = $candidate";
                                $res = $conn->query($sql);
                                while ($row = $res->fetch_assoc()) {
                                ?>
                                    <div class="img">
                                        <img src="<?= $row['img'] ?>" alt="">
                                    </div>
                                    <div class="mb3">
                                        <h2 class="percent"><?= round($totalVotePercandidate / $total * 100, 2) ?>%</h2>
                                        <p class="name"><?= $row['firstname'] . " " . $row['lastname'] ?></p>
                                        <p class="votes">Total votes <span><strong><?= $totalVotePercandidate ?></strong></span></p>
                                    </div>
                                <?php
                                }
                                ?>
                            </div>
                    <?php

                        }
                    } else {
                        echo "notFound!";
                        exit();
                    }




                    ?>
                </div>
                <a href="canvassing.php" class="btn btn-secondary">Back</a>
            </div>
            <!-- /.table-responsive -->

        </div>
        <!-- /.panel-body -->
    </div>
    <!-- /.panel -->

    </div>
    <!-- /.row -->
    </div>
    <!-- /#page-wrapper -->



    </div>
    <!-- /#wrapper -->
</body>

</html>