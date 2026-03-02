<?php
session_start();
// Check if user is logged in and is admin
if (!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    header('Location: login.php');
    exit();
}

require_once 'config.php';

$admin_id = $_SESSION['user_id'];
$success = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $title = trim($_POST['title']);
    $description = trim($_POST['description']);
    $activity_type = $_POST['activity_type'];
    $activity_date = $_POST['activity_date'];
    $location = trim($_POST['location']);
    $organizer = trim($_POST['organizer']);
    $status = $_POST['status'];
    $video_url = trim($_POST['video_url']);

    $errors = [];

    if (empty($title)) {
        $errors[] = "Title is required";
    }
    if (empty($description)) {
        $errors[] = "Description is required";
    }
    if (empty($activity_date)) {
        $errors[] = "Activity date is required";
    }

    // Handle main image upload
    $image_path = '';
    if (isset($_FILES['main_image']) && $_FILES['main_image']['error'] == 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $filename = $_FILES['main_image']['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {
            $new_filename = 'activity_' . time() . '_' . uniqid() . '.' . $ext;
            $upload_path = 'uploads/activities/' . $new_filename;

            // Create directory if not exists
            if (!is_dir('uploads/activities')) {
                mkdir('uploads/activities', 0777, true);
            }

            if (move_uploaded_file($_FILES['main_image']['tmp_name'], $upload_path)) {
                $image_path = $upload_path;
            } else {
                $errors[] = "Failed to upload image";
            }
        } else {
            $errors[] = "Only JPG, JPEG, PNG, GIF, WEBP files are allowed";
        }
    }

    // Handle gallery images
    $gallery_images = [];
    if (isset($_FILES['gallery_images'])) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
        $total_files = count($_FILES['gallery_images']['name']);

        for ($i = 0; $i < $total_files; $i++) {
            if ($_FILES['gallery_images']['error'][$i] == 0) {
                $filename = $_FILES['gallery_images']['name'][$i];
                $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

                if (in_array($ext, $allowed)) {
                    $new_filename = 'gallery_' . time() . '_' . uniqid() . '_' . $i . '.' . $ext;
                    $upload_path = 'uploads/activities/gallery/' . $new_filename;

                    // Create directory if not exists
                    if (!is_dir('uploads/activities/gallery')) {
                        mkdir('uploads/activities/gallery', 0777, true);
                    }

                    if (move_uploaded_file($_FILES['gallery_images']['tmp_name'][$i], $upload_path)) {
                        $gallery_images[] = $upload_path;
                    }
                }
            }
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO activities (
                    title, description, activity_type, activity_date, 
                    location, organizer, image_path, video_url, 
                    gallery_images, status, created_by
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
            ");

            $gallery_json = json_encode($gallery_images);

            $stmt->execute([
                $title,
                $description,
                $activity_type,
                $activity_date,
                $location,
                $organizer,
                $image_path,
                $video_url,
                $gallery_json,
                $status,
                $admin_id
            ]);

            $activity_id = $pdo->lastInsertId();

            $success = "Activity added successfully!";
            $_SESSION['message'] = $success;
            header('Location: activities.php');
            exit();
        } catch (Exception $e) {
            $error = "Database error: " . $e->getMessage();
        }
    } else {
        $error = implode("<br>", $errors);
    }
}

include 'header.php';
?>

