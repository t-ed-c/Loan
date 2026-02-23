<?php
/**
 * verify_loan.php    AJAX endpoint
 * Returns JSON: { results: [ {pass:bool, msg:string},  ] }
 * 8 checks, matching the 8 animation steps in apply_loan.php
 */
session_start();
require_once '../config.php';

header('Content-Type: application/json');

if (!isset($_SESSION['borrower_id'])) {
    echo json_encode(['error' => 'Unauthorized']);
    exit();
}

$conn        = new mysqli(db_host, db_user, db_pass, db_name);
$borrower_id = intval($_SESSION['borrower_id']);
$ltype_id    = isset($_POST['ltype_id'])    ? intval($_POST['ltype_id'])    : 0;
$lplan_id    = isset($_POST['lplan_id'])    ? intval($_POST['lplan_id'])    : 0;
$amount      = isset($_POST['amount'])      ? floatval($_POST['amount'])    : 0;
$purpose     = isset($_POST['purpose'])     ? trim($_POST['purpose'])       : '';

$results = [];

// 1. Profile complete
$q = $conn->query("SELECT * FROM `borrower` WHERE `borrower_id`='$borrower_id' LIMIT 1");
$b = $q->fetch_assoc();
$profileOk = $b && !empty($b['firstname']) && !empty($b['lastname']) && !empty($b['contact_no']) && !empty($b['address']) && !empty($b['email']) && !empty($b['tax_id']);
$results[] = ['pass' => (bool)$profileOk, 'msg' => $profileOk ? 'Borrower profile is complete.' : 'Your profile is incomplete. Please update your details.'];

// 2. No active/released loan
$q2 = $conn->query("SELECT * FROM `loan` WHERE `borrower_id`='$borrower_id' AND `status`='2'");
$noActiveLoan = ($q2->num_rows == 0);
$results[] = ['pass' => $noActiveLoan, 'msg' => $noActiveLoan ? 'No active released loan found.' : 'You already have a released loan that has not been completed.'];

// 3. No pending or confirmed loan
$q3 = $conn->query("SELECT * FROM `loan` WHERE `borrower_id`='$borrower_id' AND `status` IN (0,1)");
$noPending = ($q3->num_rows == 0);
$results[] = ['pass' => $noPending, 'msg' => $noPending ? 'No pending or under-review loan.' : 'You already have a loan application pending or under review.'];

// 4. Loan type valid
$q4 = $conn->query("SELECT * FROM `loan_type` WHERE `ltype_id`='$ltype_id' LIMIT 1");
$ltypeOk = ($q4->num_rows > 0);
$results[] = ['pass' => $ltypeOk, 'msg' => $ltypeOk ? 'Loan type is valid.' : 'Please select a valid loan type.'];

// 5. Loan plan valid
$q5 = $conn->query("SELECT * FROM `loan_plan` WHERE `lplan_id`='$lplan_id' LIMIT 1");
$lplanOk = ($q5->num_rows > 0);
$results[] = ['pass' => $lplanOk, 'msg' => $lplanOk ? 'Loan plan is valid.' : 'Please select a valid loan plan.'];

// 6. Amount in range
$amountOk = ($amount >= 1000 && $amount <= 1000000);
if (!$amountOk) {
    if ($amount < 1000)       $results[] = ['pass' => false, 'msg' => 'Loan amount is too low. Minimum is KES 1,000.'];
    else                       $results[] = ['pass' => false, 'msg' => 'Loan amount exceeds the maximum limit of KES 1,000,000.'];
} else {
    $results[] = ['pass' => true, 'msg' => 'Loan amount is within the acceptable range.'];
}

// 7. Purpose length
$purposeOk = (strlen($purpose) >= 10);
$results[] = ['pass' => $purposeOk, 'msg' => $purposeOk ? 'Loan purpose is adequately described.' : 'Please provide a more detailed loan purpose (at least 10 characters).'];

// 8. No denied loan in last 30 days
$q8 = $conn->query("SELECT * FROM `loan` WHERE `borrower_id`='$borrower_id' AND `status`='4' AND `date_created` >= DATE_SUB(NOW(), INTERVAL 30 DAY)");
$noRecentDenial = ($q8->num_rows == 0);
$results[] = ['pass' => $noRecentDenial, 'msg' => $noRecentDenial ? 'No recent loan denial found.' : 'A loan application was denied within the last 30 days. Please wait before reapplying.'];

echo json_encode(['results' => $results]);