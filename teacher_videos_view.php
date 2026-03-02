<?php
session_start();
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'teacher') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$teacher_id = $_SESSION['user_id'];
$username = $_SESSION['username'];
$class_id = $_GET['id'] ?? 0;

// Get class details
$stmt = $pdo->prepare("SELECT * FROM teacher_classes WHERE id = ? AND teacher_id = ?");
$stmt->execute([$class_id, $teacher_id]);
$class = $stmt->fetch();

if (!$class) {
    header('Location: teacher_classes.php');
    exit();
}

// Get all videos for this class
$stmt = $pdo->prepare("
    SELECT * FROM class_videos 
    WHERE class_id = ? AND teacher_id = ? 
    ORDER BY created_at DESC
");
$stmt->execute([$class_id, $teacher_id]);
$videos = $stmt->fetchAll();

include 'header.php';
?>

<!-- ========== MAIN CONTAINER ========== -->
<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">

    <!-- ========== PAGE HEADER ========== -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 30px 35px; border-radius: 20px; margin-bottom: 35px; box-shadow: 0 15px 35px rgba(75,108,183,0.3);">
        <div style="display: flex; align-items: center; gap: 20px; flex-wrap: wrap;">
            <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; backdrop-filter: blur(10px);">
                <i class="fas fa-video"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.3rem; margin: 0; font-weight: 700; letter-spacing: -0.5px;">Class Videos</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px; font-size: 1.1rem;">
                    <?php echo $class['subject_name']; ?> - <?php echo $class['class_name']; ?> <?php echo $class['section'] ? '- ' . $class['section'] : ''; ?>
                </p>
            </div>
            <div style="display: flex; gap: 15px;">
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px);">
                    <i class="fas fa-shield-alt"></i> Teacher
                </span>
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px);">
                    <i class="fas fa-clock"></i> <?php echo date('d M Y'); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Back Button -->
    <a href="teacher_classes.php" style="display: inline-flex; align-items: center; gap: 8px; margin-bottom: 25px; color: #4b6cb7; text-decoration: none; font-weight: 500; padding: 10px 20px; background: #f8fafc; border-radius: 40px; transition: all 0.3s;">
        <i class="fas fa-arrow-left"></i> Back to My Classes
    </a>

    <!-- Header with Stats -->
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 30px; flex-wrap: wrap; gap: 20px;">
        <div>
            <h2 style="font-size: 1.8rem; color: var(--dark); display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-video" style="color: #4b6cb7;"></i> All Videos (<?php echo count($videos); ?>)
            </h2>
        </div>
        <button onclick="openAddVideoModal()" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; padding: 14px 28px; border: none; border-radius: 40px; font-weight: 600; cursor: pointer; display: flex; align-items: center; gap: 8px; transition: all 0.3s;">
            <i class="fas fa-plus-circle"></i> Add New Video
        </button>
    </div>

    <?php if (empty($videos)): ?>
        <!-- Empty State -->
        <div style="text-align: center; padding: 80px; background: white; border-radius: 24px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
            <i class="fas fa-video" style="font-size: 5rem; color: #cbd5e1; margin-bottom: 20px;"></i>
            <h3 style="font-size: 1.8rem; color: var(--dark); margin-bottom: 10px;">No Videos Found</h3>
            <p style="color: var(--gray); margin-bottom: 25px;">You haven't added any videos for this class yet.</p>
            <button onclick="openAddVideoModal()" style="background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; padding: 14px 30px; border: none; border-radius: 40px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                <i class="fas fa-plus-circle"></i> Add Your First Video
            </button>
        </div>
    <?php else: ?>
        <!-- Videos Grid -->
        <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(400px, 1fr)); gap: 25px;">
            <?php foreach ($videos as $video): ?>
                <div style="background: white; border-radius: 24px; overflow: hidden; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1); border-left: 5px solid #ef4444;">
                    <!-- Video Thumbnail/Player -->
                    <div style="aspect-ratio: 16/9; background: #1e293b; position: relative;">
                        <?php
                        // Extract YouTube video ID
                        $video_url = $video['video_url'];
                        $youtube_id = '';
                        if (strpos($video_url, 'youtube.com') !== false || strpos($video_url, 'youtu.be') !== false) {
                            preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/', $video_url, $matches);
                            if (isset($matches[1])) {
                                $youtube_id = $matches[1];
                            }
                        }
                        ?>
                        <?php if ($youtube_id): ?>
                            <iframe width="100%" height="100%" src="https://www.youtube.com/embed/<?php echo $youtube_id; ?>" frameborder="0" allowfullscreen style="position: absolute; top: 0; left: 0;"></iframe>
                        <?php else: ?>
                            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);">
                                <i class="fas fa-play" style="font-size: 3rem; color: rgba(255,255,255,0.5);"></i>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Video Details -->
                    <div style="padding: 20px;">
                        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                            <div style="width: 40px; height: 40px; background: #fee2e2; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: #991b1b;">
                                <i class="fas fa-video"></i>
                            </div>
                            <div>
                                <h3 style="font-size: 1.2rem; margin-bottom: 3px;"><?php echo htmlspecialchars($video['title']); ?></h3>
                                <small style="color: var(--gray);">
                                    <i class="fas fa-calendar"></i> <?php echo date('d M Y, h:i A', strtotime($video['created_at'])); ?>
                                </small>
                            </div>
                        </div>

                        <?php if ($video['description']): ?>
                            <p style="color: var(--gray); margin-bottom: 15px; line-height: 1.6;">
                                <?php echo nl2br(htmlspecialchars(substr($video['description'], 0, 100))); ?>
                                <?php if (strlen($video['description']) > 100): ?>...<?php endif; ?>
                            </p>
                        <?php endif; ?>

                        <!-- Video Info -->
                        <div style="display: flex; gap: 15px; margin-bottom: 15px; padding: 10px; background: #f8fafc; border-radius: 10px;">
                            <div>
                                <small style="color: var(--gray);">Type</small>
                                <div style="font-weight: 500;"><?php echo ucfirst($video['video_type']); ?></div>
                            </div>
                            <div>
                                <small style="color: var(--gray);">Duration</small>
                                <div style="font-weight: 500;">Lecture</div>
                            </div>
                        </div>

                        <!-- Action Buttons -->
                        <div style="display: flex; gap: 10px; margin-top: 15px;">
                            <a href="<?php echo $video['video_url']; ?>" target="_blank" style="flex: 1; background: #ef4444; color: white; padding: 10px; border-radius: 10px; text-decoration: none; text-align: center; display: flex; align-items: center; justify-content: center; gap: 5px;">
                                <i class="fas fa-play"></i> Watch
                            </a>
                            <button onclick="deleteVideo(<?php echo $video['id']; ?>)" style="flex: 1; background: #fee2e2; color: #991b1b; border: none; padding: 10px; border-radius: 10px; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 5px;">
                                <i class="fas fa-trash"></i> Delete
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <!-- Add Video Modal -->
    <div id="addVideoModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 1000; align-items: center; justify-content: center;">
        <div style="background: white; border-radius: 24px; width: 90%; max-width: 600px; max-height: 90vh; overflow-y: auto; padding: 35px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                <h3 style="font-size: 1.8rem; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-video" style="color: #ef4444;"></i> Add New Video
                </h3>
                <button onclick="closeAddVideoModal()" style="background: none; border: none; font-size: 2rem; cursor: pointer; color: var(--gray);">&times;</button>
            </div>

            <form method="POST" action="teacher_classes.php">
                <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Video Title <span style="color: #ef4444;">*</span></label>
                    <input type="text" name="video_title" required style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Description</label>
                    <textarea name="video_description" rows="3" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;"></textarea>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Video Type</label>
                    <select name="video_type" style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                        <option value="youtube">YouTube</option>
                        <option value="vimeo">Vimeo</option>
                    </select>
                </div>

                <div style="margin-bottom: 20px;">
                    <label style="display: block; margin-bottom: 8px; font-weight: 600;">Video URL <span style="color: #ef4444;">*</span></label>
                    <input type="url" name="video_url" required placeholder="https://www.youtube.com/watch?v=..." style="width: 100%; padding: 14px; border: 2px solid #e2e8f0; border-radius: 12px;">
                </div>

                <div style="display: flex; gap: 15px; margin-top: 25px;">
                    <button type="submit" name="add_video" style="flex: 2; padding: 16px; background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%); color: white; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                        <i class="fas fa-save"></i> Save Video
                    </button>
                    <button type="button" onclick="closeAddVideoModal()" style="flex: 1; padding: 16px; background: #e2e8f0; border: none; border-radius: 12px; font-weight: 600; cursor: pointer;">
                        Cancel
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
    function openAddVideoModal() {
        document.getElementById('addVideoModal').style.display = 'flex';
    }

    function closeAddVideoModal() {
        document.getElementById('addVideoModal').style.display = 'none';
    }

    function deleteVideo(videoId) {
        if (confirm('Are you sure you want to delete this video?')) {
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'teacher_classes.php';

            const classInput = document.createElement('input');
            classInput.type = 'hidden';
            classInput.name = 'class_id';
            classInput.value = '<?php echo $class_id; ?>';

            const videoInput = document.createElement('input');
            videoInput.type = 'hidden';
            videoInput.name = 'delete_video_id';
            videoInput.value = videoId;

            form.appendChild(classInput);
            form.appendChild(videoInput);
            document.body.appendChild(form);
            form.submit();
        }
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('addVideoModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
</script>

<?php include 'footer.php'; ?>