<?php
	date_default_timezone_set("Etc/GMT+8");
	require_once 'session.php';
	require_once 'class.php';

	if (isset($_GET['loan_id'])) {
		$db = new db_class();
		$loan_id = intval($_GET['loan_id']);

		// Only approve if currently "For Approval" (status=0)
		$tbl_loan = $db->conn->query("SELECT * FROM `loan` WHERE `loan_id`='$loan_id' LIMIT 1");
		if ($tbl_loan->num_rows > 0) {
			$loan = $tbl_loan->fetch_array();
			if ($loan['status'] == 0) {
				$db->conn->query("UPDATE `loan` SET `status`='1' WHERE `loan_id`='$loan_id'");
				$_SESSION['loan_action_msg'] = "Loan <strong>#" . htmlspecialchars($loan['ref_no']) . "</strong> has been <span class='text-success font-weight-bold'>Approved</span>.";
			} else {
				$_SESSION['loan_action_msg'] = "Action not allowed: Loan is not in 'For Approval' status.";
			}
		} else {
			$_SESSION['loan_action_msg'] = "Loan record not found.";
		}
	}

	header('location: loan.php');
	exit();
?>
