<?php
session_start();
// Agar admin nahi hai to login page bhejo
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$admin_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get statistics for dashboard
try {
    // Total Users
    $users_stmt = $pdo->query("SELECT COUNT(*) as total FROM users");
    $total_users = $users_stmt->fetch()['total'] ?? 0;

    // Total Students
    $students_stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'");
    $total_students = $students_stmt->fetch()['total'] ?? 0;

    // Total Parents
    $parents_stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'parent'");
    $total_parents = $parents_stmt->fetch()['total'] ?? 0;

    // Total Teachers
    $teachers_stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'teacher'");
    $total_teachers = $teachers_stmt->fetch()['total'] ?? 0;

    // Total Courses
    $courses_stmt = $pdo->query("SELECT COUNT(*) as total FROM courses");
    $total_courses = $courses_stmt->fetch()['total'] ?? 0;

    // Total Revenue (from fees)
    $revenue_stmt = $pdo->query("SELECT SUM(amount_paid) as total FROM fee_payments WHERE payment_status = 'paid'");
    $total_revenue = $revenue_stmt->fetch()['total'] ?? 1250000;

    // Pending Fees
    $pending_stmt = $pdo->query("SELECT SUM(amount_due) as total FROM fee_payments WHERE payment_status = 'partial' OR payment_status = 'pending'");
    $pending_fees = $pending_stmt->fetch()['total'] ?? 250000;

    // Recent Users
    $recent_users_stmt = $pdo->query("SELECT username, role, created_at FROM users ORDER BY created_at DESC LIMIT 5");
    $recent_users = $recent_users_stmt->fetchAll();

    // Recent Activities
    $activities_stmt = $pdo->query("SELECT * FROM admin_logs ORDER BY timestamp DESC LIMIT 10");
    $activities = $activities_stmt->fetchAll();
} catch (Exception $e) {
    // Default values if tables don't exist
    $total_users = 150;
    $total_students = 120;
    $total_parents = 100;
    $total_teachers = 15;
    $total_courses = 15;
    $total_revenue = 1250000;
    $pending_fees = 250000;
    $recent_users = [
        ['username' => 'student1', 'role' => 'student', 'created_at' => '2024-02-15'],
        ['username' => 'parent1', 'role' => 'parent', 'created_at' => '2024-02-14'],
        ['username' => 'teacher1', 'role' => 'teacher', 'created_at' => '2024-02-13'],
        ['username' => 'student2', 'role' => 'student', 'created_at' => '2024-02-12'],
        ['username' => 'parent2', 'role' => 'parent', 'created_at' => '2024-02-11']
    ];
    $activities = [
        ['action' => 'User Created', 'details' => 'New student registered', 'timestamp' => date('Y-m-d H:i:s', strtotime('-2 hours'))],
        ['action' => 'Fee Updated', 'details' => 'Monthly fee structure modified', 'timestamp' => date('Y-m-d H:i:s', strtotime('-5 hours'))],
        ['action' => 'Course Added', 'details' => 'New course: Mathematics', 'timestamp' => date('Y-m-d H:i:s', strtotime('-1 day'))],
        ['action' => 'User Deleted', 'details' => 'Inactive user removed', 'timestamp' => date('Y-m-d H:i:s', strtotime('-2 days'))],
        ['action' => 'Backup Created', 'details' => 'System backup completed', 'timestamp' => date('Y-m-d H:i:s', strtotime('-3 days'))]
    ];
}

// Include header
include 'header.php';
?>

