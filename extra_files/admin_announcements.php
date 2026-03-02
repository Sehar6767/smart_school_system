<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$message = '';
$message_type = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'add') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $target_audience = $_POST['target_audience'];
        $target_ids = $_POST['target_ids'] ?? '';
        $priority = $_POST['priority'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $categories = $_POST['categories'] ?? [];

        try {
            $stmt = $pdo->prepare("INSERT INTO announcements 
                (title, content, created_by, target_audience, target_ids, priority, start_date, end_date) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$title, $content, $_SESSION['user_id'], $target_audience, $target_ids, $priority, $start_date, $end_date]);

            $announcement_id = $pdo->lastInsertId();

            // Link categories
            if (!empty($categories)) {
                foreach ($categories as $category_id) {
                    $stmt = $pdo->prepare("INSERT INTO announcement_category_links (announcement_id, category_id) VALUES (?, ?)");
                    $stmt->execute([$announcement_id, $category_id]);
                }
            }

            $message = "Announcement published successfully!";
            $message_type = "success";
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "error";
        }
    } elseif ($action == 'delete') {
        $id = $_POST['id'];
        try {
            $stmt = $pdo->prepare("UPDATE announcements SET status = 'archived' WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Announcement deleted successfully!";
            $message_type = "success";
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "error";
        }
    } elseif ($action == 'update_status') {
        $id = $_POST['id'];
        $status = $_POST['status'];
        try {
            $stmt = $pdo->prepare("UPDATE announcements SET status = ? WHERE id = ?");
            $stmt->execute([$status, $id]);
            $message = "Status updated successfully!";
            $message_type = "success";
        } catch (Exception $e) {
            $message = "Error: " . $e->getMessage();
            $message_type = "error";
        }
    }
}

// Get all announcements
$announcements = [];
$categories = [];
$user_counts = [];

