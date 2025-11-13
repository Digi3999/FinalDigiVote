<?php include ('head.php'); ?>
<body>
<?php
	function passFunc($len, $set = "")
	{
		$gen = "";
		for($i = 0; $i < $len; $i++) {
			$set = str_shuffle($set);
			$gen .= $set[0]; 
		}
		return $gen;
	} 
?>
    <div id="wrapper">

       <?php include ('side_bar.php'); ?>
        <!-- Page Content -->
        <div id="page-wrapper">
            <div class="row">
                <div class="col-lg-12">
                    <h3 class="page-header">Registration</h3>
                </div>
				<div class = "well col-lg-5">
					<div class="panel panel-green">
                        <div class="panel-heading">
                            Please Enter the Detail Needed Below
                        </div>
                        <div class="panel-body">
                         <form method="post" enctype="multipart/form-data">	
											<div class="form-group">
												<label>ID Number</label>
												<input class="form-control" type="text" name="id_number" placeholder="ID number" required>
											</div>
											
											<div class="form-group">
											<?php 
												$change = passFunc(8, 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ1234567890');
											?>	
												<label>Password</label>
												<input class="form-control" type="text" name="password" id="pass" required readonly />
												<input type="button" value="Generate" onclick="document.getElementById('pass').value = '<?php echo $change?>'">
											</div>
											
											<div class="form-group">
												<label>Firstname</label>
												<input class="form-control" type="text" name="firstname" placeholder="Firstname" required>
											</div>
											<div class="form-group">
												<label>Lastname</label>
												<input class="form-control" type="text" name="lastname" placeholder="Please enter lastname" required>
											</div>
											
											 <div class="form-group">
												<label>Email</label>
												<input class="form-control" type="email" name="voters_email" placeholder="Enter Email" required>
											</div>

											<div class="form-group">
												<label>Year Level</label>
													<select class="form-control" name="year_level" required>
														<option value="">Select</option>
														<option>1st Year</option>
														<option>2nd Year</option>
														<option>3rd Year</option>
														<option>4th Year</option>
													</select>
											</div>
																	
										 	<button name="save" type="submit" class="btn btn-primary">Save Data</button>
						  			 </div>
										</form>
								
							<?php 
								require 'dbcon.php';
								
								if (isset($_POST['save'])) {
									$firstname    = $_POST['firstname'];
									$lastname     = $_POST['lastname'];
									$voters_email = $_POST['voters_email'];
									$id_number    = $_POST['id_number'];
									$year_level   = $_POST['year_level'];
									$password     = $_POST['password'];

									// Check duplicate ID number
									$query = $conn->query("SELECT * FROM voters WHERE id_number='$id_number'") or die($conn->error);
									$count = $query->num_rows;

									if ($count > 0) {
										echo "<script>alert('ID Number Already Exist');</script>";
									} else {
										$insert = $conn->query("INSERT INTO voters(id_number, password, firstname, lastname, voters_email, year_level, status) 
											VALUES('$id_number', '$password', '$firstname', '$lastname', '$voters_email', '$year_level', 'Unvoted')");

										if ($insert) {
											echo "<script>alert('Voter Successfully Saved');</script>";
										} else {
											echo "<script>alert('Error: " . $conn->error . "');</script>";
										}
									}
								} 
							?>
						
						</div>
                    </div>
                </div>
            </div>
            <!-- /.row -->
        </div>
        <!-- /#page-wrapper -->

    </div>
    <!-- /#wrapper -->
<?php include ('script.php'); ?>
</body>
</html>
