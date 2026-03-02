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

// ========== CHECK AND CREATE COURSES TABLE IF NOT EXISTS ==========
try {
    // Check if courses table exists
    $tableCheck = $pdo->query("SHOW TABLES LIKE 'courses'")->rowCount();

    if ($tableCheck == 0) {
        // Create courses table with all required columns
        $pdo->exec("
            CREATE TABLE courses (
                id INT PRIMARY KEY AUTO_INCREMENT,
                course_name VARCHAR(100) NOT NULL,
                course_code VARCHAR(20) UNIQUE NOT NULL,
                description TEXT,
                class_name VARCHAR(50) NOT NULL,
                teacher_id INT,
                credits INT DEFAULT 3,
                schedule_days VARCHAR(50),
                start_time TIME,
                end_time TIME,
                room_number VARCHAR(20),
                prerequisites TEXT,
                syllabus TEXT,
                status ENUM('active', 'inactive') DEFAULT 'active',
                created_by INT,
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                INDEX idx_class (class_name),
                INDEX idx_teacher (teacher_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");

        $success = "Courses table created successfully!";
    } else {
        // Check all columns and add if missing
        $columns = [
            'schedule_days' => "ALTER TABLE courses ADD COLUMN schedule_days VARCHAR(50) AFTER credits",
            'start_time' => "ALTER TABLE courses ADD COLUMN start_time TIME AFTER schedule_days",
            'end_time' => "ALTER TABLE courses ADD COLUMN end_time TIME AFTER start_time",
            'room_number' => "ALTER TABLE courses ADD COLUMN room_number VARCHAR(20) AFTER end_time",
            'prerequisites' => "ALTER TABLE courses ADD COLUMN prerequisites TEXT AFTER room_number",
            'syllabus' => "ALTER TABLE courses ADD COLUMN syllabus TEXT AFTER prerequisites",
            'created_by' => "ALTER TABLE courses ADD COLUMN created_by INT AFTER status"
        ];

        foreach ($columns as $column => $sql) {
            $columnCheck = $pdo->query("SHOW COLUMNS FROM courses LIKE '$column'")->rowCount();
            if ($columnCheck == 0) {
                $pdo->exec($sql);
            }
        }
    }
} catch (Exception $e) {
    // Ignore errors
}

$success = '';
$error = '';

// Fetch all teachers from database
$teachers = [];
try {
    $stmt = $pdo->query("
        SELECT id, username, full_name, email, phone 
        FROM users 
        WHERE role = 'teacher' 
        ORDER BY full_name ASC
    ");
    $teachers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Error fetching teachers: " . $e->getMessage();
}

// Fetch existing courses for reference
$existing_courses = [];
try {
    $stmt = $pdo->query("
        SELECT course_code FROM courses ORDER BY course_code
    ");
    $existing_courses = $stmt->fetchAll(PDO::FETCH_COLUMN);
} catch (Exception $e) {
    // Table might not exist yet
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $course_name = trim($_POST['course_name']);
    $course_code = trim($_POST['course_code']);
    $description = trim($_POST['description']);
    $class_name = $_POST['class_name'];
    $teacher_id = $_POST['teacher_id'] ?: null;
    $credits = intval($_POST['credits']);
    $status = $_POST['status'];

    // Schedule fields
    $schedule_days = $_POST['schedule_days'] ?? [];
    $schedule_days_str = implode(',', $schedule_days);
    $start_time = $_POST['start_time'];
    $end_time = $_POST['end_time'];
    $room_number = trim($_POST['room_number']);

    // Prerequisites
    $prerequisites = trim($_POST['prerequisites']);

    // Syllabus (optional - could be file upload in real implementation)
    $syllabus = trim($_POST['syllabus']);

    // Validation
    $errors = [];

    if (empty($course_name)) {
        $errors[] = "Course name is required";
    }

    if (empty($course_code)) {
        $errors[] = "Course code is required";
    }

    if (empty($class_name)) {
        $errors[] = "Class is required";
    }

    if ($credits < 1 || $credits > 6) {
        $errors[] = "Credits must be between 1 and 6";
    }

    // Check if course code already exists
    if (!empty($course_code)) {
        try {
            $check = $pdo->prepare("SELECT id FROM courses WHERE course_code = ?");
            $check->execute([$course_code]);
            if ($check->rowCount() > 0) {
                $errors[] = "Course code already exists";
            }
        } catch (Exception $e) {
            // Table might not exist yet
        }
    }

    if (empty($errors)) {
        try {
            // Insert course
            $stmt = $pdo->prepare("
                INSERT INTO courses (
                    course_name, course_code, description, class_name, 
                    teacher_id, credits, schedule_days, start_time, end_time, 
                    room_number, prerequisites, syllabus, status, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $stmt->execute([
                $course_name,
                $course_code,
                $description,
                $class_name,
                $teacher_id,
                $credits,
                $schedule_days_str,
                $start_time ?: null,
                $end_time ?: null,
                $room_number ?: null,
                $prerequisites ?: null,
                $syllabus ?: null,
                $status,
                $admin_id
            ]);

            $course_id = $pdo->lastInsertId();

            // Log activity
            try {
                $log_stmt = $pdo->prepare("
                    INSERT INTO admin_logs (admin_id, action, details, timestamp) 
                    VALUES (?, 'Course Created', ?, NOW())
                ");
                $log_stmt->execute([
                    $admin_id,
                    "New course added: $course_name ($course_code) for $class_name"
                ]);
            } catch (Exception $e) {
                // Log table might not exist - ignore
            }

            $_SESSION['message'] = "Course added successfully!";
            header('Location: manage_courses.php');
            exit();
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

include 'header.php';
?>

<!-- ========== MAIN CONTAINER - WIDE LIKE ADMIN DASHBOARD ========== -->
<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">

    <!-- ========== PAGE HEADER - EXACTLY LIKE ADMIN DASHBOARD ========== -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 30px 35px; border-radius: 20px; margin-bottom: 35px; box-shadow: 0 15px 35px rgba(75,108,183,0.3);">
        <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
            <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; backdrop-filter: blur(10px);">
                <i class="fas fa-book-medical"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.3rem; margin: 0; font-weight: 700; letter-spacing: -0.5px;">Add New Course</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px; font-size: 1.1rem;">Create a new subject with teacher assignment</p>
            </div>
            <div style="display: flex; gap: 15px;">
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2);">
                    <i class="fas fa-shield-alt"></i> Admin
                </span>
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2);">
                    <i class="fas fa-clock"></i> <?php echo date('d M Y'); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- ========== NAVIGATION BUTTONS ========== -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
        <h2 style="color: var(--dark); font-size: 1.5rem; margin: 0;">Course Management</h2>
        <div style="display: flex; gap: 15px;">
            <a href="manage_courses.php"
                style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 14px 28px; border-radius: 40px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 10px; transition: all 0.3s; box-shadow: 0 10px 20px -5px rgba(75,108,183,0.4);"
                onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 15px 30px -5px rgba(75,108,183,0.5)';"
                onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 10px 20px -5px rgba(75,108,183,0.4)';">
                <i class="fas fa-list"></i> View All Courses
            </a>
        </div>
    </div>

    <!-- Error Message -->
    <?php if ($error): ?>
        <div style="background: #fee2e2; border-left: 6px solid #ef4444; color: #991b1b; padding: 18px 25px; border-radius: 14px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);">
            <i class="fas fa-exclamation-circle" style="font-size: 1.5rem;"></i>
            <div style="font-size: 1rem;"><?php echo $error; ?></div>
        </div>
    <?php endif; ?>

    <!-- ========== ADD COURSE FORM ========== -->
    <div style="background: white; border-radius: 28px; padding: 40px; box-shadow: 0 15px 35px -10px rgba(0,0,0,0.1);">

        <!-- Form Header with Steps -->
        <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 35px; padding-bottom: 25px; border-bottom: 2px solid #f1f5f9;">
            <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 18px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.8rem;">
                <i class="fas fa-graduation-cap"></i>
            </div>
            <div>
                <h2 style="color: var(--dark); font-size: 2rem; margin: 0; font-weight: 700;">Course Information</h2>
                <p style="color: var(--gray); margin-top: 5px; font-size: 1rem;">Fill in the details to create a new subject</p>
            </div>
        </div>

        <form method="POST" id="courseForm">
            <!-- Progress Steps Indicator -->
            <div style="display: flex; justify-content: space-between; margin-bottom: 40px; padding: 0 10px;">
                <div style="text-align: center; flex: 1;">
                    <div style="width: 40px; height: 40px; background: #4b6cb7; color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: bold;">1</div>
                    <div style="font-weight: 600; color: var(--dark);">Basic Info</div>
                </div>
                <div style="text-align: center; flex: 1;">
                    <div style="width: 40px; height: 40px; background: #e2e8f0; color: var(--gray); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: bold;">2</div>
                    <div style="color: var(--gray);">Teacher & Class</div>
                </div>
                <div style="text-align: center; flex: 1;">
                    <div style="width: 40px; height: 40px; background: #e2e8f0; color: var(--gray); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: bold;">3</div>
                    <div style="color: var(--gray);">Schedule</div>
                </div>
                <div style="text-align: center; flex: 1;">
                    <div style="width: 40px; height: 40px; background: #e2e8f0; color: var(--gray); border-radius: 50%; display: flex; align-items: center; justify-content: center; margin: 0 auto 10px; font-weight: bold;">4</div>
                    <div style="color: var(--gray);">Additional</div>
                </div>
            </div>

            <!-- Section 1: Basic Information -->
            <div style="background: #f8fafc; border-radius: 20px; padding: 30px; margin-bottom: 30px;">
                <h3 style="color: var(--dark); font-size: 1.3rem; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
                    <span style="width: 30px; height: 30px; background: #4b6cb7; color: white; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">1</span>
                    Basic Information
                </h3>

                <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 30px;">
                    <!-- Course Name -->
                    <div>
                        <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                            <i class="fas fa-heading" style="color: #4b6cb7;"></i> Course/Subject Name <span style="color: #ef4444;">*</span>
                        </label>
                        <input type="text" name="course_name"
                            value="<?php echo htmlspecialchars($_POST['course_name'] ?? ''); ?>"
                            placeholder="e.g., Mathematics, Physics, English Literature"
                            style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; transition: all 0.3s;"
                            onfocus="this.style.borderColor='#4b6cb7'; this.style.boxShadow='0 0 0 4px rgba(75,108,183,0.1)';"
                            onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';"
                            required>
                        <div style="margin-top: 8px; font-size: 0.85rem; color: var(--gray);">
                            <i class="fas fa-info-circle"></i> Example: Mathematics, Physics, Urdu, Islamiat
                        </div>
                    </div>

                    <!-- Course Code -->
                    <div>
                        <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                            <i class="fas fa-barcode" style="color: #4b6cb7;"></i> Course Code <span style="color: #ef4444;">*</span>
                        </label>
                        <input type="text" name="course_code"
                            value="<?php echo htmlspecialchars($_POST['course_code'] ?? ''); ?>"
                            placeholder="e.g., MATH101, PHY202"
                            style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; text-transform: uppercase;"
                            onfocus="this.style.borderColor='#4b6cb7'; this.style.boxShadow='0 0 0 4px rgba(75,108,183,0.1)';"
                            onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';"
                            required>
                        <div style="margin-top: 8px; font-size: 0.85rem; color: var(--gray);">
                            <i class="fas fa-info-circle"></i> Unique code for the subject
                        </div>
                    </div>
                </div>

                <!-- Description -->
                <div style="margin-top: 25px;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                        <i class="fas fa-file-alt" style="color: #4b6cb7;"></i> Course Description
                    </label>
                    <textarea name="description" rows="4"
                        placeholder="Write a brief description of the course..."
                        style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; resize: vertical;"><?php echo htmlspecialchars($_POST['description'] ?? ''); ?></textarea>
                </div>
            </div>

            <!-- Section 2: Teacher & Class -->
            <div style="background: #f8fafc; border-radius: 20px; padding: 30px; margin-bottom: 30px;">
                <h3 style="color: var(--dark); font-size: 1.3rem; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
                    <span style="width: 30px; height: 30px; background: #4b6cb7; color: white; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">2</span>
                    Teacher & Class Assignment
                </h3>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                    <!-- Class Selection -->
                    <div>
                        <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                            <i class="fas fa-graduation-cap" style="color: #4b6cb7;"></i> Class/Grade <span style="color: #ef4444;">*</span>
                        </label>
                        <select name="class_name" required
                            style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; background: white; cursor: pointer;">
                            <option value="">Select Class</option>
                            <optgroup label="School">
                                <option value="Class 1" <?php echo ($_POST['class_name'] ?? '') == 'Class 1' ? 'selected' : ''; ?>>Class 1</option>
                                <option value="Class 2" <?php echo ($_POST['class_name'] ?? '') == 'Class 2' ? 'selected' : ''; ?>>Class 2</option>
                                <option value="Class 3" <?php echo ($_POST['class_name'] ?? '') == 'Class 3' ? 'selected' : ''; ?>>Class 3</option>
                                <option value="Class 4" <?php echo ($_POST['class_name'] ?? '') == 'Class 4' ? 'selected' : ''; ?>>Class 4</option>
                                <option value="Class 5" <?php echo ($_POST['class_name'] ?? '') == 'Class 5' ? 'selected' : ''; ?>>Class 5</option>
                                <option value="Class 6" <?php echo ($_POST['class_name'] ?? '') == 'Class 6' ? 'selected' : ''; ?>>Class 6</option>
                                <option value="Class 7" <?php echo ($_POST['class_name'] ?? '') == 'Class 7' ? 'selected' : ''; ?>>Class 7</option>
                                <option value="Class 8" <?php echo ($_POST['class_name'] ?? '') == 'Class 8' ? 'selected' : ''; ?>>Class 8</option>
                                <option value="Class 9" <?php echo ($_POST['class_name'] ?? '') == 'Class 9' ? 'selected' : ''; ?>>Class 9</option>
                                <option value="Class 10" <?php echo ($_POST['class_name'] ?? '') == 'Class 10' ? 'selected' : ''; ?>>Class 10</option>
                            </optgroup>
                            <optgroup label="College">
                                <option value="First Year" <?php echo ($_POST['class_name'] ?? '') == 'First Year' ? 'selected' : ''; ?>>First Year (11th)</option>
                                <option value="Second Year" <?php echo ($_POST['class_name'] ?? '') == 'Second Year' ? 'selected' : ''; ?>>Second Year (12th)</option>
                            </optgroup>
                        </select>
                    </div>

                    <!-- Credits -->
                    <div>
                        <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                            <i class="fas fa-star" style="color: #4b6cb7;"></i> Credits
                        </label>
                        <select name="credits" style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem;">
                            <option value="1" <?php echo ($_POST['credits'] ?? '3') == '1' ? 'selected' : ''; ?>>1 Credit</option>
                            <option value="2" <?php echo ($_POST['credits'] ?? '3') == '2' ? 'selected' : ''; ?>>2 Credits</option>
                            <option value="3" <?php echo ($_POST['credits'] ?? '3') == '3' ? 'selected' : ''; ?>>3 Credits</option>
                            <option value="4" <?php echo ($_POST['credits'] ?? '3') == '4' ? 'selected' : ''; ?>>4 Credits</option>
                            <option value="5" <?php echo ($_POST['credits'] ?? '3') == '5' ? 'selected' : ''; ?>>5 Credits</option>
                            <option value="6" <?php echo ($_POST['credits'] ?? '3') == '6' ? 'selected' : ''; ?>>6 Credits</option>
                        </select>
                    </div>
                </div>

                <!-- Teacher Assignment -->
                <div style="margin-top: 25px;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                        <i class="fas fa-chalkboard-teacher" style="color: #4b6cb7;"></i> Assign Teacher
                    </label>
                    <select name="teacher_id" style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem;">
                        <option value="">-- Select Teacher (Optional) --</option>
                        <?php foreach ($teachers as $teacher): ?>
                            <option value="<?php echo $teacher['id']; ?>"
                                <?php echo ($_POST['teacher_id'] ?? '') == $teacher['id'] ? 'selected' : ''; ?>>
                                <?php
                                echo htmlspecialchars($teacher['full_name'] ?: $teacher['username']);
                                if ($teacher['email']) echo " - " . $teacher['email'];
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <div style="margin-top: 10px; display: flex; gap: 10px; flex-wrap: wrap;">
                        <?php if (empty($teachers)): ?>
                            <span style="color: #ef4444; font-size: 0.9rem;">
                                <i class="fas fa-exclamation-triangle"></i> No teachers found in the system.
                            </span>
                        <?php else: ?>
                            <span style="color: var(--gray); font-size: 0.9rem;">
                                <i class="fas fa-check-circle" style="color: #10b981;"></i> <?php echo count($teachers); ?> teachers available
                            </span>
                        <?php endif; ?>
                    </div>
                </div>
            </div>

            <!-- Section 3: Schedule Information -->
            <div style="background: #f8fafc; border-radius: 20px; padding: 30px; margin-bottom: 30px;">
                <h3 style="color: var(--dark); font-size: 1.3rem; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
                    <span style="width: 30px; height: 30px; background: #4b6cb7; color: white; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">3</span>
                    Schedule Information
                </h3>

                <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 20px;">
                    <!-- Days -->
                    <div>
                        <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                            <i class="fas fa-calendar-week" style="color: #4b6cb7;"></i> Days
                        </label>
                        <div style="display: flex; flex-direction: column; gap: 10px; background: white; padding: 15px; border-radius: 12px; border: 2px solid #e2e8f0;">
                            <?php
                            $days = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
                            $selected_days = isset($_POST['schedule_days']) ? $_POST['schedule_days'] : [];
                            foreach ($days as $day):
                            ?>
                                <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                                    <input type="checkbox" name="schedule_days[]" value="<?php echo $day; ?>"
                                        <?php echo in_array($day, $selected_days) ? 'checked' : ''; ?>
                                        style="width: 18px; height: 18px; cursor: pointer;">
                                    <span><?php echo $day; ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Time -->
                    <div>
                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                                <i class="fas fa-clock" style="color: #4b6cb7;"></i> Start Time
                            </label>
                            <input type="time" name="start_time"
                                value="<?php echo htmlspecialchars($_POST['start_time'] ?? ''); ?>"
                                style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        </div>
                        <div>
                            <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                                <i class="fas fa-clock" style="color: #4b6cb7;"></i> End Time
                            </label>
                            <input type="time" name="end_time"
                                value="<?php echo htmlspecialchars($_POST['end_time'] ?? ''); ?>"
                                style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        </div>
                    </div>

                    <!-- Room -->
                    <div>
                        <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                            <i class="fas fa-door-open" style="color: #4b6cb7;"></i> Room Number
                        </label>
                        <input type="text" name="room_number"
                            value="<?php echo htmlspecialchars($_POST['room_number'] ?? ''); ?>"
                            placeholder="e.g., Room 101, Lab 3"
                            style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                    </div>
                </div>
            </div>

            <!-- Section 4: Additional Information -->
            <div style="background: #f8fafc; border-radius: 20px; padding: 30px; margin-bottom: 30px;">
                <h3 style="color: var(--dark); font-size: 1.3rem; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
                    <span style="width: 30px; height: 30px; background: #4b6cb7; color: white; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 0.9rem;">4</span>
                    Additional Information
                </h3>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">
                    <!-- Prerequisites -->
                    <div>
                        <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                            <i class="fas fa-tasks" style="color: #4b6cb7;"></i> Prerequisites
                        </label>
                        <textarea name="prerequisites" rows="3"
                            placeholder="List any prerequisites for this course..."
                            style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px;"><?php echo htmlspecialchars($_POST['prerequisites'] ?? ''); ?></textarea>
                    </div>

                    <!-- Syllabus -->
                    <div>
                        <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                            <i class="fas fa-book" style="color: #4b6cb7;"></i> Syllabus / Topics
                        </label>
                        <textarea name="syllabus" rows="3"
                            placeholder="Enter main topics to be covered..."
                            style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px;"><?php echo htmlspecialchars($_POST['syllabus'] ?? ''); ?></textarea>
                    </div>
                </div>

                <!-- Status -->
                <div style="margin-top: 25px;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600; color: var(--dark);">
                        <i class="fas fa-toggle-on" style="color: #4b6cb7;"></i> Course Status
                    </label>
                    <div style="display: flex; gap: 30px; background: white; padding: 16px; border-radius: 14px; border: 2px solid #e2e8f0;">
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="radio" name="status" value="active" <?php echo ($_POST['status'] ?? 'active') == 'active' ? 'checked' : ''; ?>>
                            <span style="color: #10b981;"><i class="fas fa-check-circle"></i> Active</span>
                        </label>
                        <label style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="radio" name="status" value="inactive" <?php echo ($_POST['status'] ?? '') == 'inactive' ? 'checked' : ''; ?>>
                            <span style="color: #ef4444;"><i class="fas fa-ban"></i> Inactive</span>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Form Actions -->
            <div style="display: flex; gap: 20px; margin-top: 30px;">
                <button type="submit"
                    style="flex: 2; padding: 18px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; border-radius: 16px; font-weight: 600; font-size: 1.1rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 12px; transition: all 0.3s; box-shadow: 0 10px 20px -5px rgba(16,185,129,0.4);"
                    onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 15px 30px -5px rgba(16,185,129,0.5)';"
                    onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 10px 20px -5px rgba(16,185,129,0.4)';">
                    <i class="fas fa-save"></i> Create Course
                </button>

                <a href="manage_courses.php"
                    style="flex: 1; padding: 18px; background: #e2e8f0; color: var(--dark); border: none; border-radius: 16px; font-weight: 600; font-size: 1.1rem; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.3s;">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>

            <!-- Quick Tips -->
            <div style="margin-top: 30px; padding: 20px; background: #f0f9ff; border-radius: 16px; border-left: 5px solid #4b6cb7;">
                <h4 style="display: flex; align-items: center; gap: 8px; margin-bottom: 10px; color: #4b6cb7;">
                    <i class="fas fa-lightbulb"></i> Quick Tips
                </h4>
                <ul style="color: var(--gray); line-height: 1.8; margin-left: 20px;">
                    <li>Course code should be unique (e.g., MATH101, ENG102, PHY201)</li>
                    <li>You can assign a teacher later if not sure now</li>
                    <li>Schedule is optional - you can update later</li>
                    <li>Active courses will be visible to students for enrollment</li>
                </ul>
            </div>
        </form>
    </div>

    <!-- Teachers List Preview (if needed) -->
    <?php if (!empty($teachers)): ?>
        <div style="margin-top: 35px; background: white; border-radius: 20px; padding: 25px;">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 20px;">
                <i class="fas fa-chalkboard-teacher" style="color: #4b6cb7; font-size: 1.5rem;"></i>
                <h3 style="color: var(--dark); font-size: 1.3rem; margin: 0;">Available Teachers (<?php echo count($teachers); ?>)</h3>
            </div>
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 15px;">
                <?php foreach (array_slice($teachers, 0, 6) as $teacher): ?>
                    <div style="background: #f8fafc; padding: 12px; border-radius: 12px; display: flex; align-items: center; gap: 10px;">
                        <div style="width: 35px; height: 35px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 8px; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                            <?php echo strtoupper(substr($teacher['full_name'] ?: $teacher['username'], 0, 1)); ?>
                        </div>
                        <div style="flex: 1;">
                            <div style="font-weight: 600; font-size: 0.9rem;"><?php echo htmlspecialchars($teacher['full_name'] ?: $teacher['username']); ?></div>
                            <?php if ($teacher['email']): ?>
                                <div style="font-size: 0.8rem; color: var(--gray);"><?php echo $teacher['email']; ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
                <?php if (count($teachers) > 6): ?>
                    <div style="background: #f8fafc; padding: 12px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: var(--gray);">
                        +<?php echo count($teachers) - 6; ?> more teachers
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

</div>

<script>
    // Auto-uppercase course code
    document.querySelector('input[name="course_code"]').addEventListener('input', function(e) {
        this.value = this.value.toUpperCase();
    });

    // Form validation
    document.getElementById('courseForm').addEventListener('submit', function(e) {
        const courseName = document.querySelector('input[name="course_name"]').value.trim();
        const courseCode = document.querySelector('input[name="course_code"]').value.trim();
        const className = document.querySelector('select[name="class_name"]').value;

        if (!courseName) {
            e.preventDefault();
            alert('Please enter course name');
            return;
        }

        if (!courseCode) {
            e.preventDefault();
            alert('Please enter course code');
            return;
        }

        if (!className) {
            e.preventDefault();
            alert('Please select a class');
            return;
        }
    });

    // Preview selected days
    document.querySelectorAll('input[name="schedule_days[]"]').forEach(checkbox => {
        checkbox.addEventListener('change', function() {
            const selected = Array.from(document.querySelectorAll('input[name="schedule_days[]"]:checked'))
                .map(cb => cb.value);
            console.log('Selected days:', selected);
        });
    });
</script>

<?php include 'footer.php'; ?>