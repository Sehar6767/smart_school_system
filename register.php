<?php
session_start();
require_once 'config.php';

$message = '';
$message_type = ''; // success, error

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    $email = trim($_POST['email']);
    $full_name = trim($_POST['full_name']);

    // Validation
    $errors = [];

    // Check if username already exists
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$username]);
    if ($stmt->fetch()) {
        $errors[] = "Username already exists!";
    }

    // Check if email already exists
    if (!empty($email)) {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        if ($stmt->fetch()) {
            $errors[] = "Email already registered!";
        }
    }

    // Password validation
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters!";
    }

    if ($password !== $confirm_password) {
        $errors[] = "Passwords do not match!";
    }

    // Email validation
    if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format!";
    }

    // If no errors, proceed with registration
    if (empty($errors)) {
        // Password hash karo
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);

        // Set default email if empty
        if (empty($email)) {
            $email = $username . '@school.edu.pk';
        }

        // Set default full name if empty
        if (empty($full_name)) {
            $full_name = 'User ' . $username;
        }

        try {
            // Database mein insert karo with all fields
            $stmt = $pdo->prepare("INSERT INTO users (username, password, role, email, full_name, status) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$username, $hashed_password, $role, $email, $full_name, 'active']);

            $user_id = $pdo->lastInsertId();

            // If user is student, create student record
            if ($role == 'student') {
                try {
                    $stmt = $pdo->prepare("INSERT INTO students (user_id, roll_number, class, section) VALUES (?, ?, ?, ?)");
                    $roll_number = 'STU' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
                    $stmt->execute([$user_id, $roll_number, 'Not Assigned', 'N/A']);
                } catch (Exception $e) {
                    // Students table might not exist, that's okay
                }
            }


            // If user is parent, create parent record
            if ($role == 'parent') {
                try {
                    $stmt = $pdo->prepare("INSERT INTO parents (user_id, parent_of) VALUES (?, ?)");
                    $stmt->execute([$user_id, 'Not Linked']);
                } catch (Exception $e) {
                    // Parents table might not exist, that's okay
                }
            }

            // If user is teacher, create teacher record
            if ($role == 'teacher') {
                try {
                    $stmt = $pdo->prepare("INSERT INTO teachers (user_id, employee_id, department, qualification) VALUES (?, ?, ?, ?)");
                    $employee_id = 'TCH' . str_pad($user_id, 4, '0', STR_PAD_LEFT);
                    $stmt->execute([$user_id, $employee_id, 'Not Assigned', 'Not Specified']);
                } catch (Exception $e) {
                    // Teachers table might not exist, that's okay
                }
            }

            $message = "Registration successful! You can now login.";
            $message_type = "success";

            // Clear form
            $_POST = [];
        } catch (Exception $e) {
            $message = "Registration failed: " . $e->getMessage();
            $message_type = "error";
        }
    } else {
        $message = implode("<br>", $errors);
        $message_type = "error";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - School Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .container {
            width: 100%;
            max-width: 550px;
        }

        .header {
            text-align: center;
            margin-bottom: 30px;
        }

        .header h1 {
            color: white;
            font-size: 2.5rem;
            margin-bottom: 10px;
        }

        .header p {
            color: rgba(255, 255, 255, 0.8);
            font-size: 1.1rem;
        }

        .register-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
        }

        .register-title {
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .register-title i {
            color: #4b6cb7;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 14px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: #4b6cb7;
            box-shadow: 0 0 0 3px rgba(75, 108, 183, 0.1);
        }

        .password-strength {
            margin-top: 5px;
            font-size: 0.85rem;
        }

        .strength-weak {
            color: #ef4444;
        }

        .strength-medium {
            color: #f59e0b;
        }

        .strength-strong {
            color: #10b981;
        }

        .role-options {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-top: 10px;
        }

        @media (max-width: 768px) {
            .role-options {
                grid-template-columns: repeat(2, 1fr);
            }
        }

        @media (max-width: 480px) {
            .role-options {
                grid-template-columns: 1fr;
            }
        }

        .role-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .role-option:hover {
            border-color: #4b6cb7;
            background: #f8fafc;
        }

        .role-option.selected {
            border-color: #4b6cb7;
            background: #f0f4ff;
        }

        .role-option i {
            font-size: 1.8rem;
            margin-bottom: 8px;
        }

        .role-option.student i {
            color: #4b6cb7;
        }

        .role-option.parent i {
            color: #10b981;
        }

        .role-option.teacher i {
            color: #f59e0b;
        }

        .role-option.guest i {
            color: #8b5cf6;
        }

        .role-option span {
            font-size: 0.9rem;
            font-weight: 500;
            color: #2c3e50;
        }

        .role-option small {
            font-size: 0.75rem;
            color: #64748b;
            margin-top: 5px;
        }

        .form-footer {
            margin-top: 30px;
            text-align: center;
        }

        .btn-register {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
            border: none;
            padding: 16px 40px;
            font-size: 1.1rem;
            border-radius: 50px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .btn-register:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(75, 108, 183, 0.4);
        }

        .login-link {
            margin-top: 20px;
            color: #64748b;
            font-size: 0.95rem;
        }

        .login-link a {
            color: #4b6cb7;
            text-decoration: none;
            font-weight: 500;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .message {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
            font-size: 0.95rem;
        }

        .message.success {
            background: #d1fae5;
            color: #065f46;
            border: 1px solid #10b981;
        }

        .message.error {
            background: #fee2e2;
            color: #991b1b;
            border: 1px solid #ef4444;
        }

        .password-container {
            position: relative;
        }

        .toggle-password {
            position: absolute;
            right: 15px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #64748b;
            cursor: pointer;
            font-size: 1.1rem;
        }

        @media (max-width: 576px) {
            .register-card {
                padding: 30px 20px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1><i class="fas fa-graduation-cap"></i> Smart School</h1>
            <p>Create your account to get started</p>
        </div>

        <div class="register-card">
            <h2 class="register-title">
                <i class="fas fa-user-plus"></i> Create Account
            </h2>

            <?php if (!empty($message)): ?>
                <div class="message <?php echo $message_type; ?>">
                    <?php echo $message; ?>
                </div>
            <?php endif; ?>

            <form method="POST" id="registerForm">
                <div class="form-group">
                    <label for="full_name"><i class="fas fa-user"></i> Full Name</label>
                    <input type="text" id="full_name" name="full_name" class="form-control"
                        value="<?php echo htmlspecialchars($_POST['full_name'] ?? ''); ?>"
                        placeholder="Enter your full name" required>
                </div>

                <div class="form-group">
                    <label for="username"><i class="fas fa-user-circle"></i> Username</label>
                    <input type="text" id="username" name="username" class="form-control"
                        value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                        placeholder="Choose a username" required>
                    <small class="text-muted">This will be used for login</small>
                </div>

                <div class="form-group">
                    <label for="email"><i class="fas fa-envelope"></i> Email Address</label>
                    <input type="email" id="email" name="email" class="form-control"
                        value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>"
                        placeholder="Enter your email address">
                    <small class="text-muted">Optional - for notifications</small>
                </div>

                <div class="form-group">
                    <label for="password"><i class="fas fa-lock"></i> Password</label>
                    <div class="password-container">
                        <input type="password" id="password" name="password" class="form-control"
                            placeholder="Create a strong password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div class="password-strength" id="passwordStrength"></div>
                </div>

                <div class="form-group">
                    <label for="confirm_password"><i class="fas fa-lock"></i> Confirm Password</label>
                    <div class="password-container">
                        <input type="password" id="confirm_password" name="confirm_password" class="form-control"
                            placeholder="Re-enter your password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('confirm_password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                    <div id="passwordMatch" class="password-strength"></div>
                </div>

                <div class="form-group">
                    <label><i class="fas fa-user-tag"></i> Select Your Role</label>
                    <input type="hidden" name="role" id="selectedRole" value="<?php echo $_POST['role'] ?? 'student'; ?>" required>
                    <div class="role-options">
                        <div class="role-option student <?php echo ($_POST['role'] ?? 'student') == 'student' ? 'selected' : ''; ?>"
                            onclick="selectRole('student')">
                            <i class="fas fa-user-graduate"></i>
                            <span>Student</span>
                            <small>For learners</small>
                        </div>

                        <div class="role-option teacher <?php echo ($_POST['role'] ?? '') == 'teacher' ? 'selected' : ''; ?>"
                            onclick="selectRole('teacher')">
                            <i class="fas fa-chalkboard-teacher"></i>
                            <span>Teacher</span>
                            <small>For educators</small>
                        </div>

                        <div class="role-option parent <?php echo ($_POST['role'] ?? '') == 'parent' ? 'selected' : ''; ?>"
                            onclick="selectRole('parent')">
                            <i class="fas fa-users"></i>
                            <span>Parent</span>
                            <small>For guardians</small>
                        </div>

                        <div class="role-option guest <?php echo ($_POST['role'] ?? '') == 'guest' ? 'selected' : ''; ?>"
                            onclick="selectRole('guest')">
                            <i class="fas fa-user-clock"></i>
                            <span>Guest</span>
                            <small>Limited access</small>
                        </div>
                    </div>
                </div>

                <div class="form-group">
                    <div class="form-check">
                        <input type="checkbox" id="terms" name="terms" class="form-check-input" required>
                        <label for="terms" class="form-check-label">
                            I agree to the <a href="terms.php">Terms of Service</a> and <a href="privacy.php">Privacy Policy</a>
                        </label>
                    </div>
                </div>

                <div class="form-footer">
                    <button type="submit" class="btn-register">
                        <i class="fas fa-user-plus"></i> Create Account
                    </button>

                    <div class="login-link">
                        Already have an account? <a href="login.php">Login here</a>
                    </div>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Select Role
        function selectRole(role) {
            document.getElementById('selectedRole').value = role;

            // Update UI
            document.querySelectorAll('.role-option').forEach(el => {
                el.classList.remove('selected');
            });
            document.querySelector(`.role-option.${role}`).classList.add('selected');

            // Update form hints based on role
            updateRoleHints(role);
        }

        function updateRoleHints(role) {
            const hints = {
                student: 'As a student, you will have access to courses, assignments, and grades.',
                teacher: 'As a teacher, you can manage courses, create assignments, and grade students.',
                parent: 'As a parent, you can monitor your child\'s progress and pay fees.',
                guest: 'As a guest, you have limited access to public materials only.'
            };

            // You can show hints somewhere if needed
            // document.getElementById('roleHint').textContent = hints[role];
        }

        // Toggle Password Visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = field.nextElementSibling;
            const icon = button.querySelector('i');

            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
            }
        }

        // Password Strength Checker
        document.getElementById('password').addEventListener('input', function() {
            const password = this.value;
            const strengthDiv = document.getElementById('passwordStrength');

            if (password.length === 0) {
                strengthDiv.textContent = '';
                strengthDiv.className = 'password-strength';
                return;
            }

            let strength = 0;
            let message = '';
            let className = '';

            // Length check
            if (password.length >= 8) strength++;
            if (password.length >= 12) strength++;

            // Character variety check
            if (/[a-z]/.test(password)) strength++;
            if (/[A-Z]/.test(password)) strength++;
            if (/[0-9]/.test(password)) strength++;
            if (/[^a-zA-Z0-9]/.test(password)) strength++;

            if (strength <= 2) {
                message = 'Weak password';
                className = 'strength-weak';
            } else if (strength <= 4) {
                message = 'Medium password';
                className = 'strength-medium';
            } else {
                message = 'Strong password ✓';
                className = 'strength-strong';
            }

            strengthDiv.textContent = message;
            strengthDiv.className = 'password-strength ' + className;
        });

        // Password Match Checker
        document.getElementById('confirm_password').addEventListener('input', function() {
            const password = document.getElementById('password').value;
            const confirmPassword = this.value;
            const matchDiv = document.getElementById('passwordMatch');

            if (confirmPassword.length === 0) {
                matchDiv.textContent = '';
                return;
            }

            if (password === confirmPassword) {
                matchDiv.textContent = 'Passwords match ✓';
                matchDiv.className = 'password-strength strength-strong';
            } else {
                matchDiv.textContent = 'Passwords do not match';
                matchDiv.className = 'password-strength strength-weak';
            }
        });

        // Form Validation
        document.getElementById('registerForm').addEventListener('submit', function(e) {
            const password = document.getElementById('password').value;
            const confirmPassword = document.getElementById('confirm_password').value;
            const terms = document.getElementById('terms').checked;

            if (password !== confirmPassword) {
                e.preventDefault();
                alert('Passwords do not match!');
                return;
            }

            if (!terms) {
                e.preventDefault();
                alert('Please agree to the Terms of Service and Privacy Policy');
                return;
            }
        });

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Select default role
            selectRole(document.getElementById('selectedRole').value);

            // Auto-focus first field
            document.querySelector('input').focus();
        });
    </script>
</body>

</html>