<!-- ========== MAIN CONTAINER - WIDE LIKE ADMIN DASHBOARD ========== -->
<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">

    <!-- ========== PAGE HEADER - EXACTLY LIKE ADMIN DASHBOARD ========== -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 30px 35px; border-radius: 20px; margin-bottom: 35px; box-shadow: 0 15px 35px rgba(75,108,183,0.3);">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="width: 80px; height: 80px; background: rgba(255,255,255,0.2); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 2.3rem; backdrop-filter: blur(10px);">
                <i class="fas fa-calendar-plus"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.3rem; margin: 0; font-weight: 700; letter-spacing: -0.5px;">Add New Activity</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 8px; font-size: 1.1rem;">Create a new school activity - Sports, Party, Tour etc.</p>
            </div>
            <div style="display: flex; gap: 15px;">
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2);">
                    <i class="fas fa-shield-alt"></i> Admin
                </span>
                <span style="background: rgba(255,255,255,0.15); color: white; padding: 10px 22px; border-radius: 40px; font-size: 0.95rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(8px); border: 1px solid rgba(255,255,255,0.2);">
                    <i class="fas fa-clock"></i> <?php echo date('d M Y'); ?>
                </span>
            </div>
        </div>
    </div>

    <!-- Error Message -->
    <?php if ($error): ?>
        <div style="background: #fee2e2; border-left: 6px solid #ef4444; color: #991b1b; padding: 18px 25px; border-radius: 14px; margin-bottom: 30px; display: flex; align-items: center; gap: 15px; box-shadow: 0 10px 25px -5px rgba(0,0,0,0.1);">
            <i class="fas fa-exclamation-circle" style="font-size: 1.5rem;"></i>
            <div style="font-size: 1rem;"><?php echo $error; ?></div>
        </div>
    <?php endif; ?>

    <!-- ========== ADD ACTIVITY FORM ========== -->
    <div style="background: white; border-radius: 24px; padding: 35px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 30px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
            <div style="width: 55px; height: 55px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 16px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem;">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div>
                <h2 style="color: var(--dark); font-size: 1.8rem; margin: 0; font-weight: 700;">Activity Details</h2>
                <p style="color: var(--gray); margin-top: 5px; font-size: 0.95rem;">Fill in the information below</p>
            </div>
        </div>

        <form method="POST" enctype="multipart/form-data">
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
                <!-- Title -->
                <div style="grid-column: span 2;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">
                        <i class="fas fa-heading" style="color: #4b6cb7;"></i> Activity Title <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="text" name="title" required placeholder="e.g., Annual Sports Day, School Trip to Murree"
                        style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem;">
                </div>

                <!-- Description -->
                <div style="grid-column: span 2;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">
                        <i class="fas fa-file-alt" style="color: #4b6cb7;"></i> Description <span style="color: #ef4444;">*</span>
                    </label>
                    <textarea name="description" required rows="6" placeholder="Write detailed description of the activity..."
                        style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px; font-size: 1rem;"></textarea>
                </div>

                <!-- Activity Type -->
                <div>
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">
                        <i class="fas fa-tag" style="color: #4b6cb7;"></i> Activity Type <span style="color: #ef4444;">*</span>
                    </label>
                    <select name="activity_type" required style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px;">
                        <option value="">Select Type</option>
                        <option value="sports">🏅 Sports</option>
                        <option value="party">🎉 Party / Celebration</option>
                        <option value="tour">✈️ Tour / Trip</option>
                        <option value="cultural">🎭 Cultural</option>
                        <option value="academic">📚 Academic</option>
                        <option value="other">✨ Other</option>
                    </select>
                </div>

                <!-- Activity Date -->
                <div>
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">
                        <i class="fas fa-calendar-day" style="color: #4b6cb7;"></i> Activity Date <span style="color: #ef4444;">*</span>
                    </label>
                    <input type="date" name="activity_date" required min="<?php echo date('Y-m-d'); ?>"
                        style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px;">
                </div>

                <!-- Location -->
                <div>
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">
                        <i class="fas fa-map-marker-alt" style="color: #4b6cb7;"></i> Location
                    </label>
                    <input type="text" name="location" placeholder="e.g., School Ground, City Park"
                        style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px;">
                </div>

                <!-- Organizer -->
                <div>
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">
                        <i class="fas fa-user-tie" style="color: #4b6cb7;"></i> Organizer
                    </label>
                    <input type="text" name="organizer" placeholder="e.g., Sports Department, Class Teacher"
                        style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px;">
                </div>

                <!-- Status -->
                <div>
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">
                        <i class="fas fa-info-circle" style="color: #4b6cb7;"></i> Status
                    </label>
                    <select name="status" style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px;">
                        <option value="upcoming">🔜 Upcoming</option>
                        <option value="ongoing">🔄 Ongoing</option>
                        <option value="completed">✅ Completed</option>
                        <option value="cancelled">❌ Cancelled</option>
                    </select>
                </div>

                <!-- Video URL -->
                <div style="grid-column: span 2;">
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">
                        <i class="fab fa-youtube" style="color: #4b6cb7;"></i> Video URL (YouTube/Vimeo)
                    </label>
                    <input type="url" name="video_url" placeholder="https://www.youtube.com/watch?v=..."
                        style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px;">
                </div>

                <!-- Main Image -->
                <div>
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">
                        <i class="fas fa-image" style="color: #4b6cb7;"></i> Main Image
                    </label>
                    <input type="file" name="main_image" accept="image/*"
                        style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px; background: #f8fafc;">
                    <small style="color: var(--gray);">Recommended size: 1200x600px</small>
                </div>

                <!-- Gallery Images -->
                <div>
                    <label style="display: block; margin-bottom: 10px; font-weight: 600;">
                        <i class="fas fa-images" style="color: #4b6cb7;"></i> Gallery Images (Multiple)
                    </label>
                    <input type="file" name="gallery_images[]" multiple accept="image/*"
                        style="width: 100%; padding: 16px; border: 2px solid #e2e8f0; border-radius: 14px; background: #f8fafc;">
                    <small style="color: var(--gray);">You can select multiple images</small>
                </div>
            </div>

            <!-- Submit Buttons -->
            <div style="display: flex; gap: 20px; margin-top: 30px; padding-top: 20px; border-top: 2px solid #f1f5f9;">
                <button type="submit"
                    style="flex: 1; padding: 18px; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; border: none; border-radius: 16px; font-weight: 600; font-size: 1.1rem; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 12px;">
                    <i class="fas fa-save"></i> Add Activity
                </button>
                <a href="activities.php"
                    style="padding: 18px 40px; background: #e2e8f0; color: var(--dark); border-radius: 16px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-times"></i> Cancel
                </a>
            </div>
        </form>
    </div>
</div>

<?php include 'footer.php'; ?>