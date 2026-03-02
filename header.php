<?php
// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>School Management System</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        /* ========== GLOBAL STYLES ========== */
        :root {
            --primary: #4b6cb7;
            --secondary: #182848;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
            --radius: 12px;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: #f5f7fa;
            color: #333;
            line-height: 1.6;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            flex: 1;
        }

        /* ========== HEADER STYLES ========== */
        .header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            color: white;
            padding: 0;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .top-bar {
            background: rgba(0, 0, 0, 0.1);
            padding: 10px 0;
            font-size: 0.9rem;
        }

        .top-bar-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .contact-info {
            display: flex;
            gap: 20px;
        }

        .contact-info a {
            color: white;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: opacity 0.3s;
        }

        .contact-info a:hover {
            opacity: 0.8;
        }

        .main-header {
            padding: 20px 0;
        }

        .header-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
        }

        .logo {
            display: flex;
            align-items: center;
            gap: 15px;
            text-decoration: none;
        }

        .logo-icon {
            width: 50px;
            height: 50px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-size: 1.8rem;
            box-shadow: 0 4px 10px rgba(0, 0, 0, 0.2);
        }

        .logo-text {
            display: flex;
            flex-direction: column;
        }

        .logo-text h1 {
            font-size: 1.8rem;
            margin: 0;
            line-height: 1.2;
        }

        .logo-text span {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        .nav-menu {
            display: flex;
            gap: 5px;
            align-items: center;
        }

        .nav-item {
            position: relative;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 8px;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            font-weight: 500;
        }

        .nav-link:hover {
            background: rgba(255, 255, 255, 0.15);
            transform: translateY(-2px);
        }

        .nav-link.active {
            background: rgba(255, 255, 255, 0.2);
            font-weight: bold;
        }

        .nav-link i {
            font-size: 1.1rem;
        }

        .user-profile {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-left: 30px;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            background: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--primary);
            font-weight: bold;
            font-size: 1.2rem;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.2);
        }

        .user-info {
            display: flex;
            flex-direction: column;
        }

        .user-name {
            font-weight: bold;
            font-size: 0.95rem;
        }

        .user-role {
            font-size: 0.8rem;
            opacity: 0.9;
            text-transform: capitalize;
        }

        .logout-btn {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            border: 1px solid white;
            padding: 8px 15px;
            border-radius: 6px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            font-size: 0.9rem;
        }

        .logout-btn:hover {
            background: white;
            color: var(--primary);
        }

        .mobile-menu-btn {
            display: none;
            background: none;
            border: none;
            color: white;
            font-size: 1.5rem;
            cursor: pointer;
        }

        /* ========== MAIN CONTENT WRAPPER ========== */
        .main-content {
            padding: 30px 0;
            flex: 1;
        }

        .page-title {
            margin-bottom: 30px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-title h1 {
            color: var(--dark);
            font-size: 2.2rem;
            margin: 0;
        }

        .page-title p {
            color: var(--gray);
            margin-top: 5px;
        }

        .title-icon {
            width: 60px;
            height: 60px;
            background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.5rem;
        }

        /* ========== RESPONSIVE ========== */
        @media (max-width: 992px) {
            .nav-menu {
                display: none;
                position: absolute;
                top: 100%;
                right: 20px;
                background: white;
                border-radius: var(--radius);
                box-shadow: var(--shadow);
                flex-direction: column;
                width: 300px;
                padding: 20px;
            }

            .nav-menu.show {
                display: flex;
            }

            .nav-link {
                color: var(--dark);
                padding: 15px;
                border-radius: 8px;
            }

            .nav-link:hover {
                background: var(--light);
            }

            .mobile-menu-btn {
                display: block;
            }

            .user-profile {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .header-content {
                flex-wrap: wrap;
            }

            .contact-info {
                flex-direction: column;
                gap: 10px;
            }

            .logo-text h1 {
                font-size: 1.5rem;
            }
        }
    </style>
</head>

<body>
    <!-- Header Section -->
    <header class="header">
        <!-- <div class="top-bar">
            <div class="top-bar-content">
                <div class="contact-info">
                    <a href="tel:+921234567890">
                        <i class="fas fa-phone"></i> +92 123 4567890
                    </a>
                    <a href="mailto:info@school.edu.pk">
                        <i class="fas fa-envelope"></i> info@school.edu.pk
                    </a>
                </div>
                <div class="social-links">
                    <a href="#" style="margin-left: 15px;"><i class="fab fa-facebook"></i></a>
                    <a href="#" style="margin-left: 15px;"><i class="fab fa-twitter"></i></a>
                    <a href="#" style="margin-left: 15px;"><i class="fab fa-instagram"></i></a>
                </div>
            </div>
        </div> -->

        <div class="main-header">
            <div class="header-content">
                <a href="dashboard.php" class="logo">
                    <div class="logo-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <div class="logo-text">
                        <h1>Smart School</h1>
                        <span>Excellence in Education</span>
                    </div>
                </a>

                <button class="mobile-menu-btn" id="mobileMenuBtn">
                    <i class="fas fa-bars"></i>
                </button>

                <nav class="nav-menu" id="navMenu">
                    <div class="nav-item">
                        <a href="admin_dashboard.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'dashboard.php' ? 'active' : ''; ?>">
                            <i class="fas fa-home"></i> Dashboard
                        </a>
                    </div>

                    <!-- Role-based Navigation -->
                    <?php if (isset($_SESSION['role'])): ?>
                        <?php if ($_SESSION['role'] == 'admin'): ?>
                            <div class="nav-item">
                                <a href="manage_users.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'manage_users.php' ? 'active' : ''; ?>">
                                    <i class="fas fa-users-cog"></i> Manage Users
                                </a>
                            </div>
                            <div class="nav-item">
                                <a href="admin_reports.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'reports.php' ? 'active' : ''; ?>">
                                    <i class="fas fa-chart-bar"></i> Reports
                                </a>
                            </div>
                        <?php elseif ($_SESSION['role'] == 'parent'): ?>
                            <div class="nav-item">
                                <a href="fee_status.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'fee_status.php' ? 'active' : ''; ?>">
                                    <i class="fas fa-receipt"></i> Fee Status
                                </a>
                            </div>
                            <div class="nav-item">
                                <a href="child_progress.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'child_progress.php' ? 'active' : ''; ?>">
                                    <i class="fas fa-chart-line"></i> Progress
                                </a>
                            </div>


                            <!-- new jo teacher ka add kia  -->
                        <?php elseif ($_SESSION['role'] == 'teacher'): ?>
                            <div class="nav-item">
                                <a href="teacher_classes_details.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'teacher_classes_details.php' ? 'active' : ''; ?>">
                                    <i class="fas fa-receipt"></i> My Classes
                                </a>
                            </div>
                            <div class="nav-item">
                                <a href="child_progress.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'child_progress.php' ? 'active' : ''; ?>">
                                    <i class="fas fa-chart-line"></i> Progress
                                </a>
                            </div>

                            <!-- yaha khtm  -->
                        <?php elseif ($_SESSION['role'] == 'student'): ?>
                            <div class="nav-item">
                                <a href="my_courses.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'my_courses.php' ? 'active' : ''; ?>">
                                    <i class="fas fa-book"></i> My Courses
                                </a>
                            </div>
                            <div class="nav-item">
                                <a href="assignments.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'assignments.php' ? 'active' : ''; ?>">
                                    <i class="fas fa-tasks"></i> Assignments
                                </a>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>

                    <div class="nav-item">
                        <a href="announcements.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'announcements.php' ? 'active' : ''; ?>">
                            <i class="fas fa-bullhorn"></i> Announcements
                        </a>
                    </div>
                    <!-- Common Links for All Users -->
                    <div class="nav-item">
                        <a href="activities.php" class="nav-link <?php echo basename($_SERVER['PHP_SELF']) == 'activities.php' ? 'active' : ''; ?>">
                            <i class="fas fa-calendar-alt"></i> Ectivities
                        </a>
                    </div>
                </nav>

                <?php if (isset($_SESSION['username'])): ?>
                    <div class="user-profile">
                        <div class="user-avatar">
                            <?php echo strtoupper(substr($_SESSION['username'], 0, 1)); ?>
                        </div>
                        <div class="user-info">
                            <div class="user-name"><?php echo htmlspecialchars($_SESSION['username']); ?></div>
                            <div class="user-role"><?php echo htmlspecialchars($_SESSION['role']); ?></div>
                        </div>
                        <a href="logout.php" class="logout-btn">
                            <i class="fas fa-sign-out-alt"></i>
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Main Content Area -->
    <div class="container">
        <div class="main-content">