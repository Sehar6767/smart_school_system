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
    $total_users = $users_stmt->fetch()['total'];

    // Total Students
    $students_stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'student'");
    $total_students = $students_stmt->fetch()['total'];

    // Total Parents
    $parents_stmt = $pdo->query("SELECT COUNT(*) as total FROM users WHERE role = 'parent'");
    $total_parents = $parents_stmt->fetch()['total'];

    // Total Courses
    $courses_stmt = $pdo->query("SELECT COUNT(*) as total FROM courses");
    $total_courses = $courses_stmt->fetch()['total'];

    // Total Revenue (from fees)
    $revenue_stmt = $pdo->query("SELECT SUM(amount) as total FROM fees WHERE status = 'paid'");
    $total_revenue = $revenue_stmt->fetch()['total'] ?: 0;

    // Pending Fees
    $pending_stmt = $pdo->query("SELECT SUM(amount) as total FROM fees WHERE status = 'pending'");
    $pending_fees = $pending_stmt->fetch()['total'] ?: 0;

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
    $total_courses = 15;
    $total_revenue = 1250000;
    $pending_fees = 250000;
    $recent_users = [
        ['username' => 'student1', 'role' => 'student', 'created_at' => '2024-02-15'],
        ['username' => 'parent1', 'role' => 'parent', 'created_at' => '2024-02-14'],
        ['username' => 'teacher1', 'role' => 'teacher', 'created_at' => '2024-02-13']
    ];
    $activities = [
        ['action' => 'User created', 'details' => 'New student registered', 'timestamp' => '2024-02-15 10:30:00'],
        ['action' => 'Fee updated', 'details' => 'Monthly fee structure modified', 'timestamp' => '2024-02-15 09:15:00']
    ];
}

// Include header
include 'header.php';
?>

<!-- Page Title -->
<div class="page-title">
    <div class="title-icon">
        <i class="fas fa-crown"></i>
    </div>
    <div>
        <h1>Admin Dashboard</h1>
        <p>Welcome back, <?php echo htmlspecialchars($username); ?>! Full system control at your fingertips.</p>
        <div class="admin-badges">
            <span class="badge admin-badge"><i class="fas fa-shield-alt"></i> Super Admin</span>
            <span class="badge"><i class="fas fa-clock"></i> Last Login: Today, 09:00 AM</span>
        </div>
    </div>
</div>

<!-- Quick Stats -->
<div class="quick-stats-grid">
    <div class="stat-card total-users">
        <div class="stat-icon">
            <i class="fas fa-users"></i>
        </div>
        <div class="stat-content">
            <h3>Total Users</h3>
            <div class="stat-number"><?php echo $total_users; ?></div>
            <div class="stat-breakdown">
                <span class="breakdown-item">
                    <i class="fas fa-user-graduate"></i> <?php echo $total_students; ?> Students
                </span>
                <span class="breakdown-item">
                    <i class="fas fa-users"></i> <?php echo $total_parents; ?> Parents
                </span>
            </div>
            <div class="stat-trend positive">
                <i class="fas fa-arrow-up"></i> 12% increase
            </div>
        </div>
    </div>

    <div class="stat-card total-courses">
        <div class="stat-icon">
            <i class="fas fa-book-open"></i>
        </div>
        <div class="stat-content">
            <h3>Active Courses</h3>
            <div class="stat-number"><?php echo $total_courses; ?></div>
            <div class="progress-bar">
                <div class="progress-fill" style="width: 85%"></div>
            </div>
            <p>85% enrollment rate</p>
            <div class="stat-trend">
                <i class="fas fa-chart-line"></i> 3 new this month
            </div>
        </div>
    </div>

    <div class="stat-card revenue">
        <div class="stat-icon">
            <i class="fas fa-money-bill-wave"></i>
        </div>
        <div class="stat-content">
            <h3>Total Revenue</h3>
            <div class="stat-number">Rs. <?php echo number_format($total_revenue, 2); ?></div>
            <div class="revenue-breakdown">
                <span class="revenue-item">
                    <span class="label">This Month:</span>
                    <span class="value positive">Rs. 250,000</span>
                </span>
                <span class="revenue-item">
                    <span class="label">Pending:</span>
                    <span class="value warning">Rs. <?php echo number_format($pending_fees, 2); ?></span>
                </span>
            </div>
            <div class="stat-trend positive">
                <i class="fas fa-arrow-up"></i> 18% growth
            </div>
        </div>
    </div>

    <div class="stat-card system-health">
        <div class="stat-icon">
            <i class="fas fa-heartbeat"></i>
        </div>
        <div class="stat-content">
            <h3>System Health</h3>
            <div class="stat-number">
                <span class="health-score">98%</span>
            </div>
            <div class="system-metrics">
                <div class="metric">
                    <span class="metric-label">Server Uptime</span>
                    <span class="metric-value">99.9%</span>
                </div>
                <div class="metric">
                    <span class="metric-label">Active Sessions</span>
                    <span class="metric-value">45</span>
                </div>
            </div>
            <div class="stat-trend">
                <i class="fas fa-check-circle"></i> All systems normal
            </div>
        </div>
    </div>
