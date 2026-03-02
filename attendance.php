<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'parent') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$parent_id = $_SESSION['user_id'];
$child_id = isset($_GET['child_id']) ? intval($_GET['child_id']) : null;
$month = isset($_GET['month']) ? $_GET['month'] : date('Y-m');

// Similar structure as child_grades.php
// Fetch attendance data from database
?>
<!DOCTYPE html>
<html>

<head>
    <title>Attendance - Smart School</title>
    <!-- Similar CSS as child_grades.php -->
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <h1>Attendance Report</h1>
        <!-- Attendance calendar and statistics -->
    </div>
</body>

</html>