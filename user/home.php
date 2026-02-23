<?php
    date_default_timezone_set("Etc/GMT+8");
    require_once 'session.php';
    require_once '../config.php';

    $conn = new mysqli(db_host, db_user, db_pass, db_name);
    $borrower_id = $_SESSION['borrower_id'];
    $full_name   = $_SESSION['borrower_firstname'] . ' ' . $_SESSION['borrower_lastname'];

    // Counts
    $active_loans    = $conn->query("SELECT * FROM `loan` WHERE `borrower_id`='$borrower_id' AND `status`='2'")->num_rows;
    $pending_loans   = $conn->query("SELECT * FROM `loan` WHERE `borrower_id`='$borrower_id' AND `status`='0'")->num_rows;
    $completed_loans = $conn->query("SELECT * FROM `loan` WHERE `borrower_id`='$borrower_id' AND `status`='3'")->num_rows;

    // Total paid
    $pay_result = $conn->query("SELECT SUM(p.pay_amount) as total FROM `payment` p INNER JOIN `loan` l ON p.loan_id = l.loan_id WHERE l.borrower_id='$borrower_id'");
    $total_paid = $pay_result->fetch_array()['total'] ?? 0;

    // Recent loans
    $recent_loans = $conn->query("SELECT l.*, lt.ltype_name, lp.lplan_month, lp.lplan_interest FROM `loan` l INNER JOIN `loan_type` lt ON l.ltype_id = lt.ltype_id INNER JOIN `loan_plan` lp ON l.lplan_id = lp.lplan_id WHERE l.borrower_id='$borrower_id' ORDER BY l.loan_id DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Borrower Dashboard – LMS</title>
    <link href="../fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.css" rel="stylesheet">
</head>

<body id="page-top">

<div id="wrapper">

    <!-- Sidebar -->
    <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
        <a class="sidebar-brand d-flex align-items-center justify-content-center" href="home.php">
            <div class="sidebar-brand-text mx-3">Borrower Portal</div>
        </a>
        <hr class="sidebar-divider my-0">
        <li class="nav-item active">
            <a class="nav-link" href="home.php">
                <i class="fas fa-fw fa-home"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="apply_loan.php">
                <i class="fas fa-fw fa-file-invoice-dollar"></i>
                <span>Apply for Loan</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="loans.php">
                <i class="fas fa-fw fa-comment-dollar"></i>
                <span>My Loans</span>
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="payments.php">
                <i class="fas fa-fw fa-coins"></i>
                <span>My Payments</span>
            </a>
        </li>
        <hr class="sidebar-divider">
        <div class="sidebar-heading text-white-50 px-3 pt-2 pb-1" style="font-size:.65rem;letter-spacing:.1rem;">M-PESA</div>
        <li class="nav-item"><a class="nav-link" href="mpesa_withdraw.php"><i class="fas fa-fw fa-money-bill-wave"></i><span>Withdraw to M-Pesa</span></a></li>
        <li class="nav-item"><a class="nav-link" href="mpesa_pay.php"><i class="fas fa-fw fa-mobile-alt"></i><span>Pay Loan via M-Pesa</span></a></li>
        <hr class="sidebar-divider">
    </ul>
    <!-- End of Sidebar -->

    <!-- Content Wrapper -->
    <div id="content-wrapper" class="d-flex flex-column">
        <div id="content">

            <!-- Topbar -->
            <nav class="navbar navbar-expand navbar-light bg-white topbar mb-4 static-top shadow">
                <button id="sidebarToggleTop" class="btn btn-link d-md-none rounded-circle mr-3">
                    <i class="fa fa-bars"></i>
                </button>
                <ul class="navbar-nav ml-auto">
                    <li class="nav-item dropdown no-arrow">
                        <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button"
                            data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                            <span class="mr-2 d-none d-lg-inline text-gray-600 small"><?php echo htmlspecialchars($full_name); ?></span>
                            <img class="img-profile rounded-circle" src="../image/admin_profile.svg">
                        </a>
                        <div class="dropdown-menu dropdown-menu-right shadow animated--grow-in"
                            aria-labelledby="userDropdown">
                            <a class="dropdown-item" href="#" data-toggle="modal" data-target="#logoutModal">
                                <i class="fas fa-sign-out-alt fa-sm fa-fw mr-2 text-gray-400"></i>
                                Logout
                            </a>
                        </div>
                    </li>
                </ul>
            </nav>
            <!-- End Topbar -->

            <!-- Page Content -->
            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">My Dashboard</h1>
                    <a href="apply_loan.php" class="btn btn-primary btn-sm shadow-sm">
                        <i class="fas fa-file-invoice-dollar fa-sm mr-1"></i> Apply for a Loan
                    </a>
                </div>

                <!-- Summary Cards -->
                <div class="row">
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">Active Loans</div>
                                        <div class="h1 mb-0 font-weight-bold text-gray-800"><?php echo $active_loans; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-comment-dollar fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small stretched-link" href="loans.php">View Loans</a>
                                <div class="small"><i class="fa fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">Pending Loans</div>
                                        <div class="h1 mb-0 font-weight-bold text-gray-800"><?php echo $pending_loans; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small stretched-link" href="loans.php">View Loans</a>
                                <div class="small"><i class="fa fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">Completed Loans</div>
                                        <div class="h1 mb-0 font-weight-bold text-gray-800"><?php echo $completed_loans; ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small stretched-link" href="loans.php">View Loans</a>
                                <div class="small"><i class="fa fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                    <div class="col-xl-3 col-md-6 mb-4">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">Total Payments Made</div>
                                        <div class="h2 mb-0 font-weight-bold text-gray-800">KES <?php echo number_format($total_paid, 2); ?></div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-coins fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer d-flex align-items-center justify-content-between">
                                <a class="small stretched-link" href="payments.php">View Payments</a>
                                <div class="small"><i class="fa fa-angle-right"></i></div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Recent Loans Table -->
                <div class="card shadow mb-4">
                    <div class="card-header py-3 d-flex align-items-center justify-content-between">
                        <h6 class="m-0 font-weight-bold text-primary">Recent Loans</h6>
                        <a href="loans.php" class="btn btn-sm btn-primary">View All</a>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table class="table table-bordered table-hover" width="100%">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Ref No.</th>
                                        <th>Loan Type</th>
                                        <th>Amount</th>
                                        <th>Plan (Months)</th>
                                        <th>Status</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $statuses = [
                                        0 => ['label' => 'Request',   'badge' => 'badge-secondary'],
                                        1 => ['label' => 'Confirmed', 'badge' => 'badge-info'],
                                        2 => ['label' => 'Released',  'badge' => 'badge-primary'],
                                        3 => ['label' => 'Completed', 'badge' => 'badge-success'],
                                        4 => ['label' => 'Denied',    'badge' => 'badge-danger'],
                                    ];
                                    $i = 1;
                                    if ($recent_loans->num_rows > 0):
                                        while ($row = $recent_loans->fetch_assoc()):
                                            $s = $statuses[$row['status']] ?? ['label'=>'Unknown','badge'=>'badge-dark'];
                                    ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td><?php echo htmlspecialchars($row['ref_no']); ?></td>
                                        <td><?php echo htmlspecialchars($row['ltype_name']); ?></td>
                                        <td>KES <?php echo number_format($row['amount'], 2); ?></td>
                                        <td><?php echo $row['lplan_month']; ?> mos @ <?php echo $row['lplan_interest']; ?>%</td>
                                        <td><span class="badge <?php echo $s['badge']; ?>"><?php echo $s['label']; ?></span></td>
                                        <td><?php echo $row['date_created']; ?></td>
                                    </tr>
                                    <?php endwhile; else: ?>
                                    <tr><td colspan="7" class="text-center text-muted">No loan records found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
            <!-- End Page Content -->
        </div>

        <footer class="sticky-footer bg-white">
            <div class="container my-auto">
                <div class="copyright text-center my-auto">
                    <span>Copyright &copy; Loan Management System <?php echo date("Y"); ?></span>
                </div>
            </div>
        </footer>
    </div>
    <!-- End Content Wrapper -->
</div>

<!-- Logout Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger">
                <h5 class="modal-title text-white">Confirm Logout</h5>
                <button class="close" type="button" data-dismiss="modal"><span aria-hidden="true">×</span></button>
            </div>
            <div class="modal-body">Are you sure you want to logout?</div>
            <div class="modal-footer">
                <button class="btn btn-secondary" type="button" data-dismiss="modal">Cancel</button>
                <a class="btn btn-danger" href="logout.php">Logout</a>
            </div>
        </div>
    </div>
</div>

<script src="../js/jquery.js"></script>
<script src="../js/bootstrap.bundle.js"></script>
<script src="../js/jquery.easing.js"></script>
<script src="../js/sb-admin-2.js"></script>
</body>
</html>
