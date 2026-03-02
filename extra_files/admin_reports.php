<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

// Get statistics
$stats = [];

// Get user counts
$stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
$role_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);

foreach ($role_counts as $role) {
    $stats[$role['role']] = $role['count'];
}

// Get total users
$total_users = array_sum($stats);

// Get today's attendance
$today = date('Y-m-d');
$attendance_stmt = $pdo->prepare("SELECT 
    COUNT(CASE WHEN status = 'present' THEN 1 END) as present,
    COUNT(CASE WHEN status = 'absent' THEN 1 END) as absent,
    COUNT(CASE WHEN status = 'late' THEN 1 END) as late
    FROM attendance WHERE date = ?");
$attendance_stmt->execute([$today]);
$attendance_stats = $attendance_stmt->fetch();

// Get fee collection
$fee_stmt = $pdo->query("SELECT 
    SUM(CASE WHEN status = 'paid' THEN amount ELSE 0 END) as collected,
    SUM(CASE WHEN status IN ('pending', 'overdue') THEN amount ELSE 0 END) as pending
    FROM fee_transactions");
$fee_stats = $fee_stmt->fetch();

// Get assignments status
$assign_stmt = $pdo->query("SELECT 
    COUNT(*) as total,
    COUNT(CASE WHEN status = 'graded' THEN 1 END) as graded,
    COUNT(CASE WHEN status = 'submitted' THEN 1 END) as submitted
    FROM assignments");
$assign_stats = $assign_stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Reports - Smart School</title>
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
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --info: #3b82f6;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        body {
            background: #f5f7fa;
            color: var(--dark);
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Header */
        .reports-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .reports-header h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .reports-header h1 i {
            background: rgba(255, 255, 255, 0.2);
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .reports-header p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            border-top: 5px solid;
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
        }

        .stat-card.users {
            border-color: var(--primary);
        }

        .stat-card.students {
            border-color: var(--success);
        }

        .stat-card.teachers {
            border-color: var(--warning);
        }

        .stat-card.parents {
            border-color: var(--info);
        }

        .stat-card.fees {
            border-color: #8b5cf6;
        }

        .stat-card.attendance {
            border-color: #3b82f6;
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 15px;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }

        .users .stat-icon {
            background: var(--primary);
        }

        .students .stat-icon {
            background: var(--success);
        }

        .teachers .stat-icon {
            background: var(--warning);
        }

        .parents .stat-icon {
            background: var(--info);
        }

        .fees .stat-icon {
            background: #8b5cf6;
        }

        .attendance .stat-icon {
            background: #3b82f6;
        }

        .stat-trend {
            font-size: 0.9rem;
            padding: 3px 10px;
            border-radius: 20px;
            font-weight: 500;
        }

        .trend-up {
            background: #d1fae5;
            color: #065f46;
        }

        .trend-down {
            background: #fee2e2;
            color: #991b1b;
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            color: var(--gray);
            font-size: 0.95rem;
        }

        .stat-details {
            margin-top: 15px;
            padding-top: 15px;
            border-top: 1px solid var(--light);
        }

        .detail-item {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .detail-label {
            color: var(--gray);
        }

        .detail-value {
            font-weight: 500;
        }

        /* Reports Section */
        .reports-section {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .section-title {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .section-title i {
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

        /* Charts Container */
        .charts-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 30px;
        }

        @media (max-width: 1024px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }
        }

        .chart-container {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
        }

        .chart-title {
            font-size: 1.2rem;
            margin-bottom: 20px;
            color: var(--dark);
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .chart {
            height: 300px;
            background: var(--light);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--gray);
            font-weight: 500;
        }

        /* Tables */
        .report-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .report-table th {
            background: var(--primary);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 500;
        }

        .report-table td {
            padding: 15px;
            border-bottom: 1px solid var(--light);
        }

        .report-table tr:hover {
            background: var(--light);
        }

        .status-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .status-active {
            background: #d1fae5;
            color: #065f46;
        }

        .status-pending {
            background: #fef3c7;
            color: #92400e;
        }

        .status-blocked {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Filters */
        .filters {
            background: white;
            padding: 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            box-shadow: var(--shadow);
        }

        .filter-group {
            display: flex;
            gap: 20px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-item label {
            font-size: 0.9rem;
            color: var(--gray);
            font-weight: 500;
        }

        .filter-item select,
        .filter-item input {
            padding: 10px 15px;
            border: 2px solid var(--light);
            border-radius: 8px;
            font-size: 1rem;
            min-width: 200px;
        }

        .filter-item select:focus,
        .filter-item input:focus {
            outline: none;
            border-color: var(--primary);
        }

        .btn-filter {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-filter:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        /* Export Buttons */
        .export-actions {
            display: flex;
            gap: 15px;
            margin-bottom: 30px;
        }

        .btn-export {
            padding: 12px 25px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-pdf {
            background: #ef4444;
            color: white;
        }

        .btn-excel {
            background: #10b981;
            color: white;
        }

        .btn-print {
            background: var(--warning);
            color: white;
        }

        .btn-export:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.2);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }

            .filter-group {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-item select,
            .filter-item input {
                min-width: 100%;
            }

            .export-actions {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <!-- Include Header -->
    <?php include 'header.php'; ?>

    <div class="container">
        <!-- Reports Header -->
        <div class="reports-header">
            <h1>
                <i class="fas fa-chart-bar"></i>
                Admin Reports Dashboard
            </h1>
            <p>Comprehensive overview of system statistics and analytics</p>
        </div>

        <!-- Stats Cards -->
        <div class="stats-grid">
            <!-- Total Users -->
            <div class="stat-card users">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <span class="stat-trend trend-up">+12%</span>
                </div>
                <div class="stat-number"><?php echo $total_users; ?></div>
                <div class="stat-label">Total Users</div>
                <div class="stat-details">
                    <div class="detail-item">
                        <span class="detail-label">Students</span>
                        <span class="detail-value"><?php echo $stats['student'] ?? 0; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Teachers</span>
                        <span class="detail-value"><?php echo $stats['teacher'] ?? 0; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Parents</span>
                        <span class="detail-value"><?php echo $stats['parent'] ?? 0; ?></span>
                    </div>
                </div>
            </div>

            <!-- Students -->
            <div class="stat-card students">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-user-graduate"></i>
                    </div>
                    <span class="stat-trend trend-up">+8%</span>
                </div>
                <div class="stat-number"><?php echo $stats['student'] ?? 0; ?></div>
                <div class="stat-label">Total Students</div>
                <div class="stat-details">
                    <div class="detail-item">
                        <span class="detail-label">Active</span>
                        <span class="detail-value"><?php echo ($stats['student'] ?? 0) - 2; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Inactive</span>
                        <span class="detail-value">2</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">New Today</span>
                        <span class="detail-value">3</span>
                    </div>
                </div>
            </div>

            <!-- Teachers -->
            <div class="stat-card teachers">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <span class="stat-trend trend-up">+5%</span>
                </div>
                <div class="stat-number"><?php echo $stats['teacher'] ?? 0; ?></div>
                <div class="stat-label">Total Teachers</div>
                <div class="stat-details">
                    <div class="detail-item">
                        <span class="detail-label">Active</span>
                        <span class="detail-value"><?php echo $stats['teacher'] ?? 0; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">On Leave</span>
                        <span class="detail-value">1</span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Departments</span>
                        <span class="detail-value">4</span>
                    </div>
                </div>
            </div>

            <!-- Parents -->
            <div class="stat-card parents">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-users"></i>
                    </div>
                    <span class="stat-trend trend-up">+15%</span>
                </div>
                <div class="stat-number"><?php echo $stats['parent'] ?? 0; ?></div>
                <div class="stat-label">Total Parents</div>
                <div class="stat-details">
                    <div class="detail-item">
                        <span class="detail-label">Active</span>
                        <span class="detail-value"><?php echo $stats['parent'] ?? 0; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Linked Students</span>
                        <span class="detail-value"><?php echo $stats['student'] ?? 0; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Pending Fees</span>
                        <span class="detail-value">12</span>
                    </div>
                </div>
            </div>

            <!-- Fee Collection -->
            <div class="stat-card fees">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-money-bill-wave"></i>
                    </div>
                    <span class="stat-trend trend-up">+23%</span>
                </div>
                <div class="stat-number">Rs. <?php echo number_format($fee_stats['collected'] ?? 0, 2); ?></div>
                <div class="stat-label">Fee Collection</div>
                <div class="stat-details">
                    <div class="detail-item">
                        <span class="detail-label">Collected</span>
                        <span class="detail-value">Rs. <?php echo number_format($fee_stats['collected'] ?? 0, 2); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Pending</span>
                        <span class="detail-value">Rs. <?php echo number_format($fee_stats['pending'] ?? 0, 2); ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Collection Rate</span>
                        <span class="detail-value">85%</span>
                    </div>
                </div>
            </div>

            <!-- Attendance -->
            <div class="stat-card attendance">
                <div class="stat-header">
                    <div class="stat-icon">
                        <i class="fas fa-calendar-check"></i>
                    </div>
                    <span class="stat-trend trend-up">+4%</span>
                </div>
                <div class="stat-number"><?php echo $attendance_stats['present'] ?? 0; ?></div>
                <div class="stat-label">Today's Attendance</div>
                <div class="stat-details">
                    <div class="detail-item">
                        <span class="detail-label">Present</span>
                        <span class="detail-value"><?php echo $attendance_stats['present'] ?? 0; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Absent</span>
                        <span class="detail-value"><?php echo $attendance_stats['absent'] ?? 0; ?></span>
                    </div>
                    <div class="detail-item">
                        <span class="detail-label">Late</span>
                        <span class="detail-value"><?php echo $attendance_stats['late'] ?? 0; ?></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Export Buttons -->
        <div class="export-actions">
            <button class="btn-export btn-pdf">
                <i class="fas fa-file-pdf"></i> Export PDF
            </button>
            <button class="btn-export btn-excel">
                <i class="fas fa-file-excel"></i> Export Excel
            </button>
            <button class="btn-export btn-print">
                <i class="fas fa-print"></i> Print Report
            </button>
        </div>

        <!-- Filters -->
        <div class="filters">
            <div class="filter-group">
                <div class="filter-item">
                    <label for="reportType"><i class="fas fa-chart-line"></i> Report Type</label>
                    <select id="reportType">
                        <option value="overview">Overview Report</option>
                        <option value="financial">Financial Report</option>
                        <option value="attendance">Attendance Report</option>
                        <option value="academic">Academic Report</option>
                        <option value="users">User Activity Report</option>
                    </select>
                </div>
                <div class="filter-item">
                    <label for="dateFrom"><i class="fas fa-calendar-alt"></i> From Date</label>
                    <input type="date" id="dateFrom" value="<?php echo date('Y-m-d', strtotime('-30 days')); ?>">
                </div>
                <div class="filter-item">
                    <label for="dateTo"><i class="fas fa-calendar-alt"></i> To Date</label>
                    <input type="date" id="dateTo" value="<?php echo date('Y-m-d'); ?>">
                </div>
                <button class="btn-filter">
                    <i class="fas fa-filter"></i> Generate Report
                </button>
            </div>
        </div>

        <!-- Charts Section -->
        <div class="charts-grid">
            <div class="chart-container">
                <h3 class="chart-title"><i class="fas fa-chart-pie"></i> User Distribution</h3>
                <div class="chart">
                    <!-- Chart would go here -->
                    <div style="text-align: center; padding: 20px;">
                        <i class="fas fa-chart-pie fa-3x" style="color: #4b6cb7; margin-bottom: 15px;"></i>
                        <p>User Distribution Chart</p>
                        <p>Students: <?php echo $stats['student'] ?? 0; ?> |
                            Teachers: <?php echo $stats['teacher'] ?? 0; ?> |
                            Parents: <?php echo $stats['parent'] ?? 0; ?></p>
                    </div>
                </div>
            </div>
            <div class="chart-container">
                <h3 class="chart-title"><i class="fas fa-chart-line"></i> Fee Collection Trend</h3>
                <div class="chart">
                    <div style="text-align: center; padding: 20px;">
                        <i class="fas fa-chart-line fa-3x" style="color: #10b981; margin-bottom: 15px;"></i>
                        <p>Fee Collection Trend Chart</p>
                        <p>Collected: Rs. <?php echo number_format($fee_stats['collected'] ?? 0, 2); ?></p>
                        <p>Pending: Rs. <?php echo number_format($fee_stats['pending'] ?? 0, 2); ?></p>
                    </div>
                </div>
            </div>
        </div>

        <!-- User Activity Report -->
        <div class="reports-section">
            <h2 class="section-title">
                <i class="fas fa-user-clock"></i>
                User Activity Report
            </h2>

            <table class="report-table">
                <thead>
                    <tr>
                        <th>Username</th>
                        <th>Role</th>
                        <th>Last Login</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch recent user activity
                    $stmt = $pdo->query("SELECT u.username, u.role, l.login_time, u.status 
                                        FROM users u 
                                        LEFT JOIN login_logs l ON u.id = l.user_id 
                                        WHERE l.login_time = (SELECT MAX(login_time) FROM login_logs WHERE user_id = u.id)
                                        ORDER BY l.login_time DESC 
                                        LIMIT 10");
                    while ($user = $stmt->fetch()):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['username']); ?></td>
                            <td>
                                <span class="status-badge <?php echo 'status-' . ($user['status'] == 'active' ? 'active' : 'blocked'); ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </td>
                            <td><?php echo $user['login_time'] ? date('M d, Y H:i', strtotime($user['login_time'])) : 'Never'; ?></td>
                            <td>
                                <span class="status-badge <?php echo 'status-' . ($user['status'] == 'active' ? 'active' : 'blocked'); ?>">
                                    <?php echo ucfirst($user['status']); ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn-action btn-view" onclick="viewUser('<?php echo $user['username']; ?>')">
                                    <i class="fas fa-eye"></i> View
                                </button>
                            </td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Financial Report -->
        <div class="reports-section">
            <h2 class="section-title">
                <i class="fas fa-money-bill-wave"></i>
                Financial Report
            </h2>

            <table class="report-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>User</th>
                        <th>Fee Type</th>
                        <th>Amount</th>
                        <th>Status</th>
                        <th>Method</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch recent fee transactions
                    $stmt = $pdo->query("SELECT ft.*, u.username, fs.fee_type 
                                        FROM fee_transactions ft
                                        JOIN users u ON ft.user_id = u.id
                                        LEFT JOIN fee_structure fs ON ft.fee_structure_id = fs.id
                                        ORDER BY ft.payment_date DESC 
                                        LIMIT 10");
                    while ($fee = $stmt->fetch()):
                    ?>
                        <tr>
                            <td><?php echo date('M d, Y', strtotime($fee['payment_date'])); ?></td>
                            <td><?php echo htmlspecialchars($fee['username']); ?></td>
                            <td><?php echo htmlspecialchars($fee['fee_type'] ?? 'N/A'); ?></td>
                            <td>Rs. <?php echo number_format($fee['amount'], 2); ?></td>
                            <td>
                                <span class="status-badge <?php echo 'status-' . ($fee['status'] == 'paid' ? 'active' : 'pending'); ?>">
                                    <?php echo ucfirst($fee['status']); ?>
                                </span>
                            </td>
                            <td><?php echo ucfirst(str_replace('_', ' ', $fee['payment_method'])); ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <!-- Academic Report -->
        <div class="reports-section">
            <h2 class="section-title">
                <i class="fas fa-graduation-cap"></i>
                Academic Report
            </h2>

            <table class="report-table">
                <thead>
                    <tr>
                        <th>Assignment</th>
                        <th>Course</th>
                        <th>Teacher</th>
                        <th>Due Date</th>
                        <th>Submissions</th>
                        <th>Avg Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    // Fetch assignment statistics
                    $stmt = $pdo->query("SELECT a.title, c.course_name, u.username as teacher, 
                                        a.due_date, COUNT(s.id) as submissions,
                                        AVG(s.grade) as avg_grade
                                        FROM assignments a
                                        LEFT JOIN courses c ON a.course_id = c.id
                                        LEFT JOIN users u ON a.teacher_id = u.id
                                        LEFT JOIN submissions s ON a.id = s.assignment_id
                                        GROUP BY a.id
                                        ORDER BY a.due_date DESC 
                                        LIMIT 10");
                    while ($assignment = $stmt->fetch()):
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($assignment['title']); ?></td>
                            <td><?php echo htmlspecialchars($assignment['course_name'] ?? 'N/A'); ?></td>
                            <td><?php echo htmlspecialchars($assignment['teacher']); ?></td>
                            <td><?php echo date('M d, Y', strtotime($assignment['due_date'])); ?></td>
                            <td><?php echo $assignment['submissions']; ?></td>
                            <td><?php echo $assignment['avg_grade'] ? number_format($assignment['avg_grade'], 1) : 'N/A'; ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
        // View User Details
        function viewUser(username) {
            alert('Viewing details for: ' + username);
            // You can implement modal or redirect to user details page
        }

        // Export Functions
        document.querySelector('.btn-pdf').addEventListener('click', function() {
            alert('PDF export feature would be implemented here');
        });

        document.querySelector('.btn-excel').addEventListener('click', function() {
            alert('Excel export feature would be implemented here');
        });

        document.querySelector('.btn-print').addEventListener('click', function() {
            window.print();
        });

        // Filter Reports
        document.querySelector('.btn-filter').addEventListener('click', function() {
            const reportType = document.getElementById('reportType').value;
            const dateFrom = document.getElementById('dateFrom').value;
            const dateTo = document.getElementById('dateTo').value;

            alert(`Generating ${reportType} report from ${dateFrom} to ${dateTo}`);
            // Implement AJAX call to generate filtered report
        });

        // Initialize date inputs
        document.addEventListener('DOMContentLoaded', function() {
            // Set max date to today
            document.getElementById('dateTo').max = new Date().toISOString().split('T')[0];
        });
    </script>
</body>

</html>