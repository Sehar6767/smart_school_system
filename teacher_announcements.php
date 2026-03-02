<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$teacher_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Teacher can create announcements for their classes only
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action == 'create') {
        $title = trim($_POST['title']);
        $content = trim($_POST['content']);
        $target_audience = $_POST['target_audience'];
        $priority = $_POST['priority'];
        $start_date = $_POST['start_date'];
        $end_date = $_POST['end_date'];
        $status = $_POST['status'] ?? 'published';
        $categories = $_POST['categories'] ?? [];

        // Validation
        if (empty($title) || empty($content)) {
            $message = "Title and content are required!";
            $message_type = "error";
        } elseif (strtotime($end_date) < strtotime($start_date)) {
            $message = "End date must be after start date!";
            $message_type = "error";
        } else {
            try {
                $stmt = $pdo->prepare("INSERT INTO announcements 
                    (title, content, created_by, target_audience, priority, start_date, end_date, status) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$title, $content, $teacher_id, $target_audience, $priority, $start_date, $end_date, $status]);

                $announcement_id = $pdo->lastInsertId();

                // Link categories
                if (!empty($categories)) {
                    foreach ($categories as $category_id) {
                        $stmt = $pdo->prepare("INSERT INTO announcement_category_links (announcement_id, category_id) VALUES (?, ?)");
                        $stmt->execute([$announcement_id, $category_id]);
                    }
                }

                $message = "Announcement " . ($status == 'published' ? 'published' : 'saved as draft') . " successfully!";
                $message_type = "success";

                // Clear form after successful submission (except for draft)
                if ($status == 'published') {
                    $_POST = [];
                }
            } catch (Exception $e) {
                $message = "Error: " . $e->getMessage();
                $message_type = "error";
            }
        }
    }
}

// Get teacher's announcements
$announcements = [];
$categories = [];
$statistics = [];

