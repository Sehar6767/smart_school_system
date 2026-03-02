<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'parent') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

// Get parent details and linked children
$parent_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get parent's contact info and address
$stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$parent_id]);
$parent_info = $stmt->fetch();

// Get parent's children
$stmt = $pdo->prepare("SELECT * FROM students WHERE parent_id = ? ORDER BY student_name");
$stmt->execute([$parent_id]);
$children = $stmt->fetchAll(PDO::FETCH_ASSOC);

// If no children found, create a sample child
if (empty($children)) {
    $sql = "INSERT INTO students (student_name, parent_id, class, section, roll_number, admission_no, dob, gender, address, phone, email) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);

    $student_data = [
        'Student of ' . $username,
        $parent_id,
        '10th Grade',
        'A',
        '2024-001',
        'ADM' . date('Y') . str_pad($parent_id, 4, '0', STR_PAD_LEFT),
        '2010-05-15',
        'Male',
        $parent_info['address'] ?? 'School Address',
        $parent_info['phone'] ?? '03001234567',
        $parent_info['email'] ?? $username . '@school.com'
    ];

    $stmt->execute($student_data);

    header('Location: fee_status.php');
    exit();
}

// Get selected child or default to first child
$selected_child_id = $_GET['child_id'] ?? $children[0]['student_id'];
$selected_child = null;

foreach ($children as $child) {
    if ($child['student_id'] == $selected_child_id) {
        $selected_child = $child;
        break;
    }
}

