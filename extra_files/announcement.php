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
            max-width: 1200px;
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

        /* Filters Section */
        .filters {
            background: white;
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .filter-group {
            display: flex;
            gap: 20px;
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
            border: 2px solid var(--light);
            border-radius: 8px;
            font-size: 1rem;
            min-width: 150px;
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
        }

        /* Announcements Grid */
        .announcements-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 40px;
        }

        @media (max-width: 768px) {
            .announcements-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Announcement Card */
        .announcement-card {
            background: white;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: var(--shadow);
            transition: transform 0.3s;
            border-top: 5px solid;
        }

        .announcement-card:hover {
            transform: translateY(-5px);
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
            padding: 25px 25px 15px;
            border-bottom: 1px solid var(--light);
        }

        .announcement-title {
            font-size: 1.3rem;
            color: var(--dark);
            margin-bottom: 10px;
            line-height: 1.4;
        }

        .announcement-meta {
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 10px;
        }

        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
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
            padding: 20px 25px;
            color: var(--dark);
            line-height: 1.6;
            border-bottom: 1px solid var(--light);
            max-height: 200px;
            overflow: hidden;
            position: relative;
        }

        .announcement-content.expanded {
            max-height: none;
        }

        .read-more {
            position: absolute;
            bottom: 0;
            right: 0;
            background: linear-gradient(to right, transparent, white 50%);
            padding-left: 30px;
            color: var(--primary);
            cursor: pointer;
            font-weight: 500;
        }

        .announcement-footer {
            padding: 15px 25px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .footer-left {
            display: flex;
            flex-direction: column;
            gap: 5px;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .footer-left span {
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .category-tag {
            display: inline-block;
            padding: 4px 10px;
            background: var(--light);
            color: var(--dark);
            border-radius: 15px;
            font-size: 0.8rem;
            margin: 2px;
        }

        /* No Data */
        .no-data {
            text-align: center;
            padding: 60px 20px;
            color: var(--gray);
            background: white;
            border-radius: 15px;
            box-shadow: var(--shadow);
        }

        .no-data i {
            font-size: 4rem;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        /* Role Badge */
        .role-badge {
            background: var(--primary);
            color: white;
            padding: 3px 10px;
            border-radius: 12px;
            font-size: 0.75rem;
            text-transform: uppercase;
            margin-left: 10px;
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
                    Welcome, <?php echo htmlspecialchars($username); ?>
                    <span class="role-badge"><?php echo $user_role; ?></span>
                </p>
            </div>

            <!-- create announement according roles start-->
            <?php if ($can_create): ?>
                <?php
                // Determine which file to link to based on role
                if ($user_role == 'admin') {
                    $create_link = 'admin_announcements.php';
                } elseif ($user_role == 'teacher') {
                    $create_link = 'teacher_announcements.php';
                } else {
                    // Fallback (though $can_create only allows admin/teacher)
                    $create_link = 'create_announcement.php';
                }
                ?>

                <a href="<?php echo $create_link; ?>" class="btn-create">
                    <i class="fas fa-plus"></i> Create Announcement
                </a>
            <?php endif; ?>
            <!-- create announement according roles end -->
        </div> <!-- End of page-header -->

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
        </div> <!-- End of filters -->

        <!-- Announcements Grid -->
        <?php if (!empty($announcements)): ?>
            <div class="announcements-grid" id="announcementsGrid">
                <?php foreach ($announcements as $announcement):
                    $priority = $announcement['priority'];
                    $categories = $announcement['category_names'] ? explode(',', $announcement['category_names']) : [];
                    $is_new = strtotime($announcement['created_at']) > strtotime('-3 days');
                    $content = $announcement['content'];
                    $is_long = strlen($content) > 200;
                ?>
                    <div class="announcement-card priority-<?php echo $priority; ?>" data-priority="<?php echo $priority; ?>" data-categories="<?php echo htmlspecialchars(implode(',', $categories)); ?>">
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
                            <?php echo nl2br(htmlspecialchars($is_long ? substr($content, 0, 200) : $content)); ?>
                            <?php if ($is_long): ?>
                                <span class="read-more" onclick="toggleContent(<?php echo $announcement['id']; ?>)">... Read More</span>
                            <?php endif; ?>
                        </div>

                        <div class="announcement-footer">
                            <div class="footer-left">
                                <span class="author">
                                    <i class="fas fa-user"></i> <?php echo htmlspecialchars($announcement['creator_full_name'] ?? $announcement['creator_name']); ?>
                                </span>
                                <span class="date">
                                    <i class="fas fa-clock"></i> <?php echo date('M d, Y', strtotime($announcement['created_at'])); ?>
                                </span>
                            </div>

                            <div class="footer-right">
                                <?php foreach ($categories as $category): ?>
                                    <span class="category-tag"><?php echo trim($category); ?></span>
                                <?php endforeach; ?>
                            </div>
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
    </div> <!-- End of container -->

    <?php include 'footer.php'; ?>

    <script>
        // Toggle content read more/less
        function toggleContent(id) {
            const contentDiv = document.getElementById('content_' + id);
            const readMoreSpan = contentDiv.querySelector('.read-more');

            if (contentDiv.classList.contains('expanded')) {
                contentDiv.classList.remove('expanded');
                readMoreSpan.textContent = '... Read More';
                contentDiv.style.maxHeight = '200px';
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

                card.style.display = show ? 'block' : 'none';
            });
        }

        // Reset filters
        function resetFilters() {
            document.getElementById('priority').value = 'all';
            document.getElementById('category').value = 'all';

            const cards = document.querySelectorAll('.announcement-card');
            cards.forEach(card => {
                card.style.display = 'block';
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
        });
    </script>
</body>

</html>


<?php
// Include footer
include 'footer.php';
?>