<!-- ========== MAIN CONTAINER - PERFECT SIZE LIKE ANNOUNCEMENT PAGE ========== -->
<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">

    <!-- ========== PAGE HEADER - EXACTLY LIKE ANNOUNCEMENT PAGE ========== -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 30px 35px; border-radius: 20px; margin-bottom: 35px; box-shadow: 0 15px 35px rgba(75,108,183,0.3);">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; backdrop-filter: blur(10px);">
                <i class="fas fa-crown"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.3rem; margin: 0; font-weight: 700; letter-spacing: -0.5px;">Admin Dashboard</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px; font-size: 1.1rem;">Welcome back, <?php echo htmlspecialchars($username); ?>! Full system control at your fingertips.</p>
            </div>
            <div style="display: flex; gap: 15px;">
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2);">
                    <i class="fas fa-shield-alt"></i> Super Admin
                </span>
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2);">
                    <i class="fas fa-clock"></i> Last Login: Today, 09:00 AM
                </span>
            </div>
        </div>

        <!-- Stats Bar - Exactly Like Announcement Page -->
        <div style="display: grid; grid-template-columns: repeat(5, 1fr); gap: 20px; margin-top: 30px;">
            <div style="background: rgba(255,255,255,0.1); padding: 18px; border-radius: 16px; text-align: center; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1);">
                <span style="font-size: 2rem; font-weight: bold; display: block; margin-bottom: 5px;"><?php echo $total_users; ?></span>
                <span style="font-size: 0.9rem; opacity: 0.9;">Total Users</span>
            </div>
            <div style="background: rgba(255,255,255,0.1); padding: 18px; border-radius: 16px; text-align: center; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1);">
                <span style="font-size: 2rem; font-weight: bold; display: block; margin-bottom: 5px;"><?php echo $total_students; ?></span>
                <span style="font-size: 0.9rem; opacity: 0.9;">Students</span>
            </div>
            <div style="background: rgba(255,255,255,0.1); padding: 18px; border-radius: 16px; text-align: center; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1);">
                <span style="font-size: 2rem; font-weight: bold; display: block; margin-bottom: 5px;"><?php echo $total_parents; ?></span>
                <span style="font-size: 0.9rem; opacity: 0.9;">Parents</span>
            </div>
            <div style="background: rgba(255,255,255,0.1); padding: 18px; border-radius: 16px; text-align: center; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1);">
                <span style="font-size: 2rem; font-weight: bold; display: block; margin-bottom: 5px;"><?php echo $total_teachers; ?></span>
                <span style="font-size: 0.9rem; opacity: 0.9;">Teachers</span>
            </div>
            <div style="background: rgba(255,255,255,0.1); padding: 18px; border-radius: 16px; text-align: center; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.1);">
                <span style="font-size: 2rem; font-weight: bold; display: block; margin-bottom: 5px;"><?php echo $total_courses; ?></span>
                <span style="font-size: 0.9rem; opacity: 0.9;">Courses</span>
            </div>
        </div>
    </div>

    <!-- ========== QUICK STATS CARDS - ENHANCED ========== -->
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 30px; margin-bottom: 40px;">
        <!-- Total Users Card -->
        <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 20px; border-bottom: 5px solid #4b6cb7; transition: all 0.3s;">
            <div style="width: 80px; height: 80px; background: #dbeafe; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; color: #1e40af;">
                <i class="fas fa-users"></i>
            </div>
            <div style="flex: 1;">
                <div style="color: var(--gray); font-size: 0.95rem; margin-bottom: 5px; font-weight: 500;">Total Users</div>
                <div style="font-size: 2.5rem; font-weight: bold; color: var(--dark); line-height: 1;"><?php echo $total_users; ?></div>
                <div style="display: flex; gap: 15px; margin-top: 10px; color: var(--gray); font-size: 0.85rem;">
                    <span><i class="fas fa-user-graduate"></i> <?php echo $total_students; ?> Students</span>
                    <span><i class="fas fa-user-friends"></i> <?php echo $total_parents; ?> Parents</span>
                </div>
                <div style="display: flex; align-items: center; gap: 5px; margin-top: 10px; color: #10b981; font-size: 0.85rem;">
                    <i class="fas fa-arrow-up"></i> 12% increase
                </div>
            </div>
        </div>

        <!-- Active Courses Card -->
        <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 20px; border-bottom: 5px solid #10b981; transition: all 0.3s;">
            <div style="width: 80px; height: 80px; background: #d1fae5; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; color: #065f46;">
                <i class="fas fa-book-open"></i>
            </div>
            <div style="flex: 1;">
                <div style="color: var(--gray); font-size: 0.95rem; margin-bottom: 5px; font-weight: 500;">Active Courses</div>
                <div style="font-size: 2.5rem; font-weight: bold; color: var(--dark); line-height: 1;"><?php echo $total_courses; ?></div>
                <div style="margin-top: 10px;">
                    <div style="height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; width: 100%;">
                        <div style="height: 100%; width: 85%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); border-radius: 4px;"></div>
                    </div>
                    <div style="display: flex; justify-content: space-between; margin-top: 8px;">
                        <span style="color: var(--gray); font-size: 0.85rem;">85% enrollment</span>
                        <span style="color: var(--primary); font-size: 0.85rem;"><i class="fas fa-chart-line"></i> 3 new</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Revenue Card -->
        <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 20px; border-bottom: 5px solid #f59e0b; transition: all 0.3s;">
            <div style="width: 80px; height: 80px; background: #fef3c7; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; color: #92400e;">
                <i class="fas fa-money-bill-wave"></i>
            </div>
            <div style="flex: 1;">
                <div style="color: var(--gray); font-size: 0.95rem; margin-bottom: 5px; font-weight: 500;">Total Revenue</div>
                <div style="font-size: 2rem; font-weight: bold; color: var(--dark); line-height: 1;">Rs. <?php echo number_format($total_revenue, 2); ?></div>
                <div style="display: flex; justify-content: space-between; margin-top: 10px;">
                    <span style="color: var(--gray); font-size: 0.85rem;">This Month:</span>
                    <span style="color: #10b981; font-size: 0.85rem; font-weight: 600;">Rs. 250,000</span>
                </div>
                <div style="display: flex; justify-content: space-between; margin-top: 5px;">
                    <span style="color: var(--gray); font-size: 0.85rem;">Pending:</span>
                    <span style="color: #f59e0b; font-size: 0.85rem; font-weight: 600;">Rs. <?php echo number_format($pending_fees, 2); ?></span>
                </div>
                <div style="display: flex; align-items: center; gap: 5px; margin-top: 10px; color: #10b981; font-size: 0.85rem;">
                    <i class="fas fa-arrow-up"></i> 18% growth
                </div>
            </div>
        </div>

        <!-- System Health Card -->
        <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 20px; border-bottom: 5px solid #8b5cf6; transition: all 0.3s;">
            <div style="width: 80px; height: 80px; background: #ede9fe; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; color: #5b21b6;">
                <i class="fas fa-heartbeat"></i>
            </div>
            <div style="flex: 1;">
                <div style="color: var(--gray); font-size: 0.95rem; margin-bottom: 5px; font-weight: 500;">System Health</div>
                <div style="font-size: 2.5rem; font-weight: bold; color: #10b981; line-height: 1;">98%</div>
                <div style="display: flex; gap: 20px; margin-top: 10px;">
                    <div>
                        <div style="color: var(--gray); font-size: 0.75rem;">Server Uptime</div>
                        <div style="font-weight: bold; color: var(--dark); font-size: 1.1rem;">99.9%</div>
                    </div>
                    <div>
                        <div style="color: var(--gray); font-size: 0.75rem;">Active Sessions</div>
                        <div style="font-weight: bold; color: var(--dark); font-size: 1.1rem;">45</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 5px; margin-top: 10px; color: #10b981; font-size: 0.85rem;">
                    <i class="fas fa-check-circle"></i> All systems normal
                </div>
            </div>
        </div>
    </div>

    <!-- ========== ADMIN DASHBOARD GRID - LIKE ANNOUNCEMENT PAGE ========== -->
    <div style="display: grid; grid-template-columns: 1fr 380px; gap: 35px; margin-bottom: 40px;">

        <!-- LEFT COLUMN -->
        <div>
            <!-- Quick Actions - Enhanced Grid -->
            <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); margin-bottom: 35px;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                        <i class="fas fa-bolt"></i>
                    </div>
                    <div>
                        <h2 style="color: var(--dark); font-size: 1.6rem; margin: 0; font-weight: 700;">Quick Actions</h2>
                        <p style="color: var(--gray); margin-top: 5px; font-size: 0.95rem;">Manage system with one click</p>
                    </div>
                </div>

                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 20px;">
                    <!-- Manage Users -->
                    <a href="manage_users.php" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 18px; padding: 22px; text-decoration: none; color: var(--dark); display: flex; align-items: center; gap: 18px; transition: all 0.3s;">
                        <div style="width: 60px; height: 60px; background: #dbeafe; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #1e40af;">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 5px; font-size: 1.1rem; font-weight: 600;">Manage Users</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0; line-height: 1.4;">Add, edit, or remove users</p>
                        </div>
                        <div style="color: #cbd5e1; font-size: 1.2rem;">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <!-- Add Courses -->
                    <a href="add_course.php" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 18px; padding: 22px; text-decoration: none; color: var(--dark); display: flex; align-items: center; gap: 18px; transition: all 0.3s;">
                        <div style="width: 60px; height: 60px; background: #d1fae5; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #065f46;">
                            <i class="fas fa-book-medical"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 5px; font-size: 1.1rem; font-weight: 600;">Add Courses</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0; line-height: 1.4;">Create new courses & assign teachers</p>
                        </div>
                        <div style="color: #cbd5e1; font-size: 1.2rem;">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <!-- View Reports -->
                    <a href="admin_reports.php" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 18px; padding: 22px; text-decoration: none; color: var(--dark); display: flex; align-items: center; gap: 18px; transition: all 0.3s;">
                        <div style="width: 60px; height: 60px; background: #fce7f3; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #be185d;">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 5px; font-size: 1.1rem; font-weight: 600;">View Reports</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0; line-height: 1.4;">Analytics & system reports</p>
                        </div>
                        <div style="color: #cbd5e1; font-size: 1.2rem;">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <!-- All Materials -->
                    <a href="all_materials.php" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 18px; padding: 22px; text-decoration: none; color: var(--dark); display: flex; align-items: center; gap: 18px; transition: all 0.3s;">
                        <div style="width: 60px; height: 60px; background: #fef3c7; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #92400e;">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 5px; font-size: 1.1rem; font-weight: 600;">All Materials</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0; line-height: 1.4;">Manage study materials</p>
                        </div>
                        <div style="color: #cbd5e1; font-size: 1.2rem;">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <!-- Fee Management -->
                    <a href="fee_management.php" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 18px; padding: 22px; text-decoration: none; color: var(--dark); display: flex; align-items: center; gap: 18px; transition: all 0.3s;">
                        <div style="width: 60px; height: 60px; background: #dcfce7; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #166534;">
                            <i class="fas fa-money-check-alt"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 5px; font-size: 1.1rem; font-weight: 600;">Fee Management</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0; line-height: 1.4;">Manage fees & payments</p>
                        </div>
                        <div style="color: #cbd5e1; font-size: 1.2rem;">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <!-- Announcements -->
                    <a href="announcements.php" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 18px; padding: 22px; text-decoration: none; color: var(--dark); display: flex; align-items: center; gap: 18px; transition: all 0.3s;">
                        <div style="width: 60px; height: 60px; background: #e0e7ff; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #4f46e5;">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 5px; font-size: 1.1rem; font-weight: 600;">Announcements</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0; line-height: 1.4;">Send notifications to users</p>
                        </div>
                        <div style="color: #cbd5e1; font-size: 1.2rem;">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <!-- System Settings -->
                    <a href="settings.php" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 18px; padding: 22px; text-decoration: none; color: var(--dark); display: flex; align-items: center; gap: 18px; transition: all 0.3s;">
                        <div style="width: 60px; height: 60px; background: #f3e8ff; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #7c3aed;">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 5px; font-size: 1.1rem; font-weight: 600;">System Settings</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0; line-height: 1.4;">Configure system preferences</p>
                        </div>
                        <div style="color: #cbd5e1; font-size: 1.2rem;">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <!-- Backup System -->
                    <a href="backup.php" style="background: #f8fafc; border: 2px solid #e2e8f0; border-radius: 18px; padding: 22px; text-decoration: none; color: var(--dark); display: flex; align-items: center; gap: 18px; transition: all 0.3s;">
                        <div style="width: 60px; height: 60px; background: #f0f9ff; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: #0369a1;">
                            <i class="fas fa-database"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 5px; font-size: 1.1rem; font-weight: 600;">Backup System</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0; line-height: 1.4;">Create system backup</p>
                        </div>
                        <div style="color: #cbd5e1; font-size: 1.2rem;">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Recent Activities - Timeline Style -->
            <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); margin-bottom: 35px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                            <i class="fas fa-history"></i>
                        </div>
                        <div>
                            <h2 style="color: var(--dark); font-size: 1.6rem; margin: 0; font-weight: 700;">Recent Activities</h2>
                            <p style="color: var(--gray); margin-top: 5px; font-size: 0.95rem;">Latest system events</p>
                        </div>
                    </div>
                    <a href="activity_log.php" style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 12px 25px; border-radius: 12px; text-decoration: none; font-weight: 500; display: flex; align-items: center; gap: 8px; transition: all 0.3s;">
                        <i class="fas fa-external-link-alt"></i> View Full Log
                    </a>
                </div>

                <div style="display: flex; flex-direction: column; gap: 20px; position: relative; padding-left: 20px;">
                    <div style="position: absolute; left: 31px; top: 10px; bottom: 10px; width: 2px; background: #e2e8f0;"></div>

                    <?php foreach ($activities as $activity): ?>
                        <div style="display: flex; gap: 20px; position: relative;">
                            <div style="width: 12px; height: 12px; background: #4b6cb7; border-radius: 50%; margin-top: 8px; border: 3px solid white; box-shadow: 0 0 0 2px #4b6cb7;"></div>
                            <div style="flex: 1; padding-bottom: 10px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <h4 style="color: var(--dark); font-size: 1rem; margin: 0; font-weight: 600;"><?php echo htmlspecialchars($activity['action']); ?></h4>
                                    <span style="color: var(--gray); font-size: 0.8rem;">
                                        <i class="far fa-clock"></i>
                                        <?php echo isset($activity['timestamp']) ? date('d M, h:i A', strtotime($activity['timestamp'])) : 'Just now'; ?>
                                    </span>
                                </div>
                                <p style="color: var(--gray); font-size: 0.9rem; margin: 0;"><?php echo htmlspecialchars($activity['details']); ?></p>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ========== NEW: TODAY'S SCHEDULE & QUICK STATS ========== -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px;">

                <!-- Today's Schedule Card -->
                <div style="background: white; border-radius: 24px; padding: 25px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f1f5f9;">
                        <div style="width: 45px; height: 45px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem;">
                            <i class="fas fa-calendar-alt"></i>
                        </div>
                        <div>
                            <h3 style="color: var(--dark); font-size: 1.3rem; margin: 0; font-weight: 700;">Today's Schedule</h3>
                            <p style="color: var(--gray); margin-top: 3px; font-size: 0.85rem;"><?php echo date('l, d M Y'); ?></p>
                        </div>
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 15px;">
                        <!-- Event 1 -->
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="width: 45px; height: 45px; background: #dbeafe; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #1e40af; font-size: 1.2rem;">
                                <i class="fas fa-chalkboard-teacher"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <h4 style="font-size: 0.95rem; font-weight: 600; margin: 0;">Staff Meeting</h4>
                                    <span style="background: #e2e8f0; padding: 3px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600;">10:00 AM</span>
                                </div>
                                <p style="color: var(--gray); font-size: 0.8rem; margin-top: 5px;">Conference Room A</p>
                            </div>
                        </div>

                        <!-- Event 2 -->
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="width: 45px; height: 45px; background: #d1fae5; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #065f46; font-size: 1.2rem;">
                                <i class="fas fa-user-graduate"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <h4 style="font-size: 0.95rem; font-weight: 600; margin: 0;">Student Orientation</h4>
                                    <span style="background: #e2e8f0; padding: 3px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600;">02:00 PM</span>
                                </div>
                                <p style="color: var(--gray); font-size: 0.8rem; margin-top: 5px;">Auditorium</p>
                            </div>
                        </div>

                        <!-- Event 3 -->
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="width: 45px; height: 45px; background: #fee2e2; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #991b1b; font-size: 1.2rem;">
                                <i class="fas fa-file-invoice"></i>
                            </div>
                            <div style="flex: 1;">
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <h4 style="font-size: 0.95rem; font-weight: 600; margin: 0;">Fee Submission Deadline</h4>
                                    <span style="background: #fee2e2; color: #991b1b; padding: 3px 10px; border-radius: 20px; font-size: 0.7rem; font-weight: 600;">Today</span>
                                </div>
                                <p style="color: var(--gray); font-size: 0.8rem; margin-top: 5px;">Last date for monthly fees</p>
                            </div>
                        </div>
                    </div>

                    <a href="calendar.php" style="display: block; text-align: center; margin-top: 20px; padding: 12px; background: #f8fafc; border-radius: 12px; color: var(--primary); text-decoration: none; font-size: 0.9rem; font-weight: 500; transition: all 0.3s; border: 1px solid #e2e8f0;">
                        <i class="fas fa-calendar-plus"></i> View Full Schedule
                    </a>
                </div>

                <!-- Quick Stats Card -->
                <div style="background: white; border-radius: 24px; padding: 25px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
                    <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid #f1f5f9;">
                        <div style="width: 45px; height: 45px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 12px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.2rem;">
                            <i class="fas fa-chart-simple"></i>
                        </div>
                        <div>
                            <h3 style="color: var(--dark); font-size: 1.3rem; margin: 0; font-weight: 700;">Quick Stats</h3>
                            <p style="color: var(--gray); margin-top: 3px; font-size: 0.85rem;">Today's overview</p>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                        <!-- Stat 1 -->
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); padding: 18px; border-radius: 16px; text-align: center;">
                            <div style="font-size: 1.8rem; color: #4b6cb7; margin-bottom: 8px;">
                                <i class="fas fa-user-clock"></i>
                            </div>
                            <div style="font-size: 1.6rem; font-weight: bold; color: var(--dark);">24</div>
                            <div style="color: var(--gray); font-size: 0.75rem; margin-top: 5px;">New Registrations</div>
                            <div style="color: #10b981; font-size: 0.7rem; margin-top: 5px;">
                                <i class="fas fa-arrow-up"></i> +8 today
                            </div>
                        </div>

                        <!-- Stat 2 -->
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); padding: 18px; border-radius: 16px; text-align: center;">
                            <div style="font-size: 1.8rem; color: #10b981; margin-bottom: 8px;">
                                <i class="fas fa-check-circle"></i>
                            </div>
                            <div style="font-size: 1.6rem; font-weight: bold; color: var(--dark);">156</div>
                            <div style="color: var(--gray); font-size: 0.75rem; margin-top: 5px;">Fee Payments</div>
                            <div style="color: #10b981; font-size: 0.7rem; margin-top: 5px;">
                                <i class="fas fa-arrow-up"></i> Rs. 450,000
                            </div>
                        </div>

                        <!-- Stat 3 -->
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); padding: 18px; border-radius: 16px; text-align: center;">
                            <div style="font-size: 1.8rem; color: #f59e0b; margin-bottom: 8px;">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div style="font-size: 1.6rem; font-weight: bold; color: var(--dark);">12</div>
                            <div style="color: var(--gray); font-size: 0.75rem; margin-top: 5px;">Pending Tasks</div>
                            <div style="color: #f59e0b; font-size: 0.7rem; margin-top: 5px;">
                                <i class="fas fa-exclamation-circle"></i> 3 urgent
                            </div>
                        </div>

                        <!-- Stat 4 -->
                        <div style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%); padding: 18px; border-radius: 16px; text-align: center;">
                            <div style="font-size: 1.8rem; color: #8b5cf6; margin-bottom: 8px;">
                                <i class="fas fa-users"></i>
                            </div>
                            <div style="font-size: 1.6rem; font-weight: bold; color: var(--dark);">89%</div>
                            <div style="color: var(--gray); font-size: 0.75rem; margin-top: 5px;">Attendance Rate</div>
                            <div style="color: #8b5cf6; font-size: 0.7rem; margin-top: 5px;">
                                <i class="fas fa-chart-line"></i> +5% vs yesterday
                            </div>
                        </div>
                    </div>

                    <div style="display: flex; justify-content: space-between; margin-top: 20px; padding-top: 15px; border-top: 1px solid #e2e8f0;">
                        <span style="color: var(--gray); font-size: 0.8rem;">
                            <i class="fas fa-circle" style="color: #4b6cb7; font-size: 0.5rem;"></i> System load: Normal
                        </span>
                        <span style="color: var(--gray); font-size: 0.8rem;">
                            <i class="fas fa-circle" style="color: #10b981; font-size: 0.5rem;"></i> Response time: 0.2s
                        </span>
                    </div>
                </div>
            </div>
        </div>

        <!-- RIGHT COLUMN -->
        <div>
            <!-- Recent Users -->
            <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); margin-bottom: 35px;">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <div>
                        <h2 style="color: var(--dark); font-size: 1.4rem; margin: 0; font-weight: 700;">Recent Users</h2>
                        <p style="color: var(--gray); margin-top: 5px; font-size: 0.9rem;">Newly registered</p>
                    </div>
                </div>

                <div style="display: flex; flex-direction: column; gap: 15px; margin-bottom: 25px;">
                    <?php foreach ($recent_users as $user): ?>
                        <div style="display: flex; align-items: center; gap: 15px; padding: 15px; background: #f8fafc; border-radius: 16px; transition: all 0.3s;">
                            <div style="width: 45px; height: 45px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.1rem;">
                                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                            </div>
                            <div style="flex: 1;">
                                <h4 style="margin-bottom: 5px; font-size: 1rem; font-weight: 600;"><?php echo htmlspecialchars($user['username']); ?></h4>
                                <span style="display: inline-block; padding: 4px 12px; border-radius: 20px; font-size: 0.75rem; font-weight: 600; 
                                    <?php
                                    if ($user['role'] == 'student') echo 'background: #dbeafe; color: #1e40af;';
                                    elseif ($user['role'] == 'parent') echo 'background: #dcfce7; color: #166534;';
                                    elseif ($user['role'] == 'teacher') echo 'background: #fef3c7; color: #92400e;';
                                    else echo 'background: #f3e8ff; color: #7c3aed;';
                                    ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </div>
                            <div style="text-align: right;">
                                <small style="color: var(--gray);">
                                    <?php echo isset($user['created_at']) ? date('d M', strtotime($user['created_at'])) : 'Today'; ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <a href="manage_users.php" style="display: block; width: 100%; text-align: center; padding: 16px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; border: none; border-radius: 14px; text-decoration: none; font-weight: 600; cursor: pointer; transition: all 0.3s;">
                    <i class="fas fa-user-cog"></i> Manage All Users
                </a>
            </div>

            <!-- System Alerts -->
            <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); margin-bottom: 35px;">
                <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <div>
                            <h2 style="color: var(--dark); font-size: 1.4rem; margin: 0; font-weight: 700;">System Alerts</h2>
                            <p style="color: var(--gray); margin-top: 5px; font-size: 0.9rem;">Attention required</p>
                        </div>
                    </div>
                    <span style="background: #ef4444; color: white; padding: 5px 14px; border-radius: 30px; font-size: 0.85rem; font-weight: 600;">3</span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <!-- Critical Alert -->
                    <div style="display: flex; align-items: center; gap: 15px; padding: 18px; background: #fef2f2; border-radius: 16px; border-left: 6px solid #ef4444;">
                        <div style="font-size: 1.8rem; color: #ef4444;">
                            <i class="fas fa-server"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 3px; font-size: 0.95rem; font-weight: 600;">Server Storage 90% Full</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0;">Consider expanding storage capacity</p>
                        </div>
                        <button style="padding: 8px 18px; background: white; border: 1px solid #ef4444; border-radius: 8px; color: #ef4444; font-size: 0.85rem; cursor: pointer; transition: all 0.3s; font-weight: 500;">
                            Fix Now
                        </button>
                    </div>

                    <!-- Warning Alert -->
                    <div style="display: flex; align-items: center; gap: 15px; padding: 18px; background: #fffbeb; border-radius: 16px; border-left: 6px solid #f59e0b;">
                        <div style="font-size: 1.8rem; color: #f59e0b;">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 3px; font-size: 0.95rem; font-weight: 600;">Security Update Available</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0;">Update system to latest version</p>
                        </div>
                        <button style="padding: 8px 18px; background: white; border: 1px solid #f59e0b; border-radius: 8px; color: #f59e0b; font-size: 0.85rem; cursor: pointer; transition: all 0.3s; font-weight: 500;">
                            Update
                        </button>
                    </div>

                    <!-- Info Alert -->
                    <div style="display: flex; align-items: center; gap: 15px; padding: 18px; background: #eff6ff; border-radius: 16px; border-left: 6px solid #3b82f6;">
                        <div style="font-size: 1.8rem; color: #3b82f6;">
                            <i class="fas fa-database"></i>
                        </div>
                        <div style="flex: 1;">
                            <h4 style="margin-bottom: 3px; font-size: 0.95rem; font-weight: 600;">Backup Due</h4>
                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0;">Last backup: 5 days ago</p>
                        </div>
                        <button style="padding: 8px 18px; background: white; border: 1px solid #3b82f6; border-radius: 8px; color: #3b82f6; font-size: 0.85rem; cursor: pointer; transition: all 0.3s; font-weight: 500;">
                            Backup
                        </button>
                    </div>
                </div>
            </div>

            <!-- User Distribution Chart -->
            <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                        <i class="fas fa-chart-pie"></i>
                    </div>
                    <div>
                        <h2 style="color: var(--dark); font-size: 1.4rem; margin: 0; font-weight: 700;">User Distribution</h2>
                        <p style="color: var(--gray); margin-top: 5px; font-size: 0.9rem;">Role-wise breakdown</p>
                    </div>
                </div>

                <div style="height: 220px; margin-bottom: 25px;">
                    <canvas id="userDistributionChart"></canvas>
                </div>

                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 15px;">
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="width: 14px; height: 14px; border-radius: 50%; background: #4b6cb7;"></span>
                        <span style="color: var(--gray); font-size: 0.9rem;">Students (65%)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="width: 14px; height: 14px; border-radius: 50%; background: #10b981;"></span>
                        <span style="color: var(--gray); font-size: 0.9rem;">Parents (25%)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="width: 14px; height: 14px; border-radius: 50%; background: #f59e0b;"></span>
                        <span style="color: var(--gray); font-size: 0.9rem;">Teachers (8%)</span>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <span style="width: 14px; height: 14px; border-radius: 50%; background: #8b5cf6;"></span>
                        <span style="color: var(--gray); font-size: 0.9rem;">Admins (2%)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== SYSTEM OVERVIEW - LIKE ANNOUNCEMENT PAGE STATS ========== -->
    <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                <i class="fas fa-tachometer-alt"></i>
            </div>
            <div>
                <h2 style="color: var(--dark); font-size: 1.6rem; margin: 0; font-weight: 700;">System Overview</h2>
                <p style="color: var(--gray); margin-top: 5px; font-size: 0.95rem;">Real-time system metrics</p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 30px;">
            <!-- Storage -->
            <div style="display: flex; align-items: center; gap: 20px;">
                <div style="width: 60px; height: 60px; background: #f0f4ff; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: var(--primary);">
                    <i class="fas fa-hdd"></i>
                </div>
                <div style="flex: 1;">
                    <h4 style="margin-bottom: 10px; color: var(--dark); font-size: 1rem; font-weight: 600;">Storage</h4>
                    <div style="height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; margin-bottom: 8px;">
                        <div style="height: 100%; width: 78%; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); border-radius: 4px;"></div>
                    </div>
                    <p style="color: var(--gray); font-size: 0.85rem; margin: 0;">78% used (15.6GB / 20GB)</p>
                </div>
            </div>

            <!-- Bandwidth -->
            <div style="display: flex; align-items: center; gap: 20px;">
                <div style="width: 60px; height: 60px; background: #f0f4ff; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: var(--primary);">
                    <i class="fas fa-network-wired"></i>
                </div>
                <div style="flex: 1;">
                    <h4 style="margin-bottom: 10px; color: var(--dark); font-size: 1rem; font-weight: 600;">Bandwidth</h4>
                    <div style="height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; margin-bottom: 8px;">
                        <div style="height: 100%; width: 45%; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); border-radius: 4px;"></div>
                    </div>
                    <p style="color: var(--gray); font-size: 0.85rem; margin: 0;">45% used this month</p>
                </div>
            </div>

            <!-- Memory -->
            <div style="display: flex; align-items: center; gap: 20px;">
                <div style="width: 60px; height: 60px; background: #f0f4ff; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: var(--primary);">
                    <i class="fas fa-memory"></i>
                </div>
                <div style="flex: 1;">
                    <h4 style="margin-bottom: 10px; color: var(--dark); font-size: 1rem; font-weight: 600;">Memory Usage</h4>
                    <div style="height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; margin-bottom: 8px;">
                        <div style="height: 100%; width: 62%; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); border-radius: 4px;"></div>
                    </div>
                    <p style="color: var(--gray); font-size: 0.85rem; margin: 0;">62% (3.1GB / 5GB)</p>
                </div>
            </div>

            <!-- CPU Load -->
            <div style="display: flex; align-items: center; gap: 20px;">
                <div style="width: 60px; height: 60px; background: #f0f4ff; border-radius: 16px; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; color: var(--primary);">
                    <i class="fas fa-microchip"></i>
                </div>
                <div style="flex: 1;">
                    <h4 style="margin-bottom: 10px; color: var(--dark); font-size: 1rem; font-weight: 600;">CPU Load</h4>
                    <div style="height: 8px; background: #e2e8f0; border-radius: 4px; overflow: hidden; margin-bottom: 8px;">
                        <div style="height: 100%; width: 35%; background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%); border-radius: 4px;"></div>
                    </div>
                    <p style="color: var(--gray); font-size: 0.85rem; margin: 0;">35% average load</p>
                </div>
            </div>
        </div>
    </div>

