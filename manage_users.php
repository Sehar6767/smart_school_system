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

// Handle actions (delete, block, activate)
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['action']) && isset($_POST['user_id'])) {
        $user_id = $_POST['user_id'];
        $action = $_POST['action'];

        switch ($action) {
            case 'delete':
                $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND id != ?");
                $stmt->execute([$user_id, $admin_id]);
                $message = "User deleted successfully!";
                break;

            case 'block':
                $stmt = $pdo->prepare("UPDATE users SET status = 'blocked' WHERE id = ?");
                $stmt->execute([$user_id]);
                $message = "User blocked successfully!";
                break;

            case 'activate':
                $stmt = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
                $stmt->execute([$user_id]);
                $message = "User activated successfully!";
                break;

            case 'make_admin':
                $stmt = $pdo->prepare("UPDATE users SET role = 'admin' WHERE id = ?");
                $stmt->execute([$user_id]);
                $message = "User promoted to admin!";
                break;
        }

        if (isset($message)) {
            $_SESSION['message'] = $message;
            header('Location: manage_users.php');
            exit();
        }
    }
}

// Search and filter functionality
$search = isset($_GET['search']) ? $_GET['search'] : '';
$role_filter = isset($_GET['role']) ? $_GET['role'] : 'all';
$status_filter = isset($_GET['status']) ? $_GET['status'] : 'all';

// Build query with filters - Now with LEFT JOIN to get student class
$query = "SELECT u.*, s.class_name as student_class FROM users u 
          LEFT JOIN students s ON u.id = s.parent_id WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.full_name LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if ($role_filter != 'all') {
    $query .= " AND u.role = ?";
    $params[] = $role_filter;
}

if ($status_filter != 'all') {
    $query .= " AND u.status = ?";
    $params[] = $status_filter;
}

$query .= " ORDER BY u.created_at DESC";

// ========== FIXED: Get total users separately ==========
$count_query = "SELECT COUNT(DISTINCT u.id) as total FROM users u 
                LEFT JOIN students s ON u.id = s.parent_id WHERE 1=1";
$count_params = [];

if (!empty($search)) {
    $count_query .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.full_name LIKE ?)";
    $count_params[] = $search_term;
    $count_params[] = $search_term;
    $count_params[] = $search_term;
}

if ($role_filter != 'all') {
    $count_query .= " AND u.role = ?";
    $count_params[] = $role_filter;
}

if ($status_filter != 'all') {
    $count_query .= " AND u.status = ?";
    $count_params[] = $status_filter;
}

$total_stmt = $pdo->prepare($count_query);
$total_stmt->execute($count_params);
$total_users = $total_stmt->fetch()['total'];

// Add pagination
$users_per_page = 10;
$total_pages = ceil($total_users / $users_per_page);
$current_page = isset($_GET['page']) ? max(1, min($total_pages, intval($_GET['page']))) : 1;
$offset = ($current_page - 1) * $users_per_page;

$query .= " LIMIT :limit OFFSET :offset";

// Fetch users with pagination
$stmt = $pdo->prepare($query);

foreach ($params as $key => $value) {
    if (is_int($key)) {
        $stmt->bindValue($key + 1, $value);
    } else {
        $stmt->bindValue($key, $value);
    }
}

$stmt->bindValue(':limit', $users_per_page, PDO::PARAM_INT);
$stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
$stmt->execute();
$users = $stmt->fetchAll();

