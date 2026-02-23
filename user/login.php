<?php
    session_start();
    require_once '../config.php';

    if (isset($_POST['login'])) {
        $email   = trim($_POST['email']);
        $tax_id  = trim($_POST['tax_id']);

        $conn = new mysqli(db_host, db_user, db_pass, db_name);

        if ($conn->connect_error) {
            $_SESSION['borrow_message'] = "Database connection failed.";
            header('location:../index.php');
            exit();
        }

        $stmt = $conn->prepare("SELECT * FROM `borrower` WHERE `email` = ? AND `tax_id` = ?");
        $stmt->bind_param("ss", $email, $tax_id);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $borrower = $result->fetch_assoc();
            $_SESSION['borrower_id']        = $borrower['borrower_id'];
            $_SESSION['borrower_firstname'] = $borrower['firstname'];
            $_SESSION['borrower_lastname']  = $borrower['lastname'];
            unset($_SESSION['borrow_message']);
            $stmt->close();
            $conn->close();
            echo "<script>alert('Login Successful'); window.location='home.php';</script>";
        } else {
            $_SESSION['borrow_message'] = "Invalid Email or Tax ID. Please try again.";
            $stmt->close();
            $conn->close();
            echo "<script>window.location='../index.php';</script>";
        }
    } else {
        header('location:../index.php');
        exit();
    }
?>
