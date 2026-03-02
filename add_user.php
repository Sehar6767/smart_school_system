<?php
session_start();
// Check if admin is logged in
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$admin_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// ========== CHECK AND CREATE TABLES IF NOT EXISTS ==========
try {
    // Check if admin_logs table exists
    $logsTableCheck = $pdo->query("SHOW TABLES LIKE 'admin_logs'")->rowCount();

    if ($logsTableCheck == 0) {
        // Create admin_logs table
        $pdo->exec("
            CREATE TABLE admin_logs (
                id INT PRIMARY KEY AUTO_INCREMENT,
                admin_id INT NOT NULL,
                action VARCHAR(100) NOT NULL,
                details TEXT,
                timestamp DATETIME NOT NULL,
                INDEX idx_admin (admin_id),
                INDEX idx_timestamp (timestamp)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }

    // Check if students table exists
    $studentsTableCheck = $pdo->query("SHOW TABLES LIKE 'students'")->rowCount();

    if ($studentsTableCheck == 0) {
        // Create students table matching your existing structure
        $pdo->exec("
            CREATE TABLE students (
                id INT PRIMARY KEY AUTO_INCREMENT,
                parent_id INT NOT NULL,
                full_name VARCHAR(100) NOT NULL,
                class_name VARCHAR(50) NOT NULL,
                roll_number VARCHAR(20) UNIQUE NOT NULL,
                admission_number VARCHAR(30) UNIQUE,
                date_of_birth DATE,
                gender ENUM('male', 'female', 'other'),
                father_name VARCHAR(100),
                mother_name VARCHAR(100),
                phone VARCHAR(15),
                address TEXT,
                emergency_contact VARCHAR(15),
                blood_group VARCHAR(5),
                previous_school VARCHAR(100),
                academic_year VARCHAR(9),
                created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4
        ");
    }
} catch (Exception $e) {
    // Tables might already exist or other error - ignore
}

$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username_input = trim($_POST['username']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $full_name = trim($_POST['full_name']);
    $phone = trim($_POST['phone']);
    $status = $_POST['status'];

    // Student specific fields
    $student_class = trim($_POST['student_class'] ?? '');
    $student_age = trim($_POST['student_age'] ?? '');

    // Validation
    $errors = [];

    if (empty($username_input)) {
        $errors[] = "Username is required";
    }

    if (empty($email)) {
        $errors[] = "Email is required";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format";
    }

    if (empty($password)) {
        $errors[] = "Password is required";
    } elseif (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match";
    }

    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }

    // Validate student fields if role is student
    if ($role == 'student') {
        if (empty($student_class)) {
            $errors[] = "Class is required for student";
        }
        if (empty($student_age)) {
            $errors[] = "Age is required for student";
        } elseif (!is_numeric($student_age) || $student_age < 1 || $student_age > 100) {
            $errors[] = "Please enter a valid age (1-100)";
        }
    }

    // Check if username already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username_input]);
    if ($stmt->rowCount() > 0) {
        $errors[] = "Username already exists";
    }

    // Check if email already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->rowCount() > 0) {
        $errors[] = "Email already exists";
    }

    if (empty($errors)) {
        try {
            // Start transaction
            $pdo->beginTransaction();

            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);

            // Insert user
            $stmt = $pdo->prepare("
                INSERT INTO users (username, email, password, role, full_name, phone, status, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt->execute([
                $username_input,
                $email,
                $hashed_password,
                $role,
                $full_name,
                $phone,
                $status
            ]);

            $user_id = $pdo->lastInsertId();

            // If role is student, insert into students table
            if ($role == 'student') {
                // Generate roll number (you can customize this logic)
                $roll_number = 'STU' . str_pad($user_id, 4, '0', STR_PAD_LEFT);

                $stmt = $pdo->prepare("
                    INSERT INTO students (
                        parent_id, full_name, class_name, roll_number, 
                        admission_number, academic_year, created_at
                    ) VALUES (
                        ?, ?, ?, ?, ?, ?, NOW()
                    )
                ");
                $stmt->execute([
                    $admin_id, // Using admin as parent_id (you may want to change this)
                    $full_name,
                    $student_class,
                    $roll_number,
                    'ADM' . str_pad($user_id, 4, '0', STR_PAD_LEFT),
                    date('Y') . '-' . (date('Y') + 1)
                ]);
            }

            // Try to log the activity - if table doesn't exist, just continue
            try {
                $log_stmt = $pdo->prepare("
                    INSERT INTO admin_logs (admin_id, action, details, timestamp) 
                    VALUES (?, 'User Created', ?, NOW())
                ");
                $log_stmt->execute([
                    $admin_id,
                    "New user added: $username_input ($role)" . ($role == 'student' ? " - Class: $student_class" : "")
                ]);
            } catch (Exception $logError) {
                // If admin_logs table doesn't exist, just continue without logging
                // This prevents the error from stopping the user creation
            }

            $pdo->commit();

            $_SESSION['message'] = "User created successfully!";
            header('Location: manage_users.php');
            exit();
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

// Include header
include 'header.php';
?>

<!-- ========== MAIN CONTAINER - WIDE LIKE ADMIN DASHBOARD ========== -->
<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">

    <!-- ========== PAGE HEADER - EXACTLY LIKE ADMIN DASHBOARD ========== -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 30px 35px; border-radius: 20px; margin-bottom: 35px; box-shadow: 0 15px 35px rgba(75,108,183,0.3);">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; backdrop-filter: blur(10px);">
                <i class="fas fa-user-plus"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.3rem; margin: 0; font-weight: 700; letter-spacing: -0.5px;">Add New User</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px; font-size: 1.1rem;">Create a new user account in the system</p>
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

    <!-- Error Message -->
    <?php if ($error): ?>
        <div style="background: #fee2e2; border-left: 6px solid #ef4444; color: #991b1b; padding: 18px 25px; border-radius: 14px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);">
            <i class="fas fa-exclamation-circle" style="font-size: 1.5rem;"></i>
            <div style="font-size: 1rem;"><?php echo $error; ?></div>
        </div>
    <?php endif; ?>

    <!-- ========== ADD USER FORM - LIKE DASHBOARD CARDS ========== -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 35px;">

        <!-- Left Column - Form -->
        <div style="background: white; border-radius: 24px; padding: 35px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
            <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
                <div style="width: 55px; height: 55px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 16px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                    <i class="fas fa-user-edit"></i>
                </div>
                <div>
                    <h2 style="color: var(--dark); font-size: 1.8rem; margin: 0; font-weight: 700;">User Information</h2>
                    <p style="color: var(--gray); margin-top: 5px; font-size: 0.95rem;">Enter the details for the new user</p>
                </div>
            </div>

            <form method="POST" id="addUserForm">
                <!-- Account Information Section -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: var(--dark); font-size: 1.2rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <span style="width: 30px; height: 30px; background: #dbeafe; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 0.9rem;">1</span>
                        Account Information
                    </h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                        <div style="display: flex; flex-direction: column;">
                            <label style="margin-bottom: 10px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-user" style="color: #4b6cb7;"></i> Username <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="text" name="username"
                                value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                placeholder="Enter username"
                                style="width: 100%; padding: 16px 20px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; transition: all 0.3s; background: #f8fafc;"
                                onfocus="this.style.borderColor='#4b6cb7'; this.style.boxShadow='0 0 0 4px rgba(75,108,183,0.1)';"
                                onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';"
                                required>
                        </div>

                        <div style="display: flex; flex-direction: column;">
                            <label style="margin-bottom: 10px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-envelope" style="color: #4b6cb7;"></i> Email <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="email" name="email"
                                value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                                placeholder="Enter email address"
                                style="width: 100%; padding: 16px 20px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; transition: all 0.3s; background: #f8fafc;"
                                onfocus="this.style.borderColor='#4b6cb7'; this.style.boxShadow='0 0 0 4px rgba(75,108,183,0.1)';"
                                onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';"
                                required>
                        </div>
                    </div>
                </div>

                <!-- Password Section -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: var(--dark); font-size: 1.2rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <span style="width: 30px; height: 30px; background: #dbeafe; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 0.9rem;">2</span>
                        Password
                    </h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                        <div style="display: flex; flex-direction: column;">
                            <label style="margin-bottom: 10px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-lock" style="color: #4b6cb7;"></i> Password <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="password" name="password"
                                placeholder="••••••••"
                                style="width: 100%; padding: 16px 20px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; transition: all 0.3s; background: #f8fafc;"
                                onfocus="this.style.borderColor='#4b6cb7'; this.style.boxShadow='0 0 0 4px rgba(75,108,183,0.1)';"
                                onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';"
                                required>
                            <small style="color: var(--gray); margin-top: 6px; font-size: 0.8rem;">Minimum 6 characters</small>
                        </div>

                        <div style="display: flex; flex-direction: column;">
                            <label style="margin-bottom: 10px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-lock" style="color: #4b6cb7;"></i> Confirm Password <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="password" name="confirm_password"
                                placeholder="••••••••"
                                style="width: 100%; padding: 16px 20px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; transition: all 0.3s; background: #f8fafc;"
                                onfocus="this.style.borderColor='#4b6cb7'; this.style.boxShadow='0 0 0 4px rgba(75,108,183,0.1)';"
                                onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';"
                                required>
                        </div>
                    </div>
                </div>

                <!-- Personal Information Section -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: var(--dark); font-size: 1.2rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <span style="width: 30px; height: 30px; background: #dbeafe; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 0.9rem;">3</span>
                        Personal Information
                    </h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                        <div style="display: flex; flex-direction: column;">
                            <label style="margin-bottom: 10px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-id-card" style="color: #4b6cb7;"></i> Full Name <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="text" name="full_name"
                                value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                                placeholder="Enter full name"
                                style="width: 100%; padding: 16px 20px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; transition: all 0.3s; background: #f8fafc;"
                                onfocus="this.style.borderColor='#4b6cb7'; this.style.boxShadow='0 0 0 4px rgba(75,108,183,0.1)';"
                                onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';"
                                required>
                        </div>

                        <div style="display: flex; flex-direction: column;">
                            <label style="margin-bottom: 10px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-phone" style="color: #4b6cb7;"></i> Phone Number
                            </label>
                            <input type="tel" name="phone"
                                value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>"
                                placeholder="03XX XXXXXXX"
                                style="width: 100%; padding: 16px 20px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; transition: all 0.3s; background: #f8fafc;"
                                onfocus="this.style.borderColor='#4b6cb7'; this.style.boxShadow='0 0 0 4px rgba(75,108,183,0.1)';"
                                onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                        </div>
                    </div>
                </div>

                <!-- Role & Status Section -->
                <div style="margin-bottom: 30px;">
                    <h3 style="color: var(--dark); font-size: 1.2rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <span style="width: 30px; height: 30px; background: #dbeafe; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 0.9rem;">4</span>
                        Role & Status
                    </h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                        <div style="display: flex; flex-direction: column;">
                            <label style="margin-bottom: 10px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-user-tag" style="color: #4b6cb7;"></i> User Role <span style="color: #ef4444;">*</span>
                            </label>
                            <select name="role" id="roleSelect"
                                style="width: 100%; padding: 16px 20px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; background: #f8fafc; cursor: pointer;">
                                <option value="student" <?php echo ($_POST['role'] ?? '') == 'student' ? 'selected' : ''; ?>>Student</option>
                                <option value="parent" <?php echo ($_POST['role'] ?? '') == 'parent' ? 'selected' : ''; ?>>Parent</option>
                                <option value="teacher" <?php echo ($_POST['role'] ?? '') == 'teacher' ? 'selected' : ''; ?>>Teacher</option>
                                <option value="admin" <?php echo ($_POST['role'] ?? '') == 'admin' ? 'selected' : ''; ?>>Admin</option>
                            </select>
                        </div>

                        <div style="display: flex; flex-direction: column;">
                            <label style="margin-bottom: 10px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-circle" style="color: #4b6cb7;"></i> Account Status <span style="color: #ef4444;">*</span>
                            </label>
                            <select name="status"
                                style="width: 100%; padding: 16px 20px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; background: #f8fafc; cursor: pointer;">
                                <option value="active" <?php echo ($_POST['status'] ?? '') == 'active' ? 'selected' : ''; ?>>Active</option>
                                <option value="inactive" <?php echo ($_POST['status'] ?? '') == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="blocked" <?php echo ($_POST['status'] ?? '') == 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                            </select>
                        </div>
                    </div>
                </div>

                <!-- Student Specific Fields (Hidden by default) -->
                <div id="studentFields" style="margin-bottom: 30px; display: <?php echo ($_POST['role'] ?? '') == 'student' ? 'block' : 'none'; ?>;">
                    <h3 style="color: var(--dark); font-size: 1.2rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                        <span style="width: 30px; height: 30px; background: #dbeafe; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 0.9rem;">5</span>
                        Student Information
                    </h3>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                        <div style="display: flex; flex-direction: column;">
                            <label style="margin-bottom: 10px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-graduation-cap" style="color: #4b6cb7;"></i> Class <span style="color: #ef4444;">*</span>
                            </label>
                            <select name="student_class"
                                style="width: 100%; padding: 16px 20px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; background: #f8fafc; cursor: pointer;">
                                <option value="">Select Class</option>
                                <option value="Class 1" <?php echo ($_POST['student_class'] ?? '') == 'Class 1' ? 'selected' : ''; ?>>Class 1</option>
                                <option value="Class 2" <?php echo ($_POST['student_class'] ?? '') == 'Class 2' ? 'selected' : ''; ?>>Class 2</option>
                                <option value="Class 3" <?php echo ($_POST['student_class'] ?? '') == 'Class 3' ? 'selected' : ''; ?>>Class 3</option>
                                <option value="Class 4" <?php echo ($_POST['student_class'] ?? '') == 'Class 4' ? 'selected' : ''; ?>>Class 4</option>
                                <option value="Class 5" <?php echo ($_POST['student_class'] ?? '') == 'Class 5' ? 'selected' : ''; ?>>Class 5</option>
                                <option value="Class 6" <?php echo ($_POST['student_class'] ?? '') == 'Class 6' ? 'selected' : ''; ?>>Class 6</option>
                                <option value="Class 7" <?php echo ($_POST['student_class'] ?? '') == 'Class 7' ? 'selected' : ''; ?>>Class 7</option>
                                <option value="Class 8" <?php echo ($_POST['student_class'] ?? '') == 'Class 8' ? 'selected' : ''; ?>>Class 8</option>
                                <option value="Class 9" <?php echo ($_POST['student_class'] ?? '') == 'Class 9' ? 'selected' : ''; ?>>Class 9</option>
                                <option value="Class 10" <?php echo ($_POST['student_class'] ?? '') == 'Class 10' ? 'selected' : ''; ?>>Class 10</option>
                            </select>
                        </div>

                        <div style="display: flex; flex-direction: column;">
                            <label style="margin-bottom: 10px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-birthday-cake" style="color: #4b6cb7;"></i> Age <span style="color: #ef4444;">*</span>
                            </label>
                            <input type="number" name="student_age"
                                value="<?php echo htmlspecialchars($_POST['student_age'] ?? ''); ?>"
                                placeholder="Enter age"
                                min="1" max="100"
                                style="width: 100%; padding: 16px 20px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem; transition: all 0.3s; background: #f8fafc;"
                                onfocus="this.style.borderColor='#4b6cb7'; this.style.boxShadow='0 0 0 4px rgba(75,108,183,0.1)';"
                                onblur="this.style.borderColor='#e2e8f0'; this.style.boxShadow='none';">
                        </div>
                    </div>
                </div>

                <!-- Form Actions -->
                <div style="display: flex; gap: 20px; margin-top: 20px; padding-top: 20px; border-top: 2px solid #f1f5f9;">
                    <button type="submit"
                        style="flex: 1; padding: 18px 30px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; border-radius: 16px; font-weight: 600; font-size: 1.1rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 12px; transition: all 0.3s; box-shadow: 0 10px 20px -5px rgba(16,185,129,0.4);"
                        onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 15px 30px -5px rgba(16,185,129,0.5)';"
                        onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 10px 20px -5px rgba(16,185,129,0.4)';">
                        <i class="fas fa-save"></i> Create User
                    </button>

                    <a href="manage_users.php"
                        style="padding: 18px 40px; background: #e2e8f0; color: var(--dark); border: none; border-radius: 16px; font-weight: 600; font-size: 1.1rem; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 12px; transition: all 0.3s;"
                        onmouseover="this.style.background='#cbd5e1'; this.style.transform='translateY(-3px)';"
                        onmouseout="this.style.background='#e2e8f0'; this.style.transform='translateY(0)';">
                        <i class="fas fa-times"></i> Cancel
                    </a>
                </div>
            </form>
        </div>

        <!-- Right Column - Info & Preview -->
        <div style="display: flex; flex-direction: column; gap: 35px;">
            <!-- Role Information Card -->
            <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
                    <div style="width: 45px; height: 45px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem;">
                        <i class="fas fa-info-circle"></i>
                    </div>
                    <div>
                        <h3 style="color: var(--dark); font-size: 1.3rem; margin: 0; font-weight: 700;">Role Information</h3>
                        <p style="color: var(--gray); margin-top: 5px; font-size: 0.85rem;">User roles and permissions</p>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 20px;">
                    <!-- Student Role -->
                    <div style="display: flex; align-items: center; gap: 15px; padding: 15px; background: #f8fafc; border-radius: 16px; border-left: 5px solid #4b6cb7;">
                        <div style="width: 45px; height: 45px; background: #dbeafe; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 1.3rem;">
                            <i class="fas fa-user-graduate"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="font-size: 1rem; margin-bottom: 5px; font-weight: 600;">Student</h4>
                            <p style="color: var(--gray); font-size: 0.8rem; margin: 0;">Can view courses, submit assignments, check results. Requires Class and Age.</p>
                        </div>
                    </div>

                    <!-- Parent Role -->
                    <div style="display: flex; align-items: center; gap: 15px; padding: 15px; background: #f8fafc; border-radius: 16px; border-left: 5px solid #10b981;">
                        <div style="width: 45px; height: 45px; background: #d1fae5; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #065f46; font-size: 1.3rem;">
                            <i class="fas fa-users"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="font-size: 1rem; margin-bottom: 5px; font-weight: 600;">Parent</h4>
                            <p style="color: var(--gray); font-size: 0.8rem; margin: 0;">Can view children's progress, fee status</p>
                        </div>
                    </div>

                    <!-- Teacher Role -->
                    <div style="display: flex; align-items: center; gap: 15px; padding: 15px; background: #f8fafc; border-radius: 16px; border-left: 5px solid #f59e0b;">
                        <div style="width: 45px; height: 45px; background: #fef3c7; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #92400e; font-size: 1.3rem;">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="font-size: 1rem; margin-bottom: 5px; font-weight: 600;">Teacher</h4>
                            <p style="color: var(--gray); font-size: 0.8rem; margin: 0;">Can manage courses, assignments, grades</p>
                        </div>
                    </div>

                    <!-- Admin Role -->
                    <div style="display: flex; align-items: center; gap: 15px; padding: 15px; background: #f8fafc; border-radius: 16px; border-left: 5px solid #8b5cf6;">
                        <div style="width: 45px; height: 45px; background: #ede9fe; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #5b21b6; font-size: 1.3rem;">
                            <i class="fas fa-crown"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="font-size: 1rem; margin-bottom: 5px; font-weight: 600;">Admin</h4>
                            <p style="color: var(--gray); font-size: 0.8rem; margin: 0;">Full system access, can manage all users and settings</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Password Requirements Card -->
            <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f1f5f9;">
                    <div style="width: 45px; height: 45px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem;">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div>
                        <h3 style="color: var(--dark); font-size: 1.3rem; margin: 0; font-weight: 700;">Password Requirements</h3>
                        <p style="color: var(--gray); margin-top: 5px; font-size: 0.85rem;">Security guidelines</p>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 12px;">
                    <div style="display: flex; align-items: center; gap: 12px; padding: 12px; background: #f8fafc; border-radius: 12px;">
                        <span style="width: 24px; height: 24px; background: #dbeafe; border-radius: 6px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 0.8rem;">
                            <i class="fas fa-check"></i>
                        </span>
                        <span style="color: var(--dark); font-size: 0.9rem;">Minimum 6 characters</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px; padding: 12px; background: #f8fafc; border-radius: 12px;">
                        <span style="width: 24px; height: 24px; background: #dbeafe; border-radius: 6px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 0.8rem;">
                            <i class="fas fa-check"></i>
                        </span>
                        <span style="color: var(--dark); font-size: 0.9rem;">Password and confirmation must match</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 12px; padding: 12px; background: #f8fafc; border-radius: 12px;">
                        <span style="width: 24px; height: 24px; background: #dbeafe; border-radius: 6px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 0.8rem;">
                            <i class="fas fa-check"></i>
                        </span>
                        <span style="color: var(--dark); font-size: 0.9rem;">Use strong password for security</span>
                    </div>
                </div>
            </div>

            <!-- Quick Stats Card -->
            <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 24px; padding: 30px; box-shadow: 0 15px 35px rgba(75,108,183,0.3); color: white;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px;">
                    <div style="width: 45px; height: 45px; background: rgba(255,255,255,0.2); border-radius: 12px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem; backdrop-filter: blur(8px);">
                        <i class="fas fa-chart-line"></i>
                    </div>
                    <div>
                        <h3 style="color: white; font-size: 1.3rem; margin: 0; font-weight: 700;">Quick Stats</h3>
                        <p style="color: rgba(255,255,255,0.9); margin-top: 5px; font-size: 0.85rem;">System overview</p>
                    </div>
                </div>

                <?php
                // Get quick stats
                $total_users_query = $pdo->query("SELECT COUNT(*) as total FROM users");
                $total_users_count = $total_users_query->fetch()['total'] ?? 0;

                $total_students_query = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'");
                $total_students_count = $total_students_query->fetch()['total'] ?? 0;

                $total_teachers_query = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'teacher'");
                $total_teachers_count = $total_teachers_query->fetch()['total'] ?? 0;
                ?>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-top: 20px;">
                    <div style="background: rgba(255,255,255,0.1); padding: 18px; border-radius: 16px; text-align: center; backdrop-filter: blur(8px);">
                        <div style="font-size: 1.8rem; font-weight: bold; margin-bottom: 5px;"><?php echo $total_users_count; ?></div>
                        <div style="font-size: 0.8rem; opacity: 0.9;">Total Users</div>
                    </div>
                    <div style="background: rgba(255,255,255,0.1); padding: 18px; border-radius: 16px; text-align: center; backdrop-filter: blur(8px);">
                        <div style="font-size: 1.8rem; font-weight: bold; margin-bottom: 5px;"><?php echo $total_students_count; ?></div>
                        <div style="font-size: 0.8rem; opacity: 0.9;">Students</div>
                    </div>
                    <div style="background: rgba(255,255,255,0.1); padding: 18px; border-radius: 16px; text-align: center; backdrop-filter: blur(8px);">
                        <div style="font-size: 1.8rem; font-weight: bold; margin-bottom: 5px;"><?php echo $total_teachers_count; ?></div>
                        <div style="font-size: 0.8rem; opacity: 0.9;">Teachers</div>
                    </div>
                    <div style="background: rgba(255,255,255,0.1); padding: 18px; border-radius: 16px; text-align: center; backdrop-filter: blur(8px);">
                        <div style="font-size: 1.8rem; font-weight: bold; margin-bottom: 5px;"><?php echo date('d'); ?></div>
                        <div style="font-size: 0.8rem; opacity: 0.9;"><?php echo date('M Y'); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div> <!-- End Main Container -->

<script>
    // Password match validation
    document.addEventListener('DOMContentLoaded', function() {
        const password = document.querySelector('input[name="password"]');
        const confirmPassword = document.querySelector('input[name="confirm_password"]');
        const roleSelect = document.getElementById('roleSelect');
        const studentFields = document.getElementById('studentFields');

        function validatePassword() {
            if (password.value !== confirmPassword.value) {
                confirmPassword.style.borderColor = '#ef4444';
                confirmPassword.style.boxShadow = '0 0 0 4px rgba(239,68,68,0.1)';
            } else {
                confirmPassword.style.borderColor = '#10b981';
                confirmPassword.style.boxShadow = '0 0 0 4px rgba(16,185,129,0.1)';
            }
        }

        // Toggle student fields based on role selection
        function toggleStudentFields() {
            if (roleSelect.value === 'student') {
                studentFields.style.display = 'block';
                // Make student fields required
                document.querySelector('select[name="student_class"]').setAttribute('required', 'required');
                document.querySelector('input[name="student_age"]').setAttribute('required', 'required');
            } else {
                studentFields.style.display = 'none';
                // Remove required attribute
                document.querySelector('select[name="student_class"]').removeAttribute('required');
                document.querySelector('input[name="student_age"]').removeAttribute('required');
            }
        }

        password.addEventListener('keyup', validatePassword);
        confirmPassword.addEventListener('keyup', validatePassword);
        roleSelect.addEventListener('change', toggleStudentFields);

        // Initial check
        toggleStudentFields();
    });
</script>

<?php
// Include footer
include 'footer.php';
?>