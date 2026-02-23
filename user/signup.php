<?php date_default_timezone_set("Etc/GMT+8"); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Sign Up – Loan Management System</title>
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
                            <div class="col-lg-5 d-none d-lg-block">
                                <img src="../image/back1.jpg" height="100%" width="100%" alt="Loan Management"/>
                            </div>
                            <div class="col-lg-7">
                                <div class="p-5">
                                    <div class="text-center">
                                        <h1 class="h4 text-gray-900 mb-2">Create an Account</h1>
                                        <p class="text-muted mb-4">Register as a borrower to view your loans</p>
                                    </div>

                                    <?php
                                        session_start();
                                        if (isset($_SESSION['signup_message'])) {
                                            $type = isset($_SESSION['signup_success']) ? 'success' : 'danger';
                                            echo "<div class='alert alert-{$type} text-center py-2'>" . $_SESSION['signup_message'] . "</div>";
                                            unset($_SESSION['signup_message']);
                                            unset($_SESSION['signup_success']);
                                        }
                                    ?>

                                    <form method="POST" class="user" action="register.php">
                                        <div class="form-group row">
                                            <div class="col-sm-6 mb-3 mb-sm-0">
                                                <input type="text" class="form-control form-control-user"
                                                    name="firstname" placeholder="First Name" required>
                                            </div>
                                            <div class="col-sm-6">
                                                <input type="text" class="form-control form-control-user"
                                                    name="lastname" placeholder="Last Name" required>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <input type="text" class="form-control form-control-user"
                                                name="middlename" placeholder="Middle Name (optional)">
                                        </div>
                                        <div class="form-group">
                                            <input type="email" class="form-control form-control-user"
                                                name="email" placeholder="Email Address" required>
                                        </div>
                                        <div class="form-group row">
                                            <div class="col-sm-6 mb-3 mb-sm-0">
                                                <input type="text" class="form-control form-control-user"
                                                    name="contact_no" placeholder="Contact No." required>
                                            </div>
                                            <div class="col-sm-6">
                                                <input type="text" class="form-control form-control-user"
                                                    name="tax_id" placeholder="Tax ID" required>
                                            </div>
                                        </div>
                                        <div class="form-group">
                                            <textarea class="form-control" name="address" rows="2"
                                                placeholder="Complete Address" required></textarea>
                                        </div>
                                        <button type="submit" class="btn btn-primary btn-user btn-block" name="signup">
                                            Register Account
                                        </button>
                                    </form>

                                    <hr>
                                    <div class="text-center">
                                        <a class="small" href="index.php">Already have an account? Login</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="../js/jquery.js"></script>
    <script src="../js/bootstrap.bundle.js"></script>
</body>

</html>
