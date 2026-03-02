<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$teacher_id = $_SESSION['user_id'];
$class_id = $_GET['id'] ?? 0;

// Get class details
$stmt = $pdo->prepare("
    SELECT tc.*, 
           (SELECT COUNT(*) FROM class_students WHERE class_id = tc.id AND status = 'active') as student_count,
           (SELECT COUNT(*) FROM class_assignments WHERE class_id = tc.id) as assignment_count
    FROM teacher_classes tc
    WHERE tc.id = ? AND tc.teacher_id = ?
");
$stmt->execute([$class_id, $teacher_id]);
$class = $stmt->fetch();

if (!$class) {
    header('Location: teacher_classes.php');
    exit();
}

include 'header.php';
?>

<div style="max-width: 1400px; margin: 0 auto; padding: 30px 35px;">
    <!-- Back Button -->
    <a href="teacher_classes.php" style="display: inline-flex; align-items: center; gap: 8px; margin-bottom: 30px; color: #4b6cb7; text-decoration: none; font-weight: 500;">
        <i class="fas fa-arrow-left"></i> Back to My Classes
    </a>

    <!-- Class Header -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 40px; border-radius: 30px; margin-bottom: 35px;">
        <div style="display: flex; align-items: center; gap: 30px; flex-wrap: wrap;">
            <div style="width: 100px; height: 100px; background: rgba(255,255,255,0.2); border-radius: 30px; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; backdrop-filter: blur(10px);">
                <?php echo substr($class['class_name'], -2); ?>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.5rem; margin: 0;"><?php echo $class['subject_name']; ?></h1>
                <p style="font-size: 1.2rem; opacity: 0.9; margin-top: 5px;">
                    <?php echo $class['class_name']; ?> <?php echo $class['section'] ? '- ' . $class['section'] : ''; ?>
                </p>
            </div>
        </div>
    </div>

    <!-- Quick Stats -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 25px; margin-bottom: 35px;">
        <div style="background: white; border-radius: 20px; padding: 25px; display: flex; align-items: center; gap: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
            <div style="width: 60px; height: 60px; background: #dbeafe; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 1.8rem;">
                <i class="fas fa-users"></i>
            </div>
            <div>
                <div style="color: var(--gray); font-size: 0.9rem;">Total Students</div>
                <div style="font-size: 2rem; font-weight: bold;"><?php echo $class['student_count']; ?></div>
            </div>
        </div>
        <div style="background: white; border-radius: 20px; padding: 25px; display: flex; align-items: center; gap: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
            <div style="width: 60px; height: 60px; background: #d1fae5; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: #065f46; font-size: 1.8rem;">
                <i class="fas fa-tasks"></i>
            </div>
            <div>
                <div style="color: var(--gray); font-size: 0.9rem;">Assignments</div>
                <div style="font-size: 2rem; font-weight: bold;"><?php echo $class['assignment_count']; ?></div>
            </div>
        </div>
        <div style="background: white; border-radius: 20px; padding: 25px; display: flex; align-items: center; gap: 20px; box-shadow: 0 5px 15px rgba(0,0,0,0.05);">
            <div style="width: 60px; height: 60px; background: #fef3c7; border-radius: 15px; display: flex; align-items: center; justify-content: center; color: #92400e; font-size: 1.8rem;">
                <i class="fas fa-calendar"></i>
            </div>
            <div>
                <div style="color: var(--gray); font-size: 0.9rem;">Schedule</div>
                <div style="font-size: 1rem; font-weight: 500;"><?php echo $class['schedule_days'] ?: 'Not set'; ?></div>
            </div>
        </div>
    </div>

    <!-- Action Cards -->
    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 25px;">
        <a href="class_students.php?id=<?php echo $class_id; ?>" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%); padding: 40px; border-radius: 25px; text-decoration: none; color: white; transition: all 0.3s;">
            <div style="font-size: 3rem; margin-bottom: 20px;">
                <i class="fas fa-users"></i>
            </div>
            <h3 style="font-size: 1.8rem; margin-bottom: 10px;">Manage Students</h3>
            <p style="opacity: 0.9;">View all students, add or remove students from this class</p>
        </a>
        <a href="class_assignments.php?id=<?php echo $class_id; ?>" style="background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); padding: 40px; border-radius: 25px; text-decoration: none; color: white; transition: all 0.3s;">
            <div style="font-size: 3rem; margin-bottom: 20px;">
                <i class="fas fa-tasks"></i>
            </div>
            <h3 style="font-size: 1.8rem; margin-bottom: 10px;">Assignments</h3>
            <p style="opacity: 0.9;">Create and manage assignments, view submissions</p>
        </a>
        <a href="class_attendance.php?id=<?php echo $class_id; ?>" style="background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); padding: 40px; border-radius: 25px; text-decoration: none; color: white; transition: all 0.3s;">
            <div style="font-size: 3rem; margin-bottom: 20px;">
                <i class="fas fa-calendar-check"></i>
            </div>
            <h3 style="font-size: 1.8rem; margin-bottom: 10px;">Attendance</h3>
            <p style="opacity: 0.9;">Mark daily attendance and view reports</p>
        </a>
        <a href="class_grades.php?id=<?php echo $class_id; ?>" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); padding: 40px; border-radius: 25px; text-decoration: none; color: white; transition: all 0.3s;">
            <div style="font-size: 3rem; margin-bottom: 20px;">
                <i class="fas fa-chart-line"></i>
            </div>
            <h3 style="font-size: 1.8rem; margin-bottom: 10px;">Grades</h3>
            <p style="opacity: 0.9;">Enter and manage student grades</p>
        </a>
    </div>
</div>

<?php include 'footer.php'; ?>