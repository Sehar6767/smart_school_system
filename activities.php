<?php
session_start();
require_once 'config.php';

$user_id = $_SESSION['user_id'] ?? 0;
$role = $_SESSION['role'] ?? 'guest';

// Get filter parameters
$type_filter = $_GET['type'] ?? 'all';
$status_filter = $_GET['status'] ?? 'all';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT a.*, u.username as creator_name,
          (SELECT COUNT(*) FROM activity_participants WHERE activity_id = a.id) as participant_count
          FROM activities a 
          LEFT JOIN users u ON a.created_by = u.id 
          WHERE 1=1";
$params = [];

if ($type_filter != 'all') {
    $query .= " AND a.activity_type = ?";
    $params[] = $type_filter;
}

if ($status_filter != 'all') {
    $query .= " AND a.status = ?";
    $params[] = $status_filter;
}

if (!empty($search)) {
    $query .= " AND (a.title LIKE ? OR a.description LIKE ? OR a.location LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

$query .= " ORDER BY 
    CASE a.status 
        WHEN 'upcoming' THEN 1 
        WHEN 'ongoing' THEN 2 
        WHEN 'completed' THEN 3 
        ELSE 4 
    END,
    a.activity_date DESC";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$activities = $stmt->fetchAll();

include 'header.php';
?>

<!-- ========== MAIN CONTAINER - WIDE LIKE DASHBOARD ========== -->
<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">

    <!-- ========== PAGE HEADER - BLUE LIKE OTHER PAGES ========== -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 30px 35px; border-radius: 20px; margin-bottom: 35px; box-shadow: 0 15px 35px rgba(75,108,183,0.3);">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; backdrop-filter: blur(10px);">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.3rem; margin: 0; font-weight: 700; letter-spacing: -0.5px;">School Activities</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px; font-size: 1.1rem;">Explore all events, sports, tours and celebrations</p>
            </div>
            <?php if ($role == 'admin'): ?>
                <div style="display: flex; gap: 15px;">
                    <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2);">
                        <i class="fas fa-shield-alt"></i> Admin
                    </span>
                    <a href="add_activity.php" style="background: white; color: #4b6cb7; padding: 10px 22px; border-radius: 40px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 10px; box-shadow: 0 10px 20px -5px rgba(0,0,0,0.2); transition: all 0.3s;">
                        <i class="fas fa-plus-circle"></i> Add Activity
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- ========== FILTER SECTION ========== -->
    <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); margin-bottom: 35px;">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
            <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.3rem;">
                <i class="fas fa-filter"></i>
            </div>
            <div>
                <h2 style="color: var(--dark); font-size: 1.6rem; margin: 0; font-weight: 700;">Filter Activities</h2>
                <p style="color: var(--gray); margin-top: 5px; font-size: 0.95rem;">Find activities by type, status or search</p>
            </div>
        </div>

        <form method="GET">
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 20px; align-items: end;">
                <!-- Search -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--dark);">
                        <i class="fas fa-search" style="color: #4b6cb7;"></i> Search
                    </label>
                    <input type="text" name="search" value="<?php echo htmlspecialchars($search); ?>"
                        placeholder="Search activities..."
                        style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 0.95rem;">
                </div>

                <!-- Type Filter -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--dark);">
                        <i class="fas fa-tag" style="color: #4b6cb7;"></i> Activity Type
                    </label>
                    <select name="type" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 0.95rem;">
                        <option value="all" <?php echo $type_filter == 'all' ? 'selected' : ''; ?>>All Types</option>
                        <option value="sports" <?php echo $type_filter == 'sports' ? 'selected' : ''; ?>>🏅 Sports</option>
                        <option value="party" <?php echo $type_filter == 'party' ? 'selected' : ''; ?>>🎉 Party</option>
                        <option value="tour" <?php echo $type_filter == 'tour' ? 'selected' : ''; ?>>✈️ Tour</option>
                        <option value="cultural" <?php echo $type_filter == 'cultural' ? 'selected' : ''; ?>>🎭 Cultural</option>
                        <option value="academic" <?php echo $type_filter == 'academic' ? 'selected' : ''; ?>>📚 Academic</option>
                        <option value="other" <?php echo $type_filter == 'other' ? 'selected' : ''; ?>>✨ Other</option>
                    </select>
                </div>

                <!-- Status Filter -->
                <div>
                    <label style="display: block; margin-bottom: 8px; font-weight: 600; color: var(--dark);">
                        <i class="fas fa-info-circle" style="color: #4b6cb7;"></i> Status
                    </label>
                    <select name="status" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px; font-size: 0.95rem;">
                        <option value="all" <?php echo $status_filter == 'all' ? 'selected' : ''; ?>>All Status</option>
                        <option value="upcoming" <?php echo $status_filter == 'upcoming' ? 'selected' : ''; ?>>🔜 Upcoming</option>
                        <option value="ongoing" <?php echo $status_filter == 'ongoing' ? 'selected' : ''; ?>>🔄 Ongoing</option>
                        <option value="completed" <?php echo $status_filter == 'completed' ? 'selected' : ''; ?>>✅ Completed</option>
                    </select>
                </div>

                <!-- Filter Button -->
                <div>
                    <label style="opacity: 0;">Filter</label>
                    <button type="submit" style="width: 100%; padding: 14px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px;">
                        <i class="fas fa-filter"></i> Apply Filters
                    </button>
                </div>
            </div>
        </form>
    </div>

    <!-- ========== ACTIVITIES GRID ========== -->
    <?php if (empty($activities)): ?>
        <div style="text-align: center; padding: 80px; background: white; border-radius: 24px;">
            <i class="fas fa-calendar-times" style="font-size: 5rem; color: #cbd5e1; margin-bottom: 20px;"></i>
            <h3 style="font-size: 1.8rem; color: var(--dark); margin-bottom: 10px;">No Activities Found</h3>
            <p style="color: var(--gray);">Check back later for upcoming events!</p>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 30px;">
            <?php foreach ($activities as $activity):
                $status_colors = [
                    'upcoming' => ['bg' => '#dbeafe', 'text' => '#1e40af', 'icon' => '🔜'],
                    'ongoing' => ['bg' => '#fef3c7', 'text' => '#92400e', 'icon' => '🔄'],
                    'completed' => ['bg' => '#d1fae5', 'text' => '#065f46', 'icon' => '✅'],
                    'cancelled' => ['bg' => '#fee2e2', 'text' => '#991b1b', 'icon' => '❌']
                ];
                $status = $status_colors[$activity['status']] ?? $status_colors['upcoming'];

                $type_icons = [
                    'sports' => '🏅',
                    'party' => '🎉',
                    'tour' => '✈️',
                    'cultural' => '🎭',
                    'academic' => '📚',
                    'other' => '✨'
                ];
                $type_icon = $type_icons[$activity['activity_type']] ?? '📅';
            ?>
                <div style="background: white; border-radius: 24px; overflow: hidden; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); transition: all 0.3s; border-bottom: 4px solid #4b6cb7;">
                    <!-- Image -->
                    <div style="height: 220px; background: #1e293b; position: relative;">
                        <?php if ($activity['image_path'] && file_exists($activity['image_path'])): ?>
                            <img src="<?php echo $activity['image_path']; ?>" alt="<?php echo $activity['title']; ?>"
                                style="width: 100%; height: 100%; object-fit: cover;">
                        <?php else: ?>
                            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%);">
                                <i class="fas fa-calendar-alt" style="font-size: 4rem; color: rgba(255,255,255,0.3);"></i>
                            </div>
                        <?php endif; ?>

                        <!-- Status Badge -->
                        <div style="position: absolute; top: 15px; right: 15px;">
                            <span style="background: <?php echo $status['bg']; ?>; color: <?php echo $status['text']; ?>; padding: 8px 16px; border-radius: 30px; font-size: 0.85rem; font-weight: 600;">
                                <?php echo $status['icon']; ?> <?php echo ucfirst($activity['status']); ?>
                            </span>
                        </div>

                        <!-- Type Badge -->
                        <div style="position: absolute; top: 15px; left: 15px;">
                            <span style="background: rgba(0,0,0,0.6); color: white; padding: 8px 16px; border-radius: 30px; font-size: 0.85rem; backdrop-filter: blur(5px);">
                                <?php echo $type_icon; ?> <?php echo ucfirst($activity['activity_type']); ?>
                            </span>
                        </div>
                    </div>

                    <!-- Content -->
                    <div style="padding: 25px;">
                        <h3 style="font-size: 1.4rem; margin-bottom: 10px; color: var(--dark);">
                            <?php echo htmlspecialchars($activity['title']); ?>
                        </h3>

                        <p style="color: var(--gray); margin-bottom: 15px; line-height: 1.6;">
                            <?php echo htmlspecialchars(substr($activity['description'], 0, 150)); ?>
                            <?php if (strlen($activity['description']) > 150): ?>...<?php endif; ?>
                        </p>

                        <!-- Details -->
                        <div style="display: flex; flex-wrap: wrap; gap: 15px; margin-bottom: 20px; padding-bottom: 20px; border-bottom: 1px solid #e2e8f0;">
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-calendar-day" style="color: #4b6cb7;"></i>
                                <span><?php echo date('d M Y', strtotime($activity['activity_date'])); ?></span>
                            </div>
                            <?php if ($activity['location']): ?>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <i class="fas fa-map-marker-alt" style="color: #4b6cb7;"></i>
                                    <span><?php echo htmlspecialchars($activity['location']); ?></span>
                                </div>
                            <?php endif; ?>
                            <div style="display: flex; align-items: center; gap: 8px;">
                                <i class="fas fa-users" style="color: #4b6cb7;"></i>
                                <span><?php echo $activity['participant_count']; ?> participants</span>
                            </div>
                        </div>

                        <!-- Footer -->
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <span style="color: var(--gray); font-size: 0.9rem;">
                                <i class="fas fa-user"></i> <?php echo htmlspecialchars($activity['organizer'] ?: 'School'); ?>
                            </span>
                            <a href="activity_detail.php?id=<?php echo $activity['id']; ?>"
                                style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 10px 20px; border-radius: 30px; text-decoration: none; font-weight: 500; display: flex; align-items: center; gap: 8px; transition: all 0.3s;"
                                onmouseover="this.style.transform='translateY(-3px)'; this.style.boxShadow='0 10px 20px -5px rgba(75,108,183,0.4)';"
                                onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='none';">
                                View Details <i class="fas fa-arrow-right"></i>
                            </a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>