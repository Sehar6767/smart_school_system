<?php
session_start();
// Guest can access this page (no login required)
// If user is already logged in, redirect to their respective dashboard
if (isset($_SESSION['user_id']) && isset($_SESSION['role'])) {
    if ($_SESSION['role'] == 'admin') {
        header('Location: admin_dashboard.php');
        exit();
    } elseif ($_SESSION['role'] == 'teacher') {
        header('Location: teacher_dashboard.php');
        exit();
    } elseif ($_SESSION['role'] == 'student') {
        header('Location: student_dashboard.php');
        exit();
    } elseif ($_SESSION['role'] == 'parent') {
        header('Location: parent_dashboard.php');
        exit();
    }
}

require_once 'config.php';

// Get statistics for guest view
try {
    // Total public study materials
    $materials_stmt = $pdo->query("SELECT COUNT(*) as total FROM study_materials WHERE is_public = 1");
    $total_materials = $materials_stmt->fetch()['total'] ?? 0;

    // Total announcements (public)
    $announcements_stmt = $pdo->query("
        SELECT COUNT(*) as total FROM announcements 
        WHERE status = 'published' AND target_audience = 'all'
    ");
    $total_announcements = $announcements_stmt->fetch()['total'] ?? 0;

    // Total activities (public/upcoming)
    $activities_stmt = $pdo->query("
        SELECT COUNT(*) as total FROM activities 
        WHERE status IN ('upcoming', 'ongoing')
    ");
    $total_activities = $activities_stmt->fetch()['total'] ?? 0;

    // Get featured study materials
    $featured_materials = $pdo->query("
        SELECT * FROM study_materials 
        WHERE is_public = 1 
        ORDER BY created_at DESC 
        LIMIT 6
    ")->fetchAll();

    // Get recent announcements
    $recent_announcements = $pdo->query("
        SELECT * FROM announcements 
        WHERE status = 'published' AND target_audience = 'all'
        ORDER BY created_at DESC 
        LIMIT 3
    ")->fetchAll();

    // Get upcoming activities
    $upcoming_activities = $pdo->query("
        SELECT * FROM activities 
        WHERE status = 'upcoming'
        ORDER BY activity_date ASC 
        LIMIT 3
    ")->fetchAll();
} catch (Exception $e) {
    // Default values if tables don't exist
    $total_materials = 0;
    $total_announcements = 0;
    $total_activities = 0;
    $featured_materials = [];
    $recent_announcements = [];
    $upcoming_activities = [];
}

include 'header.php';
?>

<!-- ========== MAIN CONTAINER - WIDE LIKE DASHBOARD ========== -->
<div style="max-width: 1600px; margin: 0 auto; padding: 30px 35px;">

    <!-- ========== PAGE HEADER - WELCOME GUEST ========== -->
    <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); color: white; padding: 40px 45px; border-radius: 30px; margin-bottom: 40px; box-shadow: 0 20px 40px rgba(75,108,183,0.3);">
        <div style="display: flex; align-items: center; gap: 30px; flex-wrap: wrap;">
            <div style="width: 120px; height: 120px; background: rgba(255,255,255,0.15); border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 3.5rem; backdrop-filter: blur(10px); border: 3px solid rgba(255,255,255,0.3);">
                <i class="fas fa-user-graduate"></i>
            </div>
            <div style="flex: 1;">
                <h1 style="font-size: 2.8rem; margin: 0; font-weight: 700; letter-spacing: -1px;">Welcome to Smart School</h1>
                <p style="color: rgba(255,255,255,0.9); margin-top: 12px; font-size: 1.2rem; max-width: 700px;">
                    Explore our public study materials, announcements, and upcoming activities.
                    <a href="login.php" style="color: white; font-weight: 600; text-decoration: underline; text-underline-offset: 4px;">Login</a> or
                    <a href="register.php" style="color: white; font-weight: 600; text-decoration: underline; text-underline-offset: 4px;">Register</a> to access more features.
                </p>
            </div>
            <div style="display: flex; gap: 15px;">
                <a href="login.php" style="background: white; color: #4b6cb7; padding: 14px 30px; border-radius: 50px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 10px; box-shadow: 0 10px 20px -5px rgba(0,0,0,0.3); transition: all 0.3s;">
                    <i class="fas fa-sign-in-alt"></i> Login
                </a>
                <a href="register.php" style="background: rgba(255,255,255,0.15); color: white; padding: 14px 30px; border-radius: 50px; text-decoration: none; font-weight: 600; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.3); transition: all 0.3s;">
                    <i class="fas fa-user-plus"></i> Register
                </a>
            </div>
        </div>
    </div>

    <!-- ========== STATISTICS CARDS - GUEST VIEW ========== -->
    <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px; margin-bottom: 50px;">
        <!-- Study Materials Card -->
        <div style="background: white; border-radius: 28px; padding: 30px; box-shadow: 0 15px 35px -10px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 25px; border-bottom: 5px solid #4b6cb7; transition: all 0.3s;">
            <div style="width: 90px; height: 90px; background: linear-gradient(135deg, #dbeafe 0%, #bfdbfe 100%); border-radius: 25px; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: #1e40af;">
                <i class="fas fa-book-open"></i>
            </div>
            <div>
                <div style="color: var(--gray); font-size: 1rem; margin-bottom: 8px; font-weight: 500;">Public Study Materials</div>
                <div style="font-size: 3rem; font-weight: bold; color: var(--dark); line-height: 1;"><?php echo $total_materials; ?></div>
                <div style="display: flex; align-items: center; gap: 8px; margin-top: 10px; color: #4b6cb7; font-size: 0.95rem;">
                    <i class="fas fa-arrow-right"></i> Available for everyone
                </div>
            </div>
        </div>

        <!-- Announcements Card -->
        <div style="background: white; border-radius: 28px; padding: 30px; box-shadow: 0 15px 35px -10px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 25px; border-bottom: 5px solid #f59e0b; transition: all 0.3s;">
            <div style="width: 90px; height: 90px; background: linear-gradient(135deg, #fef3c7 0%, #fde68a 100%); border-radius: 25px; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: #92400e;">
                <i class="fas fa-bullhorn"></i>
            </div>
            <div>
                <div style="color: var(--gray); font-size: 1rem; margin-bottom: 8px; font-weight: 500;">Public Announcements</div>
                <div style="font-size: 3rem; font-weight: bold; color: var(--dark); line-height: 1;"><?php echo $total_announcements; ?></div>
                <div style="display: flex; align-items: center; gap: 8px; margin-top: 10px; color: #f59e0b; font-size: 0.95rem;">
                    <i class="fas fa-arrow-right"></i> Latest news & updates
                </div>
            </div>
        </div>

        <!-- Activities Card -->
        <div style="background: white; border-radius: 28px; padding: 30px; box-shadow: 0 15px 35px -10px rgba(0,0,0,0.1); display: flex; align-items: center; gap: 25px; border-bottom: 5px solid #10b981; transition: all 0.3s;">
            <div style="width: 90px; height: 90px; background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%); border-radius: 25px; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; color: #065f46;">
                <i class="fas fa-calendar-alt"></i>
            </div>
            <div>
                <div style="color: var(--gray); font-size: 1rem; margin-bottom: 8px; font-weight: 500;">Upcoming Activities</div>
                <div style="font-size: 3rem; font-weight: bold; color: var(--dark); line-height: 1;"><?php echo $total_activities; ?></div>
                <div style="display: flex; align-items: center; gap: 8px; margin-top: 10px; color: #10b981; font-size: 0.95rem;">
                    <i class="fas fa-arrow-right"></i> Events & programs
                </div>
            </div>
        </div>
    </div>

    <!-- ========== MAIN CONTENT GRID ========== -->
    <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 35px;">

        <!-- LEFT COLUMN - Study Materials -->
        <div>
            <!-- Section Header -->
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 25px;">
                <div style="display: flex; align-items: center; gap: 15px;">
                    <div style="width: 60px; height: 60px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 18px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.8rem;">
                        <i class="fas fa-book"></i>
                    </div>
                    <div>
                        <h2 style="color: var(--dark); font-size: 2rem; margin: 0; font-weight: 700;">Public Study Materials</h2>
                        <p style="color: var(--gray); margin-top: 5px; font-size: 1rem;">Free educational resources for everyone</p>
                    </div>
                </div>
                <a href="public_materials.php" style="background: #f1f5f9; color: var(--dark); padding: 12px 25px; border-radius: 40px; text-decoration: none; font-weight: 500; display: flex; align-items: center; gap: 8px; transition: all 0.3s;">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>

            <!-- Materials Grid -->
            <?php if (empty($featured_materials)): ?>
                <div style="background: #f8fafc; border-radius: 24px; padding: 60px; text-align: center;">
                    <i class="fas fa-folder-open" style="font-size: 4rem; color: #cbd5e1; margin-bottom: 20px;"></i>
                    <h3 style="color: var(--dark); font-size: 1.5rem; margin-bottom: 10px;">No Study Materials Yet</h3>
                    <p style="color: var(--gray);">Check back later for public resources.</p>
                </div>
            <?php else: ?>
                <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 25px;">
                    <?php foreach ($featured_materials as $material): ?>
                        <div style="background: white; border-radius: 20px; overflow: hidden; box-shadow: 0 10px 25px -8px rgba(0,0,0,0.1); transition: all 0.3s; border: 1px solid #e2e8f0;">
                            <?php if ($material['thumbnail']): ?>
                                <img src="<?php echo $material['thumbnail']; ?>" style="width: 100%; height: 150px; object-fit: cover;">
                            <?php else: ?>
                                <div style="height: 150px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); display: flex; align-items: center; justify-content: center;">
                                    <i class="fas fa-file-pdf" style="font-size: 3rem; color: rgba(255,255,255,0.5);"></i>
                                </div>
                            <?php endif; ?>
                            <div style="padding: 20px;">
                                <h3 style="font-size: 1.2rem; margin-bottom: 8px; color: var(--dark);"><?php echo htmlspecialchars($material['title']); ?></h3>
                                <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 15px;"><?php echo htmlspecialchars(substr($material['description'], 0, 80)); ?>...</p>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span style="color: var(--gray); font-size: 0.85rem;">
                                        <i class="fas fa-eye"></i> <?php echo $material['views'] ?? 0; ?> views
                                    </span>
                                    <a href="view_material.php?id=<?php echo $material['id']; ?>" style="color: #4b6cb7; font-weight: 500; text-decoration: none; display: flex; align-items: center; gap: 5px;">
                                        Read More <i class="fas fa-arrow-right"></i>
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- RIGHT COLUMN - Announcements & Activities -->
        <div style="display: flex; flex-direction: column; gap: 35px;">

            <!-- Announcements Card -->
            <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.4rem;">
                        <i class="fas fa-bullhorn"></i>
                    </div>
                    <div>
                        <h3 style="color: var(--dark); font-size: 1.5rem; margin: 0; font-weight: 700;">Recent Announcements</h3>
                        <p style="color: var(--gray); margin-top: 3px; font-size: 0.9rem;">Latest school news</p>
                    </div>
                </div>

                <?php if (empty($recent_announcements)): ?>
                    <div style="text-align: center; padding: 30px; color: var(--gray);">
                        <i class="fas fa-bullhorn" style="font-size: 2.5rem; opacity: 0.3;"></i>
                        <p style="margin-top: 15px;">No announcements at the moment.</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <?php foreach ($recent_announcements as $announcement): ?>
                            <div style="padding: 20px; background: #f8fafc; border-radius: 16px; border-left: 4px solid #f59e0b;">
                                <h4 style="font-size: 1.1rem; margin-bottom: 8px; color: var(--dark);"><?php echo htmlspecialchars($announcement['title']); ?></h4>
                                <p style="color: var(--gray); font-size: 0.9rem; margin-bottom: 10px;"><?php echo htmlspecialchars(substr($announcement['content'], 0, 100)); ?>...</p>
                                <div style="display: flex; justify-content: space-between; align-items: center;">
                                    <span style="color: var(--gray); font-size: 0.8rem;">
                                        <i class="fas fa-calendar"></i> <?php echo date('d M Y', strtotime($announcement['created_at'])); ?>
                                    </span>
                                    <a href="view_announcement.php?id=<?php echo $announcement['id']; ?>" style="color: #f59e0b; font-weight: 500; text-decoration: none;">Read More →</a>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <a href="public_announcements.php" style="display: block; text-align: center; margin-top: 25px; padding: 12px; background: #f1f5f9; border-radius: 12px; color: var(--dark); text-decoration: none; font-weight: 500;">
                    View All Announcements
                </a>
            </div>

            <!-- Upcoming Activities Card -->
            <div style="background: white; border-radius: 24px; padding: 30px; box-shadow: 0 10px 30px -5px rgba(0,0,0,0.1);">
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 2px solid #f1f5f9;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #10b981 0%, #047857 100%); border-radius: 14px; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.4rem;">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div>
                        <h3 style="color: var(--dark); font-size: 1.5rem; margin: 0; font-weight: 700;">Upcoming Activities</h3>
                        <p style="color: var(--gray); margin-top: 3px; font-size: 0.9rem;">Events you can join</p>
                    </div>
                </div>

                <?php if (empty($upcoming_activities)): ?>
                    <div style="text-align: center; padding: 30px; color: var(--gray);">
                        <i class="fas fa-calendar-times" style="font-size: 2.5rem; opacity: 0.3;"></i>
                        <p style="margin-top: 15px;">No upcoming activities.</p>
                    </div>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 20px;">
                        <?php foreach ($upcoming_activities as $activity): ?>
                            <div style="display: flex; gap: 15px; align-items: center;">
                                <div style="width: 50px; height: 50px; background: #d1fae5; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #10b981; font-size: 1.2rem;">
                                    <?php
                                    $icons = [
                                        'sports' => '🏅',
                                        'party' => '🎉',
                                        'tour' => '✈️',
                                        'cultural' => '🎭',
                                        'academic' => '📚',
                                        'other' => '✨'
                                    ];
                                    echo $icons[$activity['activity_type']] ?? '📅';
                                    ?>
                                </div>
                                <div style="flex: 1;">
                                    <h4 style="font-size: 1rem; margin-bottom: 5px; color: var(--dark);"><?php echo htmlspecialchars($activity['title']); ?></h4>
                                    <div style="display: flex; gap: 15px; color: var(--gray); font-size: 0.8rem;">
                                        <span><i class="fas fa-calendar-day"></i> <?php echo date('d M', strtotime($activity['activity_date'])); ?></span>
                                        <?php if ($activity['location']): ?>
                                            <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($activity['location']); ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <a href="activity_detail.php?id=<?php echo $activity['id']; ?>" style="background: #f1f5f9; padding: 8px 15px; border-radius: 30px; color: #10b981; text-decoration: none; font-size: 0.85rem; font-weight: 500;">
                                    View
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <a href="activities.php" style="display: block; text-align: center; margin-top: 25px; padding: 12px; background: #f1f5f9; border-radius: 12px; color: var(--dark); text-decoration: none; font-weight: 500;">
                    View All Activities
                </a>
            </div>

            <!-- Why Join Us Card -->
            <div style="background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 24px; padding: 30px; color: white; box-shadow: 0 15px 35px rgba(75,108,183,0.3);">
                <h3 style="font-size: 1.5rem; margin-bottom: 20px; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-star" style="color: #fbbf24;"></i> Why Join Smart School?
                </h3>
                <div style="display: flex; flex-direction: column; gap: 15px;">
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                            <i class="fas fa-graduation-cap"></i>
                        </div>
                        <div>Access to all study materials</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <div>Submit assignments & track progress</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                            <i class="fas fa-calendar-check"></i>
                        </div>
                        <div>Register for activities & events</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 15px;">
                        <div style="width: 40px; height: 40px; background: rgba(255,255,255,0.2); border-radius: 10px; display: flex; align-items: center; justify-content: center; font-size: 1.2rem;">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>Connect with teachers & students</div>
                    </div>
                </div>
                <div style="display: flex; gap: 15px; margin-top: 25px;">
                    <a href="register.php" style="flex: 1; background: white; color: #4b6cb7; padding: 14px; border-radius: 40px; text-decoration: none; font-weight: 600; text-align: center;">
                        Register Now
                    </a>
                    <a href="login.php" style="flex: 1; background: rgba(255,255,255,0.15); color: white; padding: 14px; border-radius: 40px; text-decoration: none; font-weight: 600; text-align: center; backdrop-filter: blur(10px);">
                        Login
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== FEATURED SECTION ========== -->
    <div style="margin-top: 50px; background: white; border-radius: 28px; padding: 40px; box-shadow: 0 15px 35px -10px rgba(0,0,0,0.1);">
        <div style="display: flex; align-items: center; gap: 20px; margin-bottom: 30px;">
            <div style="width: 70px; height: 70px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 20px; display: flex; align-items: center; justify-content: center; color: white; font-size: 2rem;">
                <i class="fas fa-star"></i>
            </div>
            <div>
                <h2 style="color: var(--dark); font-size: 2rem; margin: 0; font-weight: 700;">What Our Students Say</h2>
                <p style="color: var(--gray); margin-top: 5px; font-size: 1rem;">Testimonials from our community</p>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 30px;">
            <!-- Testimonial 1 -->
            <div style="background: #f8fafc; border-radius: 20px; padding: 25px;">
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                        A
                    </div>
                    <div>
                        <h4 style="font-weight: 600;">Ahmed Khan</h4>
                        <span style="color: var(--gray); font-size: 0.85rem;">Class 10 Student</span>
                    </div>
                </div>
                <p style="color: var(--gray); line-height: 1.6; font-style: italic;">
                    "The study materials and online resources have helped me improve my grades significantly. Highly recommended!"
                </p>
                <div style="margin-top: 15px; color: #fbbf24;">
                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                </div>
            </div>

            <!-- Testimonial 2 -->
            <div style="background: #f8fafc; border-radius: 20px; padding: 25px;">
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #10b981 0%, #047857 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                        F
                    </div>
                    <div>
                        <h4 style="font-weight: 600;">Fatima Zaidi</h4>
                        <span style="color: var(--gray); font-size: 0.85rem;">Parent</span>
                    </div>
                </div>
                <p style="color: var(--gray); line-height: 1.6; font-style: italic;">
                    "As a parent, I love how I can track my child's progress and stay updated with school announcements."
                </p>
                <div style="margin-top: 15px; color: #fbbf24;">
                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                </div>
            </div>

            <!-- Testimonial 3 -->
            <div style="background: #f8fafc; border-radius: 20px; padding: 25px;">
                <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 15px;">
                    <div style="width: 50px; height: 50px; background: linear-gradient(135deg, #f59e0b 0%, #b45309 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: bold;">
                        U
                    </div>
                    <div>
                        <h4 style="font-weight: 600;">Usman Ali</h4>
                        <span style="color: var(--gray); font-size: 0.85rem;">Teacher</span>
                    </div>
                </div>
                <p style="color: var(--gray); line-height: 1.6; font-style: italic;">
                    "The platform makes it easy to share assignments and communicate with students. A great tool for modern education."
                </p>
                <div style="margin-top: 15px; color: #fbbf24;">
                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                </div>
            </div>
        </div>
    </div>

    <!-- ========== CALL TO ACTION ========== -->
    <div style="margin-top: 50px; background: linear-gradient(135deg, #4b6cb7 0%, #182848 100%); border-radius: 28px; padding: 50px; text-align: center; color: white;">
        <h2 style="font-size: 2.5rem; margin-bottom: 20px;">Ready to Start Your Journey?</h2>
        <p style="font-size: 1.2rem; margin-bottom: 30px; opacity: 0.9;">Join thousands of students, parents, and teachers already using Smart School.</p>
        <div style="display: flex; gap: 20px; justify-content: center;">
            <a href="register.php" style="background: white; color: #4b6cb7; padding: 16px 40px; border-radius: 50px; text-decoration: none; font-weight: 600; font-size: 1.1rem; display: flex; align-items: center; gap: 10px; box-shadow: 0 10px 25px rgba(0,0,0,0.2);">
                <i class="fas fa-user-plus"></i> Register Now
            </a>
            <a href="contact.php" style="background: rgba(255,255,255,0.15); color: white; padding: 16px 40px; border-radius: 50px; text-decoration: none; font-weight: 600; font-size: 1.1rem; display: flex; align-items: center; gap: 10px; backdrop-filter: blur(10px); border: 1px solid rgba(255,255,255,0.3);">
                <i class="fas fa-envelope"></i> Contact Us
            </a>
        </div>
    </div>

</div>

<?php include 'footer.php'; ?>