try {
    // Get teacher's announcements
    $stmt = $pdo->prepare("SELECT 
        a.*, 
        GROUP_CONCAT(DISTINCT ac.category_name) as category_names,
        (SELECT COUNT(*) FROM announcement_views av WHERE av.announcement_id = a.id) as view_count
        FROM announcements a
        LEFT JOIN announcement_category_links acl ON a.id = acl.announcement_id
        LEFT JOIN announcement_categories ac ON acl.category_id = ac.id
        WHERE a.created_by = ?
        GROUP BY a.id
        ORDER BY a.created_at DESC");
    $stmt->execute([$teacher_id]);
    $announcements = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get categories
    $stmt = $pdo->query("SELECT * FROM announcement_categories WHERE status = 'active' ORDER BY category_name");
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get statistics for this teacher
    $stmt = $pdo->prepare("SELECT 
        COUNT(*) as total,
        COUNT(CASE WHEN status = 'published' THEN 1 END) as published,
        COUNT(CASE WHEN status = 'draft' THEN 1 END) as draft,
        COUNT(CASE WHEN priority = 'urgent' THEN 1 END) as urgent,
        SUM((SELECT COUNT(*) FROM announcement_views av WHERE av.announcement_id = a.id)) as total_views
        FROM announcements a
        WHERE a.created_by = ?");
    $stmt->execute([$teacher_id]);
    $statistics = $stmt->fetch();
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
    <title>Teacher Announcements - Smart School</title>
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
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 15px;
            margin-top: 20px;
        }

        .stat-item {
            background: rgba(255, 255, 255, 0.15);
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            backdrop-filter: blur(10px);
        }

        .stat-value {
            font-size: 1.8rem;
            font-weight: bold;
            display: block;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }

        /* Tabs */
        .tabs {
            display: flex;
            background: white;
            border-radius: 10px;
            padding: 5px;
            margin-bottom: 30px;
            box-shadow: var(--shadow);
        }

        .tab {
            flex: 1;
            padding: 15px;
            border: none;
            background: none;
            cursor: pointer;
            font-weight: 500;
            color: var(--gray);
            border-radius: 8px;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }

        .tab.active {
            background: var(--primary);
            color: white;
        }

        /* Cards */
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
            margin-bottom: 30px;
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
        .form-grid {
            display: grid;
            grid-template-columns: 2fr 1fr;
            gap: 30px;
        }

        @media (max-width: 1024px) {
            .form-grid {
                grid-template-columns: 1fr;
            }
        }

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
            min-height: 200px;
            resize: vertical;
        }

        .form-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }

        /* Categories */
        .categories-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
        }

        .category-option {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 15px;
            border: 2px solid var(--light);
            border-radius: 10px;
            cursor: pointer;
            transition: all 0.3s;
            text-align: center;
        }

        .category-option:hover {
            border-color: var(--primary);
            transform: translateY(-3px);
        }

        .category-option.selected {
            border-color: var(--primary);
            background: var(--light);
        }

        .category-option input[type="checkbox"] {
            display: none;
        }

        .category-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 10px;
            font-size: 1.2rem;
            color: white;
        }

        .category-name {
            font-size: 0.85rem;
            font-weight: 500;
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

        /* Preview Card */
        .preview-card {
            background: var(--light);
            border-radius: 10px;
            padding: 25px;
            height: 100%;
            position: sticky;
            top: 20px;
        }

        .preview-title {
            font-size: 1.3rem;
            color: var(--dark);
            margin-bottom: 15px;
            padding-bottom: 15px;
            border-bottom: 2px solid var(--primary);
        }

        .preview-content {
            color: var(--dark);
            line-height: 1.6;
            margin-bottom: 20px;
        }

        .preview-meta {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            margin-bottom: 15px;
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

        /* Teacher Specific Styles */
        .teacher-badge {
            background: var(--warning);
            color: white;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.8rem;
            margin-left: 10px;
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

            .stats-bar {
                grid-template-columns: repeat(2, 1fr);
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
                <i class="fas fa-chalkboard-teacher"></i>
                Teacher Announcements
            </h1>
            <p>Create and manage your class announcements <span class="teacher-badge">Teacher</span></p>

            <div class="stats-bar">
                <div class="stat-item">
                    <span class="stat-value"><?php echo $statistics['total'] ?? 0; ?></span>
                    <span class="stat-label">Total</span>
                </div>
                <div class="stat-item">
                    <span class="stat-value"><?php echo $statistics['published'] ?? 0; ?></span>
                    <span class="stat-label">Published</span>
                </div>
                <div class="stat-item">
                    <span class="stat-value"><?php echo $statistics['draft'] ?? 0; ?></span>
                    <span class="stat-label">Drafts</span>
                </div>
                <div class="stat-item">
                    <span class="stat-value"><?php echo $statistics['total_views'] ?? 0; ?></span>
                    <span class="stat-label">Total Views</span>
                </div>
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
                <i class="fas fa-list"></i> My Announcements (<?php echo count($announcements); ?>)
            </button>
            <button class="tab" onclick="switchTab('insights')">
                <i class="fas fa-chart-line"></i> Insights
            </button>
        </div>

        <!-- Create Announcement Tab -->
        <div id="createTab" class="tab-content active">
            <div class="form-grid">
                <!-- Create Form -->
                <div class="card">
                    <h2><i class="fas fa-edit"></i> Create New Announcement</h2>

                    <form method="POST" id="announcementForm">
                        <input type="hidden" name="action" value="create">

                        <div class="form-group">
                            <label for="title"><i class="fas fa-heading"></i> Announcement Title *</label>
                            <input type="text" id="title" name="title" class="form-control"
                                placeholder="Enter announcement title" required
                                oninput="updatePreview()"
                                value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>">
                        </div>

                        <div class="form-group">
                            <label for="content"><i class="fas fa-file-alt"></i> Announcement Content *</label>
                            <textarea id="content" name="content" class="form-control"
                                placeholder="Enter announcement details..."
                                required rows="8" oninput="updatePreview()"><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="target_audience"><i class="fas fa-users"></i> Target Audience</label>
                                <select id="target_audience" name="target_audience" class="form-control" required>
                                    <option value="all" <?php echo ($_POST['target_audience'] ?? 'all') == 'all' ? 'selected' : ''; ?>>Everyone (All Users)</option>
                                    <option value="students" <?php echo ($_POST['target_audience'] ?? '') == 'students' ? 'selected' : ''; ?>>Students Only</option>
                                    <option value="parents" <?php echo ($_POST['target_audience'] ?? '') == 'parents' ? 'selected' : ''; ?>>Parents Only</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="priority"><i class="fas fa-exclamation-circle"></i> Priority Level</label>
                                <select id="priority" name="priority" class="form-control" required onchange="updatePreview()">
                                    <option value="normal" <?php echo ($_POST['priority'] ?? 'normal') == 'normal' ? 'selected' : ''; ?>>Normal</option>
                                    <option value="important" <?php echo ($_POST['priority'] ?? '') == 'important' ? 'selected' : ''; ?>>Important</option>
                                    <option value="urgent" <?php echo ($_POST['priority'] ?? '') == 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-row">
                            <div class="form-group">
                                <label for="start_date"><i class="fas fa-calendar-alt"></i> Start Date</label>
                                <input type="date" id="start_date" name="start_date" class="form-control" required
                                    value="<?php echo htmlspecialchars($_POST['start_date'] ?? date('Y-m-d')); ?>">
                            </div>

                            <div class="form-group">
                                <label for="end_date"><i class="fas fa-calendar-alt"></i> End Date</label>
                                <input type="date" id="end_date" name="end_date" class="form-control" required
                                    value="<?php echo htmlspecialchars($_POST['end_date'] ?? date('Y-m-d', strtotime('+7 days'))); ?>">
                            </div>
                        </div>

                        <div class="form-group">
                            <label for="status"><i class="fas fa-toggle-on"></i> Status</label>
                            <select id="status" name="status" class="form-control" required>
                                <option value="draft" <?php echo ($_POST['status'] ?? 'published') == 'draft' ? 'selected' : ''; ?>>Save as Draft</option>
                                <option value="published" <?php echo ($_POST['status'] ?? 'published') == 'published' ? 'selected' : ''; ?>>Publish Immediately</option>
                            </select>
                        </div>

                        <div class="form-group">
                            <label><i class="fas fa-tags"></i> Categories</label>
                            <div class="categories-grid">
                                <?php foreach ($categories as $category):
                                    $is_checked = isset($_POST['categories']) && in_array($category['id'], $_POST['categories']);
                                ?>
                                    <label class="category-option <?php echo $is_checked ? 'selected' : ''; ?>">
                                        <input type="checkbox" name="categories[]" value="<?php echo $category['id']; ?>"
                                            onchange="updatePreview()" <?php echo $is_checked ? 'checked' : ''; ?>>
                                        <div class="category-icon" style="background: <?php echo $category['color'] ?? '#4b6cb7'; ?>;">
                                            <i class="<?php echo $category['icon'] ?? 'fas fa-tag'; ?>"></i>
                                        </div>
                                        <span class="category-name"><?php echo htmlspecialchars($category['category_name']); ?></span>
                                    </label>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <div class="form-group">
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Publish Announcement
                            </button>
                            <button type="button" class="btn" onclick="saveAsDraft()"
                                style="background: var(--light); color: var(--dark);">
                                <i class="fas fa-save"></i> Save as Draft
                            </button>
                        </div>
                    </form>
                </div>

                <!-- Live Preview -->
                <div class="card preview-card">
                    <h2><i class="fas fa-eye"></i> Live Preview</h2>
                    <div id="announcementPreview">
                        <div class="preview-title" id="previewTitle">Announcement Title</div>
                        <div class="preview-content" id="previewContent">
                            Announcement content will appear here as you type...
                        </div>
                        <div class="preview-meta">
                            <span class="badge badge-priority-normal" id="previewPriority">Normal</span>
                            <span class="badge badge-audience-all" id="previewAudience">Everyone</span>
                        </div>
                        <div id="previewCategories" style="display: flex; gap: 5px; flex-wrap: wrap;"></div>
                        <div style="margin-top: 20px; color: var(--gray); font-size: 0.9rem;">
                            <i class="fas fa-info-circle"></i> This is how your announcement will appear to users.
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Manage Announcements Tab -->
        <div id="manageTab" class="tab-content" style="display: none;">
            <div class="card">
                <h2><i class="fas fa-list-alt"></i> My Announcements</h2>

                <?php if (!empty($announcements)): ?>
                    <table class="announcements-table">
                        <thead>
                            <tr>
                                <th>Title</th>
                                <th>Audience</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th>Dates</th>
                                <th>Views</th>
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
                                        <small style="color: var(--gray);">
                                            <i class="far fa-clock"></i> <?php echo date('M d, Y', strtotime($announcement['created_at'])); ?>
                                        </small>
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
                                        <span style="font-weight: 500;"><?php echo $announcement['view_count'] ?? 0; ?></span>
                                    </td>
                                    <td>
                                        <div class="action-buttons">
                                            <button class="btn-action" onclick="editAnnouncement(<?php echo $announcement['id']; ?>)"
                                                style="background: var(--info); color: white;">
                                                <i class="fas fa-edit"></i> Edit
                                            </button>

                                            <?php if ($announcement['status'] == 'draft'): ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="create">
                                                    <input type="hidden" name="title" value="<?php echo htmlspecialchars($announcement['title']); ?>">
                                                    <input type="hidden" name="content" value="<?php echo htmlspecialchars($announcement['content']); ?>">
                                                    <input type="hidden" name="target_audience" value="<?php echo $announcement['target_audience']; ?>">
                                                    <input type="hidden" name="priority" value="<?php echo $announcement['priority']; ?>">
                                                    <input type="hidden" name="start_date" value="<?php echo $announcement['start_date']; ?>">
                                                    <input type="hidden" name="end_date" value="<?php echo $announcement['end_date']; ?>">
                                                    <input type="hidden" name="status" value="published">
                                                    <button type="submit" class="btn-action" style="background: var(--success); color: white;">
                                                        <i class="fas fa-check"></i> Publish
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="no-data" style="text-align: center; padding: 40px; color: var(--gray);">
                        <i class="fas fa-newspaper" style="font-size: 3rem; margin-bottom: 15px; opacity: 0.5;"></i>
                        <h3>No announcements yet</h3>
                        <p>Create your first announcement to get started!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Insights Tab -->
        <div id="insightsTab" class="tab-content" style="display: none;">
            <div class="card">
                <h2><i class="fas fa-chart-line"></i> Announcement Insights</h2>
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-top: 20px;">
                    <div style="background: var(--light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--primary);">
                            <?php echo $statistics['total'] ?? 0; ?>
                        </div>
                        <div style="color: var(--gray);">Total Announcements</div>
                    </div>

                    <div style="background: var(--light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--success);">
                            <?php echo $statistics['published'] ?? 0; ?>
                        </div>
                        <div style="color: var(--gray);">Published</div>
                    </div>

                    <div style="background: var(--light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--warning);">
                            <?php echo $statistics['urgent'] ?? 0; ?>
                        </div>
                        <div style="color: var(--gray);">Urgent</div>
                    </div>

                    <div style="background: var(--light); padding: 20px; border-radius: 10px; text-align: center;">
                        <div style="font-size: 2rem; font-weight: bold; color: var(--info);">
                            <?php echo $statistics['total_views'] ?? 0; ?>
                        </div>
                        <div style="color: var(--gray);">Total Views</div>
                    </div>
                </div>

                <!-- Popular Announcements -->
                <h3 style="margin-top: 30px; margin-bottom: 20px; color: var(--dark);">
                    <i class="fas fa-chart-bar"></i> Most Viewed Announcements
                </h3>
                <div style="background: var(--light); padding: 20px; border-radius: 10px;">
                    <?php
                    // Sort announcements by view count
                    usort($announcements, function ($a, $b) {
                        return ($b['view_count'] ?? 0) - ($a['view_count'] ?? 0);
                    });
                    $top_announcements = array_slice($announcements, 0, 3);
                    ?>

                    <?php if (!empty($top_announcements)): ?>
                        <div style="display: flex; flex-direction: column; gap: 15px;">
                            <?php foreach ($top_announcements as $index => $announcement): ?>
                                <div style="background: white; padding: 15px; border-radius: 8px; display: flex; align-items: center; gap: 15px;">
                                    <div style="background: var(--primary); color: white; width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                        <?php echo $index + 1; ?>
                                    </div>
                                    <div style="flex: 1;">
                                        <div style="font-weight: 500; color: var(--dark);"><?php echo htmlspecialchars($announcement['title']); ?></div>
                                        <div style="color: var(--gray); font-size: 0.9rem;">
                                            <?php echo $announcement['view_count'] ?? 0; ?> views
                                        </div>
                                    </div>
                                    <span class="badge badge-priority-<?php echo $announcement['priority']; ?>">
                                        <?php echo ucfirst($announcement['priority']); ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div style="text-align: center; padding: 20px; color: var(--gray);">
                            <i class="fas fa-chart-line" style="font-size: 2rem; margin-bottom: 10px; opacity: 0.5;"></i>
                            <p>No views data available yet</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Tab switching
        function switchTab(tabName) {
            // Hide all tabs
            document.querySelectorAll('.tab-content').forEach(content => {
                content.style.display = 'none';
            });
            document.querySelectorAll('.tab').forEach(tab => {
                tab.classList.remove('active');
            });

            // Show selected tab
            document.getElementById(tabName + 'Tab').style.display = 'block';
            event.target.classList.add('active');
        }

        // Live preview update
        function updatePreview() {
            const title = document.getElementById('title').value || 'Announcement Title';
            const content = document.getElementById('content').value || 'Announcement content will appear here...';
            const priority = document.getElementById('priority').value;
            const audience = document.getElementById('target_audience').value;

            // Update title
            document.getElementById('previewTitle').textContent = title;

            // Update content
            document.getElementById('previewContent').innerHTML = content.replace(/\n/g, '<br>');

            // Update priority badge
            const priorityBadge = document.getElementById('previewPriority');
            priorityBadge.className = 'badge badge-priority-' + priority;
            priorityBadge.textContent = priority.charAt(0).toUpperCase() + priority.slice(1);

            // Update audience badge
            const audienceBadge = document.getElementById('previewAudience');
            const audienceText = audience === 'all' ? 'Everyone' :
                audience === 'students' ? 'Students Only' :
                audience === 'teachers' ? 'Teachers Only' : 'Parents Only';
            audienceBadge.textContent = audienceText;
            audienceBadge.className = 'badge badge-audience-' + audience;

            // Update categories
            const categoryContainer = document.getElementById('previewCategories');
            categoryContainer.innerHTML = '';

            const checkboxes = document.querySelectorAll('input[name="categories[]"]:checked');
            checkboxes.forEach(cb => {
                const categoryName = cb.parentElement.querySelector('.category-name').textContent;
                const categoryIcon = cb.parentElement.querySelector('.category-icon');
                const categoryColor = categoryIcon.style.backgroundColor;

                const span = document.createElement('span');
                span.className = 'category-tag';
                span.textContent = categoryName;
                span.style.background = categoryColor;
                span.style.color = 'white';
                span.style.padding = '3px 8px';
                span.style.borderRadius = '12px';
                span.style.fontSize = '0.8rem';
                span.style.margin = '2px';

                categoryContainer.appendChild(span);
            });
        }

        // Initialize preview
        updatePreview();

        // Save as draft
        function saveAsDraft() {
            document.getElementById('status').value = 'draft';
            document.getElementById('announcementForm').submit();
        }

        // Edit announcement
        function editAnnouncement(id) {
            // In a real implementation, this would open a modal or redirect to edit page
            alert('Edit functionality for announcement ID: ' + id + ' would be implemented here.\nFor now, please create a new announcement.');
        }

        // Initialize on page load
        document.addEventListener('DOMContentLoaded', function() {
            // Set min date to today for start date
            const today = new Date().toISOString().split('T')[0];
            document.getElementById('start_date').min = today;
            document.getElementById('end_date').min = today;

            // Set min date to start date for end date
            document.getElementById('start_date').addEventListener('change', function() {
                document.getElementById('end_date').min = this.value;
            });

            // Category selection
            document.querySelectorAll('.category-option').forEach(option => {
                option.addEventListener('click', function() {
                    const checkbox = this.querySelector('input[type="checkbox"]');
                    checkbox.checked = !checkbox.checked;
                    this.classList.toggle('selected', checkbox.checked);
                    updatePreview();
                });
            });
        });
    </script>
</body>

</html>