<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$teacher_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$success = '';
$error = '';

// ========== CHECK AND CREATE TABLES ==========
try {
    // Teacher Classes Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS teacher_classes (
            id INT PRIMARY KEY AUTO_INCREMENT,
            teacher_id INT NOT NULL,
            class_name VARCHAR(50) NOT NULL,
            subject_name VARCHAR(100) NOT NULL,
            section VARCHAR(20),
            room_number VARCHAR(20),
            schedule_days VARCHAR(50),
            start_time TIME,
            end_time TIME,
            academic_year VARCHAR(20),
            status ENUM('active', 'inactive') DEFAULT 'active',
            created_by INT,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_teacher (teacher_id),
            INDEX idx_class (class_name),
            UNIQUE KEY unique_class (teacher_id, class_name, subject_name, section)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");

    // Class Students Table
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS class_students (
            id INT PRIMARY KEY AUTO_INCREMENT,
            class_id INT NOT NULL,
            student_id INT NOT NULL,
            enrollment_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            status ENUM('active', 'inactive') DEFAULT 'active',
            FOREIGN KEY (class_id) REFERENCES teacher_classes(id) ON DELETE CASCADE,
            FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
            UNIQUE KEY unique_enrollment (class_id, student_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
    ");
} catch (Exception $e) {
    // Ignore errors
}

// ========== HANDLE ADD CLASS ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_class'])) {
    $class_name = $_POST['class_name'];
    $subject_name = $_POST['subject_name'];
    $section = $_POST['section'];
    $room_number = $_POST['room_number'];
    $schedule_days = implode(',', $_POST['schedule_days'] ?? []);
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $academic_year = $_POST['academic_year'];

    $errors = [];

    if (empty($class_name)) $errors[] = "Class name is required";
    if (empty($subject_name)) $errors[] = "Subject name is required";

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO teacher_classes (
                    teacher_id, class_name, subject_name, section, 
                    room_number, schedule_days, start_time, end_time, 
                    academic_year, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([
                $teacher_id,
                $class_name,
                $subject_name,
                $section,
                $room_number,
                $schedule_days,
                $start_time,
                $end_time,
                $academic_year,
                $teacher_id
            ]);
            $success = "Class added successfully!";
        } catch (Exception $e) {
            if ($e->errorInfo[1] == 1062) {
                $error = "This class already exists!";
            } else {
                $error = "Database error: " . $e->getMessage();
            }
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// ========== HANDLE DELETE CLASS ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_class'])) {
    $class_id = $_POST['class_id'];
    try {
        $stmt = $pdo->prepare("DELETE FROM teacher_classes WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$class_id, $teacher_id]);
        $success = "Class deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting class: " . $e->getMessage();
    }
}

// ========== FETCH TEACHER'S CLASSES ==========
$classes = [];
try {
    $stmt = $pdo->prepare("
        SELECT tc.*, 
               (SELECT COUNT(*) FROM class_students WHERE class_id = tc.id AND status = 'active') as student_count,
               (SELECT COUNT(*) FROM class_assignments WHERE class_id = tc.id) as assignment_count
        FROM teacher_classes tc
        WHERE tc.teacher_id = ? AND tc.status = 'active'
        ORDER BY tc.class_name, tc.subject_name
    ");
    $stmt->execute([$teacher_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Error fetching classes: " . $e->getMessage();
}

include 'header.php';
?>

<!-- ========== MAIN CONTAINER ========== -->
<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">

    <!-- ========== PAGE HEADER ========== -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 30px 35px; border-radius: 20px; margin-bottom: 35px; box-shadow: 0 15px 35px rgba(75,108,183,0.3);">
        <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
            <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; backdrop-filter: blur(10px);">
                <i class="fas fa-chalkboard"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.3rem; margin: 0; font-weight: 700;">My Classes</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px; font-size: 1.1rem;">Manage your teaching classes and subjects</p>
            </div>
            <div style="display: flex; gap: 15px;">
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px);">
                    <i class="fas fa-shield-alt"></i> Teacher
                </span>
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px);">
                    <i class="fas fa-clock"></i> <?php echo date('d M Y'); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Messages -->
    <?php if ($success): ?>
        <div style="background: #d1fae5; border-left: 6px solid #10b981; color: #065f46; padding: 18px 25px; border-radius: 14px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px;">
            <i class="fas fa-check-circle" style="font-size: 1.5rem;"></i>
            <div><?php echo $success; ?></div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div style="background: #fee2e2; border-left: 6px solid #ef4444; color: #991b1b; padding: 18px 25px; border-radius: 14px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px;">
            <i class="fas fa-exclamation-circle" style="font-size: 1.5rem;"></i>
            <div><?php echo $error; ?></div>
        </div>
    <?php endif; ?>

    <!-- ========== ADD CLASS FORM ========== -->
    <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); margin-bottom: 40px;">
        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                <i class="fas fa-plus-circle"></i>
            </div>
            <div>
                <h2 style="color: var(--dark); font-size: 1.6rem; margin: 0;">Add New Class</h2>
                <p style="color: var(--gray); margin-top: 5px;">Assign yourself a new class</p>
            </div>
        </div>

        <form method="POST">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px;">
                <!-- Class Name -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                        <i class="fas fa-graduation-cap" style="color: #4b6cb7;"></i> Class/Grade <span style="color: #ef4444;">*</span>
                    </label>
                    <select name="class_name" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        <option value="">Select Class</option>
                        <option value="Class 1">Class 1</option>
                        <option value="Class 2">Class 2</option>
                        <option value="Class 3">Class 3</option>
                        <option value="Class 4">Class 4</option>
                        <option value="Class 5">Class 5</option>
                        <option value="Class 6">Class 6</option>
                        <option value="Class 7">Class 7</option>
                        <option value="Class 8">Class 8</option>
                        <option value="Class 9">Class 9</option>
                        <option value="Class 10">Class 10</option>
                        <option value="First Year">First Year (11th)</option>
                        <option value="Second Year">Second Year (12th)</option>
                    </select>
                </div>

                <!-- Subject Name -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                        <i class="fas fa-book" style="color: #4b6cb7;"></i> Subject <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="text" name="subject_name" placeholder="e.g., Mathematics, Physics" required
                        style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                </div>

                <!-- Section -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                        <i class="fas fa-layer-group" style="color: #4b6cb7;"></i> Section
                    </label>
                    <input type="text" name="section" placeholder="e.g., A, B, Science"
                        style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                </div>

                <!-- Room Number -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                        <i class="fas fa-door-open" style="color: #4b6cb7;"></i> Room Number
                    </label>
                    <input type="text" name="room_number" placeholder="e.g., Room 204"
                        style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                </div>

                <!-- Schedule Days -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                        <i class="fas fa-calendar-week" style="color: #4b6cb7;"></i> Schedule Days
                    </label>
                    <div style="display: flex; flex-wrap: wrap; gap: 10px; background: #f8fafc; padding: 12px; border-radius: 12px;">
                        <?php
                        $days = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'];
                        foreach ($days as $day):
                        ?>
                            <label style="display: flex; align-items: center; gap: 5px;">
                                <input type="checkbox" name="schedule_days[]" value="<?php echo $day; ?>">
                                <span><?php echo $day; ?></span>
                            </label>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Start Time -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                        <i class="fas fa-clock" style="color: #4b6cb7;"></i> Start Time
                    </label>
                    <input type="time" name="start_time" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                </div>

                <!-- End Time -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                        <i class="fas fa-clock" style="color: #4b6cb7;"></i> End Time
                    </label>
                    <input type="time" name="end_time" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                </div>

                <!-- Academic Year -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">
                        <i class="fas fa-calendar-alt" style="color: #4b6cb7;"></i> Academic Year
                    </label>
                    <select name="academic_year" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        <option value="<?php echo date('Y') . '-' . (date('Y') + 1); ?>">
                            <?php echo date('Y') . '-' . (date('Y') + 1); ?>
                        </option>
                        <option value="<?php echo (date('Y') - 1) . '-' . date('Y'); ?>">
                            <?php echo (date('Y') - 1) . '-' . date('Y'); ?>
                        </option>
                    </select>
                </div>
            </div>

            <div style="margin-top: 25px;">
                <button type="submit" name="add_class" style="background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 16px 30px; border: none; border-radius: 12px; font-weight: 600; font-size: 1rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-plus-circle"></i> Add Class
                </button>
            </div>
        </form>
    </div>

    <!-- ========== CLASSES LIST ========== -->
    <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                <i class="fas fa-list"></i>
            </div>
            <div>
                <h2 style="color: var(--dark); font-size: 1.6rem; margin: 0;">My Classes (<?php echo count($classes); ?>)</h2>
                <p style="color: var(--gray); margin-top: 5px;">Classes assigned to you</p>
            </div>
        </div>

        <?php if (empty($classes)): ?>
            <div style="text-align: center; padding: 60px; background: #f8fafc; border-radius: 16px;">
                <i class="fas fa-chalkboard" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 20px;"></i>
                <h3 style="font-size: 1.5rem; color: var(--dark); margin-bottom: 10px;">No Classes Found</h3>
                <p style="color: var(--gray);">Add your first class using the form above.</p>
            </div>
        <?php else: ?>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 25px;">
                <?php foreach ($classes as $class):
                    $days = explode(',', $class['schedule_days']);
                    $time = $class['start_time'] ? date('h:i A', strtotime($class['start_time'])) : '';
                ?>
                    <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); border-radius: 20px; padding: 25px; border-left: 5px solid #4b6cb7; position: relative;">
                        <!-- Delete Button -->
                        <form method="POST" style="position: absolute; top: 15px; right: 15px;" onsubmit="return confirm('Delete this class?');">
                            <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">
                            <button type="submit" name="delete_class" style="background: #fee2e2; border: none; width: 32px; height: 32px; border-radius: 8px; color: #991b1b; cursor: pointer;" title="Delete Class">
                                <i class="fas fa-trash"></i>
                            </button>
                        </form>

                        <!-- Class Header -->
                        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                                <?php echo substr($class['class_name'], -2); ?>
                            </div>
                            <div>
                                <h3 style="font-size: 1.2rem; margin-bottom: 3px;"><?php echo $class['subject_name']; ?></h3>
                                <p style="color: var(--primary); font-weight: 500;"><?php echo $class['class_name']; ?> <?php echo $class['section'] ? '- ' . $class['section'] : ''; ?></p>
                            </div>
                        </div>

                        <!-- Class Details -->
                        <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px; margin-bottom: 20px;">
                            <?php if ($class['room_number']): ?>
                                <div>
                                    <span style="color: var(--gray); font-size: 0.8rem;">Room</span>
                                    <div style="font-weight: 600;"><?php echo $class['room_number']; ?></div>
                                </div>
                            <?php endif; ?>

                            <div>
                                <span style="color: var(--gray); font-size: 0.8rem;">Students</span>
                                <div style="font-weight: 600;"><?php echo $class['student_count']; ?> enrolled</div>
                            </div>

                            <div>
                                <span style="color: var(--gray); font-size: 0.8rem;">Assignments</span>
                                <div style="font-weight: 600;"><?php echo $class['assignment_count']; ?> total</div>
                            </div>

                            <?php if ($time): ?>
                                <div>
                                    <span style="color: var(--gray); font-size: 0.8rem;">Time</span>
                                    <div style="font-weight: 600;"><?php echo $time; ?></div>
                                </div>
                            <?php endif; ?>
                        </div>

                        <!-- Schedule -->
                        <?php if (!empty($days[0])): ?>
                            <div style="margin-bottom: 20px;">
                                <span style="color: var(--gray); font-size: 0.8rem;">Schedule</span>
                                <div style="display: flex; gap: 5px; margin-top: 5px; flex-wrap: wrap;">
                                    <?php foreach ($days as $day): ?>
                                        <span style="background: #dbeafe; color: #1e40af; padding: 4px 10px; border-radius: 20px; font-size: 0.75rem; font-weight: 500;">
                                            <?php echo trim($day); ?>
                                        </span>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <!-- Action Buttons -->
                        <div style="display: flex; gap: 10px; margin-top: 20px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                            <a href="class_details.php?id=<?php echo $class['id']; ?>"
                                style="flex: 1; background: #4b6cb7; color: white; padding: 12px; border-radius: 10px; text-decoration: none; text-align: center; font-weight: 500; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                <i class="fas fa-eye"></i> View Details
                            </a>
                            <a href="class_students.php?id=<?php echo $class['id']; ?>"
                                style="flex: 1; background: #10b981; color: white; padding: 12px; border-radius: 10px; text-decoration: none; text-align: center; font-weight: 500; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                <i class="fas fa-users"></i> Students
                            </a>
                        </div>
                        <div style="display: flex; gap: 10px; margin-top: 10px;">
                            <a href="class_assignments.php?id=<?php echo $class['id']; ?>"
                                style="flex: 1; background: #f59e0b; color: white; padding: 12px; border-radius: 10px; text-decoration: none; text-align: center; font-weight: 500; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                <i class="fas fa-tasks"></i> Assignments
                            </a>
                            <a href="class_attendance.php?id=<?php echo $class['id']; ?>"
                                style="flex: 1; background: #8b5cf6; color: white; padding: 12px; border-radius: 10px; text-decoration: none; text-align: center; font-weight: 500; display: flex; align-items: center; justify-content: center; gap: 8px;">
                                <i class="fas fa-calendar-check"></i> Attendance
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>