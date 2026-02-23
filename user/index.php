<?php
    session_start();
    header('location:../index.php');
    exit();
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Borrower Portal – Loan Management System</title>
    <link href="../css/all.css" rel="stylesheet" type="text/css">
    <link href="../css/sb-admin-2.css" rel="stylesheet">
</head>

<body class="bg-gradient-primary">

    <div class="container">
        <div class="row justify-content-center">
            <div class="col-xl-10 col-lg-12 col-md-9">
                <div class="card o-hidden border-0 shadow-lg my-5">
                    <div class="card-body p-0">
                        <div class="row">
                            <div class="col-lg-6 d-none d-lg-block bg-login-image">
                                <img src="../image/back1.jpg" height="100%" width="100%" alt="Loan Management"/>
                            </div>
                            <div class="col-lg-6">
                                <div class="p-5">
                                    <div class="text-center">
                                        <h1 class="h4 text-gray-900 mb-2">Borrower Portal</h1>
                                        <p class="text-muted mb-4">Sign in with your registered Email &amp; Tax ID</p>
                                    </div>

                                    <?php if (isset($_SESSION['borrow_message'])): ?>
                                        <div class="alert alert-danger text-center py-2"><?php echo $_SESSION['borrow_message']; unset($_SESSION['borrow_message']); ?></div>
                                    <?php endif; ?>

                                    <form method="POST" class="user" action="login.php">
                                        <div class="form-group">
                                            <input type="email" class="form-control form-control-user"
                                                name="email" placeholder="Registered Email Address" required>
                                        </div>
                                        <div class="form-group">
                                            <input type="text" class="form-control form-control-user"
                                                name="tax_id" placeholder="Tax ID" required>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-user btn-block" name="login">
                                            Login
                                        </button>
                                    </form>

                                    <hr>
                                    <div class="text-center">
                                        <a class="small" href="#" data-toggle="modal" data-target="#signupModal">
                                            Don't have an account? Register
                                        </a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Sign-Up Modal -->
    <div class="modal fade" id="signupModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content">
                <div class="modal-header bg-gradient-primary">
                    <h5 class="modal-title text-white">Create an Account</h5>
                    <button class="close text-white" type="button" data-dismiss="modal"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body p-4">

                    <?php if (isset($_SESSION['signup_message'])): ?>
                        <?php $type = isset($_SESSION['signup_success']) ? 'success' : 'danger'; ?>
                        <div class="alert alert-<?php echo $type; ?> text-center py-2">
                            <?php echo $_SESSION['signup_message'];
                                  unset($_SESSION['signup_message']);
                                  unset($_SESSION['signup_success']);
                            ?>
                        </div>
                    <?php endif; ?>

                    <form method="POST" action="register.php">
                        <div class="form-group row">
                            <div class="col-sm-6 mb-3 mb-sm-0">
                                <label class="small font-weight-bold">First Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-user" name="firstname" placeholder="First Name" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="small font-weight-bold">Last Name <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-user" name="lastname" placeholder="Last Name" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="small font-weight-bold">Middle Name</label>
                            <input type="text" class="form-control form-control-user" name="middlename" placeholder="Middle Name (optional)">
                        </div>
                        <div class="form-group">
                            <label class="small font-weight-bold">Email Address <span class="text-danger">*</span></label>
                            <input type="email" class="form-control form-control-user" name="email" placeholder="Email Address" required>
                        </div>
                        <div class="form-group row">
                            <div class="col-sm-6 mb-3 mb-sm-0">
                                <label class="small font-weight-bold">Contact No. <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-user" name="contact_no" placeholder="Contact No." required>
                            </div>
                            <div class="col-sm-6">
                                <label class="small font-weight-bold">Tax ID <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-user" name="tax_id" placeholder="Tax ID" required>
                            </div>
                        </div>
                        <div class="form-group">
                            <label class="small font-weight-bold">Address <span class="text-danger">*</span></label>
                            <textarea class="form-control" name="address" rows="2" placeholder="Complete Address" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary btn-user btn-block" name="signup">
                            Register Account
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.bundle.js"></script>
    <?php if (isset($_SESSION['show_signup_modal'])): unset($_SESSION['show_signup_modal']); ?>
    <script>$(document).ready(function(){ $('#signupModal').modal('show'); });</script>
    <?php endif; ?>
</body>

</html>
