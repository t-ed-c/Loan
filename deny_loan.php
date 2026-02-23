<?php
	date_default_timezone_set("Etc/GMT+8");
	require_once 'session.php';
	require_once 'class.php';

	if (isset($_GET['loan_id'])) {
		$db = new db_class();
		$loan_id = intval($_GET['loan_id']);

		// Only deny if currently "For Approval" (0) or "Approved" (1)
		$tbl_loan = $db->conn->query("SELECT * FROM `loan` WHERE `loan_id`='$loan_id' LIMIT 1");
		if ($tbl_loan->num_rows > 0) {
			$loan = $tbl_loan->fetch_array();
			if ($loan['status'] == 0 || $loan['status'] == 1) {
				$db->conn->query("UPDATE `loan` SET `status`='4' WHERE `loan_id`='$loan_id'");
				$_SESSION['loan_action_msg'] = "Loan <strong>#" . htmlspecialchars($loan['ref_no']) . "</strong> has been <span class='text-danger font-weight-bold'>Denied</span>.";
			} else {
				$_SESSION['loan_action_msg'] = "Action not allowed: Loan cannot be denied at this stage.";
			}
		} else {
			$_SESSION['loan_action_msg'] = "Loan record not found.";
		}
	}

	header('location: loan.php');
	exit();
?>
