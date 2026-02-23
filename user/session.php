<?php
	session_start();
	if(!isset($_SESSION['borrower_id'])){
		header('location:../index.php');
		exit();
	}
?>
