<?php 
include ('../session.php');
include ('../head.php');
require '../dbcon.php'; // Make sure this is before using the DB
?>

<body>

    <div id="wrapper">
        <div id="page-wrapper">
            <div class="row">
                <div class="col-lg-12">
                    <h3 class="page-header">Voted Page</h3>
                </div>

                <?php 
                    // ✅ Use $pdo instead of $conn
                    $count = $pdo->query("SELECT COUNT(*) as total FROM `voters`")->fetch(PDO::FETCH_ASSOC);
                    $count1 = $pdo->query("SELECT COUNT(*) as total FROM `voters` WHERE `status` = 'Voted'")->fetch(PDO::FETCH_ASSOC);
                    $count2 = $pdo->query("SELECT COUNT(*) as total FROM `voters` WHERE `status` = 'Unvoted'")->fetch(PDO::FETCH_ASSOC);
                ?>
                <a href="voters.php" class="btn btn-primary btn-outline">ALL Voters (<?php echo $count['total']?>)</a>
                <a href="voted.php" class="btn btn-success btn-outline">Voted (<?php echo $count1['total']?>)</a>
                <a href="unvoted.php" class="btn btn-danger btn-outline">Unvoted (<?php echo $count2['total']?>)</a>

                <br/>
                <hr/>
                
                <div class="panel panel-default">
                    <div class="panel-heading">
                        <h4 class="modal-title" id="myModalLabel">         
                            <div class="panel panel-primary">
                                <div class="panel-heading"><i class="fa fa-users"></i> Voters List</div>      
                            </div>
                        </h4>
                    </div>

                    <div class="panel-body">
                        <div class="table-responsive">
                            <table class="table table-striped table-bordered table-hover" id="dataTables-example">
                                <thead>
                                    <tr>
                                        <th>Name</th>
                                        <th>ID_Number</th>
                                        <th>Password</th>
                                        <th>Year_Level</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                        $query = $pdo->query("SELECT * FROM voters WHERE status = 'Voted'");
                                        while($row = $query->fetch(PDO::FETCH_ASSOC)){
                                    ?>
                                        <tr class="odd gradeX">
                                            <td><?php echo $row['firstname']." ".$row['lastname'];?></td>
                                            <td><?php echo $row['id_number'];?></td>
                                            <td><?php echo $row['password'];?></td>
                                            <td><?php echo $row['year_level'];?></td>
                                            <td><?php echo $row['status'];?></td>
                                        </tr>
                                    <?php } ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include ('../script.php');?>
    <?php include ('edit_voters_modal.php');?>
</body>
</html>
