<?php
/**
 * mpesa_stk.php  – AJAX endpoint (simulated Safaricom Daraja STK Push)
 *
 * POST params: type (withdraw|pay), loan_id, phone, amount, payee (for pay)
 * Returns JSON: { success:bool, message:string, mpesa_code:string }
 *
 * To wire a REAL Daraja API replace the simulate_*() calls with actual
 * cURL calls to https://sandbox.safaricom.co.ke/mpesa/stkpush/v1/processrequest
 */
session_start();
require_once '../config.php';
header('Content-Type: application/json');

if (!isset($_SESSION['borrower_id'])) {
    echo json_encode(['success' => false, 'message' => 'Session expired.']);
    exit();
}

$conn        = new mysqli(db_host, db_user, db_pass, db_name);
$borrower_id = intval($_SESSION['borrower_id']);
$type        = $_POST['type']    ?? '';
$loan_id     = intval($_POST['loan_id'] ?? 0);
$phone       = preg_replace('/\D/', '', $_POST['phone'] ?? '');
$amount      = floatval($_POST['amount'] ?? 0);
$payee       = trim($_POST['payee'] ?? ($_SESSION['borrower_firstname'] . ' ' . $_SESSION['borrower_lastname']));

// ── Auto-create mpesa_transactions table if not present ──────────────────────
$conn->query("CREATE TABLE IF NOT EXISTS `mpesa_transactions` (
    `mpesa_id`       INT AUTO_INCREMENT PRIMARY KEY,
    `loan_id`        INT           NOT NULL,
    `borrower_id`    INT           NOT NULL,
    `phone`          VARCHAR(20)   NOT NULL,
    `amount`         DOUBLE        NOT NULL,
    `type`           ENUM('withdraw','pay') NOT NULL,
    `mpesa_code`     VARCHAR(30)   NOT NULL,
    `date_created`   DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1");

// ── Validate phone (Kenyan: 07XXXXXXXX or 01XXXXXXXX or 254XXXXXXXXX) ────────
if (!preg_match('/^(07|01|2547|2541)\d{8}$/', $phone) && !preg_match('/^254\d{9}$/', $phone)) {
    echo json_encode(['success' => false, 'message' => 'Invalid M-Pesa phone number. Use format 07XXXXXXXX or 254XXXXXXXXX.']);
    exit();
}

if ($amount <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid amount.']);
    exit();
}

// ── Generate a fake but realistic M-Pesa transaction code ────────────────────
function mpesa_code() {
    $chars = 'ABCDEFGHJKLMNPQRSTUVWXYZ0123456789';
    $code  = '';
    for ($i = 0; $i < 10; $i++) $code .= $chars[random_int(0, strlen($chars) - 1)];
    return $code;
}

$mpesa_code = mpesa_code();

// ════════════════════════════════════════════════════════════════════════════
if ($type === 'withdraw') {
// ════════════════════════════════════════════════════════════════════════════

    // Loan must be Released (status=2) and belong to this borrower
    $loan = $conn->query("SELECT * FROM `loan` WHERE `loan_id`='$loan_id' AND `borrower_id`='$borrower_id' AND `status`='2'")->fetch_assoc();
    if (!$loan) {
        echo json_encode(['success' => false, 'message' => 'Loan not found or not eligible for withdrawal.']);
        exit();
    }

    // Check not already withdrawn
    $already = $conn->query("SELECT `mpesa_id` FROM `mpesa_transactions` WHERE `loan_id`='$loan_id' AND `type`='withdraw'")->num_rows;
    if ($already > 0) {
        echo json_encode(['success' => false, 'message' => 'This loan has already been disbursed to M-Pesa.']);
        exit();
    }

    // Record withdrawal
    $wtype = 'withdraw';
    $stmt2 = $conn->prepare("INSERT INTO `mpesa_transactions` (`loan_id`,`borrower_id`,`phone`,`amount`,`type`,`mpesa_code`) VALUES (?,?,?,?,?,?)");
    $stmt2->bind_param("iisdss", $loan_id, $borrower_id, $phone, $amount, $wtype, $mpesa_code);
    $stmt2->execute();
    $stmt2->close();
    $conn->close();

    echo json_encode([
        'success'    => true,
        'message'    => "✅ KES " . number_format($amount, 2) . " sent to $phone via M-Pesa. Code: $mpesa_code",
        'mpesa_code' => $mpesa_code
    ]);

// ════════════════════════════════════════════════════════════════════════════
} elseif ($type === 'pay') {
// ════════════════════════════════════════════════════════════════════════════

    // Loan must be Released (status=2) and belong to this borrower
    $loan = $conn->query("SELECT l.*, lp.lplan_month, lp.lplan_interest, lp.lplan_penalty FROM `loan` l INNER JOIN `loan_plan` lp ON l.lplan_id=lp.lplan_id WHERE l.loan_id='$loan_id' AND l.borrower_id='$borrower_id' AND l.status='2'")->fetch_assoc();
    if (!$loan) {
        echo json_encode(['success' => false, 'message' => 'Loan not found or not eligible for payment.']);
        exit();
    }

    // Calculate monthly & penalty
    $monthly      = ($loan['amount'] + ($loan['amount'] * ($loan['lplan_interest'] / 100))) / $loan['lplan_month'];
    $penalty_rate = $monthly * ($loan['lplan_penalty'] / 100);

    // Check next due date for overdue
    $paid_count = $conn->query("SELECT payment_id FROM `payment` WHERE `loan_id`='$loan_id'")->num_rows;
    $offset     = $paid_count > 0 ? "LIMIT 1 OFFSET $paid_count" : "LIMIT 1";
    $next_row   = $conn->query("SELECT due_date FROM `loan_schedule` WHERE `loan_id`='$loan_id' ORDER BY due_date ASC $offset")->fetch_assoc();
    $is_overdue = false;
    $penalty    = 0;
    if ($next_row && date('Ymd', strtotime($next_row['due_date'])) < date('Ymd')) {
        $is_overdue = true;
        $penalty    = $penalty_rate;
    }
    $payable = $monthly + $penalty;

    // Validate amount matches payable
    if (abs($amount - $payable) > 1) {
        echo json_encode(['success' => false, 'message' => 'Amount does not match the required payment of KES ' . number_format($payable, 2) . '.']);
        exit();
    }

    // Record in payment table
    $overdue_flag = $is_overdue ? 1 : 0;
    $mpesa_payee  = "MPESA:" . $payee . " (" . $phone . ")";
    $pstmt = $conn->prepare("INSERT INTO `payment` (`loan_id`,`payee`,`pay_amount`,`penalty`,`overdue`) VALUES (?,?,?,?,?)");
    $pstmt->bind_param("isddi", $loan_id, $mpesa_payee, $monthly, $penalty, $overdue_flag);
    $pstmt->execute();
    $pstmt->close();

    // Record M-Pesa transaction log
    $ptype = 'pay';
    $mstmt = $conn->prepare("INSERT INTO `mpesa_transactions` (`loan_id`,`borrower_id`,`phone`,`amount`,`type`,`mpesa_code`) VALUES (?,?,?,?,?,?)");
    $mstmt->bind_param("iisdss", $loan_id, $borrower_id, $phone, $amount, $ptype, $mpesa_code);
    $mstmt->execute();
    $mstmt->close();

    // Check if loan is fully paid
    $total_paid = $conn->query("SELECT COUNT(*) as cnt FROM `payment` WHERE `loan_id`='$loan_id'")->fetch_assoc()['cnt'];
    if ($total_paid >= $loan['lplan_month']) {
        $conn->query("UPDATE `loan` SET `status`='3' WHERE `loan_id`='$loan_id'");
    }

    $conn->close();
    echo json_encode([
        'success'    => true,
        'message'    => "✅ Payment of KES " . number_format($amount, 2) . " received from $phone. Code: $mpesa_code",
        'mpesa_code' => $mpesa_code
    ]);

} else {
    echo json_encode(['success' => false, 'message' => 'Invalid transaction type.']);
}
exit();
