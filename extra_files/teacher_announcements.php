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
                    VALUES (?, ?, ?, ?, ?, ?, ?, 'published')");
                $stmt->execute([$title, $content, $teacher_id, $target_audience, $priority, $start_date, $end_date]);

                $announcement_id = $pdo->lastInsertId();

                // Link categories
                if (!empty($categories)) {
                    foreach ($categories as $category_id) {
                        $stmt = $pdo->prepare("INSERT INTO announcement_category_links (announcement_id, category_id) VALUES (?, ?)");
                        $stmt->execute([$announcement_id, $category_id]);
                    }
                }

                $message = "Announcement created successfully!";
                $message_type = "success";

                // Clear form after successful submission
                $_POST = [];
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
    <title>Create Announcement - Teacher</title>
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
        }

        .container {
            max-width: 1200px;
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

        /* Message Alert */
        .alert {
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .alert.success {
            background: #d1fae5;
            color: #065f46;
            border-left: 4px solid var(--success);
        }

        .alert.error {
            background: #fee2e2;
            color: #991b1b;
            border-left: 4px solid var(--danger);
        }

        .alert.warning {
            background: #fef3c7;
            color: #92400e;
            border-left: 4px solid var(--warning);
        }

        /* Dashboard Grid */
        .dashboard-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin-bottom: 40px;
        }

        @media (max-width: 1024px) {
            .dashboard-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Form Card */
        .form-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            box-shadow: var(--shadow);
        }

        .form-card h3 {
            font-size: 1.5rem;
            color: var(--dark);
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .form-card h3 i {
            color: var(--primary);
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .form-group input[type="text"],
        .form-group input[type="date"],
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid var(--light);
            border-radius: 8px;
            font-size: 1rem;
            transition: border 0.3s;
        }

        .form-group input:focus,
        .form-group select:focus,
        .form-group textarea:focus {
            outline: none;
            border-color: var(--primary);
        }

        .form-group textarea {
            min-height: 150px;
            resize: vertical;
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
        }

        .btn-submit {
            background: var(--primary);
            color: white;
            border: none;
            padding: 12px 25px;
            border-radius: 8px;
            font-size: 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 10px;
            transition: background 0.3s;
        }

        .btn-submit:hover {
            background: var(--primary-dark);
        }

        /* Announcements List */
        .announcements-list {
            margin-top: 20px;
        }

        .announcement-item {
            background: white;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            box-shadow: var(--shadow);
            border-left: 4px solid var(--primary);
        }

        .announcement-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 10px;
        }

        .announcement-title {
            font-size: 1.2rem;
            font-weight: 600;
            color: var(--dark);
        }

        .announcement-meta {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
        }

        .badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 0.8rem;
            font-weight: 500;
        }

        .badge.urgent {
            background: #fee2e2;
            color: #991b1b;
        }

        .badge.important {
            background: #fef3c7;
            color: #92400e;
        }

        .badge.normal {
            background: #dbeafe;
            color: #1e40af;
        }

        .announcement-content {
            color: var(--gray);
            line-height: 1.6;
            margin-bottom: 10px;
        }

        .announcement-footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.9rem;
            color: var(--gray);
        }

        .category-tag {
            display: inline-block;
            padding: 3px 8px;
            background: var(--light);
            color: var(--dark);
            border-radius: 12px;
            font-size: 0.8rem;
            margin-right: 5px;
        }

        .no-data {
            text-align: center;
            padding: 40px 20px;
            color: var(--gray);
        }

        .no-data i {
            font-size: 3rem;
            margin-bottom: 15px;
            opacity: 0.5;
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
                    Create Announcement
                </h1>
                <p>Welcome, <?php echo htmlspecialchars($username); ?> (Teacher)</p>
            </div>
        </div>

        <!-- Message Alert -->
        <?php if ($message): ?>
            <div class="alert <?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type == 'success' ? 'check-circle' : 'exclamation-triangle'; ?>"></i>
                <?php echo htmlspecialchars($message); ?>
            </div>
        <?php endif; ?>

        <!-- Dashboard Grid -->
        <div class="dashboard-grid">
            <!-- Left Column: Create Form -->
            <div class="form-card">
                <h3><i class="fas fa-plus-circle"></i> Create New Announcement</h3>

                <form method="POST" action="">
                    <input type="hidden" name="action" value="create">

                    <div class="form-group">
                        <label for="title">Title *</label>
                        <input type="text" id="title" name="title"
                            value="<?php echo htmlspecialchars($_POST['title'] ?? ''); ?>"
                            placeholder="Enter announcement title" required>
                    </div>

                    <div class="form-group">
                        <label for="content">Content *</label>
                        <textarea id="content" name="content"
                            placeholder="Enter announcement content" required><?php echo htmlspecialchars($_POST['content'] ?? ''); ?></textarea>
                    </div>

                    <div class="form-group">
                        <label for="target_audience">Target Audience</label>
                        <select id="target_audience" name="target_audience">
                            <option value="all" <?php echo ($_POST['target_audience'] ?? 'all') == 'all' ? 'selected' : ''; ?>>All Users</option>
                            <option value="teachers" <?php echo ($_POST['target_audience'] ?? '') == 'teachers' ? 'selected' : ''; ?>>Teachers Only</option>
                            <option value="students" <?php echo ($_POST['target_audience'] ?? '') == 'students' ? 'selected' : ''; ?>>Students Only</option>
                            <option value="parents" <?php echo ($_POST['target_audience'] ?? '') == 'parents' ? 'selected' : ''; ?>>Parents Only</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="priority">Priority</label>
                        <select id="priority" name="priority">
                            <option value="normal" <?php echo ($_POST['priority'] ?? 'normal') == 'normal' ? 'selected' : ''; ?>>Normal</option>
                            <option value="important" <?php echo ($_POST['priority'] ?? '') == 'important' ? 'selected' : ''; ?>>Important</option>
                            <option value="urgent" <?php echo ($_POST['priority'] ?? '') == 'urgent' ? 'selected' : ''; ?>>Urgent</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label>Categories</label>
                        <div class="checkbox-group">
                            <?php foreach ($categories as $category): ?>
                                <div class="checkbox-item">
                                    <input type="checkbox" name="categories[]"
                                        value="<?php echo $category['id']; ?>"
                                        id="cat_<?php echo $category['id']; ?>"
                                        <?php echo (in_array($category['id'], $_POST['categories'] ?? [])) ? 'checked' : ''; ?>>
                                    <label for="cat_<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['category_name']); ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="start_date">Start Date</label>
                        <input type="date" id="start_date" name="start_date"
                            value="<?php echo htmlspecialchars($_POST['start_date'] ?? date('Y-m-d')); ?>" required>
                    </div>

                    <div class="form-group">
                        <label for="end_date">End Date</label>
                        <input type="date" id="end_date" name="end_date"
                            value="<?php echo htmlspecialchars($_POST['end_date'] ?? date('Y-m-d', strtotime('+7 days'))); ?>" required>
                    </div>

                    <button type="submit" class="btn-submit">
                        <i class="fas fa-paper-plane"></i> Publish Announcement
                    </button>
                </form>
            </div>

            <!-- Right Column: My Announcements -->
            <div class="form-card">
                <h3><i class="fas fa-history"></i> My Announcements</h3>

                <?php if (!empty($announcements)): ?>
                    <div class="announcements-list">
                        <?php foreach ($announcements as $announcement): ?>
                            <div class="announcement-item">
                                <div class="announcement-header">
                                    <h4 class="announcement-title"><?php echo htmlspecialchars($announcement['title']); ?></h4>
                                    <span class="badge <?php echo $announcement['priority']; ?>">
                                        <?php echo ucfirst($announcement['priority']); ?>
                                    </span>
                                </div>

                                <div class="announcement-content">
                                    <?php echo nl2br(htmlspecialchars(substr($announcement['content'], 0, 100))); ?>...
                                </div>

                                <div class="announcement-footer">
                                    <div>
                                        <?php if ($announcement['category_names']): ?>
                                            <?php
                                            $cats = explode(',', $announcement['category_names']);
                                            foreach ($cats as $cat): ?>
                                                <span class="category-tag"><?php echo trim($cat); ?></span>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </div>
                                    <div>
                                        <i class="far fa-eye"></i> <?php echo $announcement['view_count'] ?? 0; ?> views
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-newspaper"></i>
                        <h4>No announcements yet</h4>
                        <p>Your announcements will appear here</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Set minimum date for start and end dates
        document.addEventListener('DOMContentLoaded', function() {
            const today = new Date().toISOString().split('T')[0];
            const startDate = document.getElementById('start_date');
            const endDate = document.getElementById('end_date');

            startDate.min = today;
            endDate.min = today;

            // Update end date min when start date changes
            startDate.addEventListener('change', function() {
                endDate.min = this.value;

                // If end date is before new start date, update it
                if (endDate.value < this.value) {
                    endDate.value = this.value;
                }
            });
        });
    </script>
</body>

</html>