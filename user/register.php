<?php
    session_start();
    require_once '../config.php';

    if (isset($_POST['signup'])) {
        $firstname  = trim($_POST['firstname']);
        $middlename = trim($_POST['middlename']);
        $lastname   = trim($_POST['lastname']);
        $email      = trim($_POST['email']);
        $contact_no = trim($_POST['contact_no']);
        $tax_id     = trim($_POST['tax_id']);
        $address    = trim($_POST['address']);

        $conn = new mysqli(db_host, db_user, db_pass, db_name);

        if ($conn->connect_error) {
            $_SESSION['signup_message'] = "Database connection failed.";
            header('location:../index.php');
            exit();
        }

        // Check for duplicate email or tax_id
        $check = $conn->prepare("SELECT `borrower_id` FROM `borrower` WHERE `email` = ? OR `tax_id` = ?");
        $check->bind_param("ss", $email, $tax_id);
        $check->execute();
        $check->store_result();

        if ($check->num_rows > 0) {
            $_SESSION['signup_message'] = "An account with that Email or Tax ID already exists.";
            $_SESSION['show_signup_modal'] = true;
            $check->close();
            $conn->close();
            header('location:../index.php');
            exit();
        }
        $check->close();

        // Insert new borrower
        $stmt = $conn->prepare("INSERT INTO `borrower` (`firstname`, `middlename`, `lastname`, `contact_no`, `address`, `email`, `tax_id`) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssss", $firstname, $middlename, $lastname, $contact_no, $address, $email, $tax_id);

        if ($stmt->execute()) {
            $stmt->close();
            $conn->close();
            $_SESSION['signup_message'] = "Registration successful! You can now log in.";
            $_SESSION['signup_success'] = true;
            header('location:../index.php');
            exit();
        } else {
            $_SESSION['signup_message'] = "Registration failed. Please try again.";
            $_SESSION['show_signup_modal'] = true;
            $stmt->close();
            $conn->close();
            header('location:../index.php');
            exit();
        }
    } else {
        header('location:../index.php');
        exit();
    }
?>