// Get user statistics
$stats_stmt = $pdo->query("
    SELECT 
        role,
        COUNT(*) as count,
        (SELECT COUNT(*) FROM users) as total
    FROM users 
    GROUP BY role
");
$role_stats = $stats_stmt->fetchAll();

// Include header
include 'header.php';
?>

<!-- ========== MAIN CONTAINER - WIDE LIKE ADMIN DASHBOARD ========== -->
<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">

    <!-- ========== PAGE HEADER - EXACTLY LIKE ADMIN DASHBOARD ========== -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 30px 35px; border-radius: 20px; margin-bottom: 35px; box-shadow: 0 15px 35px rgba(75,108,183,0.3);">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; backdrop-filter: blur(10px);">
                <i class="fas fa-users-cog"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.3rem; margin: 0; font-weight: 700; letter-spacing: -0.5px;">Manage Users</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px; font-size: 1.1rem;">Manage all registered users in the system</p>
            </div>
            <div style="display: flex; gap: 15px;">
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2);">
                    <i class="fas fa-users"></i> Total: <?php echo $total_users; ?>
                </span>
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2);">
                    <i class="fas fa-filter"></i> Showing: <?php echo count($users); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Success Message -->
    <?php if (isset($_SESSION['message'])): ?>
        <div style="background: #d1fae5; border-left: 6px solid #10b981; color: #065f46; padding: 18px 25px; border-radius: 14px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);">
            <i class="fas fa-check-circle" style="font-size: 1.5rem;"></i>
            <div style="font-size: 1rem;"><?php echo $_SESSION['message']; ?></div>
            <?php unset($_SESSION['message']); ?>
        </div>
    <?php endif; ?>

    <!-- ========== STATISTICS CARDS - LIKE DASHBOARD ========== -->
    <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 30px; margin-bottom: 40px;">
        <!-- Students Card -->
        <div style="background: white; border-radius: 24px; padding: 25px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 20px; border-bottom: 5px solid #4b6cb7; transition: all 0.3s;">
            <div style="width: 70px; height: 70px; background: #dbeafe; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: #1e40af;">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div style="flex: 1;">
                <div style="color: var(--gray); font-size: 0.9rem; margin-bottom: 5px; font-weight: 500;">Students</div>
                <div style="font-size: 2.2rem; font-weight: bold; color: var(--dark); line-height: 1;">
                    <?php
                    $student_count = 0;
                    foreach ($role_stats as $stat) {
                        if ($stat['role'] == 'student') {
                            $student_count = $stat['count'];
                            break;
                        }
                    }
                    echo $student_count;
                    ?>
                </div>
                <div style="display: flex; align-items: center; gap: 5px; margin-top: 8px; color: #4b6cb7; font-size: 0.85rem; font-weight: 600;">
                    <i class="fas fa-chart-pie"></i>
                    <?php echo $total_users > 0 ? round(($student_count / $total_users) * 100, 1) : 0; ?>% of total
                </div>
            </div>
        </div>

        <!-- Parents Card -->
        <div style="background: white; border-radius: 24px; padding: 25px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 20px; border-bottom: 5px solid #10b981; transition: all 0.3s;">
            <div style="width: 70px; height: 70px; background: #d1fae5; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: #065f46;">
                <i class="fas fa-users"></i>
            </div>
            <div style="flex: 1;">
                <div style="color: var(--gray); font-size: 0.9rem; margin-bottom: 5px; font-weight: 500;">Parents</div>
                <div style="font-size: 2.2rem; font-weight: bold; color: var(--dark); line-height: 1;">
                    <?php
                    $parent_count = 0;
                    foreach ($role_stats as $stat) {
                        if ($stat['role'] == 'parent') {
                            $parent_count = $stat['count'];
                            break;
                        }
                    }
                    echo $parent_count;
                    ?>
                </div>
                <div style="display: flex; align-items: center; gap: 5px; margin-top: 8px; color: #10b981; font-size: 0.85rem; font-weight: 600;">
                    <i class="fas fa-chart-pie"></i>
                    <?php echo $total_users > 0 ? round(($parent_count / $total_users) * 100, 1) : 0; ?>% of total
                </div>
            </div>
        </div>

        <!-- Teachers Card -->
        <div style="background: white; border-radius: 24px; padding: 25px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 20px; border-bottom: 5px solid #f59e0b; transition: all 0.3s;">
            <div style="width: 70px; height: 70px; background: #fef3c7; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: #92400e;">
                <i class="fas fa-chalkboard-teacher"></i>
            </div>
            <div style="flex: 1;">
                <div style="color: var(--gray); font-size: 0.9rem; margin-bottom: 5px; font-weight: 500;">Teachers</div>
                <div style="font-size: 2.2rem; font-weight: bold; color: var(--dark); line-height: 1;">
                    <?php
                    $teacher_count = 0;
                    foreach ($role_stats as $stat) {
                        if ($stat['role'] == 'teacher') {
                            $teacher_count = $stat['count'];
                            break;
                        }
                    }
                    echo $teacher_count;
                    ?>
                </div>
                <div style="display: flex; align-items: center; gap: 5px; margin-top: 8px; color: #f59e0b; font-size: 0.85rem; font-weight: 600;">
                    <i class="fas fa-chart-pie"></i>
                    <?php echo $total_users > 0 ? round(($teacher_count / $total_users) * 100, 1) : 0; ?>% of total
                </div>
            </div>
        </div>

        <!-- Admins Card -->
        <div style="background: white; border-radius: 24px; padding: 25px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 20px; border-bottom: 5px solid #8b5cf6; transition: all 0.3s;">
            <div style="width: 70px; height: 70px; background: #ede9fe; border-radius: 20px; display: flex; align-items: center; justify-content: center; font-size: 2rem; color: #5b21b6;">
                <i class="fas fa-crown"></i>
            </div>
            <div style="flex: 1;">
                <div style="color: var(--gray); font-size: 0.9rem; margin-bottom: 5px; font-weight: 500;">Admins</div>
                <div style="font-size: 2.2rem; font-weight: bold; color: var(--dark); line-height: 1;">
                    <?php
                    $admin_count = 0;
                    foreach ($role_stats as $stat) {
                        if ($stat['role'] == 'admin') {
                            $admin_count = $stat['count'];
                            break;
                        }
                    }
                    echo $admin_count;
                    ?>
                </div>
                <div style="display: flex; align-items: center; gap: 5px; margin-top: 8px; color: #8b5cf6; font-size: 0.85rem; font-weight: 600;">
                    <i class="fas fa-chart-pie"></i>
                    <?php echo $total_users > 0 ? round(($admin_count / $total_users) * 100, 1) : 0; ?>% of total
                </div>
            </div>
        </div>
    </div>

    <!-- ========== SEARCH & FILTER SECTION - LIKE DASHBOARD CARDS ========== -->
    <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); margin-bottom: 35px;">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                <i class="fas fa-search"></i>
            </div>
            <div>
                <h2 style="color: var(--dark); font-size: 1.6rem; margin: 0; font-weight: 700;">Search & Filter Users</h2>
                <p style="color: var(--gray); margin-top: 5px; font-size: 0.95rem;">Find users by name, role or status</p>
            </div>
        </div>

        <form method="GET">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 25px; align-items: end;">
                <div style="display: flex; flex-direction: column;">
                    <label style="margin-bottom: 8px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-search" style="color: #4b6cb7;"></i> Search
                    </label>
                    <input type="text" name="search" placeholder="Search by name, username or email"
                        value="<?php echo htmlspecialchars($search); ?>"
                        style="width: 100%; padding: 14px 18px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 0.95rem; transition: all 0.3s; background: #f8fafc;">
                </div>

                <div style="display: flex; flex-direction: column;">
                    <label style="margin-bottom: 8px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-user-tag" style="color: #4b6cb7;"></i> Role
                    </label>
                    <select name="role" style="width: 100%; padding: 14px 18px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 0.95rem; background: #f8fafc;">
                        <option value="all" <?php echo $role_filter == 'all' ? 'selected' : ''; ?>>All Roles</option>
                        <option value="admin" <?php echo $role_filter == 'admin' ? 'selected' : ''; ?>>Admins</option>
                        <option value="student" <?php echo $role_filter == 'student' ? 'selected' : ''; ?>>Students</option>
                        <option value="parent" <?php echo $role_filter == 'parent' ? 'selected' : ''; ?>>Parents</option>
                        <option value="teacher" <?php echo $role_filter == 'teacher' ? 'selected' : ''; ?>>Teachers</option>
                    </select>
                </div>

                <div style="display: flex; flex-direction: column;">
                    <label style="margin-bottom: 8px; color: var(--dark); font-weight: 600; display: flex; align-items: center; gap: 8px;">
                        <i class="fas fa-circle" style="color: #4b6cb7;"></i> Status
                    </label>
                    <select name="status" style="width: 100%; padding: 14px 18px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 0.95rem; background: #f8fafc;">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="active" <?php echo $status_filter == 'active' ? 'selected' : ''; ?>>Active</option>
                        <option value="blocked" <?php echo $status_filter == 'blocked' ? 'selected' : ''; ?>>Blocked</option>
                        <option value="inactive" <?php echo $status_filter == 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                    </select>
                </div>

                <div style="display: flex; flex-direction: column; gap: 10px;">
                    <label style="opacity: 0;">&nbsp;</label>
                    <div style="display: flex; gap: 12px;">
                        <button type="submit" style="flex: 1; padding: 14px 25px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.3s;">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>
                        <a href="manage_users.php" style="padding: 14px 25px; background: #e2e8f0; color: var(--dark); border: none; border-radius: 12px; font-weight: 600; text-decoration: none; display: flex; align-items: center; justify-content: center; gap: 8px; transition: all 0.3s;">
                            <i class="fas fa-redo"></i> Reset
                        </a>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <!-- ========== USERS TABLE SECTION ========== -->
    <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
        <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
            <div style="display: flex; align-items: center; gap: 12px;">
                <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                    <i class="fas fa-list"></i>
                </div>
                <div>
                    <h2 style="color: var(--dark); font-size: 1.6rem; margin: 0; font-weight: 700;">Users List</h2>
                    <p style="color: var(--gray); margin-top: 5px; font-size: 0.95rem;">Showing <?php echo count($users); ?> of <?php echo $total_users; ?> users</p>
                </div>
            </div>
            <a href="add_user.php" style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 14px 28px; border: none; border-radius: 14px; font-weight: 600; text-decoration: none; display: flex; align-items: center; gap: 10px; transition: all 0.3s; box-shadow: 0 10px 20px -5px rgba(75,108,183,0.4);">
                <i class="fas fa-user-plus"></i> Add New User
            </a>
        </div>

        <?php if (empty($users)): ?>
            <div style="text-align: center; padding: 80px 40px; color: var(--gray); background: #f8fafc; border-radius: 20px;">
                <i class="fas fa-users-slash" style="font-size: 5rem; margin-bottom: 25px; opacity: 0.3; color: #4b6cb7;"></i>
                <h3 style="color: var(--dark); margin-bottom: 15px; font-size: 1.8rem;">No Users Found</h3>
                <p style="font-size: 1.1rem;">Try changing your search or filter criteria</p>
            </div>
        <?php else: ?>
            <div style="overflow-x: auto; border-radius: 16px; border: 1px solid #e2e8f0;">
                <table style="width: 100%; border-collapse: collapse; min-width: 1300px;">
                    <thead>
                        <tr style="background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);">
                            <th style="padding: 18px; text-align: left; color: var(--dark); font-weight: 600; border-bottom: 2px solid #e2e8f0;">ID</th>
                            <th style="padding: 18px; text-align: left; color: var(--dark); font-weight: 600; border-bottom: 2px solid #e2e8f0;">User</th>
                            <th style="padding: 18px; text-align: left; color: var(--dark); font-weight: 600; border-bottom: 2px solid #e2e8f0;">Role</th>
                            <th style="padding: 18px; text-align: left; color: var(--dark); font-weight: 600; border-bottom: 2px solid #e2e8f0;">Class</th>
                            <th style="padding: 18px; text-align: left; color: var(--dark); font-weight: 600; border-bottom: 2px solid #e2e8f0;">Status</th>
                            <th style="padding: 18px; text-align: left; color: var(--dark); font-weight: 600; border-bottom: 2px solid #e2e8f0;">Email</th>
                            <th style="padding: 18px; text-align: left; color: var(--dark); font-weight: 600; border-bottom: 2px solid #e2e8f0;">Registered</th>
                            <th style="padding: 18px; text-align: left; color: var(--dark); font-weight: 600; border-bottom: 2px solid #e2e8f0;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $user): ?>
                            <?php $is_current_admin = ($user['id'] == $admin_id); ?>
                            <tr style="transition: background 0.3s; border-bottom: 1px solid #e2e8f0;">
                                <td style="padding: 18px; font-weight: bold; color: var(--dark); font-family: monospace;">#<?php echo str_pad($user['id'], 4, '0', STR_PAD_LEFT); ?></td>
                                <td style="padding: 18px;">
                                    <div style="display: flex; align-items: center; gap: 15px;">
                                        <div style="width: 45px; height: 45px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold; font-size: 1.1rem;">
                                            <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                        </div>
                                        <div>
                                            <h4 style="margin-bottom: 5px; font-size: 1rem; color: var(--dark); font-weight: 600;"><?php echo htmlspecialchars($user['username']); ?></h4>
                                            <p style="color: var(--gray); font-size: 0.85rem; margin: 0;"><?php echo htmlspecialchars($user['full_name'] ?? 'No name'); ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td style="padding: 18px;">
                                    <span style="display: inline-block; padding: 8px 16px; border-radius: 30px; font-size: 0.85rem; font-weight: 600; background: 
                                        <?php echo $user['role'] == 'admin' ? '#f3e8ff' : ($user['role'] == 'student' ? '#dbeafe' : ($user['role'] == 'parent' ? '#dcfce7' : '#fef3c7')); ?>; 
                                        color: <?php echo $user['role'] == 'admin' ? '#7c3aed' : ($user['role'] == 'student' ? '#1e40af' : ($user['role'] == 'parent' ? '#166534' : '#92400e')); ?>; display: inline-flex; align-items: center; gap: 8px;">
                                        <i class="fas fa-<?php echo $user['role'] == 'admin' ? 'crown' : ($user['role'] == 'student' ? 'user-graduate' : ($user['role'] == 'parent' ? 'users' : 'chalkboard-teacher')); ?>"></i>
                                        <?php echo ucfirst($user['role']); ?>
                                    </span>
                                </td>
                                <td style="padding: 18px;">
                                    <?php if ($user['role'] == 'student'): ?>
                                        <span style="display: inline-block; padding: 8px 16px; background: #e0e7ff; color: #1e40af; border-radius: 30px; font-size: 0.85rem; font-weight: 600;">
                                            <i class="fas fa-graduation-cap"></i> <?php echo htmlspecialchars($user['student_class'] ?? 'N/A'); ?>
                                        </span>
                                    <?php else: ?>
                                        <span style="color: var(--gray); font-size: 0.85rem;">—</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 18px;">
                                    <span style="display: inline-block; padding: 8px 16px; border-radius: 30px; font-size: 0.85rem; font-weight: 600; background: 
                                        <?php echo ($user['status'] ?? 'active') == 'active' ? '#d1fae5' : (($user['status'] ?? '') == 'blocked' ? '#fee2e2' : '#fef3c7'); ?>; 
                                        color: <?php echo ($user['status'] ?? 'active') == 'active' ? '#065f46' : (($user['status'] ?? '') == 'blocked' ? '#991b1b' : '#92400e'); ?>; display: inline-flex; align-items: center; gap: 8px;">
                                        <i class="fas fa-circle" style="font-size: 0.6rem;"></i>
                                        <?php echo ucfirst($user['status'] ?? 'active'); ?>
                                    </span>
                                </td>
                                <td style="padding: 18px; max-width: 200px;">
                                    <?php if ($user['email']): ?>
                                        <a href="mailto:<?php echo htmlspecialchars($user['email']); ?>" style="color: #4b6cb7; text-decoration: none; display: flex; align-items: center; gap: 8px; transition: color 0.3s;">
                                            <i class="fas fa-envelope"></i>
                                            <?php echo htmlspecialchars($user['email']); ?>
                                        </a>
                                    <?php else: ?>
                                        <span style="color: var(--gray);">No email</span>
                                    <?php endif; ?>
                                </td>
                                <td style="padding: 18px; color: var(--gray); font-size: 0.9rem; white-space: nowrap;">
                                    <?php echo date('d M, Y', strtotime($user['created_at'])); ?>
                                </td>
                                <td style="padding: 18px;">
                                    <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                        <button onclick="viewUser(<?php echo $user['id']; ?>)"
                                            style="width: 40px; height: 40px; background: #dbeafe; border: none; border-radius: 10px; color: #1e40af; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s;" title="View Details">
                                            <i class="fas fa-eye"></i>
                                        </button>

                                        <button onclick="editUser(<?php echo $user['id']; ?>)"
                                            style="width: 40px; height: 40px; background: #fef3c7; border: none; border-radius: 10px; color: #92400e; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s;" title="Edit User">
                                            <i class="fas fa-edit"></i>
                                        </button>

                                        <?php if ($user['status'] == 'active' || !isset($user['status'])): ?>
                                            <button onclick="blockUser(<?php echo $user['id']; ?>)"
                                                <?php echo $is_current_admin ? 'disabled' : ''; ?>
                                                style="width: 40px; height: 40px; background: #fee2e2; border: none; border-radius: 10px; color: #991b1b; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s; <?php echo $is_current_admin ? 'opacity: 0.5; cursor: not-allowed;' : ''; ?>" title="Block User">
                                                <i class="fas fa-ban"></i>
                                            </button>
                                        <?php else: ?>
                                            <button onclick="activateUser(<?php echo $user['id']; ?>)"
                                                style="width: 40px; height: 40px; background: #d1fae5; border: none; border-radius: 10px; color: #065f46; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s;" title="Activate User">
                                                <i class="fas fa-check"></i>
                                            </button>
                                        <?php endif; ?>

                                        <?php if ($user['role'] != 'admin' && !$is_current_admin): ?>
                                            <button onclick="promoteToAdmin(<?php echo $user['id']; ?>)"
                                                style="width: 40px; height: 40px; background: #f3e8ff; border: none; border-radius: 10px; color: #7c3aed; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s;" title="Make Admin">
                                                <i class="fas fa-crown"></i>
                                            </button>
                                        <?php endif; ?>

                                        <button onclick="deleteUser(<?php echo $user['id']; ?>)"
                                            <?php echo $is_current_admin ? 'disabled' : ''; ?>
                                            style="width: 40px; height: 40px; background: #fee2e2; border: none; border-radius: 10px; color: #991b1b; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.3s; <?php echo $is_current_admin ? 'opacity: 0.5; cursor: not-allowed;' : ''; ?>" title="Delete User">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div style="display: flex; justify-content: center; align-items: center; gap: 20px; margin-top: 30px; padding-top: 20px; border-top: 1px solid #e2e8f0;">
                    <?php if ($current_page > 1): ?>
                        <a href="?page=<?php echo $current_page - 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>"
                            style="padding: 12px 24px; background: #f8fafc; color: var(--dark); text-decoration: none; border-radius: 12px; display: flex; align-items: center; gap: 8px; transition: all 0.3s; font-weight: 500; border: 1px solid #e2e8f0;">
                            <i class="fas fa-chevron-left"></i> Previous
                        </a>
                    <?php endif; ?>

                    <div style="display: flex; gap: 8px;">
                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <?php if ($i == $current_page): ?>
                                <span style="width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border-radius: 12px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; font-weight: 600;"><?php echo $i; ?></span>
                            <?php else: ?>
                                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>"
                                    style="width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border-radius: 12px; background: #f8fafc; color: var(--dark); text-decoration: none; transition: all 0.3s; border: 1px solid #e2e8f0;"><?php echo $i; ?></a>
                            <?php endif; ?>
                        <?php endfor; ?>
                    </div>

                    <?php if ($current_page < $total_pages): ?>
                        <a href="?page=<?php echo $current_page + 1; ?>&search=<?php echo urlencode($search); ?>&role=<?php echo $role_filter; ?>&status=<?php echo $status_filter; ?>"
                            style="padding: 12px 24px; background: #f8fafc; color: var(--dark); text-decoration: none; border-radius: 12px; display: flex; align-items: center; gap: 8px; transition: all 0.3s; font-weight: 500; border: 1px solid #e2e8f0;">
                            Next <i class="fas fa-chevron-right"></i>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        <?php endif; ?>
    </div>

    <!-- User Details Modal -->
    <div id="userModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center; padding: 20px;">
        <div style="background: white; border-radius: 24px; width: 100%; max-width: 500px; max-height: 90vh; overflow-y: auto; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">
            <div style="padding: 25px; border-bottom: 2px solid #f1f5f9; display: flex; justify-content: space-between; align-items: center;">
                <h3 style="margin: 0; color: var(--dark); font-size: 1.5rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-user" style="color: #4b6cb7;"></i> User Details
                </h3>
                <button onclick="closeModal()" style="background: none; border: none; font-size: 2rem; color: var(--gray); cursor: pointer; width: 44px; height: 44px; display: flex; align-items: center; justify-content: center; border-radius: 12px; transition: all 0.3s;">
                    &times;
                </button>
            </div>
            <div style="padding: 25px;">
                <div id="userDetails" style="display: flex; flex-direction: column; gap: 20px;">
                    <!-- Filled by JavaScript -->
                </div>
            </div>
        </div>
    </div>

