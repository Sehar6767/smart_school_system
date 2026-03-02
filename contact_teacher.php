<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'parent') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

// Fetch teacher contacts, send messages
?>
<!DOCTYPE html>
<html>

<head>
    <title>Contact Teacher - Smart School</title>
    <!-- Similar CSS -->
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <h1>Contact Teachers</h1>
        <!-- Teacher list, message form, meeting scheduler -->
    </div>
</body>

</html>