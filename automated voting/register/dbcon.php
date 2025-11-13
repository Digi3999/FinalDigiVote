<?php
	$conn = new mysqli('localhost', 'root', '', 'updatedsql');
	
	if(!$conn){
		die("Error: Failed to connect to database");
	}
?>	