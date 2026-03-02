<?php
session_start();
if (!isset($_SESSION['role'])) {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$user_id = $_SESSION['user_id'];
$user_role = $_SESSION['role'];
$username = $_SESSION['username'];

// Get announcements based on role
$announcements = [];
$can_create = in_array($user_role, ['admin', 'teacher']);

try {
    // Base query
    $sql = "SELECT DISTINCT
        a.*, 
        u.username as creator_name,
        u.full_name as creator_full_name,
        GROUP_CONCAT(DISTINCT ac.category_name) as category_names
        FROM announcements a
        LEFT JOIN users u ON a.created_by = u.id
        LEFT JOIN announcement_category_links acl ON a.id = acl.announcement_id
        LEFT JOIN announcement_categories ac ON acl.category_id = ac.id
        WHERE a.status = 'published'
        AND a.start_date <= CURDATE()
        AND a.end_date >= CURDATE()";

    // Add role-based conditions
    $params = [];

    switch ($user_role) {
        case 'admin':
            // Admin sees all announcements
            $sql .= " AND (a.target_audience IN ('all', 'teachers', 'admin') OR a.created_by = ?)";
            $params[] = $user_id;
            break;

        case 'teacher':
            // Teachers see: all, teachers, and their own created
            $sql .= " AND (a.target_audience IN ('all', 'teachers') OR a.created_by = ?)";
            $params[] = $user_id;
            break;

        case 'student':
            // Students see: all, students, and specific to them
            $sql .= " AND (a.target_audience IN ('all', 'students') OR 
                     (a.target_audience = 'specific_student' AND FIND_IN_SET(?, a.target_ids)))";
            $params[] = $user_id;
            break;

        case 'parent':
            // Parents see: all, parents
            $sql .= " AND a.target_audience IN ('all', 'parents')";
            break;

        default:
            $sql .= " AND a.target_audience = 'all'";
    }

    $sql .= " GROUP BY a.id ORDER BY 
        CASE a.priority 
            WHEN 'urgent' THEN 1
            WHEN 'important' THEN 2
            ELSE 3
        END,
        a.created_at DESC";

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // Use dummy data
    $announcements = [
        [
            'id' => 1,
            'title' => 'School Announcement',
            'content' => 'This is a sample announcement.',
            'priority' => 'normal',
            'created_at' => date('Y-m-d H:i:s'),
            'creator_full_name' => 'Admin',
            'category_names' => 'General'
        ]
    ];
}

