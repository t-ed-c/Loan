<?php
    date_default_timezone_set("Etc/GMT+8");
    require_once 'session.php';
    require_once '../config.php';

    $conn = new mysqli(db_host, db_user, db_pass, db_name);
    $borrower_id = $_SESSION['borrower_id'];
    $full_name   = $_SESSION['borrower_firstname'] . ' ' . $_SESSION['borrower_lastname'];

    $loans = $conn->query("SELECT l.*, lt.ltype_name, lp.lplan_month, lp.lplan_interest, lp.lplan_penalty FROM `loan` l INNER JOIN `loan_type` lt ON l.ltype_id = lt.ltype_id INNER JOIN `loan_plan` lp ON l.lplan_id = lp.lplan_id WHERE l.borrower_id='$borrower_id' ORDER BY l.loan_id DESC");

    $statuses = [
        0 => ['label' => 'Request',   'badge' => 'badge-secondary'],
        1 => ['label' => 'Confirmed', 'badge' => 'badge-info'],
        2 => ['label' => 'Released',  'badge' => 'badge-primary'],
        3 => ['label' => 'Completed', 'badge' => 'badge-success'],
        4 => ['label' => 'Denied',    'badge' => 'badge-danger'],
    ];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>My Loans – LMS</title>
    <link href="../fontawesome-free/css/all.min.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.css" rel="stylesheet">
    <link href="../css/dataTables.bootstrap4.css" rel="stylesheet">
</head>

<body id="page-top">
<div id="wrapper">

    <!-- Sidebar -->
    <ul class="navbar-nav bg-gradient-primary sidebar sidebar-dark accordion" id="accordionSidebar">
        <a class="sidebar-brand d-flex align-items-center justify-content-center" href="home.php">
            <div class="sidebar-brand-text mx-3">Borrower Portal</div>
        </a>
        <hr class="sidebar-divider my-0">
        <li class="nav-item">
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
        <li class="nav-item active">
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

            <!-- Page Content -->
            <div class="container-fluid">
                <div class="d-sm-flex align-items-center justify-content-between mb-4">
                    <h1 class="h3 mb-0 text-gray-800">My Loans</h1>
                    <a href="apply_loan.php" class="btn btn-primary btn-sm shadow-sm">
                        <i class="fas fa-file-invoice-dollar fa-sm mr-1"></i> Apply for a Loan
                    </a>
                </div>
                <?php if (isset($_SESSION['loan_success'])): ?>
                    <div class="alert alert-success alert-dismissible fade show">
                        <i class="fas fa-check-circle mr-2"></i><?php echo $_SESSION['loan_success']; unset($_SESSION['loan_success']); ?>
                        <button type="button" class="close" data-dismiss="alert">&times;</button>
                    </div>
                <?php endif; ?>

                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">Loan Records</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="loansTable" class="table table-bordered table-hover" width="100%">
                                <thead class="thead-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Ref No.</th>
                                        <th>Loan Type</th>
                                        <th>Purpose</th>
                                        <th>Amount</th>
                                        <th>Plan</th>
                                        <th>Interest</th>
                                        <th>Penalty</th>
                                        <th>Status</th>
                                        <th>Date Released</th>
                                        <th>Date Applied</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php
                                    $i = 1;
                                    if ($loans->num_rows > 0):
                                        while ($row = $loans->fetch_assoc()):
                                            $s = $statuses[$row['status']] ?? ['label'=>'Unknown','badge'=>'badge-dark'];
                                    ?>
                                    <tr>
                                        <td><?php echo $i++; ?></td>
                                        <td><?php echo htmlspecialchars($row['ref_no']); ?></td>
                                        <td><?php echo htmlspecialchars($row['ltype_name']); ?></td>
                                        <td><?php echo htmlspecialchars($row['purpose']); ?></td>
                                        <td>KES <?php echo number_format($row['amount'], 2); ?></td>
                                        <td><?php echo $row['lplan_month']; ?> mos</td>
                                        <td><?php echo $row['lplan_interest']; ?>%</td>
                                        <td><?php echo $row['lplan_penalty']; ?>%</td>
                                        <td><span class="badge <?php echo $s['badge']; ?>"><?php echo $s['label']; ?></span></td>
                                        <td><?php echo $row['date_released'] ?: '—'; ?></td>
                                        <td><?php echo $row['date_created']; ?></td>
                                    </tr>
                                    <?php endwhile; else: ?>
                                    <tr><td colspan="11" class="text-center text-muted">No loan records found.</td></tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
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
<script src="../js/jquery.dataTables.js"></script>
<script src="../js/dataTables.bootstrap4.js"></script>
<script src="../js/sb-admin-2.js"></script>
<script>
    $(document).ready(function() {
        $('#loansTable').DataTable({ order: [] });
    });
</script>
</body>
</html>
