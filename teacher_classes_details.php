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
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");

    // Class Notes
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS class_notes (
            id INT PRIMARY KEY AUTO_INCREMENT,
            class_id INT NOT NULL,
            teacher_id INT NOT NULL,
            title VARCHAR(200) NOT NULL,
            description TEXT,
            file_path VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (class_id) REFERENCES teacher_classes(id) ON DELETE CASCADE,
            FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");

    // Class Videos
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS class_videos (
            id INT PRIMARY KEY AUTO_INCREMENT,
            class_id INT NOT NULL,
            teacher_id INT NOT NULL,
            title VARCHAR(200) NOT NULL,
            description TEXT,
            video_url VARCHAR(500),
            video_type ENUM('youtube', 'vimeo', 'upload') DEFAULT 'youtube',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (class_id) REFERENCES teacher_classes(id) ON DELETE CASCADE,
            FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");

    // Class Assignments
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS class_assignments (
            id INT PRIMARY KEY AUTO_INCREMENT,
            class_id INT NOT NULL,
            teacher_id INT NOT NULL,
            title VARCHAR(200) NOT NULL,
            description TEXT,
            due_date DATETIME,
            total_marks INT DEFAULT 100,
            file_path VARCHAR(500),
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (class_id) REFERENCES teacher_classes(id) ON DELETE CASCADE,
            FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");

    // Class Homework
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS class_homework (
            id INT PRIMARY KEY AUTO_INCREMENT,
            class_id INT NOT NULL,
            teacher_id INT NOT NULL,
            title VARCHAR(200) NOT NULL,
            description TEXT,
            due_date DATE,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (class_id) REFERENCES teacher_classes(id) ON DELETE CASCADE,
            FOREIGN KEY (teacher_id) REFERENCES users(id) ON DELETE CASCADE
        )
    ");
} catch (Exception $e) {
    // Ignore errors if tables already exist
}


// here  add all delete functions 
// ========== HANDLE DELETE NOTE ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_note_id'])) {
    $note_id = $_POST['delete_note_id'];
    $class_id = $_POST['class_id'];

    try {
        // First get the file path to delete the file
        $stmt = $pdo->prepare("SELECT file_path FROM class_notes WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$note_id, $teacher_id]);
        $note = $stmt->fetch();

        if ($note && $note['file_path'] && file_exists($note['file_path'])) {
            unlink($note['file_path']);
        }

        $stmt = $pdo->prepare("DELETE FROM class_notes WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$note_id, $teacher_id]);

        $success = "Note deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting note: " . $e->getMessage();
    }
}

// ========== HANDLE DELETE VIDEO ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_video_id'])) {
    $video_id = $_POST['delete_video_id'];
    $class_id = $_POST['class_id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM class_videos WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$video_id, $teacher_id]);
        $success = "Video deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting video: " . $e->getMessage();
    }
}

// ========== HANDLE DELETE ASSIGNMENT ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_assignment_id'])) {
    $assignment_id = $_POST['delete_assignment_id'];
    $class_id = $_POST['class_id'];

    try {
        // First get the file path to delete the file
        $stmt = $pdo->prepare("SELECT file_path FROM class_assignments WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$assignment_id, $teacher_id]);
        $assignment = $stmt->fetch();

        if ($assignment && $assignment['file_path'] && file_exists($assignment['file_path'])) {
            unlink($assignment['file_path']);
        }

        $stmt = $pdo->prepare("DELETE FROM class_assignments WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$assignment_id, $teacher_id]);

        $success = "Assignment deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting assignment: " . $e->getMessage();
    }
}

// ========== HANDLE DELETE HOMEWORK ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_homework_id'])) {
    $homework_id = $_POST['delete_homework_id'];
    $class_id = $_POST['class_id'];

    try {
        $stmt = $pdo->prepare("DELETE FROM class_homework WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$homework_id, $teacher_id]);
        $success = "Homework deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting homework: " . $e->getMessage();
    }
}

// here end  add all delete functions 




// ========== HANDLE ADD NOTE ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_note'])) {
    $class_id = $_POST['class_id'];
    $title = trim($_POST['note_title']);
    $description = trim($_POST['note_description']);

    $file_path = '';
    if (isset($_FILES['note_file']) && $_FILES['note_file']['error'] == 0) {
        $allowed = ['pdf', 'doc', 'docx', 'ppt', 'pptx', 'txt'];
        $filename = $_FILES['note_file']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_filename = 'note_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_path = 'uploads/notes/' . $new_filename;

            if (!is_dir('uploads/notes')) {
                mkdir('uploads/notes', 0777, true);
            }

            if (move_uploaded_file($_FILES['note_file']['tmp_name'], $upload_path)) {
                $file_path = $upload_path;
            }
        }
    }

    if (!empty($title)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO class_notes (class_id, teacher_id, title, description, file_path) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$class_id, $teacher_id, $title, $description, $file_path]);
            $success = "Note added successfully!";
        } catch (Exception $e) {
            $error = "Error adding note: " . $e->getMessage();
        }
    }
}