?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Announcements - Smart School</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        :root {
            --primary: #4b6cb7;
            --primary-dark: #182848;
            --success: #10b981;
            --warning: #f59e0b;
            --danger: #ef4444;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        body {
            background: #f5f7fa;
            color: var(--dark);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
            flex: 1;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
        }

        .header-left h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .header-left h1 i {
            background: rgba(255, 255, 255, 0.2);
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .header-left p {
            font-size: 1.1rem;
            opacity: 0.9;
        }

        .btn-create {
            background: white;
            color: var(--primary);
            padding: 12px 25px;
            border-radius: 8px;
            text-decoration: none;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
        }

        .btn-create:hover {
            background: var(--primary);
            color: white;
            transform: translateY(-2px);
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 3fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Main Content Area */
        .main-content {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .section-title {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--light);
        }

        .section-title i {
            color: var(--primary);
            background: var(--light);
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        /* Filters Section */
        .filters {
            background: var(--light);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 25px;
        }

        .filter-group {
            display: flex;
            gap: 15px;
            align-items: center;
            flex-wrap: wrap;
        }

        .filter-item {
            display: flex;
            flex-direction: column;
            gap: 8px;
        }

        .filter-item label {
            font-size: 0.9rem;
            color: var(--gray);
            font-weight: 500;
        }

        .filter-item select {
            padding: 10px 15px;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.95rem;
            min-width: 150px;
            background: white;
        }

        .btn-filter {
            background: var(--primary);
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 0.95rem;
        }

        /* Announcements Grid */
        .announcements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 20px;
        }

        @media (max-width: 768px) {
            .announcements-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Announcement Card */
        .announcement-card {
            background: white;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.08);
            transition: transform 0.3s, box-shadow 0.3s;
            border: 1px solid #e2e8f0;
            border-top: 4px solid;
            height: 100%;
            display: flex;
            flex-direction: column;
        }

        .announcement-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.12);
        }

        .announcement-card.priority-urgent {
            border-top-color: var(--danger);
        }

        .announcement-card.priority-important {
            border-top-color: var(--warning);
        }

        .announcement-card.priority-normal {
            border-top-color: var(--primary);
        }

        .announcement-header {
            padding: 20px 20px 15px;
            border-bottom: 1px solid #e2e8f0;
        }

        .announcement-title {
            font-size: 1.2rem;
            color: var(--dark);
            margin-bottom: 12px;
            line-height: 1.4;
            font-weight: 600;
        }

        .announcement-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 8px;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge.priority-urgent {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge.priority-important {
            background: #fef3c7;
            color: #92400e;
        }

        .badge.priority-normal {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge.new {
            background: #10b981;
            color: white;
        }

        .announcement-content {
            padding: 20px;
            color: var(--dark);
            line-height: 1.6;
            flex-grow: 1;
            max-height: 180px;
            overflow: hidden;
            position: relative;
            font-size: 0.95rem;
        }

        .announcement-content.expanded {
            max-height: none;
        }

        .read-more {
            position: absolute;
            bottom: 0;
            right: 0;
            background: linear-gradient(to right, transparent, white 70%);
            padding-left: 40px;
            color: var(--primary);
            cursor: pointer;
            font-weight: 500;
            font-size: 0.9rem;
        }

        .announcement-footer {
            padding: 15px 20px;
            background: #f8fafc;
            border-top: 1px solid #e2e8f0;
        }

        .footer-content {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
            font-size: 0.85rem;
        }

        .creator-info {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--gray);
        }

        .creator-info i {
            color: var(--primary);
        }

        .date-info {
            color: var(--gray);
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .category-tag {
            display: inline-block;
            padding: 3px 8px;
            background: var(--light);
            color: var(--dark);
            border-radius: 12px;
            font-size: 0.75rem;
            margin: 2px;
            border: 1px solid #e2e8f0;
        }

        /* Right Sidebar */
        .right-sidebar {
            display: flex;
            flex-direction: column;
            gap: 25px;
        }

        .sidebar-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: var(--shadow);
        }

        .sidebar-card h3 {
            font-size: 1.3rem;
            color: var(--dark);
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .sidebar-card h3 i {
            color: var(--primary);
        }

        /* Role Info */
        .role-info {
            background: linear-gradient(135deg, var(--primary) 0%, #3b82f6 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }

        .role-icon {
            font-size: 2.5rem;
            margin-bottom: 15px;
            opacity: 0.9;
        }

        .role-name {
            font-size: 1.1rem;
            font-weight: 500;
            margin-bottom: 5px;
        }

        .role-description {
            font-size: 0.9rem;
            opacity: 0.8;
            line-height: 1.5;
        }

        /* Quick Stats */
        .quick-stats {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
        }

        .stat-item {
            background: var(--light);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
        }

        .stat-value {
            display: block;
            font-size: 1.5rem;
            font-weight: bold;
            color: var(--primary);
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.85rem;
            color: var(--gray);
        }

        /* Announcement Types */
        .type-item {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 10px;
            background: var(--light);
            border-left: 4px solid;
            transition: all 0.3s;
        }

        .type-item:hover {
            background: white;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
        }

        .type-item.admin {
            border-left-color: var(--danger);
        }

        .type-item.teacher {
            border-left-color: var(--warning);
        }

        .type-item.student {
            border-left-color: var(--success);
        }

        .type-item.parent {
            border-left-color: var(--primary);
        }

        .type-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .type-icon.admin {
            background: var(--danger);
        }

        .type-icon.teacher {
            background: var(--warning);
        }

        .type-icon.student {
            background: var(--success);
        }

        .type-icon.parent {
            background: var(--primary);
        }

        .type-details h4 {
            font-size: 1rem;
            margin-bottom: 3px;
            color: var(--dark);
        }

        .type-details p {
            font-size: 0.8rem;
            color: var(--gray);
        }

        /* No Data */
        .no-data {
            text-align: center;
            padding: 50px 20px;
            color: var(--gray);
            background: white;
            border-radius: 12px;
            border: 2px dashed #e2e8f0;
        }

        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.4;
        }

        /* Role Badge */
        .role-badge {
            background: white;
            color: var(--primary);
            padding: 3px 12px;
            border-radius: 20px;
            font-size: 0.75rem;
            text-transform: uppercase;
            font-weight: 600;
            margin-left: 10px;
            border: 1px solid rgba(255, 255, 255, 0.3);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .page-header {
                padding: 20px;
            }

            .filter-group {
                flex-direction: column;
                align-items: stretch;
            }

            .filter-item select {
                width: 100%;
            }

            .btn-filter {
                width: 100%;
                justify-content: center;
            }

            .dashboard-grid {
                gap: 20px;
            }

            .main-content,
            .sidebar-card {
                padding: 20px;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <div class="header-left">
                <h1>
                    <i class="fas fa-bullhorn"></i>
                    School Announcements
                </h1>
                <p>
                    Welcome, <strong><?php echo htmlspecialchars($username); ?></strong>
                    <span class="role-badge"><?php echo $user_role; ?></span>
                </p>
            </div>

            <!-- Create Announcement Button -->
            <?php if ($can_create): ?>
                <?php
                // Determine which file to link to based on role
                if ($user_role == 'admin') {
                    $create_link = 'admin_announcements.php';
                } elseif ($user_role == 'teacher') {
                    $create_link = 'teacher_announcements.php';
                } else {
                    $create_link = 'create_announcement.php';
                }
                ?>

                <a href="<?php echo $create_link; ?>" class="btn-create">
                    <i class="fas fa-plus"></i> Create Announcement
                </a>
            <?php endif; ?>
        </div>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Main Content (Announcements) -->
            <div class="main-content">
                <h2 class="section-title">
                    <i class="fas fa-newspaper"></i>
                    All Announcements
                </h2>

                <!-- Filters -->
                <div class="filters">
                    <div class="filter-group">
                        <div class="filter-item">
                            <label for="priority"><i class="fas fa-filter"></i> Priority</label>
                            <select id="priority">
                                <option value="all">All Priorities</option>
                                <option value="urgent">Urgent</option>
                                <option value="important">Important</option>
                                <option value="normal">Normal</option>
                            </select>
                        </div>

                        <div class="filter-item">
                            <label for="category"><i class="fas fa-tag"></i> Category</label>
                            <select id="category">
                                <option value="all">All Categories</option>
                                <option value="general">General</option>
                                <option value="academic">Academic</option>
                                <option value="exam">Exam</option>
                                <option value="event">Event</option>
                            </select>
                        </div>

                        <button class="btn-filter" onclick="filterAnnouncements()">
                            <i class="fas fa-filter"></i> Apply Filters
                        </button>

                        <button class="btn-filter" onclick="resetFilters()" style="background: var(--gray);">
                            <i class="fas fa-redo"></i> Reset
                        </button>
                    </div>
                </div>

                <!-- Announcements Grid -->
                <?php if (!empty($announcements)): ?>
                    <div class="announcements-grid" id="announcementsGrid">
                        <?php foreach ($announcements as $announcement):
                            $priority = $announcement['priority'];
                            $categories = $announcement['category_names'] ? explode(',', $announcement['category_names']) : [];
                            $is_new = strtotime($announcement['created_at']) > strtotime('-3 days');
                            $content = $announcement['content'];
                            $is_long = strlen($content) > 200;
                            $creator_role = ($announcement['created_by'] == $user_id) ? 'Your Announcement' : ($announcement['creator_full_name'] ?? $announcement['creator_name']);
                        ?>
                            <div class="announcement-card priority-<?php echo $priority; ?>"
                                data-priority="<?php echo $priority; ?>"
                                data-categories="<?php echo htmlspecialchars(implode(',', $categories)); ?>">

                                <div class="announcement-header">
                                    <h3 class="announcement-title"><?php echo htmlspecialchars($announcement['title']); ?></h3>
                                    <div class="announcement-meta">
                                        <span class="badge priority-<?php echo $priority; ?>">
                                            <?php echo ucfirst($priority); ?>
                                        </span>
                                        <?php if ($is_new): ?>
                                            <span class="badge new">NEW</span>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="announcement-content" id="content_<?php echo $announcement['id']; ?>">
                                    <?php echo nl2br(htmlspecialchars($is_long ? substr($content, 0, 180) : $content)); ?>
                                    <?php if ($is_long): ?>
                                        <span class="read-more" onclick="toggleContent(<?php echo $announcement['id']; ?>)">... Read More</span>
                                    <?php endif; ?>
                                </div>

                                <div class="announcement-footer">
                                    <div class="footer-content">
                                        <div class="creator-info">
                                            <i class="fas fa-user"></i>
                                            <span><?php echo htmlspecialchars($creator_role); ?></span>
                                        </div>
                                        <div class="date-info">
                                            <i class="fas fa-clock"></i>
                                            <?php echo date('M d, Y', strtotime($announcement['created_at'])); ?>
                                        </div>
                                    </div>

                                    <?php if (!empty($categories)): ?>
                                        <div style="margin-top: 10px; display: flex; flex-wrap: wrap; gap: 5px;">
                                            <?php foreach ($categories as $category): ?>
                                                <span class="category-tag"><?php echo trim($category); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-newspaper"></i>
                        <h3>No announcements available</h3>
                        <p>There are no announcements to display at the moment.</p>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Right Sidebar -->
            <div class="right-sidebar">
                <!-- Role Information -->
                <div class="sidebar-card">
                    <h3><i class="fas fa-user-tag"></i> Your Role</h3>
                    <div class="role-info">
                        <div class="role-icon">
                            <?php
                            $role_icons = [
                                'admin' => 'fas fa-shield-alt',
                                'teacher' => 'fas fa-chalkboard-teacher',
                                'student' => 'fas fa-graduation-cap',
                                'parent' => 'fas fa-users'
                            ];
                            $role_icon = $role_icons[$user_role] ?? 'fas fa-user';
                            ?>
                            <i class="<?php echo $role_icon; ?>"></i>
                        </div>
                        <div class="role-name"><?php echo ucfirst($user_role); ?></div>
                        <div class="role-description">
                            <?php
                            $role_descriptions = [
                                'admin' => 'Full system access and management',
                                'teacher' => 'Create and manage class announcements',
                                'student' => 'View announcements for students',
                                'parent' => 'View announcements for parents'
                            ];
                            echo $role_descriptions[$user_role] ?? 'View announcements';
                            ?>
                        </div>
                    </div>
                </div>

                <!-- Quick Stats -->
                <div class="sidebar-card">
                    <h3><i class="fas fa-chart-bar"></i> Quick Stats</h3>
                    <div class="quick-stats">
                        <div class="stat-item">
                            <span class="stat-value"><?php echo count($announcements); ?></span>
                            <span class="stat-label">Total</span>
                        </div>
                        <div class="stat-item">
                            <span class="stat-value">
                                <?php
                                $urgent_count = 0;
                                foreach ($announcements as $ann) {
                                    if ($ann['priority'] == 'urgent') $urgent_count++;
                                }
                                echo $urgent_count;
                                ?>
                            </span>
                            <span class="stat-label">Urgent</span>
                        </div>
                    </div>
                </div>

                <!-- Announcement Types -->
                <div class="sidebar-card">
                    <h3><i class="fas fa-users"></i> Audience Types</h3>
                    <div class="type-item admin">
                        <div class="type-icon admin">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <div class="type-details">
                            <h4>Admin</h4>
                            <p>System-wide announcements</p>
                        </div>
                    </div>
                    <div class="type-item teacher">
                        <div class="type-icon teacher">
                            <i class="fas fa-chalkboard-teacher"></i>
                        </div>
                        <div class="type-details">
                            <h4>Teacher</h4>
                            <p>Class-specific notices</p>
                        </div>
                    </div>
                    <div class="type-item student">
                        <div class="type-icon student">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div class="type-details">
                            <h4>Student</h4>
                            <p>Academic information</p>
                        </div>
                    </div>
                    <div class="type-item parent">
                        <div class="type-icon parent">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="type-details">
                            <h4>Parent</h4>
                            <p>Parent-related updates</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php include 'footer.php'; ?>

    <script>
        // Toggle content read more/less
        function toggleContent(id) {
            const contentDiv = document.getElementById('content_' + id);
            const readMoreSpan = contentDiv.querySelector('.read-more');

            if (contentDiv.classList.contains('expanded')) {
                contentDiv.classList.remove('expanded');
                readMoreSpan.textContent = '... Read More';
                contentDiv.style.maxHeight = '180px';
            } else {
                contentDiv.classList.add('expanded');
                readMoreSpan.textContent = ' Read Less';
                contentDiv.style.maxHeight = 'none';
            }
        }

        // Filter announcements
        function filterAnnouncements() {
            const priority = document.getElementById('priority').value;
            const category = document.getElementById('category').value;
            const cards = document.querySelectorAll('.announcement-card');

            cards.forEach(card => {
                let show = true;

                // Priority filter
                if (priority !== 'all' && card.dataset.priority !== priority) {
                    show = false;
                }

                // Category filter
                if (category !== 'all') {
                    const categories = card.dataset.categories.toLowerCase();
                    if (!categories.includes(category.toLowerCase())) {
                        show = false;
                    }
                }

                card.style.display = show ? 'flex' : 'none';
            });
        }

        // Reset filters
        function resetFilters() {
            document.getElementById('priority').value = 'all';
            document.getElementById('category').value = 'all';

            const cards = document.querySelectorAll('.announcement-card');
            cards.forEach(card => {
                card.style.display = 'flex';
            });
        }

        // Auto-expand if content is clicked
        document.addEventListener('DOMContentLoaded', function() {
            document.querySelectorAll('.announcement-content').forEach(content => {
                content.addEventListener('click', function(e) {
                    if (e.target.classList.contains('read-more')) return;
                    const id = this.id.replace('content_', '');
                    toggleContent(id);
                });
            });

            // Highlight user's own announcements
            document.querySelectorAll('.announcement-card').forEach(card => {
                const creatorInfo = card.querySelector('.creator-info span');
                if (creatorInfo && creatorInfo.textContent === 'Your Announcement') {
                    card.style.boxShadow = '0 4px 15px rgba(59, 130, 246, 0.2)';
                    card.style.borderLeft = '4px solid #3b82f6';
                }
            });
        });
    </script>
</body>

</html>