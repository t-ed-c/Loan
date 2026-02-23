<?php
    date_default_timezone_set("Etc/GMT+8");
    require_once 'session.php';
    require_once '../config.php';

    $conn = new mysqli(db_host, db_user, db_pass, db_name);
    $borrower_id = $_SESSION['borrower_id'];
    $full_name   = $_SESSION['borrower_firstname'] . ' ' . $_SESSION['borrower_lastname'];

    $ltypes = $conn->query("SELECT * FROM `loan_type`");
    $lplans = $conn->query("SELECT * FROM `loan_plan` ORDER BY lplan_month ASC");
    $lplans_arr = [];
    while ($r = $lplans->fetch_assoc()) $lplans_arr[] = $r;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Apply for Loan  LMS</title>
    <link href="../fontawesome-free/css/all.min.css" rel="stylesheet">
    <link href="../css/sb-admin-2.css" rel="stylesheet">
    <style>
        .verify-overlay { display:none; position:fixed; inset:0; background:rgba(0,0,0,.6); z-index:9999; align-items:center; justify-content:center; }
        .verify-overlay.active { display:flex; }
        .verify-card { background:#fff; border-radius:12px; padding:30px 36px; width:100%; max-width:520px; }
        .step-item { display:flex; align-items:center; padding:8px 0; border-bottom:1px solid #f0f0f0; }
        .step-icon { width:28px; height:28px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:13px; flex-shrink:0; margin-right:12px; background:#e0e0e0; color:#999; }
        .step-icon.pending { background:#fff3cd; color:#d39e00; animation:spin 1s linear infinite; }
        .step-icon.pass    { background:#d4edda; color:#155724; }
        .step-icon.fail    { background:#f8d7da; color:#721c24; }
        .step-msg  { font-size:13px; color:#555; flex:1; }
        @keyframes spin { to { transform:rotate(360deg); } }
        .progress-bar-anim { transition: width 10s linear; }
    </style>
</head>
<body id="page-top">
<div id="wrapper">
    <!-- Sidebar -->
    <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
        <a class="sidebar-brand d-flex align-items-center justify-content-center" href="home.php">
            <div class="sidebar-brand-text mx-3">Borrower Panel</div>
        </a>
        <li class="nav-item"><a class="nav-link" href="home.php"><i class="fas fa-fw fa-home"></i><span>Dashboard</span></a></li>
        <li class="nav-item active"><a class="nav-link" href="apply_loan.php"><i class="fas fa-fw fa-file-invoice-dollar"></i><span>Apply for Loan</span></a></li>
        <li class="nav-item"><a class="nav-link" href="loans.php"><i class="fas fa-fw fa-comment-dollar"></i><span>My Loans</span></a></li>
        <li class="nav-item"><a class="nav-link" href="payments.php"><i class="fas fa-fw fa-coins"></i><span>My Payments</span></a></li>
        <hr class="sidebar-divider">
        <div class="sidebar-heading">M-PESA</div>
        <li class="nav-item"><a class="nav-link" href="mpesa_withdraw.php"><i class="fas fa-fw fa-money-bill-wave"></i><span>Withdraw to M-Pesa</span></a></li>
        <li class="nav-item"><a class="nav-link" href="mpesa_pay.php"><i class="fas fa-fw fa-mobile-alt"></i><span>Pay Loan via M-Pesa</span></a></li>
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
                                <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>Logout
                            </a>
                        </div>
                    </li>
                </ul>
            </nav>

            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">Apply for a Loan</h1>
                </div>

                <?php if (!empty($_SESSION['loan_error'])): ?>
                <div class="alert alert-danger alert-dismissible fade show">
                    <i class="fas fa-exclamation-circle mr-1"></i> <?php echo $_SESSION['loan_error']; unset($_SESSION['loan_error']); ?>
                    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
                </div>
                <?php endif; ?>

                <div class="row">
                    <div class="col-xl-8 col-lg-8">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3 bg-gradient-primary">
                                <h6 class="m-0 font-weight-bold text-white"><i class="fas fa-file-invoice-dollar mr-2"></i>Loan Application Form</h6>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label class="font-weight-bold">Loan Type <span class="text-danger">*</span></label>
                                    <select id="ltype_id" class="form-control">
                                        <option value="">-- Select Loan Type --</option>
                                        <?php $ltypes->data_seek(0); while ($r = $ltypes->fetch_assoc()): ?>
                                        <option value="<?php echo $r['ltype_id']; ?>"><?php echo htmlspecialchars($r['ltype_name']); ?></option>
                                        <?php endwhile; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold">Loan Plan <span class="text-danger">*</span></label>
                                    <select id="lplan_id" class="form-control">
                                        <option value="">-- Select Loan Plan --</option>
                                        <?php foreach ($lplans_arr as $r): ?>
                                        <option value="<?php echo $r['lplan_id']; ?>"
                                                data-months="<?php echo $r['lplan_month']; ?>"
                                                data-interest="<?php echo $r['lplan_interest']; ?>"
                                                data-penalty="<?php echo $r['lplan_penalty']; ?>">
                                            <?php echo $r['lplan_month']; ?> months [<?php echo $r['lplan_interest']; ?>% interest, <?php echo $r['lplan_penalty']; ?>% penalty]
                                        </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold">Loan Amount (KES) <span class="text-danger">*</span></label>
                                    <input type="number" id="loan_amount" class="form-control" placeholder="Enter amount" min="1000" max="1000000" step="100">
                                    <small class="form-text text-muted">Minimum: KES 1,000 &nbsp;|&nbsp; Maximum: KES 1,000,000</small>
                                </div>
                                <div class="form-group">
                                    <label class="font-weight-bold">Purpose <span class="text-danger">*</span></label>
                                    <textarea id="purpose" class="form-control" rows="4" placeholder="Briefly describe the purpose of this loan (at least 10 characters)"></textarea>
                                </div>
                                <button id="btnApply" class="btn btn-primary btn-block btn-lg">
                                    <i class="fas fa-paper-plane mr-2"></i>Submit Application
                                </button>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Summary -->
                    <div class="col-xl-4 col-lg-4">
                        <div class="card shadow mb-4">
                            <div class="card-header py-3">
                                <h6 class="m-0 font-weight-bold text-primary">Payment Summary</h6>
                            </div>
                            <div class="card-body text-center">
                                <div class="mb-3">
                                    <div class="text-xs font-weight-bold text-uppercase mb-1 text-muted">Monthly Payment</div>
                                    <div class="h4 font-weight-bold text-primary" id="sumMonthly">KES 0.00</div>
                                </div>
                                <hr>
                                <div>
                                    <div class="text-xs font-weight-bold text-uppercase mb-1 text-muted">Total Payable</div>
                                    <div class="h4 font-weight-bold text-success" id="sumTotal">KES 0.00</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <footer class="sticky-footer bg-white">
            <div class="container my-auto">
                <div class="copyright text-center my-auto">
                    <span>Copyright &copy; Loan Management System <?php echo date("Y"); ?></span>
                </div>
            </div>
        </footer>
    </div>
</div>

<!-- Verification Overlay -->
<div class="verify-overlay" id="verifyOverlay">
    <div class="verify-card">
        <h5 class="font-weight-bold mb-1 text-primary"><i class="fas fa-shield-alt mr-2"></i>Verifying Eligibility</h5>
        <p class="text-muted small mb-3">Please wait while we check all conditions</p>
        <div class="progress mb-4" style="height:8px;">
            <div class="progress-bar bg-primary progress-bar-anim" id="verifyProgress" role="progressbar" style="width:0%"></div>
        </div>
        <div id="stepList">
            <?php
            $steps = [
                'Profile completeness',
                'No active released loan',
                'No pending application',
                'Loan type availability',
                'Loan plan availability',
                'Loan amount validation',
                'Purpose adequacy',
                'Recent denial check'
            ];
            foreach ($steps as $i => $s):
            ?>
            <div class="step-item" id="step<?php echo $i; ?>">
                <div class="step-icon" id="stepIcon<?php echo $i; ?>"><i class="fas fa-circle fa-xs"></i></div>
                <div>
                    <div class="font-weight-bold small"><?php echo $s; ?></div>
                    <div class="step-msg" id="stepMsg<?php echo $i; ?>">Waiting</div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="mt-4 d-none" id="verifyActions">
            <button id="btnConfirm" class="btn btn-success btn-block d-none">
                <i class="fas fa-check-circle mr-2"></i>Confirm &amp; Submit
            </button>
            <button id="btnBack" class="btn btn-secondary btn-block d-none" onclick="closeVerify()">
                <i class="fas fa-arrow-left mr-2"></i>Go Back &amp; Fix
            </button>
        </div>
    </div>
</div>

<!-- Hidden final submit form -->
<form id="finalForm" method="POST" action="submit_loan.php">
    <input type="hidden" name="ltype_id"    id="f_ltype">
    <input type="hidden" name="lplan_id"    id="f_lplan">
    <input type="hidden" name="loan_amount" id="f_amount">
    <input type="hidden" name="purpose"     id="f_purpose">
</form>

<!-- Logout Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title text-white">Logout</h5>
                <button class="close" type="button" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <div class="modal-body">Are you sure you want to logout?</div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                <a class="btn btn-danger" href="../user/logout.php">Logout</a>
            </div>
        </div>
    </div>
</div>

<script src="../js/jquery.js"></script>
<script src="../js/bootstrap.bundle.js"></script>
<script src="../js/jquery.easing.js"></script>
<script src="../js/sb-admin-2.js"></script>
<script>
var verifyResults = null;

// Live payment calculator
function recalculate() {
    var amount   = parseFloat($('#loan_amount').val()) || 0;
    var plan     = $('#lplan_id option:selected');
    var months   = parseFloat(plan.data('months'))   || 0;
    var interest = parseFloat(plan.data('interest')) || 0;

    if (amount > 0 && months > 0) {
        var total   = amount + (amount * interest / 100);
        var monthly = total / months;
        $('#sumMonthly').text('KES ' + monthly.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','));
        $('#sumTotal').text('KES '   + total.toFixed(2).replace(/\B(?=(\d{3})+(?!\d))/g, ','));
    } else {
        $('#sumMonthly').text('KES 0.00');
        $('#sumTotal').text('KES 0.00');
    }
}
$('#loan_amount, #lplan_id').on('change input', recalculate);

// Verification overlay
function openVerify() {
    var ltype  = $('#ltype_id').val();
    var lplan  = $('#lplan_id').val();
    var amount = $('#loan_amount').val();
    var purpose= $('#purpose').val();

    if (!ltype || !lplan || !amount || !purpose) {
        alert('Please fill in all fields before submitting.');
        return;
    }

    // Reset steps
    for (var i = 0; i < 8; i++) {
        $('#stepIcon' + i).removeClass('pending pass fail').html('<i class="fas fa-circle fa-xs"></i>');
        $('#stepMsg' + i).text('Waiting');
    }
    $('#verifyActions').addClass('d-none');
    $('#btnConfirm, #btnBack').addClass('d-none');
    $('#verifyProgress').css('width', '0%');
    $('#verifyOverlay').addClass('active');

    // Start progress bar
    setTimeout(function() { $('#verifyProgress').css('width', '100%'); }, 50);

    // AJAX request fires immediately
    $.post('verify_loan.php', {
        ltype_id: ltype, lplan_id: lplan, amount: amount, purpose: purpose
    }, function(data) {
        verifyResults = data.results;
    }, 'json');

    // Step reveal timings (~10s total)
    var delays = [500, 1600, 2800, 3900, 5000, 6100, 7200, 8500];
    delays.forEach(function(delay, idx) {
        setTimeout(function() {
            // Show pending spinner
            $('#stepIcon' + idx).addClass('pending').html('<i class="fas fa-spinner"></i>');
            $('#stepMsg' + idx).text('Checking');

            // Resolve after short pause
            setTimeout(function() {
                var res = verifyResults ? verifyResults[idx] : null;
                if (res) {
                    if (res.pass) {
                        $('#stepIcon' + idx).removeClass('pending fail').addClass('pass').html('<i class="fas fa-check"></i>');
                    } else {
                        $('#stepIcon' + idx).removeClass('pending pass').addClass('fail').html('<i class="fas fa-times"></i>');
                    }
                    $('#stepMsg' + idx).text(res.msg);
                } else {
                    // Still waiting for ajax  show pass placeholder
                    $('#stepIcon' + idx).removeClass('pending fail').addClass('pass').html('<i class="fas fa-check"></i>');
                    $('#stepMsg' + idx).text('OK');
                }

                // After last step
                if (idx === 7) {
                    setTimeout(function() {
                        $('#verifyActions').removeClass('d-none');
                        var allPass = verifyResults && verifyResults.every(function(r){ return r.pass; });
                        if (allPass) {
                            $('#btnConfirm').removeClass('d-none');
                        } else {
                            $('#btnBack').removeClass('d-none');
                        }
                    }, 400);
                }
            }, 600);
        }, delay);
    });
}

function closeVerify() {
    $('#verifyOverlay').removeClass('active');
}

$('#btnApply').on('click', openVerify);

$('#btnConfirm').on('click', function() {
    $('#f_ltype').val($('#ltype_id').val());
    $('#f_lplan').val($('#lplan_id').val());
    $('#f_amount').val($('#loan_amount').val());
    $('#f_purpose').val($('#purpose').val());
    $('#finalForm').submit();
});
</script>
</body>
</html>