try {
    $stmt = $pdo->query("SELECT 
        a.*, 
        u.username as creator_name,
        GROUP_CONCAT(ac.category_name) as category_names
        FROM announcements a
        LEFT JOIN users u ON a.created_by = u.id
        LEFT JOIN announcement_category_links acl ON a.id = acl.announcement_id
        LEFT JOIN announcement_categories ac ON acl.category_id = ac.id
        GROUP BY a.id
        ORDER BY a.created_at DESC");
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get categories
    $stmt = $pdo->query("SELECT * FROM announcement_categories WHERE status = 'active' ORDER BY category_name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get user counts for filters
    $stmt = $pdo->query("SELECT role, COUNT(*) as count FROM users GROUP BY role");
    $user_counts = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $message = "Database error: " . $e->getMessage();
    $message_type = "error";
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Announcements - Smart School</title>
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
            --info: #3b82f6;
            --light: #f8fafc;
            --dark: #1e293b;
            --gray: #64748b;
            --shadow: 0 10px 30px rgba(0, 0, 0, 0.1);
        }

        body {
            background: #f5f7fa;
            color: var(--dark);
            min-height: 100vh;
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 20px;
        }

        /* Page Header */
        .page-header {
            background: linear-gradient(135deg, var(--primary) 0%, var(--primary-dark) 100%);
            color: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .page-header h1 {
            font-size: 2.2rem;
            margin-bottom: 10px;
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .page-header h1 i {
            background: rgba(255, 255, 255, 0.2);
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }

        .stats-bar {
            display: flex;
            gap: 20px;
            margin-top: 20px;
            flex-wrap: wrap;
        }

        .stat-item {
            background: rgba(255, 255, 255, 0.15);
            padding: 10px 20px;
            border-radius: 10px;
            backdrop-filter: blur(10px);
        }

        .stat-value {
            font-size: 1.5rem;
            font-weight: bold;
            display: block;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* Two Column Layout */
        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        @media (max-width: 1024px) {
            .two-column {
                grid-template-columns: 1fr;
            }
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .card h2 {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .card h2 i {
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

        /* Form Styles */
        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: var(--dark);
            font-weight: 500;
            font-size: 0.95rem;
        }

        .form-control {
            width: 100%;
            padding: 14px;
            border: 2px solid var(--light);
            border-radius: 8px;
            font-size: 1rem;
            transition: all 0.3s;
        }

        .form-control:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(75, 108, 183, 0.1);
        }

        textarea.form-control {
            min-height: 150px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        .checkbox-group {
            display: flex;
            flex-wrap: wrap;
            gap: 15px;
            margin-top: 10px;
        }

        .checkbox-item {
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .checkbox-item input[type="checkbox"] {
            width: 18px;
            height: 18px;
            accent-color: var(--primary);
        }

        .category-tag {
            display: inline-block;
            padding: 5px 12px;
            background: var(--light);
            border-radius: 20px;
            font-size: 0.85rem;
            margin: 2px;
        }

        /* Buttons */
        .btn {
            padding: 12px 25px;
            border-radius: 8px;
            border: none;
            cursor: pointer;
            font-weight: 500;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            font-size: 1rem;
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-dark);
            transform: translateY(-2px);
        }

        .btn-success {
            background: var(--success);
            color: white;
        }

        .btn-warning {
            background: var(--warning);
            color: white;
        }

        .btn-danger {
            background: var(--danger);
            color: white;
        }

        /* Announcements Table */
        .announcements-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        .announcements-table th {
            background: var(--primary);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 500;
        }

        .announcements-table td {
            padding: 15px;
            border-bottom: 1px solid var(--light);
            vertical-align: top;
        }

        .announcements-table tr:hover {
            background: var(--light);
        }

        /* Badges */
        .badge {
            padding: 5px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 500;
            display: inline-block;
        }

        .badge-priority-normal {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-priority-important {
            background: #fef3c7;
            color: #92400e;
        }

        .badge-priority-urgent {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge-status-draft {
            background: #e5e7eb;
            color: #374151;
        }

        .badge-status-published {
            background: #d1fae5;
            color: #065f46;
        }

        .badge-status-archived {
            background: #f3f4f6;
            color: #6b7280;
        }

        .badge-audience-all {
            background: #4b6cb7;
            color: white;
        }

        .badge-audience-students {
            background: #10b981;
            color: white;
        }

        .badge-audience-teachers {
            background: #f59e0b;
            color: white;
        }

        .badge-audience-parents {
            background: #8b5cf6;
            color: white;
        }

        /* Action Buttons */
        .action-buttons {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-action {
            padding: 6px 12px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-size: 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        /* Message Box */
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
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

        /* Tabs */
        .tabs {
            display: flex;
            border-bottom: 2px solid var(--light);
            margin-bottom: 25px;
        }

        .tab {
            padding: 15px 25px;
            background: none;
            border: none;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray);
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }

        .tab.active {
            color: var(--primary);
            border-bottom-color: var(--primary);
        }

        .tab-content {
            display: none;
        }

        .tab-content.active {
            display: block;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .form-row {
                grid-template-columns: 1fr;
            }

            .announcements-table {
                display: block;
                overflow-x: auto;
            }

            .action-buttons {
                flex-direction: column;
            }
        }
    </style>
</head>

<body>
    <?php include 'header.php'; ?>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="fas fa-bullhorn"></i>
                Announcements Management
            </h1>
            <p>Create and manage school announcements for students, teachers, and parents</p>

            <div class="stats-bar">
                <div class="stat-item">
                    <span class="stat-value"><?php echo count($announcements); ?></span>
                    <span class="stat-label">Total Announcements</span>
                </div>
                <?php foreach ($user_counts as $count): ?>
                    <div class="stat-item">
                        <span class="stat-value"><?php echo $count['count']; ?></span>
                        <span class="stat-label"><?php echo ucfirst($count['role']); ?>s</span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <?php if ($message): ?>
            <div class="message <?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" onclick="switchTab('create')">
                <i class="fas fa-plus-circle"></i> Create New
            </button>
            <button class="tab" onclick="switchTab('manage')">
                <i class="fas fa-list"></i> Manage Announcements
            </button>
            <button class="tab" onclick="switchTab('analytics')">
                <i class="fas fa-chart-bar"></i> Analytics
            </button>
        </div>

        <!-- Create Announcement Tab -->
        <div id="createTab" class="tab-content active">
            <div class="two-column">
                <!-- Create Form -->
                <div class="card">
                    <h2><i class="fas fa-edit"></i> Create New Announcement</h2>

                    <form method="POST" id="announcementForm">
                        <input type="hidden" name="action" value="add">

                        <div class="form-group">
                            <label for="title"><i class="fas fa-heading"></i> Announcement Title *</label>
                            <input type="text" id="title" name="title" class="form-control" placeholder="Enter announcement title" required>
                        </div>

                        <div class="form-group">
                            <label for="content"><i class="fas fa-file-alt"></i> Announcement Content *</label>
                            <textarea id="content" name="content" class="form-control" placeholder="Enter announcement details..." required rows="6"></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="target_audience"><i class="fas fa-users"></i> Target Audience</label>
                                <select id="target_audience" name="target_audience" class="form-control" required onchange="toggleTargetIds()">
                                    <option value="all">Everyone (All Users)</option>
                                    <option value="students">Students Only</option>
                                    <option value="teachers">Teachers Only</option>
                                    <option value="parents">Parents Only</option>
                                    <option value="specific_class">Specific Class</option>
                                    <option value="specific_student">Specific Student</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="priority"><i class="fas fa-exclamation-circle"></i> Priority Level</label>
                                <select id="priority" name="priority" class="form-control" required>
                                    <option value="normal">Normal</option>
                                    <option value="important">Important</option>
                                    <option value="urgent">Urgent</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-group" id="targetIdsContainer" style="display: none;">
                            <label><i class="fas fa-list"></i> Select Targets</label>
                            <div id="targetIdsOptions" class="checkbox-group">
                                <!-- Will be populated by JavaScript -->
                            </div>
                            <input type="hidden" name="target_ids" id="target_ids">
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="start_date"><i class="fas fa-calendar-alt"></i> Start Date</label>
                                <input type="date" id="start_date" name="start_date" class="form-control" required value="<?php echo date('Y-m-d'); ?>">
                            </div>

                            <div class="form-group">
                                <label for="end_date"><i class="fas fa-calendar-alt"></i> End Date</label>
                                <input type="date" id="end_date" name="end_date" class="form-control" required value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-tags"></i> Categories</label>
                            <div class="checkbox-group">
                                <?php foreach ($categories as $category): ?>
                                    <div class="checkbox-item">
                                        <input type="checkbox" name="categories[]" value="<?php echo $category['id']; ?>" id="cat_<?php echo $category['id']; ?>">
                                        <label for="cat_<?php echo $category['id']; ?>" style="color: <?php echo $category['color']; ?>; font-weight: 500;">
                                            <?php echo htmlspecialchars($category['category_name']); ?>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Publish Announcement
                            </button>
                            <button type="button" class="btn" onclick="saveAsDraft()" style="background: var(--light); color: var(--dark);">
                                <i class="fas fa-save"></i> Save as Draft
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Preview -->
                <div class="card">
                    <h2><i class="fas fa-eye"></i> Live Preview</h2>
                    <div id="announcementPreview" style="min-height: 400px; background: var(--light); border-radius: 10px; padding: 20px;">
                        <div style="text-align: center; padding: 60px 20px; color: var(--gray);">
                            <i class="fas fa-newspaper fa-3x" style="margin-bottom: 15px; opacity: 0.5;"></i>
                            <p>Preview will appear here as you type</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Manage Announcements Tab -->
        <div id="manageTab" class="tab-content">
            <div class="card">
                <h2><i class="fas fa-list-alt"></i> All Announcements</h2>

                <table class="announcements-table">
                    <thead>
                        <tr>
                            <th>Title</th>
                            <th>Audience</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Dates</th>
                            <th>Categories</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($announcements as $announcement):
                            $start_date = date('M d', strtotime($announcement['start_date']));
                            $end_date = date('M d', strtotime($announcement['end_date']));
                            $categories = $announcement['category_names'] ? explode(',', $announcement['category_names']) : [];
                        ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($announcement['title']); ?></strong><br>
                                    <small style="color: var(--gray);">By: <?php echo htmlspecialchars($announcement['creator_name']); ?></small>
                                </td>
                                <td>
                                    <span class="badge badge-audience-<?php echo $announcement['target_audience']; ?>">
                                        <?php echo ucfirst($announcement['target_audience']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-priority-<?php echo $announcement['priority']; ?>">
                                        <?php echo ucfirst($announcement['priority']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="badge badge-status-<?php echo $announcement['status']; ?>">
                                        <?php echo ucfirst($announcement['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <small><?php echo $start_date; ?> to <?php echo $end_date; ?></small>
                                </td>
                                <td>
                                    <?php foreach ($categories as $category): ?>
                                        <span class="category-tag"><?php echo trim($category); ?></span>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn-action" onclick="editAnnouncement(<?php echo $announcement['id']; ?>)" style="background: var(--info); color: white;">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>

                                        <?php if ($announcement['status'] == 'published'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="id" value="<?php echo $announcement['id']; ?>">
                                                <input type="hidden" name="status" value="archived">
                                                <button type="submit" class="btn-action" style="background: var(--gray); color: white;">
                                                    <i class="fas fa-archive"></i> Archive
                                                </button>
                                            </form>
                                        <?php elseif ($announcement['status'] == 'draft'): ?>
                                            <form method="POST" style="display: inline;">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="id" value="<?php echo $announcement['id']; ?>">
                                                <input type="hidden" name="status" value="published">
                                                <button type="submit" class="btn-action" style="background: var(--success); color: white;">
                                                    <i class="fas fa-check"></i> Publish
                                                </button>
                                            </form>
                                        <?php endif; ?>

                                        <form method="POST" style="display: inline;">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $announcement['id']; ?>">
                                            <button type="submit" class="btn-action" style="background: var(--danger); color: white;"
                                                onclick="return confirm('Are you sure you want to delete this announcement?')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Analytics Tab -->
        <div id="analyticsTab" class="tab-content">
            <div class="card">
                <h2><i class="fas fa-chart-bar"></i> Announcements Analytics</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px;">
                    <div style="background: var(--light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--primary);">
                            <?php
                            $active = array_filter($announcements, function ($a) {
                                return $a['status'] == 'published' &&
                                    strtotime($a['start_date']) <= time() &&
                                    strtotime($a['end_date']) >= time();
                            });
                            echo count($active);
                            ?>
                        </div>
                        <div style="color: var(--gray);">Active Announcements</div>
                    </div>

                    <div style="background: var(--light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--success);">
                            <?php
                            $urgent = array_filter($announcements, function ($a) {
                                return $a['priority'] == 'urgent';
                            });
                            echo count($urgent);
                            ?>
                        </div>
                        <div style="color: var(--gray);">Urgent Announcements</div>
                    </div>

                    <div style="background: var(--light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--warning);">
                            <?php
                            $for_students = array_filter($announcements, function ($a) {
                                return in_array($a['target_audience'], ['all', 'students']);
                            });
                            echo count($for_students);
                            ?>
                        </div>
                        <div style="color: var(--gray);">For Students</div>
                    </div>

                    <div style="background: var(--light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--info);">
                            <?php
                            $for_parents = array_filter($announcements, function ($a) {
                                return in_array($a['target_audience'], ['all', 'parents']);
                            });
                            echo count($for_parents);
                            ?>
                        </div>
                        <div style="color: var(--gray);">For Parents</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        function switchTab(tabName) {
            // Update tabs
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });
            document.querySelectorAll('.tab-content').forEach(content => {
                content.classList.remove('active');
            });

            // Activate selected tab
            event.target.classList.add('active');
            document.getElementById(tabName + 'Tab').classList.add('active');
        }

        // Live preview
        document.getElementById('title').addEventListener('input', updatePreview);
        document.getElementById('content').addEventListener('input', updatePreview);
        document.getElementById('priority').addEventListener('change', updatePreview);
        document.getElementById('target_audience').addEventListener('change', updatePreview);

        function updatePreview() {
            const title = document.getElementById('title').value || 'Announcement Title';
            const content = document.getElementById('content').value || 'Announcement content will appear here...';
            const priority = document.getElementById('priority').value;
            const audience = document.getElementById('target_audience').value;

            const priorityColors = {
                normal: '#4b6cb7',
                important: '#f59e0b',
                urgent: '#ef4444'
            };

            const audienceLabels = {
                all: 'Everyone',
                students: 'Students Only',
                teachers: 'Teachers Only',
                parents: 'Parents Only'
            };

            const preview = document.getElementById('announcementPreview');
            preview.innerHTML = `
                <div style="margin-bottom: 20px; padding-bottom: 15px; border-bottom: 2px solid ${priorityColors[priority]}">
                    <h2 style="color: var(--dark); margin-bottom: 10px;">${title}</h2>
                    <div style="display: flex; gap: 10px; align-items: center;">
                        <span style="background: ${priorityColors[priority]}; color: white; padding: 3px 10px; border-radius: 15px; font-size: 0.85rem;">
                            ${priority.toUpperCase()}
                        </span>
                        <span style="background: #e2e8f0; color: var(--dark); padding: 3px 10px; border-radius: 15px; font-size: 0.85rem;">
                            ${audienceLabels[audience] || audience}
                        </span>
                    </div>
                </div>
                <div style="color: var(--dark); line-height: 1.6; margin-bottom: 20px;">
                    ${content.replace(/\n/g, '<br>')}
                </div>
                <div style="background: var(--light); padding: 15px; border-radius: 10px; font-size: 0.9rem; color: var(--gray);">
                    <i class="fas fa-info-circle"></i> This announcement will be visible to ${audienceLabels[audience] || audience.toLowerCase()}
                </div>
            `;
        }

        // Initialize preview
        updatePreview();

        // Target IDs selection
        function toggleTargetIds() {
            const audience = document.getElementById('target_audience').value;
            const container = document.getElementById('targetIdsContainer');
            const optionsDiv = document.getElementById('targetIdsOptions');

            if (audience === 'specific_class' || audience === 'specific_student') {
                container.style.display = 'block';

                // This would be populated via AJAX in a real application
                if (audience === 'specific_class') {
                    optionsDiv.innerHTML = `
                        <div class="checkbox-item">
                            <input type="checkbox" value="10A" onchange="updateTargetIds()">
                            <label>Class 10A</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" value="10B" onchange="updateTargetIds()">
                            <label>Class 10B</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" value="9A" onchange="updateTargetIds()">
                            <label>Class 9A</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" value="9B" onchange="updateTargetIds()">
                            <label>Class 9B</label>
                        </div>
                    `;
                } else {
                    optionsDiv.innerHTML = `
                        <div class="checkbox-item">
                            <input type="checkbox" value="1" onchange="updateTargetIds()">
                            <label>Student 1 (Ali Ahmed)</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" value="2" onchange="updateTargetIds()">
                            <label>Student 2 (Sara Khan)</label>
                        </div>
                        <div class="checkbox-item">
                            <input type="checkbox" value="3" onchange="updateTargetIds()">
                            <label>Student 3 (Ahmed Raza)</label>
                        </div>
                    `;
                }
            } else {
                container.style.display = 'none';
            }
        }

        function updateTargetIds() {
            const checkboxes = document.querySelectorAll('#targetIdsOptions input[type="checkbox"]');
            const selected = [];
            checkboxes.forEach(cb => {
                if (cb.checked) selected.push(cb.value);
            });
            document.getElementById('target_ids').value = selected.join(',');
        }

        function saveAsDraft() {
            document.querySelector('input[name="action"]').value = 'save_draft';
            document.getElementById('announcementForm').submit();
        }

        function editAnnouncement(id) {
            alert('Edit functionality would be implemented here for announcement ID: ' + id);
            // In real implementation, this would load the announcement data into the form
        }
    </script>
</body>

</html>