</div> <!-- End Main Container -->

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    // View User Details
    function viewUser(userId) {
        const modal = document.getElementById('userModal');
        const detailsDiv = document.getElementById('userDetails');

        detailsDiv.innerHTML = `
            <div style="display: flex; flex-direction: column; gap: 15px;">
                <div style="display: flex; align-items: center; gap: 15px; padding: 20px; background: #f8fafc; border-radius: 16px;">
                    <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; font-weight: bold;">
                        U
                    </div>
                    <div>
                        <h4 style="font-size: 1.2rem; margin-bottom: 5px; color: var(--dark);">User ${userId}</h4>
                        <span style="display: inline-block; padding: 4px 12px; background: #dbeafe; color: #1e40af; border-radius: 20px; font-size: 0.8rem;">Student</span>
                    </div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div style="background: #f8fafc; padding: 15px; border-radius: 12px;">
                        <div style="color: var(--gray); font-size: 0.8rem; margin-bottom: 5px;">Username</div>
                        <div style="font-weight: 600; color: var(--dark);">user${userId}</div>
                    </div>
                    <div style="background: #f8fafc; padding: 15px; border-radius: 12px;">
                        <div style="color: var(--gray); font-size: 0.8rem; margin-bottom: 5px;">Full Name</div>
                        <div style="font-weight: 600; color: var(--dark);">Demo User ${userId}</div>
                    </div>
                </div>
                
                <div style="background: #f8fafc; padding: 15px; border-radius: 12px;">
                    <div style="color: var(--gray); font-size: 0.8rem; margin-bottom: 5px;">Email Address</div>
                    <div style="font-weight: 600; color: #4b6cb7;">user${userId}@school.edu.pk</div>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <div style="background: #f8fafc; padding: 15px; border-radius: 12px;">
                        <div style="color: var(--gray); font-size: 0.8rem; margin-bottom: 5px;">Status</div>
                        <div><span style="display: inline-block; padding: 6px 14px; background: #d1fae5; color: #065f46; border-radius: 30px; font-size: 0.8rem;"><i class="fas fa-circle" style="font-size: 0.5rem;"></i> Active</span></div>
                    </div>
                    <div style="background: #f8fafc; padding: 15px; border-radius: 12px;">
                        <div style="color: var(--gray); font-size: 0.8rem; margin-bottom: 5px;">Registered</div>
                        <div style="font-weight: 600; color: var(--dark);">15 Feb, 2024</div>
                    </div>
                </div>
                
                <div style="background: #f8fafc; padding: 15px; border-radius: 12px;">
                    <div style="color: var(--gray); font-size: 0.8rem; margin-bottom: 5px;">Last Login</div>
                    <div style="font-weight: 600; color: var(--dark);">Today, 10:30 AM</div>
                </div>
            </div>
        `;

        modal.style.display = 'flex';
    }

    // Close Modal
    function closeModal() {
        document.getElementById('userModal').style.display = 'none';
    }

    // Edit User
    function editUser(userId) {
        window.location.href = `edit_user.php?id=${userId}`;
    }

    // Block User
    function blockUser(userId) {
        Swal.fire({
            title: 'Block User?',
            text: "This user will no longer be able to access the system.",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, block user!',
            cancelButtonText: 'Cancel',
            background: 'white',
            borderRadius: '20px',
            iconColor: '#ef4444'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'block';

                const userIdInput = document.createElement('input');
                userIdInput.type = 'hidden';
                userIdInput.name = 'user_id';
                userIdInput.value = userId;

                form.appendChild(actionInput);
                form.appendChild(userIdInput);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Activate User
    function activateUser(userId) {
        Swal.fire({
            title: 'Activate User?',
            text: "This user will regain access to the system.",
            icon: 'info',
            showCancelButton: true,
            confirmButtonColor: '#10b981',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, activate user!',
            cancelButtonText: 'Cancel',
            background: 'white',
            borderRadius: '20px'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'activate';

                const userIdInput = document.createElement('input');
                userIdInput.type = 'hidden';
                userIdInput.name = 'user_id';
                userIdInput.value = userId;

                form.appendChild(actionInput);
                form.appendChild(userIdInput);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Promote to Admin
    function promoteToAdmin(userId) {
        Swal.fire({
            title: 'Make Admin?',
            html: `Are you sure you want to make this user an admin?<br><br>
                  <span style="background: #fef3c7; color: #92400e; padding: 8px 16px; border-radius: 30px; font-size: 0.85rem;">
                    <i class="fas fa-exclamation-triangle"></i> Admins have full system access!
                  </span>`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonColor: '#8b5cf6',
            cancelButtonColor: '#6b7280',
            confirmButtonText: 'Yes, make admin!',
            cancelButtonText: 'Cancel',
            background: 'white',
            borderRadius: '20px'
        }).then((result) => {
            if (result.isConfirmed) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'make_admin';

                const userIdInput = document.createElement('input');
                userIdInput.type = 'hidden';
                userIdInput.name = 'user_id';
                userIdInput.value = userId;

                form.appendChild(actionInput);
                form.appendChild(userIdInput);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Delete User
    function deleteUser(userId) {
        Swal.fire({
            title: 'Delete User?',
            text: "This action cannot be undone! All user data will be permanently deleted.",
            icon: 'error',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#3085d6',
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel',
            background: 'white',
            borderRadius: '20px',
            iconColor: '#ef4444',
            showLoaderOnConfirm: true,
            preConfirm: () => {
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = '';

                const actionInput = document.createElement('input');
                actionInput.type = 'hidden';
                actionInput.name = 'action';
                actionInput.value = 'delete';

                const userIdInput = document.createElement('input');
                userIdInput.type = 'hidden';
                userIdInput.name = 'user_id';
                userIdInput.value = userId;

                form.appendChild(actionInput);
                form.appendChild(userIdInput);
                document.body.appendChild(form);
                form.submit();
            }
        });
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('userModal');
        if (event.target == modal) {
            closeModal();
        }
    }

    // Close modal with Escape key
    document.addEventListener('keydown', function(event) {
        if (event.key === 'Escape') {
            closeModal();
        }
    });
</script>

<?php
// Include footer
include 'footer.php';
?>