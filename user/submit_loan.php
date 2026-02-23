<?php
    date_default_timezone_set("Etc/GMT+8");
    session_start();
    require_once '../config.php';

    if (!isset($_SESSION['borrower_id'])) {
        header('location:../index.php');
        exit();
    }

    if (!isset($_POST['ltype_id'], $_POST['lplan_id'], $_POST['loan_amount'], $_POST['purpose'])) {
        header('location:apply_loan.php');
        exit();
    }

    $borrower_id = intval($_SESSION['borrower_id']);
    $ltype_id    = intval($_POST['ltype_id']);
    $lplan_id    = intval($_POST['lplan_id']);
    $loan_amount = floatval($_POST['loan_amount']);
    $purpose     = trim($_POST['purpose']);
    $date_created = date("Y-m-d H:i:s");

    $conn = new mysqli(db_host, db_user, db_pass, db_name);

    // Final server-side safety check before inserting
    $active  = $conn->query("SELECT loan_id FROM loan WHERE borrower_id='$borrower_id' AND status IN (0,1,2)")->num_rows;
    $lt_ok   = $conn->query("SELECT ltype_id FROM loan_type WHERE ltype_id='$ltype_id'")->num_rows;
    $lp_ok   = $conn->query("SELECT lplan_id FROM loan_plan WHERE lplan_id='$lplan_id'")->num_rows;
    $denied  = $conn->query("SELECT loan_id FROM loan WHERE borrower_id='$borrower_id' AND status='4' AND date_created >= DATE_SUB(NOW(), INTERVAL 30 DAY)")->num_rows;

    if ($active > 0 || !$lt_ok || !$lp_ok || $loan_amount < 1000 || $loan_amount > 1000000 || strlen($purpose) < 10 || $denied > 0) {
        $_SESSION['loan_error'] = "Loan application rejected by server validation. Please go back and check all conditions.";
        header('location:apply_loan.php');
        exit();
    }

    // Generate unique reference number
    do {
        $ref_no = mt_rand(10000000, 99999999);
        $exists = $conn->query("SELECT loan_id FROM loan WHERE ref_no='$ref_no'")->num_rows;
    } while ($exists > 0);

    $stmt = $conn->prepare("INSERT INTO `loan` (`ref_no`, `ltype_id`, `borrower_id`, `purpose`, `amount`, `lplan_id`, `date_created`) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("siisiis", $ref_no, $ltype_id, $borrower_id, $purpose, $loan_amount, $lplan_id, $date_created);

    if ($stmt->execute()) {
        $new_loan_id = $conn->insert_id;

        // Auto-generate payment schedule
        $lplan_row = $conn->query("SELECT lplan_month FROM loan_plan WHERE lplan_id='$lplan_id'")->fetch_assoc();
        $months    = intval($lplan_row['lplan_month']);
        $sched_stmt = $conn->prepare("INSERT INTO `loan_schedule` (`loan_id`, `due_date`) VALUES (?, ?)");
        for ($m = 1; $m <= $months; $m++) {
            $due = date("Y-m-d", strtotime("+$m months", strtotime($date_created)));
            $sched_stmt->bind_param("is", $new_loan_id, $due);
            $sched_stmt->execute();
        }
        $sched_stmt->close();

        $stmt->close();
        $conn->close();
        $_SESSION['loan_success'] = "Your loan application (Ref# $ref_no) has been submitted successfully! Please wait for admin confirmation.";
        header('location:loans.php');
    } else {
        $stmt->close();
        $conn->close();
        $_SESSION['loan_error'] = "Failed to submit application. Please try again.";
        header('location:apply_loan.php');
    }
    exit();
?>