// ========== HANDLE ADD VIDEO ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_video'])) {
    $class_id = $_POST['class_id'];
    $title = trim($_POST['video_title']);
    $description = trim($_POST['video_description']);
    $video_url = trim($_POST['video_url']);
    $video_type = $_POST['video_type'];

    if (!empty($title) && !empty($video_url)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO class_videos (class_id, teacher_id, title, description, video_url, video_type) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$class_id, $teacher_id, $title, $description, $video_url, $video_type]);
            $success = "Video added successfully!";
        } catch (Exception $e) {
            $error = "Error adding video: " . $e->getMessage();
        }
    }
}

// ========== HANDLE ADD ASSIGNMENT ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_assignment'])) {
    $class_id = $_POST['class_id'];
    $title = trim($_POST['assignment_title']);
    $description = trim($_POST['assignment_description']);
    $due_date = $_POST['due_date'];
    $total_marks = $_POST['total_marks'];

    $file_path = '';
    if (isset($_FILES['assignment_file']) && $_FILES['assignment_file']['error'] == 0) {
        $allowed = ['pdf', 'doc', 'docx', 'txt'];
        $filename = $_FILES['assignment_file']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_filename = 'assignment_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_path = 'uploads/assignments/' . $new_filename;

            if (!is_dir('uploads/assignments')) {
                mkdir('uploads/assignments', 0777, true);
            }

            if (move_uploaded_file($_FILES['assignment_file']['tmp_name'], $upload_path)) {
                $file_path = $upload_path;
            }
        }
    }

    if (!empty($title)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO class_assignments (class_id, teacher_id, title, description, due_date, total_marks, file_path) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$class_id, $teacher_id, $title, $description, $due_date, $total_marks, $file_path]);
            $success = "Assignment added successfully!";
        } catch (Exception $e) {
            $error = "Error adding assignment: " . $e->getMessage();
        }
    }
}




// ========== HANDLE DELETE NOTE ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['delete_note_id'])) {
    $note_id = $_POST['delete_note_id'];
    $class_id = $_POST['class_id'];

    try {
        // First get the file path to delete the file
        $stmt = $pdo->prepare("SELECT file_path FROM class_notes WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$note_id, $teacher_id]);
        $note = $stmt->fetch();

        if ($note && $note['file_path'] && file_exists($note['file_path'])) {
            unlink($note['file_path']); // Delete the file
        }

        // Delete the note from database
        $stmt = $pdo->prepare("DELETE FROM class_notes WHERE id = ? AND teacher_id = ?");
        $stmt->execute([$note_id, $teacher_id]);

        $success = "Note deleted successfully!";
    } catch (Exception $e) {
        $error = "Error deleting note: " . $e->getMessage();
    }
}






// ========== HANDLE ADD HOMEWORK ==========
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_homework'])) {
    $class_id = $_POST['class_id'];
    $title = trim($_POST['homework_title']);
    $description = trim($_POST['homework_description']);
    $due_date = $_POST['homework_due_date'];

    if (!empty($title)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO class_homework (class_id, teacher_id, title, description, due_date) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$class_id, $teacher_id, $title, $description, $due_date]);
            $success = "Homework added successfully!";
        } catch (Exception $e) {
            $error = "Error adding homework: " . $e->getMessage();
        }
    }
}

