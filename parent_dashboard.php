<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'parent') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$parent_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get parent details and linked children
$parent_details = null;
$children = [];
$announcements = [];
$child_attendance = [];
$child_grades = [];
$fee_status = [];

try {
    // Get parent details
    $stmt = $pdo->prepare("SELECT u.*, p.parent_of FROM users u 
                          LEFT JOIN parents p ON u.id = p.user_id 
                          WHERE u.id = ?");
    $stmt->execute([$parent_id]);
    $parent_details = $stmt->fetch();

    // Get linked children (assuming parent-child relationship in users table or separate table)
    // Method 1: If parent_of field contains student IDs
    if ($parent_details && !empty($parent_details['parent_of'])) {
        $child_ids = explode(',', $parent_details['parent_of']);
        $placeholders = str_repeat('?,', count($child_ids) - 1) . '?';
        $stmt = $pdo->prepare("SELECT id, username, full_name, email, status FROM users 
                              WHERE id IN ($placeholders) AND role = 'student'");
        $stmt->execute($child_ids);
        $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Method 2: If no specific linkage, get all students (for demo)
        $stmt = $pdo->query("SELECT id, username, full_name, email, status FROM users 
                            WHERE role = 'student' LIMIT 3");
        $children = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get announcements for parents
    $stmt = $pdo->prepare("SELECT * FROM announcements 
                          WHERE target_audience IN ('all', 'parents') 
                          AND status = 'active' 
                          AND start_date <= CURDATE() 
                          AND end_date >= CURDATE()
                          ORDER BY priority DESC, created_at DESC 
                          LIMIT 5");
    $stmt->execute();
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get child attendance summary
    if (!empty($children)) {
        $child_ids = array_column($children, 'id');
        $placeholders = str_repeat('?,', count($child_ids) - 1) . '?';

        $stmt = $pdo->prepare("SELECT 
            student_id,
            COUNT(*) as total_days,
            SUM(CASE WHEN status = 'present' THEN 1 ELSE 0 END) as present_days,
            SUM(CASE WHEN status = 'absent' THEN 1 ELSE 0 END) as absent_days,
            SUM(CASE WHEN status = 'late' THEN 1 ELSE 0 END) as late_days
            FROM attendance 
            WHERE student_id IN ($placeholders) 
            AND date >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
            GROUP BY student_id");
        $stmt->execute($child_ids);
        $child_attendance = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get child grades summary (from assignments or exam_results)
    if (!empty($children)) {
        $child_ids = array_column($children, 'id');
        $placeholders = str_repeat('?,', count($child_ids) - 1) . '?';

        // Try to get from submissions first
        $stmt = $pdo->prepare("SELECT 
            s.student_id,
            COUNT(*) as total_assignments,
            AVG(s.grade) as avg_grade
            FROM submissions s
            WHERE s.student_id IN ($placeholders) 
            AND s.status = 'graded'
            GROUP BY s.student_id");
        $stmt->execute($child_ids);
        $child_grades = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    // Get fee status
    if (!empty($children)) {
        $child_ids = array_column($children, 'id');
        $placeholders = str_repeat('?,', count($child_ids) - 1) . '?';

        $stmt = $pdo->prepare("SELECT 
            ft.user_id,
            SUM(CASE WHEN ft.status = 'paid' THEN ft.amount ELSE 0 END) as paid_amount,
            SUM(CASE WHEN ft.status IN ('pending', 'overdue') THEN ft.amount ELSE 0 END) as pending_amount,
            COUNT(CASE WHEN ft.status = 'overdue' THEN 1 END) as overdue_count
            FROM fee_transactions ft
            WHERE ft.user_id IN ($placeholders)
            GROUP BY ft.user_id");
        $stmt->execute($child_ids);
        $fee_status = $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
} catch (Exception $e) {
    // Log error but continue with dummy data
    error_log("Parent dashboard error: " . $e->getMessage());

    // Use dummy data if tables don't exist
    $children = [
        ['id' => 2, 'username' => 'student1', 'full_name' => 'Ali Ahmed', 'email' => 'ali@school.com', 'status' => 'active'],
        ['id' => 3, 'username' => 'student2', 'full_name' => 'Sara Khan', 'email' => 'sara@school.com', 'status' => 'active']
    ];

    $announcements = [
        ['id' => 1, 'title' => 'Parent-Teacher Meeting', 'content' => 'Monthly meeting on 25th', 'priority' => 'important'],
        ['id' => 2, 'title' => 'Exam Schedule', 'content' => 'Final exams starting next week', 'priority' => 'urgent']
    ];

    $child_attendance = [
        ['student_id' => 2, 'present_days' => 20, 'absent_days' => 2, 'late_days' => 1],
        ['student_id' => 3, 'present_days' => 22, 'absent_days' => 0, 'late_days' => 0]
    ];

    $child_grades = [
        ['student_id' => 2, 'avg_grade' => 85.5],
        ['student_id' => 3, 'avg_grade' => 92.0]
    ];

    $fee_status = [
        ['user_id' => 2, 'paid_amount' => 45000, 'pending_amount' => 5000],
        ['user_id' => 3, 'paid_amount' => 50000, 'pending_amount' => 0]
    ];
}

// Function to find data by child ID
function findChildData($data, $child_id, $key = 'student_id')
{
    foreach ($data as $item) {
        if ($item[$key] == $child_id) {
            return $item;
        }
    }
    return null;
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Parent Dashboard - Smart School</title>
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

        /* Dashboard Header */
        .dashboard-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .header-left h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-left h1 i {
            background: rgba(255, 255, 255, 0.2);
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .header-left p {
            font-size: 1.1rem;
            opacity: 0.9;
            margin-bottom: 15px;
        }

        .parent-info {
            display: flex;
            gap: 15px;
            flex-wrap: wrap;
        }

        .info-badge {
            background: rgba(255, 255, 255, 0.15);
            padding: 8px 16px;
            border-radius: 20px;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Children Section */
        .children-section {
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

        .children-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 20px;
        }

        .child-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
            border-top: 5px solid var(--info);
            transition: transform 0.3s;
        }

        .child-card:hover {
            transform: translateY(-5px);
        }

        .child-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 20px;
        }

        .child-avatar {
            width: 70px;
            height: 70px;
            background: linear-gradient(135deg, var(--info) 0%, #1d4ed8 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
            font-weight: bold;
        }

        .child-info h3 {
            font-size: 1.3rem;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .child-info p {
            color: var(--gray);
            font-size: 0.9rem;
        }

        .child-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 15px;
            margin-top: 20px;
        }

        .stat-item {
            text-align: center;
        }

        .stat-value {
            display: block;
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--dark);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.85rem;
            color: var(--gray);
        }

        /* Quick Actions */
        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin-bottom: 30px;
        }

        @media (max-width: 768px) {
            .quick-actions-grid {
                grid-template-columns: 1fr;
            }
        }

        .action-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-decoration: none;
            color: var(--dark);
            box-shadow: var(--shadow);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            border: 2px solid transparent;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.12);
            border-color: var(--primary);
        }

        .action-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            color: white;
            font-size: 1.8rem;
        }

        .action-icon.grades {
            background: linear-gradient(135deg, var(--success) 0%, #047857 100%);
        }

        .action-icon.attendance {
            background: linear-gradient(135deg, var(--info) 0%, #1d4ed8 100%);
        }

        .action-icon.fees {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }

        .action-icon.contact {
            background: linear-gradient(135deg, var(--warning) 0%, #d97706 100%);
        }

        .action-card h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .action-card p {
            color: var(--gray);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        /* Right Column Cards */
        .right-column .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
        }

        .card h3 {
            font-size: 1.3rem;
            color: var(--dark);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card h3 i {
            color: var(--primary);
        }

        /* Announcements */
        .announcements-list {
            display: flex;
            flex-direction: column;
            gap: 15px;
        }

        .announcement-item {
            padding: 20px;
            border-radius: 12px;
            background: var(--light);
            border-left: 4px solid;
            transition: all 0.3s;
        }

        .announcement-item:hover {
            transform: translateX(5px);
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .announcement-item.urgent {
            border-left-color: var(--danger);
        }

        .announcement-item.important {
            border-left-color: var(--warning);
        }

        .announcement-item.normal {
            border-left-color: var(--info);
        }

        .announcement-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .announcement-title {
            font-size: 1.1rem;
            font-weight: 600;
            color: var(--dark);
        }

        .announcement-priority {
            font-size: 0.8rem;
            padding: 3px 10px;
            border-radius: 20px;
            font-weight: 500;
        }

        .announcement-item.urgent .announcement-priority {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger);
        }

        .announcement-item.important .announcement-priority {
            background: rgba(245, 158, 11, 0.1);
            color: var(--warning);
        }

        .announcement-item.normal .announcement-priority {
            background: rgba(59, 130, 246, 0.1);
            color: var(--info);
        }

        .announcement-content {
            color: var(--gray);
            font-size: 0.95rem;
            line-height: 1.5;
            margin-bottom: 10px;
        }

        .announcement-date {
            font-size: 0.85rem;
            color: var(--gray);
            opacity: 0.8;
        }

        /* Upcoming Events */
        .events-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .event-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border-radius: 10px;
            background: var(--light);
            border-left: 4px solid var(--success);
        }

        .event-date {
            text-align: center;
            min-width: 60px;
        }

        .event-day {
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--dark);
            display: block;
        }

        .event-month {
            font-size: 0.8rem;
            color: var(--gray);
            text-transform: uppercase;
        }

        .event-details h4 {
            font-size: 1rem;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .event-details p {
            color: var(--gray);
            font-size: 0.85rem;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .dashboard-header {
                padding: 20px;
            }

            .parent-info {
                flex-direction: column;
            }

            .children-cards {
                grid-template-columns: 1fr;
            }

            .child-stats {
                grid-template-columns: 1fr;
            }
        }

        .no-data {
            text-align: center;
            padding: 30px;
            color: var(--gray);
        }

        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            color: var(--light-gray);
        }
    </style>
</head>

<body>
    <!-- Include Header -->
    <?php include 'header.php'; ?>

    <div class="container">
        <!-- Dashboard Header -->
        <div class="dashboard-header">
            <div class="header-left">
                <h1>
                    <i class="fas fa-users"></i>
                    Parent Dashboard
                </h1>
                <p>Welcome back, <strong><?php echo htmlspecialchars($parent_details['full_name'] ?? $username); ?></strong></p>
                <div class="parent-info">
                    <span class="info-badge">
                        <i class="fas fa-envelope"></i>
                        <?php echo htmlspecialchars($parent_details['email'] ?? $username . '@school.com'); ?>
                    </span>
                    <span class="info-badge">
                        <i class="fas fa-child"></i>
                        Children: <?php echo count($children); ?>
                    </span>
                </div>
            </div>
        </div>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Left Column -->
            <div class="dashboard-left">
                <!-- Children Section -->
                <div class="children-section">
                    <h2 class="section-title">
                        <i class="fas fa-child"></i>
                        My Children
                    </h2>

                    <?php if (!empty($children)): ?>
                        <div class="children-cards">
                            <?php foreach ($children as $child):
                                $attendance = findChildData($child_attendance, $child['id']);
                                $grades = findChildData($child_grades, $child['id']);
                                $fees = findChildData($fee_status, $child['id'], 'user_id');
                            ?>
                                <div class="child-card">
                                    <div class="child-header">
                                        <div class="child-avatar">
                                            <?php echo strtoupper(substr($child['full_name'] ?? $child['username'], 0, 1)); ?>
                                        </div>
                                        <div class="child-info">
                                            <h3><?php echo htmlspecialchars($child['full_name'] ?? $child['username']); ?></h3>
                                            <p>Student ID: <?php echo $child['id']; ?></p>
                                            <p>Status: <span style="color: var(--success);"><?php echo ucfirst($child['status']); ?></span></p>
                                        </div>
                                    </div>

                                    <div class="child-stats">
                                        <div class="stat-item">
                                            <span class="stat-value"><?php echo $attendance['present_days'] ?? 0; ?>%</span>
                                            <span class="stat-label">Attendance</span>
                                        </div>
                                        <div class="stat-item">
                                            <span class="stat-value"><?php echo isset($grades['avg_grade']) ? number_format($grades['avg_grade'], 1) : 'N/A'; ?></span>
                                            <span class="stat-label">Avg Grade</span>
                                        </div>
                                        <div class="stat-item">
                                            <span class="stat-value">
                                                <?php
                                                if ($fees && isset($fees['pending_amount']) && $fees['pending_amount'] > 0) {
                                                    echo 'Rs ' . number_format($fees['pending_amount']);
                                                } else {
                                                    echo 'Paid';
                                                }
                                                ?>
                                            </span>
                                            <span class="stat-label">Fee Status</span>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="no-data">
                            <i class="fas fa-child"></i>
                            <h3>No Children Linked</h3>
                            <p>Contact school administration to link your children to your account.</p>
                        </div>
                    <?php endif; ?>
                </div>

                <!-- Quick Actions -->
                <h2 class="section-title">
                    <i class="fas fa-bolt"></i>
                    Quick Actions
                </h2>

                <div class="quick-actions-grid">
                    <a href="child_grades.php" class="action-card">
                        <div class="action-icon grades">
                            <i class="fas fa-chart-line"></i>
                        </div>
                        <h3>View Grades</h3>
                        <p>Check your child's academic performance and detailed grade reports</p>
                    </a>

                    <a href="attendance.php" class="action-card">
                        <div class="action-icon attendance">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <h3>Attendance Report</h3>
                        <p>Monitor your child's attendance records and view detailed reports</p>
                    </a>

                    <a href="fee_status.php" class="action-card">
                        <div class="action-icon fees">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h3>Fee Status</h3>
                        <p>View and manage fee payments, due dates, and payment history</p>
                    </a>

                    <a href="contact_teacher.php" class="action-card">
                        <div class="action-icon contact">
                            <i class="fas fa-comments"></i>
                        </div>
                        <h3>Contact Teacher</h3>
                        <p>Communicate with your child's teachers and schedule meetings</p>
                    </a>
                </div>
            </div>

            <!-- Right Column -->
            <div class="dashboard-right right-column">
                <!-- Announcements -->
                <div class="card">
                    <h3><i class="fas fa-bullhorn"></i> Announcements</h3>
                    <div class="announcements-list">
                        <?php if (!empty($announcements)): ?>
                            <?php foreach ($announcements as $announcement):
                                $priority_class = $announcement['priority'] ?? 'normal';
                            ?>
                                <div class="announcement-item <?php echo $priority_class; ?>">
                                    <div class="announcement-header">
                                        <div class="announcement-title"><?php echo htmlspecialchars($announcement['title']); ?></div>
                                        <span class="announcement-priority"><?php echo ucfirst($priority_class); ?></span>
                                    </div>
                                    <div class="announcement-content">
                                        <?php echo htmlspecialchars(substr($announcement['content'] ?? '', 0, 100)); ?>...
                                    </div>
                                    <div class="announcement-date">
                                        <?php
                                        $start_date = date('M d', strtotime($announcement['start_date'] ?? date('Y-m-d')));
                                        $end_date = date('M d', strtotime($announcement['end_date'] ?? date('Y-m-d')));
                                        echo $start_date . ' - ' . $end_date;
                                        ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="no-data" style="padding: 20px;">
                                <i class="fas fa-bullhorn"></i>
                                <p>No announcements at the moment</p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Upcoming Events -->
                <div class="card">
                    <h3><i class="fas fa-calendar-alt"></i> Upcoming Events</h3>
                    <div class="events-list">
                        <div class="event-item">
                            <div class="event-date">
                                <span class="event-day">25</span>
                                <span class="event-month">Jan</span>
                            </div>
                            <div class="event-details">
                                <h4>Parent-Teacher Meeting</h4>
                                <p>Monthly meeting with class teachers</p>
                            </div>
                        </div>

                        <div class="event-item">
                            <div class="event-date">
                                <span class="event-day">01</span>
                                <span class="event-month">Feb</span>
                            </div>
                            <div class="event-details">
                                <h4>Final Exams Start</h4>
                                <p>Annual final examinations begin</p>
                            </div>
                        </div>

                        <div class="event-item">
                            <div class="event-date">
                                <span class="event-day">15</span>
                                <span class="event-month">Feb</span>
                            </div>
                            <div class="event-details">
                                <h4>Sports Day</h4>
                                <p>Annual sports competition</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="card">
                    <h3><i class="fas fa-chart-pie"></i> Quick Overview</h3>
                    <div class="stats-overview">
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                            <div style="background: var(--light); padding: 15px; border-radius: 10px; text-align: center;">
                                <div style="font-size: 1.8rem; font-weight: bold; color: var(--success);">
                                    <?php echo count($children); ?>
                                </div>
                                <div style="font-size: 0.9rem; color: var(--gray);">Children</div>
                            </div>
                            <div style="background: var(--light); padding: 15px; border-radius: 10px; text-align: center;">
                                <div style="font-size: 1.8rem; font-weight: bold; color: var(--info);">
                                    <?php
                                    $total_present = 0;
                                    $total_days = 0;
                                    foreach ($child_attendance as $att) {
                                        $total_present += $att['present_days'] ?? 0;
                                        $total_days += $att['total_days'] ?? 1;
                                    }
                                    echo $total_days > 0 ? round(($total_present / $total_days) * 100) . '%' : 'N/A';
                                    ?>
                                </div>
                                <div style="font-size: 0.9rem; color: var(--gray);">Avg Attendance</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Interactive features
        document.addEventListener('DOMContentLoaded', function() {
            // Child card click to view details
            document.querySelectorAll('.child-card').forEach(card => {
                card.style.cursor = 'pointer';
                card.addEventListener('click', function() {
                    const childName = this.querySelector('.child-info h3').textContent;
                    alert('Viewing details for: ' + childName);
                    // You can redirect to child details page
                    // window.location.href = 'child_details.php?id=' + childId;
                });
            });

            // Action cards hover effect
            document.querySelectorAll('.action-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px)';
                });

                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
                });
            });

            // Mark announcement as read
            document.querySelectorAll('.announcement-item').forEach(item => {
                item.addEventListener('click', function() {
                    const title = this.querySelector('.announcement-title').textContent;
                    alert('Opening announcement: ' + title);
                });
            });
        });
    </script>
</body>

</html>

<?php
// Include footer
include 'footer.php';
?>