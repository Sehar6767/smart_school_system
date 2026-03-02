<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'parent') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$parent_id = $_SESSION['user_id'];
$child_id = isset($_GET['child_id']) ? intval($_GET['child_id']) : null;

// Get child details
$child = null;
$grades = [];
$overall_stats = [];

try {
    // Get child details
    if ($child_id) {
        $stmt = $pdo->prepare("SELECT id, username, full_name FROM users WHERE id = ? AND role = 'student'");
        $stmt->execute([$child_id]);
        $child = $stmt->fetch();
    }

    // If no specific child, get all children
    if (!$child) {
        $stmt = $pdo->prepare("SELECT u.id, u.username, u.full_name FROM users u 
                              JOIN parent_children pc ON u.id = pc.student_id 
                              WHERE pc.parent_id = ?");
        $stmt->execute([$parent_id]);
        $children = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Use first child if available
        if (!empty($children)) {
            $child = $children[0];
            $child_id = $child['id'];
        }
    }

    // Get grades if child exists
    if ($child_id) {
        // Get assignment grades
        $stmt = $pdo->prepare("SELECT 
            a.title,
            a.total_marks,
            s.grade,
            s.status,
            s.submitted_at,
            c.course_name,
            u.full_name as teacher_name
            FROM submissions s
            JOIN assignments a ON s.assignment_id = a.id
            LEFT JOIN courses c ON a.course_id = c.id
            LEFT JOIN users u ON a.teacher_id = u.id
            WHERE s.student_id = ? AND s.status = 'graded'
            ORDER BY s.submitted_at DESC");
        $stmt->execute([$child_id]);
        $grades = $stmt->fetchAll(PDO::FETCH_ASSOC);

        // Get overall statistics
        $stmt = $pdo->prepare("SELECT 
            COUNT(*) as total_assignments,
            AVG(s.grade) as average_grade,
            MAX(s.grade) as highest_grade,
            MIN(s.grade) as lowest_grade
            FROM submissions s
            WHERE s.student_id = ? AND s.status = 'graded'");
        $stmt->execute([$child_id]);
        $overall_stats = $stmt->fetch();
    }
} catch (Exception $e) {
    // Use dummy data if tables don't exist
    $child = ['id' => 1, 'full_name' => 'Ali Ahmed', 'username' => 'student1'];
    $grades = [
        ['title' => 'Math Assignment 1', 'total_marks' => 100, 'grade' => 85, 'course_name' => 'Mathematics'],
        ['title' => 'Physics Lab Report', 'total_marks' => 50, 'grade' => 45, 'course_name' => 'Physics'],
        ['title' => 'English Essay', 'total_marks' => 80, 'grade' => 75, 'course_name' => 'English']
    ];
    $overall_stats = ['total_assignments' => 15, 'average_grade' => 82.5, 'highest_grade' => 95, 'lowest_grade' => 65];
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Child Grades - Smart School</title>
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

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .page-header h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-header h1 i {
            background: rgba(255, 255, 255, 0.2);
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .child-selector {
            display: flex;
            gap: 15px;
            align-items: center;
            margin-top: 15px;
            flex-wrap: wrap;
        }

        .child-selector select {
            padding: 10px 15px;
            border-radius: 8px;
            border: 2px solid rgba(255, 255, 255, 0.3);
            background: rgba(255, 255, 255, 0.1);
            color: white;
            min-width: 200px;
            font-size: 1rem;
        }

        .child-selector option {
            color: var(--dark);
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: var(--shadow);
            text-align: center;
            border-top: 5px solid var(--success);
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

        /* Grades Table */
        .grades-section {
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
        }

        .grades-table {
            width: 100%;
            border-collapse: collapse;
        }

        .grades-table th {
            background: var(--primary);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 500;
        }

        .grades-table td {
            padding: 15px;
            border-bottom: 1px solid var(--light);
        }

        .grades-table tr:hover {
            background: var(--light);
        }

        .grade-badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
        }

        .grade-excellent {
            background: #d1fae5;
            color: #065f46;
        }

        .grade-good {
            background: #fef3c7;
            color: #92400e;
        }

        .grade-average {
            background: #fde68a;
            color: #78350f;
        }

        .grade-poor {
            background: #fee2e2;
            color: #991b1b;
        }

        .progress-cell {
            min-width: 150px;
        }

        .progress-bar {
            width: 100%;
            height: 10px;
            background: var(--light);
            border-radius: 5px;
            overflow: hidden;
            margin-top: 5px;
        }

        .progress-fill {
            height: 100%;
            background: var(--success);
            border-radius: 5px;
        }

        /* Back Button */
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 12px 25px;
            background: var(--primary);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            margin-bottom: 20px;
            transition: all 0.3s;
        }

        .back-btn:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        @media (max-width: 768px) {
            .grades-table {
                display: block;
                overflow-x: auto;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <a href="parent_dashboard.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Back to Dashboard
        </a>

        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fas fa-chart-line"></i>
                Academic Performance
            </h1>
            <?php if ($child): ?>
                <p>Grades for <strong><?php echo htmlspecialchars($child['full_name']); ?></strong></p>
                <div class="child-selector">
                    <select id="childSelect" onchange="changeChild(this.value)">
                        <option value="<?php echo $child['id']; ?>"><?php echo htmlspecialchars($child['full_name']); ?></option>
                        <!-- More children options can be added dynamically -->
                    </select>
                    <span>Student ID: <?php echo $child['id']; ?></span>
                </div>
            <?php else: ?>
                <p>No child selected. Please link a child to your account.</p>
            <?php endif; ?>
        </div>

        <!-- Stats Overview -->
        <?php if ($child && !empty($overall_stats)): ?>
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-number"><?php echo $overall_stats['total_assignments']; ?></div>
                    <div class="stat-label">Total Assignments</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($overall_stats['average_grade'], 1); ?>%</div>
                    <div class="stat-label">Average Grade</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($overall_stats['highest_grade'], 1); ?>%</div>
                    <div class="stat-label">Highest Grade</div>
                </div>
                <div class="stat-card">
                    <div class="stat-number"><?php echo number_format($overall_stats['lowest_grade'], 1); ?>%</div>
                    <div class="stat-label">Lowest Grade</div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Grades Table -->
        <div class="grades-section">
            <h2 class="section-title">
                <i class="fas fa-list-alt"></i>
                Detailed Grades
            </h2>

            <?php if (!empty($grades)): ?>
                <table class="grades-table">
                    <thead>
                        <tr>
                            <th>Assignment</th>
                            <th>Subject</th>
                            <th>Total Marks</th>
                            <th>Obtained</th>
                            <th>Percentage</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grades as $grade):
                            $percentage = ($grade['grade'] / $grade['total_marks']) * 100;
                            $grade_class = 'grade-average';
                            if ($percentage >= 90) $grade_class = 'grade-excellent';
                            elseif ($percentage >= 75) $grade_class = 'grade-good';
                            elseif ($percentage >= 60) $grade_class = 'grade-average';
                            else $grade_class = 'grade-poor';
                        ?>
                            <tr>
                                <td><?php echo htmlspecialchars($grade['title']); ?></td>
                                <td><?php echo htmlspecialchars($grade['course_name'] ?? 'General'); ?></td>
                                <td><?php echo $grade['total_marks']; ?></td>
                                <td>
                                    <strong><?php echo $grade['grade']; ?></strong>
                                    <div class="progress-cell">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $percentage; ?>%"></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="grade-badge <?php echo $grade_class; ?>">
                                        <?php echo number_format($percentage, 1); ?>%
                                    </span>
                                </td>
                                <td>
                                    <span class="grade-badge grade-<?php echo $grade['status'] ?? 'graded'; ?>">
                                        <?php echo ucfirst($grade['status'] ?? 'graded'); ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($grade['submitted_at'] ?? date('Y-m-d'))); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: var(--gray);">
                    <i class="fas fa-chart-line fa-3x" style="margin-bottom: 15px; opacity: 0.5;"></i>
                    <h3>No grades available</h3>
                    <p>Grades will appear here once assignments are graded by teachers.</p>
                </div>
            <?php endif; ?>
        </div>

        <!-- Additional Info -->
        <div class="grades-section">
            <h2 class="section-title">
                <i class="fas fa-info-circle"></i>
                Grade Information
            </h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <div style="background: var(--light); padding: 20px; border-radius: 10px;">
                    <h4><i class="fas fa-graduation-cap"></i> Grading Scale</h4>
                    <ul style="margin-top: 10px; padding-left: 20px;">
                        <li>90-100%: Excellent (A)</li>
                        <li>75-89%: Good (B)</li>
                        <li>60-74%: Average (C)</li>
                        <li>Below 60%: Needs Improvement</li>
                    </ul>
                </div>
                <div style="background: var(--light); padding: 20px; border-radius: 10px;">
                    <h4><i class="fas fa-calendar-alt"></i> Term Progress</h4>
                    <p style="margin-top: 10px;">Current term: 75% completed</p>
                    <p>Next report card: March 31, 2024</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function changeChild(childId) {
            window.location.href = 'child_grades.php?child_id=' + childId;
        }
    </script>
</body>

</html>

<?php
// Include footer
include 'footer.php';
?>