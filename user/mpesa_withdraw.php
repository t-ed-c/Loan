<?php
    date_default_timezone_set("Etc/GMT+8");
    require_once 'session.php';
    require_once '../config.php';

    $conn        = new mysqli(db_host, db_user, db_pass, db_name);
    $borrower_id = $_SESSION['borrower_id'];
    $full_name   = $_SESSION['borrower_firstname'] . ' ' . $_SESSION['borrower_lastname'];

    // Auto-create mpesa_transactions if not present (same as mpesa_stk.php)
    $conn->query("CREATE TABLE IF NOT EXISTS `mpesa_transactions` (
        `mpesa_id`     INT AUTO_INCREMENT PRIMARY KEY,
        `loan_id`      INT NOT NULL,
        `borrower_id`  INT NOT NULL,
        `phone`        VARCHAR(20) NOT NULL,
        `amount`       DOUBLE NOT NULL,
        `type`         ENUM('withdraw','pay') NOT NULL,
        `mpesa_code`   VARCHAR(30) NOT NULL,
        `date_created` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=latin1");

    // Released loans for this borrower
    $released = $conn->query("
        SELECT l.*, lt.ltype_name, lp.lplan_month, lp.lplan_interest,
               mt.mpesa_code as withdrawn_code, mt.phone as withdrawn_phone, mt.date_created as withdrawn_at
        FROM loan l
        INNER JOIN loan_type lt ON l.ltype_id = lt.ltype_id
        INNER JOIN loan_plan lp ON l.lplan_id = lp.lplan_id
        LEFT JOIN mpesa_transactions mt ON mt.loan_id = l.loan_id AND mt.type='withdraw'
        WHERE l.borrower_id='$borrower_id' AND l.status='2'
        ORDER BY l.loan_id DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Withdraw to M-Pesa – LMS</title>
    <link href="../fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.css" rel="stylesheet">
    <style>
        .mpesa-green { color: #4caf50; }
        .mpesa-brand { background: #4caf50; color: #fff; border-radius: 8px; padding: 6px 14px; display:inline-block; font-weight:700; letter-spacing:1px; }
        #stkOverlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.7); z-index:9999; align-items:center; justify-content:center; }
        #stkOverlay.active { display:flex; }
        #stkBox { background:#fff; border-radius:14px; padding:2rem; width:100%; max-width:420px; text-align:center; box-shadow:0 20px 60px rgba(0,0,0,.4); }
        .mpesa-logo { font-size:2.2rem; font-weight:900; color:#4caf50; letter-spacing:2px; margin-bottom:.5rem; }
        #stkPhone-disp { font-size:1.3rem; font-weight:700; color:#333; margin:.5rem 0; }
        #stkAmount-disp { font-size:1.1rem; color:#555; }
        #stkStatus { margin:1.2rem 0 .5rem; font-size:1rem; }
        #stkCountbar { height:6px; border-radius:3px; background:#e9ecef; margin:.5rem 0 1.2rem; }
        #stkCountfill { height:100%; border-radius:3px; background:#4caf50; width:0%; transition:width .4s linear; }
        #stkResult { display:none; margin-top:1rem; }
        .spinner-mpesa { width:48px; height:48px; border:5px solid #e9ecef; border-top-color:#4caf50; border-radius:50%; animation:spin .8s linear infinite; margin:0 auto 1rem; }
        @keyframes spin { to { transform:rotate(360deg); } }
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
        <li class="nav-item active"><a class="nav-link" href="mpesa_withdraw.php"><i class="fas fa-fw fa-money-bill-wave"></i><span>Withdraw to M-Pesa</span></a></li>
        <li class="nav-item"><a class="nav-link" href="mpesa_pay.php"><i class="fas fa-fw fa-mobile-alt"></i><span>Pay Loan via M-Pesa</span></a></li>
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
                    <h1 class="h3 mb-0 text-gray-800">Withdraw Loan to M-Pesa</h1>
                    <span class="mpesa-brand">M-PESA</span>
                </div>

                <div class="alert alert-info">
                    <i class="fas fa-info-circle mr-2"></i>
                    Once your loan is <strong>Released</strong> by the admin, you can withdraw the funds directly to your M-Pesa number.
                    An STK push will be sent to your phone to confirm the transaction.
                </div>

                <?php if ($released->num_rows === 0): ?>
                    <div class="card shadow">
                        <div class="card-body text-center py-5 text-muted">
                            <i class="fas fa-inbox fa-3x mb-3"></i>
                            <p>No released loans available for M-Pesa withdrawal.</p>
                            <a href="loans.php" class="btn btn-primary btn-sm">View My Loans</a>
                        </div>
                    </div>
                <?php else: ?>
                <div class="row">
                <?php while ($row = $released->fetch_assoc()):
                    $already_withdrawn = !empty($row['withdrawn_code']);
                ?>
                    <div class="col-lg-6 mb-4">
                        <div class="card shadow h-100 <?php echo $already_withdrawn ? 'border-left-success' : 'border-left-primary'; ?>">
                            <div class="card-body">
                                <div class="d-flex justify-content-between align-items-start mb-2">
                                    <div>
                                        <h6 class="font-weight-bold text-gray-800 mb-0"><?php echo htmlspecialchars($row['ltype_name']); ?></h6>
                                        <small class="text-muted">Ref# <?php echo htmlspecialchars($row['ref_no']); ?></small>
                                    </div>
                                    <?php if ($already_withdrawn): ?>
                                        <span class="badge badge-success">Withdrawn</span>
                                    <?php else: ?>
                                        <span class="badge badge-primary">Ready</span>
                                    <?php endif; ?>
                                </div>
                                <hr class="my-2">
                                <p class="mb-1"><small>Loan Amount:</small><br><strong class="text-primary">KES <?php echo number_format($row['amount'], 2); ?></strong></p>
                                <p class="mb-1"><small>Plan:</small> <?php echo $row['lplan_month']; ?> months @ <?php echo $row['lplan_interest']; ?>%</p>
                                <p class="mb-1"><small>Date Released:</small> <?php echo $row['date_released'] ?: '—'; ?></p>

                                <?php if ($already_withdrawn): ?>
                                    <div class="alert alert-success py-2 mt-2 mb-0">
                                        <i class="fas fa-check-circle mr-1"></i>
                                        <strong><?php echo $row['withdrawn_code']; ?></strong><br>
                                        <small>Sent to <?php echo $row['withdrawn_phone']; ?> on <?php echo $row['withdrawn_at']; ?></small>
                                    </div>
                                <?php else: ?>
                                    <button class="btn btn-success btn-block mt-3 btn-withdraw"
                                        data-loan="<?php echo $row['loan_id']; ?>"
                                        data-amount="<?php echo $row['amount']; ?>"
                                        data-ref="<?php echo htmlspecialchars($row['ref_no']); ?>">
                                        <i class="fas fa-mobile-alt mr-2"></i> Withdraw KES <?php echo number_format($row['amount'], 2); ?> to M-Pesa
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endwhile; ?>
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
        <p class="text-muted small mb-1">Disbursement STK Push</p>

        <!-- Step 1: Enter phone -->
        <div id="stkStep1">
            <p class="text-left font-weight-bold mt-2 mb-1">Enter your M-Pesa phone number:</p>
            <div class="input-group mb-2">
                <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-mobile-alt"></i></span></div>
                <input type="tel" id="stkPhone" class="form-control" placeholder="e.g. 0712345678" maxlength="13">
            </div>
            <p class="text-muted small mb-3" id="stkAmountLabel"></p>
            <button class="btn btn-success btn-block" id="btnSendSTK">
                <i class="fas fa-paper-plane mr-1"></i> Send STK Push
            </button>
            <button class="btn btn-link btn-block btn-sm text-muted" onclick="closeMpesa()">Cancel</button>
        </div>

        <!-- Step 2: Waiting -->
        <div id="stkStep2" style="display:none;">
            <div class="spinner-mpesa mt-2"></div>
            <p class="font-weight-bold" id="stkPhone-disp"></p>
            <p id="stkAmount-disp"></p>
            <p id="stkStatus" class="text-muted">Sending STK Push to your phone…</p>
            <div id="stkCountbar"><div id="stkCountfill"></div></div>
            <small class="text-muted">Check your phone and enter your M-Pesa PIN to confirm</small>
        </div>

        <!-- Step 3: Result -->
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
var activeLoanId = 0, activeAmount = 0, activeRef = '';

$('.btn-withdraw').on('click', function() {
    activeLoanId = $(this).data('loan');
    activeAmount = $(this).data('amount');
    activeRef    = $(this).data('ref');
    $('#stkAmountLabel').text('Amount to receive: KES ' + parseFloat(activeAmount).toLocaleString('en-KE', {minimumFractionDigits:2}));
    resetSTK();
    $('#stkOverlay').addClass('active');
});

function closeMpesa() {
    $('#stkOverlay').removeClass('active');
}

function resetSTK() {
    $('#stkPhone').val('');
    $('#stkStep1').show();
    $('#stkStep2').hide();
    $('#stkResult').hide();
    $('#stkCountfill').css('width', '0%');
}

$('#btnSendSTK').on('click', function() {
    var phone = $('#stkPhone').val().replace(/\D/g, '');
    if (!/^(07|01|2547|2541)\d{8}$/.test(phone) && !/^254\d{9}$/.test(phone)) {
        alert('Please enter a valid Kenyan M-Pesa number (e.g. 0712345678).');
        return;
    }

    // Show waiting screen
    $('#stkStep1').hide();
    $('#stkStep2').show();
    $('#stkPhone-disp').text(phone);
    $('#stkAmount-disp').text('KES ' + parseFloat(activeAmount).toLocaleString('en-KE', {minimumFractionDigits:2}));

    var msgs = [
        'Sending STK Push to your phone…',
        'Connecting to Safaricom M-Pesa…',
        'Waiting for PIN confirmation…',
        'Processing transaction…',
        'Finalising disbursement…'
    ];
    var mi = 0;
    var msgInterval = setInterval(function() {
        if (mi < msgs.length) $('#stkStatus').text(msgs[mi++]);
    }, 1800);

    // Animate progress bar over 9 seconds
    var pct = 0;
    var pbar = setInterval(function() { pct += 1.12; $('#stkCountfill').css('width', Math.min(pct,99) + '%'); }, 100);

    // Fire AJAX
    $.post('mpesa_stk.php', {
        type:   'withdraw',
        loan_id: activeLoanId,
        phone:   phone,
        amount:  activeAmount
    }, function(resp) {
        clearInterval(msgInterval);
        clearInterval(pbar);
        $('#stkCountfill').css('width', '100%');

        setTimeout(function() {
            $('#stkStep2').hide();
            $('#stkResult').show();
            if (resp.success) {
                $('#stkResultIcon').html('<span style="color:#4caf50;">&#10004;</span>');
                $('#stkResultMsg').text('Withdrawal Successful!').addClass('text-success');
                $('#stkResultCode').html('Transaction Code: <strong>' + resp.mpesa_code + '</strong><br>' + resp.message.replace('✅ ', ''));
            } else {
                $('#stkResultIcon').html('<span style="color:#e53935;">&#10008;</span>');
                $('#stkResultMsg').text('Transaction Failed').addClass('text-danger');
                $('#stkResultCode').text(resp.message);
            }
        }, 500);
    }, 'json').fail(function() {
        clearInterval(msgInterval);
        clearInterval(pbar);
        $('#stkStep2').hide();
        $('#stkResult').show();
        $('#stkResultIcon').html('<span style="color:#e53935;">&#10008;</span>');
        $('#stkResultMsg').text('Network Error').addClass('text-danger');
        $('#stkResultCode').text('Could not reach M-Pesa. Please try again.');
    });
});
</script>
</body>
</html>
