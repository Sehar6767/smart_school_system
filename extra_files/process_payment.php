<?php
session_start();
require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $payment_method = $_POST['payment_method'];
    $fee_ids = $_POST['fee_ids'];
    $student_id = $_POST['student_id'];

    // Mark fees as paid
    $placeholders = implode(',', array_fill(0, count($fee_ids), '?'));
    $sql = "UPDATE fees SET 
            status = 'paid', 
            payment_method = ?,
            payment_date = CURDATE()
            WHERE fee_id IN ($placeholders) AND student_id = ?";

    $params = array_merge([$payment_method], $fee_ids, [$student_id]);
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    // Redirect back with success message
    $_SESSION['message'] = "Payment successful! Fees marked as paid.";
    header('Location: fee_status.php');
    exit();
}
