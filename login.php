<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

session_start();
require_once 'config.php';

$error = '';
$success = '';

// Check if user is already logged in
if (isset($_SESSION['user_id'])) {
    // Redirect based on role
    if ($_SESSION['role'] == 'admin') {
        header('Location: admin_dashboard.php');
        exit();
    } elseif ($_SESSION['role'] == 'student') {
        header('Location: student_dashboard.php');
        exit();
    } elseif ($_SESSION['role'] == 'teacher') {
        header('Location: teacher_dashboard.php');
        exit();
    } elseif ($_SESSION['role'] == 'parent') {
        header('Location: parent_dashboard.php');
        exit();
    } elseif ($_SESSION['role'] == 'guest') {
        header('Location: guest_dashboard.php');
        exit();
    }
}

// Check for registration success message
if (isset($_GET['registered']) && $_GET['registered'] == 'true') {
    $success = "Registration successful! Please login with your credentials.";
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $username = trim($_POST['username']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;

    // User fetch karo
    $stmt = $pdo->prepare("SELECT * FROM users WHERE username = ?");
    $stmt->execute([$username]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && password_verify($password, $user['password'])) {
        // Check if user is blocked
        if (isset($user['status']) && $user['status'] == 'blocked') {
            $error = "Your account has been blocked. Please contact administrator.";
        } else {
            // Session mein user info save karo
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];

            // Remember me functionality
            if ($remember) {
                setcookie('remember_user', $user['username'], time() + (30 * 24 * 60 * 60), '/');
            }

            // Role ke hisaab se redirect karo
            if ($user['role'] == 'admin') {
                header('Location: admin_dashboard.php');
            } elseif ($user['role'] == 'student') {
                header('Location: student_dashboard.php');
            } elseif ($user['role'] == 'teacher') {
                header('Location: teacher_dashboard.php');
            } elseif ($user['role'] == 'parent') {
                header('Location: parent_dashboard.php');
            } elseif ($user['role'] == 'guest') {
                header('Location: guest_dashboard.php');
            }
            exit();
        }
    } else {
        $error = "Invalid username or password!";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<!-- ... rest of your HTML code ... -->

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - School Management System</title>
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
            max-width: 420px;
            animation: fadeIn 0.5s ease-in;
        }

        @keyframes fadeIn {
            from {
                opacity: 0;
                transform: translateY(20px);
            }

            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .header {
            text-align: center;
            margin-bottom: 40px;
        }

        .header h1 {
            color: white;
            font-size: 2.5rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 15px;
        }

        .header p {
            color: rgba(255, 255, 255, 0.9);
            font-size: 1.1rem;
            max-width: 600px;
            margin: 0 auto;
            line-height: 1.6;
        }

        .login-card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
            position: relative;
            overflow: hidden;
        }

        .login-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: linear-gradient(90deg, #4b6cb7, #182848);
        }

        .login-title {
            color: #2c3e50;
            margin-bottom: 30px;
            text-align: center;
            font-size: 1.8rem;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
        }

        .login-title i {
            color: #4b6cb7;
            background: #f0f4ff;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
        }

        .form-group {
            margin-bottom: 25px;
            position: relative;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #2c3e50;
            font-weight: 500;
            font-size: 0.95rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .form-group label i {
            color: #4b6cb7;
            width: 20px;
        }

        .form-control {
            width: 100%;
            padding: 16px 20px;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: all 0.3s;
            background: #f8fafc;
        }

        .form-control:focus {
            outline: none;
            border-color: #4b6cb7;
            background: white;
            box-shadow: 0 0 0 4px rgba(75, 108, 183, 0.1);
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
            font-size: 1.2rem;
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 50%;
            transition: all 0.3s;
        }

        .toggle-password:hover {
            background: #f1f5f9;
            color: #4b6cb7;
        }

        .remember-forgot {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 25px;
        }

        .remember-me {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .remember-me input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: #4b6cb7;
            cursor: pointer;
        }

        .remember-me label {
            color: #64748b;
            font-size: 0.9rem;
            cursor: pointer;
            user-select: none;
        }

        .forgot-password {
            color: #4b6cb7;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.3s;
        }

        .forgot-password:hover {
            color: #182848;
            text-decoration: underline;
        }

        .btn-login {
            background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);
            color: white;
            border: none;
            padding: 18px 30px;
            font-size: 1.1rem;
            border-radius: 12px;
            cursor: pointer;
            font-weight: 600;
            transition: all 0.3s;
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 12px;
            letter-spacing: 0.5px;
        }

        .btn-login:hover {
            transform: translateY(-3px);
            box-shadow: 0 12px 30px rgba(75, 108, 183, 0.4);
        }

        .btn-login:active {
            transform: translateY(-1px);
        }

        .login-footer {
            margin-top: 30px;
            text-align: center;
            padding-top: 25px;
            border-top: 1px solid #e2e8f0;
        }

        .register-link {
            color: #64748b;
            font-size: 0.95rem;
        }

        .register-link a {
            color: #4b6cb7;
            text-decoration: none;
            font-weight: 600;
            margin-left: 5px;
            transition: color 0.3s;
        }

        .register-link a:hover {
            color: #182848;
            text-decoration: underline;
        }

        .demo-credentials {
            background: #f0f4ff;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 25px;
            border-left: 4px solid #4b6cb7;
        }

        .demo-credentials h4 {
            color: #2c3e50;
            margin-bottom: 12px;
            font-size: 1rem;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .demo-credentials h4 i {
            color: #4b6cb7;
        }

        .credential-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 8px;
            font-size: 0.9rem;
        }

        .credential-item:last-child {
            margin-bottom: 0;
        }

        .credential-item .role {
            background: #4b6cb7;
            color: white;
            padding: 3px 10px;
            border-radius: 15px;
            font-size: 0.75rem;
            font-weight: 500;
            min-width: 70px;
            text-align: center;
        }

        .credential-item .username {
            color: #2c3e50;
            font-weight: 500;
            font-family: monospace;
        }

        .credential-item .password {
            color: #64748b;
            font-family: monospace;
        }

        .error-message {
            background: #fee2e2;
            color: #991b1b;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border: 1px solid #fecaca;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.95rem;
            animation: shake 0.5s ease-in-out;
        }

        @keyframes shake {

            0%,
            100% {
                transform: translateX(0);
            }

            25% {
                transform: translateX(-5px);
            }

            75% {
                transform: translateX(5px);
            }
        }

        .error-message i {
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .success-message {
            background: #d1fae5;
            color: #065f46;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            border: 1px solid #a7f3d0;
            display: flex;
            align-items: center;
            gap: 12px;
            font-size: 0.95rem;
        }

        .success-message i {
            font-size: 1.2rem;
            flex-shrink: 0;
        }

        .role-hint {
            background: #fef3c7;
            color: #92400e;
            padding: 12px 15px;
            border-radius: 8px;
            margin-bottom: 25px;
            font-size: 0.9rem;
            border-left: 4px solid #f59e0b;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .role-hint i {
            color: #f59e0b;
        }

        @media (max-width: 576px) {
            .login-card {
                padding: 30px 25px;
            }

            .header h1 {
                font-size: 2rem;
            }

            .login-title {
                font-size: 1.5rem;
            }

            .remember-forgot {
                flex-direction: column;
                align-items: flex-start;
                gap: 15px;
            }

            .demo-credentials {
                padding: 15px;
            }

            .credential-item {
                flex-direction: column;
                align-items: flex-start;
                gap: 5px;
            }
        }
    </style>
</head>

<body>
    <div class="container">
        <div class="header">
            <h1>
                <i class="fas fa-graduation-cap"></i>
                Smart School
            </h1>
            <p>Welcome back! Please login to access your account.</p>
        </div>

        <div class="login-card">
            <h2 class="login-title">
                <i class="fas fa-sign-in-alt"></i>
                User Login
            </h2>

            <?php if ($error): ?>
                <div class="error-message">
                    <i class="fas fa-exclamation-circle"></i>
                    <?php echo $error; ?>
                </div>
            <?php endif; ?>

            <?php if ($success): ?>
                <div class="success-message">
                    <i class="fas fa-check-circle"></i>
                    <?php echo $success; ?>
                </div>
            <?php endif; ?>

            <div class="demo-credentials">
                <h4><i class="fas fa-info-circle"></i> Demo Credentials</h4>
                <div class="credential-item">
                    <span class="role">Admin</span>
                    <span class="username">admin1</span>
                    <span class="password">password</span>
                </div>
                <div class="credential-item">
                    <span class="role">Student</span>
                    <span class="username">student1</span>
                    <span class="password">password</span>
                </div>
                <div class="credential-item">
                    <span class="role">Parent</span>
                    <span class="username">parent1</span>
                    <span class="password">password</span>
                </div>
            </div>

            <form method="POST" id="loginForm">
                <div class="form-group">
                    <label for="username">
                        <i class="fas fa-user"></i>
                        Username
                    </label>
                    <input type="text" id="username" name="username" class="form-control"
                        placeholder="Enter your username" required
                        value="<?php echo isset($_COOKIE['remember_user']) ? htmlspecialchars($_COOKIE['remember_user']) : ''; ?>">
                </div>

                <div class="form-group">
                    <label for="password">
                        <i class="fas fa-lock"></i>
                        Password
                    </label>
                    <div class="password-container">
                        <input type="password" id="password" name="password" class="form-control"
                            placeholder="Enter your password" required>
                        <button type="button" class="toggle-password" onclick="togglePassword('password')">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div class="remember-forgot">
                    <div class="remember-me">
                        <input type="checkbox" id="remember" name="remember"
                            <?php echo isset($_COOKIE['remember_user']) ? 'checked' : ''; ?>>
                        <label for="remember">Remember me</label>
                    </div>
                    <a href="forgot_password.php" class="forgot-password">
                        <i class="fas fa-key"></i> Forgot Password?
                    </a>
                </div>

                <button type="submit" class="btn-login">
                    <i class="fas fa-sign-in-alt"></i>
                    Login to Account
                </button>
            </form>

            <div class="login-footer">
                <p class="register-link">
                    Don't have an account?
                    <a href="register.php">Register here</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Toggle Password Visibility
        function togglePassword(fieldId) {
            const field = document.getElementById(fieldId);
            const button = field.nextElementSibling;
            const icon = button.querySelector('i');

            if (field.type === 'password') {
                field.type = 'text';
                icon.classList.remove('fa-eye');
                icon.classList.add('fa-eye-slash');
                button.setAttribute('title', 'Hide password');
            } else {
                field.type = 'password';
                icon.classList.remove('fa-eye-slash');
                icon.classList.add('fa-eye');
                button.setAttribute('title', 'Show password');
            }
        }

        // Form Validation
        document.getElementById('loginForm').addEventListener('submit', function(e) {
            const username = document.getElementById('username').value.trim();
            const password = document.getElementById('password').value;

            if (!username || !password) {
                e.preventDefault();
                showError('Please fill in all fields');
                return;
            }

            // You can add more validation here if needed
        });

        // Demo credential fill
        function fillCredentials(role) {
            const credentials = {
                admin: {
                    username: 'admin1',
                    password: 'password'
                },
                student: {
                    username: 'student1',
                    password: 'password'
                },
                parent: {
                    username: 'parent1',
                    password: 'password'
                }
            };

            if (credentials[role]) {
                document.getElementById('username').value = credentials[role].username;
                document.getElementById('password').value = credentials[role].password;

                // Show feedback
                const event = new CustomEvent('credentialFilled', {
                    detail: {
                        role: role
                    }
                });
                document.dispatchEvent(event);
            }
        }

        // Initialize
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus username field
            const usernameField = document.getElementById('username');
            if (!usernameField.value) {
                usernameField.focus();
            }

            // Add click handlers to demo credentials
            document.querySelectorAll('.credential-item').forEach(item => {
                item.style.cursor = 'pointer';
                item.addEventListener('click', function() {
                    const role = this.querySelector('.role').textContent.toLowerCase();
                    fillCredentials(role);
                });
            });

            // Show role hint based on filled credential
            document.addEventListener('credentialFilled', function(e) {
                const role = e.detail.role;
                const hints = {
                    admin: 'You are logging in as Administrator with full system access.',
                    student: 'You are logging in as Student. Access your courses and assignments.',
                    parent: 'You are logging in as Parent. Monitor your child\'s progress.'
                };

                // You can show a hint message if needed
                // console.log(hints[role]);
            });

            // Auto-submit on demo credential click (optional)
            document.querySelectorAll('.credential-item').forEach(item => {
                item.addEventListener('dblclick', function() {
                    const role = this.querySelector('.role').textContent.toLowerCase();
                    fillCredentials(role);
                    setTimeout(() => {
                        document.getElementById('loginForm').submit();
                    }, 300);
                });
            });
        });
    </script>
</body>

</html>