// ========== FETCH TEACHER'S CLASSES ==========
$classes = [];
try {
    // First check if admin has assigned any classes
    $stmt = $pdo->prepare("
        SELECT * FROM teacher_classes 
        WHERE teacher_id = ? AND status = 'active'
        ORDER BY class_name, subject_name
    ");
    $stmt->execute([$teacher_id]);
    $assigned_classes = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Also get classes added by teacher themselves
    $stmt = $pdo->prepare("
        SELECT * FROM teacher_classes 
        WHERE teacher_id = ? AND status = 'active'
        ORDER BY class_name, subject_name
    ");
    $stmt->execute([$teacher_id]);
    $classes = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $error = "Error fetching classes: " . $e->getMessage();
}

// ========== FETCH MATERIALS FOR EACH CLASS ==========
$class_notes = [];
$class_videos = [];
$class_assignments = [];
$class_homework = [];

foreach ($classes as $class) {
    $class_id = $class['id'];

    // Get notes
    $stmt = $pdo->prepare("SELECT * FROM class_notes WHERE class_id = ? ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$class_id]);
    $class_notes[$class_id] = $stmt->fetchAll();

    // Get videos
    $stmt = $pdo->prepare("SELECT * FROM class_videos WHERE class_id = ? ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$class_id]);
    $class_videos[$class_id] = $stmt->fetchAll();

    // Get assignments
    $stmt = $pdo->prepare("SELECT * FROM class_assignments WHERE class_id = ? ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$class_id]);
    $class_assignments[$class_id] = $stmt->fetchAll();

    // Get homework
    $stmt = $pdo->prepare("SELECT * FROM class_homework WHERE class_id = ? ORDER BY created_at DESC LIMIT 3");
    $stmt->execute([$class_id]);
    $class_homework[$class_id] = $stmt->fetchAll();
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
                <h1 style="font-size: 2.3rem; margin: 0; font-weight: 700; letter-spacing: -0.5px;">My Classes</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px; font-size: 1.1rem;">Manage your classes, notes, videos, assignments and homework</p>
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
        <div style="background: #d1fae5; border-left: 6px solid #10b981; color: #065f46; padding: 18px 25px; border-radius: 14px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);">
            <i class="fas fa-check-circle" style="font-size: 1.5rem;"></i>
            <div><?php echo $success; ?></div>
        </div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div style="background: #fee2e2; border-left: 6px solid #ef4444; color: #991b1b; padding: 18px 25px; border-radius: 14px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);">
            <i class="fas fa-exclamation-circle" style="font-size: 1.5rem;"></i>
            <div><?php echo $error; ?></div>
        </div>
    <?php endif; ?>

    <!-- ========== CLASSES LIST ========== -->
    <?php if (empty($classes)): ?>
        <div style="text-align: center; padding: 80px; background: white; border-radius: 24px;">
            <i class="fas fa-chalkboard" style="font-size: 5rem; color: #cbd5e1; margin-bottom: 20px;"></i>
            <h3 style="font-size: 1.8rem; color: var(--dark); margin-bottom: 10px;">No Classes Found</h3>
            <p style="color: var(--gray); margin-bottom: 20px;">You haven't been assigned any classes yet.</p>
            <a href="add_class.php" style="display: inline-block; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 14px 30px; border-radius: 40px; text-decoration: none; font-weight: 600;">
                <i class="fas fa-plus-circle"></i> Request New Class
            </a>
        </div>
    <?php else: ?>
        <?php foreach ($classes as $class): ?>
            <!-- ========== CLASS CARD ========== -->
            <div style="background: white; border-radius: 28px; padding: 30px; box-shadow: 0 15px 35px -10px rgba(0,0,0,0.1); margin-bottom: 40px;">
                <!-- Class Header -->
                <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 30px; padding-bottom: 25px; border-bottom: 2px solid #f1f5f9; flex-wrap: wrap;">
                    <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 20px; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                        <?php echo substr($class['class_name'], -2); ?>
                    </div>
                    <div style="flex: 1;">
                        <h2 style="font-size: 1.8rem; margin-bottom: 5px;"><?php echo $class['subject_name']; ?></h2>
                        <div style="display: flex; gap: 20px; flex-wrap: wrap; color: var(--gray);">
                            <span><i class="fas fa-graduation-cap"></i> <?php echo $class['class_name']; ?> <?php echo $class['section'] ? '- ' . $class['section'] : ''; ?></span>
                            <?php if ($class['room_number']): ?>
                                <span><i class="fas fa-door-open"></i> <?php echo $class['room_number']; ?></span>
                            <?php endif; ?>
                            <?php if ($class['schedule_days']): ?>
                                <span><i class="fas fa-calendar-week"></i> <?php echo $class['schedule_days']; ?></span>
                            <?php endif; ?>
                            <?php if ($class['start_time']): ?>
                                <span><i class="fas fa-clock"></i> <?php echo date('h:i A', strtotime($class['start_time'])); ?></span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>

                <!-- Action Buttons Grid -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
                    <!-- Add Note Button -->
                    <button onclick="openModal('noteModal<?php echo $class['id']; ?>')" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 16px; padding: 20px; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 15px;">
                        <div style="width: 50px; height: 50px; background: #dbeafe; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 1.3rem;">
                            <i class="fas fa-file-alt"></i>
                        </div>
                        <div style="text-align: left;">
                            <h4 style="font-size: 1rem; margin-bottom: 3px;">Add Notes</h4>
                            <p style="color: var(--gray); font-size: 0.8rem;">Share study materials</p>
                        </div>
                    </button>

                    <!-- Add Video Button -->
                    <button onclick="openModal('videoModal<?php echo $class['id']; ?>')" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 16px; padding: 20px; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 15px;">
                        <div style="width: 50px; height: 50px; background: #fee2e2; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #991b1b; font-size: 1.3rem;">
                            <i class="fas fa-video"></i>
                        </div>
                        <div style="text-align: left;">
                            <h4 style="font-size: 1rem; margin-bottom: 3px;">Add Video</h4>
                            <p style="color: var(--gray); font-size: 0.8rem;">Share video lectures</p>
                        </div>
                    </button>

                    <!-- Add Assignment Button -->
                    <button onclick="openModal('assignmentModal<?php echo $class['id']; ?>')" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 16px; padding: 20px; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 15px;">
                        <div style="width: 50px; height: 50px; background: #fef3c7; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #92400e; font-size: 1.3rem;">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div style="text-align: left;">
                            <h4 style="font-size: 1rem; margin-bottom: 3px;">Add Assignment</h4>
                            <p style="color: var(--gray); font-size: 0.8rem;">Create new assignment</p>
                        </div>
                    </button>

                    <!-- Add Homework Button -->
                    <button onclick="openModal('homeworkModal<?php echo $class['id']; ?>')" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 16px; padding: 20px; cursor: pointer; transition: all 0.3s; display: flex; align-items: center; gap: 15px;">
                        <div style="width: 50px; height: 50px; background: #d1fae5; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #065f46; font-size: 1.3rem;">
                            <i class="fas fa-pencil-alt"></i>
                        </div>
                        <div style="text-align: left;">
                            <h4 style="font-size: 1rem; margin-bottom: 3px;">Add Homework</h4>
                            <p style="color: var(--gray); font-size: 0.8rem;">Assign homework tasks</p>
                        </div>
                    </button>
                </div>

                <!-- Materials Grid -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); gap: 25px;">
                    <!-- Notes Section -->
                    <div style="background: #f8fafc; border-radius: 20px; padding: 20px;">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                            <div style="width: 35px; height: 35px; background: #dbeafe; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #1e40af;">
                                <i class="fas fa-file-alt"></i>
                            </div>
                            <h4 style="font-size: 1.1rem;">Notes</h4>
                        </div>

                        <?php if (empty($class_notes[$class['id']])): ?>
                            <p style="color: var(--gray); font-size: 0.9rem; text-align: center; padding: 20px;">No notes yet</p>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <?php foreach ($class_notes[$class['id']] as $note): ?>
                                    <div style="display: flex; align-items: center; justify-content: space-between; background: white; padding: 12px; border-radius: 10px;">
                                        <div>
                                            <h5 style="font-size: 0.95rem; margin-bottom: 3px;"><?php echo $note['title']; ?></h5>
                                            <small style="color: var(--gray);"><?php echo date('d M', strtotime($note['created_at'])); ?></small>
                                        </div>
                                        <?php if ($note['file_path']): ?>
                                            <a href="<?php echo $note['file_path']; ?>" download style="background: #dbeafe; color: #1e40af; padding: 6px 12px; border-radius: 6px; text-decoration: none;">
                                                <i class="fas fa-download"></i>
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <a href="teacher_notes_view.php?id=<?php echo $class['id']; ?>" style="display: block; text-align: center; margin-top: 15px; color: #4b6cb7; text-decoration: none; font-size: 0.9rem;">
                            View All Notes <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <!-- Videos Section -->
                    <div style="background: #f8fafc; border-radius: 20px; padding: 20px;">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                            <div style="width: 35px; height: 35px; background: #fee2e2; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #991b1b;">
                                <i class="fas fa-video"></i>
                            </div>
                            <h4 style="font-size: 1.1rem;">Videos</h4>
                        </div>

                        <?php if (empty($class_videos[$class['id']])): ?>
                            <p style="color: var(--gray); font-size: 0.9rem; text-align: center; padding: 20px;">No videos yet</p>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <?php foreach ($class_videos[$class['id']] as $video): ?>
                                    <div style="display: flex; align-items: center; justify-content: space-between; background: white; padding: 12px; border-radius: 10px;">
                                        <div>
                                            <h5 style="font-size: 0.95rem; margin-bottom: 3px;"><?php echo $video['title']; ?></h5>
                                            <small style="color: var(--gray);"><?php echo date('d M', strtotime($video['created_at'])); ?></small>
                                        </div>
                                        <a href="<?php echo $video['video_url']; ?>" target="_blank" style="background: #fee2e2; color: #991b1b; padding: 6px 12px; border-radius: 6px; text-decoration: none;">
                                            <i class="fas fa-play"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <a href="teacher_videos_view.php?id=<?php echo $class['id']; ?>" style="display: block; text-align: center; margin-top: 15px; color: #4b6cb7; text-decoration: none; font-size: 0.9rem;">
                            View All Videos <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <!-- Assignments Section -->
                    <div style="background: #f8fafc; border-radius: 20px; padding: 20px;">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                            <div style="width: 35px; height: 35px; background: #fef3c7; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #92400e;">
                                <i class="fas fa-tasks"></i>
                            </div>
                            <h4 style="font-size: 1.1rem;">Assignments</h4>
                        </div>

                        <?php if (empty($class_assignments[$class['id']])): ?>
                            <p style="color: var(--gray); font-size: 0.9rem; text-align: center; padding: 20px;">No assignments yet</p>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <?php foreach ($class_assignments[$class['id']] as $assignment): ?>
                                    <div style="display: flex; align-items: center; justify-content: space-between; background: white; padding: 12px; border-radius: 10px;">
                                        <div>
                                            <h5 style="font-size: 0.95rem; margin-bottom: 3px;"><?php echo $assignment['title']; ?></h5>
                                            <small style="color: var(--gray);">Due: <?php echo date('d M', strtotime($assignment['due_date'])); ?></small>
                                        </div>
                                        <a href="view_assignment.php?id=<?php echo $assignment['id']; ?>" style="background: #fef3c7; color: #92400e; padding: 6px 12px; border-radius: 6px; text-decoration: none;">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <a href="teacher_assignments_view.php?id=<?php echo $class['id']; ?>" style="display: block; text-align: center; margin-top: 15px; color: #4b6cb7; text-decoration: none; font-size: 0.9rem;">
                            View All Assignments <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>

                    <!-- Homework Section -->
                    <div style="background: #f8fafc; border-radius: 20px; padding: 20px;">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 15px;">
                            <div style="width: 35px; height: 35px; background: #d1fae5; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #065f46;">
                                <i class="fas fa-pencil-alt"></i>
                            </div>
                            <h4 style="font-size: 1.1rem;">Homework</h4>
                        </div>

                        <?php if (empty($class_homework[$class['id']])): ?>
                            <p style="color: var(--gray); font-size: 0.9rem; text-align: center; padding: 20px;">No homework yet</p>
                        <?php else: ?>
                            <div style="display: flex; flex-direction: column; gap: 10px;">
                                <?php foreach ($class_homework[$class['id']] as $homework): ?>
                                    <div style="display: flex; align-items: center; justify-content: space-between; background: white; padding: 12px; border-radius: 10px;">
                                        <div>
                                            <h5 style="font-size: 0.95rem; margin-bottom: 3px;"><?php echo $homework['title']; ?></h5>
                                            <small style="color: var(--gray);">Due: <?php echo date('d M', strtotime($homework['due_date'])); ?></small>
                                        </div>
                                        <a href="view_homework.php?id=<?php echo $homework['id']; ?>" style="background: #d1fae5; color: #065f46; padding: 6px 12px; border-radius: 6px; text-decoration: none;">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <a href="teacher_homework_view.php?id=<?php echo $class['id']; ?>" style="display: block; text-align: center; margin-top: 15px; color: #4b6cb7; text-decoration: none; font-size: 0.9rem;">
                            View All Homework <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>

            <!-- ========== MODALS FOR EACH CLASS ========== -->

            <!-- Note Modal -->
            <div id="noteModal<?php echo $class['id']; ?>" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                <div style="background: white; border-radius: 24px; width: 90%; max-width: 500px; max-height: 90vh; overflow-y: auto; padding: 30px;">
                    <h3 style="font-size: 1.5rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-file-alt" style="color: #4b6cb7;"></i> Add Notes for <?php echo $class['subject_name']; ?>
                    </h3>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Note Title</label>
                            <input type="text" name="note_title" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Description (Optional)</label>
                            <textarea name="note_description" rows="3" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;"></textarea>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Upload File</label>
                            <input type="file" name="note_file" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px; background: #f8fafc;">
                        </div>

                        <div style="display: flex; gap: 15px;">
                            <button type="submit" name="add_note" style="flex: 2; padding: 14px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                                Add Note
                            </button>
                            <button type="button" onclick="closeModal('noteModal<?php echo $class['id']; ?>')" style="flex: 1; padding: 14px; background: #e2e8f0; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Video Modal -->
            <div id="videoModal<?php echo $class['id']; ?>" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                <div style="background: white; border-radius: 24px; width: 90%; max-width: 500px; max-height: 90vh; overflow-y: auto; padding: 30px;">
                    <h3 style="font-size: 1.5rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-video" style="color: #4b6cb7;"></i> Add Video for <?php echo $class['subject_name']; ?>
                    </h3>

                    <form method="POST">
                        <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Video Title</label>
                            <input type="text" name="video_title" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Description (Optional)</label>
                            <textarea name="video_description" rows="3" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;"></textarea>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Video Type</label>
                            <select name="video_type" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                                <option value="youtube">YouTube</option>
                                <option value="vimeo">Vimeo</option>
                            </select>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Video URL</label>
                            <input type="url" name="video_url" required placeholder="https://www.youtube.com/watch?v=..." style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        </div>

                        <div style="display: flex; gap: 15px;">
                            <button type="submit" name="add_video" style="flex: 2; padding: 14px; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                                Add Video
                            </button>
                            <button type="button" onclick="closeModal('videoModal<?php echo $class['id']; ?>')" style="flex: 1; padding: 14px; background: #e2e8f0; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Assignment Modal -->
            <div id="assignmentModal<?php echo $class['id']; ?>" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                <div style="background: white; border-radius: 24px; width: 90%; max-width: 500px; max-height: 90vh; overflow-y: auto; padding: 30px;">
                    <h3 style="font-size: 1.5rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-tasks" style="color: #4b6cb7;"></i> Add Assignment for <?php echo $class['subject_name']; ?>
                    </h3>

                    <form method="POST" enctype="multipart/form-data">
                        <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Assignment Title</label>
                            <input type="text" name="assignment_title" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Description</label>
                            <textarea name="assignment_description" rows="3" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;"></textarea>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Due Date & Time</label>
                            <input type="datetime-local" name="due_date" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Total Marks</label>
                            <input type="number" name="total_marks" value="100" min="1" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Attachment (Optional)</label>
                            <input type="file" name="assignment_file" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px; background: #f8fafc;">
                        </div>

                        <div style="display: flex; gap: 15px;">
                            <button type="submit" name="add_assignment" style="flex: 2; padding: 14px; background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                                Add Assignment
                            </button>
                            <button type="button" onclick="closeModal('assignmentModal<?php echo $class['id']; ?>')" style="flex: 1; padding: 14px; background: #e2e8f0; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Homework Modal -->
            <div id="homeworkModal<?php echo $class['id']; ?>" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
                <div style="background: white; border-radius: 24px; width: 90%; max-width: 500px; max-height: 90vh; overflow-y: auto; padding: 30px;">
                    <h3 style="font-size: 1.5rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-pencil-alt" style="color: #4b6cb7;"></i> Add Homework for <?php echo $class['subject_name']; ?>
                    </h3>

                    <form method="POST">
                        <input type="hidden" name="class_id" value="<?php echo $class['id']; ?>">

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Homework Title</label>
                            <input type="text" name="homework_title" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Description</label>
                            <textarea name="homework_description" rows="3" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;"></textarea>
                        </div>

                        <div style="margin-bottom: 20px;">
                            <label style="display: block; margin-bottom: 8px; font-weight: 600;">Due Date</label>
                            <input type="date" name="homework_due_date" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        </div>

                        <div style="display: flex; gap: 15px;">
                            <button type="submit" name="add_homework" style="flex: 2; padding: 14px; background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                                Add Homework
                            </button>
                            <button type="button" onclick="closeModal('homeworkModal<?php echo $class['id']; ?>')" style="flex: 1; padding: 14px; background: #e2e8f0; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                                Cancel
                            </button>
                        </div>
                    </form>
                </div>
            </div>

        <?php endforeach; ?>
    <?php endif; ?>

</div>

<script>
    function openModal(modalId) {
        document.getElementById(modalId).style.display = 'flex';
    }

    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        if (event.target.classList.contains('modal')) {
            event.target.style.display = 'none';
        }
    }
</script>

<?php include 'footer.php'; ?>