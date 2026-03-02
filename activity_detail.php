<?php
session_start();
require_once 'config.php';

$user_id = $_SESSION['user_id'] ?? 0;
$role = $_SESSION['role'] ?? 'guest';
$activity_id = $_GET['id'] ?? 0;

// Get activity details
$stmt = $pdo->prepare("
    SELECT a.*, u.username as creator_name,
           (SELECT COUNT(*) FROM activity_participants WHERE activity_id = a.id) as participant_count
    FROM activities a
    LEFT JOIN users u ON a.created_by = u.id
    WHERE a.id = ?
");
$stmt->execute([$activity_id]);
$activity = $stmt->fetch();

if (!$activity) {
    header('Location: activities.php');
    exit();
}

// Update view count
$pdo->prepare("UPDATE activities SET views = views + 1 WHERE id = ?")->execute([$activity_id]);

// Check if user is registered
$is_registered = false;
if ($user_id) {
    $check = $pdo->prepare("SELECT id FROM activity_participants WHERE activity_id = ? AND user_id = ?");
    $check->execute([$activity_id, $user_id]);
    $is_registered = $check->rowCount() > 0;
}

// Handle registration
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['register']) && $user_id) {
    if (!$is_registered) {
        $stmt = $pdo->prepare("INSERT INTO activity_participants (activity_id, user_id) VALUES (?, ?)");
        $stmt->execute([$activity_id, $user_id]);
        header('Location: activity_detail.php?id=' . $activity_id);
        exit();
    }
}

// Handle comment
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['comment']) && $user_id) {
    $comment = trim($_POST['comment']);
    if (!empty($comment)) {
        $stmt = $pdo->prepare("INSERT INTO activity_comments (activity_id, user_id, comment) VALUES (?, ?, ?)");
        $stmt->execute([$activity_id, $user_id, $comment]);
        header('Location: activity_detail.php?id=' . $activity_id);
        exit();
    }
}

