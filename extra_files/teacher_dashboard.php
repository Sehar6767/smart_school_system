<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$teacher_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get teacher details
try {
    $stmt = $pdo->prepare("SELECT t.*, u.email, u.full_name 
                          FROM teachers t 
                          JOIN users u ON t.user_id = u.id 
                          WHERE t.user_id = ?");
    $stmt->execute([$teacher_id]);
    $teacher = $stmt->fetch();
} catch (Exception $e) {
    $teacher = null;
}

// Get statistics (static for now)
$classes_count = 5;
$students_count = 42;
$pending_grading = 8;
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Teacher Dashboard - Smart School</title>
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
            --secondary: #f59e0b;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --light-gray: #e2e8f0;
        }

        body {
            background: #f5f7fa;
            min-height: 100vh;
            color: var(--dark);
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
            box-shadow: 0 10px 30px rgba(75, 108, 183, 0.2);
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

        .teacher-info {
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

        /* Teaching Portal Card */
        .teaching-portal-card {
            background: white;
            padding: 40px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            border-top: 5px solid var(--primary);
        }

        .portal-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 25px;
        }

        .portal-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.8rem;
        }

        .portal-header h2 {
            font-size: 1.8rem;
            color: var(--dark);
        }

        .portal-content p {
            color: var(--gray);
            font-size: 1.1rem;
            line-height: 1.6;
            margin-bottom: 30px;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 20px;
            margin-top: 30px;
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }

        .stat-card {
            background: var(--light);
            padding: 25px;
            border-radius: 12px;
            text-align: center;
            transition: transform 0.3s;
            border: 2px solid transparent;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            border-color: var(--primary);
        }

        .stat-number {
            font-size: 2.5rem;
            font-weight: bold;
            color: var(--primary);
            display: block;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.95rem;
            color: var(--gray);
        }

        /* Quick Actions */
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

        .quick-actions-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
        }

        @media (max-width: 768px) {
            .quick-actions-grid {
                grid-template-columns: 1fr;
            }
        }

        .quick-action-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-decoration: none;
            color: var(--dark);
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            border: 2px solid transparent;
        }

        .quick-action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.12);
            border-color: var(--primary);
        }

        .action-icon {
            width: 70px;
            height: 70px;
            border-radius: 15px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 20px;
            color: white;
            font-size: 1.8rem;
        }

        .action-icon.student {
            background: linear-gradient(135deg, #10b981 0%, #047857 100%);
        }

        .action-icon.assignment {
            background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%);
        }

        .action-icon.grade {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
        }

        .action-icon.attendance {
            background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
        }

        .quick-action-card h3 {
            font-size: 1.2rem;
            margin-bottom: 10px;
            color: var(--dark);
        }

        .quick-action-card p {
            color: var(--gray);
            font-size: 0.9rem;
            line-height: 1.5;
        }

        /* Right Column Cards */
        .right-column .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: 0 5px 20px rgba(0, 0, 0, 0.08);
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

        /* Today's Classes */
        .class-item {
            display: flex;
            align-items: center;
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 15px;
            background: var(--light);
            border-left: 4px solid var(--primary);
            transition: all 0.3s;
        }

        .class-item:hover {
            transform: translateX(5px);
            background: white;
            box-shadow: 0 5px 15px rgba(0, 0, 0, 0.1);
        }

        .class-time {
            min-width: 100px;
            text-align: center;
            padding-right: 20px;
            border-right: 2px solid var(--light-gray);
        }

        .class-time .time {
            font-size: 1.2rem;
            font-weight: bold;
            color: var(--dark);
            display: block;
        }

        .class-time .duration {
            font-size: 0.8rem;
            color: var(--gray);
        }

        .class-details {
            flex: 1;
            padding-left: 20px;
        }

        .class-details h4 {
            font-size: 1.1rem;
            margin-bottom: 5px;
            color: var(--dark);
        }

        .class-details .subject {
            color: var(--primary);
            font-weight: 500;
            font-size: 0.95rem;
            margin-bottom: 5px;
        }

        .class-meta {
            display: flex;
            gap: 15px;
            margin-top: 8px;
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 5px;
            font-size: 0.85rem;
            color: var(--gray);
        }

        .meta-item i {
            font-size: 0.9rem;
        }

        .class-actions {
            display: flex;
            gap: 10px;
        }

        .btn-action {
            padding: 8px 15px;
            border-radius: 8px;
            border: none;
            font-weight: 500;
            cursor: pointer;
            font-size: 0.9rem;
            display: flex;
            align-items: center;
            gap: 5px;
            transition: all 0.3s;
        }

        .btn-start {
            background: var(--primary);
            color: white;
        }

        .btn-start:hover {
            background: var(--primary-dark);
        }

        .btn-remind {
            background: var(--light);
            color: var(--dark);
            border: 1px solid var(--light-gray);
        }

        .btn-remind:hover {
            background: var(--light-gray);
        }

        /* Tasks List */
        .tasks-list {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }

        .task-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 15px;
            border-radius: 10px;
            background: var(--light);
            border-left: 4px solid;
            transition: all 0.3s;
        }

        .task-item:hover {
            transform: translateX(5px);
            background: white;
            box-shadow: 0 3px 10px rgba(0, 0, 0, 0.1);
        }

        .task-item.urgent {
            border-left-color: #ef4444;
        }

        .task-item.warning {
            border-left-color: #f59e0b;
        }

        .task-item.normal {
            border-left-color: #3b82f6;
        }

        .task-icon {
            font-size: 1.3rem;
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .task-item.urgent .task-icon {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .task-item.warning .task-icon {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .task-item.normal .task-icon {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        .task-content {
            flex: 1;
        }

        .task-content h4 {
            font-size: 1rem;
            margin-bottom: 3px;
            color: var(--dark);
        }

        .task-content p {
            color: var(--gray);
            font-size: 0.85rem;
            margin: 0;
        }

        .task-due {
            font-size: 0.8rem;
            padding: 3px 10px;
            border-radius: 12px;
            font-weight: 500;
        }

        .task-item.urgent .task-due {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .task-item.warning .task-due {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .task-item.normal .task-due {
            background: rgba(59, 130, 246, 0.1);
            color: #3b82f6;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .dashboard-header {
                padding: 20px;
            }

            .teacher-info {
                flex-direction: column;
            }

            .class-item {
                flex-direction: column;
                text-align: center;
            }

            .class-time {
                border-right: none;
                border-bottom: 2px solid var(--light-gray);
                padding-right: 0;
                padding-bottom: 15px;
                margin-bottom: 15px;
                width: 100%;
            }

            .class-details {
                padding-left: 0;
                margin-bottom: 15px;
            }

            .class-actions {
                width: 100%;
                justify-content: center;
            }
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
                    <i class="fas fa-chalkboard-teacher"></i>
                    Teacher Dashboard
                </h1>
                <p>Welcome back, <strong><?php echo htmlspecialchars($teacher['full_name'] ?? $username); ?></strong></p>
                <div class="teacher-info">
                    <?php if ($teacher): ?>
                        <span class="info-badge">
                            <i class="fas fa-id-badge"></i>
                            <?php echo $teacher['employee_id']; ?>
                        </span>
                        <span class="info-badge">
                            <i class="fas fa-graduation-cap"></i>
                            <?php echo $teacher['department']; ?>
                        </span>
                        <span class="info-badge">
                            <i class="fas fa-envelope"></i>
                            <?php echo $teacher['email']; ?>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Left Column -->
            <div class="dashboard-left">
                <!-- Teaching Portal Card -->
                <div class="teaching-portal-card">
                    <div class="portal-header">
                        <div class="portal-icon">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <h2>Teaching Portal</h2>
                    </div>
                    <div class="portal-content">
                        <p>Manage your classes, create assignments, grade students, track academic progress, and communicate with students and parents.</p>

                        <div class="stats-grid">
                            <div class="stat-card">
                                <span class="stat-number"><?php echo $classes_count; ?></span>
                                <span class="stat-label">Active Classes</span>
                            </div>
                            <div class="stat-card">
                                <span class="stat-number"><?php echo $students_count; ?></span>
                                <span class="stat-label">Total Students</span>
                            </div>
                            <div class="stat-card">
                                <span class="stat-number"><?php echo $pending_grading; ?></span>
                                <span class="stat-label">Pending Grading</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <h2 class="section-title">
                    <i class="fas fa-bolt"></i>
                    Quick Actions
                </h2>

                <div class="quick-actions-grid">
                    <a href="teacher_classes.php" class="quick-action-card">
                        <div class="action-icon">
                            <i class="fas fa-chalkboard"></i>
                        </div>
                        <h3>My Classes</h3>
                        <p>View and manage all your assigned classes, schedule, and course materials</p>
                    </a>

                    <a href="create_assignment.php" class="quick-action-card">
                        <div class="action-icon assignment">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <h3>Create Assignment</h3>
                        <p>Add new assignments, set deadlines, and upload resources for students</p>
                    </a>

                    <a href="grade_students.php" class="quick-action-card">
                        <div class="action-icon grade">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <h3>Grade Students</h3>
                        <p>Evaluate submissions, provide feedback, and update student grades</p>
                    </a>

                    <a href="attendance.php" class="quick-action-card">
                        <div class="action-icon attendance">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <h3>Mark Attendance</h3>
                        <p>Take daily attendance, view reports, and manage student presence</p>
                    </a>
                </div>
            </div>

            <!-- Right Column -->
            <div class="dashboard-right right-column">
                <!-- Today's Classes -->
                <div class="card">
                    <h3><i class="fas fa-calendar-day"></i> Today's Classes</h3>
                    <div class="class-list">
                        <div class="class-item">
                            <div class="class-time">
                                <span class="time">09:00</span>
                                <span class="duration">1 hour</span>
                            </div>
                            <div class="class-details">
                                <h4>Algebra Chapter 5</h4>
                                <p class="subject">Mathematics - Grade 10A</p>
                                <div class="class-meta">
                                    <span class="meta-item">
                                        <i class="fas fa-door-open"></i> Room 204
                                    </span>
                                    <span class="meta-item">
                                        <i class="fas fa-users"></i> 28 Students
                                    </span>
                                </div>
                            </div>
                            <div class="class-actions">
                                <button class="btn-action btn-start">
                                    <i class="fas fa-play"></i> Start
                                </button>
                            </div>
                        </div>

                        <div class="class-item">
                            <div class="class-time">
                                <span class="time">11:00</span>
                                <span class="duration">1 hour</span>
                            </div>
                            <div class="class-details">
                                <h4>Laws of Motion</h4>
                                <p class="subject">Physics - Grade 9B</p>
                                <div class="class-meta">
                                    <span class="meta-item">
                                        <i class="fas fa-flask"></i> Lab 3
                                    </span>
                                    <span class="meta-item">
                                        <i class="fas fa-users"></i> 32 Students
                                    </span>
                                </div>
                            </div>
                            <div class="class-actions">
                                <button class="btn-action btn-remind">
                                    <i class="fas fa-bell"></i> Remind
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Pending Tasks -->
                <div class="card">
                    <h3><i class="fas fa-clipboard-list"></i> Pending Tasks</h3>
                    <div class="tasks-list">
                        <div class="task-item urgent">
                            <div class="task-icon">
                                <i class="fas fa-exclamation-circle"></i>
                            </div>
                            <div class="task-content">
                                <h4>Grade Mathematics Test</h4>
                                <p>Grade 10A - Algebra Chapter 4 Test</p>
                            </div>
                            <span class="task-due">Due Today</span>
                        </div>

                        <div class="task-item warning">
                            <div class="task-icon">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="task-content">
                                <h4>Prepare Lesson Plan</h4>
                                <p>Next week's physics classes</p>
                            </div>
                            <span class="task-due">Due Tomorrow</span>
                        </div>

                        <div class="task-item normal">
                            <div class="task-icon">
                                <i class="far fa-clock"></i>
                            </div>
                            <div class="task-content">
                                <h4>Submit Monthly Reports</h4>
                                <p>Student performance reports</p>
                            </div>
                            <span class="task-due">Due in 3 days</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Button Actions
        document.addEventListener('DOMContentLoaded', function() {
            // Start Class Button
            document.querySelectorAll('.btn-start').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    alert('Starting virtual classroom session...');
                    window.open('virtual_class.php?class=math10a', '_blank');
                });
            });

            // Set Reminder Button
            document.querySelectorAll('.btn-remind').forEach(btn => {
                btn.addEventListener('click', function(e) {
                    e.preventDefault();
                    alert('Reminder set! You will be notified 15 minutes before class.');
                });
            });

            // Quick Action Cards hover effect
            document.querySelectorAll('.quick-action-card').forEach(card => {
                card.addEventListener('mouseenter', function() {
                    this.style.transform = 'translateY(-8px)';
                });

                card.addEventListener('mouseleave', function() {
                    this.style.transform = 'translateY(0)';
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