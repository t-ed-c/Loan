<?php
	date_default_timezone_set("Etc/GMT+8");
	require_once 'session.php';
	require_once 'class.php';

	if (isset($_GET['loan_id'])) {
		$db = new db_class();
		$loan_id = intval($_GET['loan_id']);

		// Only release if currently "Approved" (status=1)
		$tbl_loan = $db->conn->query("SELECT l.*, lp.lplan_month FROM `loan` l JOIN `loan_plan` lp ON l.lplan_id=lp.lplan_id WHERE l.loan_id='$loan_id' LIMIT 1");
		if ($tbl_loan->num_rows > 0) {
			$loan = $tbl_loan->fetch_array();
			if ($loan['status'] == 1) {
				$date_released = date("Y-m-d H:i:s");
				$month = intval($loan['lplan_month']);

				// Generate payment schedule if not already there
				$existing = $db->conn->query("SELECT COUNT(*) as cnt FROM `loan_schedule` WHERE `loan_id`='$loan_id'");
				$ex = $existing->fetch_array();
				if ($ex['cnt'] == 0) {
					for ($i = 1; $i <= $month; $i++) {
						$date_schedule = date("Y-m-d", strtotime("+" . $i . " month"));
						$db->save_date_sched($loan_id, $date_schedule);
					}
				}

				$db->conn->query("UPDATE `loan` SET `status`='2', `date_released`='$date_released' WHERE `loan_id`='$loan_id'");
				$_SESSION['loan_action_msg'] = "Loan <strong>#" . htmlspecialchars($loan['ref_no']) . "</strong> has been <span class='text-primary font-weight-bold'>Released</span>. Payment schedule generated.";
			} else {
				$_SESSION['loan_action_msg'] = "Action not allowed: Loan must be Approved before releasing.";
			}
		} else {
			$_SESSION['loan_action_msg'] = "Loan record not found.";
		}
	}

	header('location: loan.php');
	exit();
?>