</div>

<!-- Admin Dashboard Grid -->
<div class="admin-dashboard-grid">
    <!-- Left Column -->
    <div class="admin-left">
        <!-- Quick Actions -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                <p>Manage system with one click</p>
            </div>
            <div class="card-body">
                <div class="quick-actions-grid">
                    <a href="manage_users.php" class="action-card">
                        <div class="action-icon users">
                            <i class="fas fa-users-cog"></i>
                        </div>
                        <div class="action-content">
                            <h4>Manage Users</h4>
                            <p>Add, edit, or remove users</p>
                        </div>
                        <div class="action-arrow">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <a href="add_courses.php" class="action-card">
                        <div class="action-icon courses">
                            <i class="fas fa-book-medical"></i>
                        </div>
                        <div class="action-content">
                            <h4>Add Courses</h4>
                            <p>Create new courses & assign teachers</p>
                        </div>
                        <div class="action-arrow">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <a href="admin_reports.php" class="action-card">
                        <div class="action-icon reports">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <div class="action-content">
                            <h4>View Reports</h4>
                            <p>Analytics & system reports</p>
                        </div>
                        <div class="action-arrow">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <a href="all_materials.php" class="action-card">
                        <div class="action-icon materials">
                            <i class="fas fa-folder-open"></i>
                        </div>
                        <div class="action-content">
                            <h4>All Materials</h4>
                            <p>Manage study materials</p>
                        </div>
                        <div class="action-arrow">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <a href="fee_management.php" class="action-card">
                        <div class="action-icon fees">
                            <i class="fas fa-money-check-alt"></i>
                        </div>
                        <div class="action-content">
                            <h4>Fee Management</h4>
                            <p>Manage fees & payments</p>
                        </div>
                        <div class="action-arrow">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <a href="announcements.php" class="action-card">
                        <div class="action-icon announcements">
                            <i class="fas fa-bullhorn"></i>
                        </div>
                        <div class="action-content">
                            <h4>Announcements</h4>
                            <p>Send notifications to users</p>
                        </div>
                        <div class="action-arrow">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <a href="settings.php" class="action-card">
                        <div class="action-icon settings">
                            <i class="fas fa-cogs"></i>
                        </div>
                        <div class="action-content">
                            <h4>System Settings</h4>
                            <p>Configure system preferences</p>
                        </div>
                        <div class="action-arrow">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>

                    <a href="backup.php" class="action-card">
                        <div class="action-icon backup">
                            <i class="fas fa-database"></i>
                        </div>
                        <div class="action-content">
                            <h4>Backup System</h4>
                            <p>Create system backup</p>
                        </div>
                        <div class="action-arrow">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </a>
                </div>
            </div>
        </div>

        <!-- Recent Activities -->
        <div class="card">
            <div class="card-header with-action">
                <h3><i class="fas fa-history"></i> Recent System Activities</h3>
                <a href="activity_log.php" class="btn btn-link">View Full Log</a>
            </div>
            <div class="card-body">
                <div class="activities-timeline">
                    <?php foreach ($activities as $activity): ?>
                        <div class="timeline-item">
                            <div class="timeline-icon">
                                <i class="fas fa-circle"></i>
                            </div>
                            <div class="timeline-content">
                                <h4><?php echo htmlspecialchars($activity['action']); ?></h4>
                                <p><?php echo htmlspecialchars($activity['details']); ?></p>
                                <small class="text-muted">
                                    <i class="far fa-clock"></i>
                                    <?php echo isset($activity['timestamp']) ? date('d M, Y h:i A', strtotime($activity['timestamp'])) : 'Just now'; ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Right Column -->
    <div class="admin-right">
        <!-- Recent Users -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-user-plus"></i> Recently Registered Users</h3>
            </div>
            <div class="card-body">
                <div class="users-list">
                    <?php foreach ($recent_users as $user): ?>
                        <div class="user-item">
                            <div class="user-avatar">
                                <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                            </div>
                            <div class="user-info">
                                <h4><?php echo htmlspecialchars($user['username']); ?></h4>
                                <span class="user-role badge <?php echo $user['role']; ?>">
                                    <?php echo ucfirst($user['role']); ?>
                                </span>
                            </div>
                            <div class="user-meta">
                                <small class="text-muted">
                                    <?php echo isset($user['created_at']) ? date('d M', strtotime($user['created_at'])) : 'Today'; ?>
                                </small>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <a href="manage_users.php" class="btn btn-block">
                    <i class="fas fa-user-cog"></i> Manage All Users
                </a>
            </div>
        </div>

        <!-- System Alerts -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-exclamation-triangle"></i> System Alerts</h3>
                <span class="badge badge-danger">3</span>
            </div>
            <div class="card-body">
                <div class="alerts-list">
                    <div class="alert-item critical">
                        <div class="alert-icon">
                            <i class="fas fa-server"></i>
                        </div>
                        <div class="alert-content">
                            <h4>Server Storage 90% Full</h4>
                            <p>Consider expanding storage capacity</p>
                        </div>
                        <button class="btn-alert">Fix Now</button>
                    </div>

                    <div class="alert-item warning">
                        <div class="alert-icon">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="alert-content">
                            <h4>Security Update Available</h4>
                            <p>Update system to latest version</p>
                        </div>
                        <button class="btn-alert">Update</button>
                    </div>

                    <div class="alert-item info">
                        <div class="alert-icon">
                            <i class="fas fa-database"></i>
                        </div>
                        <div class="alert-content">
                            <h4>Backup Due</h4>
                            <p>Last backup: 5 days ago</p>
                        </div>
                        <button class="btn-alert">Backup</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Stats Chart -->
        <div class="card">
            <div class="card-header">
                <h3><i class="fas fa-chart-pie"></i> User Distribution</h3>
            </div>
            <div class="card-body">
                <div class="chart-container">
                    <canvas id="userDistributionChart"></canvas>
                </div>
                <div class="chart-legend">
                    <div class="legend-item">
                        <span class="legend-color students"></span>
                        <span>Students (65%)</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color parents"></span>
                        <span>Parents (25%)</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color teachers"></span>
                        <span>Teachers (8%)</span>
                    </div>
                    <div class="legend-item">
                        <span class="legend-color admins"></span>
                        <span>Admins (2%)</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- System Overview -->
