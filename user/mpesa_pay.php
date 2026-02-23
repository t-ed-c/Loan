<?php
    date_default_timezone_set("Etc/GMT+8");
    require_once 'session.php';
    require_once '../config.php';

    $conn        = new mysqli(db_host, db_user, db_pass, db_name);
    $borrower_id = $_SESSION['borrower_id'];
    $full_name   = $_SESSION['borrower_firstname'] . ' ' . $_SESSION['borrower_lastname'];

    // Active (released) loans for this borrower, with plan details
    $loans = $conn->query("
        SELECT l.*, lt.ltype_name, lp.lplan_month, lp.lplan_interest, lp.lplan_penalty
        FROM loan l
        INNER JOIN loan_type lt ON l.ltype_id = lt.ltype_id
        INNER JOIN loan_plan lp ON l.lplan_id = lp.lplan_id
        WHERE l.borrower_id='$borrower_id' AND l.status='2'
        ORDER BY l.loan_id DESC");

    $loan_data = [];
    while ($row = $loans->fetch_assoc()) {
        $lid      = $row['loan_id'];
        $monthly  = ($row['amount'] + ($row['amount'] * ($row['lplan_interest'] / 100))) / $row['lplan_month'];
        $pen_rate = $monthly * ($row['lplan_penalty'] / 100);
        $paid_cnt = $conn->query("SELECT payment_id FROM payment WHERE loan_id='$lid'")->num_rows;
        $remain   = $row['lplan_month'] - $paid_cnt;
        $offset   = $paid_cnt > 0 ? "LIMIT 1 OFFSET $paid_cnt" : "LIMIT 1";
        $next_row = $conn->query("SELECT due_date FROM loan_schedule WHERE loan_id='$lid' ORDER BY due_date ASC $offset")->fetch_assoc();
        $is_over  = $next_row && date('Ymd', strtotime($next_row['due_date'])) < date('Ymd');
        $penalty  = $is_over ? $pen_rate : 0;
        $payable  = $monthly + $penalty;

        $row['monthly']   = $monthly;
        $row['penalty']   = $penalty;
        $row['payable']   = $payable;
        $row['is_overdue']= $is_over;
        $row['paid_cnt']  = $paid_cnt;
        $row['remain']    = $remain;
        $row['next_due']  = $next_row['due_date'] ?? null;
        $loan_data[]      = $row;
    }
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Pay Loan via M-Pesa – LMS</title>
    <link href="../fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.css" rel="stylesheet">
    <style>
        .mpesa-brand { background:#4caf50; color:#fff; border-radius:8px; padding:6px 14px; display:inline-block; font-weight:700; letter-spacing:1px; }
        #stkOverlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.7); z-index:9999; align-items:center; justify-content:center; }
        #stkOverlay.active { display:flex; }
        #stkBox { background:#fff; border-radius:14px; padding:2rem; width:100%; max-width:440px; text-align:center; box-shadow:0 20px 60px rgba(0,0,0,.4); }
        .mpesa-logo { font-size:2.2rem; font-weight:900; color:#4caf50; letter-spacing:2px; margin-bottom:.3rem; }
        #stkCountbar { height:6px; border-radius:3px; background:#e9ecef; margin:.5rem 0 1rem; }
        #stkCountfill { height:100%; border-radius:3px; background:#4caf50; width:0%; transition:width .4s linear; }
        .spinner-mpesa { width:48px; height:48px; border:5px solid #e9ecef; border-top-color:#4caf50; border-radius:50%; animation:spin .8s linear infinite; margin:0 auto 1rem; }
        @keyframes spin { to { transform:rotate(360deg); } }
        #stkResult { display:none; }
        .due-badge { font-size:.75rem; }
    </style>
</head>
<body id="page-top">
<div id="wrapper">

    <!-- Sidebar -->
    <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
        <a class="sidebar-brand d-flex align-items-center justify-content-center" href="home.php">
            <div class="sidebar-brand-text mx-3">Borrower Portal</div>
        </a>
        <hr class="sidebar-divider my-0">
        <li class="nav-item"><a class="nav-link" href="home.php"><i class="fas fa-fw fa-home"></i><span>Dashboard</span></a></li>
        <li class="nav-item"><a class="nav-link" href="apply_loan.php"><i class="fas fa-fw fa-file-invoice-dollar"></i><span>Apply for Loan</span></a></li>
        <li class="nav-item"><a class="nav-link" href="loans.php"><i class="fas fa-fw fa-comment-dollar"></i><span>My Loans</span></a></li>
        <li class="nav-item"><a class="nav-link" href="payments.php"><i class="fas fa-fw fa-coins"></i><span>My Payments</span></a></li>
        <hr class="sidebar-divider">
        <div class="sidebar-heading text-white-50 px-3 pt-2 pb-1" style="font-size:.65rem;letter-spacing:.1rem;">M-PESA</div>
        <li class="nav-item"><a class="nav-link" href="mpesa_withdraw.php"><i class="fas fa-fw fa-money-bill-wave"></i><span>Withdraw to M-Pesa</span></a></li>
        <li class="nav-item active"><a class="nav-link" href="mpesa_pay.php"><i class="fas fa-fw fa-mobile-alt"></i><span>Pay Loan via M-Pesa</span></a></li>
        <hr class="sidebar-divider">
    </ul>

    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">
            <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3"><i class="fa fa-bars"></i></button>
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item dropdown no-arrow">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-toggle="dropdown">
                            <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?php echo htmlspecialchars($full_name); ?></span>
                            <img class="img-profile rounded-circle" src="../image/admin_profile.svg">
                        </a>
                        <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in" aria-labelledby="userDropdown">
                            <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i> Logout
                            </a>
                        </div>
                    </li>
                </ul>
            </nav>

            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">Pay Loan via M-Pesa</h1>
                    <span class="mpesa-brand">M-PESA</span>
                </div>

                <?php if (empty($loan_data)): ?>
                    <div class="card shadow">
                        <div class="card-body text-center py-5 text-muted">
                            <i class="fas fa-inbox fa-3x mb-3"></i>
                            <p>No active loans requiring payment at this time.</p>
                            <a href="loans.php" class="btn btn-primary btn-sm">View My Loans</a>
                        </div>
                    </div>
                <?php else: ?>
                <div class="row">
                <?php foreach ($loan_data as $row): ?>
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow h-100 <?php echo $row['is_overdue'] ? 'border-left-danger' : 'border-left-success'; ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="font-weight-bold text-gray-800 mb-0"><?php echo htmlspecialchars($row['ltype_name']); ?></h6>
                                        <small class="text-muted">Ref# <?php echo htmlspecialchars($row['ref_no']); ?></small>
                                    </div>
                                    <?php if ($row['is_overdue']): ?>
                                        <span class="badge badge-danger due-badge"><i class="fas fa-exclamation-triangle mr-1"></i>Overdue</span>
                                    <?php else: ?>
                                        <span class="badge badge-success due-badge">On Track</span>
                                    <?php endif; ?>
                                </div>
                                <hr class="my-2">
                                <div class="row">
                                    <div class="col-6">
                                        <small class="text-muted">Monthly Payment</small>
                                        <p class="font-weight-bold mb-1 text-primary">KES <?php echo number_format($row['monthly'], 2); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Penalty</small>
                                        <p class="font-weight-bold mb-1 <?php echo $row['penalty']>0?'text-danger':'text-muted'; ?>">
                                            KES <?php echo number_format($row['penalty'], 2); ?>
                                        </p>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Total Due Now</small>
                                        <p class="font-weight-bold mb-1 text-success">KES <?php echo number_format($row['payable'], 2); ?></p>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Next Due Date</small>
                                        <p class="mb-1"><?php echo $row['next_due'] ? date('d M Y', strtotime($row['next_due'])) : '—'; ?></p>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Payments Made</small>
                                        <p class="mb-1"><?php echo $row['paid_cnt']; ?> / <?php echo $row['lplan_month']; ?></p>
                                    </div>
                                    <div class="col-6">
                                        <small class="text-muted">Remaining</small>
                                        <p class="mb-1"><?php echo $row['remain']; ?> payment(s)</p>
                                    </div>
                                </div>

                                <?php if ($row['remain'] > 0): ?>
                                <button class="btn btn-success btn-block mt-2 btn-mpesa-pay"
                                    data-loan="<?php echo $row['loan_id']; ?>"
                                    data-payable="<?php echo $row['payable']; ?>"
                                    data-monthly="<?php echo $row['monthly']; ?>"
                                    data-penalty="<?php echo $row['penalty']; ?>"
                                    data-ref="<?php echo htmlspecialchars($row['ref_no']); ?>">
                                    <i class="fas fa-mobile-alt mr-2"></i>
                                    Pay KES <?php echo number_format($row['payable'], 2); ?> via M-Pesa
                                </button>
                                <?php else: ?>
                                <div class="alert alert-success py-2 mt-2 mb-0 text-center">
                                    <i class="fas fa-check-circle mr-1"></i> All payments completed!
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <footer class="sticky-footer bg-white">
            <div class="container my-auto"><div class="copyright text-center my-auto">
                <span>Copyright &copy; Loan Management System <?php echo date("Y"); ?></span>
            </div></div>
        </footer>
    </div>
</div>

<!-- ═══════ STK Push Overlay ═══════ -->
<div id="stkOverlay">
    <div id="stkBox">
        <div class="mpesa-logo">M-PESA</div>
        <p class="text-muted small mb-1">Loan Payment STK Push</p>

        <div id="stkStep1">
            <div class="alert alert-info py-2 text-left mb-3">
                <strong>Ref:</strong> <span id="stkRef"></span><br>
                <strong>Amount Due:</strong> KES <span id="stkDueAmt"></span>
            </div>
            <p class="text-left font-weight-bold mb-1">Enter your M-Pesa number:</p>
            <div class="input-group mb-2">
                <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-mobile-alt"></i></span></div>
                <input type="tel" id="stkPhone" class="form-control" placeholder="e.g. 0712345678" maxlength="13">
            </div>
            <small class="text-muted d-block mb-3">An STK push will be sent to confirm payment.</small>
            <button class="btn btn-success btn-block" id="btnSendPay">
                <i class="fas fa-paper-plane mr-1"></i> Send Payment Request
            </button>
            <button class="btn btn-link btn-block btn-sm text-muted" onclick="closeMpesa()">Cancel</button>
        </div>

        <div id="stkStep2" style="display:none;">
            <div class="spinner-mpesa mt-2"></div>
            <p class="font-weight-bold" id="stkPhoneDisp"></p>
            <p class="text-success font-weight-bold" id="stkAmtDisp"></p>
            <p id="stkStatus" class="text-muted">Sending STK Push to your phone…</p>
            <div id="stkCountbar"><div id="stkCountfill"></div></div>
            <small class="text-muted">Enter your <strong>M-Pesa PIN</strong> on your phone to confirm</small>
        </div>

        <div id="stkResult">
            <div id="stkResultIcon" style="font-size:3rem;margin:1rem 0;"></div>
            <p id="stkResultMsg" class="font-weight-bold"></p>
            <p id="stkResultCode" class="text-muted small"></p>
            <button class="btn btn-primary btn-block mt-2" onclick="location.reload()">Done</button>
        </div>
    </div>
</div>

<!-- Logout Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header bg-danger"><h5 class="modal-title text-white">Confirm Logout</h5>
            <button class="close" type="button" data-dismiss="modal"><span>&times;</span></button></div>
        <div class="modal-body">Are you sure you want to logout?</div>
        <div class="modal-footer">
            <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
            <a class="btn btn-danger" href="logout.php">Logout</a>
        </div>
    </div></div>
</div>

<script src="../js/jquery.js"></script>
<script src="../js/bootstrap.bundle.js"></script>
<script src="../js/sb-admin-2.js"></script>
<script>
var activeLoan = {}, fullName = '<?php echo addslashes($full_name); ?>';

$('.btn-mpesa-pay').on('click', function() {
    activeLoan = {
        loan_id:  $(this).data('loan'),
        payable:  $(this).data('payable'),
        monthly:  $(this).data('monthly'),
        penalty:  $(this).data('penalty'),
        ref:      $(this).data('ref')
    };
    $('#stkRef').text(activeLoan.ref);
    $('#stkDueAmt').text(parseFloat(activeLoan.payable).toLocaleString('en-KE', {minimumFractionDigits:2}));
    resetSTK();
    $('#stkOverlay').addClass('active');
});

function closeMpesa() { $('#stkOverlay').removeClass('active'); }

function resetSTK() {
    $('#stkPhone').val('');
    $('#stkStep1').show();
    $('#stkStep2, #stkResult').hide();
    $('#stkCountfill').css('width','0%');
    $('#stkResultMsg').removeClass('text-success text-danger');
}

$('#btnSendPay').on('click', function() {
    var phone = $('#stkPhone').val().replace(/\D/g,'');
    if (!/^(07|01|2547|2541)\d{8}$/.test(phone) && !/^254\d{9}$/.test(phone)) {
        alert('Please enter a valid Kenyan M-Pesa number (e.g. 0712345678).');
        return;
    }
    $('#stkStep1').hide();
    $('#stkStep2').show();
    $('#stkPhoneDisp').text(phone);
    $('#stkAmtDisp').text('KES ' + parseFloat(activeLoan.payable).toLocaleString('en-KE', {minimumFractionDigits:2}));

    var msgs = [
        'Sending STK Push to your phone…',
        'Connecting to Safaricom M-Pesa…',
        'Waiting for PIN confirmation…',
        'Verifying payment…',
        'Recording transaction…'
    ];
    var mi = 0;
    var msgInt = setInterval(function() {
        if (mi < msgs.length) $('#stkStatus').text(msgs[mi++]);
    }, 1800);

    var pct = 0;
    var pbar = setInterval(function() { pct += 1.12; $('#stkCountfill').css('width', Math.min(pct,99)+'%'); }, 100);

    $.post('mpesa_stk.php', {
        type:    'pay',
        loan_id:  activeLoan.loan_id,
        phone:    phone,
        amount:   activeLoan.payable,
        payee:    fullName
    }, function(resp) {
        clearInterval(msgInt);
        clearInterval(pbar);
        $('#stkCountfill').css('width','100%');
        setTimeout(function() {
            $('#stkStep2').hide();
            $('#stkResult').show();
            if (resp.success) {
                $('#stkResultIcon').html('<span style="color:#4caf50;font-size:3rem;">&#10004;</span>');
                $('#stkResultMsg').text('Payment Successful!').addClass('text-success');
                $('#stkResultCode').html('Transaction Code: <strong>' + resp.mpesa_code + '</strong><br>' + resp.message.replace('✅ ',''));
            } else {
                $('#stkResultIcon').html('<span style="color:#e53935;font-size:3rem;">&#10008;</span>');
                $('#stkResultMsg').text('Payment Failed').addClass('text-danger');
                $('#stkResultCode').text(resp.message);
            }
        }, 500);
    }, 'json').fail(function() {
        clearInterval(msgInt);
        clearInterval(pbar);
        $('#stkStep2').hide();
        $('#stkResult').show();
        $('#stkResultIcon').html('<span style="color:#e53935;font-size:3rem;">&#10008;</span>');
        $('#stkResultMsg').text('Network Error').addClass('text-danger');
        $('#stkResultCode').text('Could not reach M-Pesa. Please try again.');
    });
});
</script>
</body>
</html>
