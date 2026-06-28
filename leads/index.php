<?php
include 'config/constants.php';

// Redirect to dashboard if already logged in
if (isLoggedIn()) {
    header("Location: dashboard.php");
    exit;
}

// Redirect to login page
header("Location: auth/login.php");
exit;
?>