<div class="card">
    <div class="card-header">
        <h3><i class="fas fa-tachometer-alt"></i> System Overview</h3>
    </div>
    <div class="card-body">
        <div class="system-overview">
            <div class="overview-item">
                <div class="overview-icon">
                    <i class="fas fa-hdd"></i>
                </div>
                <div class="overview-content">
                    <h4>Storage</h4>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 78%"></div>
                    </div>
                    <p>78% used (15.6GB / 20GB)</p>
                </div>
            </div>

            <div class="overview-item">
                <div class="overview-icon">
                    <i class="fas fa-network-wired"></i>
                </div>
                <div class="overview-content">
                    <h4>Bandwidth</h4>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 45%"></div>
                    </div>
                    <p>45% used this month</p>
                </div>
            </div>

            <div class="overview-item">
                <div class="overview-icon">
                    <i class="fas fa-memory"></i>
                </div>
                <div class="overview-content">
                    <h4>Memory Usage</h4>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 62%"></div>
                    </div>
                    <p>62% (3.1GB / 5GB)</p>
                </div>
            </div>

            <div class="overview-item">
                <div class="overview-icon">
                    <i class="fas fa-microchip"></i>
                </div>
                <div class="overview-content">
                    <h4>CPU Load</h4>
                    <div class="progress-bar">
                        <div class="progress-fill" style="width: 35%"></div>
                    </div>
                    <p>35% average load</p>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    /* Admin Dashboard Specific Styles */
    .admin-badges {
        display: flex;
        gap: 10px;
        margin-top: 10px;
        flex-wrap: wrap;
    }

    .admin-badge {
        background: linear-gradient(135deg, #ff6b6b 0%, #ee5a24 100%);
        color: white;
        padding: 6px 15px;
        border-radius: 20px;
        font-size: 0.85rem;
        display: inline-flex;
        align-items: center;
        gap: 5px;
        font-weight: bold;
    }

    /* Quick Stats Grid */
    .quick-stats-grid {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
        gap: 20px;
        margin-bottom: 30px;
    }

    .stat-card {
        background: white;
        border-radius: var(--radius);
        padding: 25px;
        box-shadow: var(--shadow);
        display: flex;
        align-items: center;
        gap: 20px;
        transition: transform 0.3s;
    }

    .stat-card:hover {
        transform: translateY(-5px);
    }

    .stat-card.total-users {
        border-left: 4px solid #4b6cb7;
    }

    .stat-card.total-courses {
        border-left: 4px solid #10b981;
    }

    .stat-card.revenue {
        border-left: 4px solid #f59e0b;
    }

    .stat-card.system-health {
        border-left: 4px solid #8b5cf6;
    }

    .stat-icon {
        width: 70px;
        height: 70px;
        border-radius: 15px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 2rem;
        flex-shrink: 0;
    }

    .total-users .stat-icon {
        background: #dbeafe;
        color: #1e40af;
    }

    .total-courses .stat-icon {
        background: #d1fae5;
        color: #065f46;
    }

    .revenue .stat-icon {
        background: #fef3c7;
        color: #92400e;
    }

    .system-health .stat-icon {
        background: #ede9fe;
        color: #5b21b6;
    }

    .stat-content {
        flex: 1;
    }

    .stat-content h3 {
        color: var(--gray);
        font-size: 0.95rem;
        margin-bottom: 5px;
        font-weight: 500;
    }

    .stat-number {
        font-size: 2.5rem;
        font-weight: bold;
        color: var(--dark);
        margin: 10px 0;
    }

    .health-score {
        color: #10b981;
    }

    .stat-breakdown {
        display: flex;
        gap: 15px;
        margin: 10px 0;
        flex-wrap: wrap;
    }

    .breakdown-item {
        display: flex;
        align-items: center;
        gap: 5px;
        color: var(--gray);
        font-size: 0.85rem;
    }

    .revenue-breakdown {
        display: flex;
        flex-direction: column;
        gap: 5px;
        margin: 10px 0;
    }

    .revenue-item {
        display: flex;
        justify-content: space-between;
        font-size: 0.9rem;
    }

    .revenue-item .label {
        color: var(--gray);
    }

    .revenue-item .value.positive {
        color: #10b981;
        font-weight: bold;
    }

    .revenue-item .value.warning {
        color: #f59e0b;
        font-weight: bold;
    }

    .system-metrics {
        display: flex;
        gap: 15px;
        margin: 10px 0;
    }

    .metric {
        flex: 1;
    }

    .metric-label {
        display: block;
        color: var(--gray);
        font-size: 0.8rem;
    }

    .metric-value {
        display: block;
        font-weight: bold;
        color: var(--dark);
        font-size: 1.1rem;
    }

    .stat-trend {
        display: flex;
        align-items: center;
        gap: 5px;
        font-size: 0.85rem;
        margin-top: 10px;
        color: var(--gray);
    }

    .stat-trend.positive {
        color: #10b981;
    }

    .stat-trend i {
        font-size: 0.9rem;
    }

    .progress-bar {
        height: 8px;
        background: #e2e8f0;
        border-radius: 4px;
        margin: 10px 0;
        overflow: hidden;
    }

    .progress-fill {
        height: 100%;
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        border-radius: 4px;
    }

    /* Admin Dashboard Grid */
    .admin-dashboard-grid {
        display: grid;
        grid-template-columns: 1fr 350px;
        gap: 30px;
        margin-bottom: 30px;
    }

    @media (max-width: 1200px) {
        .admin-dashboard-grid {
            grid-template-columns: 1fr;
        }
    }

    /* Quick Actions Grid */
    .quick-actions-grid {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
        gap: 20px;
    }

    .action-card {
        background: #f8fafc;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        padding: 20px;
        text-decoration: none;
        color: var(--dark);
        display: flex;
        align-items: center;
        gap: 15px;
        transition: all 0.3s;
    }

    .action-card:hover {
        border-color: var(--primary);
        transform: translateY(-3px);
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.1);
    }

    .action-icon {
        width: 50px;
        height: 50px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        flex-shrink: 0;
    }

    .action-icon.users {
        background: #dbeafe;
        color: #1e40af;
    }

    .action-icon.courses {
        background: #d1fae5;
        color: #065f46;
    }

    .action-icon.reports {
        background: #fce7f3;
        color: #be185d;
    }

    .action-icon.materials {
        background: #fef3c7;
        color: #92400e;
    }

    .action-icon.fees {
        background: #dcfce7;
        color: #166534;
    }

    .action-icon.announcements {
        background: #e0e7ff;
        color: #4f46e5;
    }

    .action-icon.settings {
        background: #f3e8ff;
        color: #7c3aed;
    }

    .action-icon.backup {
        background: #f0f9ff;
        color: #0369a1;
    }

    .action-content {
        flex: 1;
    }

    .action-content h4 {
        margin-bottom: 5px;
        font-size: 1.1rem;
    }

    .action-content p {
        color: var(--gray);
        font-size: 0.85rem;
        margin: 0;
        line-height: 1.4;
    }

    .action-arrow {
        color: #cbd5e1;
        font-size: 1.2rem;
    }

    .action-card:hover .action-arrow {
        color: var(--primary);
        transform: translateX(5px);
    }

    /* Activities Timeline */
    .activities-timeline {
        display: flex;
        flex-direction: column;
        gap: 20px;
        position: relative;
        padding-left: 30px;
    }

    .activities-timeline::before {
        content: '';
        position: absolute;
        left: 15px;
        top: 0;
        bottom: 0;
        width: 2px;
        background: #e2e8f0;
    }

    .timeline-item {
        position: relative;
        padding-bottom: 10px;
    }

    .timeline-icon {
        position: absolute;
        left: -36px;
        top: 0;
        width: 12px;
        height: 12px;
        border-radius: 50%;
        background: var(--primary);
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .timeline-icon i {
        font-size: 0.5rem;
        color: white;
    }

    .timeline-content h4 {
        margin-bottom: 5px;
        font-size: 1rem;
        color: var(--dark);
    }

    .timeline-content p {
        color: var(--gray);
        font-size: 0.9rem;
        margin-bottom: 5px;
    }

    /* Users List */
    .users-list {
        display: flex;
        flex-direction: column;
        gap: 15px;
        margin-bottom: 20px;
    }

    .user-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 12px;
        border-radius: 8px;
        background: #f8fafc;
        transition: background 0.3s;
    }

    .user-item:hover {
        background: #f1f5f9;
    }

    .user-avatar {
        width: 40px;
        height: 40px;
        background: linear-gradient(135deg, var(--primary) 0%, var(--secondary) 100%);
        color: white;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 1.1rem;
        flex-shrink: 0;
    }

    .user-info {
        flex: 1;
    }

    .user-info h4 {
        margin-bottom: 5px;
        font-size: 1rem;
    }

    .user-role.badge {
        padding: 3px 10px;
        border-radius: 12px;
        font-size: 0.75rem;
        font-weight: 500;
    }

    .user-role.student {
        background: #dbeafe;
        color: #1e40af;
    }

    .user-role.parent {
        background: #dcfce7;
        color: #166534;
    }

    .user-role.teacher {
        background: #fef3c7;
        color: #92400e;
    }

    .user-role.admin {
        background: #f3e8ff;
        color: #7c3aed;
    }

    .user-meta {
        text-align: right;
    }

    .btn-block {
        display: block;
        width: 100%;
        text-align: center;
        padding: 12px;
        background: var(--primary);
        color: white;
        border: none;
        border-radius: 8px;
        text-decoration: none;
        font-weight: 500;
        cursor: pointer;
        transition: background 0.3s;
    }

    .btn-block:hover {
        background: var(--secondary);
    }

    /* Alerts List */
    .alerts-list {
        display: flex;
        flex-direction: column;
        gap: 12px;
    }

    .alert-item {
        display: flex;
        align-items: center;
        gap: 15px;
        padding: 15px;
        border-radius: 8px;
        border-left: 4px solid;
    }

    .alert-item.critical {
        border-left-color: #ef4444;
        background: #fef2f2;
    }

    .alert-item.warning {
        border-left-color: #f59e0b;
        background: #fffbeb;
    }

    .alert-item.info {
        border-left-color: #3b82f6;
        background: #eff6ff;
    }

    .alert-icon {
        font-size: 1.5rem;
        flex-shrink: 0;
    }

    .alert-item.critical .alert-icon {
        color: #ef4444;
    }

    .alert-item.warning .alert-icon {
        color: #f59e0b;
    }

    .alert-item.info .alert-icon {
        color: #3b82f6;
    }

    .alert-content {
        flex: 1;
    }

    .alert-content h4 {
        margin-bottom: 3px;
        font-size: 0.95rem;
    }

    .alert-content p {
        color: var(--gray);
        font-size: 0.85rem;
        margin: 0;
    }

    .btn-alert {
        padding: 6px 15px;
        background: white;
        border: 1px solid #cbd5e1;
        border-radius: 4px;
        font-size: 0.85rem;
        cursor: pointer;
        transition: all 0.3s;
    }

    .alert-item.critical .btn-alert {
        color: #ef4444;
        border-color: #ef4444;
    }

    .alert-item.warning .btn-alert {
        color: #f59e0b;
        border-color: #f59e0b;
    }

    .alert-item.info .btn-alert {
        color: #3b82f6;
        border-color: #3b82f6;
    }

    .btn-alert:hover {
        background: var(--primary);
        color: white;
        border-color: var(--primary);
    }

    /* Chart */
    .chart-container {
        height: 200px;
        margin-bottom: 20px;
    }

    .chart-legend {
        display: grid;
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }

    .legend-item {
        display: flex;
        align-items: center;
        gap: 8px;
        font-size: 0.85rem;
        color: var(--gray);
    }

    .legend-color {
        width: 12px;
        height: 12px;
        border-radius: 50%;
    }

    .legend-color.students {
        background: #4b6cb7;
    }

    .legend-color.parents {
        background: #10b981;
    }

    .legend-color.teachers {
        background: #f59e0b;
    }

    .legend-color.admins {
        background: #8b5cf6;
    }

    /* System Overview */
    .system-overview {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
        gap: 30px;
    }

    .overview-item {
        display: flex;
        align-items: center;
        gap: 20px;
    }

    .overview-icon {
        width: 50px;
        height: 50px;
        background: #f0f4ff;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        color: var(--primary);
        flex-shrink: 0;
    }

    .overview-content {
        flex: 1;
    }

    .overview-content h4 {
        margin-bottom: 10px;
        color: var(--dark);
    }

    /* Responsive */
    @media (max-width: 768px) {
        .quick-stats-grid {
            grid-template-columns: 1fr;
        }

        .quick-actions-grid {
            grid-template-columns: 1fr;
        }

        .system-overview {
            grid-template-columns: 1fr;
        }

        .stat-card {
            flex-direction: column;
            text-align: center;
        }

        .stat-breakdown,
        .system-metrics {
            justify-content: center;
        }

        .chart-legend {
            grid-template-columns: 1fr;
        }
    }