// Get all fee types available
$stmt = $pdo->query("SELECT * FROM fee_types WHERE status = 'active' ORDER BY fee_type_name");
$fee_types = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get student's current fees
$stmt = $pdo->prepare("
    SELECT f.*, ft.fee_type_name, ft.fee_category, ft.description
    FROM student_fees f
    LEFT JOIN fee_types ft ON f.fee_type_id = ft.fee_type_id
    WHERE f.student_id = ? 
    ORDER BY f.due_date, ft.fee_type_name
");
$stmt->execute([$selected_child_id]);
$current_fees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get student's fee payment history
$stmt = $pdo->prepare("
    SELECT fp.*, ft.fee_type_name, f.fee_amount
    FROM fee_payments fp
    LEFT JOIN student_fees f ON fp.fee_id = f.fee_id
    LEFT JOIN fee_types ft ON f.fee_type_id = ft.fee_type_id
    WHERE f.student_id = ?
    ORDER BY fp.payment_date DESC
    LIMIT 10
");
$stmt->execute([$selected_child_id]);
$payment_history = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get upcoming events with fees
$stmt = $pdo->prepare("
    SELECT ef.*, e.event_name, e.event_date, e.description
    FROM event_fees ef
    LEFT JOIN school_events e ON ef.event_id = e.event_id
    WHERE ef.student_id = ? 
    AND e.event_date >= CURDATE()
    ORDER BY e.event_date
");
$stmt->execute([$selected_child_id]);
$event_fees = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate totals
$total_due = 0;
$total_paid = 0;
$total_upcoming = 0;
$total_fees = 0;
$overdue_amount = 0;

foreach ($current_fees as $fee) {
    if ($fee['status'] == 'unpaid') {
        $total_due += $fee['fee_amount'];
        if (strtotime($fee['due_date']) < time()) {
            $overdue_amount += $fee['fee_amount'];
        }
    } elseif ($fee['status'] == 'paid') {
        $total_paid += $fee['fee_amount'];
    } elseif ($fee['status'] == 'upcoming') {
        $total_upcoming += $fee['fee_amount'];
    }
    $total_fees += $fee['fee_amount'];
}

// Include header
// include 'header.php';
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Fee Management - Smart School</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #4b6cb7;
            --primary-dark: #182848;
            --secondary: #9d4edd;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --radius: 15px;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        body {
            background: linear-gradient(135deg, #f5f7fa 0%, #e4edf5 100%);
            color: var(--dark);
            min-height: 100vh;
        }

        .container {
            max-width: 1600px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 30px 35px;
            border-radius: var(--radius);
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            position: relative;
            overflow: hidden;
        }

        .page-header::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 300px;
            height: 300px;
            background: radial-gradient(circle, rgba(255, 255, 255, 0.1) 1px, transparent 1px);
            background-size: 20px 20px;
            opacity: 0.3;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 20px;
            position: relative;
            z-index: 1;
        }

        .header-left h1 {
            font-size: 2.5rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 20px;
        }

        .header-left h1 i {
            background: rgba(255, 255, 255, 0.2);
            width: 70px;
            height: 70px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
        }

        .header-left p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Children Selector */
        .children-selector {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
            flex-wrap: wrap;
        }

        .child-option {
            background: white;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            padding: 20px;
            cursor: pointer;
            transition: all 0.3s;
            min-width: 200px;
            flex: 1;
        }

        .child-option:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.1);
        }

        .child-option.active {
            border-color: var(--primary);
            background: linear-gradient(135deg, #f0f4ff 0%, #e6eeff 100%);
            box-shadow: 0 5px 15px rgba(75, 108, 183, 0.2);
        }

        .child-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
            font-weight: bold;
            margin-bottom: 15px;
        }

        .child-info h4 {
            font-size: 1.2rem;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .child-info p {
            color: var(--gray);
            font-size: 0.9rem;
            margin-bottom: 3px;
        }

        /* Student Info Section */
        .student-info-section {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        @media (max-width: 1024px) {
            .student-info-section {
                grid-template-columns: 1fr;
            }
        }

        .info-card {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .info-card h3 {
            font-size: 1.3rem;
            color: var(--dark);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }

        .info-card h3 i {
            color: var(--primary);
            background: var(--light);
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .info-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }

        .info-item {
            padding: 15px;
            background: #f8fafc;
            border-radius: 10px;
            border-left: 4px solid var(--primary);
        }

        .info-label {
            display: block;
            color: var(--gray);
            font-size: 0.85rem;
            font-weight: 500;
            margin-bottom: 5px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .info-value {
            display: block;
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
        }

        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px;
            background: #f8fafc;
            border-radius: 10px;
        }

        .contact-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--info) 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.1rem;
        }

        .contact-details h4 {
            font-size: 0.95rem;
            color: var(--dark);
            margin-bottom: 3px;
        }

        .contact-details p {
            font-size: 0.9rem;
            color: var(--gray);
        }

        /* Quick Stats */
        .quick-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            display: flex;
            align-items: center;
            gap: 20px;
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.15);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.1) 0%, transparent 100%);
            border-radius: 0 15px 0 50px;
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            flex-shrink: 0;
        }

        .stat-card.paid .stat-icon {
            background: linear-gradient(135deg, #10b981 0%, #047857 100%);
            color: white;
        }

        .stat-card.due .stat-icon {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }

        .stat-card.overdue .stat-icon {
            background: linear-gradient(135deg, #ef4444 0%, #991b1b 100%);
            color: white;
        }

        .stat-card.upcoming .stat-icon {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
            color: white;
        }

        .stat-content {
            flex: 1;
        }

        .stat-title {
            font-size: 1rem;
            color: var(--gray);
            margin-bottom: 10px;
        }

        .stat-amount {
            font-size: 2rem;
            font-weight: bold;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-trend {
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .stat-trend.positive {
            color: #10b981;
        }

        .stat-trend.warning {
            color: #f59e0b;
        }

        .stat-trend.danger {
            color: #ef4444;
        }

        .stat-trend.info {
            color: #8b5cf6;
        }

        /* Fee Management Section */
        .fee-management {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        @media (max-width: 1200px) {
            .fee-management {
                grid-template-columns: 1fr;
            }
        }

        .fee-section {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid var(--light);
        }

        .section-header h3 {
            font-size: 1.4rem;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-header h3 i {
            color: var(--primary);
        }

        /* Fee Table */
        .fee-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .fee-table th {
            background: #f8fafc;
            padding: 18px;
            text-align: left;
            color: var(--dark);
            font-weight: 600;
            font-size: 0.95rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .fee-table td {
            padding: 18px;
            border-bottom: 1px solid #e2e8f0;
            vertical-align: middle;
        }

        .fee-table tr:hover {
            background: #f8fafc;
        }

        .fee-amount {
            font-weight: bold;
            color: var(--dark);
            font-size: 1.1rem;
        }

        .due-date {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--dark);
        }

        .status-badge {
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .status-paid {
            background: #d1fae5;
            color: #065f46;
        }

        .status-unpaid {
            background: #fef3c7;
            color: #92400e;
        }

        .status-overdue {
            background: #fee2e2;
            color: #991b1b;
        }

        .status-upcoming {
            background: #ede9fe;
            color: #5b21b6;
        }

        .quantity-control {
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .qty-btn {
            width: 35px;
            height: 35px;
            border-radius: 50%;
            border: none;
            background: var(--light);
            color: var(--dark);
            cursor: pointer;
            font-size: 1.2rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s;
        }

        .qty-btn:hover {
            background: var(--primary);
            color: white;
        }

        .quantity {
            font-size: 1.1rem;
            font-weight: bold;
            min-width: 30px;
            text-align: center;
        }

        .fee-description {
            font-size: 0.9rem;
            color: var(--gray);
            margin-top: 5px;
        }

        /* Payment Summary */
        .payment-summary {
            background: linear-gradient(135deg, #1e293b 0%, #334155 100%);
            color: white;
            border-radius: var(--radius);
            padding: 30px;
            position: sticky;
            top: 20px;
        }

        .summary-header {
            text-align: center;
            margin-bottom: 30px;
        }

        .summary-header h3 {
            font-size: 1.4rem;
            margin-bottom: 10px;
        }

        .summary-header p {
            opacity: 0.8;
            font-size: 0.95rem;
        }

        .summary-items {
            margin-bottom: 25px;
        }

        .summary-item {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .summary-item.total {
            border-bottom: none;
            font-size: 1.2rem;
            font-weight: bold;
            margin-top: 10px;
            padding-top: 20px;
            border-top: 2px solid rgba(255, 255, 255, 0.2);
        }

        .item-name {
            font-size: 0.95rem;
            opacity: 0.9;
        }

        .item-value {
            font-weight: 500;
        }

        /* Payment Methods */
        .payment-methods {
            margin: 30px 0;
        }

        .method-title {
            font-size: 1rem;
            margin-bottom: 15px;
            opacity: 0.9;
        }

        .method-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 10px;
            margin-bottom: 20px;
        }

        .method-option {
            background: rgba(255, 255, 255, 0.1);
            border: 2px solid transparent;
            border-radius: 8px;
            padding: 15px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .method-option:hover {
            background: rgba(255, 255, 255, 0.2);
        }

        .method-option.active {
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.15);
        }

        .method-icon {
            font-size: 1.5rem;
            margin-bottom: 8px;
            color: white;
        }

        .method-name {
            font-size: 0.85rem;
            font-weight: 500;
        }

        .pay-now-btn {
            width: 100%;
            padding: 18px;
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 1.1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .pay-now-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(16, 185, 129, 0.3);
        }

        .pay-now-btn:disabled {
            background: #64748b;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }

        .security-note {
            text-align: center;
            font-size: 0.85rem;
            opacity: 0.8;
            margin-top: 15px;
        }

        /* Payment History */
        .payment-history {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 40px;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .history-table th {
            background: #f8fafc;
            padding: 15px;
            text-align: left;
            color: var(--dark);
            font-weight: 600;
            font-size: 0.9rem;
            border-bottom: 2px solid #e2e8f0;
        }

        .history-table td {
            padding: 15px;
            border-bottom: 1px solid #e2e8f0;
        }

        .payment-method-badge {
            padding: 6px 12px;
            background: #e0f2fe;
            color: #0369a1;
            border-radius: 6px;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        /* Event Fees */
        .event-fees-section {
            background: white;
            border-radius: var(--radius);
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .event-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
            margin-top: 20px;
        }

        .event-card {
            background: #f8fafc;
            border-radius: 12px;
            padding: 25px;
            border-left: 4px solid var(--secondary);
            transition: all 0.3s;
        }

        .event-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
        }

        .event-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 15px;
        }

        .event-title h4 {
            font-size: 1.1rem;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .event-date {
            font-size: 0.9rem;
            color: var(--primary);
            font-weight: 500;
        }

        .event-amount {
            font-size: 1.3rem;
            font-weight: bold;
            color: var(--dark);
        }

        .event-description {
            color: var(--gray);
            font-size: 0.9rem;
            margin-top: 10px;
            line-height: 1.5;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            flex-wrap: wrap;
        }

        .action-btn {
            padding: 12px 25px;
            border-radius: 8px;
            border: none;
            font-weight: 500;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-primary {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(75, 108, 183, 0.3);
        }

        .btn-secondary {
            background: white;
            color: var(--dark);
            border: 2px solid var(--light);
        }

        .btn-secondary:hover {
            border-color: var(--primary);
            background: var(--light);
        }

        .btn-success {
            background: linear-gradient(135deg, var(--success) 0%, #059669 100%);
            color: white;
        }

        /* Empty States */
        .empty-state {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray);
        }

        .empty-state i {
            font-size: 3rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-content {
                flex-direction: column;
                text-align: center;
            }

            .children-selector {
                flex-direction: column;
            }

            .fee-table,
            .history-table {
                display: block;
                overflow-x: auto;
            }

            .method-grid {
                grid-template-columns: 1fr;
            }

            .quick-stats {
                grid-template-columns: 1fr;
            }

            .info-grid,
            .contact-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="header-content">
                <div class="header-left">
                    <h1>
                        <i class="fas fa-file-invoice-dollar"></i>
                        Fee Management
                    </h1>
                    <p>Manage and pay your child's school fees securely</p>
                </div>
                <div class="action-buttons">
                    <button class="action-btn btn-primary" onclick="printStatement()">
                        <i class="fas fa-print"></i> Print Statement
                    </button>
                    <button class="action-btn btn-secondary" onclick="window.location.href='check_fee_status.php?student_id=<?php echo $selected_child_id; ?>'">
                        <i class="fas fa-eye"></i> View Complete Status
                    </button>
                    <button class="action-btn btn-success" onclick="downloadReceipt()">
                        <i class="fas fa-download"></i> Download Receipt
                    </button>
                </div>
            </div>
        </div>

        <!-- Children Selector -->
        <div class="children-selector">
            <?php foreach ($children as $child): ?>
                <div class="child-option <?php echo $child['student_id'] == $selected_child_id ? 'active' : ''; ?>"
                    onclick="window.location.href='?child_id=<?php echo $child['student_id']; ?>'">
                    <div class="child-avatar">
                        <?php echo strtoupper(substr($child['student_name'], 0, 1)); ?>
                    </div>
                    <div class="child-info">
                        <h4><?php echo htmlspecialchars($child['student_name']); ?></h4>
                        <p><?php echo htmlspecialchars($child['class']); ?> - <?php echo htmlspecialchars($child['section']); ?></p>
                        <p>Roll No: <?php echo htmlspecialchars($child['roll_number']); ?></p>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Student Information -->
        <div class="student-info-section">
            <!-- Personal Information -->
            <div class="info-card">
                <h3><i class="fas fa-user-graduate"></i> Student Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <span class="info-label">Full Name</span>
                        <span class="info-value"><?php echo htmlspecialchars($selected_child['student_name']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Class & Section</span>
                        <span class="info-value"><?php echo htmlspecialchars($selected_child['class']); ?> - <?php echo htmlspecialchars($selected_child['section']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Roll Number</span>
                        <span class="info-value"><?php echo htmlspecialchars($selected_child['roll_number']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Admission No</span>
                        <span class="info-value"><?php echo htmlspecialchars($selected_child['admission_no']); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Date of Birth</span>
                        <span class="info-value"><?php echo date('d M, Y', strtotime($selected_child['dob'])); ?></span>
                    </div>
                    <div class="info-item">
                        <span class="info-label">Gender</span>
                        <span class="info-value"><?php echo htmlspecialchars($selected_child['gender']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Contact Information -->
            <div class="info-card">
                <h3><i class="fas fa-address-book"></i> Contact Information</h3>
                <div class="contact-grid">
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Address</h4>
                            <p><?php echo htmlspecialchars($selected_child['address']); ?></p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-phone"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Phone Number</h4>
                            <p><?php echo htmlspecialchars($selected_child['phone']); ?></p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Email Address</h4>
                            <p><?php echo htmlspecialchars($selected_child['email']); ?></p>
                        </div>
                    </div>
                    <div class="contact-item">
                        <div class="contact-icon">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="contact-details">
                            <h4>Parent Name</h4>
                            <p><?php echo htmlspecialchars($_SESSION['username']); ?></p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats -->
        <div class="quick-stats">
            <div class="stat-card paid">
                <div class="stat-icon">
                    <i class="fas fa-check-circle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Total Paid</div>
                    <div class="stat-amount">Rs. <?php echo number_format($total_paid, 2); ?></div>
                    <div class="stat-trend positive">
                        <i class="fas fa-arrow-up"></i> All cleared payments
                    </div>
                </div>
            </div>

            <div class="stat-card due">
                <div class="stat-icon">
                    <i class="fas fa-clock"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Current Due</div>
                    <div class="stat-amount">Rs. <?php echo number_format($total_due, 2); ?></div>
                    <div class="stat-trend warning">
                        <i class="fas fa-exclamation-triangle"></i> Pending payments
                    </div>
                </div>
            </div>

            <div class="stat-card overdue">
                <div class="stat-icon">
                    <i class="fas fa-exclamation-circle"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Overdue Amount</div>
                    <div class="stat-amount">Rs. <?php echo number_format($overdue_amount, 2); ?></div>
                    <div class="stat-trend danger">
                        <i class="fas fa-exclamation-triangle"></i> Immediate attention needed
                    </div>
                </div>
            </div>

            <div class="stat-card upcoming">
                <div class="stat-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>
                <div class="stat-content">
                    <div class="stat-title">Upcoming Fees</div>
                    <div class="stat-amount">Rs. <?php echo number_format($total_upcoming, 2); ?></div>
                    <div class="stat-trend info">
                        <i class="fas fa-calendar-check"></i> Future payments
                    </div>
                </div>
            </div>
        </div>

        <!-- Fee Management Section -->
        <div class="fee-management">
            <!-- Current Fees -->
            <div class="fee-section">
                <div class="section-header">
                    <h3><i class="fas fa-list-alt"></i> Current Fee Details</h3>
                    <button class="action-btn btn-primary" onclick="selectAllFees()">
                        <i class="fas fa-check-double"></i> Select All
                    </button>
                </div>

                <?php if (empty($current_fees)): ?>
                    <div class="empty-state">
                        <i class="fas fa-receipt"></i>
                        <h4>No Fees Found</h4>
                        <p>No fee records available for this student</p>
                    </div>
                <?php else: ?>
                    <table class="fee-table">
                        <thead>
                            <tr>
                                <th>Fee Type</th>
                                <th>Amount</th>
                                <th>Due Date</th>
                                <th>Status</th>
                                <th>Quantity</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody id="feeTableBody">
                            <?php foreach ($current_fees as $fee):
                                $isOverdue = strtotime($fee['due_date']) < time() && $fee['status'] == 'unpaid';
                                $statusClass = $isOverdue ? 'overdue' : $fee['status'];
                            ?>
                                <tr data-fee-id="<?php echo $fee['fee_id']; ?>" data-base-amount="<?php echo $fee['fee_amount']; ?>">
                                    <td>
                                        <strong><?php echo htmlspecialchars($fee['fee_type_name']); ?></strong>
                                        <?php if (!empty($fee['description'])): ?>
                                            <div class="fee-description"><?php echo htmlspecialchars($fee['description']); ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td class="fee-amount">Rs. <?php echo number_format($fee['fee_amount'], 2); ?></td>
                                    <td>
                                        <div class="due-date">
                                            <i class="far fa-calendar"></i>
                                            <?php echo date('d M, Y', strtotime($fee['due_date'])); ?>
                                        </div>
                                        <?php if ($isOverdue): ?>
                                            <small class="text-danger">(Overdue)</small>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo $statusClass; ?>">
                                            <?php if ($statusClass == 'paid'): ?>
                                                <i class="fas fa-check-circle"></i> Paid
                                            <?php elseif ($statusClass == 'unpaid'): ?>
                                                <i class="fas fa-clock"></i> Pending
                                            <?php elseif ($statusClass == 'overdue'): ?>
                                                <i class="fas fa-exclamation-triangle"></i> Overdue
                                            <?php else: ?>
                                                <i class="fas fa-calendar-plus"></i> Upcoming
                                            <?php endif; ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($fee['status'] != 'paid'): ?>
                                            <div class="quantity-control">
                                                <button class="qty-btn minus" onclick="updateQuantity(<?php echo $fee['fee_id']; ?>, -1)">
                                                    <i class="fas fa-minus"></i>
                                                </button>
                                                <span class="quantity" id="qty_<?php echo $fee['fee_id']; ?>">1</span>
                                                <button class="qty-btn plus" onclick="updateQuantity(<?php echo $fee['fee_id']; ?>, 1)">
                                                    <i class="fas fa-plus"></i>
                                                </button>
                                            </div>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <strong class="total-amount" id="total_<?php echo $fee['fee_id']; ?>">
                                            Rs. <?php echo number_format($fee['fee_amount'], 2); ?>
                                        </strong>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php endif; ?>
            </div>

            <!-- Payment Summary -->
            <div class="payment-summary">
                <div class="summary-header">
                    <h3><i class="fas fa-shopping-cart"></i> Payment Summary</h3>
                    <p>Review your selected fees</p>
                </div>

                <div class="summary-items">
                    <div class="summary-item">
                        <span class="item-name">Selected Fees</span>
                        <span class="item-value" id="selectedFeesCount">0</span>
                    </div>
                    <div class="summary-item">
                        <span class="item-name">Subtotal</span>
                        <span class="item-value" id="subtotalAmount">Rs. 0.00</span>
                    </div>
                    <div class="summary-item">
                        <span class="item-name">Late Fee</span>
                        <span class="item-value" id="lateFeeAmount">Rs. 0.00</span>
                    </div>
                    <div class="summary-item">
                        <span class="item-name">Processing Fee</span>
                        <span class="item-value" id="processingFee">Rs. 50.00</span>
                    </div>
                    <div class="summary-item total">
                        <span class="item-name">Total Payable</span>
                        <span class="item-value" id="totalPayable">Rs. 0.00</span>
                    </div>
                </div>

                <div class="payment-methods">
                    <div class="method-title">Select Payment Method:</div>
                    <div class="method-grid">
                        <div class="method-option active" data-method="card" onclick="selectPaymentMethod('card')">
                            <div class="method-icon">
                                <i class="fas fa-credit-card"></i>
                            </div>
                            <div class="method-name">Card</div>
                        </div>
                        <div class="method-option" data-method="upi" onclick="selectPaymentMethod('upi')">
                            <div class="method-icon">
                                <i class="fas fa-mobile-alt"></i>
                            </div>
                            <div class="method-name">UPI</div>
                        </div>
                        <div class="method-option" data-method="netbanking" onclick="selectPaymentMethod('netbanking')">
                            <div class="method-icon">
                                <i class="fas fa-university"></i>
                            </div>
                            <div class="method-name">Net Banking</div>
                        </div>
                        <div class="method-option" data-method="jazzcash" onclick="selectPaymentMethod('jazzcash')">
                            <div class="method-icon">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <div class="method-name">JazzCash</div>
                        </div>
                        <div class="method-option" data-method="easypaisa" onclick="selectPaymentMethod('easypaisa')">
                            <div class="method-icon">
                                <i class="fas fa-sim-card"></i>
                            </div>
                            <div class="method-name">EasyPaisa</div>
                        </div>
                        <div class="method-option" data-method="cash" onclick="selectPaymentMethod('cash')">
                            <div class="method-icon">
                                <i class="fas fa-money-bill-wave"></i>
                            </div>
                            <div class="method-name">Cash</div>
                        </div>
                    </div>
                </div>

                <button class="pay-now-btn" id="payNowBtn" disabled onclick="processPayment()">
                    <i class="fas fa-lock"></i> Pay Now Securely
                </button>

                <div class="security-note">
                    <i class="fas fa-shield-alt"></i> 256-bit SSL Secured Payment
                </div>
            </div>
        </div>

        <!-- Payment History -->
        <div class="payment-history">
            <div class="section-header">
                <h3><i class="fas fa-history"></i> Payment History</h3>
                <button class="action-btn btn-secondary" onclick="window.location.href='payment_history.php?student_id=<?php echo $selected_child_id; ?>'">
                    <i class="fas fa-external-link-alt"></i> View All
                </button>
            </div>

            <?php if (empty($payment_history)): ?>
                <div class="empty-state">
                    <i class="fas fa-receipt"></i>
                    <h4>No Payment History</h4>
                    <p>No payment records found for this student</p>
                </div>
            <?php else: ?>
                <table class="history-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Fee Type</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Transaction ID</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payment_history as $payment): ?>
                            <tr>
                                <td><?php echo date('d M, Y', strtotime($payment['payment_date'])); ?></td>
                                <td><?php echo htmlspecialchars($payment['fee_type_name']); ?></td>
                                <td><strong>Rs. <?php echo number_format($payment['fee_amount'], 2); ?></strong></td>
                                <td>
                                    <span class="payment-method-badge">
                                        <i class="fas fa-<?php echo $payment['payment_method'] == 'cash' ? 'money-bill-wave' : 'credit-card'; ?>"></i>
                                        <?php echo ucfirst($payment['payment_method']); ?>
                                    </span>
                                </td>
                                <td><code><?php echo $payment['transaction_id']; ?></code></td>
                                <td>
                                    <span class="status-badge status-paid">
                                        <i class="fas fa-check-circle"></i> Completed
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <!-- Event Fees -->
        <?php if (!empty($event_fees)): ?>
            <div class="event-fees-section">
                <div class="section-header">
                    <h3><i class="fas fa-calendar-star"></i> Event & Activity Fees</h3>
                    <button class="action-btn btn-secondary" onclick="window.location.href='events.php'">
                        <i class="fas fa-external-link-alt"></i> View Events
                    </button>
                </div>

                <div class="event-grid">
                    <?php foreach ($event_fees as $event): ?>
                        <div class="event-card">
                            <div class="event-header">
                                <div class="event-title">
                                    <h4><?php echo htmlspecialchars($event['event_name']); ?></h4>
                                    <div class="event-date">
                                        <i class="far fa-calendar"></i>
                                        <?php echo date('d M, Y', strtotime($event['event_date'])); ?>
                                    </div>
                                </div>
                                <div class="event-amount">
                                    Rs. <?php echo number_format($event['fee_amount'], 2); ?>
                                </div>
                            </div>
                            <?php if (!empty($event['description'])): ?>
                                <div class="event-description">
                                    <?php echo htmlspecialchars($event['description']); ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        let selectedFees = new Map();
        let paymentMethod = 'card';
        const processingFee = 50;

        // Initialize quantities
        document.querySelectorAll('tr[data-fee-id]').forEach(row => {
            const feeId = row.dataset.feeId;
            const status = row.querySelector('.status-badge').className.includes('paid') ? 'paid' : 'unpaid';

            if (status !== 'paid') {
                selectedFees.set(feeId, {
                    quantity: 1,
                    baseAmount: parseFloat(row.dataset.baseAmount),
                    isOverdue: row.querySelector('.status-badge').className.includes('overdue')
                });
            }
        });

        // Update quantity
        function updateQuantity(feeId, change) {
            if (!selectedFees.has(feeId)) return;

            const fee = selectedFees.get(feeId);
            const newQty = fee.quantity + change;

            if (newQty < 0) return;
            if (newQty > 10) {
                alert('Maximum 10 units allowed per fee type');
                return;
            }

            fee.quantity = newQty;
            selectedFees.set(feeId, fee);

            // Update UI
            document.getElementById(`qty_${feeId}`).textContent = newQty;
            const total = fee.baseAmount * newQty;
            document.getElementById(`total_${feeId}`).textContent = `Rs. ${total.toFixed(2)}`;

            updatePaymentSummary();
        }

        // Select payment method
        function selectPaymentMethod(method) {
            paymentMethod = method;

            // Update UI
            document.querySelectorAll('.method-option').forEach(option => {
                option.classList.remove('active');
            });
            document.querySelector(`[data-method="${method}"]`).classList.add('active');

            updatePayButton();
        }

        // Select all fees
        function selectAllFees() {
            selectedFees.forEach((fee, feeId) => {
                fee.quantity = 1;
                selectedFees.set(feeId, fee);

                document.getElementById(`qty_${feeId}`).textContent = 1;
                const total = fee.baseAmount;
                document.getElementById(`total_${feeId}`).textContent = `Rs. ${total.toFixed(2)}`;
            });

            updatePaymentSummary();
        }

        // Update payment summary
        function updatePaymentSummary() {
            let selectedCount = 0;
            let subtotal = 0;
            let lateFee = 0;

            selectedFees.forEach((fee, feeId) => {
                if (fee.quantity > 0) {
                    selectedCount++;
                    const feeTotal = fee.baseAmount * fee.quantity;
                    subtotal += feeTotal;

                    if (fee.isOverdue) {
                        // Add 5% late fee for overdue payments
                        lateFee += feeTotal * 0.05;
                    }
                }
            });

            // Update UI
            document.getElementById('selectedFeesCount').textContent = selectedCount;
            document.getElementById('subtotalAmount').textContent = `Rs. ${subtotal.toFixed(2)}`;
            document.getElementById('lateFeeAmount').textContent = `Rs. ${lateFee.toFixed(2)}`;

            const totalPayable = subtotal + lateFee + processingFee;
            document.getElementById('totalPayable').textContent = `Rs. ${totalPayable.toFixed(2)}`;

            updatePayButton();
        }

        // Update pay button state
        function updatePayButton() {
            const btn = document.getElementById('payNowBtn');
            let selectedCount = 0;

            selectedFees.forEach(fee => {
                if (fee.quantity > 0) selectedCount++;
            });

            btn.disabled = !(selectedCount > 0 && paymentMethod);
            btn.innerHTML = selectedCount > 0 ?
                `<i class="fas fa-lock"></i> Pay Rs. ${document.getElementById('totalPayable').textContent.split('Rs. ')[1]} Now` :
                `<i class="fas fa-lock"></i> Pay Now Securely`;
        }

        // Process payment
        function processPayment() {
            const totalPayable = document.getElementById('totalPayable').textContent;

            if (confirm(`Confirm Payment:\n\nTotal Amount: ${totalPayable}\nPayment Method: ${paymentMethod}\n\nProceed with payment?`)) {
                // Show loading
                const btn = document.getElementById('payNowBtn');
                btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Processing...`;
                btn.disabled = true;

                // Simulate API call
                setTimeout(() => {
                    alert(`Payment Successful!\n\nYour payment of ${totalPayable} has been processed via ${paymentMethod}.\n\nA receipt has been sent to your email.`);
                    window.location.reload();
                }, 3000);
            }
        }

        // Print statement
        function printStatement() {
            window.print();
        }

        // Download receipt
        function downloadReceipt() {
            alert('Receipt download feature would be implemented here.');
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            updatePaymentSummary();
            updatePayButton();
        });
    </script>
</body>

</html>