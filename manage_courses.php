<?php
session_start();
// Check if user is logged in as admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$admin_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Handle actions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && isset($_POST['course_id'])) {
        $course_id = $_POST['course_id'];
        $action = $_POST['action'];

        if ($action == 'delete') {
            $stmt = $pdo->prepare("DELETE FROM courses WHERE id = ?");
            $stmt->execute([$course_id]);
            $_SESSION['message'] = "Course deleted successfully!";
        } elseif ($action == 'toggle_status') {
            $new_status = $_POST['new_status'];
            $stmt = $pdo->prepare("UPDATE courses SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $course_id]);
            $_SESSION['message'] = "Course status updated!";
        }
        header('Location: manage_courses.php');
        exit();
    }
}

// Get all courses with teacher names
$courses = $pdo->query("
    SELECT c.*, u.full_name as teacher_name 
    FROM courses c 
    LEFT JOIN users u ON c.teacher_id = u.id 
    ORDER BY c.class_name, c.course_name
")->fetchAll();

include 'header.php';
?>

<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">
    <!-- Header -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 30px 35px; border-radius: 20px; margin-bottom: 35px;">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.3rem;">
                <i class="fas fa-book"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.3rem; margin: 0;">Manage Courses</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px;">Total Courses: <?php echo count($courses); ?></p>
            </div>
            <a href="add_course.php" style="background: white; color: #4b6cb7; padding: 14px 28px; border-radius: 40px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-plus-circle"></i> Add New Course
            </a>
        </div>
    </div>

    <?php if (isset($_SESSION['message'])): ?>
        <div style="background: #d1fae5; border-left: 6px solid #10b981; color: #065f46; padding: 18px; border-radius: 14px; margin-bottom: 30px;">
            <?php echo $_SESSION['message'];
            unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>

    <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
        <div style="overflow-x: auto;">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="background: #f8fafc;">
                        <th style="padding: 15px; text-align: left;">Code</th>
                        <th style="padding: 15px; text-align: left;">Course Name</th>
                        <th style="padding: 15px; text-align: left;">Class</th>
                        <th style="padding: 15px; text-align: left;">Teacher</th>
                        <th style="padding: 15px; text-align: left;">Credits</th>
                        <th style="padding: 15px; text-align: left;">Schedule</th>
                        <th style="padding: 15px; text-align: left;">Status</th>
                        <th style="padding: 15px; text-align: left;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($courses as $course): ?>
                        <tr style="border-bottom: 1px solid #e2e8f0;">
                            <td style="padding: 15px;"><strong><?php echo $course['course_code']; ?></strong></td>
                            <td style="padding: 15px;"><?php echo $course['course_name']; ?></td>
                            <td style="padding: 15px;"><?php echo $course['class_name']; ?></td>
                            <td style="padding: 15px;"><?php echo $course['teacher_name'] ?: 'Not Assigned'; ?></td>
                            <td style="padding: 15px;"><?php echo $course['credits']; ?></td>
                            <td style="padding: 15px;">
                                <?php
                                if ($course['schedule_days']) {
                                    echo '<small>' . $course['schedule_days'] . '<br>';
                                    if ($course['start_time']) echo $course['start_time'] . ' - ' . $course['end_time'];
                                    echo '</small>';
                                } else {
                                    echo '—';
                                }
                                ?>
                            </td>
                            <td style="padding: 15px;">
                                <span style="background: <?php echo $course['status'] == 'active' ? '#d1fae5' : '#fee2e2'; ?>; color: <?php echo $course['status'] == 'active' ? '#065f46' : '#991b1b'; ?>; padding: 6px 12px; border-radius: 20px;">
                                    <?php echo ucfirst($course['status']); ?>
                                </span>
                            </td>
                            <td style="padding: 15px;">
                                <div style="display: flex; gap: 8px;">
                                    <a href="edit_course.php?id=<?php echo $course['id']; ?>" style="background: #fef3c7; color: #92400e; padding: 8px; border-radius: 8px;">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <?php if ($course['status'] == 'active'): ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                            <input type="hidden" name="new_status" value="inactive">
                                            <button type="submit" style="background: #fee2e2; color: #991b1b; border: none; padding: 8px; border-radius: 8px; cursor: pointer;" title="Deactivate">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="toggle_status">
                                            <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                            <input type="hidden" name="new_status" value="active">
                                            <button type="submit" style="background: #d1fae5; color: #065f46; border: none; padding: 8px; border-radius: 8px; cursor: pointer;" title="Activate">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this course?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                        <button type="submit" style="background: #fee2e2; color: #991b1b; border: none; padding: 8px; border-radius: 8px; cursor: pointer;" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include 'footer.php'; ?>