</div> <!-- End Main Container -->

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    // User Distribution Chart
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('userDistributionChart').getContext('2d');
        const userChart = new Chart(ctx, {
            type: 'doughnut',
            data: {
                labels: ['Students', 'Parents', 'Teachers', 'Admins'],
                datasets: [{
                    data: [65, 25, 8, 2],
                    backgroundColor: [
                        '#4b6cb7',
                        '#10b981',
                        '#f59e0b',
                        '#8b5cf6'
                    ],
                    borderWidth: 0,
                    hoverOffset: 15
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        display: false
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                return context.label + ': ' + context.raw + '%';
                            }
                        }
                    }
                },
                cutout: '70%'
            }
        });

        // Alert buttons functionality
        document.querySelectorAll('.btn-alert').forEach(btn => {
            btn.addEventListener('click', function() {
                const alertItem = this.closest('div[style*="border-left"]');
                if (alertItem) {
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                    this.disabled = true;

                    setTimeout(() => {
                        this.innerHTML = 'Done';
                        this.style.background = '#10b981';
                        this.style.color = 'white';
                        this.style.borderColor = '#10b981';

                        setTimeout(() => {
                            alertItem.style.opacity = '0';
                            alertItem.style.transform = 'translateX(-20px)';
                            setTimeout(() => {
                                alertItem.style.display = 'none';
                                const alertCount = document.querySelector('span[style*="background: #ef4444"]');
                                if (alertCount) {
                                    let count = parseInt(alertCount.textContent);
                                    if (count > 1) {
                                        alertCount.textContent = count - 1;
                                    } else {
                                        alertCount.style.display = 'none';
                                    }
                                }
                            }, 300);
                        }, 2000);
                    }, 1500);
                }
            });
        });
    });
</script>

<?php
// Include footer
include 'footer.php';
?>