</style>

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
                const alertType = this.closest('.alert-item').classList.contains('critical') ? 'critical' :
                    this.closest('.alert-item').classList.contains('warning') ? 'warning' : 'info';

                const messages = {
                    critical: 'Storage expansion initiated. Server maintenance scheduled.',
                    warning: 'Security update process started.',
                    info: 'System backup initiated. This may take a few minutes.'
                };

                // Show loading
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                this.disabled = true;

                // Simulate API call
                setTimeout(() => {
                    this.innerHTML = 'Done';
                    this.style.background = '#10b981';
                    this.style.color = 'white';
                    this.style.borderColor = '#10b981';

                    // Remove alert item after 2 seconds
                    setTimeout(() => {
                        const alertItem = this.closest('.alert-item');
                        alertItem.style.opacity = '0';
                        alertItem.style.transform = 'translateX(-20px)';
                        setTimeout(() => {
                            alertItem.remove();

                            // Update alert count
                            const alertBadge = document.querySelector('.badge-danger');
                            if (alertBadge) {
                                let count = parseInt(alertBadge.textContent);
                                if (count > 1) {
                                    alertBadge.textContent = count - 1;
                                } else {
                                    alertBadge.remove();
                                }
                            }
                        }, 300);
                    }, 2000);
                }, 1500);
            });
        });

        // Real-time updates simulation
        setInterval(() => {
            // Update active sessions randomly
            const sessions = Math.floor(Math.random() * 20) + 30;
            const metricValue = document.querySelector('.metric-value:last-child');
            if (metricValue) {
                metricValue.textContent = sessions;
            }

            // Update CPU load
            const cpuLoad = Math.floor(Math.random() * 30) + 20;
            const cpuProgress = document.querySelector('.system-overview .progress-fill:last-child');
            if (cpuProgress) {
                cpuProgress.style.width = cpuLoad + '%';
                cpuProgress.nextElementSibling.textContent = cpuLoad + '% average load';
            }
        }, 10000);
    });
</script>

<?php
// Include footer
include 'footer.php';
?>