// Get comments
$comments = $pdo->prepare("
    SELECT c.*, u.username, u.full_name, u.role 
    FROM activity_comments c
    JOIN users u ON c.user_id = u.id
    WHERE c.activity_id = ?
    ORDER BY c.created_at DESC
");
$comments->execute([$activity_id]);
$comments = $comments->fetchAll();

include 'header.php';
?>

<!-- ========== MAIN CONTAINER ========== -->
<div style="max-width: 1400px; margin: 0 auto; padding: 30px 35px;">

    <!-- Back Button -->
    <a href="activities.php" style="display: inline-flex; align-items: center; gap: 8px; margin-bottom: 30px; color: #f97316; text-decoration: none; font-weight: 500;">
        <i class="fas fa-arrow-left"></i> Back to Activities
    </a>

    <!-- Activity Header -->
    <div style="background: white; border-radius: 24px; overflow: hidden; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); margin-bottom: 30px;">
        <!-- Image -->
        <div style="height: 500px; background: #1e293b; position: relative;">
            <?php if ($activity['image_path'] && file_exists($activity['image_path'])): ?>
                <img src="<?php echo $activity['image_path']; ?>" alt="<?php echo $activity['title']; ?>"
                    style="width: 100%; height: 100%; object-fit: cover;">
            <?php else: ?>
                <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #f97316 0%, #c2410c 100%);">
                    <i class="fas fa-calendar-alt" style="font-size: 6rem; color: rgba(255,255,255,0.3);"></i>
                </div>
            <?php endif; ?>

            <!-- Badges -->
            <div style="position: absolute; top: 20px; right: 20px; display: flex; gap: 10px;">
                <span style="background: <?php
                                            $status_colors = [
                                                'upcoming' => '#dbeafe',
                                                'ongoing' => '#fef3c7',
                                                'completed' => '#d1fae5',
                                                'cancelled' => '#fee2e2'
                                            ];
                                            echo $status_colors[$activity['status']] ?? '#dbeafe';
                                            ?>; color: <?php
                            $status_text = [
                                'upcoming' => '#1e40af',
                                'ongoing' => '#92400e',
                                'completed' => '#065f46',
                                'cancelled' => '#991b1b'
                            ];
                            echo $status_text[$activity['status']] ?? '#1e40af';
                            ?>; padding: 10px 20px; border-radius: 40px; font-weight: 600;">
                    <?php
                    $status_icons = ['upcoming' => '🔜', 'ongoing' => '🔄', 'completed' => '✅', 'cancelled' => '❌'];
                    echo $status_icons[$activity['status']] ?? ''; ?>
                    <?php echo ucfirst($activity['status']); ?>
                </span>
                <span style="background: rgba(0,0,0,0.6); color: white; padding: 10px 20px; border-radius: 40px; backdrop-filter: blur(5px);">
                    <?php
                    $type_icons = ['sports' => '🏅', 'party' => '🎉', 'tour' => '✈️', 'cultural' => '🎭', 'academic' => '📚', 'other' => '✨'];
                    echo $type_icons[$activity['activity_type']] ?? '📅'; ?>
                    <?php echo ucfirst($activity['activity_type']); ?>
                </span>
            </div>
        </div>

        <!-- Content -->
        <div style="padding: 40px;">
            <h1 style="font-size: 2.5rem; margin-bottom: 20px; color: var(--dark);">
                <?php echo htmlspecialchars($activity['title']); ?>
            </h1>

            <!-- Meta Info -->
            <div style="display: flex; flex-wrap: wrap; gap: 30px; margin-bottom: 30px; padding-bottom: 30px; border-bottom: 2px solid #e2e8f0;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 40px; height: 40px; background: #fef3c7; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #f97316;">
                        <i class="fas fa-calendar-day"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.9rem; color: var(--gray);">Date</div>
                        <div style="font-weight: 600;"><?php echo date('l, d F Y', strtotime($activity['activity_date'])); ?></div>
                    </div>
                </div>

                <?php if ($activity['location']): ?>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 40px; height: 40px; background: #fef3c7; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #f97316;">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.9rem; color: var(--gray);">Location</div>
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($activity['location']); ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($activity['organizer']): ?>
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <div style="width: 40px; height: 40px; background: #fef3c7; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #f97316;">
                            <i class="fas fa-user-tie"></i>
                        </div>
                        <div>
                            <div style="font-size: 0.9rem; color: var(--gray);">Organizer</div>
                            <div style="font-weight: 600;"><?php echo htmlspecialchars($activity['organizer']); ?></div>
                        </div>
                    </div>
                <?php endif; ?>

                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 40px; height: 40px; background: #fef3c7; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #f97316;">
                        <i class="fas fa-users"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.9rem; color: var(--gray);">Participants</div>
                        <div style="font-weight: 600;"><?php echo $activity['participant_count']; ?> registered</div>
                    </div>
                </div>

                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 40px; height: 40px; background: #fef3c7; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #f97316;">
                        <i class="fas fa-eye"></i>
                    </div>
                    <div>
                        <div style="font-size: 0.9rem; color: var(--gray);">Views</div>
                        <div style="font-weight: 600;"><?php echo $activity['views']; ?></div>
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div style="margin-bottom: 30px;">
                <h3 style="font-size: 1.5rem; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-file-alt" style="color: #f97316;"></i> About This Activity
                </h3>
                <p style="line-height: 1.8; color: var(--dark); font-size: 1.1rem;">
                    <?php echo nl2br(htmlspecialchars($activity['description'])); ?>
                </p>
            </div>

            <!-- Video -->
            <?php if ($activity['video_url']): ?>
                <div style="margin-bottom: 30px;">
                    <h3 style="font-size: 1.5rem; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fab fa-youtube" style="color: #f97316;"></i> Video
                    </h3>
                    <div style="aspect-ratio: 16/9; background: #000; border-radius: 16px; overflow: hidden;">
                        <?php
                        // Extract YouTube video ID
                        $video_url = $activity['video_url'];
                        if (strpos($video_url, 'youtube.com') !== false || strpos($video_url, 'youtu.be') !== false) {
                            preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video_url, $matches);
                            if (isset($matches[1])) {
                                $youtube_id = $matches[1];
                                echo '<iframe width="100%" height="100%" src="https://www.youtube.com/embed/' . $youtube_id . '" frameborder="0" allowfullscreen></iframe>';
                            }
                        }
                        ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Gallery -->
            <?php
            $gallery = json_decode($activity['gallery_images'], true);
            if (!empty($gallery)):
            ?>
                <div style="margin-bottom: 30px;">
                    <h3 style="font-size: 1.5rem; margin-bottom: 15px; display: flex; align-items: center; gap: 10px;">
                        <i class="fas fa-images" style="color: #f97316;"></i> Gallery
                    </h3>
                    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 15px;">
                        <?php foreach ($gallery as $image): ?>
                            <a href="<?php echo $image; ?>" target="_blank" style="display: block; aspect-ratio: 1; border-radius: 12px; overflow: hidden;">
                                <img src="<?php echo $image; ?>" style="width: 100%; height: 100%; object-fit: cover; transition: all 0.3s;">
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Registration Button -->
            <?php if ($user_id && $role != 'admin' && $activity['status'] == 'upcoming'): ?>
                <div style="text-align: center; margin: 30px 0;">
                    <?php if ($is_registered): ?>
                        <div style="background: #d1fae5; color: #065f46; padding: 20px; border-radius: 16px; display: flex; align-items: center; justify-content: center; gap: 10px;">
                            <i class="fas fa-check-circle" style="font-size: 1.5rem;"></i>
                            You are registered for this activity!
                        </div>
                    <?php else: ?>
                        <form method="POST">
                            <button type="submit" name="register"
                                style="background: linear-gradient(135deg, #f97316 0%, #c2410c 100%); color: white; padding: 18px 50px; border: none; border-radius: 50px; font-size: 1.2rem; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 10px;">
                                <i class="fas fa-calendar-check"></i> Register for this Activity
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Comments Section -->
    <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
        <h3 style="font-size: 1.5rem; margin-bottom: 25px; display: flex; align-items: center; gap: 10px;">
            <i class="fas fa-comments" style="color: #f97316;"></i> Comments (<?php echo count($comments); ?>)
        </h3>

        <!-- Comment Form -->
        <?php if ($user_id): ?>
            <form method="POST" style="margin-bottom: 30px;">
                <textarea name="comment" rows="3" placeholder="Write your comment..." required
                    style="width: 100%; padding: 15px; border: 2px solid #e2e8f0; border-radius: 12px; margin-bottom: 15px;"></textarea>
                <button type="submit"
                    style="background: #f97316; color: white; padding: 12px 30px; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                    <i class="fas fa-paper-plane"></i> Post Comment
                </button>
            </form>
        <?php else: ?>
            <div style="text-align: center; padding: 20px; background: #f8fafc; border-radius: 12px; margin-bottom: 30px;">
                <a href="login.php" style="color: #f97316;">Login</a> to post a comment.
            </div>
        <?php endif; ?>

        <!-- Comments List -->
        <?php if (empty($comments)): ?>
            <div style="text-align: center; padding: 40px; color: var(--gray);">
                <i class="fas fa-comment-dots" style="font-size: 3rem; opacity: 0.3;"></i>
                <p style="margin-top: 15px;">No comments yet. Be the first to comment!</p>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 20px;">
                <?php foreach ($comments as $comment): ?>
                    <div style="display: flex; gap: 15px; padding: 20px; background: #f8fafc; border-radius: 16px;">
                        <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #f97316 0%, #c2410c 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                            <?php echo strtoupper(substr($comment['username'], 0, 1)); ?>
                        </div>
                        <div style="flex: 1;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                <h4 style="font-weight: 600;">
                                    <?php echo htmlspecialchars($comment['full_name'] ?: $comment['username']); ?>
                                    <small style="color: var(--gray); font-weight: normal; margin-left: 10px;">
                                        (<?php echo ucfirst($comment['role']); ?>)
                                    </small>
                                </h4>
                                <span style="color: var(--gray); font-size: 0.85rem;">
                                    <?php echo date('d M Y, h:i A', strtotime($comment['created_at'])); ?>
                                </span>
                            </div>
                            <p style="color: var(--dark); line-height: 1.6;">
                                <?php echo nl2br(htmlspecialchars($comment['comment'])); ?>
                            </p>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'footer.php'; ?>