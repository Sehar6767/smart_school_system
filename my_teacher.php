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

include 'header.php';
?>

<!-- Page Title -->
<div class="page-title">
    <div class="title-icon">
        <i class="fas fa-chalkboard-teacher"></i>
    </div>
    <div>
        <h1>Teacher Dashboard</h1>
        <p>Welcome back, <?php echo htmlspecialchars($teacher['full_name'] ?? $username); ?>!</p>
        <?php if ($teacher): ?>
            <div class="teacher-badges">
                <span class="badge"><i class="fas fa-id-badge"></i> Emp ID: <?php echo $teacher['employee_id']; ?></span>
                <span class="badge"><i class="fas fa-graduation-cap"></i> <?php echo $teacher['department']; ?></span>
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- Teacher Dashboard Content -->
<div class="dashboard-grid">
    <!-- Left Column -->
    <div class="dashboard-left">
        <!-- Welcome Card -->
        <div class="welcome-card teacher-welcome">
            <div class="welcome-content">
                <h2><i class="fas fa-chalkboard-teacher"></i> Teaching Portal</h2>
                <p>Manage your classes, create assignments, grade students, and track academic progress.</p>
                <div class="welcome-stats">
                    <div class="stat">
                        <span class="number">5</span>
                        <span class="label">Active Classes</span>
                    </div>
                    <div class="stat">
                        <span class="number">42</span>
                        <span class="label">Total Students</span>
                    </div>
                    <div class="stat">
                        <span class="number">8</span>
                        <span class="label">Pending Grading</span>
                    </div>
                </div>
            </div>
            <div class="welcome-image">
                <i class="fas fa-chalkboard-teacher fa-5x"></i>
            </div>
        </div>

        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
            </div>
            <div class="card-body">
                <div class="quick-actions">
                    <a href="my_classes.php" class="quick-action">
                        <div class="action-icon">
                            <i class="fas fa-chalkboard"></i>
                        </div>
                        <div class="action-text">
                            <h4>My Classes</h4>
                            <p>View assigned classes & schedule</p>
                        </div>
                    </a>

                    <a href="create_assignment.php" class="quick-action">
                        <div class="action-icon">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div class="action-text">
                            <h4>Create Assignment</h4>
                            <p>Add new assignments for students</p>
                        </div>
                    </a>

                    <a href="grade_students.php" class="quick-action">
                        <div class="action-icon">
                            <i class="fas fa-check-circle"></i>
                        </div>
                        <div class="action-text">
                            <h4>Grade Students</h4>
                            <p>Evaluate & submit grades</p>
                        </div>
                    </a>

                    <a href="attendance.php" class="quick-action">
                        <div class="action-icon">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div class="action-text">
                            <h4>Mark Attendance</h4>
                            <p>Take student attendance</p>
                        </div>
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div class="dashboard-right">
        <!-- Today's Classes -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-calendar-day"></i> Today's Classes</h3>
            </div>
            <div class="card-body">
                <div class="class-list">
                    <div class="class-item active">
                        <div class="class-time">09:00 - 10:00</div>
                        <div class="class-details">
                            <h4>Mathematics - Grade 10A</h4>
                            <p>Algebra Chapter 5</p>
                            <span class="class-room">Room 204</span>
                        </div>
                        <button class="btn-start">Start Class</button>
                    </div>

                    <div class="class-item">
                        <div class="class-time">11:00 - 12:00</div>
                        <div class="class-details">
                            <h4>Physics - Grade 9B</h4>
                            <p>Laws of Motion</p>
                            <span class="class-room">Lab 3</span>
                        </div>
                        <button class="btn-remind">Set Reminder</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Pending Tasks -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-clipboard-list"></i> Pending Tasks</h3>
            </div>
            <div class="card-body">
                <div class="tasks-list">
                    <div class="task-item urgent">
                        <div class="task-icon"><i class="fas fa-exclamation-circle"></i></div>
                        <div class="task-content">
                            <h4>Grade Math Test</h4>
                            <p>Grade 10A - Due tomorrow</p>
                        </div>
                    </div>

                    <div class="task-item warning">
                        <div class="task-icon"><i class="fas fa-clock"></i></div>
                        <div class="task-content">
                            <h4>Prepare Lesson Plan</h4>
                            <p>Next week's physics class</p>
                        </div>
                    </div>

                    <div class="task-item normal">
                        <div class="task-icon"><i class="far fa-clock"></i></div>
                        <div class="task-content">
                            <h4>Submit Reports</h4>
                            <p>Monthly performance reports</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- CSS for Teacher Dashboard -->
<style>
    .teacher-welcome {
        background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    }

    .teacher-badges {
        display: flex;
        gap: 10px;
        margin-top: 10px;
    }

    .class-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
    }

    .class-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        border-radius: 10px;
        border: 2px solid #e2e8f0;
    }

    .class-item.active {
        border-color: #f59e0b;
        background: #fffbeb;
    }

    .class-time {
        min-width: 100px;
        font-weight: bold;
        color: #2c3e50;
    }

    .class-details {
        flex: 1;
    }

    .class-details h4 {
        margin-bottom: 5px;
        color: #2c3e50;
    }

    .class-details p {
        color: #64748b;
        font-size: 0.9rem;
        margin-bottom: 5px;
    }

    .class-room {
        font-size: 0.85rem;
        color: #f59e0b;
        font-weight: 500;
    }

    .btn-start,
    .btn-remind {
        padding: 8px 15px;
        border-radius: 6px;
        border: none;
        font-weight: 500;
        cursor: pointer;
    }

    .btn-start {
        background: #f59e0b;
        color: white;
    }

    .btn-remind {
        background: #f1f5f9;
        color: #2c3e50;
        border: 1px solid #cbd5e1;
    }

    .tasks-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .task-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 12px;
        border-radius: 8px;
        border-left: 4px solid;
    }

    .task-item.urgent {
        border-left-color: #ef4444;
        background: #fef2f2;
    }

    .task-item.warning {
        border-left-color: #f59e0b;
        background: #fffbeb;
    }

    .task-item.normal {
        border-left-color: #3b82f6;
        background: #eff6ff;
    }

    .task-icon {
        font-size: 1.3rem;
    }

    .task-item.urgent .task-icon {
        color: #ef4444;
    }

    .task-item.warning .task-icon {
        color: #f59e0b;
    }

    .task-item.normal .task-icon {
        color: #3b82f6;
    }

    .task-content h4 {
        margin-bottom: 3px;
        font-size: 0.95rem;
    }

    .task-content p {
        color: #64748b;
        font-size: 0.85rem;
        margin: 0;
    }
</style>

<script>
    // Teacher Dashboard JavaScript
    document.addEventListener('DOMContentLoaded', function() {
        // Start Class Button
        document.querySelectorAll('.btn-start').forEach(btn => {
            btn.addEventListener('click', function() {
                alert('Starting virtual classroom...');
                // Redirect to class page
                window.open('virtual_class.php', '_blank');
            });
        });

        // Set Reminder
        document.querySelectorAll('.btn-remind').forEach(btn => {
            btn.addEventListener('click', function() {
                alert('Reminder set for 15 minutes before class!');
            });
        });
    });
</script>

<?php include 'footer.php'; ?>